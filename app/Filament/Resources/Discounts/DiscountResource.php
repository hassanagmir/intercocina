<?php

namespace App\Filament\Resources\Discounts;

use App\Filament\Resources\QuotationCatalogueResource;
use App\Models\Discount;
use UnitEnum;

class DiscountResource extends QuotationCatalogueResource
{
    protected static ?string $model = Discount::class;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $recordTitleAttribute = 'percentage';

    public static function getPages(): array
    {
        return ['index' => Pages\ListDiscounts::route('/'), 'create' => Pages\CreateDiscount::route('/create'), 'edit' => Pages\EditDiscount::route('/{record}/edit')];
    }
}
