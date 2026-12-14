<?php

namespace App\Filament\Resources\ViewImages\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ViewImageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('Nom de la couleur'))
                    ->required(),
                TextInput::make('path')->label('Chemin')
                    ->required(),
                TextInput::make('string')->label('Texte'),
                TextInput::make('view_color_id')->label('Couleur de vue')
                    ->required()
                    ->numeric(),
            ]);
    }
}
