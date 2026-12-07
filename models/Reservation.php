
<?php

class Reservation extends Model
{
    public function reserver(int $idUser, int $idTrip, int $nbPlaces): bool
    {
        if ($nbPlaces < 1) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            // Vérifier le trajet et verrouiller sa ligne
            $sql = "SELECT idUser, nbPlacesDisponibles, dateDepart, statut
                    FROM trip
                    WHERE idTrip = :idTrip
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);
            $stmt->execute(['idTrip' => $idTrip]);
            $trip = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$trip ||
                $trip['statut'] !== 'en_ligne' ||
                $trip['dateDepart'] < date('Y-m-d') ||
                (int)$trip['idUser'] === $idUser ||
                (int)$trip['nbPlacesDisponibles'] < $nbPlaces
            ) {
                $this->db->rollBack();
                return false;
            }

            // Vérifier une réservation existante
            $sql = "SELECT idReservation
                    FROM reservation
                    WHERE idUser = :idUser
                    AND idTrip = :idTrip
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'idUser' => $idUser,
                'idTrip' => $idTrip
            ]);

            if ($stmt->fetch()) {
                $this->db->rollBack();
                return false;
            }

            // Ajouter la réservation
            $sql = "INSERT INTO reservation
                    (idUser, idTrip, dateReservation, nbPlaces, statut)
                    VALUES (:idUser, :idTrip, CURDATE(), :nbPlaces, 'en_attente')";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'idUser' => $idUser,
                'idTrip' => $idTrip,
                'nbPlaces' => $nbPlaces
            ]);

            // Déduire les places réservées
            $sql = "UPDATE trip
                    SET nbPlacesDisponibles = nbPlacesDisponibles - :nbPlaces
                    WHERE idTrip = :idTrip";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'nbPlaces' => $nbPlaces,
                'idTrip' => $idTrip
            ]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
