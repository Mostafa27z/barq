@extends('emails.layouts.barq')

@section('content')
    <!-- Purpose Badge -->
    <div style="margin-bottom:20px;">
        <span style="display:inline-block;background-color:#fff7ed;border:1px solid #ffedd5;color:#ea580c;font-size:12px;font-weight:700;padding:6px 14px;border-radius:999px;">
            {{ $badge }}
        </span>
    </div>

    <!-- Greeting & Intro -->
    <h2 style="margin:0 0 10px 0;font-size:19px;font-weight:800;color:#0f172a;line-height:1.4;">
        {{ $greeting }}
    </h2>
    <p style="margin:0 0 24px 0;font-size:15px;color:#334155;line-height:1.8;">
        {{ $introLine }}
    </p>

    <!-- OTP Box -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;">
        <tr>
            <td align="center" style="background-color:#eff8f9;border:2px dashed #7dc5cd;border-radius:12px;padding:24px 16px;">
                <p style="margin:0 0 8px 0;font-size:12px;font-weight:700;color:#0b4c52;text-transform:uppercase;letter-spacing:1px;">
                    {{ $otpLabel }}
                </p>
                <div dir="ltr" style="font-family:'Courier New',Courier,monospace;font-size:36px;font-weight:800;color:#093d42;letter-spacing:10px;line-height:1.2;padding:4px 0;">
                    {{ $otp }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Expiry & Security Note -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td style="background-color:#f8fafb;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;">
                <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#0b4c52;line-height:1.6;">
                    ⏱ {{ $expiresLine }}
                </p>
                <p style="margin:0;font-size:13px;color:#64748b;line-height:1.7;">
                    {{ $ignoreLine }}
                </p>
            </td>
        </tr>
    </table>
@endsection
