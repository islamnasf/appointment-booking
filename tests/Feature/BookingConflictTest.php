<?php

namespace Tests\Feature;

use App\Exceptions\SlotUnavailableException;
use App\Livewire\BookingWizard;
use App\Models\Appointment;
use App\Models\Service;
use App\Services\BookingService;
use App\Services\SlotGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookingConflictTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_slot_that_was_just_booked_disappears_from_the_available_list(): void
    {
        Mail::fake();

        $service = Service::factory()->withWeekdayAvailability()->create(['duration_minutes' => 30]);
        $date = now()->addDays(3)->startOfDay();

        $before = collect(app(SlotGenerator::class)->slotsFor($service, $date))->pluck('label');
        $this->assertContains('10:00', $before);

        Appointment::factory()->create([
            'service_id' => $service->id,
            'starts_at' => $date->copy()->setTime(10, 0),
            'ends_at' => $date->copy()->setTime(10, 30),
        ]);

        $after = collect(app(SlotGenerator::class)->slotsFor($service, $date))->pluck('label');

        $this->assertNotContains('10:00', $after);
        $this->assertContains('10:30', $after);
    }

    #[Test]
    public function booking_the_same_slot_twice_is_refused(): void
    {
        Mail::fake();

        $service = Service::factory()->withWeekdayAvailability()->create(['duration_minutes' => 30]);
        $date = now()->addDays(3)->startOfDay();

        $booking = app(BookingService::class);

        $booking->book($service, $date->setTime(10, 0), [
            'customer_name' => 'First Customer',
            'customer_email' => 'first@example.com',
        ]);

        $this->expectException(SlotUnavailableException::class);

        $booking->book($service, $date->setTime(10, 0), [
            'customer_name' => 'Second Customer',
            'customer_email' => 'second@example.com',
        ]);
    }

    #[Test]
    public function an_overlapping_appointment_is_refused_even_when_it_starts_mid_slot(): void
    {
        Mail::fake();

        $service = Service::factory()->withWeekdayAvailability()->create(['duration_minutes' => 60]);
        $date = now()->addDays(3)->startOfDay();

        $booking = app(BookingService::class);

        $booking->book($service, $date->setTime(10, 0), [
            'customer_name' => 'First Customer',
            'customer_email' => 'first@example.com',
        ]);

        $this->expectException(SlotUnavailableException::class);

        $booking->book($service, $date->setTime(10, 30), [
            'customer_name' => 'Late Customer',
            'customer_email' => 'late@example.com',
        ]);
    }

    #[Test]
    public function cancelling_an_appointment_frees_the_slot_again(): void
    {
        Mail::fake();

        $service = Service::factory()->withWeekdayAvailability()->create(['duration_minutes' => 30]);
        $date = now()->addDays(3)->startOfDay();

        $booking = app(BookingService::class);

        $appointment = $booking->book($service, $date->setTime(11, 0), [
            'customer_name' => 'First Customer',
            'customer_email' => 'first@example.com',
        ]);

        $this->assertNotContains(
            '11:00',
            collect(app(SlotGenerator::class)->slotsFor($service, $date))->pluck('label')
        );

        $booking->cancel($appointment);

        $this->assertContains(
            '11:00',
            collect(app(SlotGenerator::class)->slotsFor($service, $date))->pluck('label')
        );
    }

    #[Test]
    public function the_wizard_reports_a_friendly_error_when_the_slot_is_taken_between_steps(): void
    {
        Mail::fake();

        $service = Service::factory()->withWeekdayAvailability()->create(['duration_minutes' => 30]);
        $date = now()->addDays(3)->startOfDay();

        $component = Livewire::test(BookingWizard::class)
            ->call('selectService', $service->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectTime', '12:00')
            ->set('customerName', 'Slow Customer')
            ->set('customerEmail', 'slow@example.com');

        Appointment::factory()->create([
            'service_id' => $service->id,
            'starts_at' => $date->copy()->setTime(12, 0),
            'ends_at' => $date->copy()->setTime(12, 30),
        ]);

        $component->call('book')->assertHasErrors(['slot']);

        $this->assertSame(1, Appointment::count());
    }
}
