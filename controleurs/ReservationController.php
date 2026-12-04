<?php
/**
 * CONTROLLER Reservation — même façon de travailler que VehiculeController / personnesC.php
 * Toutes les requêtes SQL des réservations sont ICI (pas dans le Model).
 * Accès : connecté + compte actif ; actions admin réservées au rôle administrateur.
 */
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Reservation.php';

// erreur « métier » (message affiché tel quel à l'utilisateur)
class ReservationException extends Exception
{
}

class ReservationController
{
    public const STATUTS = ['en_attente', 'confirmee', 'annulee'];

    // un trajet dans ces statuts ne peut plus être réservé
    private const TRIP_FERME = ['annule', 'annulé', 'termine', 'terminé', 'complet'];

    // requête de base (réservation + client + trajet + état du paiement)
    private const SELECT = "SELECT r.*, CONCAT(u.prenom, ' ', u.nom) AS client,
                CONCAT(t.lieuDepart, ' → ', t.lieuArrivee) AS trajet, t.dateDepart, t.prix,
                (SELECT p.statut FROM paiement p WHERE p.idReservation = r.idReservation
                 ORDER BY p.idPaiement DESC LIMIT 1) AS statutPaiement
                FROM reservation r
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
    // Trajets (lecture seule — pour la page de test et pour réserver)
    // ------------------------------------------------------------------
    public function getTrajetsDisponibles(): array
    {
        $sql = "SELECT t.idTrip, t.idUser, t.lieuDepart, t.lieuArrivee, t.dateDepart, t.dateArrivee,
                       t.prix, t.nbPlacesDisponibles, t.description, t.statut,
                       CONCAT(u.prenom, ' ', u.nom) AS conducteur,
                       CONCAT(v.marque, ' ', v.modele) AS vehicule
                FROM trip t
                JOIN appuser u ON u.idUser = t.idUser
                LEFT JOIN vehicule v ON v.idVehicule = t.idVehicule
                WHERE t.nbPlacesDisponibles > 0 AND t.dateDepart >= CURDATE()
                ORDER BY t.dateDepart ASC, t.idTrip ASC";
        $db = Config::getConnexion();
        $rows = $db->query($sql)->fetchAll();
        return array_values(array_filter($rows, fn($r) => !in_array(strtolower(trim($r['statut'])), self::TRIP_FERME, true)));
    }

    // ------------------------------------------------------------------
    // Lecture des réservations (READ)
    // ------------------------------------------------------------------
    public function getReservationById(int $id): ?Reservation
    {
        $sql = self::SELECT . ' WHERE r.idReservation = :id LIMIT 1';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $id]);
        $row = $query->fetch();
        return $row ? Reservation::fromArray($row) : null;
    }

    /** @return Reservation[] réservations d'un utilisateur */
    public function getReservationsByUser(int $idUser): array
    {
        $sql = self::SELECT . ' WHERE r.idUser = :u ORDER BY r.idReservation DESC';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':u' => $idUser]);
        return array_map(fn($r) => Reservation::fromArray($r), $query->fetchAll());
    }

    /** @return Reservation[] toutes les réservations (admin) */
    public function getToutesReservations(): array
    {
        $sql = self::SELECT . ' ORDER BY r.idReservation DESC';
        $db = Config::getConnexion();
        $rows = $db->query($sql)->fetchAll();
        return array_map(fn($r) => Reservation::fromArray($r), $rows);
    }

    public function getStats(): array
    {
        $db = Config::getConnexion();
        $total = (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
        $q = $db->prepare('SELECT COUNT(*) FROM reservation WHERE statut = :s');
        $q->execute([':s' => 'en_attente']);
        $attente = (int) $q->fetchColumn();
        $q->execute([':s' => 'confirmee']);
        $confirmees = (int) $q->fetchColumn();
        return ['total' => $total, 'enAttente' => $attente, 'confirmees' => $confirmees];
    }

    // ------------------------------------------------------------------
    // Validation (retourne un tableau champ => message)
    // ------------------------------------------------------------------
    public function valider(array $d): array
    {
        $e = [];
        if (!ctype_digit($d['idTrip']) || (int) $d['idTrip'] < 1) {
            $e['idTrip'] = 'Choisissez un trajet.';
        }
        if (!ctype_digit($d['nbPlaces']) || (int) $d['nbPlaces'] < 1 || (int) $d['nbPlaces'] > 8) {
            $e['nbPlaces'] = 'Nombre de places : un nombre entre 1 et 8.';
        }
        return $e;
    }

    // ------------------------------------------------------------------
    // Réserver une place (CREATE) — verrouille le trajet pour éviter la sur-réservation
    // ------------------------------------------------------------------
    public function reserverPlace(Reservation $r): int
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT * FROM trip WHERE idTrip = :id FOR UPDATE');
            $q->execute([':id' => $r->getIdTrip()]);
            $trip = $q->fetch();

            if (!$trip) {
                throw new ReservationException('Trajet introuvable.');
            }
            if (in_array(strtolower(trim($trip['statut'])), self::TRIP_FERME, true) || $trip['dateDepart'] < date('Y-m-d')) {
                throw new ReservationException('Ce trajet n\'est plus disponible.');
            }
            if ((int) $trip['idUser'] === $r->getIdUser()) {
                throw new ReservationException('Vous ne pouvez pas réserver votre propre trajet.');
            }
            if ((int) $trip['nbPlacesDisponibles'] < $r->getNbPlaces()) {
                throw new ReservationException('Il ne reste que ' . (int) $trip['nbPlacesDisponibles'] . ' place(s) sur ce trajet.');
            }

            $dej = $db->prepare("SELECT COUNT(*) FROM reservation WHERE idUser = :u AND idTrip = :t AND statut <> 'annulee'");
            $dej->execute([':u' => $r->getIdUser(), ':t' => $r->getIdTrip()]);
            if ((int) $dej->fetchColumn() > 0) {
                throw new ReservationException('Vous avez déjà une réservation sur ce trajet.');
            }

            $sql = 'INSERT INTO reservation (idUser, idTrip, dateReservation, nbPlaces, statut)
                    VALUES (:idUser, :idTrip, :dateRes, :nb, :statut)';
            $query = $db->prepare($sql);
            $query->execute([
                ':idUser' => $r->getIdUser(), ':idTrip' => $r->getIdTrip(),
                ':dateRes' => date('Y-m-d'), ':nb' => $r->getNbPlaces(), ':statut' => 'en_attente',
            ]);
            $id = (int) $db->lastInsertId();

            $maj = $db->prepare('UPDATE trip SET nbPlacesDisponibles = nbPlacesDisponibles - :nb WHERE idTrip = :t');
            $maj->execute([':nb' => $r->getNbPlaces(), ':t' => $r->getIdTrip()]);

            $db->commit();
            return $id;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // Changer le statut (UPDATE) — gère les places et le remboursement
    // ------------------------------------------------------------------
    public function changerStatut(int $id, string $statut): bool
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT * FROM reservation WHERE idReservation = :id FOR UPDATE');
            $q->execute([':id' => $id]);
            $res = $q->fetch();
            if (!$res) {
                throw new ReservationException('Réservation introuvable.');
            }
            $ancien = $res['statut'];

            if ($ancien !== $statut) {
                if ($statut === 'annulee') {
                    $this->rendrePlaces($db, (int) $res['idTrip'], (int) $res['nbPlaces']);
                    $db->prepare("UPDATE paiement SET statut = 'rembourse' WHERE idReservation = :id AND statut = 'paye'")
                       ->execute([':id' => $id]);
                } elseif ($ancien === 'annulee') {
                    // réactivation : il faut encore des places
                    $t = $db->prepare('SELECT nbPlacesDisponibles FROM trip WHERE idTrip = :t FOR UPDATE');
                    $t->execute([':t' => $res['idTrip']]);
                    if ((int) $t->fetchColumn() < (int) $res['nbPlaces']) {
                        throw new ReservationException('Plus assez de places sur ce trajet pour réactiver la réservation.');
                    }
                    $db->prepare('UPDATE trip SET nbPlacesDisponibles = nbPlacesDisponibles - :nb WHERE idTrip = :t')
                       ->execute([':nb' => $res['nbPlaces'], ':t' => $res['idTrip']]);
                }
                $db->prepare('UPDATE reservation SET statut = :s WHERE idReservation = :id')
                   ->execute([':s' => $statut, ':id' => $id]);
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // Supprimer (DELETE) — supprime aussi ses paiements et rend les places
    // ------------------------------------------------------------------
    public function supprimerReservation(int $id): bool
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT * FROM reservation WHERE idReservation = :id FOR UPDATE');
            $q->execute([':id' => $id]);
            $res = $q->fetch();
            if (!$res) {
                throw new ReservationException('Réservation introuvable.');
            }
            if ($res['statut'] !== 'annulee') {
                $this->rendrePlaces($db, (int) $res['idTrip'], (int) $res['nbPlaces']);
            }
            $db->prepare('DELETE FROM paiement WHERE idReservation = :id')->execute([':id' => $id]);
            $db->prepare('DELETE FROM reservation WHERE idReservation = :id')->execute([':id' => $id]);
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // helper : rend les places au trajet
    private function rendrePlaces(PDO $db, int $idTrip, int $nb): void
    {
        $db->prepare('UPDATE trip SET nbPlacesDisponibles = nbPlacesDisponibles + :nb WHERE idTrip = :t')
           ->execute([':nb' => $nb, ':t' => $idTrip]);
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

$ctrl = new ReservationController();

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
$actionsAdmin = ['admin_reservations', 'admin_statut', 'admin_supprimer'];
$ecritures = ['reserver', 'annuler', 'admin_statut', 'admin_supprimer'];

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
                'statuts' => ReservationController::STATUTS, 'csrf' => csrf_token(),
            ]);

        // liste des trajets (page de test « gestion de trajets »)
        case 'trajets':
            rep(true, '', ['trajets' => $ctrl->getTrajetsDisponibles(), 'moi' => $idMoi, 'csrf' => csrf_token()]);

        case 'mes_reservations':
            $liste = array_map(fn($r) => $r->toArray(), $ctrl->getReservationsByUser($idMoi));
            rep(true, '', ['reservations' => $liste, 'csrf' => csrf_token()]);

        case 'reserver':
            $donnees = ['idTrip' => champ('idTrip'), 'nbPlaces' => champ('nbPlaces')];
            $erreurs = $ctrl->valider($donnees);
            if ($erreurs) {
                rep(false, 'Veuillez corriger les champs en erreur.', ['erreurs' => $erreurs]);
            }
            $r = new Reservation($idMoi, (int) $donnees['idTrip'], (int) $donnees['nbPlaces']);
            try {
                $id = $ctrl->reserverPlace($r);
            } catch (ReservationException $e) {
                rep(false, $e->getMessage());
            }
            rep(true, 'Réservation enregistrée. Il reste à payer pour la confirmer.', ['idReservation' => $id]);

        case 'annuler':
            $r = $ctrl->getReservationById((int) champ('idReservation'));
            if (!$r || $r->getIdUser() !== $idMoi) {
                rep(false, 'Action non autorisée.');   // on n'annule que ses propres réservations
            }
            if ($r->getStatut() === 'annulee') {
                rep(false, 'Cette réservation est déjà annulée.');
            }
            $ctrl->changerStatut($r->getIdReservation(), 'annulee');
            rep(true, $r->getStatutPaiement() === 'paye' ? 'Réservation annulée. Le paiement est remboursé.' : 'Réservation annulée.');

        // ---------- administrateur ----------
        case 'admin_reservations':
            $liste = array_map(fn($r) => $r->toArray(), $ctrl->getToutesReservations());
            rep(true, '', ['reservations' => $liste, 'stats' => $ctrl->getStats(), 'csrf' => csrf_token()]);

        case 'admin_statut':
            $statut = champ('statut');
            if (!in_array($statut, ReservationController::STATUTS, true)) {
                rep(false, 'Statut invalide.');
            }
            if (!$ctrl->getReservationById((int) champ('idReservation'))) {
                rep(false, 'Réservation introuvable.');
            }
            try {
                $ctrl->changerStatut((int) champ('idReservation'), $statut);
            } catch (ReservationException $e) {
                rep(false, $e->getMessage());
            }
            rep(true, 'Statut mis à jour.');

        case 'admin_supprimer':
            if (!$ctrl->getReservationById((int) champ('idReservation'))) {
                rep(false, 'Réservation introuvable.');
            }
            $ctrl->supprimerReservation((int) champ('idReservation'));
            rep(true, 'Réservation supprimée.');

        default:
            rep(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    rep(false, 'Erreur serveur : ' . $e->getMessage());
}
