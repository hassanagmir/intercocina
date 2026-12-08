<?php

namespace App\Imports;

use App\Models\Article;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithLimit;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ArticleImport implements ToCollection, WithCustomCsvSettings, WithLimit, WithMultipleSheets
{
    public int $created = 0;

    public int $updated = 0;

    public function __construct(
        private int $familyId,
        private ?int $categoryId = null,
        private bool $updateExisting = false,
    ) {}

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function limit(): int
    {
        // Read one excess row so an oversized file is rejected rather than truncated.
        return 10002;
    }

    public function getCsvSettings(): array
    {
        return ['delimiter' => null, 'input_encoding' => 'UTF-8'];
    }

    public function collection(Collection $rows): void
    {
        Gate::authorize('create', Article::class);
        validator(['family_id' => $this->familyId, 'category_id' => $this->categoryId], [
            'family_id' => 'required|exists:families,id',
            'category_id' => 'nullable|exists:article_categories,id',
        ])->validate();
        if ($rows->count() > 10001) {
            throw ValidationException::withMessages(['file' => 'Import at most 10,000 data rows per file.']);
        }

        $aliases = [
            'reference' => 'reference', 'designation_propre' => 'designation', 'designation' => 'designation',
            'dimensions' => 'dimensions', 'profondeur' => 'depth', 'depth' => 'depth',
            'epaisseur' => 'thickness', 'thickness' => 'thickness', 'prix' => 'price', 'price' => 'price',
            'couleur' => 'color', 'color' => 'color',
        ];
        $columns = [];
        foreach (($rows->first() ?? collect()) as $index => $heading) {
            $key = Str::slug(trim((string) $heading, "\xEF\xBB\xBF \t\n\r\0\x0B"), '_');
            if (isset($aliases[$key])) {
                $field = $aliases[$key];
                if (isset($columns[$field])) {
                    throw ValidationException::withMessages(['file' => "Duplicate column: {$heading}."]);
                }
                $columns[$field] = $index;
            }
        }
        $missing = array_diff(['reference', 'designation', 'dimensions', 'depth', 'thickness', 'price', 'color'], array_keys($columns));
        if ($missing) {
            throw ValidationException::withMessages(['file' => 'Missing columns: '.implode(', ', $missing).'. Use the article import template.']);
        }

        $data = [];
        $errors = [];
        $references = [];
        foreach ($rows->slice(1) as $index => $row) {
            if ($row->every(fn ($cell) => $cell === null || trim((string) $cell) === '')) {
                continue;
            }
            $number = $index + 1;
            $values = [];
            foreach ($columns as $field => $column) {
                $values[$field] = trim((string) ($row[$column] ?? ''));
            }
            $dimensions = [];
            preg_match('/^(\d+(?:[.,]\d{1,2})?)\s*[*x×]\s*(\d+(?:[.,]\d{1,2})?)$/ui', $values['dimensions'], $dimensions);
            $item = [
                'reference' => $values['reference'], 'designation' => $values['designation'],
                'height' => $this->decimal($dimensions[1] ?? null), 'width' => $this->decimal($dimensions[2] ?? null),
                'depth' => $this->decimal($values['depth']), 'thickness' => $this->decimal($values['thickness']),
                'price' => $this->decimal($values['price']), 'color' => $values['color'] ?: null,
                'family_id' => $this->familyId, 'category_id' => $this->categoryId,
            ];
            $validator = validator($item, [
                'reference' => 'required|string|max:50', 'designation' => 'required|string|max:255',
                'height' => 'required|numeric|gt:0|max:99999999.99|decimal:0,2',
                'width' => 'required|numeric|gt:0|max:99999999.99|decimal:0,2',
                'depth' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
                'thickness' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
                'price' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2', 'color' => 'nullable|string|max:255',
            ]);
            foreach ($validator->errors()->all() as $message) {
                $errors[] = "Row {$number}: {$message}";
            }
            $referenceKey = mb_strtolower($item['reference']);
            if (isset($references[$referenceKey])) {
                $errors[] = "Row {$number}: duplicate reference {$item['reference']} in this file.";
            }
            $references[$referenceKey] = true;
            $data[$number] = $item;
        }
        if (! $data) {
            $errors[] = 'The file contains no article data rows.';
        }
        $this->failIfInvalid($errors);

        DB::transaction(function () use ($data) {
            $created = 0;
            $updated = 0;
            foreach ($data as $number => $item) {
                $article = Article::where('reference', $item['reference'])->lockForUpdate()->first();
                if ($article) {
                    if (! $this->updateExisting) {
                        throw ValidationException::withMessages(['file' => "Row {$number}: reference {$item['reference']} already exists. Enable updating existing articles to replace its imported fields."]);
                    }
                    Gate::authorize('update', $article);
                    $article->update($item);
                    $updated++;
                } else {
                    Article::create($item);
                    $created++;
                }
            }
            $this->created = $created;
            $this->updated = $updated;
        });
    }

    private function decimal(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return str_replace(',', '.', preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $value));
    }

    private function failIfInvalid(array $errors): void
    {
        if ($errors) {
            $messages = array_slice($errors, 0, 20);
            if (count($errors) > 20) {
                $messages[] = 'Additional errors omitted. Correct these rows and retry.';
            }
            throw ValidationException::withMessages(['file' => $messages]);
        }
    }
}
