@php
    $mailLocale = $mailLocale ?? app()->getLocale();
    $isRtl = $mailLocale === 'ar';
    $dir = $isRtl ? 'rtl' : 'ltr';
    $align = $isRtl ? 'right' : 'left';
    $brandName = trans('api.email.brand_name', [], $mailLocale);
    $brandTagline = trans('api.email.brand_tagline', [], $mailLocale);
    $footerRights = trans('api.email.footer_rights', ['year' => date('Y')], $mailLocale);
@endphp
<!DOCTYPE html>
<html lang="{{ $mailLocale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? $brandName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
</head>
<body style="margin:0;padding:0;background-color:#f4f7f8;font-family:'Cairo','Segoe UI',Tahoma,Arial,sans-serif;color:#0f172a;direction:{{ $dir }};">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f7f8;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:580px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 4px 16px rgba(9,61,66,0.06);">
                    <!-- Brand Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#093d42 0%,#0d5c63 65%,#1b818e 100%);background-color:#0d5c63;padding:28px 32px;border-bottom:4px solid #f97316;text-align:{{ $align }};">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        <span style="display:inline-block;background-color:#1b818e;border:1px solid #42a3af;color:#ffffff;font-weight:800;font-size:18px;padding:6px 14px;border-radius:10px;letter-spacing:0.5px;">
                                            ⚡ {{ $isRtl ? 'برق' : 'BARQ' }}
                                        </span>
                                        <h1 style="margin:12px 0 4px 0;font-size:21px;font-weight:800;color:#ffffff;line-height:1.3;">
                                            {{ $brandName }}
                                        </h1>
                                        <p style="margin:0;font-size:13px;font-weight:500;color:#d6eef0;line-height:1.5;">
                                            {{ $brandTagline }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;text-align:{{ $align }};">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafb;border-top:1px solid #e2e8f0;padding:20px 32px;text-align:center;">
                            <p style="margin:0;font-size:12px;color:#64748b;line-height:1.6;">
                                {{ $footerRights }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
