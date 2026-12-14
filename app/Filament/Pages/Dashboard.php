<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\LatestQuotes;
use App\Filament\Widgets\OrdersChart;
use App\Filament\Widgets\OrdersOverview;
use App\Filament\Widgets\OrderTable;
use App\Filament\Widgets\QuoteStats;
use App\Filament\Widgets\UsersChart;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getPageClasses(): array
    {
        return ['fi-page-compact-dashboard'];
    }

    public function getWidgets(): array
    {
        return [
            OrdersOverview::class,
            QuoteStats::class,
            OrdersChart::class,
            UsersChart::class,
            LatestQuotes::class,
            OrderTable::class,
        ];
    }
}
