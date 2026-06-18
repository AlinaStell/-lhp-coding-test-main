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

class AttendeeConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $eventName;
    public string $locationLabel;
    public string $startsAt;

    public function __construct(
        public EventAttendee $attendee,
        public Event $event,
    ) {
        $payload = $event->payload ?? [];
        $this->eventName = $payload['name'] ?? 'Event';

        $location = app(GeocodingService::class)->nearest((float) $event->latitude, (float) $event->longitude);
        $this->locationLabel = $location['label'];

        $ts = (int) ($payload['schedule']['starts_at'] ?? $event->created_time ?? 0);
        $this->startsAt = $ts > 0
            ? Carbon::createFromTimestamp($ts, $location['timezone'])->format('D, M j Y · g:i A T')
            : 'TBD';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You're registered: {$this->eventName}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.attendee-confirmation');
    }
}
