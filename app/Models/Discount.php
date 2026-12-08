<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'client_id', 'family_id', 'percentage'];

    protected $casts = ['percentage' => 'decimal:2'];

    protected static function booted(): void
    {
        static::saving(function (self $discount) {
            if ($discount->isDirty('client_id')) {
                $discount->user_id = $discount->client_id;
            } elseif ($discount->isDirty('user_id') || ! $discount->client_id) {
                $discount->client_id = $discount->user_id;
            }
            if ($discount->isDirty('client_id')) {
                $discount->user_id = $discount->client_id;
            } elseif ($discount->isDirty('user_id') || ! $discount->client_id) {
                $discount->client_id = $discount->user_id;
            }
            if ($discount->percentage < 0 || $discount->percentage > 100) {
                throw ValidationException::withMessages(['percentage' => 'Percentage must be between 0 and 100.']);
            }
            if ($discount->client_id && ! $discount->family_id) {
                throw ValidationException::withMessages(['family_id' => 'A client discount requires a family.']);
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function family()
    {
        return $this->belongsTo(Family::class);
    }
}
