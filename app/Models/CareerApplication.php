<?php

namespace App\Models;

use App\Enums\CareerApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CareerApplication extends Model
{
    use SoftDeletes;

    protected $fillable = ['first_name', 'last_name', 'email', 'phone', 'city', 'skills', 'lang_arabic', 'lang_french', 'lang_english', 'lang_spanish', 'cv_path', 'cv_original_name', 'consent_at', 'ip_address', 'status', 'notes'];

    protected function casts(): array
    {
        return ['consent_at' => 'datetime', 'status' => CareerApplicationStatus::class];
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(CareerApplicationExperience::class);
    }

    public function educations(): HasMany
    {
        return $this->hasMany(CareerApplicationEducation::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getTotalExperienceMonthsAttribute(): int
    {
        return (int) ($this->relationLoaded('experiences') ? $this->experiences->sum('months') : $this->experiences()->sum('months'));
    }
}
