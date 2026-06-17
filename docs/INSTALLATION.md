# Installation sur XAMPP

Ce guide décrit l'installation complète de **LearnHub LMS** avec XAMPP (Apache + MySQL + PHP).

## Prérequis

- [XAMPP](https://www.apachefriends.org/) 8.x (PHP 8.0+ recommandé)
- Navigateur moderne (Chrome, Firefox, Edge)
- Extensions PHP activées : `pdo_mysql`, `fileinfo`, `mbstring`
- PHP **7.4+** (testé sur 7.4 et 8.x — pas de syntaxe PHP 8 exclusive)

## Étape 1 — Copier le projet

### Windows
```
C:\xampp\htdocs\lms_drmessi\
```

### Linux
```
/opt/lampp/htdocs/lms_drmessi/
```

Le dossier doit contenir `index.php`, `api/`, `config/`, etc.

## Étape 2 — Démarrer les services

1. Ouvrir le **XAMPP Control Panel**
2. Démarrer **Apache**
3. Démarrer **MySQL**

## Étape 3 — Créer la base de données

### Méthode A : phpMyAdmin (recommandée)

1. Aller sur `http://localhost/phpmyadmin`
2. Cliquer sur **Importer**
3. Choisir le fichier `database/lms_db.sql`
4. Cliquer sur **Exécuter**

### Méthode B : Ligne de commande

```bash
mysql -u root -p < database/lms_db.sql
```

Sous XAMPP Windows, le mot de passe `root` est souvent **vide** (laissez le champ vide).

## Étape 4 — Configuration PHP

Éditer `config/database.php` si nécessaire :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'lms_db');
define('DB_USER', 'root');
define('DB_PASS', '');   // Mot de passe MySQL XAMPP (vide par défaut)
```

### Limites d'upload (php.ini)

Pour uploader des vidéos (jusqu'à 200 Mo), modifier `php.ini` de XAMPP :

```ini
upload_max_filesize = 200M
post_max_size = 210M
max_execution_time = 300
```

Fichier typique : `C:\xampp\php\php.ini` — puis **redémarrer Apache**.

## Étape 5 — Permissions des dossiers uploads

Les dossiers suivants doivent être **inscriptibles** par Apache :

```
uploads/
uploads/pdf/
uploads/videos/
uploads/covers/
uploads/certificats/
```

Sous Linux :
```bash
chmod -R 775 uploads/
chown -R www-data:www-data uploads/   # ou daemon:daemon selon la config
```

## Étape 6 — Accéder à l'application

URL par défaut (projet dans `htdocs/lms_drmessi`) :

```
http://localhost/lms_drmessi/login.php
```

Le chemin de base est **détecté automatiquement** (`config/constants.php` → `BASE_URL`).

Si le projet est à la racine de `htdocs`, utilisez :
```
http://localhost/login.php
```

## Étape 7 — Premier test

1. Se connecter avec `enseignant@learnhub.local` / `Password123`
2. Créer un cours → ajouter une leçon (PDF ou vidéo) → créer un QCM
3. Publier le cours (statut **Publié**)
4. Se connecter en étudiant → s'inscrire au cours → suivre la leçon
5. Se connecter en promoteur → créer un module → y ajouter le cours

## Dépannage

| Problème | Solution |
|----------|----------|
| Page blanche | Activer `display_errors` dans `php.ini` ; vérifier les logs Apache |
| Erreur PDO / connexion BDD | Vérifier que MySQL tourne et que `lms_db` existe |
| CSS/JS ne chargent pas | Vérifier l'URL (doit inclure `/lms_drmessi` si en sous-dossier) |
| Upload échoue | Augmenter `upload_max_filesize` ; vérifier permissions `uploads/` |
| 403 sur API | Les appels doivent être AJAX (`X-Requested-With: XMLHttpRequest`) |
| Session perdue | Vérifier que les cookies ne sont pas bloqués |

## Tests automatisés

Après installation, depuis la racine du projet :

```bash
# Tests structure + syntaxe + pages HTTP (sans MySQL obligatoire)
php tests/run_all_tests.php

# Tests d'intégration par module (MySQL requis)
php tests/integration_modules.php
```

- Changer tous les mots de passe de démonstration
- Mettre `session.cookie_secure = 1` dans `config/session.php` (HTTPS)
- Ne pas exposer phpMyAdmin publiquement
- Utiliser un utilisateur MySQL dédié (pas `root`)
