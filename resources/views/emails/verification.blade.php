@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Verify your email address</h1>
    <p style="line-height:1.7;">Dear {{ $user->name }},</p>
    <p style="line-height:1.7;">
        Please confirm that this email address belongs to you. The link is valid for {{ $expiresInDays }} days.
        If you did not create a Kings Enterprises account, you can ignore this message.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0;">
        <tr>
            <td style="background:#c9a45c;padding:13px 24px;">
                <a href="{{ $url }}" style="color:#101c32;text-decoration:none;font-weight:bold;font-size:13px;letter-spacing:1px;">VERIFY EMAIL</a>
            </td>
        </tr>
    </table>

    <p style="line-height:1.7;font-size:13px;color:#5d6675;">
        If the button does not work, copy this address into your browser:<br>
        <a href="{{ $url }}" style="color:#101c32;word-break:break-all;">{{ $url }}</a>
    </p>
@endsection
