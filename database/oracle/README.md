# Scripts Oracle 21c XE

Tout exécuter dans le PDB `XEPDB1`.

1. `01_utilisateurs_roles.sql` en SYS (SQL*Plus demande les quatre mots de passe sans les afficher; choisir des valeurs distinctes d’au moins 12 caractères, lettres/chiffres/underscore, et les conserver pour la suite).
2. Ouvrir une session `LE_GOURMET_ADMIN` et lancer `02_tables_sequences.sql`, `03_triggers_audit.sql`, `04_packages.sql`, `05_donnees_demo.sql`, puis `06_privileges_applicatifs.sql`.
3. Toujours propriétaire, exécuter `11_test_all.sql`.
4. En SYS, exécuter `08_verification_privileges.sql` pour inspecter les droits. Exécuter ensuite `09_test_connexions_app.sql` en SQL*Plus pour vérifier que les trois comptes refusent CREATE TABLE.

Les comptes applicatifs n’ont aucun privilège système `CREATE`. Le compte vente reçoit uniquement INSERT sur commandes/lignes/réservations et UPDATE de la colonne TOTAL; le compte gestion modifie commandes/réservations et appelle les packages du catalogue. Les tables AUDIT_* ne sont jamais directement accordées aux applications.

`07_test_all.sql` utilise un bloc de transaction et termine par ROLLBACK. Il vérifie les procédures, les calculs, plusieurs curseurs, les valeurs :OLD/:NEW via les audits et le refus de supprimer un plat présent dans une commande.

Le schema contient quatre tables d'audit. TRG_SCHEMA_DDL_AUDIT enregistre les DDL du proprietaire dans AUDIT_DDL (evenement, objet, utilisateur et horodatage). Les comptes applicatifs ne peuvent pas executer de DDL et n'ont aucun acces aux tables d'audit. Le rapport est dans docs/RAPPORT_ORACLE.md.
