<?php
session_start();
date_default_timezone_set('Africa/Tunis');
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../models/Trajet.php';

function rep($ok, $message = '', $extra = []) {
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}
function champ($k) { return trim($_POST[$k] ?? ''); }
function aRole($idUser, $mot) {
    foreach (User::roles($idUser) as $r) { if (stripos($r, $mot) !== false) return true; }
    return false;
}
// '2026-12-01T08:30' (champ datetime-local) -> '2026-12-01 08:30:00' ; null si invalide
function dateSql($v) {
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $v);
    return ($d && $d->format('Y-m-d\TH:i') === $v) ? $d->format('Y-m-d H:i:s') : null;
}

$action = $_GET['action'] ?? '';
$publiques = ['liste', 'detail'];
$mutations = ['enregistrer', 'annuler', 'supprimer', 'admin_statut', 'admin_supprimer'];
if (in_array($action, $mutations) && $_SERVER['REQUEST_METHOD'] !== 'POST') rep(false, 'Méthode invalide.');

$moi = (int)($_SESSION['idUser'] ?? 0);

try {
    // Contrôle d'accès : actions publiques / conducteur / administrateur
    if (!in_array($action, $publiques)) {
        if (!$moi) rep(false, 'Veuillez vous connecter.', ['code' => 'connexion']);
        $compte = User::trouverParId($moi);
        if (!$compte || strtolower(trim($compte['statut'])) !== 'actif') rep(false, 'Compte désactivé.', ['code' => 'connexion']);
        if (strpos($action, 'admin_') === 0) {
            if (!aRole($moi, 'admin')) rep(false, 'Accès réservé aux administrateurs.', ['code' => 'interdit']);
        } elseif (!aRole($moi, 'conducteur')) {
            rep(false, 'Cette fonction est réservée aux conducteurs.', ['code' => 'interdit']);
        }
    }

    switch ($action) {

        case 'liste':
            $f = ['depart' => trim($_GET['depart'] ?? ''), 'arrivee' => trim($_GET['arrivee'] ?? ''),
                  'prixMax' => trim($_GET['prixMax'] ?? ''), 'date' => trim($_GET['date'] ?? '')];
            if ($f['date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date'])) rep(false, 'Date invalide.');
            if ($f['prixMax'] !== '' && !is_numeric($f['prixMax'])) rep(false, 'Prix maximum invalide.');
            rep(true, '', ['trajets' => Trajet::liste($f)]);

        case 'detail':
            $t = Trajet::trouver((int)($_GET['id'] ?? 0));
            $proprio = $t && $moi && (int)$t['idUser'] === $moi;
            $admin = $t && $moi && aRole($moi, 'admin');
            if (!$t || ($t['statut'] !== 'en_ligne' && !$proprio && !$admin)) rep(false, 'Trajet introuvable.');
            unset($t['idUser']);
            rep(true, '', ['trajet' => $t, 'arrets' => Trajet::arrets($t['idTrajet']), 'estProprietaire' => (bool)$proprio]);

        case 'mes_trajets':
            rep(true, '', ['trajets' => Trajet::duConducteur($moi)]);

        case 'enregistrer':
            $id = (int)champ('idTrajet');
            $arrivee = champ('dateArrivee');
            $dArr = $arrivee === '' ? null : dateSql($arrivee);
            $d = ['idTrajet' => $id, 'lieuDepart' => champ('lieuDepart'), 'lieuArrivee' => champ('lieuArrivee'),
                  'dateDepart' => dateSql(champ('dateDepart')), 'dateArrivee' => $dArr,
                  'prix' => champ('prix'), 'places' => champ('nbPlacesDisponibles'), 'description' => champ('description')];

            if ($d['lieuDepart'] === '' || $d['lieuArrivee'] === '')  rep(false, 'Départ et arrivée obligatoires.');
            if (mb_strlen($d['lieuDepart']) > 100 || mb_strlen($d['lieuArrivee']) > 100) rep(false, 'Lieu trop long (100 caractères maximum).');
            if (mb_strtolower($d['lieuDepart']) === mb_strtolower($d['lieuArrivee'])) rep(false, 'Le départ et l’arrivée doivent être différents.');
            if (!$d['dateDepart'])                                    rep(false, 'Date et heure de départ invalides.');
            if ($d['dateDepart'] <= date('Y-m-d H:i:s'))              rep(false, 'La date de départ doit être dans le futur.');
            if ($arrivee !== '' && !$dArr)                            rep(false, 'Date d’arrivée invalide.');
            if ($dArr && $dArr <= $d['dateDepart'])                   rep(false, 'L’arrivée doit être après le départ.');
            if (!is_numeric($d['prix']) || $d['prix'] < 0 || $d['prix'] > 999) rep(false, 'Prix invalide (0 à 999 DT).');
            if (filter_var($d['places'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]) === false)
                rep(false, 'Nombre de places invalide (1 à 8).');
            if (mb_strlen($d['description']) > 1000)                  rep(false, 'Description trop longue (1000 caractères maximum).');

            // Arrêts intermédiaires (lignes vides ignorées)
            $lieux = (array)($_POST['arretLieu'] ?? []);
            $heures = (array)($_POST['arretHeure'] ?? []);
            $arrets = [];
            foreach ($lieux as $i => $l) {
                $l = is_scalar($l) ? trim((string)$l) : '';
                $h = isset($heures[$i]) && is_scalar($heures[$i]) ? trim((string)$heures[$i]) : '';
                if ($l === '' && $h === '') continue;
                if ($l === '' || mb_strlen($l) > 100) rep(false, 'Lieu d’arrêt invalide.');
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h)) rep(false, 'Heure d’arrêt invalide (format HH:MM).');
                $arrets[] = [$l, $h . ':00'];
            }
            if (count($arrets) > 5) rep(false, '5 arrêts maximum.');

            if ($id) {   // modification : seulement son propre trajet encore en ligne
                $t = Trajet::trouver($id);
                if (!$t || (int)$t['idUser'] !== $moi) rep(false, 'Trajet introuvable.');
                if ($t['statut'] !== 'en_ligne')       rep(false, 'Un trajet annulé ne peut plus être modifié.');
            }
            Trajet::enregistrer($d, $arrets, $moi);
            rep(true, $id ? 'Trajet modifié.' : 'Trajet publié.');

        case 'annuler':
            $t = Trajet::trouver((int)champ('idTrajet'));
            if (!$t || (int)$t['idUser'] !== $moi) rep(false, 'Trajet introuvable.');
            Trajet::changerStatut($t['idTrajet'], 'annule');
            rep(true, 'Trajet annulé.');

        case 'supprimer':
            $t = Trajet::trouver((int)champ('idTrajet'));
            if (!$t || (int)$t['idUser'] !== $moi) rep(false, 'Trajet introuvable.');
            Trajet::supprimer($t['idTrajet']);
            rep(true, 'Trajet supprimé.');

        // ----- Administrateur -----
        case 'admin_liste':
            rep(true, '', ['trajets' => Trajet::adminListe(trim($_GET['q'] ?? ''), strtolower(trim($_GET['statut'] ?? '')))]);

        case 'admin_statut':
            $st = champ('statut');
            if (!in_array($st, ['en_ligne', 'annule'])) rep(false, 'Statut invalide.');
            if (!Trajet::trouver((int)champ('idTrajet'))) rep(false, 'Trajet introuvable.');
            Trajet::changerStatut((int)champ('idTrajet'), $st);
            rep(true, 'Statut mis à jour.');

        case 'admin_supprimer':
            if (!Trajet::trouver((int)champ('idTrajet'))) rep(false, 'Trajet introuvable.');
            Trajet::supprimer((int)champ('idTrajet'));
            rep(true, 'Trajet supprimé.');

        default:
            rep(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    rep(false, 'Erreur serveur : ' . $e->getMessage());
}
