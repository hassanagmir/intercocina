<?php

return [
    // The site's default log mailer would expose application content.
    'mailer' => env('CAREERS_MAILER', 'smtp'),
    'hr_email' => env('CAREERS_HR_EMAIL', 'RH@INTERCOCINA.COM'),
    'retention_months' => (int) env('CAREERS_RETENTION_MONTHS', 24),
    'turnstile_secret' => env('TURNSTILE_SECRET'),
    'virustotal_api_key' => env('VIRUSTOTAL_API_KEY'),
    'language_levels' => ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'],
];
