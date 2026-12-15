@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Your order is confirmed</h1>
    <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
    <p style="line-height:1.7;">
        Thank you for your order with Kings Enterprises. We have received it and our team will prepare it.
        We will write again when the order is packed, shipped or delivered.
    </p>

    @include('emails.partials.order-summary')
@endsection
