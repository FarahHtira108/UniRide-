<?php
/**
 * controllers/OffreController.php
 * TOUTE la logique des offres : requêtes SQL préparées, validation, CSRF, règles métier.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/OffreModel.php';
require_once __DIR__ . '/AuthGuard.php';

class OffreController
{
    private PDO $db;

    // Offre + nombre d'utilisations (sous-requête)
    private const SELECT_OFFRE =
        'SELECT o.*, (SELECT COUNT(*) FROM offre_utilisation u WHERE u.idOffre = o.idOffre) AS nbUtilisations
         FROM offre o';

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // OUTILS INTERNES
    // ==============================================================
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

    /** Offre -> tableau (réponse JSON envoyée aux vues HTML) */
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
            'statutAffiche'   => $o->getStatutAffiche(),
        ];
    }

    // ==============================================================
    // LECTURE (requêtes préparées)
    // ==============================================================
    /** @return OffreModel[] toutes les offres (backoffice) */
    public function getAllOffres(): array
    {
        $rows = $this->db->query(self::SELECT_OFFRE . ' ORDER BY o.idOffre ASC')->fetchAll();
        return array_map(fn(array $r) => $this->hydrate($r), $rows);
    }

    /** @return OffreModel[] offres visibles côté utilisateur (non désactivées, actives d'abord) */
    public function getOffresPubliques(): array
    {
        $stmt = $this->db->prepare(self::SELECT_OFFRE . ' WHERE o.statut = :statut ORDER BY o.dateExpiration ASC');
        $stmt->execute(['statut' => 'ACTIF']);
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
        $stmt = $this->db->prepare(self::SELECT_OFFRE . ' WHERE o.idOffre = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByCode(string $code): ?OffreModel
    {
        $stmt = $this->db->prepare(self::SELECT_OFFRE . ' WHERE o.code = :code LIMIT 1');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    // ---------------- Statistiques ----------------
    public function countOffresActives(array $offres): int
    {
        return count(array_filter($offres, fn(OffreModel $o) => $o->getStatutAffiche() === 'ACTIF'));
    }

    public function countUtilisations(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM offre_utilisation')->fetchColumn();
    }

    // ==============================================================
    // CRÉATION / MODIFICATION
    // ==============================================================
    /** Crée ou modifie une offre. Retourne la liste des erreurs (vide = succès). */
    public function save(array $post): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $errors      = [];
        $id          = (int) ($post['idOffre'] ?? 0);
        $code        = strtoupper(trim($post['code'] ?? ''));
        $description = trim($post['description'] ?? '');
        $date        = trim($post['dateExpiration'] ?? '');
        $maxRaw      = trim((string) ($post['maxUtilisations'] ?? ''));
        $statut      = $post['statut'] ?? 'ACTIF';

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

        if (!empty($errors)) {
            return $errors;
        }

        // Code unique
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

    // ==============================================================
    // ACTIONS ADMIN : désactiver / supprimer
    // ==============================================================
    public function desactiver(array $post): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $stmt = $this->db->prepare("UPDATE offre SET statut = 'DESACTIVE' WHERE idOffre = :id");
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

    // ==============================================================
    // FRONTOFFICE : appliquer un code
    // ==============================================================
    /** Vérifie le code et le mémorise en session pour la prochaine réservation. */
    public function appliquerCode(array $post, int $idUser): array
    {
        if (!AuthGuard::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => "Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $code = strtoupper(trim($post['code'] ?? ''));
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

    /**
     * HOOK pour le module Réservation : à appeler quand la réservation est confirmée.
     * Enregistre l'utilisation (1 fois par utilisateur) et l'ajoute à l'historique (0 point).
     */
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
        $h = $this->db->prepare('INSERT INTO fidelite_historique (idUser, libelle, points) VALUES (:u, :l, 0)');
        $h->execute(['u' => $idUser, 'l' => 'Code ' . $offre->getCode() . ' utilisé']);
        unset($_SESSION['offre_en_cours']);
        return true;
    }
}
