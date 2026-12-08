<?php

namespace App\Filament\Resources\Articles;

use App\Filament\Resources\QuotationCatalogueResource;
use App\Models\Article;
use UnitEnum;

class ArticleResource extends QuotationCatalogueResource
{
    protected static ?string $model = Article::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $recordTitleAttribute = 'designation';

    public static function getPages(): array
    {
        return ['index' => Pages\ListArticles::route('/'), 'create' => Pages\CreateArticle::route('/create'), 'edit' => Pages\EditArticle::route('/{record}/edit')];
    }
}
