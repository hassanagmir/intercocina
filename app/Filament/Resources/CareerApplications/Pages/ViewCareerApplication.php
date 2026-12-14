<?php

namespace App\Filament\Resources\CareerApplications\Pages;

use App\Enums\CareerApplicationStatus;
use App\Filament\Resources\CareerApplications\CareerApplicationResource;
use App\Models\CareerApplication;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ViewCareerApplication extends ViewRecord
{
    protected static string $resource = CareerApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateReview')
                ->label('Mettre à jour le suivi')
                ->icon('heroicon-o-pencil-square')
                ->visible(fn (): bool => Gate::allows('update', $this->record))
                ->fillForm(fn (CareerApplication $record): array => ['status' => $record->status->value, 'notes' => $record->notes])
                ->schema([
                    Select::make('status')->label('Statut')->options(CareerApplicationStatus::class)->required(),
                    Textarea::make('notes')->label('Notes internes')->rows(5)->maxLength(10000),
                ])
                ->action(function (array $data, CareerApplication $record): void {
                    Gate::authorize('update', $record);
                    $record->update(['status' => $data['status'], 'notes' => $data['notes']]);
                    Notification::make()->title('Suivi mis à jour')->success()->send();
                }),
            Action::make('downloadCv')
                ->label('Télécharger le CV')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => filled($this->record->cv_path))
                ->action(function (CareerApplication $record) {
                    Gate::authorize('view', $record);
                    abort_unless($record->cv_path && Storage::disk('careers')->exists($record->cv_path), 404);

                    return Storage::disk('careers')->download($record->cv_path, $record->cv_original_name ?: 'CV.'.pathinfo($record->cv_path, PATHINFO_EXTENSION));
                }),
        ];
    }
}
