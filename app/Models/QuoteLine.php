<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Services\QuotePricingService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class QuoteLine extends Model
{
    use HasFactory;

    protected $fillable = ['line_number', 'article_id', 'tariff_id', 'reference', 'designation', 'tariff_reference', 'tariff_designation', 'height', 'width', 'depth', 'thickness', 'quantity', 'unit_price', 'discount_percent', 'tax_rate'];

    protected $casts = ['height' => 'decimal:2', 'width' => 'decimal:2', 'depth' => 'decimal:2', 'thickness' => 'decimal:2', 'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'discount_percent' => 'decimal:2', 'tax_rate' => 'decimal:2', 'line_total' => 'decimal:2'];

    protected static function booted(): void
    {
        static::saving(function (self $line) {
            $quote = $line->quote()->firstOrFail();
            if ($quote->status !== QuoteStatus::Draft) {
                throw ValidationException::withMessages(['lines' => 'Only draft quote lines may be changed.']);
            }
            if (! $line->article_id) {
                throw ValidationException::withMessages(['lines' => 'An article is required for every line.']);
            }
            if ($line->tariff_id && (! $line->exists || $line->isDirty(['article_id', 'tariff_id'])) && ! $line->article()->firstOrFail()->tariffs()->whereKey($line->tariff_id)->exists()) {
                throw ValidationException::withMessages(['lines' => 'The selected tariff is not linked to this article.']);
            }
            $line->quantity ??= 1;
            $line->discount_percent ??= 0;
            $line->tax_rate ??= 20;
            validator($line->getAttributes(), [
                'quantity' => 'required|numeric|gt:0|max:999999999.999',
                'unit_price' => 'required|numeric|min:0|max:9999999999.99',
                'discount_percent' => 'required|numeric|between:0,100',
                'tax_rate' => 'required|numeric|between:0,100',
                'height' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
                'width' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
                'depth' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
                'thickness' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
            ])->validate();
            $line->line_total = QuotePricingService::lineTotal($line->quantity, $line->unit_price, $line->discount_percent);
            validator(['line_total' => $line->line_total], ['line_total' => 'numeric|max:999999999999.99'])->validate();
        });
        static::saved(fn (self $line) => $line->quote()->firstOrFail()->recalculateTotals());
        static::deleting(function (self $line) {
            if ($line->quote()->firstOrFail()->status !== QuoteStatus::Draft) {
                throw ValidationException::withMessages(['lines' => 'Only draft quote lines may be deleted.']);
            }
        });
        static::deleted(fn (self $line) => $line->quote()->firstOrFail()->recalculateTotals());
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function tariff()
    {
        return $this->belongsTo(Tariff::class);
    }
}
