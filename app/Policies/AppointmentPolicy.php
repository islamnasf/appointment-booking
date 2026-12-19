<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageBookings();
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->canManageBookings() || $appointment->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->canManageBookings();
    }

    public function confirm(User $user, Appointment $appointment): bool
    {
        return $user->canManageBookings();
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        if ($user->canManageBookings()) {
            return true;
        }

        return $appointment->user_id === $user->id && $appointment->isUpcoming();
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }
}
