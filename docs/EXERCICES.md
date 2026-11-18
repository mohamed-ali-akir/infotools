# Exercices de maîtrise du code (préparation E5)

Le but est de pouvoir **expliquer et modifier** le projet sans aide le jour de l'oral. Fais chaque exercice **sans regarder la correction**, sur une branche à part (`git checkout -b exercices`), puis compare.

Les corrections des exercices 3 et 4 ont été vérifiées par de vrais tests. Reviens ensuite au projet propre avec `git checkout claude/exciting-edison-wb7gvq` (ou `main` une fois la branche fusionnée).

---

## Exercice 1 : lire le code (10 min)

Bob (commercial) envoie `PUT /api/v1/clients/3` avec `{"name": "Piraté"}`, alors que le client 3 appartient à Alice. Cite **dans l'ordre** chaque fichier et méthode traversés, et ce qui est écrit en base.

<details><summary>Correction</summary>

1. `routes/api.php` : `Route::apiResource('clients', …)` associe `PUT clients/{client}` à `Api\ClientController@update`.
2. Middlewares `auth:sanctum` (jeton valide, sinon 401) et `throttle:api` (60/min).
3. *Route model binding* : Laravel charge le `Client` n° 3 (404 s'il n'existe pas).
4. `UpdateClientRequest::authorize()` appelle `$this->user()->can('update', $client)`.
5. `ClientPolicy::before()` renvoie `null` (Bob n'est pas responsable), puis `ClientPolicy::update()` renvoie `false` (`user_id` 3 ≠ Bob).
6. `Gate::after` (`AppServiceProvider`) écrit une ligne **`ACCESS_DENIED`** dans `audit_logs` : Bob, `clients`, ligne 3, `{"ability":"update"}`.
7. Réponse **403** `{"message": "Action non autorisée."}` (`bootstrap/app.php`). Le contrôleur n'est **jamais** exécuté, et le client n'est pas modifié.
</details>

---

## Exercice 2 : ajouter un champ « ville » aux clients (30 min)

Énoncé complet : [GUIDE-LARAVEL.md, § 7](GUIDE-LARAVEL.md). Pense aussi à `ClientResource` pour que la ville apparaisse dans l'API, et à la recherche (`Client::scopeFilter`) si tu veux pouvoir chercher par ville.

<details><summary>Points de contrôle</summary>

- Migration (nouvelle, en production) : `$table->string('city')->nullable();`
- `Client::$fillable` : `'city'`
- `StoreClientRequest::rules()` : `'city' => ['nullable', 'string', 'max:100', 'not_regex:/[<>]/']` (la modification en hérite)
- `ClientResource::toArray()` : `'city' => $this->city`
- Vues `clients/form.blade.php` et `clients/index.blade.php`
- Test : créer un client avec une ville par l'API, puis `assertJsonPath('city', 'Lyon')`
- L'audit et les droits n'ont rien à changer : explique pourquoi (trait `Auditable`, Policies inchangées).
</details>

---

## Exercice 3 : interdire les RDV le week-end (20 min)

Une demande arrive : « aucun rendez-vous le samedi ni le dimanche ». Ajoute la règle, avec le message « Les rendez-vous ne peuvent pas être fixés le week-end. », et un test. Où mettre la règle pour qu'elle s'applique **à la fois** au portail et à l'API ?

<details><summary>Correction (vérifiée)</summary>

Dans `StoreAppointmentRequest` (partagé par le web et l'API). Une règle peut être une fonction :

```php
'starts_at' => ['required', 'date', 'after:now', function (string $attribute, mixed $value, \Closure $fail) {
    if (\Illuminate\Support\Carbon::parse($value)->isWeekend()) {
        $fail('Les rendez-vous ne peuvent pas être fixés le week-end.');
    }
}],
```

Applique la même règle dans `UpdateAppointmentRequest`, sinon on pourrait déplacer un RDV au samedi.

Test :

```php
$saturday = now()->next('Saturday')->setTime(10, 0);
$this->postJson('/api/v1/appointments', ['client_id' => $client->id, 'starts_at' => $saturday->toDateTimeString(), 'subject' => 'Test'])
    ->assertStatus(422)
    ->assertJsonPath('errors.starts_at.0', 'Les rendez-vous ne peuvent pas être fixés le week-end.');
```
</details>

---

## Exercice 4 : écrire un test IDOR pour l'historique (15 min)

Écris un test qui prouve qu'un commercial ne voit **pas** les RDV passés d'un collègue, ni dans le portail (`/rendez-vous`), ni dans l'API (`?period=past`).

<details><summary>Correction (vérifiée)</summary>

```php
public function test_history_does_not_show_other_commercials_appointments(): void
{
    $alice = User::factory()->create();
    Appointment::factory()->create(['subject' => 'RDV de Bob', 'starts_at' => now()->subDay()]); // crée aussi Bob

    $this->actingAs($alice)->get('/rendez-vous')->assertOk()->assertDontSee('RDV de Bob');

    Sanctum::actingAs($alice);
    $this->getJson('/api/v1/appointments?period=past')->assertOk()->assertJsonCount(0);
}
```

Ce qui protège : le scope `Appointment::visibleTo()`, utilisé par les deux contrôleurs.
</details>

---

## Exercice 5 : requête SQL (10 min)

Écris la requête « nombre de clients et de prospects par commercial ». Elle doit fonctionner sous SQLite et MySQL.

<details><summary>Correction (vérifiée sur le jeu d'essai)</summary>

```sql
SELECT u.name AS commercial, c.status, COUNT(*) AS nb
FROM clients c
JOIN users u ON u.id = c.user_id
GROUP BY u.name, c.status
ORDER BY u.name, c.status;
```

Résultat sur le jeu d'essai : Alice 3 clients et 2 prospects, Bob 3 et 1 (un prospect a été supprimé par le seeder), David 3 et 2.
</details>

---

## Exercice 6 : questions orales éclair (5 min, à voix haute)

1. Que fait `$fillable` et quelle attaque empêche-t-il ?
2. Pourquoi `{{ $x }}` et pas `{!! $x !!}` dans les vues ?
3. Que renvoie l'API quand on dépasse 60 requêtes par minute ? Avec quel en-tête ?
4. Pourquoi l'appli mobile n'accède-t-elle pas directement à la base ?
5. À quoi sert `LDAP_CA_CERT` ?
6. Que montre la 3e requête d'analyse de l'audit ?

<details><summary>Réponses</summary>

1. C'est la liste des colonnes remplissables en masse. Il empêche l'*affectation de masse* : un champ ajouté au formulaire (ex. `role`) est ignoré.
2. `{{ }}` échappe le HTML, ce qui protège du XSS ; `{!! !!}` l'afficherait tel quel.
3. `429 Too Many Requests`, avec l'en-tête `Retry-After`.
4. L'API applique les droits (Policies), la validation et l'audit. Un accès direct les contournerait, et il faudrait exposer la base sur le réseau.
5. Il indique l'autorité de certification interne qui a signé le certificat du contrôleur de domaine. Sans lui, la connexion LDAPS/STARTTLS est refusée.
6. Les tentatives d'accès refusées par utilisateur (`ACCESS_DENIED`) : un commercial qui essaie les identifiants de ses collègues (IDOR) apparaît en tête.
</details>
