<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();

$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'");

require_once __DIR__ . '/controllers/OffreFideliteController.php';

try {
    $offreController    = new OffreController();
    $fideliteController = new FideliteController();
    $pageController     = new OffreFideliteController($offreController, $fideliteController);
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Erreur de connexion à la base uniride : ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

function sendJson(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function requirePostJson(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        sendJson(['ok' => false, 'message' => 'Méthode non autorisée.'], 405);
    }
}

$action = (string) ($_GET['action'] ?? 'offres');

switch ($action) {
    case 'home':
    case 'offres':
        $pageController->dispatch('front');
        break;

    case 'admin_offres':
        $pageController->dispatch('back');
        break;

    case 'api_front':
        $defaultUser = $fideliteController->findDefaultUser();
        $idUser = (int) ($_SESSION['user_id'] ?? ($defaultUser['idUser'] ?? 0));
        sendJson([
            'ok'         => true,
            'csrf'       => AuthGuard::getCsrfToken(),
            'offres'     => array_map([OffreController::class, 'toArray'], $offreController->getOffresPubliques($idUser ?: null)),
            'compte'     => $idUser > 0 ? FideliteController::compteToArray($fideliteController->getOuCreerCompte($idUser)) : null,
            'historique' => $idUser > 0 ? array_map([FideliteController::class, 'historiqueToArray'], $fideliteController->getHistorique($idUser)) : [],
        ]);

    case 'appliquer_code':
        requirePostJson();
        $defaultUser = $fideliteController->findDefaultUser();
        $idUser = (int) ($_SESSION['user_id'] ?? ($defaultUser['idUser'] ?? 0));
        sendJson($offreController->appliquerCode($_POST, $idUser));

    case 'api_back':
        $offres = $offreController->getAllOffres();
        $adminUser = $fideliteController->findDefaultAdmin();
        sendJson([
            'ok'        => true,
            'csrf'      => AuthGuard::getCsrfToken(),
            'adminName' => $adminUser ? ($adminUser['prenom'] . ' ' . $adminUser['nom']) : 'Admin UniRide',
            'stats'     => [
                'offresActives' => $offreController->countOffresActives($offres),
                'utilisations'  => $offreController->countUtilisations(),
                'comptes'       => $fideliteController->countComptes(),
                'points'        => $fideliteController->sumPointsDistribues(),
            ],
            'offres'    => array_map([OffreController::class, 'toArray'], $offres),
            'comptes'   => array_map([FideliteController::class, 'compteToArray'], $fideliteController->getAllComptes()),
        ]);

    case 'offre_save':
        requirePostJson();
        $errors = $offreController->save($_POST);
        sendJson(['ok' => empty($errors), 'errors' => $errors, 'message' => 'Offre enregistrée avec succès.']);

    case 'offre_desactiver':
        requirePostJson();
        $errors = $offreController->desactiver($_POST);
        sendJson(['ok' => empty($errors), 'message' => empty($errors) ? 'Offre désactivée.' : $errors[0]]);

    case 'offre_supprimer':
        requirePostJson();
        $errors = $offreController->supprimer($_POST);
        sendJson(['ok' => empty($errors), 'message' => empty($errors) ? 'Offre supprimée.' : $errors[0]]);

    case 'compte_ajuster':
        requirePostJson();
        $errors = $fideliteController->ajuster($_POST);
        sendJson(['ok' => empty($errors), 'message' => empty($errors) ? 'Points ajustés avec succès.' : $errors[0]]);

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
