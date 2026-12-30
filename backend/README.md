# Le Gourmet API

Backend Laravel 12, REST JSON, driver Oracle `yajra/laravel-oci8:^12.0`. La configuration détaillée et l’ordre de mise en route sont dans [`../docs/INSTALLATION.md`](../docs/INSTALLATION.md).

Après installation des dépendances et de PHP OCI8, copier `.env.example` en `.env`, renseigner les trois comptes Oracle, exécuter `composer install`, `php artisan key:generate`, puis `php artisan gourmet:oracle-check`.

Routes principales : `GET /api/categories`, `GET /api/dishes?q=&category=`, `POST /api/orders`, `POST /api/reservations`. La consultation des commandes/réservations et toutes les routes de gestion sous `/api/admin` exigent `X-Admin-Key`.
