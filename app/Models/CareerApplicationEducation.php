<?php

namespace App\Models;

use App\Enums\EducationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareerApplicationEducation extends Model
{
    protected $table = 'career_application_educations';

    protected $fillable = ['level', 'speciality', 'year'];

    protected function casts(): array
    {
        return ['level' => EducationLevel::class, 'year' => 'integer'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(CareerApplication::class, 'career_application_id');
    }
}
