<?php

namespace App\Filament\Resources\Articles\Actions;

use App\Imports\ArticleImport;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Family;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ImportArticlesAction
{
    public static function make(): Action
    {
        return Action::make('importArticles')->label('Importer des articles')->icon('heroicon-o-arrow-up-tray')
            ->visible(fn () => Gate::allows('create', Article::class))
            ->modalDescription('Importez un fichier Excel ou CSV UTF-8 avec les en-têtes du modèle en français ou en anglais. Les dimensions sont hauteur × largeur. L’importation est annulée si une ligne est invalide.')
            ->schema([
                FileUpload::make('file')->label('Fichier Excel ou CSV')->required()->storeFiles(false)->maxSize(10240)
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel', 'text/csv', 'text/plain'])
                    ->helperText('Première feuille uniquement. Maximum 10 000 lignes et 10 Mo. Les prix avec une virgule décimale sont acceptés.'),
                Select::make('family_id')->label('Famille')->options(fn () => Family::orderBy('title')->pluck('title', 'id'))->required()->searchable(),
                Select::make('category_id')->label('Catégorie')->options(fn () => ArticleCategory::orderBy('title')->pluck('title', 'id'))->searchable(),
                Toggle::make('update_existing')->label('Mettre à jour les articles existants par référence')->default(false)
                    ->helperText('Si cette option est activée, les champs importés, la famille et la catégorie remplacent les valeurs existantes. Les prix enregistrés dans les devis sont conservés.'),
            ])->modalSubmitActionLabel('Importer')->action(function (array $data) {
                Gate::authorize('create', Article::class);
                $file = $data['file'];
                $type = match (strtolower($file->getClientOriginalExtension())) {
                    'xlsx' => \Maatwebsite\Excel\Excel::XLSX, 'xls' => \Maatwebsite\Excel\Excel::XLS, 'csv' => \Maatwebsite\Excel\Excel::CSV,
                    default => throw ValidationException::withMessages(['file' => 'Importez un fichier .xlsx, .xls ou .csv.']),
                };
                $import = new ArticleImport((int) $data['family_id'], isset($data['category_id']) ? (int) $data['category_id'] : null, (bool) ($data['update_existing'] ?? false));
                try {
                    Excel::import($import, $file->getRealPath(), null, $type);
                } catch (ValidationException $exception) {
                    throw $exception;
                } catch (Throwable $exception) {
                    report($exception);
                    throw ValidationException::withMessages(['file' => 'Le fichier n’a pas pu être importé. Vérifiez son format et ses références, puis réessayez.']);
                }
                Notification::make()->title('Importation des articles terminée')->body("{$import->created} créé(s), {$import->updated} mis à jour.")->success()->send();
            });
    }
}
