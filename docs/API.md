# API documentation

Complete current quotation endpoints: [Quote API reference](QUOTE_API.md).

For the new authenticated `/api/v1` quotation API, see [Quotations](QUOTES.md). This document covers the legacy API and its original route inventory.

This reference describes the API currently registered in `routes/api.php`, including its controllers, request validation, models, and JSON resources. Examples use fictional data and are illustrative, not captured responses. Replace IDs, slugs, codes, credentials, and URLs with values from your environment. No API calls that create data or run synchronization were executed to prepare this document.

## Contents

- [Connection and authentication](#connection-and-authentication)
- [Response conventions and errors](#response-conventions-and-errors)
- [Authentication endpoints](#authentication-endpoints)
- [Products](#products)
- [Catalogue and content](#catalogue-and-content)
- [Public forms](#public-forms)
- [Account and addresses](#account-and-addresses)
- [Orders and discounts](#orders-and-discounts)
- [Product synchronization](#product-synchronization)
- [Current implementation limitations](#current-implementation-limitations)
- [Complete route inventory and GET examples](#complete-route-inventory-and-get-examples)

## Connection and authentication

Local base URL: `http://localhost:8000/api`. Replace the origin when deployed. All paths below are relative to `/api` unless shown in full. There is no version prefix.

Every route requires the application API key, including registration, login, OAuth, and public catalogue routes:

```http
Accept: application/json
X-API-Key: <your-application-api-key>
```

The key is configured through `API_KEY` (`config/app.php`). The middleware also accepts `?api_key=...`; use the header to keep the key out of URLs. A route described as **key only** does not require a user token. A route described as **bearer** requires both the key and a Sanctum token:

```http
Authorization: Bearer <your-access-token>
```

Send `Content-Type: application/json` for JSON bodies. For file uploads, let the HTTP client set the multipart boundary.

The cURL examples use Bash syntax. On Windows, run them in Git Bash/WSL, or use `curl.exe` and adapt environment variables/line continuations to PowerShell.

```bash
export BASE_URL='http://localhost:8000/api'
export API_KEY='<your-application-api-key>'
export TOKEN='<token-from-login>'

curl "$BASE_URL/products" \
  -H "Accept: application/json" \
  -H "X-API-Key: $API_KEY"
```

Typical flow: register → login → save the returned `access_token` → fetch cities and add an address → create an order → list your orders → logout. Obtain a valid shipping ID from your application administrator/configuration; this API does not expose a shipping lookup route.

## Response conventions and errors

The API forces JSON negotiation for `/api/*`. Responses do **not** share a universal envelope: endpoints return arrays, model objects, paginator objects, or resource objects as specified below. Raw Eloquent models can include timestamps, relationship pivots, and additional stored attributes. Decimal database values may serialize as strings. Examples of model responses show representative fields; they are not exhaustive schemas.

Ordinary pagination returns this structure (example abbreviated to the fields shown):

```json
{
  "current_page": 1,
  "data": [],
  "first_page_url": "http://localhost:8000/api/products?page=1",
  "from": null,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/products?page=1",
  "links": [],
  "next_page_url": null,
  "path": "http://localhost:8000/api/products",
  "per_page": 100,
  "prev_page_url": null,
  "to": null,
  "total": 0
}
```

Use `?page=2` to navigate paginated routes. `view-colors` uses a resource collection: `{ "data": [...] }` without pagination, or `{ "data": [...], "links": {...}, "meta": {...} }` with `per_page`. Order management resources use `{ "data": [...] }` or `{ "data": {...} }`.

| Status | Meaning |
| --- | --- |
| 200 | Successful read/update, login, subscription, logout, or order creation |
| 201 | Registration, address, contact, review, or reclamation created |
| 401 | Invalid API key, missing/invalid bearer token, or invalid login credentials |
| 403 | Incorrect current password or inactive account attempting an order |
| 404 | Missing resource or address unavailable to the current user |
| 422 | Validation failure; also a synchronization failure or certain OAuth errors |
| 429 | Authentication throttle exceeded |
| 500 | Unhandled server error, OAuth provider failure, or reclamation processing failure |

Invalid API key:

```json
{"error":"Unauthorized"}
```

Missing bearer authentication normally returns:

```json
{"message":"Unauthenticated."}
```

Typical validation error (messages depend on locale and the validator):

```json
{
  "message": "The email field is required.",
  "errors": {"email": ["The email field is required."]}
}
```

Contacts return only `errors` on validation failure. Order validation adds `status: "error"`. Do not depend on a single error envelope across endpoints.

## Authentication endpoints

### POST /register — key only

Both `/register` and `/login` have `throttle:10,1` middleware (10 attempts per minute, subject to Laravel's throttle key).

| Field | Required | Rules |
| --- | --- | --- |
| first_name | Yes | String, max 255 |
| last_name | Yes | String, max 255 |
| email | Yes | Email string, max 255, unique in users |
| phone | Yes | String, max 255, unique in users |
| password | Yes | String, min 6; no confirmation field required |

```bash
curl -X POST "$BASE_URL/register" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"first_name":"Sara","last_name":"Amrani","email":"sara@example.com","phone":"0612345678","password":"ExamplePassword123!"}'
```

Returns **201**: `{ "success": true, "message": "...", "user": {...} }`. Assigns the `client` role. Registration does not issue a token; call login next.

### POST /login — key only

`login` and `password` are required strings. `login` is matched against `email` if it parses as an email, otherwise against the user's `name` field (username). Phone login is not implemented.

```bash
curl -X POST "$BASE_URL/login" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"login":"sara@example.com","password":"ExamplePassword123!"}'
```

**200**, representative response:

```json
{
  "success": true,
  "access_token": "<sanctum-token>",
  "token_type": "Bearer",
  "user": {"id": 7, "first_name": "Sara", "last_name": "Amrani", "email": "sara@example.com"}
}
```

Invalid credentials return **401**: `{"success":false,"message":"Identifiants invalides"}`.

### GET /auth/google and GET /auth/facebook — key only

No body or query parameters. Return **200** with `{"url":"<provider-consent-url>"}`. The response is JSON, not an HTTP redirect. Navigate the user to the supplied URL using your frontend.

### POST /auth/google/callback and POST /auth/facebook/callback — key only

Both require `access_token`, a string containing the **provider's access token**, not a Sanctum token, authorization code, or Google ID token.

```bash
curl -X POST "$BASE_URL/auth/google/callback" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"access_token":"<google-access-token>"}'

curl -X POST "$BASE_URL/auth/facebook/callback" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"access_token":"<facebook-access-token>"}'
```

**200**, Google example:

```json
{
  "success": true,
  "message": "Login successful.",
  "is_new_user": false,
  "token": "<sanctum-token>",
  "user": {
    "id": 7, "first_name": "Sara", "last_name": "Amrani", "name": "client7",
    "email": "sara@example.com", "image": null, "provider": "google",
    "last_login": "2026-11-30T10:00:00.000000Z", "type": 0,
    "created_at": "2026-11-30T09:00:00.000000Z"
  }
}
```

Facebook returns `success`, `message`, `token`, and the same user resource fields, without `is_new_user`. Google requires a provider email; Facebook can create a placeholder email if absent. Missing/invalid request data returns **422**. Invalid OAuth state returns **422**; caught provider/server failures return **500** with `success: false` and `message`.

### POST /logout and POST /logout-all — bearer

No body. Logout revokes the current token; logout-all revokes all the user's tokens.

```bash
curl -X POST "$BASE_URL/logout" -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN"
curl -X POST "$BASE_URL/logout-all" -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN"
```

Both return **200**: `{ "success": true, "message": "..." }`.

## Products

All product routes are **key only**. IDs and slugs are different identifiers: the ordinary detail and related routes use slugs, while the color-image route uses numeric IDs.

### GET /products

Query: `filters` is an optional comma-separated list of **type slugs**; `page` defaults to 1. Page size is fixed at 100. Includes non-hidden products whose type is active.

```bash
curl --get "$BASE_URL/products" -H "X-API-Key: $API_KEY" \
  --data-urlencode 'filters=facades,accessories' --data-urlencode 'page=1'
```

Returns **200**, ordinary paginator. Representative `data` item:

```json
{
  "id": 12, "name": "Facade Classic", "slug": "facade-classic", "code": "FAC-001",
  "price": "150.00", "type_id": 2, "is_new": 1, "family_id": 3,
  "price_format": "150.00", "first_image": "products/classic.jpg",
  "type": {"id": 2, "name": "Facades", "slug": "facades", "status": 1}
}
```

`price_format` is a string: a direct product price, a dimension price range such as `100 - 200`, or `0`. Image paths are not universally normalized to absolute URLs; resolve relative paths against your deployment's storage configuration.

### GET /products/search

Query: `search` is optional. Blank/whitespace returns `[]`; otherwise returns up to 15 matches across name, description, code, dimension code, and tags. Applies visible-product and active-type filtering. No pagination.

```bash
curl --get "$BASE_URL/products/search" -H "X-API-Key: $API_KEY" --data-urlencode 'search=classic'
```

Returns an array of products with selected fields `id`, `name`, `price`, `slug`, `type_id`, appended `price_format`, and `images`.

### GET /products/{slug}

Returns a raw product object, with `products` (related records), their `first_image` relation, ordered `images`, `type`, `piece` (array), `color` (viewer color), and `reviews_count`. Nested related `firstImage` relations serialize as `first_image` objects here, unlike the scalar image path in list results. The product model hides its `dimensions` relationship; use the dedicated dimensions route. Missing slug: **404**. This detail action does not apply the listing's visibility filters.

```bash
curl "$BASE_URL/products/facade-classic" -H "X-API-Key: $API_KEY"
```

### GET /products/{slug}/related

Returns an unpaginated array of related products in statuses 1 or 5. Each item has `id`, `type_id`, `name`, `slug`, `status`, `price`, `price_format`, `is_new`, `family_id`, and scalar/null `first_image`. Missing source product: **404**.

### GET /products/dimensions/{slug}

Returns **200** with attributes, colors, and dimensions; missing product returns **404** `{"error":"Product not found"}`.

```json
{
  "attributes": [{"id": 1, "name": "Standard", "pivot": {"product_id": 12, "attribute_id": 1}}],
  "colors": [{"id": 4, "name": "White", "code": "WH", "image": "colors/white.jpg"}],
  "dimensions": [{
    "id": 21, "product_id": 12, "width": 600, "height": 720, "price": "150.00",
    "code": "FAC-001-WH", "color_id": 4, "attribute_id": 1,
    "color": {"id": 4, "name": "White", "code": "WH"}
  }]
}
```

### GET /products/reviews/{slug}

Returns approved (`status = 1`) reviews newest first as an array of `{ "full_name": "Sara Amrani", "comment": "Good quality", "stars": 5 }`. No pagination. Missing product: **404**.

### GET /products/images/{code}

Finds the product by code, then falls back to a dimension code. For a dimension with a color, uses matching color images if any, otherwise all product images. Images are ordered by `order`. Missing code: **404** `{"message":"Product not found."}`.

```json
{
  "product_id": 12, "code": "FAC-001-WH",
  "images": [{"id": 8, "color_id": 4, "order": 1, "url": "http://localhost:8000/storage/products/classic.jpg"}]
}
```

### GET /products/{product_id}/color-image/{color_id}

Returns the first ordered matching image as **200** `{"image":"http://localhost:8000/storage/products/classic.jpg"}`. If there is no match (including unknown product/color IDs), returns **200** `{"image":null}`.

## Catalogue and content

All routes in this section are **key only**, accept no request body, and normally return **200**. Standard `page` applies to paginated lists. The route inventory at the end includes a GET example for every path.

| Endpoint | Parameters and response |
| --- | --- |
| GET /categories | Array of active categories, ordered by `order`; fields `name`, `slug`, `image`, `status`, `order`, `description` |
| GET /categories/{slug} | `{ "category": {...}, "types": [...] }`; category also contains active ordered `types` with `id`, `category_id`, `name`, `slug`, `image`, `status`, `order`; missing slug returns 404 |
| GET /types | Array of active types ordered by `order`; fields `name`, `slug`, `image`, `status`, `order`, `category_id`; nested `category` has `id`, `name`, `slug` |
| GET /types/{slug} | Raw type with `products` restricted to statuses 1 and 5, ordered by `order`; product fields `id`, `type_id`, `name`, `slug`, `status`, `order`, `price`, `is_new`, `family_id`, `price_format`, scalar/null `first_image`; missing slug returns 404 |
| GET /collections | Ordinary paginator, 6 per page, newest first; `id`, `title`, `image`, `description`, `end_date`, `slug`, plus up to four latest products per collection and their `images` |
| GET /collections/{slug} | Raw collection with `products` containing `id`, `name`, `slug`, `price`, `status`, `is_new`, `price_format`, scalar/null `first_image` and possible pivot data; missing slug returns 404 |
| GET /pages | Ordinary paginator, default 15 per page; optional `per_page` capped at 100 (use a positive integer); newest first; fields `id`, `title`, `slug`, `created_at`, `image` |
| GET /pages/{slug} | Raw page object; missing slug returns 404 |
| GET /posts | Ordinary paginator, 20 per page, newest first; fields `title`, `slug`, `image`, `created_at` |
| GET /posts/home | Array of the latest three posts with the same selected fields |
| GET /posts/{slug} | Raw post with related `products` (selected fields plus `price_format` and scalar/null `first_image`); missing slug returns 404 |
| GET /covers | Array of public covers with `id`, `image`, `title`, `subtitle`, `price`, `is_new`, `description`, `url`, `old_price`, `is_public`, `is_main`; relations `color_views` and `colors` |
| GET /covers/{cover} | Registered but controller has no `show` method; currently broken, no usable response contract |
| GET /brands | Array of raw brand objects |
| GET /brands/{brand} | Controller incorrectly accepts `Contact $contact`; this is not a working brand detail contract |
| GET /events | Ordinary paginator, 10 per page; `id`, `city`, `title`, `description`, `slug`, computed `image` URL/null |
| GET /events/{slug} | Object with `id`, `title`, `city`, `description`, `content`, `created_at`, `images` (array of URLs); missing slug returns 404 |
| GET /groups | Ordinary paginator, 10 per page, raw group objects |
| GET /groups/{slug} | Raw group with ordered `types` and their `category`; model binding uses slug; missing slug returns 404 |
| GET /cities | Alphabetically ordered array of `id`, `name`, `slug`, `country_id`, nested `country` with `id`, `name` |
| GET /cities/{slug} | Raw city with `country`; missing slug returns 404 |
| GET /faqs | Array of `id`, `question`, `answer` |
| GET /faqs/{id} | Registered with an empty `show` implementation; no JSON detail payload is implemented |
| GET /view-colors | Newest first; resource collection with `id`, `product_id`, `product_slug`, `name`, `code`, `image`, `images` (`id`, `path`). Optional positive `per_page` enables pagination; without it all records are returned |

Example city response:

```json
[{"id":1,"name":"Casablanca","slug":"casablanca","country_id":1,"country":{"id":1,"name":"Morocco"}}]
```

Example FAQ response:

```json
[{"id":1,"question":"How can I place an order?","answer":"Create an account and submit your cart."}]
```

Example viewer color response:

```json
{"data":[{"id":4,"product_id":12,"product_slug":"facade-classic","name":"White","code":"WH","image":"colors/white.jpg","images":[{"id":9,"path":"viewer/white.jpg"}]}]}
```

## Public forms

All endpoints in this section require the **key only**.

### GET /reviews and GET /reviews/{review}

`GET /reviews` returns an array of at most six reviews with `status = 1` (no explicit ordering or pagination). Raw review records include fields such as `full_name`, `email`, `stars`, `product_id`, `status`, and `comment`.

`GET /reviews/{review}` is registered but `ReviewController::show` is missing, so a detail response is not implemented.

### POST /reviews

| Field | Required | Rules |
| --- | --- | --- |
| full_name | Yes | String, max 255 |
| email | Yes | Email, max 255 |
| stars | Yes | Integer, 1–5 |
| product_id | Yes | Integer, existing product ID |
| status | No | Nullable string: `pending`, `approved`, `rejected` |
| comment | No | Nullable string, max 2000 |

```bash
curl -X POST "$BASE_URL/reviews" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"full_name":"Sara Amrani","email":"sara@example.com","stars":5,"product_id":12,"comment":"Good quality."}'
```

Returns **201**: `{ "message": "Avis soumis avec succès.", "data": {...} }`. Omitted/null status is stored as `'1'`. Explicit string statuses are validated but list queries use numeric `1`; clients should omit `status` until the inconsistency is resolved.

### POST /contacts

| Field | Required | Rules |
| --- | --- | --- |
| full_name | Yes | String, max 255 |
| subject | Yes | String, max 255 |
| email | Yes | Email |
| phone | No | Nullable string, max 20 |
| message | No | Nullable string |

```bash
curl -X POST "$BASE_URL/contacts" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"full_name":"Sara Amrani","subject":"Product information","email":"sara@example.com","phone":"0612345678","message":"Is this facade available in white?"}'
```

Returns **201** `{"message":"Message envoyé avec succès"}` (translated). Validation returns **422** `{ "errors": {...} }`.

### POST /subscribers

`email` is required, a valid email, max 100, unique in subscribers.

```bash
curl -X POST "$BASE_URL/subscribers" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"email":"sara@example.com"}'
```

Returns **200** `{"message":"Vous vous êtes abonné avec succès."}`. Duplicate/invalid email returns **422** with `message` and `errors`.

### POST /reclamations

Use the exact **camelCase** field names below. JSON works without attachments; files require multipart form data.

| Field | Required | Rules |
| --- | --- | --- |
| fullName | Yes | String, max 255 |
| subject | Yes | String, max 255 |
| phone | Yes | String, max 50 |
| message | Yes | String |
| clientNumber | No | Nullable string, max 50 |
| files | No | Nullable array |
| files[] | No | Each file max 10240 KB; pdf, jpg, jpeg, png, gif, webp, doc, docx, xls, xlsx |

```bash
curl -X POST "$BASE_URL/reclamations" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"fullName":"Sara Amrani","subject":"Damaged item","phone":"0612345678","clientNumber":"CLIENT-007","message":"An item arrived damaged."}'

curl -X POST "$BASE_URL/reclamations" -H "X-API-Key: $API_KEY" \
  -F 'fullName=Sara Amrani' -F 'subject=Damaged item' -F 'phone=0612345678' \
  -F 'clientNumber=CLIENT-007' -F 'message=An item arrived damaged.' \
  -F 'files[]=@./damage.jpg' -F 'files[]=@./invoice.pdf'
```

Returns **201** `{"success":true,"message":"Votre réclamation a été envoyée avec succès."}`. Validation: **422**; processing failure: **500** `{ "success": false, "message": "..." }`.

## Account and addresses

All routes in this section require **bearer** authentication.

### GET /user

Returns the authenticated raw user object. `password` and `remember_token` are hidden. Other model fields can be returned, so this response differs from the OAuth `UserResource`.

```bash
curl "$BASE_URL/user" -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN"
```

### PUT /users/update

| Field | Required | Rules |
| --- | --- | --- |
| email | Yes | Email, max 255, unique excluding current user |
| first_name, last_name | No | Nullable strings, max 255 |
| gender | No | Nullable string: `Mâle` or `Femelle` |
| address, code, image, zip, name | No | Nullable strings; `image` is a string, not an upload |
| phone | No | Nullable string, unique excluding current user |
| status | No | Nullable; controller does not constrain values; model casts to user status enum |
| city_id | No | Nullable, existing city ID |
| shipping_id | No | Nullable, existing shipping ID |

```bash
curl -X PUT "$BASE_URL/users/update" \
  -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"email":"sara@example.com","first_name":"Sara","last_name":"Amrani","phone":"0612345678","city_id":1,"address":"10 Example Street","zip":"20000"}'
```

Returns **200**, updated raw user. Validation: **422**. Email is required even when updating only another field.

### PUT /users/onboarding

`type` is required, integer `0` or `1`. Optional nullable fields: `first_name`, `last_name` (strings, max 255); `gender` (`Mâle`/`Femelle`); `address`, `zip` (strings); `phone` (unique string excluding current user); `city_id`, `shipping_id` (existing IDs). Account type meanings are not defined in this controller.

```bash
curl -X PUT "$BASE_URL/users/onboarding" \
  -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"type":0,"first_name":"Sara","last_name":"Amrani","address":"10 Example Street","phone":"0612345678","zip":"20000","city_id":1,"shipping_id":1}'
```

Returns **200** `{ "message": "Profil mis à jour avec succès", "user": {...} }`. If the user has no address records, the controller creates an address from their profile. Supply complete address information for this first-time flow; the validation permits null values that the database may reject during address creation.

### PUT /users/update-password

Required strings: `current_password`, `password` (min 6). No confirmation required.

```bash
curl -X PUT "$BASE_URL/users/update-password" \
  -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"current_password":"ExamplePassword123!","password":"NewExamplePassword123!"}'
```

Returns **200** `{"message":"Mot de passe mis à jour avec succès."}`. Wrong current password: **403** with `message`; validation: **422**. Existing tokens are not revoked by this action.

### GET /address

Returns an array of the current user's raw addresses with nested `city`. No pagination.

### POST /address

| Field | Required | Rules |
| --- | --- | --- |
| first_name, last_name | Yes | Strings, max 100 |
| city_id | Yes | Existing city ID |
| phone | Yes | Between 8 and 15 digits; send as a string to preserve leading zeroes |
| email | No | Nullable email |
| address_name | Yes | String containing the address |

```bash
curl -X POST "$BASE_URL/address" \
  -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{"first_name":"Sara","last_name":"Amrani","city_id":1,"phone":"0612345678","email":"sara@example.com","address_name":"10 Example Street"}'
```

Returns **201**, representative response:

```json
{
  "message": "Adresse ajoutée avec succès",
  "data": {"id":5,"user_id":7,"first_name":"Sara","last_name":"Amrani","city_id":1,"phone":"0612345678","email":"sara@example.com","address_name":"10 Example Street"}
}
```

### DELETE /address/{id}

No body. Deletes only an address owned by the current user.

```bash
curl -X DELETE "$BASE_URL/address/5" -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN"
```

Returns **200** `{"message":"Adresse supprimée avec succès."}`. Unknown/other user's address: **404** `{"message":"Adresse introuvable."}`.

## Orders and discounts

### POST /orders/store — bearer

| Field | Required | Rules/behavior |
| --- | --- | --- |
| address_id | Yes | Existing address belonging to the authenticated user |
| payment | Yes | String, max 50; use `"1"` bank transfer, `"2"` agency deposit, `"3"` check, matching the model's payment enum |
| shipping_id | Yes | Existing shipping ID |
| cart | Yes | Array, at least one item |
| cart[].quantity | Yes | Integer, min 1 |
| cart[].price | Yes | Controller validates presence only, then converts to float; supply a numeric unit price |
| cart[].attributes.product_id | Yes | Integer; existence is not checked by the validator, so supply a valid product ID |
| cart[].attributes.dimension_id | No in validation | Supply a valid dimension ID or explicit `null`; controller directly reads the key |
| cart[].attributes.color | No in validation | Supply a valid color ID or explicit `null`; controller directly reads the key |
| cart[].attributes.family_id | No | Nullable integer; selects the current user's family discount |
| cart[].attributes.special | No | Read by controller but not validated; truthy enables special size handling |
| cart[].attributes.dimension | No | For special sizes, string in `height*width` format, e.g. `720*600`; read but not validated |

```bash
curl -X POST "$BASE_URL/orders/store" \
  -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  --data '{
    "address_id":5,
    "payment":"1",
    "shipping_id":1,
    "cart":[{
      "quantity":2,
      "price":150,
      "attributes":{"product_id":12,"dimension_id":21,"color":4,"family_id":3}
    }]
  }'
```

For a product without a dimension/color, send `"dimension_id":null,"color":null`. Optional special-size attributes example:

```json
{"product_id":12,"dimension_id":null,"color":4,"family_id":3,"special":true,"dimension":"720*600"}
```

The controller uses submitted prices, applies the authenticated user's discount for the submitted family ID, sums rounded discounted line totals, and adds **20% TVA**. It does not re-fetch authoritative catalogue prices or add a shipping fee in this calculation. New orders have status `1` and an automatically generated code such as `INTER-0001`.

**200** example with two items at 150 each and no discount (model fields abbreviated):

```json
{
  "status": "success",
  "message": "Votre commande a été envoyée avec succès!",
  "order": {
    "id":1,"code":"INTER-0001","user_id":7,"status":1,"payment":1,
    "address_id":5,"shipping_id":1,"raw_total":300,"discount_amount":0,
    "total_ht":300,"tva_rate":0.2,"tva_amount":60,"total_amount":360,
    "items":[{"id":1,"product_id":12,"dimension_id":21,"color_id":4,"quantity":2,"unit_price":150,"discount_percent":0,"discounted_price":150,"total":300}]
  },
  "summary":{"raw_total":300,"discount_amount":0,"total_ht":300,"tva_rate":"20%","tva_amount":60,"total_ttc":360}
}
```

Inactive users (`status = 2`): **403**. An existing address owned by someone else: **404**. Missing address ID in the database: **422** from validation. Validation response: `{ "status": "error", "message": "...", "errors": {...} }`.

### GET /orders-list — bearer

Current user's orders only, newest first, ordinary paginator with 20 per page. Raw order records include `items_count`, totals, status, address/shipping IDs, and payment; this is not the management `OrderResource` format. Optional `page`.

```bash
curl "$BASE_URL/orders-list?page=1" -H "X-API-Key: $API_KEY" -H "Authorization: Bearer $TOKEN"
```

### GET /discounts — bearer

Array of the current user's discounts with nested `family` (`id`, `name`, `code`). No pagination.

```json
[{"id":1,"user_id":7,"family_id":3,"percentage":"10.00","family":{"id":3,"name":"Facades","code":"FAC"}}]
```

### GET /orders/list — key only

Query: `status`, defaults to `1`. Returns **all users'** orders matching the status, newest first, without pagination, wrapped as `{ "data": [...] }` using `OrderResource`.

```bash
curl "$BASE_URL/orders/list?status=1" -H "X-API-Key: $API_KEY"
```

Resource fields: `id`, `code`, `reference` (derived from the most frequent product-name prefix), `status`, `created_at`, `payment`, `shipping_id`, `phone`, `address`, `city`, `shipping`, `email`, `full_name`, `souche` (0), `customer`, `customer_code`, `raw_total`, `discount_amount`, `total_ht`, `tva_rate`, `tva_percent`, `tva_amount`, `total_amount`, and `products`.

Each `products` item includes `id` (order item ID), `code`, `designation`, `special`, `color`, `depth`, `height`, `width`, `dimensions`, `quantity`, `unit_price`, `discount`, `discounted_price`, `total`, and nullable `full_dimension`. `full_dimension` includes `id`, `width`, `height`, `price`, `code`, `product_id`, `dimension`, `color_id`, `attribute_id`, `thicknesse`, `depth`, nested `attribute`/`color` name objects, and nested `product` with its `family`. Retain the API's `thicknesse` spelling when consuming this data.

### GET /orders/count — key only

Query: `status`, defaults to `1`. Returns **200** `{"count":3}` across all users. Neither list nor count validates the status filter.

### PATCH /orders/{code}/status — key only

Uses the order **code**, not numeric ID. Required body: `status`, integer in `1,2,3,4,5`. There is no transition constraint in this action.

| Value | Meaning |
| --- | --- |
| 1 | On hold / En Attente |
| 2 | Confirmed / Confirmé |
| 3 | Preparation / Préparation |
| 4 | Ready / Prêt |
| 5 | Canceled / Annulé |

```bash
curl -X PATCH "$BASE_URL/orders/INTER-0001/status" \
  -H "X-API-Key: $API_KEY" -H 'Content-Type: application/json' \
  --data '{"status":2}'
```

Returns **200** `{ "data": {...} }` using the management resource described above. Unknown code: **404** `{"message":"Commande introuvable."}`; invalid status: **422**.

## Product synchronization

Both routes require the **key only** and **write database state despite using GET**. They create sync records and contact the external article service configured at `services.logilink.article_url`. Do not use them as read-only health checks or prefetch links.

### GET /sync/product/{code}

No body/query parameters. Fetches an external article, looks up a local product by the returned `AR_Ref`, and updates price/stock if changed; also updates a dimension on that product with the same code, if present. This route does not independently resolve a dimension-only code as the image lookup does.

```bash
curl "$BASE_URL/sync/product/FAC-001" -H "X-API-Key: $API_KEY"
```

**200** example:

```json
{
  "success":true,"action":"updated","sync_id":9,
  "details":{"price_changed":true,"stock_changed":false,"product_id":12,"dimension_id":null,"message":"Product [FAC-001] updated."}
}
```

Actions: `updated`, `unchanged`, `not_found`. A locally missing product can still return **200** with `success: true`, `action: "not_found"`, and details containing `price_changed`, `stock_changed`, and `message`. Upstream failure, missing `AR_Ref`, or caught exceptions return **422** `{ "success": false, "message": "..." }`.

### GET /sync/products

No body/query parameters. Iterates all products and dimensions with non-null codes, updates each row's price/stock, and returns aggregate counts. This can be a long-running operation. An individual failure increments `failed_count` without necessarily making the entire response fail.

```bash
curl "$BASE_URL/sync/products" -H "X-API-Key: $API_KEY"
```

**200** example:

```json
{"success":true,"sync_id":10,"total":100,"updated_count":25,"unchanged_count":70,"failed_count":5,"price_updates":20,"stock_updates":15}
```

Counts include both products and dimensions; price/stock updates may overlap. Fatal caught failure: **422** `{ "success": false, "message": "..." }`.

## Current implementation limitations

- `/covers/{cover}` and `/reviews/{review}` have no controller `show` method; `/faqs/{id}` has an empty action; `/brands/{brand}` has an incompatible controller parameter. Their presence in the route list does not indicate working detail endpoints.
- Management order list/count/status routes and synchronization routes have no Sanctum or role middleware. They accept the application key alone, as documented.
- Order creation trusts submitted price/family data, does not validate existence of every nested identifier, directly reads nullable keys, and does not wrap order/item creation in a database transaction. Invalid input can cause runtime errors or partial writes. Use valid related IDs and include the null keys shown in examples.
- Order creation uses 20% TVA. The management resource has a legacy fallback of 2% for orders with no stored rate; rely on returned/stored totals for historical orders.
- Review status validation uses strings while listing filters and the default use `1`.
- Profile update accepts fields such as `status` and `code` without field-specific authorization in the controller. This describes existing behavior, not a recommendation for clients to change them.
- OAuth callbacks expect provider access tokens. There is no authorization-code exchange endpoint in this API.
- There are no registered API routes for password reset, shipping lookup, country lookup, catalogue writes, individual order detail, invoices, or exports. Controller methods and web routes alone do not expose those under `/api`.

## Complete route inventory and GET examples

The table and examples below are checked against `php artisan route:list --path=api --json`. Laravel also registers HEAD for each GET route. Placeholder names in this inventory follow the router; refer to the sections above for whether their values are slugs, IDs, or codes. GET examples for incomplete endpoints are included for route coverage and do not imply working detail actions. Sync GET examples perform writes if executed.

