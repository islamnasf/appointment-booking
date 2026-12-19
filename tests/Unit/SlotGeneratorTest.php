<?php

namespace Tests\Unit;

use App\Models\Service;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SlotGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function it_splits_an_availability_window_into_slots_of_the_service_duration(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-21 08:00')); // a Monday

        $service = Service::factory()->withWeekdayAvailability(1, '09:00', '11:00')->create(['duration_minutes' => 30]);

        $labels = collect(app(SlotGenerator::class)->slotsFor($service, CarbonImmutable::parse('2026-12-21')))
            ->pluck('label')
            ->all();

        $this->assertSame(['09:00', '09:30', '10:00', '10:30'], $labels);
    }

    #[Test]
    public function it_skips_slots_inside_the_booking_lead_time(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-21 09:00')); // a Monday

        $service = Service::factory()->withWeekdayAvailability(1, '09:00', '11:00')->create(['duration_minutes' => 30]);

        $labels = collect(app(SlotGenerator::class)->slotsFor($service, CarbonImmutable::parse('2026-12-21')))
            ->pluck('label')
            ->all();

        // 09:00 and 09:30 are within the 30 minute lead time.
        $this->assertSame(['10:00', '10:30'], $labels);
    }

    #[Test]
    public function a_day_without_a_window_has_no_slots(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-21 08:00'));

        $service = Service::factory()->withWeekdayAvailability(1)->create();

        $this->assertSame([], app(SlotGenerator::class)->slotsFor($service, CarbonImmutable::parse('2026-12-26'))); // Saturday
    }

    #[Test]
    public function the_month_map_counts_open_slots_per_day(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 08:00'));

        $service = Service::factory()->withWeekdayAvailability(1, '09:00', '12:00')->create(['duration_minutes' => 60]);

        $availability = app(SlotGenerator::class)->availabilityForMonth($service, CarbonImmutable::parse('2026-12-01'));

        // December 2026 has four Mondays after the 1st: 7, 14, 21, 28.
        $this->assertSame(3, $availability['2026-12-07']);
        $this->assertArrayNotHasKey('2026-12-08', $availability);
    }
}
