<?php

namespace App\Services;

class GeocodingService
{
    // covers the main seed anchors — anything in between will snap to the nearest one
    private const CITIES = [
        ['lat' => 51.5074, 'lng' => -0.1278,    'city' => 'London',        'country' => 'GB', 'timezone' => 'Europe/London'],
        ['lat' => 48.8566, 'lng' => 2.3522,     'city' => 'Paris',         'country' => 'FR', 'timezone' => 'Europe/Paris'],
        ['lat' => 52.5200, 'lng' => 13.4050,    'city' => 'Berlin',        'country' => 'DE', 'timezone' => 'Europe/Berlin'],
        ['lat' => 41.9028, 'lng' => 12.4964,    'city' => 'Rome',          'country' => 'IT', 'timezone' => 'Europe/Rome'],
        ['lat' => 52.3676, 'lng' => 4.9041,     'city' => 'Amsterdam',     'country' => 'NL', 'timezone' => 'Europe/Amsterdam'],
        ['lat' => 41.3851, 'lng' => 2.1734,     'city' => 'Barcelona',     'country' => 'ES', 'timezone' => 'Europe/Madrid'],
        ['lat' => 48.2082, 'lng' => 16.3738,    'city' => 'Vienna',        'country' => 'AT', 'timezone' => 'Europe/Vienna'],
        ['lat' => 59.3293, 'lng' => 18.0686,    'city' => 'Stockholm',     'country' => 'SE', 'timezone' => 'Europe/Stockholm'],

        ['lat' => 40.7128, 'lng' => -74.0060,  'city' => 'New York',      'country' => 'US', 'timezone' => 'America/New_York'],
        ['lat' => 34.0522, 'lng' => -118.2437,  'city' => 'Los Angeles',   'country' => 'US', 'timezone' => 'America/Los_Angeles'],
        ['lat' => 41.8781, 'lng' => -87.6298,   'city' => 'Chicago',       'country' => 'US', 'timezone' => 'America/Chicago'],
        ['lat' => 29.7604, 'lng' => -95.3698,   'city' => 'Houston',       'country' => 'US', 'timezone' => 'America/Chicago'],
        ['lat' => 37.7749, 'lng' => -122.4194,  'city' => 'San Francisco', 'country' => 'US', 'timezone' => 'America/Los_Angeles'],
        ['lat' => 47.6062, 'lng' => -122.3321,  'city' => 'Seattle',       'country' => 'US', 'timezone' => 'America/Los_Angeles'],

        ['lat' => 35.6762, 'lng' => 139.6503,   'city' => 'Tokyo',         'country' => 'JP', 'timezone' => 'Asia/Tokyo'],
        ['lat' => 1.3521,  'lng' => 103.8198,   'city' => 'Singapore',     'country' => 'SG', 'timezone' => 'Asia/Singapore'],
        ['lat' => 25.2048, 'lng' => 55.2708,    'city' => 'Dubai',         'country' => 'AE', 'timezone' => 'Asia/Dubai'],
        ['lat' => -33.8688,'lng' => 151.2093,   'city' => 'Sydney',        'country' => 'AU', 'timezone' => 'Australia/Sydney'],
    ];

    public function nearest(float $lat, float $lng): array
    {
        $best = null;
        $minDist = PHP_FLOAT_MAX;

        foreach (self::CITIES as $city) {
            $dist = ($lat - $city['lat']) ** 2 + ($lng - $city['lng']) ** 2;
            if ($dist < $minDist) {
                $minDist = $dist;
                $best = $city;
            }
        }

        return [
            'city' => $best['city'],
            'country' => $best['country'],
            'timezone' => $best['timezone'],
            'label' => "{$best['city']}, {$best['country']}",
        ];
    }

    public function allCities(): array
    {
        return array_map(fn ($c) => [
            'city' => $c['city'],
            'country' => $c['country'],
            'lat' => $c['lat'],
            'lng' => $c['lng'],
        ], self::CITIES);
    }
}
