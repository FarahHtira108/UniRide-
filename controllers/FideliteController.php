<?php
/**
 * controllers/FideliteController.php
 * TOUTE la logique de la fidélité : comptes, points, niveaux, historique.
 * Règle : 10 points par trajet terminé. Bronze 0-99 / Argent 100-299 / Or 300+
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/FideliteCompteModel.php';
require_once __DIR__ . '/../models/FideliteHistoriqueModel.php';
require_once __DIR__ . '/AuthGuard.php';

class FideliteController
{
    public const POINTS_PAR_TRAJET = 10;
    public const SEUIL_ARGENT = 100;
    public const SEUIL_OR = 300;

    // Nom de la table utilisateur (diagramme de classes : AppUser). À adapter si besoin.
    private const USER_TABLE = 'AppUser';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // NIVEAUX
    // ==============================================================
    public static function calculerNiveau(int $points): string
    {
        if ($points >= self::SEUIL_OR) {
            return 'OR';
        }
        if ($points >= self::SEUIL_ARGENT) {
            return 'ARGENT';
        }
        return 'BRONZE';
    }

    /** Calcule progression (%), points restants et prochain niveau pour l'affichage. */
    private function enrichir(FideliteCompteModel $c): FideliteCompteModel
    {
        $p = $c->getPoints();
        switch ($c->getNiveau()) {
            case 'OR':
                $c->setProgression(100);
                $c->setPointsRestants(0);
                $c->setProchainNiveau('');
                break;
            case 'ARGENT':
                $c->setProgression((int) round(($p - self::SEUIL_ARGENT) / (self::SEUIL_OR - self::SEUIL_ARGENT) * 100));
                $c->setPointsRestants(self::SEUIL_OR - $p);
                $c->setProchainNiveau('OR');
                break;
            default:
                $c->setProgression((int) round($p / self::SEUIL_ARGENT * 100));
                $c->setPointsRestants(self::SEUIL_ARGENT - $p);
                $c->setProchainNiveau('ARGENT');
        }
        return $c;
    }

    /** Compte -> tableau (réponse JSON envoyée aux vues HTML) */
    public static function compteToArray(FideliteCompteModel $c): array
    {
        return [
            'idUser'         => $c->getIdUser(),
            'nom'            => $c->getNom(),
            'prenom'         => $c->getPrenom(),
            'email'          => $c->getEmail(),
            'points'         => $c->getPoints(),
            'niveau'         => $c->getNiveau(),
            'progression'    => $c->getProgression(),
            'pointsRestants' => $c->getPointsRestants(),
            'prochainNiveau' => $c->getProchainNiveau(),
        ];
    }

    public static function historiqueToArray(FideliteHistoriqueModel $h): array
    {
        return [
            'libelle' => $h->getLibelle(),
            'points'  => $h->getPoints(),
            'date'    => $h->getDateHistorique(),
        ];
    }

    // ==============================================================
    // LECTURE (requêtes préparées)
    // ==============================================================
    /** @return FideliteCompteModel[] (backoffice) */
    public function getAllComptes(): array
    {
        $sql = 'SELECT f.*, u.nom, u.prenom, u.email
                FROM fidelite_compte f
                JOIN ' . self::USER_TABLE . ' u ON u.idUser = f.idUser
                ORDER BY f.points DESC, f.idUser ASC';
        $rows = $this->db->query($sql)->fetchAll();
        return array_map(fn(array $r) => $this->enrichir(FideliteCompteModel::fromArray($r)), $rows);
    }

    /** Compte de l'utilisateur (créé automatiquement s'il n'existe pas encore). */
    public function getOuCreerCompte(int $idUser): FideliteCompteModel
    {
        $this->db->prepare('INSERT IGNORE INTO fidelite_compte (idUser) VALUES (:id)')->execute(['id' => $idUser]);

        $stmt = $this->db->prepare('SELECT * FROM fidelite_compte WHERE idUser = :id LIMIT 1');
        $stmt->execute(['id' => $idUser]);
        $row = $stmt->fetch();

        $compte = $row ? FideliteCompteModel::fromArray($row) : new FideliteCompteModel();
        return $this->enrichir($compte);
    }

    /** @return FideliteHistoriqueModel[] */
    public function getHistorique(int $idUser, int $limit = 8): array
    {
        $stmt = $this->db->prepare('SELECT * FROM fidelite_historique WHERE idUser = :id ORDER BY idHistorique DESC LIMIT :lim');
        $stmt->bindValue(':id', $idUser, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map(fn(array $r) => FideliteHistoriqueModel::fromArray($r), $stmt->fetchAll());
    }

    // ---------------- Statistiques ----------------
    public function countComptes(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM fidelite_compte')->fetchColumn();
    }

    public function sumPointsDistribues(): int
    {
        return (int) $this->db->query('SELECT COALESCE(SUM(points), 0) FROM fidelite_historique WHERE points > 0')->fetchColumn();
    }

    // ==============================================================
    // POINTS
    // ==============================================================
    /**
     * Ajoute (ou retire si négatif) des points, recalcule le niveau et écrit l'historique.
     * Le solde ne peut jamais descendre sous 0.
     */
    public function ajouterPoints(int $idUser, int $delta, string $libelle): bool
    {
        try {
            $this->db->beginTransaction();

            $this->db->prepare('INSERT IGNORE INTO fidelite_compte (idUser) VALUES (:id)')->execute(['id' => $idUser]);

            $stmt = $this->db->prepare('SELECT points FROM fidelite_compte WHERE idUser = :id FOR UPDATE');
            $stmt->execute(['id' => $idUser]);
            $actuel = $stmt->fetchColumn();
            if ($actuel === false) {          // utilisateur inexistant (clé étrangère)
                $this->db->rollBack();
                return false;
            }

            $nouveau = max(0, (int) $actuel + $delta);
            $reel    = $nouveau - (int) $actuel;

            $this->db->prepare('UPDATE fidelite_compte SET points = :p, niveau = :n WHERE idUser = :id')
                     ->execute(['p' => $nouveau, 'n' => self::calculerNiveau($nouveau), 'id' => $idUser]);

            if ($reel !== 0) {
                $this->db->prepare('INSERT INTO fidelite_historique (idUser, libelle, points) VALUES (:id, :l, :p)')
                         ->execute(['id' => $idUser, 'l' => $libelle, 'p' => $reel]);
            }

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    /**
     * HOOK pour le module Trajet : à appeler quand un trajet passe à "terminé".
     * Exemple : $fidelite->ajouterPointsTrajet($idPassager, 'Trajet Tunis → Sousse');
     */
    public function ajouterPointsTrajet(int $idUser, string $libelleTrajet): bool
    {
        return $this->ajouterPoints($idUser, self::POINTS_PAR_TRAJET, $libelleTrajet);
    }

    /** Ajustement manuel par l'administrateur. Retourne les erreurs (vide = succès). */
    public function ajuster(array $post): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $idUser = (int) ($post['idUser'] ?? 0);
        $delta  = filter_var($post['delta'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => -10000, 'max_range' => 10000]]);

        if ($idUser <= 0) {
            return ["Utilisateur invalide."];
        }
        if ($delta === false || $delta === 0) {
            return ["Saisissez un nombre de points non nul (ex : 50 ou -20)."];
        }
        if (!$this->ajouterPoints($idUser, $delta, 'Ajustement administrateur')) {
            return ["Impossible d'ajuster les points de cet utilisateur."];
        }
        return [];
    }
}
