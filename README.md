# CityLunch — API REST sécurisée et documentée (EC04)

API REST développée avec **Symfony 7** pour la gestion des produits, livreurs et sacs CityLunch.

## Modèle Conceptuel de Données

![MCD](docs/mcd.svg)

Entités : **Product**, **Courier**, **Bag**, **BagItem**
Relations : Courier 1-1 Bag → Bag 1-N BagItem → BagItem N-1 Product

---

## Composants requis

| Composant       | Version minimale |
|-----------------|-----------------|
| PHP             | 8.2             |
| Composer        | 2.x             |
| MySQL / MariaDB | 8.0 / 10.6      |
| OpenSSL         | 1.x (génération clés JWT) |

---

## Installation

```bash
# 1. Cloner le dépôt
git clone https://github.com/dylan-bialade/citylunch-ec04.git
cd citylunch-ec04

# 2. Installer les dépendances
composer install

# 3. Configurer l'environnement
cp .env.local.example .env.local
# Éditer .env.local : DATABASE_URL, MAILER_DSN, JWT_PASSPHRASE

# 4. Générer les clés JWT (OpenSSL requis)
php bin/console lexik:jwt:generate-keypair

# 5. Créer la base de données et appliquer les migrations
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# 6. Lancer le serveur
symfony server:start
# ou
php -S localhost:8000 -t public/
```

---

## Documentation Swagger UI

Une fois le serveur démarré, accéder à :

```
http://127.0.0.1:8000/api/doc
```

---

## Authentification JWT

### Connexion livreur

```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "livreur@citylunch.fr",
  "password": "motDePasseGeneré"
}
```

Réponse :
```json
{ "token": "eyJ0eXAiOiJKV1QiLCJ..." }
```

Utiliser ensuite le token dans les requêtes protégées :
```
Authorization: Bearer <token>
```

---

## Routes API

### Produits (publiques)

| Méthode | Route                   | Description               |
|---------|-------------------------|---------------------------|
| GET     | /api/v1/products        | Liste tous les produits   |
| GET     | /api/v1/products/{id}   | Détail d'un produit       |
| POST    | /api/v1/products        | Créer un produit          |
| PUT     | /api/v1/products/{id}   | Modifier un produit       |
| DELETE  | /api/v1/products/{id}   | Supprimer un produit      |

### Livreurs (publiques)

| Méthode | Route                   | Description                                      |
|---------|-------------------------|--------------------------------------------------|
| GET     | /api/v1/couriers        | Liste tous les livreurs                          |
| GET     | /api/v1/couriers/{id}   | Détail d'un livreur                              |
| POST    | /api/v1/couriers        | Créer un livreur (génère et notifie le mot de passe) |
| PUT     | /api/v1/couriers/{id}   | Modifier un livreur                              |
| DELETE  | /api/v1/couriers/{id}   | Supprimer un livreur                             |

### Sac (protégées JWT — ROLE_COURIER)

| Méthode | Route                         | Description                    |
|---------|-------------------------------|--------------------------------|
| GET     | /api/v1/bag                   | Consulter le sac               |
| POST    | /api/v1/bag/items             | Ajouter un produit au sac      |
| DELETE  | /api/v1/bag/items/{productId} | Retirer un produit du sac      |

---

## Notification livreur

À la création d'un livreur, un mot de passe aléatoire est généré et un **e-mail de bienvenue est envoyé automatiquement** via Symfony Mailer (SMTP).

L'e-mail contient les identifiants de connexion du livreur (adresse e-mail + mot de passe généré).

### Configuration Mailtrap (utilisée par défaut)

Le projet utilise [Mailtrap](https://mailtrap.io) comme service d'envoi SMTP. Mailtrap est un service d'e-mail transactionnel qui permet d'envoyer de vrais e-mails sans avoir à gérer un serveur SMTP.

L'expéditeur configuré est le domaine de démonstration Mailtrap : `hello@demomailtrap.co`.

Pour activer l'envoi, ajouter dans `.env.local` (fichier gitignored, jamais committé) :

```env
MAILER_DSN=smtp://api:VOTRE_TOKEN_API@smtp.mailtrap.io:587
```

Le token API est disponible dans votre tableau de bord Mailtrap → **Sending** → **API Tokens**.

### Utiliser un autre service SMTP

```env
# Gmail (nécessite un mot de passe d'application)
MAILER_DSN=smtp://votre@gmail.com:mot_de_passe_app@smtp.gmail.com:587

# SMTP générique
MAILER_DSN=smtp://user:password@smtp.example.com:587
```

### Suivi des envois

Chaque envoi est tracé dans les logs applicatifs :

```bash
# Succès
tail -f var/log/dev.log | grep "E-mail de bienvenue envoyé"

# Erreurs
tail -f var/log/dev.log | grep "Échec envoi e-mail"
```

---

## Exécution des tests unitaires

```bash
vendor/bin/phpunit tests/Unit/ProductTest.php --testdox
```

Les tests valident :
- Le prix d'un produit doit être **strictement positif** (> 0)
- Le type d'un produit doit être **starter**, **main** ou **dessert**
- Un produit valide ne génère **aucune violation**

---

## Dépôt Git

**[https://github.com/dylan-bialade/citylunch-ec04](https://github.com/dylan-bialade/citylunch-ec04)**
