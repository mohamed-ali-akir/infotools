<?php

use Tests\TestCase;

/*
| Configuration de Pest, le lanceur de tests installé avec Laravel (commande : php artisan test).
| Les tests du projet sont écrits en classes PHPUnit classiques (tests/Unit, tests/Feature),
| que Pest sait exécuter : chaque classe hérite de Tests\TestCase et déclare elle-même
| « use RefreshDatabase » quand elle a besoin de la base.
*/

pest()->extend(TestCase::class)
    ->in('Feature');
