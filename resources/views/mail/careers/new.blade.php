<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><title>Nouvelle candidature</title></head><body>
<h1>Nouvelle candidature</h1>
<h2>Informations personnelles</h2>
<p>Nom : {{ $application->full_name }}<br>E-mail : {{ $application->email }}<br>Téléphone : {{ $application->phone }}<br>Ville : {{ $application->city }}</p>
<h2>Formations</h2>
<table><thead><tr><th>Niveau</th><th>Spécialité</th><th>Année</th></tr></thead><tbody>
@foreach ($application->educations as $education)
<tr><td>{{ $education->level->value }}</td><td>{{ $education->speciality }}</td><td>{{ $education->year ?? 'Non précisée' }}</td></tr>
@endforeach
</tbody></table>
<h2>Expériences</h2>
<table><thead><tr><th>Société</th><th>Durée en mois</th></tr></thead><tbody>
@forelse ($application->experiences as $experience)
<tr><td>{{ $experience->company }}</td><td>{{ $experience->months }}</td></tr>
@empty
<tr><td colspan="2">Aucune expérience renseignée</td></tr>
@endforelse
</tbody></table>
<p>Total : {{ $application->total_experience_months }} mois</p>
<h2>Langues (CECRL)</h2>
@foreach (['arabic' => 'Arabe', 'french' => 'Français', 'english' => 'Anglais', 'spanish' => 'Espagnol'] as $key => $label)
<p>{{ $label }} : {{ $application->{'lang_'.$key} ?? 'Non renseigné' }}</p>
@endforeach
<h2>Compétences</h2>
<p>{{ $application->skills ?: 'Non renseignées' }}</p>
<p>{{ $application->cv_path ? "Le CV est joint à ce message." : "Aucun CV joint à cette candidature." }}</p>
</body></html>
