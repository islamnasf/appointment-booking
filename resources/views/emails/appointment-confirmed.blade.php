<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Appointment confirmed</title>
</head>
<body style="margin:0; padding:0; background:#f6f8fb; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f8fb; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; background:#ffffff; border:1px solid #e4e8ef; border-radius: 14px; overflow: hidden;">
                    <tr>
                        <td style="background: linear-gradient(135deg, #0f766e, #0b4f4a); padding: 26px 30px;">
                            <div style="color:#ffffff; font-size: 18px; font-weight: 700; letter-spacing: -0.02em;">Cadence</div>
                            <div style="color:#a7f3d0; font-size: 13px; margin-top: 4px;">Appointment booking</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px;">
                            <h1 style="margin: 0 0 8px; font-size: 21px; color:#0b1220;">You're booked, {{ $appointment->customer_name }}.</h1>
                            <p style="margin: 0 0 22px; color:#64748b; font-size: 14px; line-height: 1.6;">
                                Your appointment is reserved. Keep this email for your reference.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e4e8ef; border-radius: 10px;">
                                <tr>
                                    <td style="padding: 12px 16px; border-bottom: 1px solid #e4e8ef; color:#64748b; font-size: 13px;">Reference</td>
                                    <td style="padding: 12px 16px; border-bottom: 1px solid #e4e8ef; text-align: right; font-weight: 600; font-size: 13px; color:#0b1220;">{{ $appointment->reference }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 16px; border-bottom: 1px solid #e4e8ef; color:#64748b; font-size: 13px;">Service</td>
                                    <td style="padding: 12px 16px; border-bottom: 1px solid #e4e8ef; text-align: right; font-weight: 600; font-size: 13px; color:#0b1220;">{{ $appointment->service->name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 16px; border-bottom: 1px solid #e4e8ef; color:#64748b; font-size: 13px;">Date</td>
                                    <td style="padding: 12px 16px; border-bottom: 1px solid #e4e8ef; text-align: right; font-weight: 600; font-size: 13px; color:#0b1220;">{{ $appointment->starts_at->format('l, F j, Y') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 16px; border-bottom: 1px solid #e4e8ef; color:#64748b; font-size: 13px;">Time</td>
                                    <td style="padding: 12px 16px; border-bottom: 1px solid #e4e8ef; text-align: right; font-weight: 600; font-size: 13px; color:#0b1220;">{{ $appointment->starts_at->format('H:i') }} – {{ $appointment->ends_at->format('H:i') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 16px; color:#64748b; font-size: 13px;">Duration</td>
                                    <td style="padding: 12px 16px; text-align: right; font-weight: 600; font-size: 13px; color:#0b1220;">{{ $appointment->service->duration_minutes }} minutes</td>
                                </tr>
                            </table>

                            <p style="margin: 22px 0 0; color:#64748b; font-size: 13px; line-height: 1.6;">
                                Need to change something? Reply to this email or cancel from your account.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 18px 30px; background:#fbfcfe; border-top:1px solid #e4e8ef; color:#94a3b8; font-size: 12px;">
                            Sent by Cadence · a demo booking system built with Laravel and Livewire.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
