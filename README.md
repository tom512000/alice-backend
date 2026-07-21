# Alice Backend - API Médicale

API REST pour la gestion d'un système médical avec Symfony, API Platform et PostgreSQL.

## Prérequis

- Docker
- Docker Compose
- Make (optionnel mais recommandé)

## Installation rapide

```bash
make install
```

Cette commande effectue toutes les étapes nécessaires :
- Construction des images Docker
- Démarrage des conteneurs
- Installation des dépendances Composer
- Génération des clés JWT
- Création de la base de données
- Exécution des migrations
- Chargement des fixtures
- Configuration du cache et des permissions

## Commandes disponibles

### Docker

```bash
make up          # Démarre les conteneurs
make down        # Arrête les conteneurs
make build       # Reconstruit les images
make restart     # Redémarre les conteneurs
make logs        # Affiche les logs
make clean       # Nettoie tout (conteneurs, volumes, images)
```

### Base de données

```bash
make db-create      # Crée la base de données
make db-migrate     # Exécute les migrations
make db-fixtures    # Charge les fixtures
make db-reset       # Reset complet de la BDD
```

### JWT

```bash
make jwt         # Génère les clés JWT
```

### Développement

```bash
make shell       # Ouvre un shell dans le conteneur PHP
make db-shell    # Ouvre un shell PostgreSQL
make entity      # Crée une nouvelle entité
make controller  # Crée un nouveau contrôleur
make cache       # Vide le cache
```

### Tests

```bash
make test            # Lance les tests
make test-coverage   # Lance les tests avec coverage
```

## Accès

- **API** : http://localhost:8081/api
- **Documentation API** : http://localhost:8081/api/docs
- **Base de données** : localhost:5432
  - User: alice
  - Password: alice_password
  - Database: alice_db

## Environnements Docker : dev & prod

Deux configurations, lançables en parallèle (ports décalés, projets Compose isolés) :

| Env | Commande | Image | Accès |
|-----|----------|-------|-------|
| **dev** | `make up` (`docker-compose.yml`) | `Dockerfile` (deps complètes, source monté, `APP_ENV=dev`) | API `8081`, db `5432`, mailpit `8025` |
| **prod (local)** | `docker compose --env-file .env.deploy -f docker-compose.prod.yml -f docker-compose.vps.yml up -d --build`* | `Dockerfile.prod` (sans dev-deps, opcache, code figé, `APP_ENV=prod`) | API `8080`, db `5434`, mailpit `8026` (loopback) |

\* En local, omettre `-f docker-compose.vps.yml` (l'override VPS rattache nginx au réseau du reverse-proxy Caddy et n'existe que sur le serveur). Créer un `.env.deploy` (voir `APP_SECRET`, `POSTGRES_PASSWORD`, `JWT_PASSPHRASE`).

En prod, `Dockerfile.prod` produit deux images : le stage `prod` (php-fpm/worker) et le stage `nginx-prod` (nginx + `public/` baké). L'entrypoint prod (`docker/prod-entrypoint.sh`) attend la DB, applique les migrations, **charge les fixtures (purge+reload — mode démo)** et chauffe le cache avant de lancer php-fpm.

## Déploiement continu

Sur **merge/push vers `main`**, la pipeline GitLab (`.gitlab-ci.yml`) déploie automatiquement sur le VPS et met à jour **https://alice.omnitill.fr** : le job `deploy` (uniquement sur `main`) `rsync` le code vers le serveur puis relance la stack prod via `docker compose`. Le déploiement n'a lieu que si `commit-lint` et `test` passent. Voir le `CLAUDE.md` racine pour les détails (Caddy, secrets, TLS).

## Authentification

L'API utilise JWT pour l'authentification.

### Connexion

```bash
POST http://localhost:8081/api/login_check
Content-Type: application/json

{
  "login": "admin",
  "password": "admin123"
}
```

Réponse :
```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
}
```

### Utilisation du token

```bash
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
```

## Utilisateurs de test

Après le chargement des fixtures :

- **Admin** : `admin` / `admin123`
- **Docteur 1** : `dr.martin` / `password123`
- **Docteur 2** : `dr.dubois` / `password123`
- **Infirmière** : `inf.bernard` / `password123`

## Entités disponibles

- **User** : Utilisateurs du système (médecins, infirmiers, etc.)
- **Patient** : Patients
- **Consultation** : Consultations médicales
- **Prescription** : Ordonnances
- **Treatment** : Traitements
- **Medicine** : Médicaments
- **Pathology** : Pathologies
- **Take** : Prises de médicaments
- **Stay** : Séjours hospitaliers
- **Observation** : Observations médicales
- **Service** : Services hospitaliers
- **Specialty** : Spécialités médicales
- **Allergy** : Allergies
- **Holiday** : Congés
- **Document** : Documents
- **TreatPerson** : Personnes traitantes
- **Comment** : Commentaires

## Structure du projet

```
alice-backend/
├── config/          # Configuration Symfony
├── docker/          # Configuration Docker (nginx)
├── public/          # Point d'entrée public
├── src/
│   ├── Controller/  # Contrôleurs
│   ├── Entity/      # Entités Doctrine
│   ├── Repository/  # Repositories
│   └── DataFixtures/# Fixtures
├── docker-compose.yml
├── Dockerfile
└── Makefile
```

## Développement

Pour ajouter une nouvelle entité :

```bash
make entity
```

Pour créer une migration :

```bash
make db-migration-create
```

## Problèmes courants

### Les conteneurs ne démarrent pas

```bash
make clean
make install
```

### Problème de permissions

```bash
make permissions
```

### Cache obsolète

```bash
make cache
```
