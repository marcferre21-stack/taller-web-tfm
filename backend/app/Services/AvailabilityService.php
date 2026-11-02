<?php

namespace App\Services;

use App\Models\Appointment;
use Carbon\CarbonImmutable;

/**
 * Calcula les franges horàries d'un dia i quines ja estan ocupades.
 * Simplificació d'aquesta versió: cada cita ocupa una sola franja.
 */
class AvailabilityService
{
    public function isBookableDate(CarbonImmutable $date): bool
    {
        $today = CarbonImmutable::today();
        $min = $today->addDays(config('taller.min_days_ahead'));
        $max = $today->addDays(config('taller.max_days_ahead'));

        return $date->betweenIncluded($min, $max)
            && in_array($date->dayOfWeek, config('taller.working_days'), true);
    }

    /** @return list<string> Hores d'inici del dia, p. ex. ["08:30", "09:00", ...] */
    public function slotTimes(): array
    {
        $step = (int) config('taller.slot_minutes');
        $times = [];

        foreach (config('taller.opening_blocks') as $block) {
            $cursor = CarbonImmutable::createFromFormat('H:i', $block['start']);
            $end = CarbonImmutable::createFromFormat('H:i', $block['end']);

            while ($cursor->addMinutes($step)->lte($end)) {
                $times[] = $cursor->format('H:i');
                $cursor = $cursor->addMinutes($step);
            }
        }

        return $times;
    }

    /** @return array<string,int> hora => nombre de cites actives */
    public function bookedCounts(CarbonImmutable $date): array
    {
        return Appointment::query()
            ->whereDate('date', $date->toDateString())
            ->where('status', '!=', Appointment::STATUS_CANCELLED)
            ->select('time')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('time')
            ->pluck('total', 'time')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    /** @return list<array{time:string, available:bool}> */
    public function availability(CarbonImmutable $date): array
    {
        if (! $this->isBookableDate($date)) {
            return [];
        }

        $capacity = (int) config('taller.capacity_per_slot');
        $booked = $this->bookedCounts($date);

        return array_map(
            fn (string $time) => [
                'time' => $time,
                'available' => ($booked[$time] ?? 0) < $capacity,
            ],
            $this->slotTimes(),
        );
    }
}
