-- ============================================================
-- UniRide - Module Gestion offre et fidélité
-- phpMyAdmin > onglet "Importer" (ou "SQL") > exécuter ce fichier UNE SEULE FOIS
-- ============================================================
CREATE DATABASE IF NOT EXISTS uniride CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE uniride;

-- ------------------------------------------------------------
-- PARTIE 1 : STRUCTURE
-- ------------------------------------------------------------

-- Table utilisateur minimale (créée seulement si elle n'existe pas déjà).
-- Si tu as déjà la vraie table AppUser de l'équipe dans cette base, elle est conservée.
CREATE TABLE IF NOT EXISTS AppUser (
  idUser INT AUTO_INCREMENT PRIMARY KEY,
  nom    VARCHAR(50)  NOT NULL,
  prenom VARCHAR(50)  NOT NULL,
  email  VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS offre (
  idOffre         INT AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(30)  NOT NULL UNIQUE,
  description     VARCHAR(150) NOT NULL DEFAULT '',
  pourcentage     INT          NOT NULL,
  dateExpiration  DATE         NOT NULL,
  maxUtilisations INT          NULL,                       -- NULL = illimité
  statut          ENUM('ACTIF','DESACTIVE') NOT NULL DEFAULT 'ACTIF'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fidelite_compte (
  idUser INT PRIMARY KEY,
  points INT NOT NULL DEFAULT 0,
  niveau ENUM('BRONZE','ARGENT','OR') NOT NULL DEFAULT 'BRONZE',
  CONSTRAINT fk_fid_user FOREIGN KEY (idUser) REFERENCES AppUser(idUser) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fidelite_historique (
  idHistorique   INT AUTO_INCREMENT PRIMARY KEY,
  idUser         INT          NOT NULL,
  libelle        VARCHAR(150) NOT NULL,
  points         INT          NOT NULL DEFAULT 0,
  dateHistorique TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_user FOREIGN KEY (idUser) REFERENCES AppUser(idUser) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS offre_utilisation (
  idUtilisation   INT AUTO_INCREMENT PRIMARY KEY,
  idOffre         INT       NOT NULL,
  idUser          INT       NOT NULL,
  dateUtilisation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_offre_user (idOffre, idUser),              -- 1 utilisation par utilisateur
  CONSTRAINT fk_use_offre FOREIGN KEY (idOffre) REFERENCES offre(idOffre) ON DELETE CASCADE,
  CONSTRAINT fk_use_user  FOREIGN KEY (idUser)  REFERENCES AppUser(idUser) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PARTIE 2 : DONNÉES DE TEST
-- (si tu as déjà la vraie table AppUser avec d'autres colonnes, n'exécute pas
--  les utilisateurs ci-dessous : ajoute seulement les offres)
-- ------------------------------------------------------------
INSERT IGNORE INTO offre (code, description, pourcentage, dateExpiration, maxUtilisations, statut) VALUES
('UNI10',     'Réduction étudiants',          10, '2026-12-31', 200,  'ACTIF'),
('RENTREE20', 'Offre rentrée universitaire',  20, '2026-11-30', 100,  'ACTIF'),
('BIENVENUE', 'Première réservation',         15, '2027-06-30', NULL, 'ACTIF'),
('ETE15',     'Offre d''été',                 15, '2026-09-01', 50,   'ACTIF');

INSERT IGNORE INTO AppUser (idUser, nom, prenom, email) VALUES
(1, 'UniRide',  'Admin',    'admin@uniride.tn'),
(2, 'Trabelsi', 'Mohamed',  'mohamed@uniride.tn'),
(3, 'Gharbi',   'Yasmine',  'yasmine@uniride.tn'),
(4, 'Khelifi',  'Amine',    'amine@uniride.tn'),
(5, 'Mansouri', 'Lina',     'lina@uniride.tn');

INSERT IGNORE INTO fidelite_compte (idUser, points, niveau) VALUES
(2, 340, 'OR'), (3, 180, 'ARGENT'), (4, 60, 'BRONZE'), (5, 20, 'BRONZE');

INSERT INTO fidelite_historique (idUser, libelle, points) VALUES
(2, 'Points cumulés',            340),
(3, 'Points de départ',          150),
(3, 'Trajet Tunis → Sousse',      10),
(3, 'Trajet Ariana → Campus',     10),
(3, 'Trajet Campus → Ben Arous',  10),
(4, 'Points cumulés',             60),
(5, 'Points cumulés',             20);
