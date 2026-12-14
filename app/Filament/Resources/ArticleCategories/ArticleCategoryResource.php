<?php

namespace App\Filament\Resources\ArticleCategories;

use App\Filament\Resources\QuotationCatalogueResource;
use App\Models\ArticleCategory;
use UnitEnum;

class ArticleCategoryResource extends QuotationCatalogueResource
{
    protected static ?string $modelLabel = 'Catégorie d’article';

    protected static ?string $pluralModelLabel = 'Catégories d’articles';

    protected static ?string $model = ArticleCategory::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getPages(): array
    {
        return ['index' => Pages\ListArticleCategories::route('/'), 'create' => Pages\CreateArticleCategory::route('/create'), 'edit' => Pages\EditArticleCategory::route('/{record}/edit')];
    }
}
