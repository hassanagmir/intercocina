<?php

namespace App\Actions;

use App\Mail\ApplicationReceivedMail;
use App\Mail\NewCareerApplicationMail;
use App\Models\CareerApplication;
use App\Services\CareerCvScanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoreCareerApplication
{
    public function __construct(private readonly CareerCvScanner $cvScanner) {}

    public function handle(array $data, ?UploadedFile $cv, ?string $ip): CareerApplication
    {
        if ($cv) {
            $this->cvScanner->scan($cv);
        }

        $path = null;
        try {
            $application = DB::transaction(function () use ($data, $cv, $ip, &$path) {
                if ($cv) {
                    $path = Str::uuid().'.'.strtolower($cv->getClientOriginalExtension());
                    if (! $cv->storeAs('', $path, 'careers')) {
                        throw new \RuntimeException('CV storage failed');
                    }
                }
                $application = CareerApplication::create([
                    ...Arr::only($data, ['first_name', 'last_name', 'email', 'phone', 'city', 'skills', 'lang_arabic', 'lang_french', 'lang_english', 'lang_spanish']),
                    'cv_path' => $path,
                    'cv_original_name' => $cv?->getClientOriginalName(),
                    'consent_at' => now(),
                    'ip_address' => $ip,
                ]);
                $application->educations()->createMany($data['educations']);
                $application->experiences()->createMany($data['experiences'] ?? []);

                return $application->load(['educations', 'experiences']);
            });
        } catch (\Throwable $exception) {
            if ($path) {
                try {
                    Storage::disk('careers')->delete($path);
                } catch (\Throwable $cleanup) {
                    Log::error('Career CV cleanup failed', ['error_type' => $cleanup::class]);
                }
            }
            throw $exception;
        }
        // Mail runs after commit. A transport/queue outage must not turn a stored submission into a retry.
        foreach ([[config('careers.hr_email'), new NewCareerApplicationMail($application)], [$application->email, new ApplicationReceivedMail($application)]] as [$recipient, $mail]) {
            try {
                Mail::to($recipient)->queue($mail);
            } catch (\Throwable $exception) {
                Log::error('Career notification dispatch failed', ['application_id' => $application->id, 'mail_type' => $mail::class, 'error_type' => $exception::class]);
            }
        }

        return $application;
    }
}
