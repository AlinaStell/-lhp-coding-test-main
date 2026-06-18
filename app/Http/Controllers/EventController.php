<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __construct(private readonly GeocodingService $geocoding) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Events/Index', [
            'filters' => [
                'status' => $request->status,
                'from' => $request->input('from', '2023-01-01'),
            ],
            'statuses' => ['draft', 'published', 'cancelled', 'sold_out'],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $start = microtime(true);

        $events = Event::with(['user', 'images'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->from, fn ($q, $d) => $q->where('created_time', '>=', strtotime($d)))
            ->when($request->to, fn ($q, $d) => $q->where('created_time', '<=', strtotime($d) + 86399))
            ->when($request->lat && $request->lng, function ($q) use ($request) {
                // bounding box ~0.9° ≈ 100 km
                $radius = (float) $request->input('radius', 0.9);
                $lat = (float) $request->lat;
                $lng = (float) $request->lng;
                $q->whereBetween('latitude', [$lat - $radius, $lat + $radius])
                    ->whereBetween('longitude', [$lng - $radius, $lng + $radius]);
            })
            ->orderByDesc('created_time')
            ->paginate(24)
            ->withQueryString();

        $geo = $this->geocoding;

        $items = collect($events->items())->map(function (Event $event) use ($geo) {
            $payload = $event->payload ?? [];
            $startsTs = (int) ($payload['schedule']['starts_at'] ?? $event->created_time ?? 0);

            return [
                'id' => $event->id,
                'type' => $event->type,
                'status' => $event->status,
                'name' => $payload['name'] ?? 'Untitled Event',
                'description' => $payload['description'] ?? '',
                'venue' => $payload['venue']['name'] ?? null,
                'pricing' => [
                    'currency' => $payload['pricing']['currency'] ?? 'USD',
                    'min_price' => $payload['pricing']['min_price'] ?? '0',
                ],
                'starts_at' => $startsTs,
                'location' => $geo->nearest((float) $event->latitude, (float) $event->longitude),
                'images' => $event->display_images,
                // used by the table view
                'user' => $event->user ? ['id' => $event->user->id, 'name' => $event->user->name] : null,
            ];
        });

        return response()->json([
            'data' => $items,
            'current_page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'total' => $events->total(),
            'stats' => [
                'ms' => (int) round((microtime(true) - $start) * 1000),
                'bytes' => strlen((string) json_encode($items)),
            ],
        ]);
    }

    public function show(Event $event): Response
    {
        $event->load('user');

        return Inertia::render('Events/Show', [
            'event' => $event,
        ]);
    }

    public function visual1(): Response
    {
        return Inertia::render('Events/VisualOne', [
            'cities' => $this->geocoding->allCities(),
            'statuses' => ['published', 'sold_out', 'draft', 'cancelled'],
        ]);
    }

    public function visual2(): Response
    {
        return Inertia::render('Events/VisualTwo', [
            'cities' => $this->geocoding->allCities(),
            'statuses' => ['published', 'sold_out', 'draft', 'cancelled'],
        ]);
    }
}
