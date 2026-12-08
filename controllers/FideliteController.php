<?php
declare(strict_types=1);

/**
 * controllers/FideliteController.php
 * Logique fidélité et jointures sur `fidelitecompte`, `appuser`, `userrole`, `role`, `points_historique`, `offre_utilisation`.
 * Règle : 10 points par trajet terminé. Bronze 0-99 / Argent 100-299 / Or 300+.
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

    private const USER_TABLE = 'appuser';
    private const COMPTE_TABLE = 'fidelitecompte';
    private const HISTORIQUE_TABLE = 'points_historique';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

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

    public static function compteToArray(FideliteCompteModel $c): array
    {
        return [
            'idUser'            => $c->getIdUser(),
            'nom'               => $c->getNom(),
            'prenom'            => $c->getPrenom(),
            'email'             => $c->getEmail(),
            'telephone'         => $c->getTelephone(),
            'statut'            => $c->getStatutUser(),
            'roles'             => $c->getRoles(),
            'nbOffresUtilisees' => $c->getNbOffresUtilisees(),
            'points'            => $c->getPoints(),
            'niveau'            => $c->getNiveau(),
            'progression'       => $c->getProgression(),
            'pointsRestants'    => $c->getPointsRestants(),
            'prochainNiveau'    => $c->getProchainNiveau(),
        ];
    }

    public static function historiqueToArray(FideliteHistoriqueModel $h): array
    {
        return [
            'idHistorique' => $h->getIdHistorique(),
            'idUser'       => $h->getIdUser(),
            'nom'          => $h->getNom(),
            'prenom'       => $h->getPrenom(),
            'email'        => $h->getEmail(),
            'libelle'      => $h->getLibelle(),
            'points'       => $h->getPoints(),
            'date'         => $h->getDateOperation(),
        ];
    }

    public function getAllUsers(): array
    {
        $sql = 'SELECT u.idUser, u.nom, u.prenom, u.email, u.telephone, u.statut,
                       GROUP_CONCAT(r.nomRole ORDER BY r.idRole SEPARATOR \', \') AS roles,
                       MAX(CASE WHEN r.nomRole = \'Administrateur\' THEN 1 ELSE 0 END) AS isAdmin
                FROM ' . self::USER_TABLE . ' u
                LEFT JOIN userrole ur ON ur.idUser = u.idUser
                LEFT JOIN role r ON r.idRole = ur.idRole
                GROUP BY u.idUser, u.nom, u.prenom, u.email, u.telephone, u.statut
                ORDER BY isAdmin ASC, (u.statut = \'actif\') DESC, u.prenom ASC, u.nom ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getUserById(int $idUser): ?array
    {
        $sql = 'SELECT u.idUser, u.nom, u.prenom, u.email, u.telephone, u.statut,
                       GROUP_CONCAT(r.nomRole ORDER BY r.idRole SEPARATOR \', \') AS roles
                FROM ' . self::USER_TABLE . ' u
                LEFT JOIN userrole ur ON ur.idUser = u.idUser
                LEFT JOIN role r ON r.idRole = ur.idRole
                WHERE u.idUser = :id
                GROUP BY u.idUser, u.nom, u.prenom, u.email, u.telephone, u.statut
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idUser]);
        return $stmt->fetch() ?: null;
    }

    public function findDefaultUser(): ?array
    {
        $users = $this->getAllUsers();
        return $users[0] ?? null;
    }

    public function findDefaultAdmin(): ?array
    {
        $sql = 'SELECT u.idUser, u.nom, u.prenom, u.email
                FROM ' . self::USER_TABLE . ' u
                INNER JOIN userrole ur ON ur.idUser = u.idUser
                INNER JOIN role r ON r.idRole = ur.idRole
                WHERE r.nomRole = \'Administrateur\'
                ORDER BY u.idUser ASC
                LIMIT 1';
        $row = $this->db->query($sql)->fetch();
        return $row ?: $this->findDefaultUser();
    }

    /** @return FideliteCompteModel[] */
    public function getAllComptes(string $sort = 'points', string $dir = 'DESC'): array
    {
        $allowedSort = [
            'idUser'            => 'f.idUser',
            'nom'               => 'u.nom',
            'points'            => 'f.points',
            'niveau'            => "FIELD(f.niveau, 'BRONZE', 'ARGENT', 'OR')",
            'nbOffresUtilisees' => 'nbOffresUtilisees',
        ];
        $orderCol = $allowedSort[$sort] ?? 'f.points';
        $orderDir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';

        $sql = 'SELECT f.idUser, f.points, f.niveau,
                       u.nom, u.prenom, u.email, u.telephone, u.statut,
                       GROUP_CONCAT(DISTINCT r.nomRole ORDER BY r.idRole SEPARATOR \', \') AS roles,
                       (SELECT COUNT(*) FROM offre_utilisation ou WHERE ou.idUser = f.idUser) AS nbOffresUtilisees
                FROM ' . self::COMPTE_TABLE . ' f
                INNER JOIN ' . self::USER_TABLE . ' u ON u.idUser = f.idUser
                LEFT JOIN userrole ur ON ur.idUser = u.idUser
                LEFT JOIN role r ON r.idRole = ur.idRole
                GROUP BY f.idUser, f.points, f.niveau, u.nom, u.prenom, u.email, u.telephone, u.statut
                ORDER BY ' . $orderCol . ' ' . $orderDir . ', f.idUser ASC';
        $rows = $this->db->query($sql)->fetchAll();
        return array_map(fn(array $r) => $this->enrichir(FideliteCompteModel::fromArray($r)), $rows);
    }

    public function getOuCreerCompte(int $idUser): FideliteCompteModel
    {
        $this->db->prepare('INSERT IGNORE INTO ' . self::COMPTE_TABLE . ' (idUser) VALUES (:id)')->execute(['id' => $idUser]);

        $sql = 'SELECT f.idUser, f.points, f.niveau,
                       u.nom, u.prenom, u.email, u.telephone, u.statut,
                       (SELECT COUNT(*) FROM offre_utilisation ou WHERE ou.idUser = f.idUser) AS nbOffresUtilisees
                FROM ' . self::COMPTE_TABLE . ' f
                INNER JOIN ' . self::USER_TABLE . ' u ON u.idUser = f.idUser
                WHERE f.idUser = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idUser]);
        $row = $stmt->fetch();

        $compte = $row ? FideliteCompteModel::fromArray($row) : new FideliteCompteModel();
        return $this->enrichir($compte);
    }

    /** @return FideliteHistoriqueModel[] */
    public function getHistorique(int $idUser, int $limit = 12): array
    {
        $sql = 'SELECT h.*, u.nom, u.prenom, u.email
                FROM ' . self::HISTORIQUE_TABLE . ' h
                INNER JOIN ' . self::USER_TABLE . ' u ON u.idUser = h.idUser
                WHERE h.idUser = :id
                ORDER BY h.idHistorique DESC
                LIMIT :lim';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $idUser, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map(fn(array $r) => FideliteHistoriqueModel::fromArray($r), $stmt->fetchAll());
    }

    /** @return FideliteHistoriqueModel[] */
    public function getAllHistorique(int $limit = 40): array
    {
        $sql = 'SELECT h.*, u.nom, u.prenom, u.email
                FROM ' . self::HISTORIQUE_TABLE . ' h
                INNER JOIN ' . self::USER_TABLE . ' u ON u.idUser = h.idUser
                ORDER BY h.idHistorique DESC
                LIMIT :lim';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map(fn(array $r) => FideliteHistoriqueModel::fromArray($r), $stmt->fetchAll());
    }

    public function countComptes(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM ' . self::COMPTE_TABLE)->fetchColumn();
    }

    public function sumPointsDistribues(): int
    {
        return (int) $this->db->query('SELECT COALESCE(SUM(points), 0) FROM ' . self::HISTORIQUE_TABLE . ' WHERE points > 0')->fetchColumn();
    }

    public function getStatsAvancees(): array
    {
        $niveaux = ['BRONZE' => 0, 'ARGENT' => 0, 'OR' => 0];
        $rows = $this->db->query(
            'SELECT niveau, COUNT(*) AS nb FROM ' . self::COMPTE_TABLE . ' GROUP BY niveau'
        )->fetchAll();
        foreach ($rows as $r) {
            $niv = (string) ($r['niveau'] ?? '');
            if (isset($niveaux[$niv])) {
                $niveaux[$niv] = (int) $r['nb'];
            }
        }

        $agg = $this->db->query(
            'SELECT COUNT(*) AS totalComptes,
                    COALESCE(SUM(points), 0) AS totalPointsActuels,
                    COALESCE(ROUND(AVG(points), 1), 0) AS moyennePoints,
                    COALESCE(MAX(points), 0) AS maxPoints
             FROM ' . self::COMPTE_TABLE
        )->fetch() ?: [];

        return [
            'niveaux'            => $niveaux,
            'totalComptes'       => (int) ($agg['totalComptes'] ?? 0),
            'totalPointsActuels' => (int) ($agg['totalPointsActuels'] ?? 0),
            'moyennePoints'      => (float) ($agg['moyennePoints'] ?? 0),
            'maxPoints'          => (int) ($agg['maxPoints'] ?? 0),
        ];
    }

    public function ajouterPoints(int $idUser, int $delta, string $libelle): bool
    {
        try {
            $this->db->beginTransaction();

            $this->db->prepare('INSERT IGNORE INTO ' . self::COMPTE_TABLE . ' (idUser) VALUES (:id)')->execute(['id' => $idUser]);

            $stmt = $this->db->prepare('SELECT points FROM ' . self::COMPTE_TABLE . ' WHERE idUser = :id FOR UPDATE');
            $stmt->execute(['id' => $idUser]);
            $actuel = $stmt->fetchColumn();
            if ($actuel === false) {
                $this->db->rollBack();
                return false;
            }

            $nouveau = max(0, (int) $actuel + $delta);
            $reel    = $nouveau - (int) $actuel;

            $this->db->prepare('UPDATE ' . self::COMPTE_TABLE . ' SET points = :p, niveau = :n WHERE idUser = :id')
                     ->execute(['p' => $nouveau, 'n' => self::calculerNiveau($nouveau), 'id' => $idUser]);

            if ($reel !== 0) {
                $this->db->prepare('INSERT INTO ' . self::HISTORIQUE_TABLE . ' (idUser, libelle, points) VALUES (:id, :l, :p)')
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

    public function ajouterPointsTrajet(int $idUser, string $libelleTrajet): bool
    {
        return $this->ajouterPoints($idUser, self::POINTS_PAR_TRAJET, $libelleTrajet);
    }

    public function ajuster(array $post): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $idUser  = (int) ($post['idUser'] ?? 0);
        $delta   = filter_var($post['delta'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => -10000, 'max_range' => 10000]]);
        $libelle = trim((string) ($post['libelle'] ?? ''));
        if ($libelle === '') {
            $libelle = 'Ajustement administrateur';
        }

        if ($idUser <= 0) {
            return ["Utilisateur invalide."];
        }
        if ($delta === false || $delta === 0) {
            return ["Saisissez un nombre de points non nul (ex : 50 ou -20)."];
        }
        if (!$this->ajouterPoints($idUser, $delta, mb_substr($libelle, 0, 250))) {
            return ["Impossible d'ajuster les points de cet utilisateur."];
        }
        return [];
    }
}
