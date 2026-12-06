@php
    $details = [
        'Service' => $enquiry->service_needed->label(),
        'Email' => $enquiry->email,
        'Phone' => $enquiry->phone_number,
    ];
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Your enquiry #{{ $enquiry->ref }} | Loki Technologies</title>
    <style>
        @import url('https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap');

        body, table, td, h1, p, a { font-family: 'Figtree', sans-serif !important; }
        table { border-collapse: collapse; mso-table-lspace: 0; mso-table-rspace: 0; }
        img { display: block; border: 0; }
        a { text-decoration: none; }
        @media only screen and (max-width: 620px) {
            .outer { padding: 16px 12px !important; }
            .section { padding-left: 24px !important; padding-right: 24px !important; }
            .headline { font-size: 30px !important; }
            .detail-label { width: 72px !important; }
        }
    </style>
    <!--[if mso]>
    <style>body, table, td, h1, p, a { font-family: sans-serif !important; }</style>
    <![endif]-->
</head>
<body style="margin:0; padding:0; background-color:#f7f9fc; color:#071320; font-family:'Figtree', sans-serif; -webkit-text-size-adjust:100%;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; mso-hide:all;">Thanks for reaching out to Loki. We’ve received your enquiry. Your reference is #{{ $enquiry->ref }}.</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f7f9fc">
        <tr>
            <td class="outer" align="center" style="padding:40px 20px;">
                <!--[if mso]><table role="presentation" width="640" align="center"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px; table-layout:fixed; background-color:#ffffff;">
                    <tr>
                        <td class="section" bgcolor="#ffffff" style="padding:12px 40px; border-bottom:1px solid #e8ebef;">
                            <a href="{{ url('/') }}" style="display:inline-block;">
                                <img src="{{ asset('images/loki-logo-.png') }}" alt="Loki Technologies" width="240" style="width:240px; max-width:100%; height:auto;">
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td class="section" bgcolor="#faf8f5" style="padding:40px;">
                            <p style="margin:0 0 18px; color:#7950ed; font-size:12px; font-weight:600; letter-spacing:2px; text-transform:uppercase;">Technology with intent</p>
                            <h1 class="headline" style="margin:0; color:#071320; font-size:36px; line-height:1.15; letter-spacing:-1.2px; font-weight:500; overflow-wrap:anywhere;">Thanks for reaching out, {{ $enquiry->name }}.</h1>
                            <p style="margin:20px 0 0; color:#626572; font-size:16px; line-height:1.75;">We’ve received your enquiry. We’ll review your project and get back to you with practical next steps.</p>
                        </td>
                    </tr>
                    <tr>
                        <td height="2" bgcolor="#8c73dc" style="height:2px; font-size:0; line-height:2px; background-image:linear-gradient(90deg, #e229d9, #8c73dc, #00daca);">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="section" bgcolor="#ffffff" style="padding:32px 40px 40px;">
                            <p style="margin:0 0 22px; color:#626572; font-size:12px; line-height:1.6; overflow-wrap:anywhere;">Enquiry reference <span style="color:#071320; font-weight:500;">#{{ $enquiry->ref }}</span></p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;">
                                @foreach ($details as $label => $value)
                                    <tr>
                                        <td class="detail-label" width="88" valign="top" style="padding:10px 0; color:#626572; font-size:14px; line-height:1.6;">{{ $label }}</td>
                                        <td valign="top" style="padding:10px 0; color:#071320; font-size:14px; line-height:1.6; overflow-wrap:anywhere; word-break:break-word;">{{ $value }}</td>
                                    </tr>
                                @endforeach
                            </table>
                            <p style="margin:26px 0 12px; color:#071320; font-size:14px; font-weight:500;">Your message</p>
                            <div style="padding-top:16px; border-top:1px solid #e8ebef; color:#626572; font-size:15px; line-height:1.8; overflow-wrap:anywhere; word-break:break-word;">{!! nl2br(e($enquiry->message)) !!}</div>
                            <p style="margin:28px 0 18px; color:#626572; font-size:14px; line-height:1.7;">Something to add? Just reply to this email.</p>
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" bgcolor="#020617" style="border-radius:999px; mso-padding-alt:12px 22px;">
                                        <a href="mailto:hello@loki.technology?subject={{ rawurlencode('Enquiry #'.$enquiry->ref) }}" style="display:inline-block; padding:12px 22px; color:#ffffff; font-family:'Figtree', sans-serif; font-size:14px; line-height:20px; font-weight:500; text-decoration:none;">Talk to the Loki team &rarr;</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="section" bgcolor="#041322" style="padding:28px 40px;">
                            <p style="margin:0; color:#f1f5f9; font-size:15px; font-weight:500;">Loki Technologies</p>
                            <p style="margin:10px 0 0; color:#aeb9c7; font-size:13px; line-height:1.75;">Software, apps and websites built with clarity.<br>Nairobi, Kenya</p>
                            <p style="margin:18px 0 0; font-size:13px; line-height:1.7;"><a href="mailto:hello@loki.technology" style="color:#70e9dd;">hello@loki.technology</a></p>
                            <p style="margin:22px 0 0; padding-top:18px; border-top:1px solid #30404e; color:#aeb9c7; font-size:11px; line-height:1.6;">&copy; {{ date('Y') }} Loki Technologies. Innovate with intent.</p>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
