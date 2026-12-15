@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Your order is packed</h1>
    <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
    <p style="line-height:1.7;">
        Good news. Your order has been packed and is ready for the next step.
        The current status of your order is <strong>Packed</strong>.
    </p>

    @include('emails.partials.order-summary')
@endsection
