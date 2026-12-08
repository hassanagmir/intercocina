<?php

use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Imports\ArticleImport;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Family;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('super_admin', 'web');
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->actingAs($this->admin, 'web');
    $this->family = Family::factory()->create();
    $this->category = ArticleCategory::factory()->create();
});

function articleImportRows(array $rows): Collection
{
    return collect([
        ['Référence', 'Désignation Propre', 'Dimensions', 'Profondeur', 'Épaisseur', 'Prix', 'Couleur'],
        ...$rows,
    ])->map(fn ($row) => collect($row));
}

test('imports all nine supplied sample rows from a French semicolon CSV', function () {
    $import = new ArticleImport($this->family->id, $this->category->id);
    Excel::import($import, resource_path('imports/articles-template.csv'));
    expect($import->created)->toBe(9)->and(Article::count())->toBe(9);
    $article = Article::where('reference', 'CAB005001')->sole();
    expect($article->designation)->toBe('Caisson Haut Égouttoir')->and($article->height)->toBe('800.00')
        ->and($article->width)->toBe('450.00')->and($article->depth)->toBe('330.00')
        ->and($article->thickness)->toBe('16.00')->and($article->price)->toBe('118.97')
        ->and($article->color)->toBe('Blanc')->and($article->family_id)->toBe($this->family->id)
        ->and($article->category_id)->toBe($this->category->id);
    expect(Article::where('reference', 'CAB07001')->sole()->height)->toBe('700.00');
});

test('rejects invalid rows and rolls back the entire import', function () {
    $import = new ArticleImport($this->family->id);
    expect(fn () => $import->collection(articleImportRows([
        ['CAB001', 'Cabinet', '800 * 450', 330, 16, '118,97', 'Blanc'],
        ['CAB002', 'Cabinet', 'invalid dimensions', 330, 16, '-1', 'Blanc'],
    ])))->toThrow(ValidationException::class);
    expect(Article::count())->toBe(0);
});

test('protects existing references unless updates are enabled and rolls back earlier inserts', function () {
    Article::factory()->create(['reference' => 'CAB001', 'price' => 999]);
    $rows = articleImportRows([
        ['CAB002', 'New cabinet', '800 * 500', 330, 16, '127,84', 'Blanc'],
        ['CAB001', 'Cabinet', '800 * 450', 330, 16, '118,97', 'Blanc'],
    ]);
    expect(fn () => (new ArticleImport($this->family->id))->collection($rows))->toThrow(ValidationException::class);
    expect(Article::count())->toBe(1)->and(Article::where('reference', 'CAB001')->sole()->price)->toBe('999.00');
    $import = new ArticleImport($this->family->id, null, true);
    $import->collection($rows);
    expect($import->created)->toBe(1)->and($import->updated)->toBe(1)
        ->and(Article::where('reference', 'CAB001')->sole()->price)->toBe('118.97');
});

test('rejects duplicate references and missing headers', function () {
    $import = new ArticleImport($this->family->id);
    expect(fn () => $import->collection(articleImportRows([
        ['CAB001', 'Cabinet', '800 * 450', 330, 16, '118,97', 'Blanc'],
        ['CAB001', 'Cabinet', '800 * 450', 330, 16, '118,97', 'Blanc'],
    ])))->toThrow(ValidationException::class);
    expect(fn () => $import->collection(collect([collect(['Unknown heading'])])))->toThrow(ValidationException::class);
    expect(Article::count())->toBe(0);
});

test('imports Excel numeric cells and only the first worksheet', function () {
    $workbook = new Spreadsheet;
    $workbook->getActiveSheet()->fromArray(articleImportRows([
        ['CAB001', 'Cabinet', '800 × 450', 330, 16, 118.97, 'Blanc'],
    ])->map->all()->all());
    $workbook->createSheet()->fromArray([['Unrelated worksheet'], ['Ignore me']]);
    $path = tempnam(sys_get_temp_dir(), 'article-import-');
    try {
        (new Xlsx($workbook))->save($path);
        $import = new ArticleImport($this->family->id);
        Excel::import($import, $path, null, Maatwebsite\Excel\Excel::XLSX);
        expect($import->created)->toBe(1)->and(Article::sole()->price)->toBe('118.97');
    } finally {
        $workbook->disconnectWorksheets();
        unlink($path);
    }
});

test('imports through the Filament upload action', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    $file = UploadedFile::fake()->createWithContent('articles.csv', file_get_contents(resource_path('imports/articles-template.csv')));
    Livewire::test(ListArticles::class)->callAction('importArticles', [
        'file' => $file, 'family_id' => $this->family->id, 'category_id' => $this->category->id,
    ])->assertHasNoActionErrors();
    expect(Article::count())->toBe(9);
});

test('denies importing to users without article management permission', function () {
    $this->actingAs(User::factory()->create(), 'web');
    expect(fn () => (new ArticleImport($this->family->id))->collection(articleImportRows([])))
        ->toThrow(AuthorizationException::class);
});
