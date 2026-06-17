# Architecture du projet LearnHub LMS

## Vue d'ensemble

```
┌─────────────┐     AJAX (JSON)      ┌─────────────┐
│  Navigateur │ ◄──────────────────► │  api/*.php  │
│  HTML/CSS/JS│                      │  (PHP)      │
└─────────────┘                      └──────┬──────┘
                                            │
                                            ▼
                                     ┌─────────────┐
                                     │   MySQL     │
                                     │   lms_db    │
                                     └─────────────┘
```

- Les **pages PHP** (`enseignant/`, `etudiant/`, `promoteur/`) génèrent le HTML initial.
- Les **interactions dynamiques** passent par `assets/js/ajax.js` → `api/*.php`.
- Les **uploads** utilisent `XMLHttpRequest` (`assets/js/upload.js`) pour la barre de progression.

## Arborescence détaillée

```
lms_drmessi/
│
├── config/
│   ├── database.php      # Connexion PDO (singleton getDB)
│   ├── session.php       # Sessions sécurisées (httponly, samesite)
│   └── constants.php     # Chemins uploads, limites taille, BASE_URL
│
├── includes/
│   ├── auth.php          # requireAuth(), currentUser()
│   ├── functions.php     # url(), jsonResponse(), calculerProgression()
│   ├── header.php        # Sidebar + topbar (layout commun)
│   └── footer.php        # Scripts communs, toasts, modales
│
├── api/                  # Endpoints REST-like (action via GET/POST)
│   ├── auth.php          # login, register, check_session
│   ├── cours.php         # CRUD cours
│   ├── lecons.php        # CRUD leçons
│   ├── evaluations.php   # CRUD QCM
│   ├── tentatives.php    # Soumission et correction QCM
│   ├── progression.php   # Marquer leçon vue, progression %
│   ├── upload.php        # Upload PDF, vidéo, couverture
│   ├── inscriptions.php  # Inscription cours/module
│   ├── modules.php       # CRUD modules (promoteur)
│   └── certificats.php   # Émission et vérification certificats
│
├── enseignant/
│   ├── dashboard.php     # Stats + cours récents
│   ├── cours.php         # Liste des cours
│   ├── cours_form.php    # Édition cours + leçons
│   ├── lecon_form.php    # Ajout/édition leçon + upload
│   └── evaluation_form.php # Builder QCM
│
├── etudiant/
│   ├── dashboard.php     # Progression globale
│   ├── catalogue.php     # Cours et modules disponibles
│   ├── cours.php         # Détail cours + liste leçons
│   ├── lecon.php         # Lecteur PDF/vidéo
│   ├── evaluation.php    # Passer un QCM
│   ├── certificats.php   # Mes certificats
│   └── certificat.php    # Page imprimable (Ctrl+P → PDF)
│
├── promoteur/
│   ├── dashboard.php     # Stats modules
│   ├── modules.php       # Liste modules
│   ├── module_form.php   # Édition module + cours associés
│   ├── etudiants.php     # Suivi progression
│   └── certificats.php   # Émission certificats
│
├── assets/
│   ├── css/
│   │   ├── auth.css          # Pages login/register
│   │   ├── dashboard.css     # Layout principal (sidebar, cards, QCM…)
│   │   ├── cours.css         # Catalogue, formulaires cours
│   │   ├── lecon.css         # Lecteur leçon
│   │   ├── evaluation.css  # Page QCM
│   │   └── certificats.css   # Cartes certificats
│   └── js/
│       ├── ajax.js           # Wrapper fetch + BASE_URL
│       ├── auth.js           # Login/register
│       ├── cours.js          # Actions cours
│       ├── upload.js         # Upload avec progression
│       ├── evaluation.js     # Soumission QCM
│       ├── progression.js    # Suivi leçons
│       ├── certificats.js    # Émission (promoteur)
│       └── mes_certificats.js # Liste (étudiant)
│
├── uploads/              # Fichiers uploadés (non exécutables)
│   ├── pdf/
│   ├── videos/
│   ├── covers/
│   └── certificats/
│
└── database/
    └── lms_db.sql        # Schéma + données démo
```

## Fichiers supprimés / inutiles

| Fichier | Raison |
|---------|--------|
| `assets/css/main.css` | Vide, styles centralisés dans `dashboard.css` |
| `.htacces` | Fichier erroné (contenait du JS) → remplacé par `.htaccess` |

## Flux métier

### Progression étudiant (%)

```
Leçon sans QCM  → marquer_vue → statut "complete" → +1 leçon complétée
Leçon avec QCM  → marquer_vue → "en_cours" → QCM réussi → "complete"
Progression %   = (leçons complétées / total leçons) × 100
```

### Certificat

```
Étudiant inscrit au module
  → complète 100% de chaque cours du module
  → promoteur émet le certificat (code unique)
  → étudiant peut imprimer via etudiant/certificat.php
```

## Sécurité

- Mots de passe : `password_hash()` / `password_verify()` (bcrypt)
- Sessions : `httponly`, `samesite=Strict`, régénération d'ID
- SQL : requêtes préparées PDO exclusivement
- Uploads : validation MIME (`finfo`), noms aléatoires, `.htaccess` bloque PHP dans `uploads/`
- API : vérification `isAjax()` + `requireAuth(role)` par endpoint
- QCM étudiant : les bonnes réponses ne sont jamais envoyées au client

## Convention des endpoints API

Tous les endpoints répondent en JSON :

```json
{ "success": true, "data": { ... }, "message": "..." }
```

Paramètre `action` en GET ou POST selon l'endpoint. Voir les commentaires en tête de chaque fichier `api/*.php`.
