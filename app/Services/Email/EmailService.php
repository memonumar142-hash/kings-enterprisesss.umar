<?php

namespace App\Services\Email;

use App\Models\EmailLog;
use App\Support\Site;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Transactional email through the Resend HTTPS API.
 *
 * "sent" means Resend accepted the message. "delivered" is set only by a
 * signed Resend webhook. Without an API key the message is logged only and
 * is never shown as sent.
 */
class EmailService
{
    public function send(
        string $template,
        string $to,
        string $subject,
        array $data = [],
        ?string $dedupeKey = null,
        array $meta = []
    ): EmailLog {
        $defaults = [
            'status' => 'queued',
            'template' => $template,
            'recipient' => $to,
            'subject' => $subject,
            'provider' => (string) config('mail.provider', 'resend'),
            'payload' => $meta,
            'user_id' => $meta['user_id'] ?? null,
            'shop_order_id' => $meta['shop_order_id'] ?? null,
        ];

        if ($dedupeKey !== null) {
            $log = EmailLog::query()->firstOrCreate(
                ['dedupe_key' => $dedupeKey],
                $defaults
            );

            if (! $log->wasRecentlyCreated) {
                return $log;
            }
        } else {
            $log = EmailLog::query()->create($defaults);
        }

        try {
            $html = view('emails.'.$template, array_merge([
                'site' => app(Site::class),
                'contact' => config('mail.business', []),
            ], $data))->render();
        } catch (Throwable $error) {
            return $this->markFailed($log, 'The email template could not be rendered.', $error);
        }

        if (! $this->providerConfigured()) {
            Log::info('Email not sent: no provider API key is set.', [
                'template' => $template,
                'recipient' => $to,
                'subject' => $subject,
            ]);

            $log->update([
                'status' => 'logged',
                'error' => 'No email provider key is set. The message was logged only, not sent.',
            ]);

            return $log;
        }

        try {
            $response = Http::withToken((string) config('mail.resend.api_key'))
                ->acceptJson()
                ->timeout(20)
                ->post((string) config('mail.resend.endpoint'), [
                    'from' => $this->fromAddress(),
                    'to' => [$to],
                    'subject' => $subject,
                    'html' => $html,
                    'reply_to' => (string) config('mail.business.email'),
                ]);
        } catch (Throwable $error) {
            return $this->markFailed($log, 'The email provider could not be reached.', $error);
        }

        if ($response->failed()) {
            $message = $response->json('message')
                ?? $response->json('error.message')
                ?? 'The email provider rejected the message.';

            Log::warning('Email provider rejected a message.', [
                'template' => $template,
                'recipient' => $to,
                'http_status' => $response->status(),
            ]);

            $log->update([
                'status' => 'failed',
                'error' => Str::limit((string) $message, 500),
            ]);

            return $log;
        }

        // Resend accepted the message. This is not proof of delivery.
        $log->update([
            'status' => 'sent',
            'provider_message_id' => (string) $response->json('id'),
            'sent_at' => now(),
            'error' => null,
        ]);

        return $log;
    }

    public function providerConfigured(): bool
    {
        return config('mail.provider') === 'resend'
            && filled(config('mail.resend.api_key'));
    }

    public function deliveredWebhookStatus(string $event): ?string
    {
        return match ($event) {
            'email.sent' => 'sent',
            'email.delivered' => 'delivered',
            'email.bounced' => 'bounced',
            'email.complained' => 'complained',
            'email.failed' => 'failed',
            default => null,
        };
    }

    /**
     * Apply a signed Resend webhook event to the saved message. Only
     * email.delivered sets delivered. Duplicate events change nothing.
     */
    public function applyDeliveryEvent(string $providerMessageId, string $event, array $payload): ?EmailLog
    {
        $status = $this->deliveredWebhookStatus($event);

        if ($status === null || $providerMessageId === '') {
            return null;
        }

        $log = EmailLog::query()->where('provider_message_id', $providerMessageId)->first();

        if (! $log) {
            Log::warning('Email webhook for an unknown message.', ['email_id' => $providerMessageId, 'event' => $event]);

            return null;
        }

        // Delivery is final unless the provider later reports a complaint.
        if ($log->status === 'delivered' && ! in_array($status, ['complained'], true)) {
            return $log;
        }

        $updates = ['status' => $status, 'payload' => $payload];

        if ($status === 'delivered') {
            $updates['delivered_at'] = $log->delivered_at ?? now();
            $updates['error'] = null;
        }

        if ($status === 'bounced' || $status === 'failed') {
            $updates['error'] = Str::limit((string) ($payload['data']['bounce']['message'] ?? $payload['data']['failed']['reason'] ?? 'The email provider reported a failure.'), 500);
        }

        $log->update($updates);

        return $log->refresh();
    }

    protected function fromAddress(): string
    {
        return (string) config('mail.from.address');
    }

    protected function markFailed(EmailLog $log, string $message, Throwable $error): EmailLog
    {
        Log::warning('Transactional email failed.', [
            'template' => $log->template,
            'recipient' => $log->recipient,
            'message' => $error->getMessage(),
        ]);

        $log->update([
            'status' => 'failed',
            'error' => Str::limit($message.' '.$error->getMessage(), 500),
        ]);

        return $log;
    }
}
