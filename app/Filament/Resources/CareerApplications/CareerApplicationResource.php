<?php

namespace App\Filament\Resources\CareerApplications;

use App\Enums\CareerApplicationStatus;
use App\Enums\EducationLevel;
use App\Filament\Resources\CareerApplications\Pages\ListCareerApplications;
use App\Filament\Resources\CareerApplications\Pages\ViewCareerApplication;
use App\Models\CareerApplication;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CareerApplicationResource extends Resource
{
    protected static ?string $model = CareerApplication::class;

    protected static ?string $modelLabel = 'Candidature';

    protected static ?string $pluralModelLabel = 'Candidatures';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|UnitEnum|null $navigationGroup = "Plus d'options";

    protected static ?string $recordTitleAttribute = 'email';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', CareerApplicationStatus::New)->count();

        return $count ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->label('Candidat')->state(fn (CareerApplication $record) => $record->full_name)->searchable(['first_name', 'last_name'])->weight('bold'),
                TextColumn::make('email')->label('E-mail')->searchable()->copyable(),
                TextColumn::make('city')->label('Ville')->searchable(),
                TextColumn::make('status')->label('Statut')->badge()->sortable(),
                TextColumn::make('created_at')->label('Reçue le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(CareerApplicationStatus::class),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Candidat')->icon('heroicon-o-user')->columns(2)->schema([
                TextEntry::make('full_name')->label('Nom complet'),
                TextEntry::make('status')->label('Statut')->badge(),
                TextEntry::make('email')->label('E-mail')->copyable(),
                TextEntry::make('phone')->label('Téléphone')->copyable(),
                TextEntry::make('city')->label('Ville'),
                TextEntry::make('created_at')->label('Candidature reçue le')->dateTime('d/m/Y H:i'),
            ])->columnSpanFull(),
            Section::make('Parcours')->icon('heroicon-o-academic-cap')->schema([
                RepeatableEntry::make('educations')->label('Formations')->columns(3)->schema([
                    TextEntry::make('level')->label('Niveau')->formatStateUsing(fn ($state) => $state instanceof EducationLevel ? $state->value : (string) $state),
                    TextEntry::make('speciality')->label('Spécialité'),
                    TextEntry::make('year')->label('Année')->placeholder('Non renseignée'),
                ]),
                RepeatableEntry::make('experiences')->label('Expériences')->columns(2)->schema([
                    TextEntry::make('company')->label('Société'),
                    TextEntry::make('months')->label('Durée')->suffix(' mois'),
                ]),
                TextEntry::make('total_experience_months')->label('Expérience totale')->suffix(' mois'),
            ])->columnSpanFull(),
            Section::make('Langues et compétences')->icon('heroicon-o-language')->columns(4)->schema([
                TextEntry::make('lang_arabic')->label('Arabe')->placeholder('Non renseigné'),
                TextEntry::make('lang_french')->label('Français')->placeholder('Non renseigné'),
                TextEntry::make('lang_english')->label('Anglais')->placeholder('Non renseigné'),
                TextEntry::make('lang_spanish')->label('Espagnol')->placeholder('Non renseigné'),
                TextEntry::make('skills')->label('Compétences')->placeholder('Non renseignées')->columnSpanFull(),
            ])->columnSpanFull(),
            Section::make('Suivi interne')->icon('heroicon-o-clipboard-document-check')->schema([
                TextEntry::make('cv_original_name')->label('CV')->placeholder('Aucun CV joint'),
                TextEntry::make('notes')->label('Notes internes')->placeholder('Aucune note'),
            ])->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCareerApplications::route('/'),
            'view' => ViewCareerApplication::route('/{record}'),
        ];
    }
}
