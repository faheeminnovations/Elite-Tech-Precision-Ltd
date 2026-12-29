<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPM Schedule Response Confirmation</title>
</head>
<body style="margin:0; padding:0; background:#f1f5f9; font-family: Arial, Helvetica, sans-serif; color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9; padding:24px 12px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 8px 24px rgba(15,23,42,0.08);">
                    <!-- Logo Header -->
                    <tr>
                        <td align="center" style="padding:20px; border-bottom:3px solid #1e3a8a; background:#ffffff;">
                            @if(file_exists(public_path('images/elite-logo.png')))
                                <img src="{{ asset('images/elite-logo.png') }}" alt="Elite Tech Precision Limited" style="max-height:60px; display:block;">
                            @else
                                <h2 style="margin:0; color:#1e3a8a; font-size:20px; letter-spacing:0.5px;">ELITE TECH PRECISION LIMITED</h2>
                            @endif
                        </td>
                    </tr>

                    <!-- Banner -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); background-color:#0f172a; padding:22px 24px; color:#ffffff;">
                            <div style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#fbbf24; font-weight:bold; margin-bottom:6px;">
                                {{ $audience === 'customer' ? 'Response Confirmation' : 'Customer Response Alert' }}
                            </div>
                            <h1 style="margin:0; font-size:22px; font-weight:bold;">{{ $label }}</h1>
                            <div style="font-size:13px; color:#cbd5e1; margin-top:4px;">Contract Ref: {{ $contract->contract_ref ?: 'N/A' }}</div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:24px;">
                            @if($audience === 'customer')
                                <p style="margin:0 0 12px; font-size:14px;">Dear {{ $contract->customer_name ?: 'Valued Customer' }},</p>
                                <p style="margin:0 0 18px; font-size:14px; line-height:1.6;">
                                    Thank you for your response regarding your Preventive Maintenance (PPM) schedule. Your selection has been recorded in our system and cannot be changed online. If you need any assistance, please contact our service department.
                                </p>
                            @else
                                <p style="margin:0 0 18px; font-size:14px; line-height:1.6;">
                                    A customer has responded to their PPM schedule reminder. The system status has been automatically updated.
                                </p>
                            @endif

                            <!-- Status Badge -->
                            <div style="margin-bottom:18px;">
                                @php
                                    $badgeBg = match($responseValue) {
                                        'approved' => '#16a34a',
                                        'declined' => '#dc2626',
                                        default => '#d97706',
                                    };
                                @endphp
                                <span style="display:inline-block; background:{{ $badgeBg }}; color:#ffffff; padding:7px 14px; border-radius:6px; font-size:13px; font-weight:bold;">
                                    {{ $label }}
                                </span>
                            </div>

                            <!-- Details Table -->
                            <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; font-size:13px; margin-bottom:18px;">
                                <tr>
                                    <td style="border:1px solid #e2e8f0; background:#f8fafc; font-weight:bold; width:38%;">Contract Ref</td>
                                    <td style="border:1px solid #e2e8f0;">{{ $contract->contract_ref ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="border:1px solid #e2e8f0; background:#f8fafc; font-weight:bold;">Customer</td>
                                    <td style="border:1px solid #e2e8f0;">{{ $contract->customer_name ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="border:1px solid #e2e8f0; background:#f8fafc; font-weight:bold;">Site / Branch</td>
                                    <td style="border:1px solid #e2e8f0;">{{ $contract->site_name ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="border:1px solid #e2e8f0; background:#f8fafc; font-weight:bold;">Next PPM Due</td>
                                    <td style="border:1px solid #e2e8f0; font-weight:bold; color:#1e3a8a;">{{ optional($contract->next_ppm_due)->format('d M Y') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="border:1px solid #e2e8f0; background:#f8fafc; font-weight:bold;">Responded On</td>
                                    <td style="border:1px solid #e2e8f0;">{{ now()->format('d M Y, H:i') }}</td>
                                </tr>
                                @if($notes)
                                    <tr>
                                        <td style="border:1px solid #e2e8f0; background:#f8fafc; font-weight:bold;">Notes</td>
                                        <td style="border:1px solid #e2e8f0;">{{ $notes }}</td>
                                    </tr>
                                @endif
                            </table>

                            @if($audience === 'customer')
                                <p style="margin:0; font-size:13px; color:#475569;">
                                    Service Department: <strong>Elite Tech Precision Limited</strong><br>
                                    Email: <a href="mailto:info@elitedoors.ie" style="color:#1e3a8a;">info@elitedoors.ie</a> &middot; Tel: 045875406
                                </p>
                            @endif
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="background:#f8fafc; padding:14px 20px; border-top:1px solid #e2e8f0; font-size:12px; color:#64748b;">
                            Elite Tech Precision, Unit 2A, Stickins, Caragh, Naas, Co Kildare<br>
                            Tel: 045875406 | Email: info@elitedoors.ie | https://www.elitetechprecision.ie/
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
