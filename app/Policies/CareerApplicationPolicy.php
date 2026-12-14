<?php

namespace App\Policies;

use App\Models\CareerApplication;
use App\Models\User;

class CareerApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_career_application');
    }

    public function view(User $user, CareerApplication $application): bool
    {
        return $user->can('view_career_application');
    }

    public function update(User $user, CareerApplication $application): bool
    {
        return $user->can('update_career_application');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, CareerApplication $application): bool
    {
        return false;
    }
}
