<?php

namespace App\Policies;

use App\Models\Church;
use App\Models\User;

class ChurchPolicy
{
    /**
     * Super admins pass all policy checks automatically.
     */
    public function before(User $user): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Church $church): bool
    {
        return $user->ig001_church_id === $church->getKey();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Church $church): bool
    {
        return false;
    }

    public function delete(User $user, Church $church): bool
    {
        return false;
    }

    public function manageFeatures(User $user, Church $church): bool
    {
        return false;
    }
}
