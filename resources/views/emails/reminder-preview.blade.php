<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 8px 24px rgba(15,23,42,0.06);">
                    <!-- Header with Logo -->
                    <tr>
                        <td style="padding:22px 28px;border-bottom:3px solid #1e3a8a;background:#ffffff;" align="center">
                            @if(file_exists(public_path('images/elite-logo.png')))
                                <img src="{{ $message->embed(public_path('images/elite-logo.png')) }}" alt="Elite Tech Precision Limited" style="max-height:68px;width:auto;display:block;">
                            @else
                                <strong style="font-size:20px;color:#1e3a8a;">ELITE TECH PRECISION LIMITED</strong>
                            @endif
                        </td>
                    </tr>
                    <!-- Banner -->
                    <tr>
                        <td style="background:#0f172a;padding:18px 28px;color:#ffffff;">
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#fbbf24;font-weight:bold;margin-bottom:4px;">
                                {{ $badge }}
                            </div>
                            <div style="font-size:20px;font-weight:bold;">
                                {{ $title }}
                            </div>
                        </td>
                    </tr>
                    <!-- Body -->
                    <tr>
                        <td style="padding:24px 28px;">
                            <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;color:#334155;">
                                {{ $intro }}
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;margin-bottom:18px;">
                                @foreach($details as $label => $value)
                                    <tr>
                                        <td style="padding:10px 14px;background:#f8fafc;border-bottom:1px solid #e2e8f0;font-size:13px;font-weight:bold;color:#475569;width:40%;">
                                            {{ $label }}
                                        </td>
                                        <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#0f172a;">
                                            {{ $value }}
                                        </td>
                                    </tr>
                                @endforeach
                            </table>

                            <p style="margin:0;font-size:12px;color:#64748b;line-height:1.5;">
                                This is a <strong>test preview email</strong> sent exclusively to your testing address. No customer emails were notified.
                            </p>
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc;padding:14px 28px;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;text-align:center;">
                            PMP APP &middot; Elite Tech Precision Limited &middot; Ireland
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
