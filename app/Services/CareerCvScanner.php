<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class CareerCvScanner
{
    public function scan(UploadedFile $cv): void
    {
        $key = config('careers.virustotal_api_key');
        if (! is_string($key) || $key === '') {
            $this->unavailable();
        }

        $stream = fopen($cv->getRealPath(), 'rb');
        if ($stream === false) {
            $this->unavailable();
        }

        try {
            $upload = Http::withHeaders(['x-apikey' => $key, 'accept' => 'application/json'])
                ->timeout(15)
                ->attach('file', $stream, 'cv.'.strtolower($cv->getClientOriginalExtension()))
                ->post('https://www.virustotal.com/api/v3/files');
        } catch (\Throwable) {
            $this->unavailable();
        } finally {
            fclose($stream);
        }

        $id = $upload->json('data.id');
        if (! $upload->successful() || ! is_string($id) || $id === '') {
            $this->unavailable();
        }

        $deadline = microtime(true) + 20;
        do {
            try {
                $result = Http::withHeaders(['x-apikey' => $key, 'accept' => 'application/json'])
                    ->timeout(8)
                    ->get('https://www.virustotal.com/api/v3/analyses/'.rawurlencode($id));
            } catch (\Throwable) {
                $this->unavailable();
            }

            if (! $result->successful()) {
                $this->unavailable();
            }

            $status = $result->json('data.attributes.status');
            if ($status === 'completed') {
                $stats = $result->json('data.attributes.stats');
                if (! is_array($stats) || ! is_numeric($stats['malicious'] ?? null) || ! is_numeric($stats['suspicious'] ?? null)) {
                    $this->unavailable();
                }
                if ($stats['malicious'] > 0 || $stats['suspicious'] > 0) {
                    throw ValidationException::withMessages(['cv' => 'Ce CV a été signalé comme dangereux. Veuillez choisir un autre fichier.']);
                }
                if (($stats['harmless'] ?? 0) + ($stats['undetected'] ?? 0) <= 0) {
                    $this->unavailable();
                }

                return;
            }

            if (! in_array($status, ['queued', 'in-progress'], true)) {
                $this->unavailable();
            }

            if (microtime(true) + 2 >= $deadline) {
                break;
            }
            sleep(2);
        } while (microtime(true) < $deadline);

        $this->unavailable();
    }

    private function unavailable(): never
    {
        throw ValidationException::withMessages(['cv' => 'L’analyse de sécurité du CV est indisponible ou incomplète. Veuillez réessayer plus tard.']);
    }
}
