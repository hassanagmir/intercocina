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
        return Action::make('importArticles')->label('Import articles')->icon('heroicon-o-arrow-up-tray')
            ->visible(fn () => Gate::allows('create', Article::class))
            ->modalDescription('Upload an Excel or UTF-8 CSV file using the French or English template headers. Dimensions are height × width. The whole import is rolled back if any row is invalid.')
            ->schema([
                FileUpload::make('file')->label('Excel or CSV file')->required()->storeFiles(false)->maxSize(10240)
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel', 'text/csv', 'text/plain'])
                    ->helperText('First sheet only. Maximum 10,000 rows and 10 MB. Comma decimal prices are supported.'),
                Select::make('family_id')->label('Family')->options(fn () => Family::orderBy('title')->pluck('title', 'id'))->required()->searchable(),
                Select::make('category_id')->label('Category')->options(fn () => ArticleCategory::orderBy('title')->pluck('title', 'id'))->searchable(),
                Toggle::make('update_existing')->label('Update existing articles by reference')->default(false)
                    ->helperText('When enabled, imported fields, family, and category replace the existing values. Saved quote price snapshots remain unchanged.'),
            ])->modalSubmitActionLabel('Import')->action(function (array $data) {
                Gate::authorize('create', Article::class);
                $file = $data['file'];
                $type = match (strtolower($file->getClientOriginalExtension())) {
                    'xlsx' => \Maatwebsite\Excel\Excel::XLSX, 'xls' => \Maatwebsite\Excel\Excel::XLS, 'csv' => \Maatwebsite\Excel\Excel::CSV,
                    default => throw ValidationException::withMessages(['file' => 'Upload an .xlsx, .xls, or .csv file.']),
                };
                $import = new ArticleImport((int) $data['family_id'], isset($data['category_id']) ? (int) $data['category_id'] : null, (bool) ($data['update_existing'] ?? false));
                try {
                    Excel::import($import, $file->getRealPath(), null, $type);
                } catch (ValidationException $exception) {
                    throw $exception;
                } catch (Throwable $exception) {
                    report($exception);
                    throw ValidationException::withMessages(['file' => 'The file could not be imported. Check its format and references, then retry.']);
                }
                Notification::make()->title('Article import completed')->body("{$import->created} created, {$import->updated} updated.")->success()->send();
            });
    }
}
