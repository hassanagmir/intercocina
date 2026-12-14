<?php

namespace App\Filament\Resources\Addresses\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AddressInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('user_id')->label('Utilisateur')
                    ->numeric(),
                TextEntry::make('address_name')->label('Nom de l’adresse'),
                TextEntry::make('first_name')->label('Prénom'),
                TextEntry::make('last_name')->label('Nom'),
                TextEntry::make('phone')->label('Téléphone'),
                TextEntry::make('city_id')->label('Ville')
                    ->numeric(),
                TextEntry::make('email')
                    ->label('Adresse e-mail')
                    ->placeholder('-'),
                TextEntry::make('created_at')->label('Créé le')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->label('Modifié le')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
