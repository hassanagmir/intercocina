<?php

namespace App\Console\Commands;

use App\Models\CareerApplication;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PurgeCareerApplications extends Command
{
    protected $signature = 'careers:purge';

    protected $description = 'Supprimer définitivement les candidatures et CV expirés';

    public function handle(): int
    {
        $months = (int) config('careers.retention_months');
        if ($months < 1) {
            $this->error('CAREERS_RETENTION_MONTHS doit être supérieur à zéro.');

            return self::FAILURE;
        }
        $failed = false;
        CareerApplication::withTrashed()->where('created_at', '<', now()->subMonthsNoOverflow($months))->chunkById(100, function ($applications) use (&$failed) {
            foreach ($applications as $application) {
                try {
                    $disk = Storage::disk('careers');
                    if ($application->cv_path && $disk->exists($application->cv_path) && ! $disk->delete($application->cv_path)) {
                        throw new \RuntimeException('CV deletion failed');
                    }
                    $application->forceDelete();
                } catch (\Throwable $exception) {
                    $failed = true;
                    Log::error('Career retention purge failed', ['application_id' => $application->id, 'error_type' => $exception::class]);
                }
            }
        });

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
