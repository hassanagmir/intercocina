<?php

namespace App\Http\Requests;

use App\Enums\EducationLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCareerApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Bots must receive the same success response even with otherwise invalid input.
        if ($this->filled('website')) {
            return [];
        }

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{5,28}[0-9]$/D'],
            'city' => ['required', 'string', 'max:100'],
            'skills' => ['nullable', 'string', 'max:2000'],
            'experiences' => ['nullable', 'array', 'max:10'],
            'experiences.*' => ['required', 'array:company,months'],
            'experiences.*.company' => ['required', 'string', 'max:150'],
            'experiences.*.months' => ['required', 'integer', 'min:1', 'max:600'],
            'educations' => ['required', 'array', 'min:1', 'max:10'],
            'educations.*' => ['required', 'array:level,speciality,year'],
            'educations.*.level' => ['required', Rule::enum(EducationLevel::class)],
            'educations.*.speciality' => ['required', 'string', 'max:150'],
            'educations.*.year' => ['nullable', 'digits:4', 'integer', 'between:1960,'.(now()->year + 5)],
            'lang_arabic' => ['nullable', Rule::in(config('careers.language_levels'))],
            'lang_french' => ['nullable', Rule::in(config('careers.language_levels'))],
            'lang_english' => ['nullable', Rule::in(config('careers.language_levels'))],
            'lang_spanish' => ['nullable', Rule::in(config('careers.language_levels'))],
            'cv' => ['bail', 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120', function ($attribute, $file, $fail) {
                $name = $file->getClientOriginalName();
                $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $types = [
                    'pdf' => ['application/pdf'],
                    'doc' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2'],
                    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                ];
                if (substr_count($name, '.') !== 1 || ! in_array((new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()), $types[$extension] ?? [], true)) {
                    $fail('Le CV doit être un fichier PDF, DOC ou DOCX valide, sans double extension.');
                }
            }],
            'consent' => ['required', 'accepted'],
            'cf-turnstile-response' => [Rule::requiredIf((bool) config('careers.turnstile_secret')), 'nullable', 'string', 'max:2048'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->filled('website') || $validator->errors()->isNotEmpty() || ! config('careers.turnstile_secret')) {
                return;
            }
            try {
                $response = Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('careers.turnstile_secret'),
                    'response' => $this->input('cf-turnstile-response'),
                    'remoteip' => $this->ip(),
                ]);
                $valid = $response->successful() && $response->json('success') === true;
            } catch (\Throwable) {
                $valid = false;
            }
            if (! $valid) {
                $validator->errors()->add('cf-turnstile-response', 'La vérification anti-robot a échoué. Veuillez réessayer.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'string' => 'Le champ :attribute doit être une chaîne de caractères.',
            'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
            'integer' => 'Le champ :attribute doit être un nombre entier.',
            'array' => 'Le champ :attribute doit être une liste valide.',
            'max.string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
            'max.array' => 'Le champ :attribute ne doit pas dépasser :max lignes.',
            'max.numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
            'max.file' => 'Le fichier :attribute ne doit pas dépasser :max Ko.',
            'min.array' => 'Le champ :attribute doit contenir au moins :min ligne.',
            'min.numeric' => 'Le champ :attribute doit être au moins égal à :min.',
            'between' => 'Le champ :attribute doit être compris entre :min et :max.',
            'digits' => 'Le champ :attribute doit comporter :digits chiffres.',
            'in' => 'La valeur du champ :attribute est invalide.',
            'enum' => 'La valeur du champ :attribute est invalide.',
            'regex' => 'Le champ :attribute doit être un numéro de téléphone valide.',
            'file' => 'Le champ :attribute doit être un fichier.',
            'mimes' => 'Le champ :attribute doit être un fichier PDF, DOC ou DOCX.',
            'uploaded' => 'Le téléchargement du fichier :attribute a échoué.',
            'accepted' => 'Le champ :attribute doit être accepté.',
        ];
    }

    public function attributes(): array
    {
        $attributes = ['first_name' => 'prénom', 'last_name' => 'nom', 'email' => 'e-mail', 'phone' => 'téléphone', 'city' => 'ville', 'experiences' => 'expériences', 'educations' => 'formations', 'cv' => 'CV', 'consent' => 'consentement', 'lang_arabic' => 'niveau en arabe', 'lang_french' => 'niveau en français', 'lang_english' => 'niveau en anglais', 'lang_spanish' => 'niveau en espagnol', 'skills' => 'compétences', 'cf-turnstile-response' => 'vérification anti-robot'];
        foreach (['experiences' => ['company' => 'société', 'months' => 'durée en mois'], 'educations' => ['level' => 'niveau', 'speciality' => 'spécialité', 'year' => 'année']] as $list => $fields) {
            $rows = $this->input($list, []);
            foreach (is_array($rows) ? array_keys($rows) : [] as $index) {
                $row = is_numeric($index) ? ((int) $index + 1) : $index;
                foreach ($fields as $field => $label) {
                    $attributes["$list.$index.$field"] = $label.($list === 'experiences' ? " de l'expérience " : ' de la formation ').$row;
                }
            }
        }

        return $attributes;
    }
}
