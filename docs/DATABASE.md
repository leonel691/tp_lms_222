# Schéma de la base de données `lms_db`

## Diagramme des relations

```
users ──┬── cours (enseignant_id)
        ├── inscriptions (etudiant_id)
        ├── modules (promoteur_id)
        ├── inscriptions_modules (etudiant_id)
        ├── tentatives (etudiant_id)
        ├── progression_lecons (etudiant_id)
        └── certificats (etudiant_id, promoteur_id)

cours ──┬── lecons
        ├── inscriptions
        └── module_cours

lecons ─── evaluations ──┬── questions ─── reponses
                         └── tentatives ─── reponses_etudiant

modules ──┬── module_cours
          ├── inscriptions_modules
          └── certificats
```

## Tables

### `users`
| Colonne | Type | Description |
|---------|------|-------------|
| id | INT UNSIGNED PK | Identifiant |
| nom, prenom | VARCHAR(100) | Identité |
| email | VARCHAR(255) UNIQUE | Connexion |
| password_hash | VARCHAR(255) | Bcrypt |
| role | ENUM | `enseignant`, `etudiant`, `promoteur` |
| actif | TINYINT(1) | Compte actif |
| created_at | DATETIME | Date création |

### `cours`
| Colonne | Type | Description |
|---------|------|-------------|
| id | INT UNSIGNED PK | |
| enseignant_id | FK → users | Propriétaire |
| titre | VARCHAR(255) | |
| description | TEXT | |
| image_couverture | VARCHAR(255) | Fichier dans `uploads/covers/` |
| statut | ENUM | `brouillon`, `publie`, `archive` |
| created_at, updated_at | DATETIME | |

### `lecons`
| Colonne | Type | Description |
|---------|------|-------------|
| id | INT UNSIGNED PK | |
| cours_id | FK → cours | |
| titre | VARCHAR(255) | |
| description | TEXT | |
| type_media | ENUM | `pdf`, `video` |
| fichier_url | VARCHAR(255) | Nom fichier dans `uploads/pdf/` ou `videos/` |
| ordre | INT | Ordre d'affichage |
| actif | TINYINT(1) | |

### `evaluations`
| Colonne | Type | Description |
|---------|------|-------------|
| id | INT UNSIGNED PK | |
| lecon_id | FK → lecons UNIQUE | Une évaluation par leçon |
| titre | VARCHAR(255) | |
| note_passage | TINYINT | % minimum (ex: 50) |
| tentatives_max | INT | 0 = illimité |

### `questions` / `reponses`
Structure QCM classique : chaque question a plusieurs réponses, une ou plusieurs marquées `est_correcte = 1`.

### `tentatives` / `reponses_etudiant`
Enregistre chaque passage de QCM : note, réussite, réponses choisies.

### `progression_lecons`
| statut | Signification |
|--------|---------------|
| non_commence | Jamais ouverte |
| en_cours | Vue mais QCM non réussi |
| complete | Leçon validée |

Contrainte UNIQUE `(etudiant_id, lecon_id)`.

### `inscriptions`
Lien étudiant ↔ cours avec statut `en_cours` ou `termine`.

### `modules` / `module_cours`
Un module regroupe plusieurs cours publiés (`module_cours.ordre`).

### `inscriptions_modules`
Inscription d'un étudiant à un module. Statuts : `en_cours`, `valide`, `echoue`.

### `certificats`
| Colonne | Type | Description |
|---------|------|-------------|
| code_unique | VARCHAR(32) UNIQUE | Format `XXXX-XXXX-XXXX-XXXX` |
| note_finale | DECIMAL(5,2) | Moyenne des QCM réussis du module |
| fichier_pdf | VARCHAR(255) NULL | Réservé pour génération PDF serveur |
| date_emission | DATETIME | |

Contrainte UNIQUE `(etudiant_id, module_id)` — un certificat par étudiant et module.

## Import

```bash
mysql -u root -p < database/lms_db.sql
```

Ou via phpMyAdmin : importer `database/lms_db.sql`.

## Données de démonstration

Trois comptes créés automatiquement (mot de passe : `Password123`) :

- `enseignant@learnhub.local`
- `etudiant@learnhub.local`
- `promoteur@learnhub.local`

## Calcul de la progression

```sql
-- Formule appliquée en PHP (includes/functions.php → calculerProgression)
progression_% = (COUNT(leçons complétées) / COUNT(leçons actives du cours)) × 100
```

Une leçon est **complétée** quand `progression_lecons.statut = 'complete'` (automatique après QCM réussi, ou manuel si pas de QCM).

## Index et intégrité

- Toutes les clés étrangères utilisent `ON DELETE CASCADE`
- Encodage : `utf8mb4_unicode_ci`
- Moteur : `InnoDB`
