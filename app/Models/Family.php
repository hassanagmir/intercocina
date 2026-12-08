<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Family extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'title', 'image', 'descripion', 'description', 'code'];

    protected static function booted(): void
    {
        static::saving(function (self $family) {
            if ($family->isDirty('title') && $family->title !== null) {
                $family->name = $family->title;
            } else {
                $family->title = $family->name;
            }
        });
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    public function discounts()
    {
        return $this->hasMany(Discount::class);
    }
}
