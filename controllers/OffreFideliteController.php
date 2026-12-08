<?php
declare(strict_types=1);

/**
 * controllers/OffreFideliteController.php
 * Contrôleur de rendu PHP (Front Office & Back Office) compatible accès direct views/front.php, views/back.php ou index.php.
 */
require_once __DIR__ . '/AuthGuard.php';
require_once __DIR__ . '/OffreController.php';
require_once __DIR__ . '/FideliteController.php';
require_once __DIR__ . '/PdfExporter.php';
require_once __DIR__ . '/GeminiAdvisorService.php';

final class OffreFideliteController
{
    public function __construct(
        private OffreController $offreController,
        private FideliteController $fideliteController
    ) {}

    private function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function isDirectView(): bool
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        return str_ends_with($script, '/views/front.php') || str_ends_with($script, '/views/back.php');
    }

    private function go(string $office = 'front', array $params = []): void
    {
        if ($this->isDirectView()) {
            $target = $office === 'back' ? 'back.php' : 'front.php';
        } else {
            $target = 'index.php';
            $params = array_merge(['action' => $office === 'back' ? 'admin_offres' : 'offres'], $params);
        }

        if ($params !== []) {
            $target .= '?' . http_build_query($params);
        }

        header('Location: ' . $target);
        exit;
    }

    private function resolveCurrentUser(): ?array
    {
        $sessionId = (int) ($_SESSION['user_id'] ?? 0);
        if ($sessionId > 0) {
            $user = $this->fideliteController->getUserById($sessionId);
            if ($user) {
                return $user;
            }
        }

        $default = $this->fideliteController->findDefaultUser();
        if ($default) {
            $_SESSION['user_id'] = (int) $default['idUser'];
            return $this->fideliteController->getUserById((int) $default['idUser']);
        }

        return null;
    }

    public function dispatch(string $defaultOffice = 'front'): void
    {
        $currentUser = $this->resolveCurrentUser();

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $origin = (string) ($_POST['origin'] ?? $defaultOffice) === 'back' ? 'back' : 'front';
            $act = (string) ($_POST['act'] ?? '');

            try {
                if ($act === 'switch_user') {
                    if (!AuthGuard::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                        throw new RuntimeException('Jeton de sécurité invalide.');
                    }
                    $idUser = (int) ($_POST['idUser'] ?? 0);
                    $u = $this->fideliteController->getUserById($idUser);
                    if (!$u) {
                        throw new RuntimeException('Utilisateur introuvable.');
                    }
                    $_SESSION['user_id'] = (int) $u['idUser'];
                    unset($_SESSION['offre_en_cours'], $_SESSION['ia_result'], $_SESSION['ia_old']);
                    $_SESSION['flash_ok'] = 'Profil actif : ' . $u['prenom'] . ' ' . $u['nom'] . '.';
                    $this->go('front');
                }

                if ($act === 'appliquer_code') {
                    if (!$currentUser) {
                        throw new RuntimeException('Aucun utilisateur actif.');
                    }
                    $res = $this->offreController->appliquerCode($_POST, (int) $currentUser['idUser']);
                    if ($res['ok']) {
                        $_SESSION['flash_ok'] = $res['message'];
                    } else {
                        $_SESSION['flash_ko'] = $res['message'];
                    }
                    $this->go('front');
                }

                if ($act === 'utiliser_offre') {
                    if (!AuthGuard::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                        throw new RuntimeException('Jeton de sécurité invalide.');
                    }
                    if (!$currentUser) {
                        throw new RuntimeException('Aucun utilisateur actif.');
                    }
                    $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
                    if ($code === '' || !$this->offreController->utiliserOffre((int) $currentUser['idUser'], $code)) {
                        $_SESSION['flash_ko'] = "Impossible d'utiliser ce code (déjà utilisé, expiré ou épuisé).";
                    } else {
                        $_SESSION['flash_ok'] = 'Offre ' . $code . ' enregistrée dans offre_utilisation et points_historique.';
                    }
                    $this->go('front');
                }

                if ($act === 'simuler_trajet') {
                    if (!AuthGuard::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                        throw new RuntimeException('Jeton de sécurité invalide.');
                    }
                    if (!$currentUser) {
                        throw new RuntimeException('Aucun utilisateur actif.');
                    }
                    $libelle = trim((string) ($_POST['libelle'] ?? 'Trajet terminé UniRide'));
                    $this->fideliteController->ajouterPointsTrajet((int) $currentUser['idUser'], $libelle);
                    $_SESSION['flash_ok'] = '+' . FideliteController::POINTS_PAR_TRAJET . ' points ajoutés au compte fidélité.';
                    $this->go('front');
                }

                if ($act === 'conseiller_ia') {
                    if (!AuthGuard::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                        throw new RuntimeException('Jeton de sécurité invalide.');
                    }
                    if (!$currentUser) {
                        throw new RuntimeException('Aucun utilisateur actif.');
                    }

                    $trajet   = trim((string) ($_POST['trajet'] ?? ''));
                    $prixRaw  = str_replace(',', '.', trim((string) ($_POST['prix'] ?? '')));
                    $prix     = ($prixRaw !== '' && is_numeric($prixRaw) && (float) $prixRaw > 0) ? round((float) $prixRaw, 2) : null;
                    $preset   = trim((string) ($_POST['preset'] ?? ''));
                    $rawQ     = trim((string) ($_POST['question'] ?? ''));
                    $presetPrompts = [
                        'meilleure_offre' => 'Quelle est la meilleure offre promotionnelle pour mon trajet et combien vais-je économiser ?',
                        'plan_niveau'     => 'Analyse mon solde de points et donne-moi un plan concret pour atteindre le niveau suivant.',
                        'resume_profil'   => 'Fais un bilan complet de mon compte fidélité et signale les offres qui expirent bientôt.',
                    ];
                    $question = $rawQ !== '' ? $rawQ : ($presetPrompts[$preset] ?? 'Analyse mes offres disponibles et mon solde de points fidélité pour me conseiller.');

                    $uid        = (int) $currentUser['idUser'];
                    $compte     = $this->fideliteController->getOuCreerCompte($uid);
                    $offres     = $this->offreController->getOffresPubliques($uid);
                    $historique = $this->fideliteController->getHistorique($uid, 10);

                    $res = (new GeminiAdvisorService())->conseiller($compte, $offres, $historique, $trajet, $prix, $question);

                    $_SESSION['ia_old'] = ['trajet' => $trajet, 'prix' => $prixRaw, 'question' => $rawQ];
                    if ($res['ok']) {
                        $_SESSION['ia_result'] = $res;
                        $_SESSION['flash_ok'] = 'Analyse IA générée via Google Gemini.';
                    } else {
                        unset($_SESSION['ia_result']);
                        $_SESSION['flash_ko'] = $res['message'];
                    }
                    $this->go('front');
                }

                if ($act === 'offre_save') {
                    $errors = $this->offreController->save($_POST);
                    if ($errors === []) {
                        $_SESSION['flash_ok'] = 'Offre enregistrée avec succès.';
                        $this->go('back');
                    }
                    $_SESSION['form_errors'] = $errors;
                    $_SESSION['form_old'] = $_POST;
                    $this->go('back', !empty($_POST['idOffre']) ? ['edit' => (int) $_POST['idOffre']] : []);
                }

                if ($act === 'offre_desactiver') {
                    $errors = $this->offreController->desactiver($_POST);
                    $_SESSION[$errors === [] ? 'flash_ok' : 'flash_ko'] = $errors === [] ? 'Offre désactivée.' : $errors[0];
                    $this->go('back');
                }

                if ($act === 'offre_activer') {
                    $errors = $this->offreController->activer($_POST);
                    $_SESSION[$errors === [] ? 'flash_ok' : 'flash_ko'] = $errors === [] ? 'Offre réactivée.' : $errors[0];
                    $this->go('back');
                }

                if ($act === 'offre_supprimer') {
                    $errors = $this->offreController->supprimer($_POST);
                    $_SESSION[$errors === [] ? 'flash_ok' : 'flash_ko'] = $errors === [] ? 'Offre supprimée.' : $errors[0];
                    $this->go('back');
                }

                if ($act === 'compte_ajuster') {
                    $errors = $this->fideliteController->ajuster($_POST);
                    $_SESSION[$errors === [] ? 'flash_ok' : 'flash_ko'] = $errors === [] ? 'Points ajustés avec succès.' : $errors[0];
                    $this->go('back');
                }

                throw new RuntimeException('Action indisponible.');
            } catch (RuntimeException $ex) {
                $_SESSION['flash_ko'] = $ex->getMessage();
                $this->go($origin);
            }
        }

        $flashOk = (string) ($_SESSION['flash_ok'] ?? '');
        $flashKo = (string) ($_SESSION['flash_ko'] ?? '');
        $formErrors = (array) ($_SESSION['form_errors'] ?? []);
        $formOld = (array) ($_SESSION['form_old'] ?? []);
        unset($_SESSION['flash_ok'], $_SESSION['flash_ko'], $_SESSION['form_errors'], $_SESSION['form_old']);

        $isDirectView = $this->isDirectView();
        $frontUrl = $isDirectView ? 'front.php' : 'index.php?action=offres';
        $backUrl = $isDirectView ? 'back.php' : 'index.php?action=admin_offres';
        $frontCss = $isDirectView ? 'css/front.css' : 'views/css/front.css';
        $backCss = $isDirectView ? 'css/back.css' : 'views/css/back.css';

        $csrf = AuthGuard::getCsrfToken();
        $e = fn($v): string => $this->e((string) $v);

        if ($defaultOffice === 'back') {
            $adminUser = $this->fideliteController->findDefaultAdmin();
            $adminName = $adminUser ? ($adminUser['prenom'] . ' ' . $adminUser['nom']) : 'Admin UniRide';
            $search = trim((string) ($_GET['q'] ?? ''));

            $sortOffre = (string) ($_GET['sort_offre'] ?? 'idOffre');
            $dirOffre = strtoupper((string) ($_GET['dir_offre'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
            $sortCompte = (string) ($_GET['sort_compte'] ?? 'points');
            $dirCompte = strtoupper((string) ($_GET['dir_compte'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

            $offres = $this->offreController->getAllOffres($sortOffre, $dirOffre);
            $comptes = $this->fideliteController->getAllComptes($sortCompte, $dirCompte);
            $utilisations = $this->offreController->getUtilisations(30);
            $historiqueGlobal = $this->fideliteController->getAllHistorique(30);

            $stats = [
                'offresActives' => $this->offreController->countOffresActives($offres),
                'utilisations'  => $this->offreController->countUtilisations(),
                'comptes'       => $this->fideliteController->countComptes(),
                'points'        => $this->fideliteController->sumPointsDistribues(),
            ];
            $statsOffre = $this->offreController->getStatsAvancees();
            $statsFidelite = $this->fideliteController->getStatsAvancees();

            if ($search !== '') {
                $qLower = mb_strtolower($search);
                $offres = array_values(array_filter($offres, function (OffreModel $o) use ($qLower): bool {
                    return str_contains(mb_strtolower($o->getCode() . ' ' . $o->getDescription() . ' ' . $o->getStatutAffiche()), $qLower);
                }));
                $comptes = array_values(array_filter($comptes, function (FideliteCompteModel $c) use ($qLower): bool {
                    return str_contains(mb_strtolower($c->getNom() . ' ' . $c->getPrenom() . ' ' . $c->getEmail() . ' ' . $c->getNiveau()), $qLower);
                }));
            }

            if (($_GET['export'] ?? '') === 'pdf') {
                $binary = PdfExporter::downloadRapport($stats, $statsOffre, $statsFidelite, $offres, $comptes);
                $filename = 'uniride_offres_fidelite_' . date('Y-m-d') . '.pdf';
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Content-Length: ' . strlen($binary));
                echo $binary;
                exit;
            }

            $editId = (int) ($_GET['edit'] ?? 0);
            $editOffre = $editId > 0 ? $this->offreController->findById($editId) : null;

            $backParams = array_filter([
                'q'           => $search !== '' ? $search : null,
                'sort_offre'  => $sortOffre !== 'idOffre' ? $sortOffre : null,
                'dir_offre'   => ($sortOffre !== 'idOffre' || $dirOffre !== 'ASC') ? $dirOffre : null,
                'sort_compte' => $sortCompte !== 'points' ? $sortCompte : null,
                'dir_compte'  => ($sortCompte !== 'points' || $dirCompte !== 'DESC') ? $dirCompte : null,
            ], static fn($v): bool => $v !== null);

            $backLink = static function (array $params = []) use ($isDirectView, $backParams): string {
                $merged = array_merge($backParams, $params);
                if ($isDirectView) {
                    return 'back.php' . ($merged !== [] ? '?' . http_build_query($merged) : '');
                }
                return 'index.php?' . http_build_query(array_merge(['action' => 'admin_offres'], $merged));
            };

            require __DIR__ . '/../views/back.php';
            return;
        }

        $users = $this->fideliteController->getAllUsers();
        $offres = $currentUser ? $this->offreController->getOffresPubliques((int) $currentUser['idUser']) : [];
        $compte = $currentUser ? $this->fideliteController->getOuCreerCompte((int) $currentUser['idUser']) : null;
        $historique = $currentUser ? $this->fideliteController->getHistorique((int) $currentUser['idUser'], 15) : [];
        $offreEnCours = $_SESSION['offre_en_cours'] ?? null;
        $iaResult = $_SESSION['ia_result'] ?? null;
        $iaOld = (array) ($_SESSION['ia_old'] ?? []);
        unset($_SESSION['ia_result'], $_SESSION['ia_old']);
        $iaConfigured = (new GeminiAdvisorService())->isConfigured();

        require __DIR__ . '/../views/front.php';
    }
}
