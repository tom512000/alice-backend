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

- **API** : http://localhost:8080/api
- **Documentation API** : http://localhost:8080/api/docs
- **Base de données** : localhost:5432
  - User: alice
  - Password: alice_password
  - Database: alice_db

## Authentification

L'API utilise JWT pour l'authentification.

### Connexion

```bash
POST http://localhost:8080/api/login_check
Content-Type: application/json

{
  "username": "admin",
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
