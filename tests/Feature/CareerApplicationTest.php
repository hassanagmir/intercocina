<?php

use App\Actions\StoreCareerApplication;
use App\Mail\ApplicationReceivedMail;
use App\Mail\NewCareerApplicationMail;
use App\Models\CareerApplication;
use App\Models\CareerApplicationEducation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

function careerPayload(): array
{
    return [
        'first_name' => 'Ali', 'last_name' => 'Test', 'email' => 'ali@example.com',
        'phone' => '+212600000000', 'city' => 'Nador', 'consent' => '1',
        'educations' => [
            ['level' => 'Bac+2', 'speciality' => 'Maintenance', 'year' => '2022'],
            ['level' => 'Licence professionnelle', 'speciality' => 'Logistique'],
        ],
        'experiences' => [['company' => 'ACME', 'months' => 18], ['company' => 'Example', 'months' => 12]],
        'lang_french' => 'B2', 'lang_arabic' => 'C2',
        'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"),
    ];
}
beforeEach(function () {
    Storage::fake('careers');
    Mail::fake();
    config(['careers.turnstile_secret' => null]);
    RateLimiter::clear('careers-applications|127.0.0.1');
});
it('stores a complete application privately and queues both messages', function () {
    $response = $this->postJson('/api/careers/applications', careerPayload())->assertCreated();
    $application = CareerApplication::firstOrFail();
    $response->assertExactJson(['message' => 'Candidature envoyée', 'id' => $application->id]);
    expect($application->educations)->toHaveCount(2)
        ->and($application->experiences)->toHaveCount(2)
        ->and($application->total_experience_months)->toBe(30)
        ->and($application->full_name)->toBe('Ali Test')
        ->and($application->consent_at)->not->toBeNull()
        ->and($application->ip_address)->toBe('127.0.0.1');
    Storage::disk('careers')->assertExists($application->cv_path);
    expect($application->cv_path)->toMatch('/^[0-9a-f-]{36}\.pdf$/');
    Mail::assertQueued(NewCareerApplicationMail::class, fn ($mail) => $mail->hasTo(config('careers.hr_email')));
    Mail::assertQueued(ApplicationReceivedMail::class, fn ($mail) => $mail->hasTo('ali@example.com'));
    $mail = new NewCareerApplicationMail($application);
    expect($mail->envelope()->replyTo[0]->address)->toBe('ali@example.com');
    $mail->assertSeeInHtml('Maintenance');
    $mail->assertSeeInHtml('30 mois');
    $mail->assertHasAttachedData(Storage::disk('careers')->get($application->cv_path), 'CV.pdf', ['mime' => 'application/pdf']);
});
it('validates missing required fields as JSON without an accept header', function () {
    $this->post('/api/careers/applications')->assertUnprocessable()->assertJsonValidationErrors(['first_name', 'last_name', 'email', 'phone', 'city', 'educations', 'consent']);
});
it('rejects invalid field values', function ($field, $value, $error) {
    $data = careerPayload();
    data_set($data, $field, $value);
    $this->postJson('/api/careers/applications', $data)->assertUnprocessable()->assertJsonValidationErrors($error);
    expect(CareerApplication::count())->toBe(0);
    expect(Storage::disk('careers')->allFiles())->toBe([]);
    Mail::assertNothingQueued();
})->with([
    'no education' => ['educations', [], 'educations'],
    'invalid education' => ['educations.0.level', 'Inconnu', 'educations.0.level'],
    'invalid language' => ['lang_french', 'D1', 'lang_french'],
    'missing company' => ['experiences.0.company', '', 'experiences.0.company'],
    'too many months' => ['experiences.0.months', 601, 'experiences.0.months'],
    'year too early' => ['educations.0.year', 1959, 'educations.0.year'],
    'invalid phone' => ['phone', 'not-a-phone', 'phone'],
    'no consent' => ['consent', false, 'consent'],
    'invalid row' => ['educations.0', 'invalid', 'educations.0'],
    'fake file' => ['cv', 'not-a-file', 'cv'],
]);
it('uses French row attribute names', function () {
    $data = careerPayload();
    unset($data['experiences'][0]['company']);
    $response = $this->postJson('/api/careers/applications', $data)->assertUnprocessable();
    expect($response->json('errors')['experiences.0.company'][0])->toBe("Le champ société de l'expérience 1 est obligatoire.");
});
it('rejects invalid uploads', function ($kind) {
    $data = careerPayload();
    $data['cv'] = match ($kind) {
        'wrong type' => UploadedFile::fake()->createWithContent('cv.txt', 'plain text'),
        'spoofed MIME' => UploadedFile::fake()->createWithContent('cv.pdf', 'not a pdf'),
        'double extension' => UploadedFile::fake()->createWithContent('cv.php.pdf', "%PDF-1.4\n%%EOF"),
        'oversized' => UploadedFile::fake()->create('cv.pdf', 5121, 'application/pdf'),
    };
    $this->postJson('/api/careers/applications', $data)->assertUnprocessable()->assertJsonValidationErrors('cv');
})->with(['wrong type', 'spoofed MIME', 'double extension', 'oversized']);
it('silently discards honeypot submissions before validation and turnstile', function () {
    config(['careers.turnstile_secret' => 'secret']);
    Http::fake();
    $this->postJson('/api/careers/applications', ['website' => 'spam'])->assertOk()->assertExactJson(['message' => 'ok']);
    expect(CareerApplication::count())->toBe(0);
    expect(Storage::disk('careers')->allFiles())->toBe([]);
    Mail::assertNothingQueued();
    Http::assertNothingSent();
});
it('limits submissions to five per hour per IP', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/careers/applications', ['website' => 'spam'])->assertOk();
    }
    $this->postJson('/api/careers/applications', ['website' => 'spam'])->assertStatus(429);
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->postJson('/api/careers/applications', ['website' => 'spam'])->assertOk();
});
it('rolls back rows and removes the uploaded file on database failure', function () {
    CareerApplicationEducation::creating(function () {
        throw new RuntimeException('test database failure');
    });
    try {
        $this->postJson('/api/careers/applications', careerPayload())->assertStatus(500)->assertExactJson(['message' => 'Erreur serveur']);
        expect(CareerApplication::count())->toBe(0);
        expect(Storage::disk('careers')->allFiles())->toBe([]);
        Mail::assertNothingQueued();
    } finally {
        CareerApplicationEducation::flushEventListeners();
    }
});
it('succeeds when candidate notification dispatch fails', function () {
    Mail::shouldReceive('to')->with(config('careers.hr_email'))->once()->andReturnSelf();
    Mail::shouldReceive('queue')->with(Mockery::type(NewCareerApplicationMail::class))->once();
    Mail::shouldReceive('to')->with('ali@example.com')->once()->andThrow(new RuntimeException('mail failed'));
    $this->postJson('/api/careers/applications', careerPayload())->assertCreated();
    expect(CareerApplication::count())->toBe(1);
});
it('validates optional turnstile server side', function () {
    config(['careers.turnstile_secret' => 'secret']);
    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);
    $data = careerPayload();
    $data['cf-turnstile-response'] = 'token';
    $this->postJson('/api/careers/applications', $data)->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');
    $this->postJson('/api/careers/applications', $data)->assertCreated();
});
it('restricts career CORS origins and handles preflight', function () {
    $this->withHeaders(['Origin' => 'https://www.intercocina.com', 'Access-Control-Request-Method' => 'POST'])->options('/api/careers/applications')->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'https://www.intercocina.com');
    $this->withHeaders(['Origin' => 'https://evil.example'])->postJson('/api/careers/applications', careerPayload())->assertForbidden()->assertHeaderMissing('Access-Control-Allow-Origin');
    $this->withHeaders(['Origin' => 'http://localhost:3000'])->options('/api/careers/applications')->assertForbidden();
});
it('purges expired active and soft deleted applications with their CVs and children', function () {
    $action = app(StoreCareerApplication::class);
    $data = careerPayload();
    $old = $action->handle($data, $data['cv'], '127.0.0.1');
    $old->forceFill(['created_at' => now()->subMonths(25)])->save();
    $old->delete();
    $data = careerPayload();
    $current = $action->handle($data, $data['cv'], null);
    $this->artisan('careers:purge')->assertSuccessful();
    expect(CareerApplication::withTrashed()->find($old->id))->toBeNull();
    $this->assertDatabaseMissing('career_application_educations', ['career_application_id' => $old->id]);
    $this->assertDatabaseMissing('career_application_experiences', ['career_application_id' => $old->id]);
    Storage::disk('careers')->assertMissing($old->cv_path);
    Storage::disk('careers')->assertExists($current->cv_path);
});

it('accepts an application without a CV and purges it safely', function () {
    $data = careerPayload();
    unset($data['cv']);
    $this->postJson('/api/careers/applications', $data)->assertCreated();
    $application = CareerApplication::firstOrFail();
    expect($application->cv_path)->toBeNull()->and($application->cv_original_name)->toBeNull();
    expect(Storage::disk('careers')->allFiles())->toBe([]);
    $mail = new NewCareerApplicationMail($application);
    expect($mail->attachments())->toBe([]);
    $mail->assertSeeInHtml('Aucun CV joint');
    $application->forceFill(['created_at' => now()->subMonths(25)])->save();
    $this->artisan('careers:purge')->assertSuccessful();
    expect(CareerApplication::withTrashed()->count())->toBe(0);
});

it('accepts the additional education levels', function ($level) {
    $data = careerPayload();
    $data['educations'][0]['level'] = $level;
    $this->postJson('/api/careers/applications', $data)->assertCreated();
})->with([
  "Baccalauréat",
  "Spécialisation professionnelle",
  "Qualification professionnelle",
  "Technicien",
  "Technicien spécialisé",
  "DEUG",
  "DEUP",
  "DUT",
  "BTS",
  "Licence fondamentale",
  "Licence professionnelle",
  "Bachelor",
  "Diplôme d'ingénieur",
  "Master",
  "Master spécialisé",
  "Doctorat",
]);
