<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(SlotGenerator $slots): View
    {
        $services = Service::active()->orderBy('duration_minutes')->get();

        $nextAvailable = $services->mapWithKeys(function (Service $service) use ($slots) {
            foreach (range(0, 13) as $offset) {
                $day = CarbonImmutable::today()->addDays($offset);
                $available = $slots->slotsFor($service, $day);

                if ($available !== []) {
                    return [$service->id => [
                        'date' => $day,
                        'time' => $available[0]['label'],
                    ]];
                }
            }

            return [$service->id => null];
        });

        $featured = $services->first();
        $featuredSlots = [];

        if ($featured) {
            foreach (range(0, 13) as $offset) {
                $day = CarbonImmutable::today()->addDays($offset);
                $daySlots = $slots->slotsFor($featured, $day);

                if ($daySlots !== []) {
                    $featuredSlots = array_slice($daySlots, 0, 8);
                    break;
                }
            }
        }

        return view('home', [
            'services' => $services,
            'nextAvailable' => $nextAvailable,
            'featuredSlots' => $featuredSlots,
        ]);
    }
}
