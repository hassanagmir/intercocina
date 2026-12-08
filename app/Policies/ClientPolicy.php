<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    protected function allowed(User $user): bool
    {
        return $user->hasRole('super_admin') || $user->can('manage_quotes');
    }

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, Client $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->allowed($user);
    }

    public function update(User $user, Client $record): bool
    {
        return $user->hasRole('super_admin') || ($this->allowed($user) && $record->hasRole('client') && ! $record->roles()->where('name', '!=', 'client')->exists() && ! $record->permissions()->exists());
    }

    public function delete(User $user, Client $record): bool
    {
        return $this->update($user, $record);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('super_admin');
    }
}
