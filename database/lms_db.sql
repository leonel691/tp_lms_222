-- =============================================================================
-- LearnHub LMS — Schéma complet de la base de données
-- Base : lms_db
-- Moteur : MySQL 5.7+ / MariaDB 10.3+
-- =============================================================================

CREATE DATABASE IF NOT EXISTS lms_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE lms_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS reponses_etudiant;
DROP TABLE IF EXISTS tentatives;
DROP TABLE IF EXISTS reponses;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS evaluations;
DROP TABLE IF EXISTS progression_lecons;
DROP TABLE IF EXISTS lecons;
DROP TABLE IF EXISTS inscriptions;
DROP TABLE IF EXISTS certificats;
DROP TABLE IF EXISTS inscriptions_modules;
DROP TABLE IF EXISTS module_cours;
DROP TABLE IF EXISTS modules;
DROP TABLE IF EXISTS cours;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- Utilisateurs (enseignant | etudiant | promoteur)
-- -----------------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100)  NOT NULL,
    prenom        VARCHAR(100)  NOT NULL,
    email         VARCHAR(255)  NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('enseignant', 'etudiant', 'promoteur') NOT NULL,
    actif         TINYINT(1)    NOT NULL DEFAULT 1,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Cours (créés par les enseignants)
-- -----------------------------------------------------------------------------
CREATE TABLE cours (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enseignant_id    INT UNSIGNED NOT NULL,
    titre            VARCHAR(255) NOT NULL,
    description      TEXT,
    image_couverture VARCHAR(255) DEFAULT NULL,
    statut           ENUM('brouillon', 'publie', 'archive') NOT NULL DEFAULT 'brouillon',
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cours_enseignant FOREIGN KEY (enseignant_id)
        REFERENCES users(id) ON DELETE CASCADE,
    KEY idx_cours_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Leçons (PDF ou vidéo par cours)
-- -----------------------------------------------------------------------------
CREATE TABLE lecons (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cours_id    INT UNSIGNED NOT NULL,
    titre       VARCHAR(255) NOT NULL,
    description TEXT,
    type_media  ENUM('pdf', 'video') NOT NULL,
    fichier_url VARCHAR(255) NOT NULL,
    ordre       INT UNSIGNED NOT NULL DEFAULT 1,
    actif       TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lecons_cours FOREIGN KEY (cours_id)
        REFERENCES cours(id) ON DELETE CASCADE,
    KEY idx_lecons_cours_ordre (cours_id, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Évaluations QCM (une par leçon)
-- -----------------------------------------------------------------------------
CREATE TABLE evaluations (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lecon_id       INT UNSIGNED NOT NULL,
    titre          VARCHAR(255) NOT NULL,
    note_passage   TINYINT UNSIGNED NOT NULL DEFAULT 50,
    tentatives_max INT UNSIGNED NOT NULL DEFAULT 3,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_evaluations_lecon (lecon_id),
    CONSTRAINT fk_evaluations_lecon FOREIGN KEY (lecon_id)
        REFERENCES lecons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Questions du QCM
-- -----------------------------------------------------------------------------
CREATE TABLE questions (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evaluation_id  INT UNSIGNED NOT NULL,
    enonce         TEXT NOT NULL,
    points         TINYINT UNSIGNED NOT NULL DEFAULT 1,
    ordre          INT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_questions_evaluation FOREIGN KEY (evaluation_id)
        REFERENCES evaluations(id) ON DELETE CASCADE,
    KEY idx_questions_eval_ordre (evaluation_id, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Réponses possibles (choix QCM)
-- -----------------------------------------------------------------------------
CREATE TABLE reponses (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id  INT UNSIGNED NOT NULL,
    contenu      VARCHAR(500) NOT NULL,
    est_correcte TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_reponses_question FOREIGN KEY (question_id)
        REFERENCES questions(id) ON DELETE CASCADE,
    KEY idx_reponses_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Tentatives d'évaluation (étudiants)
-- -----------------------------------------------------------------------------
CREATE TABLE tentatives (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id      INT UNSIGNED NOT NULL,
    evaluation_id    INT UNSIGNED NOT NULL,
    note_obtenue     DECIMAL(8,2) NOT NULL DEFAULT 0,
    note_max         DECIMAL(8,2) NOT NULL DEFAULT 0,
    est_reussie      TINYINT(1) NOT NULL DEFAULT 0,
    numero_tentative INT UNSIGNED NOT NULL DEFAULT 1,
    date_tentative   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tentatives_etudiant FOREIGN KEY (etudiant_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tentatives_evaluation FOREIGN KEY (evaluation_id)
        REFERENCES evaluations(id) ON DELETE CASCADE,
    KEY idx_tentatives_etudiant_eval (etudiant_id, evaluation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Réponses choisies par l'étudiant lors d'une tentative
-- -----------------------------------------------------------------------------
CREATE TABLE reponses_etudiant (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tentative_id INT UNSIGNED NOT NULL,
    question_id  INT UNSIGNED NOT NULL,
    reponse_id   INT UNSIGNED NOT NULL,
    CONSTRAINT fk_re_etudiant_tentative FOREIGN KEY (tentative_id)
        REFERENCES tentatives(id) ON DELETE CASCADE,
    CONSTRAINT fk_re_etudiant_question FOREIGN KEY (question_id)
        REFERENCES questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_re_etudiant_reponse FOREIGN KEY (reponse_id)
        REFERENCES reponses(id) ON DELETE CASCADE,
    KEY idx_re_tentative (tentative_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Progression par leçon (non_commence | en_cours | complete)
-- -----------------------------------------------------------------------------
CREATE TABLE progression_lecons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id     INT UNSIGNED NOT NULL,
    lecon_id        INT UNSIGNED NOT NULL,
    statut          ENUM('non_commence', 'en_cours', 'complete') NOT NULL DEFAULT 'non_commence',
    date_debut      DATETIME DEFAULT NULL,
    date_completion DATETIME DEFAULT NULL,
    UNIQUE KEY uk_progression_etudiant_lecon (etudiant_id, lecon_id),
    CONSTRAINT fk_progression_etudiant FOREIGN KEY (etudiant_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_progression_lecon FOREIGN KEY (lecon_id)
        REFERENCES lecons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Inscriptions aux cours
-- -----------------------------------------------------------------------------
CREATE TABLE inscriptions (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id       INT UNSIGNED NOT NULL,
    cours_id          INT UNSIGNED NOT NULL,
    date_inscription  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut            ENUM('en_cours', 'termine') NOT NULL DEFAULT 'en_cours',
    UNIQUE KEY uk_inscriptions_etudiant_cours (etudiant_id, cours_id),
    CONSTRAINT fk_inscriptions_etudiant FOREIGN KEY (etudiant_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_inscriptions_cours FOREIGN KEY (cours_id)
        REFERENCES cours(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Modules (regroupements de cours — promoteur)
-- -----------------------------------------------------------------------------
CREATE TABLE modules (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    promoteur_id     INT UNSIGNED NOT NULL,
    titre            VARCHAR(255) NOT NULL,
    description      TEXT,
    image_couverture VARCHAR(255) DEFAULT NULL,
    actif            TINYINT(1) NOT NULL DEFAULT 1,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_modules_promoteur FOREIGN KEY (promoteur_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Association module ↔ cours
-- -----------------------------------------------------------------------------
CREATE TABLE module_cours (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    module_id  INT UNSIGNED NOT NULL,
    cours_id   INT UNSIGNED NOT NULL,
    ordre      INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY uk_module_cours (module_id, cours_id),
    CONSTRAINT fk_module_cours_module FOREIGN KEY (module_id)
        REFERENCES modules(id) ON DELETE CASCADE,
    CONSTRAINT fk_module_cours_cours FOREIGN KEY (cours_id)
        REFERENCES cours(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Inscriptions aux modules
-- -----------------------------------------------------------------------------
CREATE TABLE inscriptions_modules (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id      INT UNSIGNED NOT NULL,
    module_id        INT UNSIGNED NOT NULL,
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut           ENUM('en_cours', 'valide', 'echoue') NOT NULL DEFAULT 'en_cours',
    UNIQUE KEY uk_inscriptions_modules (etudiant_id, module_id),
    CONSTRAINT fk_insc_mod_etudiant FOREIGN KEY (etudiant_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_insc_mod_module FOREIGN KEY (module_id)
        REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Certificats émis par le promoteur
-- -----------------------------------------------------------------------------
CREATE TABLE certificats (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id   INT UNSIGNED NOT NULL,
    module_id     INT UNSIGNED NOT NULL,
    promoteur_id  INT UNSIGNED NOT NULL,
    code_unique   VARCHAR(32) NOT NULL,
    note_finale   DECIMAL(5,2) DEFAULT NULL,
    fichier_pdf   VARCHAR(255) DEFAULT NULL,
    date_emission DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_certificats_code (code_unique),
    UNIQUE KEY uk_certificats_etudiant_module (etudiant_id, module_id),
    CONSTRAINT fk_certificats_etudiant FOREIGN KEY (etudiant_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_certificats_module FOREIGN KEY (module_id)
        REFERENCES modules(id) ON DELETE CASCADE,
    CONSTRAINT fk_certificats_promoteur FOREIGN KEY (promoteur_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Données de démonstration
-- Mot de passe pour tous les comptes : Password123
-- =============================================================================

INSERT INTO users (nom, prenom, email, password_hash, role) VALUES
('Martin',  'Sophie',  'enseignant@learnhub.local', '$2y$12$Bf0IlvNargDALqJ1lYFriulHPrcvOlv54jPipsxYbY8l2ayxRoWVO', 'enseignant'),
('Dupont',  'Lucas',   'etudiant@learnhub.local',   '$2y$12$Bf0IlvNargDALqJ1lYFriulHPrcvOlv54jPipsxYbY8l2ayxRoWVO', 'etudiant'),
('Bernard', 'Camille', 'promoteur@learnhub.local',  '$2y$12$Bf0IlvNargDALqJ1lYFriulHPrcvOlv54jPipsxYbY8l2ayxRoWVO', 'promoteur');
