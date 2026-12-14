<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Filament\Resources\QuotationCatalogueResource;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DiscountsRelationManager extends RelationManager
{
    protected static string $relationship = 'discounts';

    protected static ?string $title = 'Remises';

    protected static ?string $modelLabel = 'Remise';

    protected static ?string $pluralModelLabel = 'Remises';

    public function form(Schema $schema): Schema
    {
        return $schema->components(QuotationCatalogueResource::discountFields(false));
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('family.title')->label('Famille')->searchable()->sortable(), TextColumn::make('percentage')->label('Remise (%)')->suffix('%')->sortable()])
            ->headerActions([CreateAction::make()])->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
