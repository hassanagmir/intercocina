<?php

namespace App\Filament\Resources\Reclamations\Schemas;

use App\Enums\ClaimStatusEnum;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ReclamationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Forms\Components\TextInput::make('client_number')->label('Numéro de client')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('full_name')->label('Nom complet')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('subject')->label('Sujet')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Select::make('status')->label('Statut')
                    ->options(ClaimStatusEnum::class)
                    ->default(1)
                    ->required(),
                Forms\Components\TextInput::make('phone')->label('Téléphone')
                    ->tel()
                    ->required()
                    ->maxLength(255),
                Textarea::make('message')->label('Message')
                    ->required()
                    ->columnSpanFull(),

                SpatieMediaLibraryFileUpload::make('attachments')->label('Pièces jointes')
                    ->downloadable()
                    ->multiple(),
            ]);
    }
}
