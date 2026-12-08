# Quotations

For the complete endpoint-by-endpoint reference and request/response examples, see [Quote API reference](QUOTE_API.md).

Quotation catalogue, REST API, Filament administration, and PDF downloads for Laravel 12.71 / Filament 5.11. Existing package versions are retained; `barryvdh/laravel-dompdf` 3.1.2 and its dependencies were added. Monetary calculations require PHP BCMath and use decimal arithmetic with half-up rounding.

## Installation and access

On the configured application database:

```bash
composer install
php artisan migrate
php artisan db:seed --class=QuotationSeeder
php artisan serve
```

The sample seeder is repeatable and creates catalogue data, two sample client accounts in `users` with random passwords, a family discount, one draft quote, and the `manage_quotes` permission. It does not reset existing passwords or grant staff access.

Open `http://localhost:8000/admin/login` and sign in with an existing administrator. Access to quotation records requires the `super_admin` role or the `manage_quotes` permission. The existing panel also rejects users with the `client` role.

For a new administrator, run `php artisan make:filament-user`, then grant access using Tinker:

```bash
php artisan tinker
```

```php
$user = App\Models\User::where('email', 'your-admin@example.com')->firstOrFail();
$user->givePermissionTo(Spatie\Permission\Models\Permission::findOrCreate('manage_quotes', 'web'));
```

Use a staff account without the `client` role. The permission grants quotation management, not unrelated application permissions.

In Filament, **Catalog** contains Families, Article Categories, Articles, and Tariffs. **Sales** contains Clients, Discounts, and Quotes. Client edit pages use the same user records and include a discounts relation manager. Client responses retain `number`/`title` aliases for the user code/display name, alongside name, email, and phone. Passwords are never returned. New accounts receive the client role; quotation managers cannot edit staff accounts through this endpoint. Quote detail pages display locked records and offer authorized status, duplicate, and PDF actions.

The PDF uses `APP_NAME` as the company header and MAD as the display currency. Update `resources/views/quotes/pdf.blade.php` for your company's address/logo/legal details. It renders escaped text and does not load remote images.

## Compatibility and schema choices

- Existing `families` and `discounts` tables are extended rather than replaced. Legacy family `name`, image, and description fields remain. `title` is backfilled from `name`, and the model keeps title/name in sync. Existing family code lengths are retained in the database; quotation API/admin validation limits new codes to 30 characters.
- Quotation clients use the existing `users` table. `Client` is a quotation-facing model of that table; it does not create separate client records. Quote `client_id` references `users.id`. Existing user discounts are backfilled so `discounts.client_id` and `discounts.user_id` identify the same user, and model saves keep them synchronized. Orders and quotes therefore share the same discounts and percentages. The user/family pair remains unique.
- Articles use a separate category hierarchy and catalogue, leaving existing products/categories unchanged. Numeric dimensions are nullable decimal values, suitable for services or articles without a physical size.
- Every new quote line requires an article. A tariff whose `reference` matches the article `reference` is optional. No manual linking is needed. The selected tariff supplies the unit price when present; otherwise the article price is used; the article supplies identity, dimensions, and the family discount. Requests, services, and model validation enforce this pairing. Historical single-source lines remain stored unchanged; draft edits must select an article.
- Foreign keys are indexed. Referenced articles/tariffs/families/clients cannot be deleted while required by existing quote records. Category deletion clears nullable parent/category references. Client deletion cascades its discounts when no quote blocks deletion. Quotes use soft deletion.
- The yearly `quote_sequences` row is updated under a transaction/row lock to generate numbers such as `DEV-2026-0001`. Numbers are not reused after soft deletion. Four digits are the minimum width, not an annual limit. The year uses the application clock, independently of the supplied quote date.
- The quote date defaults to today. MySQL deployments should support expression defaults (`CURRENT_DATE`, MySQL 8.0.13+).
- Status transitions are explicit: `draft → sent → accepted | rejected | expired`. Terminal statuses cannot reopen; duplicate a quote to create a new draft. Quotes must contain a line before sending. Expiry is an explicit transition, not a scheduled job.
- Only draft headers/lines can be edited. Duplication copies original article/tariff snapshots, dimensions, quantities, discounts, and tax rates into a new numbered draft dated today, with no validity date. It does not reprice from the catalogue.
- Quantity is stored to three decimal places, prices and rates to two. Each line's discounted net amount is rounded to two decimals; each line's tax is then rounded to two decimals. Quote totals sum these rounded amounts. No shipping fee, payment, or order is created automatically.

## API connection and errors

Base URL: `http://localhost:8000/api/v1`. All quotation endpoints require a **Sanctum bearer token** and the authorization described above. The new versioned routes do not require the legacy `X-API-Key` header. The existing `/api/login` route still requires that header to obtain a token, or issue a token for an authorized staff user through your existing administration process.

```bash
export BASE_URL='http://localhost:8000/api/v1'
export TOKEN='<authorized-staff-sanctum-token>'
```

Examples use Bash syntax; Windows users can use Git Bash/WSL or adapt the commands to `curl.exe` and PowerShell variables.

Single resources use `{"data":{...}}`. Lists use `{"data":[...],"links":{...},"meta":{...}}`. Tree results use `{"data":[...]}` without pagination. Decimal monetary/quantity values serialize as strings.

All `/api/v1` failures use:

```json
{"message":"Validation failed.","errors":{"client_id":["The selected client id is invalid."]}}
```

Other errors use the same keys with an empty `errors` object. Status codes: **401** unauthenticated; **403** unauthorized or editing a locked quote; **404** missing/soft-deleted record; **409** unique/foreign-key conflict; **422** invalid input, category cycle, or invalid status transition; **500** unexpected error (internal details are not returned).

Successful creates/duplicates return **201**, reads/updates/status changes **200**, deletes **204** with no body.

## Catalogue API

### Article file import in Filament

Open **Catalog → Articles → Import articles**. Upload an `.xlsx`, `.xls`, or UTF-8 `.csv` file, choose the required family and optional article category, and submit. **Download import template** on the same page provides the nine example cabinet rows from [articles-template.csv](../resources/imports/articles-template.csv).

The first row must contain these headers (column order is flexible):

| French header | English alternative | Article field |
| --- | --- | --- |
| Référence | reference | reference |
| Désignation Propre | designation | designation |
| Dimensions | dimensions | height × width |
| Profondeur | depth | depth |
| Épaisseur | thickness | thickness |
| Prix | price | price |
| Couleur | color | color |

For example, `CAB005001;Caisson Haut Égouttoir;800 * 450;330;16;118,97;Blanc` creates an article with height `800.00`, width `450.00`, depth `330.00`, thickness `16.00`, and price `118.97`. All nine references are separate articles, including `CAB07001`, which is preserved as supplied.

- Headers are case/accent insensitive. Dimensions accept `*`, `x`, or `×` separators and mean **height first, width second**. Prices accept decimal commas or dots, including French space thousands separators. CSV delimiters are detected automatically; the template uses semicolons so comma decimal prices need no quoting.
- Required values: reference, designation, dimensions, price. Depth, thickness, and color cells can be blank, but their headers must be present. Dimensions must be positive; prices/depth/thickness nonnegative; numeric values accept at most two decimal places. Numeric Excel cells are supported.
- Only the first worksheet is imported. The upload limit is 10 MB and the row limit is 10,000 data rows. Blank rows are skipped.
- Duplicate references in the file are rejected. Existing references are rejected by default; enable **Update existing articles by reference** to update their imported fields. The selected family/category apply to every imported row; leaving category blank clears it on updated articles. Other existing article fields and saved quote snapshots remain unchanged.
- The import runs in one transaction: invalid rows or conflicts roll back all changes. Errors identify spreadsheet row numbers (header is row 1), with up to 20 validation messages shown. Success reports created/updated counts. Import is protected by the article creation/update policies and uses temporary uploads.

Implementation: `app/Imports/ArticleImport.php`, `app/Filament/Resources/Articles/Actions/ImportArticlesAction.php`, the Articles list header actions, and `tests/Feature/ArticleImportTest.php`. This imports quotation articles; the existing product stock import remains separate.

### REST catalogue endpoints

Each resource supports the same CRUD routes, with numeric IDs:

| Method | Path | Behavior |
| --- | --- | --- |
| GET | /{resource} | Paginated list |
| POST | /{resource} | Create using the fields below |
| GET | /{resource}/{id} | Detail |
| PUT or PATCH | /{resource}/{id} | Update; required fields below must be included |
| DELETE | /{resource}/{id} | Delete, subject to referential integrity |

Resources: `families`, `article-categories`, `articles`, `tariffs`, `clients`, `discounts`. Search uses `?search=...`; pagination uses positive `page` and `per_page` (default 15, max 100). All catalogue lists support `created_from` and `created_to` as inclusive `YYYY-MM-DD` filters.

| Resource | Required fields | Optional fields and defaults | Search / additional filters |
| --- | --- | --- | --- |
| families | `code` unique string max 30; `title` string max 150 | None | Search code/title |
| article-categories | `title` string max 150 | `parent_id`: nullable existing category ID; cycles rejected | Search title; filter `parent_id` |
| articles | `reference` unique string max 50; `designation` string max 255; `family_id` existing family ID | `name` nullable string max 150; `price` nonnegative decimal default 0; `color` nullable string max 255; `height`, `width`, `depth`, `thickness` nullable nonnegative decimals; `edge_banding` nullable string max 100; `description` nullable text; `category_id` nullable existing article category ID | Search reference/designation/name; filter `family_id`, `category_id` |
| tariffs | `title` string max 150; `reference` existing article reference, unique string max 50; `type` string max 50; `designation` string max 255 | `description` nullable text; `price` nonnegative decimal default 0 | Search title/reference/designation; filter `type` |
| clients | `name` string max 255; `email` unique user email max 255; `password` min 8 on creation | Optional `code`, `first_name`, `last_name`, `phone` (unique when supplied); password optional on update | Reads/writes `users`; search name/first_name/last_name/email/code |
| discounts | `client_id` existing user ID; `family_id` existing family; `percentage` numeric 0–100 | Unique client/family pair | Search percentage; filter `client_id`, `family_id` |

Prices are limited to `9999999999.99`; physical dimensions to `99999999.99`. Resource responses contain their documented fields plus `id`, `created_at`, and `updated_at`.

### GET examples

```bash
curl "$BASE_URL/families?search=front&per_page=15" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/article-categories?parent_id=1" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/article-categories/tree" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/articles?family_id=1&category_id=2&search=white" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/articles/1" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/tariffs?type=service" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/clients?search=Atlas" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/discounts?client_id=1&family_id=1" -H "Authorization: Bearer $TOKEN"
```

Tree response:

```json
{"data":[{"id":1,"title":"Kitchen components","parent_id":null,"children":[{"id":2,"title":"Cabinet fronts","parent_id":1,"children":[]}]}]}
```

### POST data examples

IDs below are illustrative; use IDs returned from your own requests.

```bash
curl -X POST "$BASE_URL/families" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"code":"FRONT","title":"Cabinet fronts"}'

curl -X POST "$BASE_URL/article-categories" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"title":"Cabinet fronts","parent_id":null}'

curl -X POST "$BASE_URL/articles" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"reference":"FRONT-WH-720","designation":"White cabinet front 720 x 600 mm","name":"Classic white","price":150,"color":"White","height":720,"width":600,"depth":18,"thickness":18,"edge_banding":"ABS 1 mm","description":"Satin cabinet front","family_id":1,"category_id":1}'

curl -X POST "$BASE_URL/tariffs" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"title":"Installation","reference":"FRONT-WH-720","type":"service","designation":"Cabinet installation per hour","price":80}'

curl -X POST "$BASE_URL/clients" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"name":"Atlas Kitchen Studio","code":"CLIENT-001","email":"atlas@example.com","password":"ExamplePassword123!"}'

curl -X POST "$BASE_URL/discounts" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"client_id":1,"family_id":1,"percentage":10}'
```

Update and delete examples:

```bash
curl -X PUT "$BASE_URL/clients/1" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"name":"Atlas Kitchen Studio Ltd","email":"atlas@example.com","code":"CLIENT-001"}'
curl -X DELETE "$BASE_URL/discounts/1" -H "Authorization: Bearer $TOKEN"
```

## Quote lines in Filament

There is no Line type selector. Each line starts with an article, followed by an optional tariff. In **Catalog > Tariffs**, choose the article in the **Reference** field. Matching is automatic: `articles.reference = tariffs.reference`. Articles with no linked tariffs use their article price. No tariff is chosen automatically.

The tariff selector is visible only when the selected article has a tariff with the same Reference, and only lists matching tariffs. Changing the article clears the old tariff and restores the new article price. Clearing the tariff also restores the article price. Selecting a tariff sets its price as the unit price, replacing the article price. Quantity, family discount, and tax then determine the line total using the existing rounding rules.

Height, width, depth, and thickness (mm) are filled from the article and can be edited on draft quotes. Blank catalogue dimensions remain blank. They are saved on the quote line independently of the article. Tariff reference/designation are also snapshotted. Later catalogue changes do not change saved quotes. Dimensions and the selected tariff appear in quote details, the API response, and downloaded PDFs. Finalized quote lines stay read-only.

## Quote API

| Method | Path | Behavior |
| --- | --- | --- |
| GET | /quotes | Paginated quotes with client, newest first |
| GET | /quotes/{id} | Quote with client and ordered lines |
| POST | /quotes | Create a draft and snapshot lines in one transaction |
| PUT or PATCH | /quotes/{id} | Replace draft header/lines in one transaction |
| POST | /quotes/{id}/status | Apply a valid status transition |
| POST | /quotes/{id}/duplicate | Copy to a new draft with original snapshots |
| DELETE | /quotes/{id} | Soft delete |

List filters: `client_id`, `status`, inclusive `date_from`/`date_to` on quote date, and `search` on quote number. Dates use `YYYY-MM-DD`; `per_page` defaults to 15 and cannot exceed 100.

### POST /quotes and PUT /quotes/{id}

| Field | Rules |
| --- | --- |
| client_id | Required existing user ID from `users` |
| quote_date | Optional date, defaults today on creation |
| valid_until | Nullable date, on/after quote_date (or today when date omitted) |
| notes | Nullable string, max 10000 |
| lines | Required array, 1-100 items |
| lines[].article_id | Required existing article ID |
| lines[].tariff_id | Optional nullable existing tariff with the same Reference as this article |
| lines[].quantity | Required numeric, greater than 0, at most 3 decimals, max 999999999.999 |
| lines[].discount_percent | Optional override, numeric 0-100, at most 2 decimals; defaults to the client/article family discount |
| lines[].tax_rate | Optional numeric 0-100, at most 2 decimals; default 20 |
| lines[].height, width, depth, thickness | Optional nullable nonnegative dimensions, max 99999999.99, at most 2 decimals; omitted dimensions are copied from the article for new lines |
| lines[].id | On update, original line ID to retain identity/price snapshots; article and tariff must be unchanged and line must belong to this quote |

Get an article's permitted tariffs with `GET /articles/{id}`; the resource includes a `tariffs` array. Create or edit tariffs in Filament and select the matching article Reference.

The server snapshots reference/designation from the article and unit price/reference/designation from the selected tariff. Without a tariff, the article price is used. A selected tariff replaces that price, including a tariff priced at zero. Submitted `unit_price`, totals, status, quote number, and creator are not accepted as authoritative input. An unrelated tariff returns 422.

PUT/PATCH replaces the whole lines array. Omitted lines are removed. Unchanged lines with IDs preserve saved price/identity and omitted dimensions; supplied dimensions update the draft snapshot. For a different article or tariff, omit the old line ID to request a new snapshot.

```bash
curl -X POST "$BASE_URL/quotes" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"client_id":1,"lines":[{"article_id":1,"tariff_id":2,"quantity":2,"height":800,"width":450,"depth":330,"thickness":16}]}'
```

For a selected tariff priced at 150 and a 10% family discount, the response has this shape (header fields and timestamps abbreviated):

```json
{
  "data": {
    "id": 1,
    "quote_number": "DEV-2026-0001",
    "client_id": 1,
    "status": "draft",
    "total_excl_tax": "270.00",
    "total_tax": "54.00",
    "total_incl_tax": "324.00",
    "lines": [{
      "id": 1, "line_number": 1, "article_id": 1, "tariff_id": 2,
      "reference": "CAB005001", "designation": "Cabinet front",
      "tariff_reference": "CAB005001", "tariff_designation": "Retail tariff",
      "height": "800.00", "width": "450.00", "depth": "330.00", "thickness": "16.00",
      "quantity": "2.000", "unit_price": "150.00", "discount_percent": "10.00",
      "tax_rate": "20.00", "line_total": "270.00"
    }]
  }
}
```

```bash
curl "$BASE_URL/quotes?status=draft&client_id=1" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/quotes/1" -H "Authorization: Bearer $TOKEN"
curl -X PUT "$BASE_URL/quotes/1" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"client_id":1,"lines":[{"id":1,"article_id":1,"tariff_id":2,"quantity":3,"width":500}]}'
curl -X POST "$BASE_URL/quotes/1/status" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' --data '{"status":"sent"}'
curl -X POST "$BASE_URL/quotes/1/duplicate" -H "Authorization: Bearer $TOKEN"
curl -X DELETE "$BASE_URL/quotes/1" -H "Authorization: Bearer $TOKEN"
```

PDF download is an authorized Filament action, not an additional REST route.

## Implementation files

| Area | Files |
| --- | --- |
| Schema | Six `database/migrations/2026_11_30_*` migrations, including line dimensions (the earlier manual link table is retained but unused; tariffs now match by Reference) |
| Domain | `app/Models/{ArticleCategory,Article,Tariff,Client,Quote,QuoteLine}.php`; extended `Family.php` and `Discount.php`; `app/Enums/QuoteStatus.php` |
| Pricing and workflow | `app/Services/QuotePricingService.php`, `QuoteService.php` |
| API | `app/Http/Controllers/Api/V1/`, `app/Http/Requests/V1/`, `app/Http/Resources/V1/`, `app/Http/Responses/QuotationErrorResponse.php`; routes and scoped exception rendering |
| Authorization | Policies for Family, ArticleCategory, Article, Tariff, Client, Discount, Quote |
| Administration | `app/Filament/Resources/QuotationCatalogueResource.php`; Families, ArticleCategories, Articles, Tariffs, Clients, Discounts, Quotes resources/pages; client discounts relation manager |
| Dashboard and PDF | `app/Filament/Widgets/{QuoteStats,LatestQuotes}.php`, `resources/views/quotes/pdf.blade.php` |
| Data and tests | Eight factories, `database/seeders/QuotationSeeder.php`, `tests/Feature/QuotationTest.php`; SQLite test compatibility in `tests/TestCase.php`; corrected existing home redirect test |

## Validation

```bash
php artisan test
```

The feature suite covers pricing, line save/delete totals, server price snapshots, rounding, API creation/validation/filtering, status transitions, draft locking, authorization, duplication, soft deletion, category cycles, catalogue CRUD, Filament quote creation, catalogue form/table rendering, locked quote viewing, widgets, PDF output, and repeatable sample seeding.

The existing users migration uses MySQL `concat()` in a generated column. The test base registers an equivalent deterministic SQLite function so the existing migration history can run under the SQLite test configuration, without changing historical migrations.

The main application database is MySQL (`intercocina`). Automated tests use isolated SQLite through the existing PHPUnit configuration; they do not clear the application database. New additive migrations are applied to the main database using `php artisan migrate`.

The user-client migration preserves the old `clients` table for legacy data, but the application no longer queries it for clients. Any legacy client must map to exactly one existing user through `clients.number = users.code` before migration; ambiguous data is rejected before schema changes. Automatic rollback is disabled because restoring the old ID meaning could misassign customers.
