<?php

namespace App\Services;

class CityBoundaryService
{
    public function normalize($coordinates): ?array
    {
        if (is_string($coordinates)) {
            $coordinates = json_decode($coordinates, true) ?: [];
        }

        if (! is_array($coordinates) || count($coordinates) < 3) {
            return null;
        }

        $normalized = [];
        foreach ($coordinates as $point) {
            if (! isset($point['lat'], $point['lng'])) {
                return null;
            }
            $normalized[] = [
                'lat' => (float) $point['lat'],
                'lng' => (float) $point['lng'],
            ];
        }

        return $normalized;
    }

    public function centroid(array $polygon): ?array
    {
        $n = count($polygon);
        if ($n < 3) {
            return null;
        }

        $lat = 0.0;
        $lng = 0.0;
        foreach ($polygon as $point) {
            $lat += (float) ($point['lat'] ?? 0);
            $lng += (float) ($point['lng'] ?? 0);
        }

        return [
            'lat' => $lat / $n,
            'lng' => $lng / $n,
        ];
    }

    public function contains(float $lat, float $lng, array $polygon): bool
    {
        $n = count($polygon);
        if ($n < 3) {
            return false;
        }

        $inside = false;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $yi = (float) ($polygon[$i]['lat'] ?? 0);
            $xi = (float) ($polygon[$i]['lng'] ?? 0);
            $yj = (float) ($polygon[$j]['lat'] ?? 0);
            $xj = (float) ($polygon[$j]['lng'] ?? 0);
            $denom = ($yj - $yi) ?: 1e-12;
            $intersect = (($yi > $lat) !== ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / $denom + $xi);
            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    public function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadius * asin(min(1, sqrt($a)));
    }

    /**
     * Distance from a point to a city. Zero when the point is inside the city polygon.
     */
    public function distanceToCity(
        float $lat,
        float $lng,
        ?array $polygon,
        $cityLat = null,
        $cityLng = null,
        $fallbackLat = null,
        $fallbackLng = null
    ): ?float {
        $polygon = is_array($polygon) ? $polygon : [];

        if (count($polygon) >= 3 && $this->contains($lat, $lng, $polygon)) {
            return 0.0;
        }

        if ($cityLat !== null && $cityLng !== null && $cityLat !== '' && $cityLng !== '') {
            return $this->haversineMeters($lat, $lng, (float) $cityLat, (float) $cityLng);
        }

        $centroid = $this->centroid($polygon);
        if ($centroid) {
            return $this->haversineMeters($lat, $lng, $centroid['lat'], $centroid['lng']);
        }

        if ($fallbackLat !== null && $fallbackLng !== null && (float) $fallbackLat != 0.0 && (float) $fallbackLng != 0.0) {
            return $this->haversineMeters($lat, $lng, (float) $fallbackLat, (float) $fallbackLng);
        }

        return null;
    }
}
