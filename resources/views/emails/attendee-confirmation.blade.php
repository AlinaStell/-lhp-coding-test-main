<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>You're registered!</title>
    <style>
        body { margin: 0; padding: 0; background: #f4f4f5; font-family: ui-sans-serif, system-ui, sans-serif; color: #18181b; }
        .wrapper { max-width: 560px; margin: 40px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: linear-gradient(135deg, #7c3aed, #db2777); padding: 36px 40px; text-align: center; }
        .header h1 { margin: 0; color: #fff; font-size: 22px; font-weight: 700; letter-spacing: -.3px; }
        .header p { margin: 8px 0 0; color: rgba(255,255,255,.85); font-size: 14px; }
        .body { padding: 36px 40px; }
        .greeting { font-size: 16px; margin: 0 0 20px; }
        .event-card { background: #fafafa; border: 1px solid #e4e4e7; border-radius: 8px; padding: 20px 24px; margin-bottom: 24px; }
        .event-card h2 { margin: 0 0 12px; font-size: 18px; font-weight: 600; }
        .detail { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; font-size: 14px; color: #52525b; }
        .detail:last-child { margin-bottom: 0; }
        .label { font-weight: 600; color: #18181b; min-width: 72px; }
        .footer { padding: 20px 40px 32px; border-top: 1px solid #f4f4f5; text-align: center; font-size: 12px; color: #a1a1aa; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>You're on the list!</h1>
        <p>Your spot has been confirmed</p>
    </div>
    <div class="body">
        <p class="greeting">Hi {{ $attendee->name }},</p>
        <p style="color:#52525b;font-size:14px;margin:0 0 24px;">
            Great news — you've successfully registered for the event below. We'll send you a reminder as it gets closer.
        </p>
        <div class="event-card">
            <h2>{{ $eventName }}</h2>
            <div class="detail">
                <span class="label">When</span>
                <span>{{ $startsAt }}</span>
            </div>
            <div class="detail">
                <span class="label">Where</span>
                <span>{{ $locationLabel }}</span>
            </div>
            <div class="detail">
                <span class="label">Timezone</span>
                <span>{{ $timezone }}</span>
            </div>
        </div>
        <p style="font-size:13px;color:#71717a;margin:0;">
            Registered as <strong>{{ $attendee->email }}</strong>.
            If this wasn't you, you can safely ignore this email.
        </p>
    </div>
    <div class="footer">
        &copy; {{ date('Y') }} {{ config('app.name') }} &middot; All times are approximate.
    </div>
</div>
</body>
</html>
