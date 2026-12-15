<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Road-following path between a route's stops, for the Live Tracking map.
 *
 * Asks OSRM (free open-source routing on OpenStreetMap data, no API key)
 * for the driving path through the stops in order, and caches it for
 * 30 days. The cache key is built from the stop coordinates, so changing
 * a stop or its position gets a fresh path automatically.
 *
 * If OSRM can't be reached, it returns [] and the app draws straight
 * lines between the stops (same as before). A failure is remembered for
 * 10 minutes so the server doesn't keep retrying on every refresh.
 */
class RoadPathService
{
    private const OSRM_URL = 'https://router.project-osrm.org/route/v1/driving/';
    private const CACHE_DAYS = 30;
    private const RETRY_MINUTES = 10;

    /**
     * @param  Collection  $stops  rows with Latitude / Longitude, in order
     * @return array<int, array{0: float, 1: float}>  [[lat, lng], ...] or []
     */
    public function pathFor(Collection $stops): array
    {
        $points = $stops
            ->filter(fn ($stop) => $stop->Latitude !== null && $stop->Longitude !== null)
            ->map(fn ($stop) => [
                round((float) $stop->Latitude, 6),
                round((float) $stop->Longitude, 6),
            ])
            ->values();

        if ($points->count() < 2) {
            return [];
        }

        // OSRM wants "lng,lat;lng,lat;..."
        $coordinates = $points
            ->map(fn ($p) => $p[1] . ',' . $p[0])
            ->implode(';');

        $key = 'road_path_' . md5($coordinates);

        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout(6)
                ->withHeaders(['User-Agent' => 'StudyRide/1.0 (UMPSA FYP)'])
                ->get(self::OSRM_URL . $coordinates, [
                    'overview' => 'full',
                    'geometries' => 'geojson',
                ]);

            $line = $response->json('routes.0.geometry.coordinates');

            if (!$response->successful() || !is_array($line) || count($line) < 2) {
                throw new \RuntimeException('No route from OSRM (HTTP ' . $response->status() . ').');
            }

            // GeoJSON is [lng, lat] -> [lat, lng], ~1 m precision.
            $path = array_map(
                fn ($c) => [round((float) $c[1], 5), round((float) $c[0], 5)],
                $line
            );

            Cache::put($key, $path, now()->addDays(self::CACHE_DAYS));

            return $path;
        } catch (\Throwable $e) {
            Log::warning('Road path unavailable: ' . $e->getMessage());

            // Remember the failure for a while; the app draws straight lines.
            Cache::put($key, [], now()->addMinutes(self::RETRY_MINUTES));

            return [];
        }
    }
}