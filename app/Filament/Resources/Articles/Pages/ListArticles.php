<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\Actions\ImportArticlesAction;
use App\Filament\Resources\Articles\ArticleResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ImportArticlesAction::make(),
            Action::make('importTemplate')->label('Télécharger le modèle d’import')->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => response()->download(resource_path('imports/articles-template.csv'), 'articles-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])),
        ];
    }
}
