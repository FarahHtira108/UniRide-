<?php
declare(strict_types=1);

/**
 * controllers/OffreController.php
 * Logique métier et requêtes SQL avec jointures pour `offre` et `offre_utilisation`.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/OffreModel.php';
require_once __DIR__ . '/AuthGuard.php';

class OffreController
{
    private PDO $db;

    private const SELECT_OFFRE =
        'SELECT o.idOffre, o.code, o.description, o.pourcentage, o.dateExpiration, o.maxUtilisations, o.statut,
                COUNT(ou.idUtilisation) AS nbUtilisations
         FROM offre o
         LEFT JOIN offre_utilisation ou ON ou.idOffre = o.idOffre';

    private const GROUP_OFFRE =
        'GROUP BY o.idOffre, o.code, o.description, o.pourcentage, o.dateExpiration, o.maxUtilisations, o.statut';

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function hydrate(array $row): OffreModel
    {
        $offre = OffreModel::fromArray($row);
        $offre->setStatutAffiche($this->calculerStatutAffiche($offre));
        return $offre;
    }

    private function calculerStatutAffiche(OffreModel $o): string
    {
        if ($o->getStatut() === 'DESACTIVE') {
            return 'DESACTIVE';
        }
        if ($o->getDateExpiration() < date('Y-m-d')) {
            return 'EXPIRE';
        }
        if ($o->getMaxUtilisations() !== null && $o->getNbUtilisations() >= $o->getMaxUtilisations()) {
            return 'EPUISE';
        }
        return 'ACTIF';
    }

    public static function toArray(OffreModel $o): array
    {
        return [
            'idOffre'         => $o->getIdOffre(),
            'code'            => $o->getCode(),
            'description'     => $o->getDescription(),
            'pourcentage'     => $o->getPourcentage(),
            'dateExpiration'  => $o->getDateExpiration(),
            'maxUtilisations' => $o->getMaxUtilisations(),
            'statut'          => $o->getStatut(),
            'nbUtilisations'  => $o->getNbUtilisations(),
            'dejaUtilisee'    => $o->isDejaUtilisee(),
            'statutAffiche'   => $o->getStatutAffiche(),
        ];
    }

    /** @return OffreModel[] */
    public function getAllOffres(string $sort = 'idOffre', string $dir = 'ASC'): array
    {
        $allowedSort = [
            'idOffre'        => 'o.idOffre',
            'code'           => 'o.code',
            'pourcentage'    => 'o.pourcentage',
            'dateExpiration' => 'o.dateExpiration',
            'nbUtilisations' => 'nbUtilisations',
            'statut'         => 'o.statut',
        ];
        $orderCol = $allowedSort[$sort] ?? 'o.idOffre';
        $orderDir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';

        $sql = self::SELECT_OFFRE . ' ' . self::GROUP_OFFRE . " ORDER BY {$orderCol} {$orderDir}, o.idOffre ASC";
        $rows = $this->db->query($sql)->fetchAll();
        return array_map(fn(array $r) => $this->hydrate($r), $rows);
    }

    /** @return OffreModel[] */
    public function getOffresPubliques(?int $idUser = null): array
    {
        if ($idUser !== null) {
            $sql = 'SELECT o.idOffre, o.code, o.description, o.pourcentage, o.dateExpiration, o.maxUtilisations, o.statut,
                           COUNT(ou.idUtilisation) AS nbUtilisations,
                           MAX(CASE WHEN ou.idUser = :uid THEN 1 ELSE 0 END) AS dejaUtilisee
                    FROM offre o
                    LEFT JOIN offre_utilisation ou ON ou.idOffre = o.idOffre
                    WHERE o.statut = :statut
                    ' . self::GROUP_OFFRE . '
                    ORDER BY o.dateExpiration ASC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['uid' => $idUser, 'statut' => 'ACTIF']);
        } else {
            $sql = self::SELECT_OFFRE . ' WHERE o.statut = :statut ' . self::GROUP_OFFRE . ' ORDER BY o.dateExpiration ASC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['statut' => 'ACTIF']);
        }

        $offres = array_map(fn(array $r) => $this->hydrate($r), $stmt->fetchAll());

        usort($offres, function (OffreModel $a, OffreModel $b) {
            $aOk = $a->getStatutAffiche() === 'ACTIF' ? 0 : 1;
            $bOk = $b->getStatutAffiche() === 'ACTIF' ? 0 : 1;
            return $aOk <=> $bOk ?: strcmp($a->getDateExpiration(), $b->getDateExpiration());
        });

        return $offres;
    }

    public function findById(int $id): ?OffreModel
    {
        $sql = self::SELECT_OFFRE . ' WHERE o.idOffre = :id ' . self::GROUP_OFFRE . ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByCode(string $code): ?OffreModel
    {
        $sql = self::SELECT_OFFRE . ' WHERE o.code = :code ' . self::GROUP_OFFRE . ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    /** Jointure offre_utilisation x offre x appuser pour le backoffice */
    public function getUtilisations(int $limit = 50): array
    {
        $sql = 'SELECT ou.idUtilisation, ou.idOffre, ou.idUser, ou.dateUtilisation,
                       o.code, o.description, o.pourcentage, o.statut AS offreStatut,
                       u.nom, u.prenom, u.email
                FROM offre_utilisation ou
                INNER JOIN offre o ON o.idOffre = ou.idOffre
                INNER JOIN appuser u ON u.idUser = ou.idUser
                ORDER BY ou.dateUtilisation DESC, ou.idUtilisation DESC
                LIMIT :lim';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countOffresActives(array $offres): int
    {
        return count(array_filter($offres, fn(OffreModel $o) => $o->getStatutAffiche() === 'ACTIF'));
    }

    public function countUtilisations(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM offre_utilisation')->fetchColumn();
    }

    public function getStatsAvancees(): array
    {
        $agg = $this->db->query(
            'SELECT COUNT(*) AS totalOffres,
                    COALESCE(ROUND(AVG(pourcentage), 1), 0) AS moyennePourcentage,
                    COALESCE(MAX(pourcentage), 0) AS maxPourcentage
             FROM offre'
        )->fetch() ?: [];

        $top = $this->db->query(
            'SELECT o.code, o.pourcentage, COUNT(ou.idUtilisation) AS nb
             FROM offre o
             LEFT JOIN offre_utilisation ou ON ou.idOffre = o.idOffre
             GROUP BY o.idOffre, o.code, o.pourcentage
             ORDER BY nb DESC, o.idOffre ASC
             LIMIT 1'
        )->fetch() ?: null;

        return [
            'totalOffres'        => (int) ($agg['totalOffres'] ?? 0),
            'moyennePourcentage' => (float) ($agg['moyennePourcentage'] ?? 0),
            'maxPourcentage'     => (int) ($agg['maxPourcentage'] ?? 0),
            'topOffre'           => $top,
        ];
    }

    public function save(array $post): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $errors      = [];
        $id          = (int) ($post['idOffre'] ?? 0);
        $code        = strtoupper(trim((string) ($post['code'] ?? '')));
        $description = trim((string) ($post['description'] ?? ''));
        $date        = trim((string) ($post['dateExpiration'] ?? ''));
        $maxRaw      = trim((string) ($post['maxUtilisations'] ?? ''));
        $statut      = (string) ($post['statut'] ?? 'ACTIF');

        if (!preg_match('/^[A-Z0-9_\-]{3,30}$/', $code)) {
            $errors[] = "Le code doit contenir 3 à 30 caractères (lettres, chiffres, _ ou -).";
        }
        if (mb_strlen($description) > 150) {
            $errors[] = "La description ne doit pas dépasser 150 caractères.";
        }

        $pct = filter_var($post['pourcentage'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        if ($pct === false) {
            $errors[] = "La réduction doit être un entier entre 1 et 100.";
        }

        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = "Date d'expiration invalide.";
        }

        $max = null;
        if ($maxRaw !== '') {
            $max = filter_var($maxRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($max === false) {
                $errors[] = "Utilisations maximum : entier supérieur ou égal à 1 (ou vide pour illimité).";
            }
        }

        if (!in_array($statut, ['ACTIF', 'DESACTIVE'], true)) {
            $errors[] = "Statut invalide.";
        }

        if ($errors !== []) {
            return $errors;
        }

        $stmt = $this->db->prepare('SELECT idOffre FROM offre WHERE code = :code AND idOffre <> :id LIMIT 1');
        $stmt->execute(['code' => $code, 'id' => $id]);
        if ($stmt->fetch()) {
            return ["Ce code existe déjà."];
        }

        $params = [
            'code'            => $code,
            'description'     => $description,
            'pourcentage'     => $pct,
            'dateExpiration'  => $date,
            'maxUtilisations' => $max,
            'statut'          => $statut,
        ];

        if ($id > 0) {
            $params['id'] = $id;
            $sql = 'UPDATE offre SET code = :code, description = :description, pourcentage = :pourcentage,
                    dateExpiration = :dateExpiration, maxUtilisations = :maxUtilisations, statut = :statut
                    WHERE idOffre = :id';
        } else {
            $sql = 'INSERT INTO offre (code, description, pourcentage, dateExpiration, maxUtilisations, statut)
                    VALUES (:code, :description, :pourcentage, :dateExpiration, :maxUtilisations, :statut)';
        }

        if (!$this->db->prepare($sql)->execute($params)) {
            return ["Une erreur est survenue lors de l'enregistrement."];
        }
        return [];
    }

    public function desactiver(array $post): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $stmt = $this->db->prepare("UPDATE offre SET statut = 'DESACTIVE' WHERE idOffre = :id");
        $stmt->execute(['id' => (int) ($post['idOffre'] ?? 0)]);
        return [];
    }

    public function activer(array $post): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $stmt = $this->db->prepare("UPDATE offre SET statut = 'ACTIF' WHERE idOffre = :id");
        $stmt->execute(['id' => (int) ($post['idOffre'] ?? 0)]);
        return [];
    }

    public function supprimer(array $post): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $offre = $this->findById((int) ($post['idOffre'] ?? 0));
        if (!$offre) {
            return ["Offre introuvable."];
        }
        if (in_array($offre->getStatutAffiche(), ['ACTIF', 'EPUISE'], true)) {
            return ["Désactivez l'offre avant de la supprimer."];
        }
        $stmt = $this->db->prepare('DELETE FROM offre WHERE idOffre = :id');
        $stmt->execute(['id' => $offre->getIdOffre()]);
        return [];
    }

    public function appliquerCode(array $post, int $idUser): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => "Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $code = strtoupper(trim((string) ($post['code'] ?? '')));
        if ($code === '') {
            return ['ok' => false, 'message' => "Veuillez saisir un code."];
        }

        $offre = $this->findByCode($code);
        if (!$offre || in_array($offre->getStatutAffiche(), ['DESACTIVE', 'EXPIRE'], true)) {
            return ['ok' => false, 'message' => "Code invalide ou expiré."];
        }
        if ($offre->getStatutAffiche() === 'EPUISE') {
            return ['ok' => false, 'message' => "Ce code a atteint son nombre maximum d'utilisations."];
        }

        $stmt = $this->db->prepare('SELECT 1 FROM offre_utilisation WHERE idOffre = :o AND idUser = :u LIMIT 1');
        $stmt->execute(['o' => $offre->getIdOffre(), 'u' => $idUser]);
        if ($stmt->fetchColumn()) {
            return ['ok' => false, 'message' => "Vous avez déjà utilisé ce code."];
        }

        $_SESSION['offre_en_cours'] = [
            'idOffre'     => $offre->getIdOffre(),
            'code'        => $offre->getCode(),
            'pourcentage' => $offre->getPourcentage(),
        ];

        return [
            'ok'      => true,
            'message' => 'Code ' . $offre->getCode() . ' appliqué : -' . $offre->getPourcentage() . ' % sur votre prochaine réservation.',
        ];
    }

    public function utiliserOffre(int $idUser, string $code): bool
    {
        $offre = $this->findByCode(strtoupper(trim($code)));
        if (!$offre || $offre->getStatutAffiche() !== 'ACTIF') {
            return false;
        }
        $stmt = $this->db->prepare('INSERT IGNORE INTO offre_utilisation (idOffre, idUser) VALUES (:o, :u)');
        $stmt->execute(['o' => $offre->getIdOffre(), 'u' => $idUser]);
        if ($stmt->rowCount() !== 1) {
            return false;
        }
        $h = $this->db->prepare('INSERT INTO points_historique (idUser, libelle, points) VALUES (:u, :l, 0)');
        $h->execute(['u' => $idUser, 'l' => 'Code ' . $offre->getCode() . ' utilisé']);
        unset($_SESSION['offre_en_cours']);
        return true;
    }
}
