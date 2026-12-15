@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Your order has been delivered</h1>
    <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
    <p style="line-height:1.7;">
        Your order has been delivered. The current status of your order is <strong>Delivered</strong>.
        Thank you for choosing Kings Enterprises.
    </p>

    @include('emails.partials.order-summary')
@endsection
