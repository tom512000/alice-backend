# Alice Backend — DPI (Dossier Patient Informatisé)

Application web de suivi patient de bout en bout. Ce dépôt contient le backend API REST.

## Stack technique

- **PHP 8.4** / **Symfony 8.0**
- **API Platform 4.2** — génération automatique des endpoints REST + doc OpenAPI/Swagger
- **Doctrine ORM 3.6** — mapping objet-relationnel
- **PostgreSQL 16** — base de données
- **JWT** (Lexik Bundle) — authentification stateless
- **Nginx** + **PHP-FPM** — serveur web
- **Docker / Docker Compose** — stack complète conteneurisée

## Lancer le projet

```bash
# Première installation complète
make install

# Utilisation quotidienne
make up       # démarrer les conteneurs
make down     # arrêter

# Base de données
make db-reset         # reset complet (drop + create + migrate + fixtures)
make db-migrate       # appliquer les migrations
make db-fixtures      # charger les données de test

# Outils
make shell            # shell PHP
make db-shell         # shell PostgreSQL
make cache            # vider le cache Symfony
make logs             # logs en temps réel
```

URL de l'API : `http://localhost:8081/api`
Doc Swagger : `http://localhost:8081/api/docs`

## Environnements & déploiement

- **dev** : `docker-compose.yml` + `Dockerfile` (`make up`), `APP_ENV=dev`, source bind-monté, API sur `8081`.
- **prod** : `docker-compose.prod.yml` (+ `docker-compose.vps.yml` sur le serveur) + `Dockerfile.prod`. Sans dev-deps, opcache, code figé dans les images (php/worker = stage `prod`, nginx = stage `nginx-prod` qui bake `public/`). Entrypoint `docker/prod-entrypoint.sh` : attente DB → migrations → **fixtures (purge+reload, démo)** → warmup. Secrets via `.env.deploy` (host, non versionné). Lancement : `docker compose --env-file .env.deploy -f docker-compose.prod.yml [-f docker-compose.vps.yml] up -d --build`.
- **CD** : sur merge/push vers `main`, le job `deploy` du `.gitlab-ci.yml` (main uniquement) `rsync` le code sur le VPS et relance la stack prod → **https://alice.omnitill.fr**. Détails dans le `CLAUDE.md` racine.
- **Clés JWT en prod** : `config/jwt/*.pem` est gitignore, donc absent du dépôt. En prod, les clés vivent sur le host (`/opt/alice/backend/config/jwt/`) et sont **exclues du `rsync --delete`** ; le build les embarque via `COPY . .`. Sans elles → `JWTEncodeFailureException` (500 au login). À sauvegarder séparément.

## Architecture

```
src/
├── Entity/          # 17 entités Doctrine (modèles DB + ressources API Platform)
├── Repository/      # Repositories Doctrine
└── DataFixtures/    # Données de test

config/
├── packages/        # Config des bundles (security, doctrine, api_platform, jwt, cors)
├── jwt/             # Clés RSA privée/publique
└── routes/          # Routes (principalement générées par API Platform)

migrations/          # Migrations Doctrine
docker/nginx/        # Config Nginx
```

## Entités principales

| Entité | Rôle |
|--------|------|
| `User` | Soignants (médecins, infirmiers, admin) |
| `Patient` | Dossiers patients |
| `Consultation` | Consultations médicales |
| `Prescription` | Ordonnances |
| `Treatment` | Traitements (médicaments + posologie) |
| `Medicine` | Référentiel médicaments |
| `Pathology` | Pathologies de référence |
| `Take` | Prises individuelles d'un traitement |
| `Stay` | Séjours hospitaliers |
| `Observation` | Observations cliniques pendant un séjour |
| `Specialty` | Spécialités médicales |
| `Service` | Services/départements hospitaliers |
| `Allergy` | Référentiel allergies |
| `Holiday` | Congés du personnel |
| `TreatPerson` | Personne traitée (non intégrée) |
| `Comment` | Commentaires (non intégrée) |
| `Document` | Documents (non intégrée) |

## Endpoints API

Chaque entité expose automatiquement : `GET /api/{ressource}`, `POST`, `GET /{id}`, `PUT /{id}`, `PATCH /{id}`, `DELETE /{id}`

**Auth :**
- `POST /api/login_check` — connexion (retourne un JWT). Corps attendu : `{"login": "...", "password": "..."}` (champ `login`, pas `username` — cf. `username_path: login` dans `security.yaml`)

**Accès :** toutes les routes `/api/*` requièrent `IS_AUTHENTICATED_FULLY` sauf `/api/login` et `/api/docs`.

## Rôles utilisateur

| Rôle | Usage |
|------|-------|
| `ROLE_ADMIN` | Administration système |
| `ROLE_DOCTOR` | Médecins |
| `ROLE_NURSE` | Infirmiers |
| `ROLE_USER` | Ajouté automatiquement à tous |

## Comptes de test (fixtures)

| Login | Mot de passe | Rôle |
|-------|-------------|------|
| `admin` | `admin123` | ROLE_ADMIN |
| `dr.martin` | `password123` | ROLE_DOCTOR |
| `dr.dubois` | `password123` | ROLE_DOCTOR |
| `inf.bernard` | `password123` | ROLE_NURSE |

## Sérialisation (groupes)

Les entités utilisent les groupes Symfony Serializer pour contrôler ce qui est exposé :
- `{entité}:read` — champs retournés lors des GET
- `{entité}:write` — champs acceptés en entrée

## État des entités

| Entité | Sécurité | Validation | Filtres | Timestamps |
|--------|----------|------------|---------|------------|
| User | ✅ ROLE_ADMIN write | ✅ | ✅ SearchFilter | ✅ |
| Patient | ✅ ROLE_DOCTOR write | ✅ | ✅ Search/Date/Order | ✅ |
| Consultation | ✅ ROLE_DOCTOR write | ✅ | ✅ Date/Search/Order | ✅ |
| Stay | ✅ ROLE_DOCTOR/NURSE write | ✅ | ✅ Date/Search/Order | ✅ |
| Observation | ✅ ROLE_NURSE/DOCTOR write | ✅ | ✅ Date/Order | — |
| Prescription | ✅ ROLE_DOCTOR write | ✅ | — | — |
| Appointment | ✅ ROLE_DOCTOR write | ✅ | ✅ Date/Search/Order | ✅ |
| MedicalExam | ✅ ROLE_DOCTOR write | ✅ | ✅ Date/Search/Order | ✅ |
| Pathology | ✅ ROLE_ADMIN write | ✅ | ✅ SearchFilter | — |
| Document | ✅ ROLE_DOCTOR/NURSE write | ✅ | ✅ SearchFilter | — |
| Comment | ✅ ROLE_DOCTOR/NURSE write | ✅ | — | — |
| TreatPerson | ✅ ROLE_DOCTOR write | ✅ | — | — |

## State Processors

`src/State/UserPasswordHasherProcessor.php` — Hashe `plainPassword` avant persistance sur POST/PUT/PATCH de User. Câblé via `processor:` dans les opérations API Platform.

## Ce qui reste à faire (next steps)

- **Upload de fichiers** — la structure `Document` est prête (filePath, mimeType, originalName) mais l'upload réel (VichUploaderBundle ou stockage cloud) n'est pas implémenté.
- **Tests d'intégration API** — les tests unitaires existent dans `tests/Entity/`. Des tests API (ApiTestCase) seraient à ajouter.
- **Notifications** — alertes d'allergies croisées, interactions médicamenteuses.
- **Audit log** — traçabilité des modifications (qui a modifié quoi et quand).
- **Treatment** — validation et sécurité non ajoutées (reste ouvert à tous les rôles).

## Workflow de développement

```bash
# Créer une nouvelle entité
make entity

# Générer la migration après modification d'une entité
docker-compose exec php php bin/console make:migration
make db-migrate

# Qualité de code
make lint       # syntaxe PHP
make phpstan    # analyse statique
make cs-fix     # formatage

# Tests
make test
```

## Variables d'environnement clés (`.env`)

```
DATABASE_URL=postgresql://alice:alice_password@database:5432/alice_db
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=...
CORS_ALLOW_ORIGIN=^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$
```
