<?php

namespace App\Services;

use App\Mail\ShopOrderMail;
use App\Models\ShopOrder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderNotifier
{
    /** Statuses that send a customer email when the order is placed. */
    public const EMAIL_STATUSES = ['confirmed', 'packed', 'shipped', 'delivered', 'cancelled'];

    /** Status changes that notify the customer. Confirming a placed order stays quiet. */
    public const STATUS_CHANGE_EMAILS = ['packed', 'shipped', 'delivered', 'cancelled'];

    public function send(ShopOrder $order, string $status): bool
    {
        if (! in_array($status, self::EMAIL_STATUSES, true) || ! $order->email) {
            return false;
        }

        try {
            Mail::to($order->email)->send(new ShopOrderMail($order, $status));

            Log::info('Order email sent.', ['order' => $order->reference, 'status' => $status]);

            return true;
        } catch (\Throwable $error) {
            Log::warning('Order email could not be sent.', [
                'order' => $order->reference,
                'status' => $status,
                'message' => $error->getMessage(),
            ]);

            return false;
        }
    }
}
