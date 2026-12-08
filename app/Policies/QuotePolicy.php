<?php

namespace App\Policies;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    protected function allowed(User $user): bool
    {
        return $user->hasRole('super_admin') || $user->can('manage_quotes');
    }

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, Quote $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->allowed($user);
    }

    public function update(User $user, Quote $record): bool
    {
        return $this->allowed($user) && $record->status === QuoteStatus::Draft;
    }

    public function delete(User $user, Quote $record): bool
    {
        return $this->allowed($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function transition(User $user, Quote $record): bool
    {
        return $this->allowed($user);
    }

    public function duplicate(User $user, Quote $record): bool
    {
        return $this->allowed($user);
    }
}
