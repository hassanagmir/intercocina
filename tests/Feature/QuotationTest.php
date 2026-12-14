<?php

use App\Enums\QuoteStatus;
use App\Filament\Resources\ArticleCategories\Pages\CreateArticleCategory;
use App\Filament\Resources\ArticleCategories\Pages\ListArticleCategories;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\Discounts\Pages\CreateDiscount;
use App\Filament\Resources\Discounts\Pages\ListDiscounts;
use App\Filament\Resources\Families\Pages\CreateFamily;
use App\Filament\Resources\Families\Pages\ListFamilies;
use App\Filament\Resources\Quotes\Pages\CreateQuote;
use App\Filament\Resources\Quotes\Pages\ListQuotes;
use App\Filament\Resources\Quotes\Pages\ViewQuote;
use App\Filament\Resources\Tariffs\Pages\CreateTariff;
use App\Filament\Resources\Tariffs\Pages\ListTariffs;
use App\Filament\Widgets\LatestQuotes;
use App\Filament\Widgets\QuoteStats;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Client;
use App\Models\Discount;
use App\Models\Family;
use App\Models\Quote;
use App\Models\Tariff;
use App\Models\User;
use App\Services\QuotePricingService;
use App\Services\QuoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Database\Seeders\QuotationSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('super_admin', 'web');
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    Sanctum::actingAs($this->admin);
    $this->client = Client::factory()->create();
    $this->article = Article::factory()->create(['price' => 999, 'height' => 720, 'width' => 450, 'depth' => 330, 'thickness' => 16]);
    $this->tariff = Tariff::factory()->create(['reference' => $this->article->reference, 'price' => 150]);
    Discount::factory()->create(['client_id' => $this->client->id, 'family_id' => $this->article->family_id, 'percentage' => 10]);
});

function quotationPayload($test): array
{
    return ['client_id' => $test->client->id, 'quote_date' => today()->toDateString(), 'lines' => [['article_id' => $test->article->id, 'tariff_id' => $test->tariff->id, 'quantity' => 2]]];
}

test('resolves discounts only for the matching client and article family', function () {
    $pricing = app(QuotePricingService::class);
    expect($pricing->resolveDiscount($this->client, $this->article))->toBe('10.00')
        ->and($pricing->resolveDiscount($this->client, null))->toBe('0.00')
        ->and($pricing->resolveDiscount(Client::factory()->create(), $this->article))->toBe('0.00')
        ->and($pricing->resolveDiscount($this->client, Article::factory()->create()))->toBe('0.00');
});

test('recalculates line and quote totals after saving and deleting lines', function () {
    $quote = app(QuoteService::class)->save(quotationPayload($this));
    expect($quote->total_excl_tax)->toBe('270.00')->and($quote->total_tax)->toBe('54.00')->and($quote->total_incl_tax)->toBe('324.00');
    $line = $quote->lines->first();
    $line->update(['quantity' => 3]);
    expect($quote->fresh()->total_incl_tax)->toBe('486.00');
    $line->delete();
    expect($quote->fresh()->total_incl_tax)->toBe('0.00');
});

test('creates a quote through the API using authoritative snapshots and family discounts', function () {
    $payload = quotationPayload($this);
    $payload['lines'][0]['unit_price'] = 1;
    $otherArticle = Article::factory()->create();
    $otherTariff = Tariff::factory()->create(['reference' => $otherArticle->reference, 'price' => 80]);
    $payload['lines'][] = ['article_id' => $otherArticle->id, 'tariff_id' => $otherTariff->id, 'quantity' => 1];
    $response = $this->postJson('/api/v1/quotes', $payload)->assertCreated()
        ->assertJsonPath('data.total_excl_tax', '350.00')->assertJsonPath('data.total_tax', '70.00')
        ->assertJsonPath('data.total_incl_tax', '420.00')->assertJsonPath('data.lines.0.unit_price', '150.00')
        ->assertJsonPath('data.lines.0.discount_percent', '10.00')->assertJsonPath('data.lines.1.discount_percent', '0.00');
    expect($response->json('data.quote_number'))->toMatch('/^DEV-\d{4}-\d{4,}$/');
});

test('accepts a discount override and rounds each line and its tax', function () {
    $this->tariff->update(['price' => '0.05']);
    $payload = quotationPayload($this);
    $payload['lines'][0] = ['article_id' => $this->article->id, 'tariff_id' => $this->tariff->id, 'quantity' => 1, 'discount_percent' => 50, 'tax_rate' => 20];
    $this->postJson('/api/v1/quotes', $payload)->assertCreated()->assertJsonPath('data.total_excl_tax', '0.03')->assertJsonPath('data.total_tax', '0.01')->assertJsonPath('data.total_incl_tax', '0.04');
});

test('blocks editing non-draft quotes and validates transitions', function () {
    $quote = app(QuoteService::class)->save(quotationPayload($this));
    $this->postJson("/api/v1/quotes/{$quote->id}/status", ['status' => 'accepted'])->assertUnprocessable();
    $this->postJson("/api/v1/quotes/{$quote->id}/status", ['status' => 'sent'])->assertOk();
    $this->putJson("/api/v1/quotes/{$quote->id}", quotationPayload($this))->assertForbidden();
    expect(fn () => $quote->fresh()->lines->first()->update(['quantity' => 4]))->toThrow(ValidationException::class);
    $this->postJson("/api/v1/quotes/{$quote->id}/status", ['status' => 'accepted'])->assertOk();
    $this->postJson("/api/v1/quotes/{$quote->id}/status", ['status' => 'draft'])->assertUnprocessable();
});

test('requires an article and its linked tariff and rolls back failed quote creation', function () {
    $payload = quotationPayload($this);
    $payload['lines'][0]['tariff_id'] = Tariff::factory()->create()->id;
    $this->postJson('/api/v1/quotes', $payload)->assertUnprocessable()->assertJsonStructure(['message', 'errors']);
    $payload['lines'][0] = ['quantity' => 1];
    $this->postJson('/api/v1/quotes', $payload)->assertUnprocessable();
    expect(Quote::count())->toBe(0);
    expect(fn () => app(QuoteService::class)->save(['client_id' => $this->client->id, 'lines' => [['article_id' => $this->article->id, 'quantity' => 0]]]))->toThrow(ValidationException::class);
    expect(Quote::count())->toBe(0);
});

test('duplicates snapshots into a fresh draft and soft deletes quotes', function () {
    $quote = app(QuoteService::class)->save(quotationPayload($this));
    app(QuoteService::class)->transition($quote, QuoteStatus::Sent);
    $this->article->update(['price' => 999]);
    $copy = $this->postJson("/api/v1/quotes/{$quote->id}/duplicate")->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.lines.0.unit_price', '150.00');
    expect($copy->json('data.quote_number'))->not->toBe($quote->quote_number);
    $this->deleteJson("/api/v1/quotes/{$quote->id}")->assertNoContent();
    expect(Quote::withTrashed()->find($quote->id)->trashed())->toBeTrue();
});

test('filters paginated quotes and returns lines on detail', function () {
    $quote = app(QuoteService::class)->save(quotationPayload($this));
    $this->getJson('/api/v1/quotes?status=draft&client_id='.$this->client->id.'&date_from='.today()->toDateString())->assertOk()->assertJsonCount(1, 'data')->assertJsonStructure(['data', 'links', 'meta']);
    $this->getJson("/api/v1/quotes/{$quote->id}")->assertOk()->assertJsonCount(1, 'data.lines');
    $this->getJson('/api/v1/quotes?status=accepted')->assertOk()->assertJsonCount(0, 'data');
});

test('enforces policies for quotation catalogue and quotes', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/v1/quotes')->assertForbidden()->assertJsonStructure(['message', 'errors']);
    $this->postJson('/api/v1/quotes', quotationPayload($this))->assertForbidden();
    $this->getJson('/api/v1/articles')->assertForbidden();
});

test('supports catalogue CRUD search and category trees without leaking legacy discounts', function () {
    $family = $this->postJson('/api/v1/families', ['code' => 'TEST-F', 'title' => 'Test family'])->assertCreated()->json('data.id');
    expect(Family::find($family)->name)->toBe('Test family');
    $this->putJson("/api/v1/families/{$family}", ['code' => 'TEST-F', 'title' => 'Updated family'])->assertOk();
    $this->getJson('/api/v1/families?search=Updated')->assertOk()->assertJsonCount(1, 'data');
    $parent = ArticleCategory::factory()->create(['title' => 'Root']);
    $child = ArticleCategory::factory()->create(['title' => 'Child', 'parent_id' => $parent->id]);
    $this->getJson('/api/v1/article-categories/tree')->assertOk()->assertJsonFragment(['title' => 'Child']);
    $this->putJson("/api/v1/article-categories/{$parent->id}", ['title' => 'Root', 'parent_id' => $child->id])->assertUnprocessable();
    $this->getJson('/api/v1/articles?family_id='.$this->article->family_id.'&search='.$this->article->reference)->assertOk()->assertJsonCount(1, 'data');
    $this->postJson('/api/v1/discounts', ['client_id' => $this->client->id, 'family_id' => $this->article->family_id, 'percentage' => 20])->assertUnprocessable();
    $this->deleteJson("/api/v1/families/{$family}")->assertNoContent();
});

test('creates a quote from the Filament form', function () {
    $this->actingAs($this->admin, 'web');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    Livewire::test(CreateQuote::class)->assertOk()->fillForm([
        'client_id' => $this->client->id,
        'quote_date' => today()->toDateString(),
        'lines' => [['article_id' => $this->article->id, 'tariff_id' => $this->tariff->id, 'quantity' => 2, 'discount_percent' => 10, 'tax_rate' => 20]],
    ])->call('create')->assertHasNoFormErrors();
    expect(Quote::sole()->total_incl_tax)->toBe('324.00');
});

test('renders a quotation PDF', function () {
    $quote = app(QuoteService::class)->save(quotationPayload($this));
    $pdf = Pdf::loadView('quotes.pdf', ['quote' => $quote]);
    expect(substr($pdf->output(), 0, 5))->toBe('%PDF-');
});

test('renders catalogue forms and tables using Filament 5', function (string $page) {
    $this->actingAs($this->admin, 'web');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    Livewire::test($page)->assertOk();
})->with([
    ListFamilies::class,
    CreateFamily::class,
    ListArticleCategories::class,
    CreateArticleCategory::class,
    ListArticles::class,
    CreateArticle::class,
    ListTariffs::class,
    CreateTariff::class,
    ListClients::class,
    CreateClient::class,
    ListDiscounts::class,
    CreateDiscount::class,
    ListQuotes::class,
]);

test('renders read-only sent quote details and quote widgets', function () {
    $this->actingAs($this->admin, 'web');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    $quote = app(QuoteService::class)->save(quotationPayload($this));
    app(QuoteService::class)->transition($quote, QuoteStatus::Sent);
    Livewire::test(ViewQuote::class, ['record' => $quote->id])->assertOk();
    Livewire::test(QuoteStats::class)->assertOk();
    Livewire::test(LatestQuotes::class)->assertOk();
});

test('seeds quotation samples idempotently', function () {
    $this->seed(QuotationSeeder::class);
    $this->seed(QuotationSeeder::class);
    expect(Quote::where('notes', 'Quotation sample data')->count())->toBe(1);
});

test('retains existing line snapshots when editing a draft', function () {
    $quote = app(QuoteService::class)->save(quotationPayload($this));
    $line = $quote->lines->first();
    $this->article->update(['price' => 999, 'designation' => 'Changed catalogue designation']);
    $payload = quotationPayload($this);
    $payload['lines'][0]['id'] = $line->id;
    $payload['lines'][0]['quantity'] = 3;
    $this->putJson("/api/v1/quotes/{$quote->id}", $payload)->assertOk()->assertJsonPath('data.lines.0.unit_price', '150.00')->assertJsonPath('data.total_incl_tax', '486.00');
});

test('creates and updates every catalogue resource with unique validation', function () {
    $category = $this->postJson('/api/v1/article-categories', ['title' => 'Hardware'])->assertCreated()->json('data.id');
    $articleData = ['reference' => 'HARD-001', 'designation' => 'Cabinet handle', 'price' => 12.50, 'family_id' => $this->article->family_id, 'category_id' => $category];
    $article = $this->postJson('/api/v1/articles', $articleData)->assertCreated()->json('data.id');
    $this->putJson("/api/v1/articles/{$article}", $articleData)->assertOk();
    $this->postJson('/api/v1/articles', $articleData)->assertUnprocessable();
    $tariffData = ['reference' => 'HARD-001', 'title' => 'Assembly', 'designation' => 'Assembly hour', 'type' => 'service', 'price' => 60];
    $tariff = $this->postJson('/api/v1/tariffs', $tariffData)->assertCreated()->json('data.id');
    $this->putJson("/api/v1/tariffs/{$tariff}", $tariffData)->assertOk();
    $clientData = ['code' => 'TEST-CLI', 'name' => 'Test studio', 'email' => 'studio@example.test', 'password' => 'TestPassword123!'];
    $client = $this->postJson('/api/v1/clients', $clientData)->assertCreated()->json('data.id');
    $this->putJson("/api/v1/clients/{$client}", $clientData)->assertOk();
    $discountData = ['client_id' => $client, 'family_id' => $this->article->family_id, 'percentage' => 12.5];
    $discount = $this->postJson('/api/v1/discounts', $discountData)->assertCreated()->json('data.id');
    $this->putJson("/api/v1/discounts/{$discount}", $discountData)->assertOk();
    $this->deleteJson('/api/v1/families/'.$this->article->family_id)->assertConflict();
});

test('updates quote form prices and discounts when selecting sources and clients', function () {
    $this->actingAs($this->admin, 'web');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    $component = Livewire::test(CreateQuote::class)->assertOk();
    $key = array_key_first($component->get('data.lines'));
    $component->assertFormFieldIsHidden("lines.{$key}.tariff_id")
        ->set('data.client_id', $this->client->id)
        ->set("data.lines.{$key}.article_id", $this->article->id)
        ->assertFormFieldIsVisible("lines.{$key}.tariff_id")
        ->assertSet("data.lines.{$key}.unit_price", '999.00')
        ->set("data.lines.{$key}.tariff_id", $this->tariff->id)
        ->assertSet("data.lines.{$key}.unit_price", '150.00')
        ->assertSet("data.lines.{$key}.discount_percent", '10.00')
        ->set("data.lines.{$key}.quantity", 2)
        ->assertSee('270.00 MAD')
        ->assertSee('324.00 MAD');
    $otherClient = Client::factory()->create();
    $component->set('data.client_id', $otherClient->id)->assertSet("data.lines.{$key}.discount_percent", '0.00')
        ->set("data.lines.{$key}.tariff_id", null)->assertSet("data.lines.{$key}.unit_price", '999.00');
    $withoutTariffs = Article::factory()->create(['price' => 80]);
    $component->set("data.lines.{$key}.tariff_id", $this->tariff->id)
        ->set("data.lines.{$key}.article_id", $withoutTariffs->id)
        ->assertFormFieldIsHidden("lines.{$key}.tariff_id")
        ->assertSet("data.lines.{$key}.tariff_id", null)
        ->assertSet("data.lines.{$key}.unit_price", '80.00');
});

test('rejects requests without a Sanctum user using the consistent error shape', function () {
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/quotes')->assertUnauthorized()->assertContent('{"message":"Unauthenticated.","errors":{}}');
});

test('uses article price without a tariff and rejects unrelated tariffs', function () {
    $payload = quotationPayload($this);
    unset($payload['lines'][0]['tariff_id']);
    $this->postJson('/api/v1/quotes', $payload)->assertCreated()->assertJsonPath('data.lines.0.tariff_id', null)->assertJsonPath('data.lines.0.unit_price', '999.00');
    $payload['lines'][0]['tariff_id'] = Tariff::factory()->create()->id;
    $this->postJson('/api/v1/quotes', $payload)->assertUnprocessable();
    expect(Quote::count())->toBe(1);
});

test('accepts an explicit null tariff and retains a selected zero-priced tariff', function () {
    $payload = quotationPayload($this);
    $payload['lines'][0]['tariff_id'] = null;
    $this->postJson('/api/v1/quotes', $payload)->assertCreated()->assertJsonPath('data.lines.0.unit_price', '999.00');
    $this->tariff->update(['price' => 0]);
    $this->postJson('/api/v1/quotes', quotationPayload($this))->assertCreated()->assertJsonPath('data.lines.0.unit_price', '0.00');
});

test('snapshots article dimensions and tariff prices independently of catalogue changes', function () {
    $quote = app(QuoteService::class)->save(quotationPayload($this));
    $line = $quote->lines->first();
    expect($line->unit_price)->toBe('150.00')->and($line->height)->toBe('720.00')->and($line->width)->toBe('450.00')
        ->and($line->depth)->toBe('330.00')->and($line->thickness)->toBe('16.00')
        ->and($line->tariff_reference)->toBe($this->tariff->reference);
    $this->article->update(['height' => 900, 'width' => 900]);
    $this->tariff->update(['price' => 500, 'designation' => 'Changed tariff']);
    $payload = quotationPayload($this);
    $payload['lines'][0]['id'] = $line->id;
    $this->putJson("/api/v1/quotes/{$quote->id}", $payload)->assertOk()
        ->assertJsonPath('data.lines.0.height', '720.00')->assertJsonPath('data.lines.0.width', '450.00')
        ->assertJsonPath('data.lines.0.unit_price', '150.00');
    $copy = app(QuoteService::class)->duplicate($quote->fresh());
    expect($copy->lines->first()->height)->toBe('720.00')->and($copy->lines->first()->unit_price)->toBe('150.00');
    $html = view('quotes.pdf', ['quote' => $copy])->render();
    expect($html)->toContain('H: 720.00')->toContain('W: 450.00')->toContain($line->tariff_reference);
});

test('allows draft dimension overrides without changing the article', function () {
    $payload = quotationPayload($this);
    $payload['lines'][0] += ['height' => 750, 'width' => 520, 'depth' => 350, 'thickness' => 18];
    $this->postJson('/api/v1/quotes', $payload)->assertCreated()
        ->assertJsonPath('data.lines.0.height', '750.00')->assertJsonPath('data.lines.0.width', '520.00');
    expect($this->article->fresh()->height)->toBe('720.00');
});

test('Filament allows an article without a tariff and removes the line type field', function () {
    $this->actingAs($this->admin, 'web');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    $component = Livewire::test(CreateQuote::class)->fillForm([
        'client_id' => $this->client->id, 'quote_date' => today()->toDateString(),
        'lines' => [['article_id' => $this->article->id, 'quantity' => 1, 'discount_percent' => 0, 'tax_rate' => 20]],
    ]);
    $component->assertDontSee('Line type')->call('create')->assertHasNoFormErrors();
    expect(Quote::sole()->lines->first()->unit_price)->toBe('999.00');
});

test('Filament tariffs use the article reference without manual links', function () {
    $this->actingAs($this->admin, 'web');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    $article = Article::factory()->create(['reference' => 'CAB005001']);
    Livewire::test(CreateTariff::class)->fillForm([
        'title' => 'Special price', 'reference' => $article->reference,
        'type' => 'Special', 'designation' => 'Special cabinet tariff', 'price' => 150,
    ])->call('create')->assertHasNoFormErrors();
    expect($article->tariffs->sole()->reference)->toBe('CAB005001')
        ->and($article->tariffs->sole()->article->id)->toBe($article->id)
        ->and(DB::table('article_tariff')->count())->toBe(0);
    $component = Livewire::test(CreateQuote::class);
    $key = array_key_first($component->get('data.lines'));
    $component->set('data.client_id', $this->client->id)->set("data.lines.{$key}.article_id", $article->id)
        ->assertFormFieldIsVisible("lines.{$key}.tariff_id")
        ->set("data.lines.{$key}.tariff_id", $article->tariffs->sole()->id)
        ->assertSet("data.lines.{$key}.unit_price", '150.00')
        ->call('create')->assertHasNoFormErrors();
    expect(Quote::sole()->lines->sole()->tariff_id)->toBe($article->tariffs->sole()->id);
});

test('quotation clients are existing users and share their order discounts', function () {
    $user = User::factory()->create(['name' => 'Existing customer']);
    $discount = Discount::create(['user_id' => $user->id, 'family_id' => $this->article->family_id, 'percentage' => 12.5]);
    expect($discount->client_id)->toBe($user->id)
        ->and(Client::findOrFail($user->id)->getTable())->toBe('users')
        ->and(Client::findOrFail($user->id)->discounts->sole()->id)->toBe($discount->id)
        ->and(app(QuotePricingService::class)->resolveDiscount($user, $this->article))->toBe('12.50');
    $payload = quotationPayload($this);
    $payload['client_id'] = $user->id;
    $this->postJson('/api/v1/quotes', $payload)->assertCreated()
        ->assertJsonPath('data.client.id', $user->id)->assertJsonPath('data.client.email', $user->email)
        ->assertJsonPath('data.total_incl_tax', '315.00');
    $this->getJson('/api/v1/clients/'.$user->id)->assertOk()->assertJsonPath('data.email', $user->email)->assertJsonMissingPath('data.password');
    expect(DB::table('clients')->count())->toBe(0);
});

test('new quotation clients create ordinary user accounts without panel access', function () {
    $id = $this->postJson('/api/v1/clients', ['name' => 'New customer', 'email' => 'new-customer@example.test', 'password' => 'Password123!'])
        ->assertCreated()->assertJsonMissingPath('data.password')->json('data.id');
    $user = User::findOrFail($id);
    expect($user->hasRole('client'))->toBeTrue()
        ->and(Hash::check('Password123!', $user->password))->toBeTrue();
});

test('quotation managers cannot edit staff user accounts through the clients API', function () {
    $manager = User::factory()->create();
    $permission = Permission::findOrCreate('manage_quotes', 'web');
    $manager->givePermissionTo($permission);
    Sanctum::actingAs($manager);
    $this->putJson('/api/v1/clients/'.$this->admin->id, ['name' => 'Changed', 'email' => $this->admin->email, 'password' => 'ChangedPassword123!'])->assertForbidden();
});

test('client filters render users without a username using their name or email', function () {
    $this->actingAs($this->admin, 'web');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();
    $user = User::factory()->create(['name' => null, 'first_name' => 'Sara', 'last_name' => 'Amrani']);
    $unnamed = User::factory()->create(['name' => null, 'first_name' => null, 'last_name' => null]);
    Discount::create(['user_id' => $user->id, 'family_id' => $this->article->family_id, 'percentage' => 10]);
    Livewire::test(ListDiscounts::class)->assertOk()->assertSee('Sara Amrani')->assertSee($unnamed->email)
        ->filterTable('client', $user->id)->assertCountTableRecords(1);
    Livewire::test(ListQuotes::class)->assertOk()->filterTable('client', $user->id)->assertCountTableRecords(0);
});

test('API quote creation generates its date and updates preserve it', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 00:30:00', 'Africa/Casablanca'));
    $data = quotationPayload($this);
    $data['quote_date'] = '1990-01-01';
    $data['valid_until'] = '2099-01-01';
    $id = $this->postJson('/api/v1/quotes', $data)->assertCreated()
        ->assertJsonPath('data.quote_date', '2026-12-08')
        ->assertJsonPath('data.valid_until', null)->json('data.id');
    $this->travelTo(CarbonImmutable::parse('2026-12-09 00:30:00', 'Africa/Casablanca'));
    $data['quote_date'] = '2000-01-01';
    $this->putJson('/api/v1/quotes/'.$id, $data)->assertOk()
        ->assertJsonPath('data.quote_date', '2026-12-08')->assertJsonPath('data.valid_until', null);
    $this->postJson('/api/v1/quotes/'.$id.'/duplicate')->assertCreated()
        ->assertJsonPath('data.quote_date', '2026-12-09');
});
