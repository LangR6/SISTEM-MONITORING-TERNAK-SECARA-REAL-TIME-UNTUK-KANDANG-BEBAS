<?php

namespace App\Support;

use App\Models\Geofence;

class GeofenceStore
{
    private const DEFAULT_NAME = 'Kandang Utama';

    private const DEFAULT_POINTS = [
        [20, 26],
        [61, 17],
        [76, 47],
        [67, 82],
        [29, 78],
        [15, 52],
    ];

    /**
     * Mengambil geofence dari database.
     */
    public function get(): array
    {
        $geofence = Geofence::query()
            ->where('is_active', true)
            ->latest('id')
            ->first();

        $name = $geofence?->name ?? self::DEFAULT_NAME;

        $points = $geofence?->points;

        if (!is_array($points) || count($points) < 3) {
            $points = $this->defaultPoints();
        }

        return [
            'name' => $name,
            'points' => $points,
            'area_label' => MapProjection::areaLabel($points),
            'label_anchor' => MapProjection::labelAnchor($points),
        ];
    }

    /**
     * Menyimpan geofence ke database.
     */
    public function save(string $name, array $points): void
    {
        $normalized = array_map(function (array $point) {
            $lat = (float) $point['lat'];
            $lng = (float) $point['lng'];

            $xy = MapProjection::toXY($lat, $lng);

            return [
                'lat' => number_format($lat, 7, '.', ''),
                'lng' => number_format($lng, 7, '.', ''),
                'x' => $xy['x'],
                'y' => $xy['y'],
            ];
        }, array_values($points));

        $centerLat = array_sum(
            array_column($normalized, 'lat')
        ) / count($normalized);

        $centerLng = array_sum(
            array_column($normalized, 'lng')
        ) / count($normalized);

        $radius = 1;

        foreach ($normalized as $point) {
            $radius = max(
                $radius,
                (int) ceil($this->distance(
                    $centerLat,
                    $centerLng,
                    (float) $point['lat'],
                    (float) $point['lng']
                ))
            );
        }

        $geofence = Geofence::query()
            ->latest('id')
            ->first();

        if (!$geofence) {
            $geofence = new Geofence();
        }

        $geofence->fill([
            'name' => $name,
            'points' => $normalized,
            'center_latitude' => $centerLat,
            'center_longitude' => $centerLng,
            'radius_meters' => $radius,
            'is_active' => true,
        ]);

        $geofence->save();

        // Nonaktifkan geofence lain agar hanya satu area yang aktif.
        Geofence::query()
            ->where('id', '!=', $geofence->id)
            ->update(['is_active' => false]);
    }

    /**
     * Menghitung jarak dua koordinat dalam meter.
     */
    private function distance(
        float $lat1,
        float $lng1,
        float $lat2,
        float $lng2
    ): float {
        $earthRadius = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1))
            * cos(deg2rad($lat2))
            * sin($dLng / 2) ** 2;

        return $earthRadius * (
            2 * atan2(sqrt($a), sqrt(1 - $a))
        );
    }

    /**
     * Geofence bawaan desain.
     */
    private function defaultPoints(): array
    {
        return array_map(
            fn (array $point) => [
                ...MapProjection::toLatLng($point[0], $point[1]),
                'x' => $point[0],
                'y' => $point[1],
            ],
            self::DEFAULT_POINTS
        );
    }
}
