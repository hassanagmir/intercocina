# Repository guidance

## Project
- This is a Laravel 12 application using PHP 8.2+, Livewire 4, Filament 5, Tailwind CSS 4, and Vite 7.
- Treat `composer.json` and `package.json` as the source of truth for dependencies and scripts; version information in `README.md` may be outdated.

## Layout
- `app/`: application logic, models, and UI components.
- `routes/`: HTTP and console routes.
- `resources/`: Blade templates, styles, and JavaScript.
- `database/`: migrations, factories, and seeders.
- `tests/`: automated tests using Pest and Laravel's testing tools.
- `config/`: application configuration.

## Development
- Follow existing conventions in nearby files and keep changes focused on the requested task.
- Use Laravel's validation, authorization, Eloquent, and dependency injection patterns where appropriate.
- Add database schema changes through migrations; do not rewrite existing migrations that may already have run.
- Never commit `.env`, credentials, or other secrets.
- Do not edit generated files in `vendor/` or `node_modules/`.
- Update dependency lockfiles when intentionally changing dependencies.
- Avoid destructive database commands unless explicitly authorized.

## Commands and validation
- Install dependencies: `composer install` and `npm ci`.
- Start local development: `composer run dev`.
- Build frontend assets: `npm run build`.
- Check PHP formatting: `composer run test:lint`.
- Format PHP: `composer run lint`.
- Run a focused test: `php artisan test --filter=TestName`.
- Run the configured checks: `composer test` (clears the configuration cache, checks formatting, and runs tests).
- Run checks relevant to the changes and report any failures or checks that could not be run. Documentation-only changes do not require application tests.
