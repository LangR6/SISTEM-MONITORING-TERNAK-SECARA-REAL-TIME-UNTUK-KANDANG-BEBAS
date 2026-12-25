<?php

namespace App\Support;

use App\Enums\LivestockStatus;
use App\Models\Animal;
use Illuminate\Support\Collection;

class LivestockRepository
{
    public const LAST_SYNC = '09:15';
    /**
     * Mengambil data ternak dari database.
     */
    public function all(): Collection
    {
        return Animal::with([
            'tracker.currentLocation',
        ])->get()->map(function (Animal $animal) {

            $tracker = $animal->tracker;
            $location = $tracker?->currentLocation;

            // Tracker dianggap offline jika tidak ada lokasi,
            // tidak aktif, atau tidak mengirim data lebih dari 30 menit.
            $isOffline = !$tracker
                || $tracker->status !== 'aktif'
                || !$location
                || !$tracker->last_seen_at
                || $tracker->last_seen_at->lt(now()->subMinutes(30));

            if ($isOffline) {
                $status = LivestockStatus::Offline;
            } elseif ($location->is_inside_geofence === null) {
                $status = LivestockStatus::Offline;
            } else {
                $status = $location->is_inside_geofence
                    ? LivestockStatus::Inside
                    : LivestockStatus::Outside;
            }

            $lat = $location
                ? (float) $location->latitude
                : null;

            $lng = $location
                ? (float) $location->longitude
                : null;

            $position = ($lat !== null && $lng !== null)
                ? MapProjection::toXY($lat, $lng)
                : ['x' => null, 'y' => null];

            return [
                'id' => $animal->animal_code,
                'type' => $animal->species,
                'name' => $animal->name,
                'status' => $status,
                'time' => $location?->recorded_at?->format('H:i') ?? '-',
                'x' => $position['x'],
                'y' => $position['y'],
                'lat' => $lat,
                'lng' => $lng,
            ];
        })->values();
    }

    /**
     * Mencari ternak berdasarkan kode ternak.
     */
    public function find(?string $id): ?array
    {
        return $this->all()->firstWhere('id', $id);
    }

    /**
     * Menghitung ringkasan dashboard.
     */
    public function summary(): array
    {
        $all = $this->all();

        $count = fn (LivestockStatus $status) =>
            $all->where('status', $status)->count();

        $total = $all->count();
        $inside = $count(LivestockStatus::Inside);

        return [
            'total' => $total,
            'inside' => $inside,
            'outside' => $count(LivestockStatus::Outside),
            'offline' => $count(LivestockStatus::Offline),
            'inside_percent' => $total
                ? (int) round(($inside / $total) * 100)
                : 0,
        ];
    }

    /**
     * Menyiapkan data ternak untuk JavaScript.
     */
    public function forJs(): array
    {
        return $this->all()
            ->mapWithKeys(fn (array $animal) => [
                $animal['id'] => [
                    'id' => $animal['id'],
                    'type' => $animal['type'],
                    'status' => $animal['status']->value,
                    'statusLabel' => $animal['status']->label(),
                    'time' => $animal['time'],
                    'lat' => $animal['lat'],
                    'lng' => $animal['lng'],
                ],
            ])
            ->all();
    }
}
