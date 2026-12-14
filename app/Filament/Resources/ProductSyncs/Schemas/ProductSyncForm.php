<?php

namespace App\Filament\Resources\ProductSyncs\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProductSyncForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DateTimePicker::make('started_at'),
                DateTimePicker::make('finished_at'),
                TextInput::make('total_products')->label('Total des produits')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('created_count')->label('Créés')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('updated_count')->label('Mis à jour')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('unchanged_count')->label('Inchangés')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('failed_count')->label('Échoués')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('price_updates')->label('Mises à jour des prix')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('stock_updates')->label('Mises à jour du stock')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('status')->label('Statut')
                    ->required()
                    ->default('running'),
                Textarea::make('message')->label('Message')
                    ->columnSpanFull(),
            ]);
    }
}
