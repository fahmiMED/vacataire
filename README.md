# Gestion des enseignants vacataires

Plateforme Laravel 12 pour gérer les enseignants vacataires de l'Académie Arabe des Sciences Bancaires et Financières – Djibouti.
Interface en **français, arabe (de droite à gauche) et anglais**, avec une aide intégrée à chaque écran et un guide pas à pas.

## Fonctionnalités

| Domaine | Ce que fait la plateforme |
|---|---|
| Structure académique | Années universitaires (S1/S2 créés automatiquement), départements, filières, groupes (création en série : « 6 groupes de L1 Comptabilité » en un clic ; copie des groupes d'une année sur l'autre), matières par niveau et semestre |
| Vacataires | Fiche complète (identité, diplômes, coordonnées bancaires, taux horaire), rattachement à **plusieurs départements**, statut actif / inactif / exclu |
| Attributions | Un vacataire + un groupe + une matière + un semestre. Contrôles automatiques : **3 groupes maximum par semestre**, pas deux enseignants sur le même cours, cohérence groupe / matière / semestre |
| Dérogations | Si aucun enseignant qualifié n'est disponible, la limite peut être augmentée pour un vacataire et une année, **avec justification et traçabilité** (qui, quand) |
| Erreurs / fautes | Historique des incidents ; une faute « bloquante » empêche la reconduction automatique |
| Reconduction | Assistant en 2 étapes : S1 → S2 de la même année (mêmes groupes, matière « suite ») ou année → année suivante (groupes homologues, même matière). Les vacataires fautifs ou exclus sont décochés |
| Couverture | Matrice groupes × matières : les cours vacants apparaissent en rouge, un clic pour attribuer |
| Contrats | Génération à partir des attributions confirmées (un par vacataire et par semestre, ou tous en un clic), numérotation automatique, impression / PDF en FR, AR ou EN, statut signé + scan joint, **archives consultables** (contenu figé à l'émission) |
| Comptes | Administrateur, gestionnaire, lecteur (lecture seule) |

## Installation

Prérequis : PHP 8.2+ (testé pour 8.2.12, ex. XAMPP), Composer, extensions `pdo_sqlite` (ou `pdo_mysql`), `mbstring`, `xml`, `fileinfo`.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # base SQLite par défaut
php artisan migrate --seed          # crée le compte administrateur
php artisan serve                   # http://localhost:8000
```

Données de démonstration (fictives) : `php artisan db:seed --class=DemoSeeder`
(3 départements, 4 filières dont Comptabilité avec 6 groupes en L1/L2/L3 + Master, 16 vacataires, l'année 2025-2026 complète avec contrats signés et 2026-2027 S1 reconduite).

### Comptes

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@vacataires.local | Admin@2026 |
| Gestionnaire (démo) | gestion@vacataires.local | Gestion@2026 |
| Lecteur (démo) | lecture@vacataires.local | Lecture@2026 |

**Changez ces mots de passe dès la mise en production** (menu Administration → Utilisateurs).

### MySQL / MariaDB

Dans `.env` :

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vacataires
DB_USERNAME=...
DB_PASSWORD=...
```

puis `php artisan migrate --seed`.

### Production

```bash
composer install --no-dev --optimize-autoloader
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Mettez `APP_ENV=production` et `APP_DEBUG=false`. Le dossier `public/` est la racine web. `storage/` et `public/uploads/` doivent être accessibles en écriture.

## Logo

Le logo officiel n'est pas inclus (le site de l'Académie n'était pas accessible depuis l'environnement de développement). Un logo provisoire neutre est affiché.
Pour mettre le vrai logo : **Administration → Paramètres → Logo** (PNG, JPG ou SVG). Il apparaît dans l'en-tête, sur la page de connexion et sur les contrats.

Le logo de l'Académie est visible sur son site officiel : https://www.aambfs.edu.eg/ (branche Djibouti : https://www.aambfs.edu.eg/djibouti-branch/).

## Utilisation (résumé)

Le menu latéral est numéroté dans l'ordre de travail, et le **Guide pas à pas** explique chaque étape :

1. Paramètres (nom de l'établissement en 3 langues, logo, limite de groupes, taux horaire, signataire)
2. Année universitaire et semestres → définir le semestre en cours
3. Départements
4. Filières
5. Groupes (création en série)
6. Matières (+ « matière suite » au S2 pour la reconduction)
7. Vacataires
8. Attributions → confirmer
9. Contrats → imprimer → marquer signé

Au semestre suivant : **Reconduction** → choisir le semestre source et le semestre cible → vérifier → valider.

## Règles métier (où les modifier)

- Limite de groupes par défaut : Paramètres (`default_max_groups`, 3). La limite s'applique à des **groupes distincts par semestre** : un vacataire qui enseigne deux matières au même groupe compte pour 1 groupe.
- Logique de limite : `app/Services/GroupLimitService.php`
- Reconduction : `app/Services/RenewalService.php`
- Contrats (numérotation, contenu figé) : `app/Services/ContractService.php` ; modèle imprimable : `resources/views/contracts/print.blade.php` ; texte des articles : clé `contract_doc` dans `lang/{fr,ar,en}/app.php`

## Traductions

Tous les textes sont dans `lang/fr/app.php`, `lang/ar/app.php` et `lang/en/app.php` (mêmes clés ; un test vérifie qu'aucune clé ne manque). Les noms des départements, filières et matières se saisissent dans les 3 langues ; à défaut, le français est affiché.

## Tests

```bash
php vendor/bin/phpunit
```

22 tests couvrent la limite de 3 groupes, les dérogations, les conflits d'attribution, la reconduction (S1→S2 et année suivante, faute bloquante), la génération et le gel des contrats, les droits du compte lecteur et les traductions.
