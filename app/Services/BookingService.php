<?php

namespace App\Services;

use App\Exceptions\SlotUnavailableException;
use App\Mail\AppointmentConfirmed;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BookingService
{
    public function __construct(private SlotGenerator $slots) {}

    /**
     * Create an appointment, refusing anything that would double-book the slot.
     *
     * The overlap check runs inside a transaction with a row lock, so two people
     * pressing "confirm" at the same moment cannot both win the same slot.
     *
     * @param  array{customer_name: string, customer_email: string, customer_phone?: ?string, notes?: ?string}  $customer
     *
     * @throws SlotUnavailableException
     */
    public function book(Service $service, CarbonInterface $startsAt, array $customer, ?User $user = null): Appointment
    {
        $startsAt = $startsAt->toImmutable()->seconds(0);
        $endsAt = $startsAt->addMinutes(max(5, (int) $service->duration_minutes));

        if (! $service->is_active) {
            throw new SlotUnavailableException('This service is not accepting new bookings.');
        }

        $appointment = DB::transaction(function () use ($service, $startsAt, $endsAt, $customer, $user) {
            $taken = Appointment::query()
                ->where('service_id', $service->id)
                ->blocking()
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->lockForUpdate()
                ->exists();

            if ($taken) {
                throw new SlotUnavailableException();
            }

            return Appointment::create([
                'service_id' => $service->id,
                'user_id' => $user?->id,
                'customer_name' => $customer['customer_name'],
                'customer_email' => $customer['customer_email'],
                'customer_phone' => $customer['customer_phone'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => Appointment::STATUS_PENDING,
                'notes' => $customer['notes'] ?? null,
            ]);
        });

        $appointment->load('service');

        Mail::to($appointment->customer_email)->send(new AppointmentConfirmed($appointment));

        return $appointment;
    }

    public function confirm(Appointment $appointment): Appointment
    {
        $appointment->update([
            'status' => Appointment::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        return $appointment;
    }

    public function cancel(Appointment $appointment): Appointment
    {
        $appointment->update([
            'status' => Appointment::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        return $appointment;
    }
}
