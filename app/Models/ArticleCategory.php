<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ArticleCategory extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'parent_id'];

    protected static function booted(): void
    {
        static::saving(function (self $category) {
            $seen = [$category->id];
            $parent = $category->parent_id;
            while ($parent !== null) {
                if (in_array($parent, $seen)) {
                    throw ValidationException::withMessages(['parent_id' => 'Categories cannot contain a cycle.']);
                }
                $seen[] = $parent;
                $parent = self::findOrFail($parent)->parent_id;
            }
        });
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function articles()
    {
        return $this->hasMany(Article::class, 'category_id');
    }
}
