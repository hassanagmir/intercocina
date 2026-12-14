<?php

namespace App\Filament\Resources\Families;

use App\Filament\Resources\QuotationCatalogueResource;
use App\Models\Family;
use UnitEnum;

class FamilyResource extends QuotationCatalogueResource
{
    protected static ?string $modelLabel = 'Famille';

    protected static ?string $pluralModelLabel = 'Familles';

    protected static ?string $model = Family::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getPages(): array
    {
        return ['index' => Pages\ListFamilies::route('/'), 'create' => Pages\CreateFamily::route('/create'), 'edit' => Pages\EditFamily::route('/{record}/edit')];
    }
}
