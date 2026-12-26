<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');

// 1. Configuration sécurisée de la session
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// ini_set('session.cookie_secure', '1'); // à activer si le site est servi en HTTPS
session_start();

// 2. Expiration de la session après 30 minutes d'inactivité
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// 3. En-têtes HTTP de sécurité
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'");

// 4. Contrôleurs
require_once __DIR__ . '/controllers/AuthGuard.php';
require_once __DIR__ . '/controllers/OffreController.php';
require_once __DIR__ . '/controllers/FideliteController.php';
require_once __DIR__ . '/controllers/StatController.php';
require_once __DIR__ . '/controllers/AgentController.php';

$offreController    = new OffreController();
$fideliteController = new FideliteController();
$statController     = new StatController();

/*
 * TEST SANS LE MODULE D'AUTHENTIFICATION :
 * décommente temporairement cette ligne (mets l'id d'un utilisateur existant dans AppUser) puis retire-la.
 *
 * $_SESSION['user_id'] = 2; $_SESSION['role'] = 'admin'; $_SESSION['username'] = 'Admin UniRide';
 */
/** Échappe une valeur avant affichage HTML */
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Mémorise un message puis redirige (évite le double envoi du formulaire) */
function redirect(string $action, bool $ok, string $message, string $ancre = ''): void
{
    $_SESSION['flash'] = ['ok' => $ok, 'message' => $message];
    header('Location: index.php?action=' . $action . $ancre);
    exit;
}

// 5. Routage
$action = $_GET['action'] ?? 'home';

switch ($action) {

    // ---------------- ACCUEIL : redirige selon l'état de connexion et le rôle ----------------
    case 'home':
        if (AuthGuard::isAuthenticated()) {
            header('Location: index.php?action=' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin_offres' : 'offres'));
        } else {
            header('Location: index.php?action=login');
        }
        exit;

    // ================= FRONTOFFICE =================
    case 'offres':
        AuthGuard::requireAuth();
        $idUser     = (int) $_SESSION['user_id'];
        $csrf       = AuthGuard::getCsrfToken();
        $offres     = $offreController->getOffresPubliques();
        $compte     = $fideliteController->getOuCreerCompte($idUser);
        $historique = $fideliteController->getHistorique($idUser);
        $flash      = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        require __DIR__ . '/views/front.php';
        break;

    case 'appliquer_code':
        AuthGuard::requireAuth();
        AuthGuard::requirePost();
        $res = $offreController->appliquerCode($_POST, (int) $_SESSION['user_id']);
        redirect('offres', $res['ok'], $res['message']);

    // ================= BACKOFFICE (admin uniquement) =================
    case 'admin_offres':
        AuthGuard::requireRole('admin');
        $csrf      = AuthGuard::getCsrfToken();
        $adminName = (string) ($_SESSION['username'] ?? 'Admin UniRide');
        $offres    = $offreController->getAllOffres();
        $comptes   = $fideliteController->getAllComptes();
        $stats     = [
            'offresActives' => $offreController->countOffresActives($offres),
            'utilisations'  => $offreController->countUtilisations(),
            'comptes'       => $fideliteController->countComptes(),
            'points'        => $fideliteController->sumPointsDistribues(),
        ];
        $parStatut = $statController->offresParStatut($offres);
        $niveaux   = $statController->comptesParNiveau($comptes);
        $parCode   = $statController->utilisationsParCode($offres);
        $suggestions = $_SESSION['suggestions'] ?? [];
        $edit  = isset($_GET['edit']) ? $offreController->findById((int) $_GET['edit']) : null;
        $form  = $_SESSION['old'] ?? ($edit ? OffreController::toArray($edit) : []);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash'], $_SESSION['old']);
        require __DIR__ . '/views/back.php';
        break;

    case 'export_pdf':
        AuthGuard::requireRole('admin');
        $offres  = $offreController->getAllOffres();
        $comptes = $fideliteController->getAllComptes();
        $stats   = [
            'offresActives' => $offreController->countOffresActives($offres),
            'utilisations'  => $offreController->countUtilisations(),
            'comptes'       => $fideliteController->countComptes(),
            'points'        => $fideliteController->sumPointsDistribues(),
        ];
        $niveaux = $statController->comptesParNiveau($comptes);
        require __DIR__ . '/views/pdf.php';
        break;

    case 'agent_suggerer':
        AuthGuard::requireRole('admin');
        AuthGuard::requirePost();
        if (!AuthGuard::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            redirect('admin_offres', false, 'Jeton de sécurité invalide.');
        }
        $niveaux = $statController->comptesParNiveau($fideliteController->getAllComptes());
        $res = (new AgentController())->suggererOffres($offreController->getAllOffres(), $niveaux);
        $_SESSION['suggestions'] = $res['offres'];
        redirect('admin_offres', $res['ok'], $res['message'], $res['ok'] ? '#agent' : '');

    case 'offre_save':
        AuthGuard::requireRole('admin');
        AuthGuard::requirePost();
        $errors = $offreController->save($_POST);
        if ($errors) {
            $_SESSION['old'] = $_POST; // garde la saisie en cas d'erreur
            redirect('admin_offres', false, implode(' ', $errors), '#form');
        }
        redirect('admin_offres', true, 'Offre enregistrée avec succès.');

    case 'offre_desactiver':
        AuthGuard::requireRole('admin');
        AuthGuard::requirePost();
        $errors = $offreController->desactiver($_POST);
        redirect('admin_offres', !$errors, $errors[0] ?? 'Offre désactivée.');

    case 'offre_supprimer':
        AuthGuard::requireRole('admin');
        AuthGuard::requirePost();
        $errors = $offreController->supprimer($_POST);
        redirect('admin_offres', !$errors, $errors[0] ?? 'Offre supprimée.');

    case 'compte_ajuster':
        AuthGuard::requireRole('admin');
        AuthGuard::requirePost();
        $errors = $fideliteController->ajuster($_POST);
        redirect('admin_offres', !$errors, $errors[0] ?? 'Points ajustés avec succès.');

    // ---------------- 404 ----------------
    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
