@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Your order has been cancelled</h1>
    <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
    <p style="line-height:1.7;">
        Your order has been cancelled. The current status of your order is <strong>Cancelled</strong>.
        If this was not expected, please contact our team and we will help you.
    </p>

    @include('emails.partials.order-summary')
@endsection
