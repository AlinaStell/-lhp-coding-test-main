<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(EventImage::class)->orderBy('sort_order');
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(EventAttendee::class);
    }

    /**
     * Returns DB images when available, falls back to type-based placeholder paths.
     *
     * @return array<array{path: string, alt: string}>
     */
    public function getDisplayImagesAttribute(): array
    {
        $images = $this->relationLoaded('images') ? $this->images : collect();

        if ($images->isNotEmpty()) {
            return $images->map(fn ($img) => [
                'path' => asset($img->path),
                'alt' => $img->alt ?? $this->type,
            ])->all();
        }

        $type = $this->type ?? 'concert';

        return [
            ['path' => asset("images/events/{$type}-1.svg"), 'alt' => ucfirst($type)],
            ['path' => asset("images/events/{$type}-2.svg"), 'alt' => ucfirst($type)],
        ];
    }
}
