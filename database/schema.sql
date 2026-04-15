-- ============================================================
-- TSUNDOKU TOULON — Schéma complet base de données
-- Charset : utf8mb4 (support japonais + français + emojis)
-- ============================================================

CREATE DATABASE IF NOT EXISTS tsundoku_toulon
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tsundoku_toulon;

-- ============================================================
-- TABLE : users (équipe / administrateurs uniquement)
-- NE PAS confondre avec les clients visiteurs
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(255) NOT NULL UNIQUE,
    nom        VARCHAR(100) NOT NULL,
    prenom     VARCHAR(100) NOT NULL,
    mdpasse    VARCHAR(255) NOT NULL,
    role       ENUM('admin', 'moderateur') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compte équipe par défaut
-- Email : admin@tsundoku.fr / Password : admin123
-- Pour regénérer le hash : aller sur setup.php
INSERT IGNORE INTO users (email, nom, prenom, mdpasse, role) VALUES
('admin@tsundoku.fr', 'Tsundoku', 'Equipe', '$2y$10$5M1WnFAOFgRyVe5RwLqm3.7h6aN2FNqT8Y9XpK4LGkVSMmQ9pPEJy', 'admin');

-- ============================================================
-- TABLE : clients (comptes visiteurs — créés en boutique)
-- ============================================================
CREATE TABLE IF NOT EXISTS clients (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nom              VARCHAR(100) NOT NULL,
    prenom           VARCHAR(100) NOT NULL,
    email            VARCHAR(255) NOT NULL UNIQUE,
    telephone        VARCHAR(20)  DEFAULT NULL,
    mdpasse          VARCHAR(255) DEFAULT NULL,       -- NULL jusqu'à activation
    token_activation VARCHAR(64)  DEFAULT NULL,       -- lien d'activation envoyé au client
    token_expiry     DATETIME     DEFAULT NULL,       -- expiration du token (72h)
    actif            TINYINT(1)   DEFAULT 0,          -- 0 = pas encore activé
    points_fidelite  INT          DEFAULT 0,          -- compteur carte fidélité
    created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : sorties (mangas à paraître)
-- ============================================================
CREATE TABLE IF NOT EXISTS sorties (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    titre        VARCHAR(255)   NOT NULL,
    auteur       VARCHAR(255)   NOT NULL,
    date_sortie  DATE           NOT NULL,
    image        VARCHAR(500)   DEFAULT NULL,
    description  TEXT           DEFAULT NULL,
    prix         DECIMAL(5,2)   DEFAULT NULL,
    created_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : articles (blog / actualités)
-- ============================================================
CREATE TABLE IF NOT EXISTS articles (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    titre            VARCHAR(255) NOT NULL,
    contenu          TEXT         NOT NULL,
    image            VARCHAR(500) DEFAULT NULL,
    auteur           VARCHAR(100) DEFAULT 'L\'équipe Tsundoku',
    date_publication DATE         NOT NULL,
    publie           TINYINT(1)   DEFAULT 0,
    created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : selection_equipe (coups de cœur)
-- ============================================================
CREATE TABLE IF NOT EXISTS selection_equipe (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    titre_manga  VARCHAR(255) NOT NULL,
    auteur       VARCHAR(255) NOT NULL,
    reviewer     VARCHAR(100) DEFAULT 'L\'équipe',
    note         TINYINT(1)   NOT NULL CHECK (note BETWEEN 1 AND 5),
    commentaire  TEXT         DEFAULT NULL,
    image        VARCHAR(500) DEFAULT NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : quiz
-- ============================================================
CREATE TABLE IF NOT EXISTS quiz (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    titre       VARCHAR(255) NOT NULL,
    description TEXT         DEFAULT NULL,
    actif       TINYINT(1)   DEFAULT 0,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_questions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz       INT          NOT NULL,
    question      TEXT         NOT NULL,
    reponse_a     VARCHAR(255) NOT NULL,
    reponse_b     VARCHAR(255) NOT NULL,
    reponse_c     VARCHAR(255) DEFAULT NULL,
    reponse_d     VARCHAR(255) DEFAULT NULL,
    bonne_reponse ENUM('A','B','C','D') NOT NULL,
    FOREIGN KEY (id_quiz) REFERENCES quiz(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_scores (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz         INT          NOT NULL,
    nom_utilisateur VARCHAR(100) NOT NULL,
    score           INT          NOT NULL DEFAULT 0,
    date_completion TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_quiz) REFERENCES quiz(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : avis_boutiques + avis_details (avis clients)
-- ============================================================
CREATE TABLE IF NOT EXISTS avis_boutiques (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    nom_boutique VARCHAR(255)   NOT NULL,
    note_globale DECIMAL(3,1)   DEFAULT 0.0,
    created_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS avis_details (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    id_boutique INT        NOT NULL,
    auteur      VARCHAR(100) NOT NULL,
    commentaire TEXT         NOT NULL,
    note        TINYINT(1)   NOT NULL CHECK (note BETWEEN 1 AND 5),
    date_avis   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_boutique) REFERENCES avis_boutiques(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : reservations (réservations manga des clients)
-- max 5 par client, max 100 simultanées au total
-- le client doit récupérer sous 7 jours
-- ============================================================
CREATE TABLE IF NOT EXISTS reservations (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    id_client        INT          NOT NULL,
    titre_manga      VARCHAR(255) NOT NULL,
    tome             VARCHAR(50)  DEFAULT NULL,
    auteur           VARCHAR(255) DEFAULT NULL,
    statut           ENUM('en_attente','prete','recuperee','annulee','expiree') DEFAULT 'en_attente',
    date_reservation TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    date_limite      DATE         NOT NULL,  -- date_reservation + 7 jours
    notes            TEXT         DEFAULT NULL,
    FOREIGN KEY (id_client) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : agenda (événements de la boutique)
-- ============================================================
CREATE TABLE IF NOT EXISTS agenda (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    titre           VARCHAR(255) NOT NULL,
    description     TEXT         DEFAULT NULL,
    date_evenement  DATETIME     NOT NULL,
    lieu            VARCHAR(255) DEFAULT 'Tsundoku Toulon — 20 Rue Pierre Semard, Toulon',
    image           VARCHAR(500) DEFAULT NULL,
    lien            VARCHAR(500) DEFAULT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : galerie (photos de la boutique)
-- ============================================================
CREATE TABLE IF NOT EXISTS galerie (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    url_image VARCHAR(500) NOT NULL,
    legende   VARCHAR(255) DEFAULT NULL,
    ordre     INT          DEFAULT 0,
    created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : instagram_posts (flux Instagram géré manuellement)
-- L'équipe colle l'URL de l'image + l'URL du post Instagram
-- ============================================================
CREATE TABLE IF NOT EXISTS instagram_posts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    url_image  VARCHAR(500) NOT NULL,
    url_post   VARCHAR(500) DEFAULT NULL,
    legende    VARCHAR(500) DEFAULT NULL,
    ordre      INT          DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE : contact_messages (messages du formulaire de contact)
-- ============================================================
CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    email      VARCHAR(255) NOT NULL,
    sujet      VARCHAR(255) DEFAULT NULL,
    message    TEXT         NOT NULL,
    lu         TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
