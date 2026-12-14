<?php

namespace App\Filament\Resources\Posts\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PostInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('title')->label('Titre'),
                TextEntry::make('description')->label('Description')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('tags')->label('Étiquettes')
                    ->placeholder('-'),
                ImageEntry::make('image')
                    ->placeholder('-'),
                TextEntry::make('content')->label('Contenu')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('slug')->label('Identifiant URL'),
                TextEntry::make('created_at')->label('Créé le')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->label('Modifié le')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
