<?php

namespace App\Filament\Resources\Clients;

use App\Filament\Resources\QuotationCatalogueResource;
use App\Models\Client;
use UnitEnum;

class ClientResource extends QuotationCatalogueResource
{
    protected static ?string $model = Client::class;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getPages(): array
    {
        return ['index' => Pages\ListClients::route('/'), 'create' => Pages\CreateClient::route('/create'), 'edit' => Pages\EditClient::route('/{record}/edit')];
    }

    public static function getRelations(): array
    {
        return [RelationManagers\DiscountsRelationManager::class];
    }
}
