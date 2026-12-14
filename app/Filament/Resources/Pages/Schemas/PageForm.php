<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)
                    ->schema([
                        Section::make()
                            ->schema([
                                TextInput::make('title')
                                    ->label(__('Titre'))
                                    ->required()
                                    ->maxLength(255),

                                Forms\Components\Textarea::make('description')->label('Description')
                                    ->columnSpanFull(),
                                Forms\Components\RichEditor::make('content')
                                    ->label(__('Contenu'))
                                    ->columnSpanFull(),

                            ])
                            ->columnSpan(2),
                        Section::make()
                            ->schema([
                                Forms\Components\FileUpload::make('image')->label('Image')
                                    ->image()
                                    ->image(),

                                Forms\Components\TagsInput::make('tags')
                                    ->label(__('Mots clés'))
                                    ->placeholder(__('Mot-clé'))
                                    ->separator(',')
                                    ->splitKeys(['Tab', ','])
                                    ->default(null),
                            ])->columnSpan(1),
                    ])->columnSpanFull(),
            ]);
    }
}
