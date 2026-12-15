<?php

namespace App\Services;

use App\Models\ShopOrder;
use App\Services\Email\EmailService;

class OrderNotifier
{
    /** Statuses that send a customer email when the order is placed. */
    public const EMAIL_STATUSES = ['confirmed', 'packed', 'shipped', 'delivered', 'cancelled'];

    /** Status changes that notify the customer. Confirming a placed order stays quiet. */
    public const STATUS_CHANGE_EMAILS = ['packed', 'shipped', 'delivered', 'cancelled'];

    /**
     * Send one branded email for an order status.
     *
     * A dedupe key per order and status means a repeated status save, a
     * duplicate gateway callback or a page refresh cannot send it twice.
     * Packed is sent only from the administrator status update.
     */
    public function send(ShopOrder $order, string $status): bool
    {
        if (! in_array($status, self::EMAIL_STATUSES, true) || ! $order->email) {
            return false;
        }

        $templates = [
            'confirmed' => 'order-confirmation',
            'packed' => 'order-packed',
            'shipped' => 'order-shipped',
            'delivered' => 'order-delivered',
            'cancelled' => 'order-cancelled',
        ];

        $subjects = [
            'confirmed' => 'Kings Enterprises: order '.$order->reference.' confirmed',
            'packed' => 'Kings Enterprises: order '.$order->reference.' packed',
            'shipped' => 'Kings Enterprises: order '.$order->reference.' shipped',
            'delivered' => 'Kings Enterprises: order '.$order->reference.' delivered',
            'cancelled' => 'Kings Enterprises: order '.$order->reference.' cancelled',
        ];

        if (! isset($templates[$status])) {
            return false;
        }

        $log = app(EmailService::class)->send(
            $templates[$status],
            $order->email,
            $subjects[$status],
            ['order' => $order->loadMissing('items')],
            'order:'.$order->id.':'.$status,
            [
                'shop_order_id' => $order->id,
                'user_id' => $order->user_id,
                'status' => $status,
            ]
        );

        // True only when the provider accepted the message, or a signed
        // webhook already confirmed delivery.
        return in_array($log->status, ['sent', 'delivered'], true);
    }
}
