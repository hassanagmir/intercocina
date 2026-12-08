<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'reference', 'type', 'designation', 'description', 'price'];

    protected $casts = ['price' => 'decimal:2'];

    public function quoteLines()
    {
        return $this->hasMany(QuoteLine::class);
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'reference', 'reference');
    }
}
