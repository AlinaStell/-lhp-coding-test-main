<?php

namespace App\Http\Controllers;

use App\Mail\AttendeeConfirmationMail;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class EventAttendeeController extends Controller
{
    public function store(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $exists = EventAttendee::where('event_id', $event->id)
            ->where('email', $data['email'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'email' => ['This email is already registered for this event.'],
            ]);
        }

        $attendee = EventAttendee::create([
            'event_id' => $event->id,
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        Mail::to($attendee->email)->send(new AttendeeConfirmationMail($attendee, $event));

        return response()->json([
            'message' => "You're registered! A confirmation has been sent to {$attendee->email}.",
        ], 201);
    }

    public function index(Event $event): JsonResponse
    {
        return response()->json([
            'count' => $event->attendees()->count(),
        ]);
    }
}
