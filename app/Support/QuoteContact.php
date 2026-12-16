<?php

namespace App\Support;

use Illuminate\Http\Request;

class QuoteContact
{
    /**
     * Build the contextual contact details for the "Request a Quote" panel.
     * The selected service, product or petrol pump collection is placed in
     * the WhatsApp message, the email subject and the email body.
     *
     * @return array{service: string, detail: string|null, whatsapp_message: string, email_subject: string, email_body: string}
     */
    public static function fromRequest(Request $request): array
    {
        $serviceKey = strtolower(self::clean((string) $request->query('service', ''), 80));
        $collection = strtolower(self::clean((string) $request->query('collection', ''), 80));
        $category = strtolower(self::clean((string) $request->query('category', ''), 80));
        $product = self::clean((string) $request->query('product', ''), 120);
        $company = self::clean((string) $request->query('company', ''), 120);

        $service = null;
        $detail = null;
        $contextMatched = false;

        // 1. Tailoring service lines (school, hotel, hospital) and their keys.
        foreach (config('kings.service_lines', []) as $line) {
            if ($serviceKey === $line['slug'] || $serviceKey === $line['key']) {
                $service = $line['name'];
                break;
            }
        }

        // 2. Service categories used by the enquiry form.
        if ($service === null && $serviceKey !== '' && array_key_exists($serviceKey, config('kings.enquiry_service_categories', []))) {
            $service = config('kings.enquiry_service_categories')[$serviceKey];
        }

        // 3. Petrol pump uniform collections and the winter collection.
        if ($service === null) {
            $fuel = self::fuelContext($serviceKey, $collection, $company, $product);

            if ($fuel !== null) {
                $service = $fuel['service'];
                $detail = $fuel['detail'];
                $contextMatched = true;
            }
        }

        // 4. Other quotation collections and categories.
        if ($service === null && $collection !== '' && array_key_exists($collection, config('kings.enquiry_collections', []))) {
            $service = config('kings.enquiry_collections')[$collection];
        }

        if ($service === null && $category !== '' && array_key_exists($category, config('kings.uniform_categories', []))) {
            $service = config('kings.uniform_categories')[$category];
        }

        if ($service === null) {
            $service = 'Uniform Tailoring';
        }

        if (! $contextMatched && $detail === null && $product !== '' && strcasecmp($product, $service) !== 0) {
            $detail = $product;
        }

        $focus = $detail ? ' for '.$detail : '';

        $whatsappMessage = 'Hello Kings Enterprises, I am interested in your '.$service.' service'.$focus.'. '
            .'I would like to discuss my requirements and get a quotation.';

        $subject = 'Quotation enquiry: '.$service.($detail ? ' – '.$detail : '');

        $bodyLines = [
            'Hello Kings Enterprises,',
            '',
            'I am interested in your '.$service.' service'.$focus.'. I would like to discuss my requirements and get a quotation.',
            '',
            'Service: '.$service,
        ];

        if ($detail) {
            $bodyLines[] = 'Requirement: '.$detail;
        }

        $bodyLines[] = '';
        $bodyLines[] = 'Please contact me to discuss my requirements and share a quotation.';
        $bodyLines[] = '';
        $bodyLines[] = 'Thank you.';

        return [
            'service' => $service,
            'detail' => $detail,
            'whatsapp_message' => $whatsappMessage,
            'email_subject' => $subject,
            'email_body' => implode("\n", $bodyLines),
        ];
    }

    /**
     * Context for HPCL, BPCL, IndianOil, MNGL and the winter collection.
     *
     * @return array{service: string, detail: string|null}|null
     */
    protected static function fuelContext(string $serviceKey, string $collection, string $company, string $product): ?array
    {
        $companies = config('fuel_companies.companies', []);

        $aliases = [];
        foreach ($companies as $key => $config) {
            foreach ($config['aliases'] ?? [] as $alias) {
                $aliases[$alias] = $key;
            }
        }

        $candidate = $collection !== '' && $collection !== 'corporate' ? $collection : $serviceKey;
        $companyKey = null;

        if ($candidate !== '' && (isset($companies[$candidate]) || isset($aliases[$candidate]))) {
            $companyKey = $aliases[$candidate] ?? $candidate;
        } elseif ($company !== '') {
            foreach ($companies as $key => $config) {
                if (strcasecmp($company, $config['name']) === 0) {
                    $companyKey = $key;
                    break;
                }
            }
        }

        if ($companyKey !== null) {
            $name = $companies[$companyKey]['name'];

            return [
                'service' => 'Petrol Pump Uniforms ('.$name.')',
                'detail' => self::isGenericProduct($product, $name) ? null : ($product !== '' ? $product : null),
            ];
        }

        if ($collection === 'winter' || $serviceKey === 'winter') {
            return [
                'service' => 'Winter Uniform Collection',
                'detail' => self::isGenericProduct($product, 'Winter collection') ? null : ($product !== '' ? $product : null),
            ];
        }

        if (strcasecmp($product, 'Petrol pump uniforms') === 0) {
            return ['service' => 'Petrol Pump Uniforms', 'detail' => null];
        }

        return null;
    }

    protected static function isGenericProduct(string $product, string $name): bool
    {
        if ($product === '') {
            return true;
        }

        return in_array(strtolower($product), [
            strtolower($name),
            strtolower($name.' uniforms'),
            strtolower($name.' uniform'),
            'petrol pump uniforms',
            'winter collection',
        ], true);
    }

    protected static function clean(string $value, int $limit): string
    {
        $value = strip_tags($value);
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
        $value = trim($value);

        return mb_substr($value, 0, $limit);
    }
}
