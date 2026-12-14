<?php

namespace App\Filament\Resources\Contacts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ContactInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('full_name')->label('Nom complet'),
                TextEntry::make('phone')->label('Téléphone'),
                TextEntry::make('email')
                    ->label('Adresse e-mail'),
                TextEntry::make('message')->label('Message')
                    ->columnSpanFull(),
                // TextEntry::make('status')->label('Statut')
                //     ->badge()
                //     ->numeric(),
                TextEntry::make('subject')->label('Sujet'),
                TextEntry::make('created_at')->label('Créé le')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->label('Modifié le')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
