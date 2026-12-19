<?php

namespace Tests\Feature;

use App\Livewire\Admin\BookingBoard;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    #[Test]
    public function customers_cannot_open_the_dashboard(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    #[Test]
    public function staff_can_open_the_dashboard_and_see_bookings(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        $service = Service::factory()->create();
        $appointment = Appointment::factory()->create([
            'service_id' => $service->id,
            'customer_name' => 'Rania Mostafa',
            'starts_at' => now()->addDay()->setTime(11, 0),
            'ends_at' => now()->addDay()->setTime(11, 30),
        ]);

        $this->actingAs($staff)->get('/admin')->assertOk()->assertSee('Rania Mostafa');

        Livewire::actingAs($staff)
            ->test(BookingBoard::class)
            ->call('show', 'list')
            ->assertSee('Rania Mostafa');
    }

    #[Test]
    public function only_an_admin_can_manage_services(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($staff)->get('/admin/services')->assertForbidden();
        $this->actingAs($admin)->get('/admin/services')->assertOk();
    }

    #[Test]
    public function an_admin_can_cancel_a_booking_from_the_dashboard(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $appointment = Appointment::factory()->create([
            'starts_at' => now()->addDays(2)->setTime(9, 0),
            'ends_at' => now()->addDays(2)->setTime(9, 30),
        ]);

        Livewire::actingAs($admin)
            ->test(BookingBoard::class)
            ->call('cancel', $appointment->id)
            ->assertHasNoErrors();

        $this->assertSame(Appointment::STATUS_CANCELLED, $appointment->fresh()->status);
        $this->assertNotNull($appointment->fresh()->cancelled_at);
    }

    #[Test]
    public function a_customer_cannot_cancel_someone_elses_booking(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $appointment = Appointment::factory()->create([
            'user_id' => $owner->id,
            'starts_at' => now()->addDays(2)->setTime(9, 0),
            'ends_at' => now()->addDays(2)->setTime(9, 30),
        ]);

        $this->assertFalse($other->can('cancel', $appointment));
        $this->assertTrue($owner->can('cancel', $appointment));

        $this->actingAs($other)
            ->post(route('my-appointments.cancel', $appointment))
            ->assertForbidden();
    }

    #[Test]
    public function a_customer_can_cancel_their_own_upcoming_booking(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $appointment = Appointment::factory()->create([
            'user_id' => $owner->id,
            'starts_at' => now()->addDays(2)->setTime(9, 0),
            'ends_at' => now()->addDays(2)->setTime(9, 30),
        ]);

        $this->actingAs($owner)
            ->post(route('my-appointments.cancel', $appointment))
            ->assertRedirect();

        $this->assertSame(Appointment::STATUS_CANCELLED, $appointment->fresh()->status);
    }
}
