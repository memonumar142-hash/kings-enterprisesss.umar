<?php

namespace App\Mail;

use App\Models\ShopOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShopOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ShopOrder $order,
        public string $status,
    ) {
    }

    public function envelope(): Envelope
    {
        $subjects = [
            'confirmed' => 'Kings Enterprises – Your Order Has Been Confirmed!',
            'processing' => 'Kings Enterprises – Your Order Is Being Processed',
            'packed' => 'Kings Enterprises – Your Order Has Been Packed!',
            'shipped' => 'Kings Enterprises – Your Order Has Been Shipped!',
            'delivered' => 'Kings Enterprises – Your Order Has Been Delivered!',
            'cancelled' => 'Kings Enterprises – Your Order Has Been Cancelled',
        ];

        return new Envelope(
            subject: $subjects[$this->status] ?? 'Kings Enterprises – Order Update',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.shop-order',
            with: [
                'order' => $this->order->loadMissing('items'),
                'status' => $this->status,
                'statusLabel' => config('shop.statuses.'.$this->status.'.label', ucfirst($this->status)),
                'site' => app(\App\Support\Site::class),
            ],
        );
    }
}
