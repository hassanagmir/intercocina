<?php

namespace App\Policies;

use App\Models\ArticleCategory;
use App\Models\User;

class ArticleCategoryPolicy
{
    protected function allowed(User $user): bool
    {
        return $user->hasRole('super_admin') || $user->can('manage_quotes');
    }

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ArticleCategory $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->allowed($user);
    }

    public function update(User $user, ArticleCategory $record): bool
    {
        return $this->allowed($user);
    }

    public function delete(User $user, ArticleCategory $record): bool
    {
        return $this->allowed($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allowed($user);
    }
}
