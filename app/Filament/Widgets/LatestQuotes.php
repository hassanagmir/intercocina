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
        return $table->heading('Derniers devis')->query(Quote::with('client')->latest('id')->limit(5))->paginated(false)
            ->columns([TextColumn::make('quote_number')->label('Numéro de devis'), TextColumn::make('client.name')->label('Client'), TextColumn::make('status')->label('Statut')->badge(), TextColumn::make('total_incl_tax')->label('Total TTC')->money('MAD')])
            ->recordUrl(fn (Quote $record) => QuoteResource::getUrl('view', ['record' => $record]));
    }
}
