<?php

namespace App\Services;

class WhatsAppMessage
{
    /**
     * Build a customer-controlled WhatsApp enquiry message.
     * Never include private measurement values or internal notes.
     *
     * @param  array{service?: string|null, organisation?: string|null, quantity?: int|string|null, reference?: string|null, message?: string|null}  $context
     */
    public static function build(array $context): string
    {
        $lines = ['Hello Kings Enterprises,'];

        if (! empty($context['service'])) {
            $lines[] = 'I would like to enquire about '.$context['service'].'.';
        } else {
            $lines[] = 'I would like to make an enquiry.';
        }

        if (! empty($context['organisation'])) {
            $lines[] = 'Organisation: '.$context['organisation'];
        }

        if (! empty($context['quantity'])) {
            $lines[] = 'Estimated quantity: '.$context['quantity'];
        }

        if (! empty($context['reference'])) {
            $lines[] = 'Reference: '.$context['reference'];
        }

        if (! empty($context['message'])) {
            $lines[] = $context['message'];
        }

        return implode("\n", $lines);
    }
}
