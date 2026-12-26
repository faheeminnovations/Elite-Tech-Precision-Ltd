<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPM Schedule Reminder — {{ $contract->contract_ref }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; color: #1e293b; line-height: 1.6;">
    @php
        $portalUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'portal.reminder.show',
            now()->addDays(30),
            ['contract' => $contract->id]
        );
    @endphp
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f1f5f9; padding: 28px 12px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 14px; overflow: hidden; box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08); border: 1px solid #e2e8f0;">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); background-color: #0f172a; padding: 26px 32px; color: #ffffff;">
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.4px; color: #fbbf24; margin-bottom: 6px;">
                                Elite Tech Precision Limited &middot; Ireland
                            </div>
                            <h1 style="margin: 0; font-size: 22px; font-weight: 700; color: #ffffff;">
                                PPM Schedule Reminder
                            </h1>
                            <div style="font-size: 13px; color: #cbd5e1; margin-top: 4px;">
                                Contract Reference: <strong style="color: #ffffff;">{{ $contract->contract_ref }}</strong>
                            </div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding: 28px 32px;">
                            <p style="margin: 0 0 14px; font-size: 15px;">Hello <strong>{{ $contract->customer_name }}</strong>,</p>
                            <p style="margin: 0 0 22px; font-size: 14px; color: #475569;">
                                This is a friendly reminder regarding your upcoming Planned Preventative Maintenance (PPM) schedule. Please review the details below and confirm your availability.
                            </p>

                            <!-- Details Table -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 24px; font-size: 13.5px;">
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; font-weight: 600; color: #475569; width: 42%;">Contract Reference</td>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; color: #0f172a; font-weight: 600;">{{ $contract->contract_ref }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; font-weight: 600; color: #475569;">Customer</td>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; color: #0f172a;">{{ $contract->customer_name }}</td>
                                </tr>
                                @if($contract->site)
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; font-weight: 600; color: #475569;">Site / Branch</td>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; color: #0f172a;">{{ $contract->site->site_name }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; font-weight: 600; color: #475569;">Region</td>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; color: #0f172a;">{{ $contract->region?->name ?? $contract->area ?? '—' }}</td>
                                </tr>
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; font-weight: 600; color: #475569;">PPM Frequency</td>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; color: #0f172a;">{{ $contract->frequency ?: '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; font-weight: 600; color: #475569;">Next PPM Due</td>
                                    <td style="padding: 11px 14px; border-bottom: 1px solid #e2e8f0; color: #1d4ed8; font-weight: 700;">{{ $contract->next_ppm_due?->format('d M Y, h:i A') ?? '—' }}</td>
                                </tr>
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 11px 14px; font-weight: 600; color: #475569;">Status</td>
                                    <td style="padding: 11px 14px;">
                                        <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; background-color: #dbeafe; color: #1e40af; font-size: 12px; font-weight: 600;">
                                            {{ ucfirst($contract->status ?? 'active') }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            @if($contract->notes)
                            <div style="background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 4px; margin-bottom: 24px; font-size: 13px; color: #78350f;">
                                <strong style="display: block; margin-bottom: 4px;">Notes:</strong>
                                {{ $contract->notes }}
                            </div>
                            @endif

                            <!-- CTA Button -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 24px 0 18px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $portalUrl }}" style="display: inline-block; background-color: #f59e0b; color: #0f172a; text-decoration: none; font-weight: 700; font-size: 14px; padding: 13px 28px; border-radius: 8px; box-shadow: 0 2px 6px rgba(245, 158, 11, 0.35);">
                                            Accept / Respond to PPM Schedule
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0; font-size: 12px; color: #64748b; text-align: center;">
                                Use the secure link above to accept, reschedule, or request a callback. This link is valid for 30 days.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 18px 32px; text-align: center; font-size: 12px; color: #64748b;">
                            <strong>Elite Tech Precision Limited</strong> &middot; Ireland<br>
                            This is an automated PPM reminder. Please reply or use the button above if you need assistance.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
