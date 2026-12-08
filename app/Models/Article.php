<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasFactory;

    protected $fillable = ['reference', 'designation', 'name', 'price', 'color', 'height', 'width', 'depth', 'thickness', 'edge_banding', 'description', 'family_id', 'category_id'];

    protected $casts = ['price' => 'decimal:2', 'height' => 'decimal:2', 'width' => 'decimal:2', 'depth' => 'decimal:2', 'thickness' => 'decimal:2'];

    public function family()
    {
        return $this->belongsTo(Family::class);
    }

    public function category()
    {
        return $this->belongsTo(ArticleCategory::class, 'category_id');
    }

    public function quoteLines()
    {
        return $this->hasMany(QuoteLine::class);
    }

    public function tariffs()
    {
        return $this->hasMany(Tariff::class, 'reference', 'reference');
    }
}
