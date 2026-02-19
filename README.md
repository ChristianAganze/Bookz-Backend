# BookZzz Backend - API de Réservation d'Hôtels

Bienvenue sur le backend de **BookZzz**, une application de gestion de réservations d'hôtels intégrée avec **CinetPay**.

## 🚀 Mise en Route (Exécution)

Pour lancer le serveur de développement localement :

1.  Assurez-vous d'avoir PHP et Composer installés.
2.  Installez les dépendances : `composer install`
3.  Configurez votre fichier `.env` (Base de données, Clés CinetPay).
4.  Lancez les migrations : `php artisan migrate`
5.  **Exécutez le serveur** :
    ```bash
    php artisan serve
    ```
    L'API sera disponible sur : `http://127.0.0.1:8000`

## 🔐 Authentification

L'API utilise **JWT (JSON Web Token)** pour sécuriser les accès.
- **Login** : `POST /api/auth/login`
- **Register** : `POST /api/auth/register`
- **Profil** : `GET /api/auth/user-profile` (Requiert le header `Authorization: Bearer <token>`)

## 📅 API Overview

### Public
- `GET /api/hotels` : Liste des hôtels.
- `GET /api/rooms` : Liste des chambres.
- `GET /api/faqs` : Liste des questions fréquentes.

### Privé (Authentifié)
- `POST /api/bookings` : Créer une réservation (acompte 25% via CinetPay).
- `GET /api/bookings` : Liste de vos réservations.

## 💳 Paiement CinetPay

Le flux de réservation automatique intègre CinetPay :
1. La création d'une réservation retourne une `payment_url`.
2. L'utilisateur doit être redirigé vers cette URL.
3. Le statut passe à `paid` dès confirmation du paiement par le Webhook (`api/payment/notify`).

Pour plus de détails techniques sur la commande, consultez le [Guide de l'API Réservation](.gemini/antigravity/brain/289f0a39-6693-4895-8a09-78f9d02c27e8/booking_api_guide.md).

## 🛠 Technologies
- **Laravel 11**
- **JWT Auth**
- **CinetPay API v2**
- **MySQL / SQLite**
