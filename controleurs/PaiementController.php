<?php
/**
 * CONTROLLER Paiement — même façon de travailler que VehiculeController / personnesC.php
 * Toutes les requêtes SQL des paiements sont ICI (pas dans le Model).
 * Le montant est TOUJOURS recalculé côté serveur (prix du trajet × nombre de places).
 * Paiement simulé : aucune donnée de carte bancaire n'est demandée ni stockée.
 */
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Paiement.php';

// erreur « métier » (message affiché tel quel à l'utilisateur)
class PaiementException extends Exception
{
}

class PaiementController
{
    public const MODES = ['carte', 'especes', 'virement'];
    public const STATUTS = ['paye', 'rembourse', 'echoue'];

    // requête de base (paiement + client + trajet)
    private const SELECT = "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS client,
                CONCAT(t.lieuDepart, ' → ', t.lieuArrivee) AS trajet
                FROM paiement p
                JOIN reservation r ON r.idReservation = p.idReservation
                JOIN trip t ON t.idTrip = r.idTrip
                JOIN appuser u ON u.idUser = r.idUser";

    // ------------------------------------------------------------------
    // Rôles / compte
    // ------------------------------------------------------------------
    public function getRoles(int $idUser): array
    {
        $sql = 'SELECT r.nomRole FROM role r
                JOIN userrole ur ON ur.idRole = r.idRole
                WHERE ur.idUser = :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $idUser]);
        return $query->fetchAll(PDO::FETCH_COLUMN);
    }

    public function estAdmin(array $roles): bool
    {
        foreach ($roles as $nom) {
            if (stripos($nom, 'admin') !== false) {
                return true;
            }
        }
        return false;
    }

    /** Retourne "Prénom Nom" si le compte existe et est actif, sinon null */
    public function getNomSiActif(int $idUser): ?string
    {
        $sql = 'SELECT prenom, nom, statut FROM appuser WHERE idUser = :id LIMIT 1';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $idUser]);
        $row = $query->fetch();
        if (!$row || strtolower(trim($row['statut'])) !== 'actif') {
            return null;
        }
        return $row['prenom'] . ' ' . $row['nom'];
    }

    // ------------------------------------------------------------------
    // Lecture des paiements (READ)
    // ------------------------------------------------------------------
    public function getPaiementById(int $id): ?Paiement
    {
        $sql = self::SELECT . ' WHERE p.idPaiement = :id LIMIT 1';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $id]);
        $row = $query->fetch();
        return $row ? Paiement::fromArray($row) : null;
    }

    /** @return Paiement[] paiements d'un utilisateur */
    public function getPaiementsByUser(int $idUser): array
    {
        $sql = self::SELECT . ' WHERE r.idUser = :u ORDER BY p.idPaiement DESC';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':u' => $idUser]);
        return array_map(fn($r) => Paiement::fromArray($r), $query->fetchAll());
    }

    /** @return Paiement[] tous les paiements (admin) */
    public function getTousPaiements(): array
    {
        $sql = self::SELECT . ' ORDER BY p.idPaiement DESC';
        $db = Config::getConnexion();
        $rows = $db->query($sql)->fetchAll();
        return array_map(fn($r) => Paiement::fromArray($r), $rows);
    }

    public function getStats(): array
    {
        $db = Config::getConnexion();
        $total = (int) $db->query('SELECT COUNT(*) FROM paiement')->fetchColumn();
        $q = $db->prepare('SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE statut = :s');
        $q->execute([':s' => 'paye']);
        $encaisse = (float) $q->fetchColumn();
        $q2 = $db->prepare('SELECT COUNT(*) FROM paiement WHERE statut = :s');
        $q2->execute([':s' => 'rembourse']);
        $rembourses = (int) $q2->fetchColumn();
        return ['total' => $total, 'encaisse' => $encaisse, 'rembourses' => $rembourses];
    }

    // ------------------------------------------------------------------
    // Validation (retourne un tableau champ => message)
    // ------------------------------------------------------------------
    public function valider(array $d): array
    {
        $e = [];
        if (!ctype_digit($d['idReservation']) || (int) $d['idReservation'] < 1) {
            $e['idReservation'] = 'Réservation invalide.';
        }
        if (!in_array($d['modePaiement'], self::MODES, true)) {
            $e['modePaiement'] = 'Choisissez un mode de paiement.';
        }
        return $e;
    }

    // ------------------------------------------------------------------
    // Effectuer un paiement (CREATE) + confirmation de la réservation
    // ------------------------------------------------------------------
    public function effectuerPaiement(Paiement $p, int $idUser): int
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT r.*, t.prix FROM reservation r
                               JOIN trip t ON t.idTrip = r.idTrip
                               WHERE r.idReservation = :id FOR UPDATE');
            $q->execute([':id' => $p->getIdReservation()]);
            $res = $q->fetch();

            if (!$res || (int) $res['idUser'] !== $idUser) {
                throw new PaiementException('Action non autorisée.');   // on ne paie que ses réservations
            }
            if ($res['statut'] === 'annulee') {
                throw new PaiementException('Cette réservation est annulée.');
            }
            $dej = $db->prepare("SELECT COUNT(*) FROM paiement WHERE idReservation = :id AND statut = 'paye'");
            $dej->execute([':id' => $p->getIdReservation()]);
            if ((int) $dej->fetchColumn() > 0) {
                throw new PaiementException('Cette réservation est déjà payée.');
            }

            // montant recalculé côté serveur (jamais pris du navigateur)
            $montant = round((float) $res['prix'] * (int) $res['nbPlaces'], 2);

            $sql = 'INSERT INTO paiement (idReservation, montant, datePaiement, modePaiement, statut)
                    VALUES (:idRes, :montant, :dateP, :mode, :statut)';
            $query = $db->prepare($sql);
            $query->execute([
                ':idRes' => $p->getIdReservation(), ':montant' => $montant, ':dateP' => date('Y-m-d'),
                ':mode' => $p->getModePaiement(), ':statut' => 'paye',
            ]);
            $id = (int) $db->lastInsertId();

            $db->prepare("UPDATE reservation SET statut = 'confirmee' WHERE idReservation = :id")
               ->execute([':id' => $p->getIdReservation()]);

            $db->commit();
            return $id;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // Changer le statut (UPDATE, admin) — garde la réservation cohérente
    // ------------------------------------------------------------------
    public function changerStatut(int $id, string $statut): bool
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT p.idReservation, r.statut AS statutRes FROM paiement p
                               JOIN reservation r ON r.idReservation = p.idReservation
                               WHERE p.idPaiement = :id FOR UPDATE');
            $q->execute([':id' => $id]);
            $row = $q->fetch();
            if (!$row) {
                throw new PaiementException('Paiement introuvable.');
            }
            if ($statut === 'paye' && $row['statutRes'] === 'annulee') {
                throw new PaiementException('Impossible : la réservation est annulée.');
            }
            $db->prepare('UPDATE paiement SET statut = :s WHERE idPaiement = :id')
               ->execute([':s' => $statut, ':id' => $id]);

            if ($statut === 'paye') {
                $db->prepare("UPDATE reservation SET statut = 'confirmee' WHERE idReservation = :r")
                   ->execute([':r' => $row['idReservation']]);
            } elseif ($row['statutRes'] === 'confirmee') {
                // plus de paiement valide → la réservation repasse en attente
                $db->prepare("UPDATE reservation SET statut = 'en_attente' WHERE idReservation = :r")
                   ->execute([':r' => $row['idReservation']]);
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // Supprimer (DELETE, admin)
    // ------------------------------------------------------------------
    public function supprimerPaiement(int $id): bool
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT p.idReservation, p.statut, r.statut AS statutRes FROM paiement p
                               JOIN reservation r ON r.idReservation = p.idReservation
                               WHERE p.idPaiement = :id FOR UPDATE');
            $q->execute([':id' => $id]);
            $row = $q->fetch();
            if (!$row) {
                throw new PaiementException('Paiement introuvable.');
            }
            $db->prepare('DELETE FROM paiement WHERE idPaiement = :id')->execute([':id' => $id]);
            if ($row['statut'] === 'paye' && $row['statutRes'] === 'confirmee') {
                $db->prepare("UPDATE reservation SET statut = 'en_attente' WHERE idReservation = :r")
                   ->execute([':r' => $row['idReservation']]);
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
}

// ==================================================================
// Point d'entrée JSON (routeur)
// ==================================================================
header('Content-Type: application/json; charset=utf-8');

function rep($ok, $message = '', $extra = [])
{
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function champ(string $n): string
{
    return trim((string) ($_POST[$n] ?? ''));
}

$ctrl = new PaiementController();

// 1) connecté ? compte encore actif ?
if (empty($_SESSION['idUser'])) {
    rep(false, 'Veuillez vous connecter.', ['code' => 'connexion']);
}
$idMoi = (int) $_SESSION['idUser'];
$nomMoi = $ctrl->getNomSiActif($idMoi);
if ($nomMoi === null) {
    $_SESSION = [];
    rep(false, 'Veuillez vous connecter.', ['code' => 'connexion']);
}

$roles = $ctrl->getRoles($idMoi);
$_SESSION['roles'] = $roles;
$admin = $ctrl->estAdmin($roles);

$action = $_GET['action'] ?? '';
$actionsAdmin = ['admin_paiements', 'admin_statut', 'admin_supprimer'];
$ecritures = ['payer', 'admin_statut', 'admin_supprimer'];

if (in_array($action, $actionsAdmin, true) && !$admin) {
    rep(false, 'Accès réservé aux administrateurs.', ['code' => 'interdit']);
}

// 2) écritures : POST + jeton CSRF
if (in_array($action, $ecritures, true)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        rep(false, 'Méthode invalide.');
    }
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrf_validate($token)) {
        rep(false, 'Jeton de sécurité invalide. Rechargez la page.');
    }
}

try {
    switch ($action) {

        case 'acces':
            rep(true, '', [
                'nom' => $nomMoi, 'roles' => $roles, 'admin' => $admin,
                'modes' => PaiementController::MODES, 'statuts' => PaiementController::STATUTS,
                'csrf' => csrf_token(),
            ]);

        case 'mes_paiements':
            $liste = array_map(fn($p) => $p->toArray(), $ctrl->getPaiementsByUser($idMoi));
            rep(true, '', ['paiements' => $liste, 'csrf' => csrf_token()]);

        case 'payer':
            $donnees = ['idReservation' => champ('idReservation'), 'modePaiement' => champ('modePaiement')];
            $erreurs = $ctrl->valider($donnees);
            if ($erreurs) {
                rep(false, 'Veuillez corriger les champs en erreur.', ['erreurs' => $erreurs]);
            }
            $p = new Paiement((int) $donnees['idReservation'], 0, $donnees['modePaiement']);
            try {
                $ctrl->effectuerPaiement($p, $idMoi);
            } catch (PaiementException $e) {
                rep(false, $e->getMessage());
            }
            rep(true, 'Paiement effectué. Votre réservation est confirmée.');

        // ---------- administrateur ----------
        case 'admin_paiements':
            $liste = array_map(fn($p) => $p->toArray(), $ctrl->getTousPaiements());
            rep(true, '', ['paiements' => $liste, 'stats' => $ctrl->getStats(), 'csrf' => csrf_token()]);

        case 'admin_statut':
            $statut = champ('statut');
            if (!in_array($statut, PaiementController::STATUTS, true)) {
                rep(false, 'Statut invalide.');
            }
            try {
                $ctrl->changerStatut((int) champ('idPaiement'), $statut);
            } catch (PaiementException $e) {
                rep(false, $e->getMessage());
            }
            rep(true, 'Statut mis à jour.');

        case 'admin_supprimer':
            try {
                $ctrl->supprimerPaiement((int) champ('idPaiement'));
            } catch (PaiementException $e) {
                rep(false, $e->getMessage());
            }
            rep(true, 'Paiement supprimé.');

        default:
            rep(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    rep(false, 'Erreur serveur : ' . $e->getMessage());
}
