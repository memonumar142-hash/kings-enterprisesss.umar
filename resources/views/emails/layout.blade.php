@php
    $emailLogo = \App\Support\CollectionMedia::logo();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject ?? 'Kings Enterprises' }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f2ec;font-family:Arial,Helvetica,sans-serif;color:#1b2433;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f2ec;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #e3dfd4;">
                    <tr>
                        <td style="background:#101c32;padding:24px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
                                <tr>
                                    @if ($emailLogo)
                                        <td style="vertical-align:middle;padding-right:16px;">
                                            <img src="{{ $emailLogo['url'] }}" alt="KINGS ENTERPRISES logo" width="76" height="76" style="display:block;width:76px;height:76px;border:0;outline:none;text-decoration:none;background:#ffffff;border-radius:8px;padding:4px;box-sizing:border-box;">
                                        </td>
                                    @endif
                                    <td style="vertical-align:middle;">
                                        <div style="font-family:Georgia,serif;font-size:22px;letter-spacing:3px;color:#ffffff;">KINGS ENTERPRISES</div>
                                        <div style="font-family:Georgia,serif;font-size:12px;letter-spacing:2px;color:#c9a45c;margin-top:6px;">QUALITY &amp; SERVICE SINCE 2010</div>
                                        <div style="font-size:10px;letter-spacing:2px;color:#c9a45c;margin-top:6px;text-transform:uppercase;">Tailoring &amp; Uniform Solutions</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 32px 8px;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 32px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e3dfd4;border-collapse:collapse;font-size:13px;">
                                <tr>
                                    <td style="padding:16px 0 4px;color:#5d6675;width:38%;">Phone</td>
                                    <td style="padding:16px 0 4px;">
                                        <a href="tel:{{ preg_replace('/\s+/', '', $contact['phone_primary'] ?? '') }}" style="color:#101c32;">{{ $contact['phone_primary'] ?? '' }}</a><br>
                                        <a href="tel:{{ preg_replace('/\s+/', '', $contact['phone_secondary'] ?? '') }}" style="color:#101c32;">{{ $contact['phone_secondary'] ?? '' }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0;color:#5d6675;">Email</td>
                                    <td style="padding:4px 0;"><a href="mailto:{{ $contact['email'] ?? '' }}" style="color:#101c32;">{{ $contact['email'] ?? '' }}</a></td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0;color:#5d6675;">Shop</td>
                                    <td style="padding:4px 0;">{{ $site->address() }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px 32px;">
                            <p style="line-height:1.7;margin:0;color:#5d6675;font-size:13px;">
                                This is an automated message from Kings Enterprises. Please do not reply to it.
                                Write to <a href="mailto:{{ $contact['email'] ?? '' }}" style="color:#101c32;">{{ $contact['email'] ?? '' }}</a> for help.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#101c32;padding:16px 32px;color:#8f9aab;font-size:11px;">
                            Kings Enterprises · Shop No. 234, 1st Floor, UNITAS Fashion Center, Kondhwa, Pune – 411048
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
