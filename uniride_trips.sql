-- Module Trajets : tables Trip et TripStop (noms et attributs du diagramme de classes UniRide)
-- A exécuter après uniride_utilisateurs.sql (la base uniride doit exister)
USE uniride;

-- Nettoyage de l'ancienne version (tables trajet / arret) si elle avait été créée
DROP TABLE IF EXISTS arret;
DROP TABLE IF EXISTS trajet;

CREATE TABLE IF NOT EXISTS trip (
  idTrip              INT AUTO_INCREMENT PRIMARY KEY,
  idUser              INT NOT NULL,                 -- le conducteur (AppUser)
  idVehicle           INT NULL,                     -- Vehicle (module de Nour) : FK à ajouter quand la table vehicle existe
  lieuDepart          VARCHAR(100) NOT NULL,
  lieuArrivee         VARCHAR(100) NOT NULL,
  dateDepart          DATETIME NOT NULL,
  dateArrivee         DATETIME NULL,
  prix                DECIMAL(6,2) NOT NULL DEFAULT 0,
  nbPlacesDisponibles INT NOT NULL,
  description         TEXT,
  statut              VARCHAR(20) NOT NULL DEFAULT 'en_ligne',   -- 'en_ligne' ou 'annule'
  FOREIGN KEY (idUser) REFERENCES appuser(idUser) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS tripstop (
  idStop       INT AUTO_INCREMENT PRIMARY KEY,
  idTrip       INT NOT NULL,
  lieuStop     VARCHAR(100) NOT NULL,
  heurePassage TIME,
  ordreStop    INT NOT NULL,
  FOREIGN KEY (idTrip) REFERENCES trip(idTrip) ON DELETE CASCADE
);
