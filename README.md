# LearnHub LMS

Plateforme de formation en ligne (Learning Management System) développée en **HTML, CSS, JavaScript, AJAX, PHP et MySQL** — sans framework.

## Fonctionnalités

| Rôle | Capacités |
|------|-----------|
| **Enseignant** | Créer des cours, ajouter des leçons (PDF/vidéo), créer des QCM après chaque leçon |
| **Étudiant** | Consulter le catalogue, suivre les leçons, passer les évaluations, voir sa progression en % |
| **Promoteur** | Créer des modules (regroupements de cours), suivre les étudiants, émettre des certificats |

## Démarrage rapide (XAMPP)

1. Copier le dossier `lms_drmessi` dans `C:\xampp\htdocs\` (Windows) ou `/opt/lampp/htdocs/` (Linux)
2. Démarrer **Apache** et **MySQL** depuis le panneau XAMPP
3. Importer `database/lms_db.sql` via phpMyAdmin (`http://localhost/phpmyadmin`)
4. Vérifier `config/database.php` (utilisateur `root`, mot de passe vide par défaut)
5. Ouvrir `http://localhost/lms_drmessi/login.php`

Voir [docs/INSTALLATION.md](docs/INSTALLATION.md) pour le guide détaillé.

## Comptes de démonstration

| Rôle | Email | Mot de passe |
|------|-------|--------------|
| Enseignant | `enseignant@learnhub.local` | `Password123` |
| Étudiant | `etudiant@learnhub.local` | `Password123` |
| Promoteur | `promoteur@learnhub.local` | `Password123` |

## Documentation

- [Installation XAMPP](docs/INSTALLATION.md)
- [Architecture du projet](docs/ARCHITECTURE.md)
- [Schéma de la base de données](docs/DATABASE.md)

## Stack technique

- **Frontend** : HTML5, CSS3 (design type Udemy/Classroom), JavaScript vanilla, Fetch/XHR (AJAX)
- **Backend** : PHP 8+ (PDO), sessions sécurisées, mots de passe bcrypt
- **Base de données** : MySQL (`lms_db`)
- **Sécurité** : requêtes préparées, validation MIME des uploads, `.htaccess` sur `uploads/`

## Structure du projet

```
lms_drmessi/
├── api/              # Endpoints AJAX (JSON)
├── assets/css/       # Feuilles de style
├── assets/js/        # Scripts JavaScript
├── config/           # BDD, sessions, constantes
├── database/         # Script SQL lms_db.sql
├── enseignant/       # Pages enseignant
├── etudiant/         # Pages étudiant
├── promoteur/        # Pages promoteur
├── includes/         # Header, footer, auth, fonctions
├── uploads/          # Fichiers uploadés (PDF, vidéos, couvertures)
├── index.php           # Redirection selon rôle
├── login.php
└── register.php
```

## Licence

Projet académique — INF222 / Dr Messi.
