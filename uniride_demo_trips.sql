-- Données de test (facultatif), rattachées au compte admin@uniride.tn
USE uniride;
SET @u = (SELECT idUser FROM appuser WHERE email = 'admin@uniride.tn' LIMIT 1);
INSERT INTO trip (idUser, lieuDepart, lieuArrivee, dateDepart, prix, nbPlacesDisponibles, description, statut) VALUES
 (@u, 'Tunis',    'ESPRIT', DATE_ADD(NOW(), INTERVAL 1 DAY), 5,   3, 'Voiture climatisée, départ à l''heure.', 'en_ligne'),
 (@u, 'La Marsa', 'ESPRIT', DATE_ADD(NOW(), INTERVAL 2 DAY), 4.5, 2, 'Pas de gros bagages.',                   'en_ligne'),
 (@u, 'Ariana',   'ESPRIT', DATE_ADD(NOW(), INTERVAL 3 DAY), 3,   1, 'Trajet confortable.',                    'en_ligne');
INSERT INTO tripstop (idTrip, lieuStop, heurePassage, ordreStop)
 SELECT idTrip, 'Lac 2', '07:45:00', 1 FROM trip WHERE lieuDepart = 'La Marsa' AND idUser = @u LIMIT 1;
