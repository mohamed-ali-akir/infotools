# Couverture des tests unitaires – périmètre API (Mission 2)

Exigence : ≥ 60 % sur les contrôleurs API, FormRequests, Policies et services métiers.
Configuration : balise `<source>` de `phpunit.xml`. Commande : `composer test:coverage` (échoue sous 60 %).

## Classes incluses

| Couche | Classes |
|--------|---------|
| Contrôleurs API | `Api\AuthController`, `Api\ClientController`, `Api\AppointmentController`, `Api\ProductController` |
| Validation (FormRequests) | `LoginRequest`, `StoreClientRequest`, `UpdateClientRequest`, `StoreAppointmentRequest`, `UpdateAppointmentRequest` |
| Autorisation (Policies) | `ClientPolicy`, `AppointmentPolicy` |
| Services métiers | `AuditLogger`, `CommercialAuthService`, `Ldap\FakeLdapAuthenticator` |

Toutes les méthodes publiques de ces classes sont exécutées par au moins un test (voir `tests/`).

## Classes exclues (justification)

| Élément | Raison |
|---------|--------|
| `Services\Ldap\LdapAuthenticator` | Dialogue réseau avec le contrôleur de domaine (`ldap_connect` / `ldap_bind`) : non testable sans AD. Sa logique pure (`roleFromGroups`) est tout de même testée (`LdapRoleTest`) ; la connexion réelle est validée manuellement sur l'AD (capture à joindre). |
| `Http\Controllers\Web\*`, `resources/views` | IHM (portail Blade), exclue par le cahier des charges. Couverte quand même par des tests Feature (`PortalTest`, `PortalCrudTest`). |
| `database/` (migrations, seeders, factories) | Exclus par le cahier des charges. |
| `Models\*` | Hors périmètre API ; leur comportement (scopes, cascade, audit) est vérifié indirectement par les tests API. |

## Résultat

**100 %** des lignes du périmètre couvertes (74 tests) : chaque classe listée ci-dessus est à 100 %.
Détail : [`rapport/couverture.log`](rapport/couverture.log) et `rapport/couverture/index.html`.

## Preuve
Après `composer test:coverage` : rapport HTML dans `docs/rapport/couverture/index.html` (capture du tableau récapitulatif à joindre au dossier) et total affiché dans `docs/rapport/couverture.log`.
