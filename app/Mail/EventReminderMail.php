<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\EventAttendee;
use App\Services\GeocodingService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $eventName;
    public string $locationLabel;
    public string $startsAt;
    public string $reminderLabel;

    public function __construct(
        public EventAttendee $attendee,
        public Event $event,
        public int $hoursUntil,
    ) {
        $payload = $event->payload ?? [];
        $this->eventName = $payload['name'] ?? 'Event';
        $this->reminderLabel = $hoursUntil >= 48 ? '3 days' : '24 hours';

        $location = app(GeocodingService::class)->nearest((float) $event->latitude, (float) $event->longitude);
        $this->locationLabel = $location['label'];

        $ts = (int) ($payload['schedule']['starts_at'] ?? $event->created_time ?? 0);
        $this->startsAt = $ts > 0
            ? Carbon::createFromTimestamp($ts, $location['timezone'])->format('D, M j Y · g:i A T')
            : 'TBD';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Reminder: {$this->eventName} is in {$this->reminderLabel}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.event-reminder');
    }
}
