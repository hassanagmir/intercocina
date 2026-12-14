<?php

namespace App\Filament\Resources\Tariffs;

use App\Filament\Resources\QuotationCatalogueResource;
use App\Models\Tariff;
use UnitEnum;

class TariffResource extends QuotationCatalogueResource
{
    protected static ?string $modelLabel = 'Tarif';

    protected static ?string $pluralModelLabel = 'Tarifs';

    protected static ?string $model = Tariff::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getPages(): array
    {
        return ['index' => Pages\ListTariffs::route('/'), 'create' => Pages\CreateTariff::route('/create'), 'edit' => Pages\EditTariff::route('/{record}/edit')];
    }
}
