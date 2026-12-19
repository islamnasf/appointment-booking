<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageBookings();
    }

    public function view(User $user, Service $service): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function update(User $user, Service $service): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function delete(User $user, Service $service): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }
}
