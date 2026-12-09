# Couverture des tests unitaires – périmètre API (Mission 2)

Exigence : ≥ 60 % sur les contrôleurs API, FormRequests, Policies et services métiers.
Configuration : balise `<source>` de `phpunit.xml`. Commande : `composer test:coverage` (échoue sous 60 %).

## Classes incluses

| Couche | Classes |
|--------|---------|
| Contrôleurs API | `Api\AuthController`, `Api\ClientController`, `Api\AppointmentController`, `Api\ProductController` |
| Middleware | `SecurityHeaders` (en-têtes de sécurité HTTP) |
| Ressources API (format JSON) | `UserResource`, `ClientResource`, `AppointmentResource`, `ProductResource`, `PurchaseResource` |
| Validation (FormRequests) | `LoginRequest`, `StoreClientRequest`, `UpdateClientRequest`, `StoreAppointmentRequest`, `UpdateAppointmentRequest` |
| Autorisation (Policies) | `ClientPolicy`, `AppointmentPolicy` |
| Services métiers | `AuditLogger`, `CommercialAuthService`, `Ldap\FakeLdapAuthenticator` |

Toutes les méthodes publiques de ces classes sont exécutées par au moins un test (voir `tests/`).

## Tests Feature et tests unitaires

Le cahier des charges parle de « tests unitaires » sur un périmètre qui comprend les **contrôleurs API**, les FormRequests et les Policies. Un contrôleur, une FormRequest ou le middleware ne s'exécutent qu'à travers une requête HTTP (routage, authentification par jeton, validation) : ils sont donc testés par des tests **Feature** (`tests/Feature`), qui envoient une vraie requête à l'application et vérifient la réponse et la base. Ce sont aussi les tests « Feature/HTTP » exigés pour la campagne de sécurité.

La logique qui se teste sans requête l'est par des tests **unitaires isolés** (`tests/Unit`, sans base ni HTTP) : Policies (`PoliciesTest`), déduction du rôle à partir des groupes AD (`LdapRoleTest`), chiffrement obligatoire de la connexion à l'AD (`LdapTlsTest`).

## Classes exclues (justification)

| Élément | Raison |
|---------|--------|
| `Services\Ldap\LdapAuthenticator` | Dialogue réseau avec le contrôleur de domaine (`ldap_connect` / `ldap_bind`) : il faut un AD pour l'exécuter, ce que l'intégration continue n'a pas. Il est pourtant testé : sa logique pure (`roleFromGroups`) par `LdapRoleTest`, et la connexion réelle par `LdapIntegrationTest` contre un AD (Samba AD, LDAPS et STARTTLS : voir `rapport/test-ad-reel.log`). |
| `Http\Controllers\Web\*`, `resources/views` | IHM (portail Blade), exclue par le cahier des charges. Couverte quand même par des tests Feature (`PortalTest`, `PortalCrudTest`). |
| `database/` (migrations, seeders, factories) | Exclus par le cahier des charges. |
| `Models\*` | Hors périmètre API ; leur comportement (scopes, cascade, audit) est vérifié indirectement par les tests API. |

## Résultat

**100 %** des lignes du périmètre couvertes : chaque classe listée ci-dessus est à 100 %.
Mesure confirmée par l'intégration continue GitHub Actions (PHP 8.4 + Pest) à chaque push.
Détail : [`rapport/couverture.log`](rapport/couverture.log) et `rapport/couverture/index.html`.

## Preuve
Après `composer test:coverage` : rapport HTML dans `docs/rapport/couverture/index.html` (capture du tableau récapitulatif à joindre au dossier) et total affiché dans `docs/rapport/couverture.log`.
