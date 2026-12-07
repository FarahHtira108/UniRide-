
<?php

class MatchingService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Normaliser un texte pour faciliter la comparaison.
     * Exemple : "Tunis" et "tunis" deviennent identiques.
     */
    private function normaliser(string $texte): string
    {
        $texte = mb_strtolower(trim($texte), 'UTF-8');

        if (function_exists('iconv')) {
            $converti = iconv(
                'UTF-8',
                'ASCII//TRANSLIT//IGNORE',
                $texte
            );

            if ($converti !== false) {
                $texte = $converti;
            }
        }

        $texte = preg_replace('/[^a-z0-9 ]/', ' ', $texte);
        $texte = preg_replace('/\s+/', ' ', $texte);

        return trim($texte);
    }

    /**
     * Calculer la similarité entre deux lieux.
     * Résultat entre 0 et 100.
     */
    private function similarite(string $a, string $b): float
    {
        $a = $this->normaliser($a);
        $b = $this->normaliser($b);

        if ($a === '' || $b === '') {
            return 0;
        }

        if ($a === $b) {
            return 100;
        }

        similar_text($a, $b, $pourcentage);

        return round($pourcentage, 2);
    }

    /**
     * Recommander les trajets les plus compatibles.
     */
    public function recommander(array $criteres): array
    {
        $depart = trim($criteres['depart'] ?? '');
        $arrivee = trim($criteres['arrivee'] ?? '');
        $date = trim($criteres['dateDepart'] ?? '');

        $idUser = (int) ($criteres['idUser'] ?? 0);
        $nbPlaces = max(1, (int) ($criteres['nbPlaces'] ?? 1));

        // Vérification des critères
        if (
            $depart === '' ||
            $arrivee === '' ||
            $date === '' ||
            $idUser <= 0
        ) {
            return [];
        }

        // Vérification du format de date
        $dateRecherche = DateTime::createFromFormat('!Y-m-d', $date);

        if (
            !$dateRecherche ||
            $dateRecherche->format('Y-m-d') !== $date
        ) {
            return [];
        }

        // Éviter les dates passées
        $aujourdHui = new DateTime('today');

        if ($dateRecherche < $aujourdHui) {
            return [];
        }

        // Récupérer les trajets disponibles
        $sql = "
            SELECT
                t.*,
                u.nom,
                u.prenom,
                u.telephone,
                v.marque,
                v.modele,
                v.nbPlaces AS capaciteVehicule

            FROM trip t

            INNER JOIN appuser u
                ON t.idUser = u.idUser

            INNER JOIN vehicule v
                ON t.idVehicule = v.idVehicule

            WHERE t.statut = 'en_ligne'

              AND t.nbPlacesDisponibles >= :nbPlaces

              AND t.dateDepart >= CURDATE()

              AND t.dateDepart BETWEEN
                  DATE_SUB(:dateDebut, INTERVAL 3 DAY)
                  AND DATE_ADD(:dateFin, INTERVAL 3 DAY)

              AND t.idUser <> :idUser

            ORDER BY t.dateDepart ASC
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':nbPlaces' => $nbPlaces,
            ':dateDebut' => $date,
            ':dateFin' => $date,
            ':idUser' => $idUser
        ]);

        $trajets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calcul du score de compatibilité
        foreach ($trajets as &$trajet) {

            // Départ : 35 points maximum
            $similariteDepart = $this->similarite(
                $depart,
                $trajet['lieuDepart']
            );

            $scoreDepart = $similariteDepart * 0.35;

            // Arrivée : 35 points maximum
            $similariteArrivee = $this->similarite(
                $arrivee,
                $trajet['lieuArrivee']
            );

            $scoreArrivee = $similariteArrivee * 0.35;

            // Date : 20 points maximum
            $dateTrajet = new DateTime($trajet['dateDepart']);

            $difference = abs(
                (int) $dateRecherche->diff($dateTrajet)->format('%r%a')
            );

            if ($difference === 0) {
                $scoreDate = 20;
            } elseif ($difference === 1) {
                $scoreDate = 12;
            } else {
                $scoreDate = 5;
            }

            // Places disponibles : 10 points
            $scorePlaces = 10;

            // Score final sur 100
            $scoreTotal = round(
                $scoreDepart +
                $scoreArrivee +
                $scoreDate +
                $scorePlaces
            );

            $trajet['scoreCompatibilite'] = min(100, $scoreTotal);

            // Détail du score pour l'affichage
            $trajet['detailsCompatibilite'] = [
                'depart' => round($scoreDepart),
                'arrivee' => round($scoreArrivee),
                'date' => $scoreDate,
                'places' => $scorePlaces
            ];
        }

        unset($trajet);

        // Trier les trajets du meilleur score au moins bon
        usort($trajets, function ($a, $b) {
            return $b['scoreCompatibilite']
                <=> $a['scoreCompatibilite'];
        });

        return $trajets;
    }
}
