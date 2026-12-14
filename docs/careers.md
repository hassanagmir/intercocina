# Careers applications

Implemented for Laravel 12 / PHP 8.2+, using existing Laravel validation, Eloquent, queued mail and Pest conventions. Sanctum and Filament are installed; admin work is explicitly deferred. No admin endpoints or public CV download URLs were added. The public endpoint does not require the legacy API key.

## Setup

From `back`:

```sh
php artisan migrate
php artisan queue:work --tries=3
```

Run Laravel's scheduler every minute on the server (`php artisan schedule:run`), or use `php artisan schedule:work` locally. The scheduled `careers:purge` command runs daily. Run it manually with `php artisan careers:purge`. It permanently removes active and soft-deleted applications older than the retention period, their child rows and private files. Retention is measured from `created_at`; month subtraction avoids calendar overflow. Invalid retention values below one cause the command to fail without deleting anything.

New `.env.example` settings:

| Variable | Default | Purpose |
| --- | --- | --- |
| `CAREERS_MAILER` | `smtp` | Named mailer from `config/mail.php`; use a real mail transport, never a log transport or a failover containing a log transport |
| `CAREERS_HR_EMAIL` | `RH@INTERCOCINA.COM` | HR recipient |
| `CAREERS_RETENTION_MONTHS` | `24` | Application retention period |
| `VIRUSTOTAL_API_KEY` | empty | Required for CV uploads; VirusTotal scans the temporary file before permanent storage |

CV uploads are sent from the backend to VirusTotal's standard `/api/v3/files` endpoint and accepted only after `/api/v3/analyses/{id}` reports a completed analysis with no malicious or suspicious detections. A missing key, API failure, or unfinished analysis returns a French validation error; no application or CV is stored. Applications without a CV are unaffected. Standard VirusTotal submissions enter its shared dataset, so the candidate form discloses this before submission.
| `TURNSTILE_SECRET` | empty | Enables mandatory server-side Turnstile verification when set |

Configure the existing `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_*` settings. Existing `QUEUE_CONNECTION=database` is retained. Queue dispatch failures are logged with application ID and exception type; the committed submission remains successful. Delivery jobs retry up to three times. Monitor failed jobs and queue dispatch errors operationally. If a queue dispatch fails, no automatic redispatch is implemented. The candidate confirmation is also queued, so its transport failure cannot fail the HTTP request.

The application account and queue worker need write/read permissions on `storage/app/private/careers`. Do not expose this directory through a web-server alias or storage symlink. Set PHP/web-server upload limits to at least 5 MB per file and a higher multipart request size (for example `upload_max_filesize=6M`, `post_max_size=8M`).

## API

`POST /api/careers/applications`, multipart form data, no authentication or API key, named limiter `careers-applications`: five attempts per hour per IP, including validation failures and honeypot submissions. Configure trusted proxies correctly if the deployment sits behind a reverse proxy so the limiter and consent IP reflect the candidate's address. No-Origin server clients are allowed; browser origins are restricted to `https://www.intercocina.com`, plus `http://localhost:3000` only when `APP_ENV=local`. CORS handling is scoped to this exact route and leaves existing routes unchanged.

```sh
curl -X POST https://YOUR_BACKEND_HOST/api/careers/applications \
  -H 'Accept: application/json' \
  -F 'first_name=Ali' -F 'last_name=Test' -F 'email=ali@test.com' \
  -F 'phone=+212600000000' -F 'city=Nador' \
  -F 'educations[0][level]=Bac+2' \
  -F 'educations[0][speciality]=Maintenance' -F 'educations[0][year]=2022' \
  -F 'educations[1][level]=Licence professionnelle' \
  -F 'educations[1][speciality]=Logistique' -F 'educations[1][year]=2024' \
  -F 'experiences[0][company]=ACME' -F 'experiences[0][months]=18' \
  -F 'experiences[1][company]=Example' -F 'experiences[1][months]=12' \
  -F 'lang_french=B2' -F 'lang_arabic=C2' -F 'consent=1' -F 'cv=@cv.pdf'
```

When Turnstile is enabled, also send `-F 'cf-turnstile-response=TOKEN'`. The optional `website` honeypot should remain empty. Any filled value returns HTTP 200 `{"message":"ok"}` before field validation or Turnstile, with no stored application, file or mail.

Successful submissions return HTTP 201 `{"message":"Candidature envoyée","id":1}`. Validation failures use Laravel's JSON 422 structure with French field messages, throttled requests return 429, and internal failures return 500 `{"message":"Erreur serveur"}`. Error diagnostics contain exception class/code and source location, without SQL bindings, exception messages or full request data.

Assumptions: phone numbers permit an optional leading plus and digits/spaces/parentheses/dots/hyphens; education years range from 1960 through the current year plus five. Education values are centralized in `EducationLevel`; CECRL levels in `config/careers.php`. All filenames with multiple dots are rejected as double extensions, including otherwise benign names such as `ali.test.pdf`. Original filenames are metadata only; storage uses UUID names and mail attaches the file as `CV.ext`. MIME validation checks server-side content and its correspondence with the extension. Existing SMTP configuration is reused through a dedicated careers mailer setting to avoid the site's default log mailer exposing personal data. The frontend form and admin authorization tests are outside the updated scope.

## Verification

```sh
php artisan test --filter=CareerApplication --do-not-cache-result
php artisan test --do-not-cache-result
```

Tests use an in-memory SQLite database, fake private storage and fake mail/HTTP. They cover multiple rows, validation errors, French attribute labels, spoofed MIME/extensions, size limits, honeypot, IP throttling, rollback cleanup, notification dispatch failure, optional Turnstile, restricted CORS and retention cleanup.

## Files

Created:

- `app/Actions/StoreCareerApplication.php`
- `app/Console/Commands/PurgeCareerApplications.php`
- `app/Enums/CareerApplicationStatus.php`
- `app/Enums/EducationLevel.php`
- `app/Http/Controllers/CareerApplicationController.php`
- `app/Http/Middleware/CareerCors.php`
- `app/Http/Requests/StoreCareerApplicationRequest.php`
- `app/Http/Resources/CareerApplicationResource.php`
- `app/Mail/ApplicationReceivedMail.php`
- `app/Mail/NewCareerApplicationMail.php`
- `app/Models/CareerApplication.php`
- `app/Models/CareerApplicationEducation.php`
- `app/Models/CareerApplicationExperience.php`
- `config/careers.php`
- `database/migrations/2026_12_08_000001_create_career_applications_tables.php`
- `resources/views/mail/careers/new.blade.php`
- `resources/views/mail/careers/received.blade.php`
- `tests/Feature/CareerApplicationTest.php`
- `docs/careers.md`

Changed:

- `.env.example`
- `app/Providers/AppServiceProvider.php`
- `bootstrap/app.php`
- `config/filesystems.php`
- `routes/api.php`
- `routes/console.php`

Pre-existing uncommitted changes are retained.


## Optional CV and expanded education levels

CV is now optional. Apply `php artisan migrate` to run `2026_12_08_000002_make_career_cv_optional`, which makes cv_path and cv_original_name nullable. When no CV is provided, no file is stored or attached; the HR summary states that no CV was attached. Retention cleanup safely handles applications without a file. File size and MIME checks still apply when a CV is uploaded.

EducationLevel also accepts Bac, Technicien, Technicien spécialisé, Master and Doctorat. The frontend uses the same values. Focused backend verification: 30 careers tests pass, including submission/purge without a CV and every added education level.


## Optional CV and expanded education levels

CV is now optional. Apply `php artisan migrate` to run `2026_12_08_000002_make_career_cv_optional`, which makes cv_path and cv_original_name nullable. When no CV is provided, no file is stored or attached; the HR summary states that no CV was attached. Retention cleanup safely handles applications without a file. File size and MIME checks still apply when a CV is uploaded.

EducationLevel also accepts Bac, Technicien, Technicien spécialisé, Master and Doctorat. The frontend uses the same values. Focused backend verification: 30 careers tests pass, including submission/purge without a CV and every added education level.
