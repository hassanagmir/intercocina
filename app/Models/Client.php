<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Spatie\Permission\Models\Role;

// A quotation-facing view of the existing users table, with its own policies.
class Client extends User
{
    protected $table = 'users';

    protected $guard_name = 'web';

    public function getMorphClass()
    {
        return User::class;
    }

    protected static function booted(): void
    {
        static::created(function (self $client) {
            $client->assignRole(Role::findOrCreate('client', 'web'));
        });
    }

    protected function title(): Attribute
    {
        return Attribute::make(get: fn () => $this->getFilamentName());
    }

    protected function number(): Attribute
    {
        return Attribute::make(get: fn () => $this->code);
    }

    public function quotes()
    {
        return $this->hasMany(Quote::class, 'client_id');
    }
}
