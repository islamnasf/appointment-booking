<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(12),
            'duration_minutes' => 30,
            'price' => fake()->randomFloat(2, 20, 200),
            'color' => '#0f766e',
            'is_active' => true,
        ];
    }

    public function withWeekdayAvailability(int $weekday = null, string $start = '09:00', string $end = '17:00'): static
    {
        return $this->afterCreating(function (Service $service) use ($weekday, $start, $end) {
            foreach ($weekday === null ? range(0, 6) : [$weekday] as $day) {
                $service->availabilities()->create([
                    'weekday' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                ]);
            }
        });
    }
}
