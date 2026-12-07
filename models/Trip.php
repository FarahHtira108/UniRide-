
<?php

// Chargement du service de matching intelligent
require_once __DIR__ . '/../services/MatchingService.php';

// Modèle des trajets UniRide
class Trip extends Model
{
    /**
     * Recherche classique des trajets
     */
    public function rechercher(array $f)
    {
        $sql = "SELECT t.idTrip, t.lieuDepart, t.lieuArrivee,
                       t.dateDepart, t.dateArrivee,
                       t.prix, t.nbPlacesDisponibles,
                       t.description, t.statut,
                       u.idUser,
                       CONCAT(u.prenom, ' ', u.nom) AS conducteur,
                       v.marque, v.modele
                FROM trip t
                JOIN appuser u ON u.idUser = t.idUser
                JOIN vehicule v ON v.idVehicule = t.idVehicule
                WHERE LOWER(t.statut) = 'en_ligne'
                  AND t.nbPlacesDisponibles > 0
                  AND t.dateDepart >= CURDATE()
                  AND LOWER(u.statut) = 'actif'";

        $p = [];

        if (($f['depart'] ?? '') !== '') {
            $sql .= " AND t.lieuDepart LIKE ?";
            $p[] = '%' . $f['depart'] . '%';
        }

        if (($f['arrivee'] ?? '') !== '') {
            $sql .= " AND t.lieuArrivee LIKE ?";
            $p[] = '%' . $f['arrivee'] . '%';
        }

        if (($f['date'] ?? '') !== '') {
            $sql .= " AND t.dateDepart = ?";
            $p[] = $f['date'];
        }

        if (($f['prixMax'] ?? '') !== '') {
            $sql .= " AND t.prix <= ?";
            $p[] = (float)$f['prixMax'];
        }

        $sql .= " ORDER BY t.dateDepart ASC, t.idTrip DESC";

        $s = $this->db->prepare($sql);
        $s->execute($p);

        return $s->fetchAll();
    }

    /**
     * Recherche intelligente des trajets
     * Utilise MatchingService.php
     */
    public function recommander(array $criteres): array
    {
        $matching = new MatchingService($this->db);

        return $matching->recommander($criteres);
    }

    /**
     * Trouver un trajet par son identifiant
     */
    public function trouver($id)
    {
        $s = $this->db->prepare("
            SELECT t.*,
                   u.nom, u.prenom, u.telephone, u.email,
                   v.marque, v.modele, v.couleur,
                   v.typeVehicule,
                   v.nbPlaces AS capacite
            FROM trip t
            JOIN appuser u ON u.idUser = t.idUser
            JOIN vehicule v ON v.idVehicule = t.idVehicule
            WHERE t.idTrip = ?
        ");

        $s->execute([(int)$id]);

        return $s->fetch();
    }

    /**
     * Récupérer les arrêts d'un trajet
     */
    public function arrets($idTrip)
    {
        $s = $this->db->prepare("
            SELECT idStop, lieuStop, heurePassage, ordreStop
            FROM tripstop
            WHERE idTrip = ?
            ORDER BY ordreStop
        ");

        $s->execute([(int)$idTrip]);

        return $s->fetchAll();
    }

    /**
     * Récupérer les véhicules d'un utilisateur
     */
    public function vehiculesUtilisateur($idUser)
    {
        $s = $this->db->prepare("
            SELECT idVehicule, marque, modele,
                   immatriculation, nbPlaces, typeVehicule
            FROM vehicule
            WHERE idUser = ?
            ORDER BY idVehicule DESC
        ");

        $s->execute([(int)$idUser]);

        return $s->fetchAll();
    }

    /**
     * Récupérer les trajets d'un utilisateur
     */
    public function mesTrajets($idUser)
    {
        $s = $this->db->prepare("
            SELECT t.*, v.marque, v.modele
            FROM trip t
            JOIN vehicule v ON v.idVehicule = t.idVehicule
            WHERE t.idUser = ?
            ORDER BY t.dateDepart DESC, t.idTrip DESC
        ");

        $s->execute([(int)$idUser]);

        return $s->fetchAll();
    }

    /**
     * Récupérer tous les trajets
     */
    public function tousLesTrajets()
    {
        return $this->db->query("
            SELECT t.*,
                   CONCAT(u.prenom, ' ', u.nom) AS conducteur,
                   v.marque, v.modele
            FROM trip t
            JOIN appuser u ON u.idUser = t.idUser
            JOIN vehicule v ON v.idVehicule = t.idVehicule
            ORDER BY t.dateDepart DESC, t.idTrip DESC
        ")->fetchAll();
    }

    /**
     * Ajouter ou modifier un trajet
     */
    public function enregistrer(array $d, $idUser, $idTrip = null)
    {
        $this->db->beginTransaction();

        try {

            if ($idTrip) {

                $s = $this->db->prepare("
                    UPDATE trip
                    SET idVehicule = ?,
                        lieuDepart = ?,
                        lieuArrivee = ?,
                        dateDepart = ?,
                        dateArrivee = ?,
                        prix = ?,
                        nbPlacesDisponibles = ?,
                        description = ?,
                        statut = ?
                    WHERE idTrip = ?
                ");

                $s->execute([
                    $d['idVehicule'],
                    $d['lieuDepart'],
                    $d['lieuArrivee'],
                    $d['dateDepart'],
                    $d['dateArrivee'],
                    $d['prix'],
                    $d['nbPlacesDisponibles'],
                    $d['description'],
                    $d['statut'],
                    $idTrip
                ]);

                $id = (int)$idTrip;

                $this->db->prepare("
                    DELETE FROM tripstop WHERE idTrip = ?
                ")->execute([$id]);

            } else {

                $s = $this->db->prepare("
                    INSERT INTO trip (
                        idUser,
                        idVehicule,
                        lieuDepart,
                        lieuArrivee,
                        dateDepart,
                        dateArrivee,
                        prix,
                        nbPlacesDisponibles,
                        description,
                        statut
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $s->execute([
                    $idUser,
                    $d['idVehicule'],
                    $d['lieuDepart'],
                    $d['lieuArrivee'],
                    $d['dateDepart'],
                    $d['dateArrivee'],
                    $d['prix'],
                    $d['nbPlacesDisponibles'],
                    $d['description'],
                    $d['statut']
                ]);

                $id = (int)$this->db->lastInsertId();
            }

            // Enregistrement des arrêts
            if (!empty($d['arrets'])) {

                $ins = $this->db->prepare("
                    INSERT INTO tripstop (
                        idTrip,
                        lieuStop,
                        heurePassage,
                        ordreStop
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $ordre = 1;

                foreach ($d['arrets'] as $arret) {

                    $lieu = trim($arret['lieu'] ?? '');

                    if ($lieu === '') {
                        continue;
                    }

                    $heure = trim($arret['heure'] ?? '');

                    if (!preg_match(
                        '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/',
                        $heure
                    )) {
                        $heure = '00:00:00';
                    }

                    if (strlen($heure) === 5) {
                        $heure .= ':00';
                    }

                    $ins->execute([
                        $id,
                        $lieu,
                        $heure,
                        $ordre++
                    ]);
                }
            }

            $this->db->commit();

            return $id;

        } catch (Throwable $e) {

            $this->db->rollBack();

            throw $e;
        }
    }

    /**
     * Supprimer un trajet
     */
    public function supprimer($id)
    {
        $this->db->beginTransaction();

        try {

            $this->db->prepare("
                DELETE FROM tripstop WHERE idTrip = ?
            ")->execute([(int)$id]);

            $this->db->prepare("
                DELETE FROM trip WHERE idTrip = ?
            ")->execute([(int)$id]);

            $this->db->commit();

        } catch (Throwable $e) {

            $this->db->rollBack();

            throw $e;
        }
    }

    /**
     * Vérifier qu'un véhicule appartient à un utilisateur
     */
    public function vehiculePourUtilisateur($idVehicule, $idUser)
    {
        $s = $this->db->prepare("
            SELECT *
            FROM vehicule
            WHERE idVehicule = ?
              AND idUser = ?
        ");

        $s->execute([
            (int)$idVehicule,
            (int)$idUser
        ]);

        return $s->fetch();
    }
}
