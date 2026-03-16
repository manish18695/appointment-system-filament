<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; color: #333; background: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
        .header { background: #6366f1; color: #fff; padding: 32px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .body { padding: 32px; }
        .detail-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #eee; }
        .label { font-weight: bold; color: #555; }
        .footer { background: #f9fafb; padding: 20px; text-align: center; font-size: 13px; color: #888; }
        .badge { display: inline-block; background: #dcfce7; color: #16a34a; padding: 4px 12px; border-radius: 99px; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>✅ Booking Confirmed!</h1>
        <p style="margin:8px 0 0">Reference: <strong>{{ $booking->booking_reference }}</strong></p>
    </div>
    <div class="body">
        <p>Hi <strong>{{ $booking->name }}</strong>, your appointment has been confirmed.</p>

        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td class="label" style="padding:10px 0; border-bottom:1px solid #eee; width:40%">Service</td>
                <td style="padding:10px 0; border-bottom:1px solid #eee;">{{ $serviceName }}</td>
            </tr>
            <tr>
                <td class="label" style="padding:10px 0; border-bottom:1px solid #eee;">Date & Time</td>
                <td style="padding:10px 0; border-bottom:1px solid #eee;">{{ $slotTime }}</td>
            </tr>
            <tr>
                <td class="label" style="padding:10px 0; border-bottom:1px solid #eee;">Status</td>
                <td style="padding:10px 0; border-bottom:1px solid #eee;"><span class="badge">Confirmed</span></td>
            </tr>
            <tr>
                <td class="label" style="padding:10px 0;">Booking Reference</td>
                <td style="padding:10px 0;">{{ $booking->booking_reference }}</td>
            </tr>
        </table>

        <p style="margin-top:24px; color:#555;">
            Please arrive a few minutes early. If you need to cancel or reschedule, contact us as soon as possible.
        </p>
    </div>
    <div class="footer">
        This email was sent automatically. Please do not reply.
    </div>
</div>
</body>
</html>
