# Le Gourmet — Angular, Laravel 12 et Oracle XE 21c

## Répertoires

- `frontend/` : application Angular existante, désormais connectée à l’API.
- `backend/` : API REST Laravel 12 avec le connecteur OCI8/Yajra.
- `database/oracle/` : scripts d’installation Oracle, packages PL/SQL, triggers et tests.
- `docs/` : MCD, MLD, dictionnaire, architecture, rapport et guide de déploiement.

Suivre [`docs/INSTALLATION.md`](docs/INSTALLATION.md) dans l’ordre. L’application requiert Oracle 21c XE/XEPDB1 ainsi que PHP avec OCI8; aucun mode SQLite/MySQL n’est configuré. Les opérations métier du frontend passent désormais par HTTP. Le panier reste volatile en mémoire.

Les tests de bout en bout n’ont pas encore été exécutés dans cet environnement : les services Oracle étaient arrêtés et PHP ne pouvait pas démarrer. Ne pas considérer l’API comme validée avant le passage des commandes indiquées dans le guide.
