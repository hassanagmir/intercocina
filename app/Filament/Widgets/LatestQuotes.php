<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Quote;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Gate;

class LatestQuotes extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Gate::allows('viewAny', Quote::class);
    }

    public function table(Table $table): Table
    {
        return $table->query(Quote::with('client')->latest('id')->limit(5))->paginated(false)
            ->columns([TextColumn::make('quote_number'), TextColumn::make('client.name'), TextColumn::make('status')->badge(), TextColumn::make('total_incl_tax')->money('MAD')])
            ->recordUrl(fn (Quote $record) => QuoteResource::getUrl('view', ['record' => $record]));
    }
}
