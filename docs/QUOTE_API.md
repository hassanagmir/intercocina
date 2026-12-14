# Quote API reference

This document describes the implemented quotation API, including user-based clients, optional tariffs matched by reference, saved dimensions, and price snapshots. All IDs, tokens, and responses below are illustrative. Use records from your environment.

## Contents

1. [Connection and authorization](#connection-and-authorization)
2. [Endpoint index](#endpoint-index)
3. [Lookup clients, articles, tariffs, and discounts](#lookup-clients-articles-tariffs-and-discounts)
4. [List quotes](#list-quotes)
5. [Get one quote](#get-one-quote)
6. [Create a quote](#create-a-quote)
7. [Update a draft](#update-a-draft)
8. [Change status](#change-status)
9. [Duplicate a quote](#duplicate-a-quote)
10. [Delete a quote](#delete-a-quote)
11. [Response fields](#response-fields)
12. [Pricing and snapshots](#pricing-and-snapshots)
13. [Errors](#errors)
14. [Frontend integration checklist](#frontend-integration-checklist)

## Connection and authorization

Local base URL: **`http://localhost:8000/api/v1`**. Replace the origin when deploying. Paths in the sections below are relative to this URL.

All quotation endpoints require Laravel Sanctum authentication and a user with either:

- The `super_admin` role; or
- The `manage_quotes` permission.

These permissions allow administration across clients. An ordinary signed-in customer does not automatically have access to the quote API, and results are not limited to the token owner's quotes.

Headers:

```http
Authorization: Bearer <SANCTUM_ACCESS_TOKEN>
Accept: application/json
Content-Type: application/json
```

`Content-Type` is needed for JSON request bodies. The `/api/v1` routes do **not** require `X-API-Key`.

To obtain a token using the existing login endpoint, use `/api/login` (outside `/v1`), which **does** require the application API key. Login accepts an email address or username in `login`:

```bash
export ORIGIN='http://localhost:8000'
export BASE_URL="$ORIGIN/api/v1"
export API_KEY='<application-api-key>'

curl -X POST "$ORIGIN/api/login" \
  -H "X-API-Key: $API_KEY" \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  --data '{"login":"staff@example.com","password":"<password>"}'
```

The login response contains `access_token`, `token_type: "Bearer"`, `success`, and `user`. Copy the token:

```bash
export TOKEN='<access_token-from-login>'
```

The examples use Bash syntax. On Windows, use Git Bash/WSL or adapt them to `curl.exe` and PowerShell variables.

## Endpoint index

| Method | Endpoint | Success | Description |
| --- | --- | --- | --- |
| GET | `/quotes` | 200 | Filtered, paginated quote list |
| GET | `/quotes/{id}` | 200 | One quote with client and lines |
| POST | `/quotes` | 201 | Create a draft with lines |
| PUT or PATCH | `/quotes/{id}` | 200 | Update a draft and replace its lines |
| POST | `/quotes/{id}/status` | 200 | Apply a valid status transition |
| POST | `/quotes/{id}/duplicate` | 201 | Create a new draft from saved snapshots |
| DELETE | `/quotes/{id}` | 204 | Soft delete a quote |

`{id}` means the numeric quote ID, **not** `quote_number`. GET routes also support HEAD.

There is no REST endpoint for PDF downloads, individual quote-line CRUD, restoring deleted quotes, or automatically converting quotes to orders. PDF download is available through Filament.

## Lookup clients, articles, tariffs, and discounts

Quotation clients are records in **`users`**. The API keeps the field name `client_id`, but its value is a **`users.id`**. It does not refer to the legacy `clients` table.

Use these supporting endpoints with the same bearer authorization:

```bash
curl "$BASE_URL/clients?search=sara&per_page=15" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/clients/7" -H "Authorization: Bearer $TOKEN"

curl "$BASE_URL/articles?search=CAB005001&per_page=15" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/articles/12" -H "Authorization: Bearer $TOKEN"

curl "$BASE_URL/tariffs?search=CAB005001" -H "Authorization: Bearer $TOKEN"
curl "$BASE_URL/discounts?client_id=7&family_id=2" -H "Authorization: Bearer $TOKEN"
```

An article response includes its dimensions and a `tariffs` array. A tariff is eligible only when:

```text
tariffs.reference = articles.reference
```

Use the returned tariff's numeric `id` as `tariff_id`. Matching is automatic; no manual link table is needed. The tariff reference remains unique in the current schema, so an article currently has at most one tariff with an identical reference.

If the article's `tariffs` array is empty, omit `tariff_id` or send `null`. Use the article price. In Filament the selector is hidden in this case.

Discounts apply per user and article family. Existing order discounts and quotation discounts use the same user account and percentage. The supporting catalogue/user endpoints are described in [QUOTES.md](QUOTES.md).

## List quotes

**`GET /quotes`**

| Query parameter | Required | Rules and behavior |
| --- | --- | --- |
| `client_id` | No | Integer, existing user ID |
| `status` | No | `draft`, `sent`, `accepted`, `rejected`, `expired` |
| `date_from` | No | `YYYY-MM-DD`; inclusive minimum quote date |
| `date_to` | No | `YYYY-MM-DD`; inclusive maximum quote date |
| `search` | No | String, max 255; substring search on quote number |
| `per_page` | No | Integer 1–100; default 15 |
| `page` | No | Pagination page, normally a positive integer; default 1 |

Filters combine with AND. Date filters use `quote_date`, not creation time. Results are ordered by descending ID. There is no custom sort parameter. A reversed date range returns no matching records; the controller does not validate range ordering.

```bash
curl --get "$BASE_URL/quotes" \
  -H "Authorization: Bearer $TOKEN" \
  --data-urlencode 'client_id=7' \
  --data-urlencode 'status=draft' \
  --data-urlencode 'date_from=2026-11-01' \
  --data-urlencode 'date_to=2026-11-30' \
  --data-urlencode 'search=DEV-2026' \
  --data-urlencode 'per_page=15' \
  --data-urlencode 'page=1'
```

**200** returns `{ "data": [...], "links": {...}, "meta": {...} }`. Each list item contains the quote header and `client`. **List items omit `lines`**; fetch the detail endpoint to retrieve them.

Empty list example:

```json
{
  "data": [],
  "links": {
    "first": "http://localhost:8000/api/v1/quotes?page=1",
    "last": "http://localhost:8000/api/v1/quotes?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": null,
    "last_page": 1,
    "links": [
      {"url":null,"label":"&laquo; Previous","page":null,"active":false},
      {"url":"http://localhost:8000/api/v1/quotes?page=1","label":"1","page":1,"active":true},
      {"url":null,"label":"Next &raquo;","page":null,"active":false}
    ],
    "path": "http://localhost:8000/api/v1/quotes",
    "per_page": 15,
    "to": null,
    "total": 0
  }
}
```

Pagination labels may be translated. Pagination URLs retain supplied query filters. Follow `links.next` until it is `null`.

## Get one quote

**`GET /quotes/{id}`**

```bash
curl "$BASE_URL/quotes/1" \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
```

**200**, complete representative response:

```json
{
  "data": {
    "id": 1,
    "quote_number": "DEV-2026-0001",
    "client_id": 7,
    "client": {
      "id": 7,
      "number": "CLIENT-007",
      "title": "Sara Amrani",
      "name": "client7",
      "first_name": "Sara",
      "last_name": "Amrani",
      "email": "sara@example.com",
      "phone": "0612345678",
      "code": "CLIENT-007",
      "created_at": "2026-11-01T09:00:00.000000Z",
      "updated_at": "2026-11-30T10:00:00.000000Z"
    },
    "quote_date": "2026-11-30",
    "valid_until": "2026-12-30",
    "status": "draft",
    "total_excl_tax": "270.00",
    "total_tax": "54.00",
    "total_incl_tax": "324.00",
    "notes": "Delivery date to be agreed.",
    "created_by": 3,
    "lines": [
      {
        "id": 11,
        "line_number": 1,
        "article_id": 12,
        "tariff_id": 2,
        "reference": "CAB005001",
        "designation": "Caisson Haut Égouttoir",
        "tariff_reference": "CAB005001",
        "tariff_designation": "Special cabinet tariff",
        "height": "800.00",
        "width": "450.00",
        "depth": "330.00",
        "thickness": "16.00",
        "quantity": "2.000",
        "unit_price": "150.00",
        "discount_percent": "10.00",
        "tax_rate": "20.00",
        "line_total": "270.00"
      }
    ],
    "created_at": "2026-11-30T10:00:00.000000Z",
    "updated_at": "2026-11-30T10:00:00.000000Z"
  }
}
```

Missing or soft-deleted quote: **404**.

## Create a quote

**`POST /quotes`**

### Header fields

| Field | Required | Type / validation |
| --- | --- | --- |
| `client_id` | Yes | Integer; existing `users.id` |
| `quote_date` | Server-managed | Ignored in requests. Generated on creation in Africa/Casablanca; preserved on updates. |
| `valid_until` | Not accepted | Ignored in requests. New API quotes have no expiry; existing stored values are preserved. |
| `notes` | No | Nullable string, max 10000 characters |
| `lines` | Yes | Array of 1–100 line objects |

### Line fields

| Field | Required | Type / validation |
| --- | --- | --- |
| `article_id` | Yes | Integer; existing article ID |
| `tariff_id` | No | Nullable integer; existing tariff whose reference matches the selected article |
| `quantity` | Yes | Numeric, greater than 0; max `999999999.999`; at most 3 decimal places |
| `discount_percent` | No | Numeric 0–100; at most 2 decimal places; not nullable; default is the user's article-family discount or 0 |
| `tax_rate` | No | Numeric 0–100; at most 2 decimal places; not nullable; default 20 |
| `height` | No | Nullable numeric, 0–`99999999.99`, at most 2 decimal places |
| `width` | No | Same as height |
| `depth` | No | Same as height |
| `thickness` | No | Same as height |
| `id` | No | Integer for retaining an existing line during **updates only**; omit on creation |

Dimensions are in mm. An omitted dimension is copied from the article on a new line. Explicit `null` leaves it blank. Zero is a valid dimension value. To use default discount/tax values, omit those fields rather than sending `null`.

### Example without a tariff

```bash
curl -X POST "$BASE_URL/quotes" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  --data '{
    "client_id":7,
    "quote_date":"2026-11-30",
    "valid_until":"2026-12-30",
    "notes":"Delivery date to be agreed.",
    "lines":[{"article_id":12,"quantity":2}]
  }'
```

The server uses article 12's price. The response line has `tariff_id`, `tariff_reference`, and `tariff_designation` set to `null`. Explicit `"tariff_id": null` behaves the same way.

### Example with a tariff and custom dimensions

```bash
curl -X POST "$BASE_URL/quotes" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  --data '{
    "client_id":7,
    "quote_date":"2026-11-30",
    "valid_until":"2026-12-30",
    "notes":"Custom cabinet dimensions.",
    "lines":[{
      "article_id":12,
      "tariff_id":2,
      "quantity":2,
      "discount_percent":10,
      "tax_rate":20,
      "height":800,
      "width":450,
      "depth":330,
      "thickness":16
    }]
  }'
```

The selected tariff price **replaces** the article price. A tariff priced at zero is valid and produces a zero unit price. Submitted dimensions are saved on the quote, without changing the article.

**201** returns the complete quote resource shown under [Get one quote](#get-one-quote). New quotes always start as `draft`. `created_by` is the authenticated user. The server generates `quote_number`, such as `DEV-2026-0001`, using the current application year and an incrementing yearly sequence.

Creation and line saving run in one transaction: a validation or persistence failure rolls back the quote and its lines.

Do not send `unit_price`, `reference`, `designation`, `tariff_reference`, `tariff_designation`, `line_total`, quote totals, `quote_number`, `created_by`, or `status` as authoritative values. They are not accepted fields for this operation. Use the status endpoint to change status.

## Update a draft

**`PUT /quotes/{id}`** or **`PATCH /quotes/{id}`**

Only `draft` quotes can be edited. Both methods use the **same validation rules as creation**, including required `client_id`, `lines`, `article_id`, and `quantity`. PATCH is not a partial line-edit endpoint.

Update semantics:

- The supplied `lines` array replaces **all existing lines**; omitted lines are removed.
- Include an existing line's `id` to retain its saved article/tariff identity and unit price. The line must belong to this quote, and its `article_id` and `tariff_id` must remain unchanged.
- With an existing line ID, omitted dimensions retain saved values; supplied dimensions replace them; explicit null clears them.
- Without a line ID, the server takes a new snapshot using current catalogue prices and dimensions.
- To change the article, select/change a tariff, or remove a tariff from a line that had one, **omit the old line ID**. Supply the new article/tariff selection.
- Omitting `discount_percent` re-resolves the current user's family discount. Omitting `tax_rate` uses 20. Resend the existing rates if you want to retain them.
- Omitted header fields retain existing values. `notes: null` clears notes. Dates are server-managed and cannot be changed through this API.
- Supplied `quote_date` and `valid_until` are excluded before validation/saving, including legacy client payloads. Duplicating a quote generates a new creation date.

Example retaining one line's saved price and changing its dimensions:

```bash
curl -X PUT "$BASE_URL/quotes/1" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{
    "client_id":7,
    "quote_date":"2026-11-30",
    "notes":"Updated dimensions and quantity.",
    "lines":[{
      "id":11,
      "article_id":12,
      "tariff_id":2,
      "quantity":3,
      "discount_percent":10,
      "tax_rate":20,
      "width":500
    }]
  }'
```

Example removing a tariff and using the current article price (old line ID intentionally omitted):

```bash
curl -X PATCH "$BASE_URL/quotes/1" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"client_id":7,"lines":[{"article_id":12,"tariff_id":null,"quantity":3,"discount_percent":10,"tax_rate":20}]}'
```

**200** returns the updated complete quote with lines and totals. The implementation recreates lines during replacement, so **line IDs can change even when an old ID was submitted**. Always use the latest returned IDs for subsequent updates.

A non-draft update with valid input returns **403**. An invalid/mismatched existing line ID returns **422**. An invalid update rolls back all changes.

## Change status

**`POST /quotes/{id}/status`**

Body: `{ "status": "sent" }`. `status` is required and must be one of the enum values below.

| Current status | Allowed next status |
| --- | --- |
| `draft` | `sent` |
| `sent` | `accepted`, `rejected`, `expired` |
| `accepted` | None |
| `rejected` | None |
| `expired` | None |

```bash
curl -X POST "$BASE_URL/quotes/1/status" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"status":"sent"}'

curl -X POST "$BASE_URL/quotes/1/status" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"status":"accepted"}'
```

**200** returns the complete quote resource including lines. Sending requires at least one line. Invalid transitions, including setting the same status again, return **422**. No automatic expiry job is implemented: passing `valid_until` alone does not change status, and the transition action does not require waiting until that date to mark a sent quote expired.

Once sent, quote headers and lines are locked. To revise a finalized quote, duplicate it into a new draft.

## Duplicate a quote

**`POST /quotes/{id}/duplicate`**

No body is required. Drafts and finalized quotes can be duplicated.

```bash
curl -X POST "$BASE_URL/quotes/1/duplicate" \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
```

**201** returns the new complete quote:

- New numeric ID and quote number;
- Status `draft`;
- Quote date today;
- `valid_until: null`;
- Same user/client and notes;
- Creator set to the current authenticated user;
- New line IDs, retaining saved references, designations, dimensions, quantities, unit prices, discounts, and tax rates;
- Recalculated totals using those saved values.

It does **not** refresh prices from the catalogue. The original quote is unchanged. The referenced article must still exist; selected tariffs must still match their article references under the current line validation. Duplicating a historical line that no longer satisfies those rules can return **422**.

## Delete a quote

**`DELETE /quotes/{id}`**

No body. Authorized users can delete quotes in any status.

```bash
curl -X DELETE "$BASE_URL/quotes/1" -H "Authorization: Bearer $TOKEN"
```

**204 No Content**, with no JSON body. The quote is soft-deleted and disappears from normal list/detail operations. Its stored lines are retained. Later detail, update, status, duplicate, or delete requests for that ID return **404**. No restore route is exposed.

## Response fields

### Quote

| Field | JSON type | Meaning |
| --- | --- | --- |
| `id` | integer | Quote ID used in URLs |
| `quote_number` | string | Generated display/reference number |
| `client_id` | integer | User ID from `users` |
| `client` | object | Current user profile, not a historical profile snapshot |
| `quote_date` | string | `YYYY-MM-DD` |
| `valid_until` | string or null | `YYYY-MM-DD` |
| `status` | string | Quote status enum |
| `total_excl_tax` | decimal string | Sum of discounted line totals |
| `total_tax` | decimal string | Sum of rounded line taxes |
| `total_incl_tax` | decimal string | Net total plus tax |
| `notes` | string or null | Quote notes |
| `created_by` | integer or null | Creator's user ID |
| `lines` | array | Ordered by line_number; omitted in list responses |
| `created_at`, `updated_at` | timestamp string | Serialized timestamps, generally ISO 8601 UTC |

The nested client includes `id`, `number`, `title`, `name`, `first_name`, `last_name`, `email`, `phone`, `code`, `created_at`, and `updated_at`. `number` aliases user `code`; `title` is the user's display name. Names, phone, and code can be null. Passwords and roles are not returned by this resource.

### Quote line

| Field | JSON type | Meaning |
| --- | --- | --- |
| `id` | integer | Current line ID; may change after replacement |
| `line_number` | integer | One-based order in the submitted lines array |
| `article_id` | integer | Selected article |
| `tariff_id` | integer or null | Optional selected tariff |
| `reference`, `designation` | string | Saved article identity |
| `tariff_reference`, `tariff_designation` | string or null | Saved tariff identity |
| `height`, `width`, `depth`, `thickness` | decimal string or null | Saved line dimensions, 2 decimals |
| `quantity` | decimal string | 3 decimals |
| `unit_price` | decimal string | Authoritative saved unit price, 2 decimals |
| `discount_percent`, `tax_rate` | decimal string | Percentages, 2 decimals |
| `line_total` | decimal string | Discounted net line total, excluding tax |

Historical lines from the earlier schema may have a missing article or dimension snapshot. New input must follow the validation rules documented above.

## Pricing and snapshots

The calculation uses decimal arithmetic and half-up monetary rounding:

```text
unit_price = selected tariff price, otherwise article price
discount_percent = supplied override, otherwise user's family discount, otherwise 0
tax_rate = supplied rate, otherwise 20

line_total = round(quantity × unit_price × (1 − discount_percent / 100), 2)
line_tax = round(line_total × tax_rate / 100, 2)

total_excl_tax = sum(line_total)
total_tax = sum(line_tax)
total_incl_tax = total_excl_tax + total_tax
```

Example: quantity 2 × tariff price 150, with 10% discount and 20% tax:

```text
Net line total: 270.00
Tax:            54.00
Total:         324.00
```

Quote totals and individual line totals must fit decimal(14,2), maximum `999999999999.99`. No delivery fee, currency conversion, payment, stock reservation, or order creation is added by this workflow. The database does not store a currency field; Filament/PDF currently display MAD.

Saved line identity, price, and dimensions remain independent of later article/tariff changes. The client profile remains a live relationship. Existing discounts can change, so explicitly retain a line's discount when updating if that is the intended behavior.

## Errors

All `/api/v1` errors have `message` and `errors`. Validation errors use field names; other errors use an empty object.

| Status | Meaning / common trigger |
| --- | --- |
| 401 | Missing/invalid authentication |
| 403 | Missing quote permission; editing a non-draft |
| 404 | Missing or soft-deleted resource |
| 409 | Unique-key or foreign-key conflict |
| 422 | Invalid fields, unrelated tariff, invalid line ID, invalid status transition, or calculation exceeds capacity |
| 500 | Unexpected internal error; details are not exposed |

Authentication error:

```json
{"message":"Unauthenticated.","errors":{}}
```

Validation error example (individual field wording may vary by locale):

```json
{
  "message": "Validation failed.",
  "errors": {
    "lines.0.quantity": ["The lines.0.quantity field must be greater than 0."]
  }
}
```

Tariff/reference mismatch:

```json
{"message":"Validation failed.","errors":{"lines":["The selected tariff is not linked to this article."]}}
```

Invalid transition:

```json
{"message":"Validation failed.","errors":{"status":["Invalid quote status transition."]}}
```

Forbidden draft edit:

```json
{"message":"Forbidden.","errors":{}}
```

Not found:

```json
{"message":"Resource not found.","errors":{}}
```

Validation runs before the controller's record authorization, so malformed input can return 422 before a controller-level 403. The legacy login endpoint has its own error response format and authentication throttle; it is not covered by this `/v1` error envelope.

## Frontend integration checklist

1. Authenticate an authorized staff user and send its Sanctum token.
2. Choose an existing user as the client and keep its `id` as `client_id`.
3. Search/select an article and read its `tariffs` array.
4. Show the optional tariff selector only when that array is nonempty. Clear the previous tariff when the article changes.
5. Preview the selected tariff price or article price; use returned server totals as authoritative.
6. Submit article IDs, optional tariff IDs, quantities, rates, and dimension overrides. Do not submit an editable authoritative unit price.
7. Fetch quote detail before editing; list responses omit lines.
8. On draft updates, send the complete lines array and explicit rates to retain them. Refresh stored line IDs from every response.
9. Use the separate status endpoint for transitions. Do not attempt to edit sent/finalized quote contents.
10. Handle 204 deletes without parsing a JSON body. Offer duplication when a locked quote needs revision.
