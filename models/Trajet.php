<?php
// Modèle Trajet : accès à la base (PDO) pour les tables trajet / arret
class Trajet extends Model {

    // Recherche publique : trajets en ligne, à venir, avec des places libres.
    // JOINTURE trajet -> appuser pour afficher le conducteur.
    public function rechercher(array $f) {
        $sql = "SELECT t.idTrajet, t.lieuDepart, t.lieuArrivee, t.dateDepart, t.prix, t.nbPlacesDisponibles,
                       CONCAT(u.prenom, ' ', LEFT(u.nom, 1), '.') AS conducteur
                FROM trajet t
                JOIN appuser u ON u.idUser = t.idUser
                WHERE t.statut = 'en_ligne' AND t.nbPlacesDisponibles > 0 AND t.dateDepart >= ?";
        $p = [date('Y-m-d H:i:s')];
        if ($f['depart'] !== '')  { $sql .= " AND t.lieuDepart LIKE ?";    $p[] = '%' . $f['depart'] . '%'; }
        if ($f['arrivee'] !== '') { $sql .= " AND t.lieuArrivee LIKE ?";   $p[] = '%' . $f['arrivee'] . '%'; }
        if ($f['date'] !== '')    { $sql .= " AND DATE(t.dateDepart) = ?"; $p[] = $f['date']; }
        if ($f['prixMax'] !== '') { $sql .= " AND t.prix <= ?";            $p[] = (float)$f['prixMax']; }
        $sql .= " ORDER BY t.dateDepart";
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return $s->fetchAll();
    }
}
