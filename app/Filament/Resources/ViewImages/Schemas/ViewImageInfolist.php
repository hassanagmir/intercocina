<?php

namespace App\Filament\Resources\ViewImages\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ViewImageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')->label('Nom'),
                TextEntry::make('path')->label('Chemin'),
                TextEntry::make('string')->label('Texte')
                    ->placeholder('-'),
                TextEntry::make('view_color_id')->label('Couleur de vue')
                    ->numeric(),
                TextEntry::make('created_at')->label('Créé le')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->label('Modifié le')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
