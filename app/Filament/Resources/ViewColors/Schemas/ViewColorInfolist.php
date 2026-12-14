<?php

namespace App\Filament\Resources\ViewColors\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ViewColorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')->label('Nom'),
                TextEntry::make('code')->label('Code')
                    ->placeholder('-'),
                TextEntry::make('product_id')->label('Produit')
                    ->numeric(),
                ImageEntry::make('image'),
                TextEntry::make('created_at')->label('Créé le')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->label('Modifié le')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
