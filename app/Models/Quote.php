<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Services\QuotePricingService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Quote extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['client_id', 'quote_date', 'valid_until', 'status', 'notes', 'created_by'];

    protected $casts = ['quote_date' => 'date', 'valid_until' => 'date', 'status' => QuoteStatus::class, 'total_excl_tax' => 'decimal:2', 'total_tax' => 'decimal:2', 'total_incl_tax' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(function (self $quote) {
            $quote->quote_date ??= today('Africa/Casablanca');
            $quote->status ??= QuoteStatus::Draft;
            $quote->quote_number = DB::transaction(function () {
                $year = (int) now()->year;
                DB::table('quote_sequences')->insertOrIgnore(['year' => $year, 'number' => 0]);
                DB::table('quote_sequences')->where('year', $year)->lockForUpdate()->first();
                DB::table('quote_sequences')->where('year', $year)->increment('number');
                $number = DB::table('quote_sequences')->where('year', $year)->value('number');

                return sprintf('DEV-%d-%04d', $year, $number);
            }, 3);
        });
        static::updating(function (self $quote) {
            $original = QuoteStatus::from($quote->getRawOriginal('status'));
            if ($quote->isDirty('status') && ! $original->canTransitionTo($quote->status)) {
                throw ValidationException::withMessages(['status' => 'Invalid quote status transition.']);
            }
            if ($original !== QuoteStatus::Draft && $quote->isDirty(['client_id', 'quote_date', 'valid_until', 'notes'])) {
                throw ValidationException::withMessages(['quote' => 'Only draft quotes may be edited.']);
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines()
    {
        return $this->hasMany(QuoteLine::class)->orderBy('line_number');
    }

    public function recalculateTotals(): void
    {
        $lines = $this->lines()->get();
        $subtotal = '0.00';
        $tax = '0.00';
        foreach ($lines as $line) {
            $subtotal = bcadd($subtotal, $line->line_total, 2);
            $tax = bcadd($tax, QuotePricingService::roundMoney(bcdiv(bcmul($line->line_total, $line->tax_rate, 6), '100', 6)), 2);
        }
        validator(['total' => bcadd($subtotal, $tax, 2)], ['total' => 'numeric|max:999999999999.99'])->validate();
        $this->forceFill(['total_excl_tax' => $subtotal, 'total_tax' => $tax, 'total_incl_tax' => bcadd($subtotal, $tax, 2)])->saveQuietly();
    }
}
