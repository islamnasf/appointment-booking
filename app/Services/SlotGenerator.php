<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Turns a service's weekly availability windows into bookable slots,
 * removing anything already booked, in the past, or too soon to book.
 */
class SlotGenerator
{
    public function __construct(
        public int $leadTimeMinutes = 30,
    ) {}

    /**
     * Bookable slots for one service on one day.
     *
     * @return array<int, array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, label: string}>
     */
    public function slotsFor(Service $service, CarbonInterface $date, ?Collection $booked = null): array
    {
        $date = $date->toImmutable()->startOfDay();
        $threshold = CarbonImmutable::now()->addMinutes($this->leadTimeMinutes);

        if ($date->addDay()->startOfDay()->lte($threshold)) {
            return [];
        }

        $windows = $service->availabilities
            ->where('weekday', $date->dayOfWeek)
            ->sortBy('start_time');

        if ($windows->isEmpty()) {
            return [];
        }

        $booked ??= $this->bookedFor($service, $date);
        $duration = max(5, (int) $service->duration_minutes);
        $slots = [];

        foreach ($windows as $window) {
            $cursor = $date->setTimeFromTimeString($window->start_time);
            $windowEnd = $date->setTimeFromTimeString($window->end_time);

            while ($cursor->addMinutes($duration)->lte($windowEnd)) {
                $slotStart = $cursor;
                $slotEnd = $cursor->addMinutes($duration);

                if ($slotStart->gt($threshold) && ! $this->overlaps($booked, $slotStart, $slotEnd)) {
                    $slots[] = [
                        'starts_at' => $slotStart,
                        'ends_at' => $slotEnd,
                        'label' => $slotStart->format('H:i'),
                    ];
                }

                $cursor = $slotEnd;
            }
        }

        return $slots;
    }

    /**
     * How many slots each day of the given month still has open.
     *
     * @return array<string, int> keyed by Y-m-d
     */
    public function availabilityForMonth(Service $service, CarbonInterface $month): array
    {
        $month = $month->toImmutable();
        $start = $month->startOfMonth()->startOfDay();
        $end = $month->endOfMonth()->endOfDay();

        $bookedByDay = $this->bookedBetween($service, $start, $end)
            ->groupBy(fn (Appointment $appointment) => $appointment->starts_at->toDateString());

        $availability = [];

        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $booked = $bookedByDay->get($day->toDateString(), collect());
            $count = count($this->slotsFor($service, $day, $booked));

            if ($count > 0) {
                $availability[$day->toDateString()] = $count;
            }
        }

        return $availability;
    }

    public function isSlotBookable(Service $service, CarbonInterface $startsAt): bool
    {
        foreach ($this->slotsFor($service, $startsAt->toImmutable()->startOfDay()) as $slot) {
            if ($slot['starts_at']->equalTo($startsAt->toImmutable())) {
                return true;
            }
        }

        return false;
    }

    protected function bookedFor(Service $service, CarbonImmutable $date): Collection
    {
        return $this->bookedBetween($service, $date->startOfDay(), $date->endOfDay());
    }

    protected function bookedBetween(Service $service, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $service->appointments()
            ->blocking()
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get(['starts_at', 'ends_at']);
    }

    protected function overlaps(Collection $booked, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return $booked->contains(
            fn (Appointment $appointment) => $appointment->starts_at->lt($end) && $appointment->ends_at->gt($start)
        );
    }
}
