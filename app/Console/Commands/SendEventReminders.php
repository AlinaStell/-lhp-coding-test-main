<?php

namespace App\Console\Commands;

use App\Mail\EventReminderMail;
use App\Models\EventAttendee;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Send 3-day and 24-hour reminder emails to event attendees';

    public function handle(): int
    {
        $now = time();
        $sent = 0;

        // 3-day reminder — catch anyone in a ±1h window around the 72h mark
        EventAttendee::where('reminder_3d_sent', false)
            ->whereHas('event', fn ($q) => $q->whereBetween('created_time', [$now + 71 * 3600, $now + 73 * 3600]))
            ->with('event')
            ->chunkById(100, function ($batch) use (&$sent) {
                foreach ($batch as $attendee) {
                    Mail::to($attendee->email)->send(new EventReminderMail($attendee, $attendee->event, 72));
                    $attendee->update(['reminder_3d_sent' => true]);
                    $sent++;
                }
            });

        // 24-hour reminder
        EventAttendee::where('reminder_24h_sent', false)
            ->whereHas('event', fn ($q) => $q->whereBetween('created_time', [$now + 23 * 3600, $now + 25 * 3600]))
            ->with('event')
            ->chunkById(100, function ($batch) use (&$sent) {
                foreach ($batch as $attendee) {
                    Mail::to($attendee->email)->send(new EventReminderMail($attendee, $attendee->event, 24));
                    $attendee->update(['reminder_24h_sent' => true]);
                    $sent++;
                }
            });

        $this->info("Sent {$sent} reminder email(s).");

        return self::SUCCESS;
    }
}
