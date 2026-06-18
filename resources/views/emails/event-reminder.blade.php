<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Event Reminder</title>
    <style>
        body { margin: 0; padding: 0; background: #f4f4f5; font-family: ui-sans-serif, system-ui, sans-serif; color: #18181b; }
        .wrapper { max-width: 560px; margin: 40px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: linear-gradient(135deg, #0ea5e9, #6366f1); padding: 36px 40px; text-align: center; }
        .header h1 { margin: 0; color: #fff; font-size: 22px; font-weight: 700; letter-spacing: -.3px; }
        .header p { margin: 8px 0 0; color: rgba(255,255,255,.85); font-size: 14px; }
        .badge { display: inline-block; background: rgba(255,255,255,.2); color: #fff; border-radius: 20px; padding: 4px 14px; font-size: 13px; font-weight: 600; margin-top: 12px; }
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
        <h1>See you soon!</h1>
        <p>Your event is coming up</p>
        <div class="badge">{{ $reminderLabel }} to go</div>
    </div>
    <div class="body">
        <p class="greeting">Hi {{ $attendee->name }},</p>
        <p style="color:#52525b;font-size:14px;margin:0 0 24px;">
            This is a friendly reminder that an event you registered for is starting in
            <strong>{{ $reminderLabel }}</strong>. Don't forget to mark your calendar!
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
            You registered as <strong>{{ $attendee->email }}</strong>.
        </p>
    </div>
    <div class="footer">
        &copy; {{ date('Y') }} {{ config('app.name') }} &middot; All times are approximate.
    </div>
</div>
</body>
</html>
