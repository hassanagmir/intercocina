<?php

use App\Services\CareerCvScanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config(['careers.virustotal_api_key' => 'test-key']);
});

it('accepts a completed clean scan after a queued response', function () {
    Http::fake([
        'www.virustotal.com/api/v3/files' => Http::response(['data' => ['id' => 'analysis-id']]),
        'www.virustotal.com/api/v3/analyses/*' => Http::sequence()
            ->push(['data' => ['attributes' => ['status' => 'queued']]])
            ->push(['data' => ['attributes' => ['status' => 'completed', 'stats' => ['malicious' => 0, 'suspicious' => 0, 'undetected' => 2]]]]),
    ]);

    app(CareerCvScanner::class)->scan(UploadedFile::fake()->create('cv.pdf', 10));
    Http::assertSentCount(3);
});

it('blocks a flagged CV', function () {
    Http::fake([
        'www.virustotal.com/api/v3/files' => Http::response(['data' => ['id' => 'analysis-id']]),
        'www.virustotal.com/api/v3/analyses/*' => Http::response(['data' => ['attributes' => ['status' => 'completed', 'stats' => ['malicious' => 1, 'suspicious' => 0]]]]),
    ]);

    expect(fn () => app(CareerCvScanner::class)->scan(UploadedFile::fake()->create('cv.pdf', 10)))
        ->toThrow(ValidationException::class);
});

it('fails closed when the scanner is not configured', function () {
    config(['careers.virustotal_api_key' => null]);
    Http::fake();

    expect(fn () => app(CareerCvScanner::class)->scan(UploadedFile::fake()->create('cv.pdf', 10)))
        ->toThrow(ValidationException::class);
    Http::assertNothingSent();
});
