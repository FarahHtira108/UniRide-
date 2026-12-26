-- ============================================================
-- UniRide - Module Gestion offre et fidélité
-- À exécuter dans phpMyAdmin (onglet SQL)
-- Hypothèse : ta table utilisateur s'appelle AppUser(idUser, nom, prenom, email)
-- Si le nom est différent, change-le ici ET dans FideliteController::USER_TABLE
-- ============================================================
CREATE DATABASE IF NOT EXISTS uniride CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE uniride;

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

-- Données de démonstration
INSERT INTO offre (code, description, pourcentage, dateExpiration, maxUtilisations, statut) VALUES
('UNI10',     'Réduction étudiants',          10, '2026-12-31', 200,  'ACTIF'),
('RENTREE20', 'Offre rentrée universitaire',  20, '2026-11-30', 100,  'ACTIF'),
('BIENVENUE', 'Première réservation',         15, '2027-06-30', NULL, 'ACTIF'),
('ETE15',     'Offre d''été',                 15, '2026-09-01', 50,   'ACTIF');
