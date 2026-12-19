<?php

namespace Tests\Feature;

use App\Livewire\BookingWizard;
use App\Mail\AppointmentConfirmed;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_guest_can_book_an_open_slot_and_gets_a_confirmation_email(): void
    {
        Mail::fake();

        $service = Service::factory()->withWeekdayAvailability()->create(['duration_minutes' => 30]);
        $date = now()->addDays(3)->startOfDay();

        Livewire::test(BookingWizard::class)
            ->call('selectService', $service->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectTime', '10:00')
            ->set('customerName', 'Nadia Samir')
            ->set('customerEmail', 'nadia@example.com')
            ->set('customerPhone', '+201000000002')
            ->call('book')
            ->assertHasNoErrors()
            ->assertSet('bookedReference', fn ($reference) => is_string($reference) && str_starts_with($reference, 'BK-'));

        $appointment = Appointment::sole();

        $this->assertSame('Nadia Samir', $appointment->customer_name);
        $this->assertSame(Appointment::STATUS_PENDING, $appointment->status);
        $this->assertSame($date->toDateString().' 10:00:00', $appointment->starts_at->toDateTimeString());
        $this->assertSame($date->toDateString().' 10:30:00', $appointment->ends_at->toDateTimeString());

        Mail::assertSent(AppointmentConfirmed::class, function (AppointmentConfirmed $mail) use ($appointment) {
            return $mail->appointment->is($appointment) && $mail->hasTo('nadia@example.com');
        });
    }

    #[Test]
    public function the_booking_wizard_rejects_incomplete_details(): void
    {
        Mail::fake();

        $service = Service::factory()->withWeekdayAvailability()->create();
        $date = now()->addDays(3)->startOfDay();

        Livewire::test(BookingWizard::class)
            ->call('selectService', $service->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectTime', '10:00')
            ->call('book')
            ->assertHasErrors(['customerName', 'customerEmail']);

        $this->assertSame(0, Appointment::count());
    }

    #[Test]
    public function a_logged_in_customer_has_their_appointment_linked_to_their_account(): void
    {
        Mail::fake();

        $service = Service::factory()->withWeekdayAvailability()->create();
        $user = User::factory()->create();
        $date = now()->addDays(4)->startOfDay();

        $this->actingAs($user);

        Livewire::test(BookingWizard::class)
            ->call('selectService', $service->id)
            ->call('selectDate', $date->toDateString())
            ->call('selectTime', '09:30')
            ->set('customerName', $user->name)
            ->set('customerEmail', $user->email)
            ->call('book')
            ->assertHasNoErrors();

        $this->assertSame($user->id, Appointment::sole()->user_id);
    }
}
