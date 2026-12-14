<?php

namespace App\Filament\Widgets;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class QuoteStats extends StatsOverviewWidget
{
    protected ?string $heading = 'Devis';

    public static function canView(): bool
    {
        return Gate::allows('viewAny', Quote::class);
    }

    protected function getStats(): array
    {
        return [
            ...array_map(fn (QuoteStatus $status) => Stat::make(__('admin.quote_stats.'.$status->value), Quote::where('status', $status)->count())->color($status->getColor()), QuoteStatus::cases()),
            Stat::make('Devis acceptés ce mois-ci (MAD)', number_format(Quote::where('status', QuoteStatus::Accepted)->whereBetween('quote_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('total_incl_tax'), 2)),
        ];
    }
}
