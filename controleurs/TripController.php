
<?php

require_once dirname(__DIR__) . '/services/AIService.php';

class TripController extends Controller
{
    protected $page = 'trips';
    protected $title = 'Trajets | UniRide';

    private Trip $modele;

    public function __construct()
    {
        $this->modele = new Trip();
    }

    // =====================================================
    // AUTHENTIFICATION ET AUTORISATIONS
    // =====================================================

    private function connecter()
    {
        $u = $this->utilisateur();

        if (!$u) {
            $_SESSION['retourApresConnexion'] =
                'index.php?page=publier-trajet';

            header('Location: view/connexion.html');
            exit;
        }

        return $u;
    }

    private function admin($u): bool
    {
        foreach (($u['roles'] ?? []) as $r) {
            if (stripos((string)$r, 'admin') !== false) {
                return true;
            }
        }

        return false;
    }

    // =====================================================
    // PROTECTION CSRF
    // =====================================================

    private function csrf(): string
    {
        if (empty($_SESSION['csrf_trip'])) {
            $_SESSION['csrf_trip'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_trip'];
    }

    private function verifierCsrf(): void
    {
        if (
            !hash_equals(
                $_SESSION['csrf_trip'] ?? '',
                $_POST['csrf'] ?? ''
            )
        ) {
            http_response_code(400);
            die('Requête invalide. Rechargez la page et réessayez.');
        }
    }

    // =====================================================
    // DONNEES DU FORMULAIRE
    // =====================================================

    private function donneesFormulaire(): array
    {
        $d = [
            'idVehicule' => (int)($_POST['idVehicule'] ?? 0),
            'lieuDepart' => trim($_POST['lieuDepart'] ?? ''),
            'lieuArrivee' => trim($_POST['lieuArrivee'] ?? ''),
            'dateDepart' => trim($_POST['dateDepart'] ?? ''),
            'dateArrivee' => trim($_POST['dateArrivee'] ?? ''),
            'prix' => trim($_POST['prix'] ?? ''),
            'nbPlacesDisponibles' =>
                (int)($_POST['nbPlacesDisponibles'] ?? 0),
            'description' => trim($_POST['description'] ?? ''),
            'statut' => in_array(
                $_POST['statut'] ?? 'en_ligne',
                ['en_ligne', 'annule'],
                true
            ) ? ($_POST['statut'] ?? 'en_ligne') : 'en_ligne',
            'arrets' => []
        ];

        $lieux = $_POST['arretLieu'] ?? [];
        $heures = $_POST['arretHeure'] ?? [];

        foreach ($lieux as $i => $lieu) {
            $d['arrets'][] = [
                'lieu' => trim($lieu),
                'heure' => $heures[$i] ?? ''
            ];
        }

        return $d;
    }

    // =====================================================
    // VALIDATION DU TRAJET
    // =====================================================

    private function valider($d, $u, $ownerId = null)
    {
        $ownerId = $ownerId ?: $u['idUser'];

        if (
            !$d['idVehicule'] ||
            !$this->modele->vehiculePourUtilisateur(
                $d['idVehicule'],
                $ownerId
            )
        ) {
            return 'Choisissez un véhicule qui vous appartient.';
        }

        if ($d['lieuDepart'] === '' || $d['lieuArrivee'] === '') {
            return 'Les lieux de départ et d’arrivée sont obligatoires.';
        }

        if (
            mb_strtolower($d['lieuDepart']) ===
            mb_strtolower($d['lieuArrivee'])
        ) {
            return 'Le départ et l’arrivée doivent être différents.';
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $d['dateDepart']
        );

        $arrivee = DateTime::createFromFormat(
            '!Y-m-d',
            $d['dateArrivee']
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $d['dateDepart'] ||
            $d['dateDepart'] < date('Y-m-d')
        ) {
            return 'La date de départ doit être valide et future ou égale à aujourd’hui.';
        }

        if (
            !$arrivee ||
            $arrivee->format('Y-m-d') !== $d['dateArrivee'] ||
            $d['dateArrivee'] < $d['dateDepart']
        ) {
            return 'La date d’arrivée doit être valide et après le départ.';
        }

        if (!is_numeric($d['prix']) || (float)$d['prix'] < 0) {
            return 'Le prix doit être un nombre positif.';
        }

        if ($d['nbPlacesDisponibles'] < 1) {
            return 'Le nombre de places doit être au moins 1.';
        }

        $vehicule = $this->modele->vehiculePourUtilisateur(
            $d['idVehicule'],
            $ownerId
        );

        if (
            $vehicule &&
            $d['nbPlacesDisponibles'] > (int)$vehicule['nbPlaces']
        ) {
            return 'Le nombre de places dépasse la capacité du véhicule (' .
                (int)$vehicule['nbPlaces'] . ').';
        }

        if (mb_strlen($d['description']) > 200) {
            return 'La description ne doit pas dépasser 200 caractères.';
        }

        return null;
    }

    // =====================================================
    // LISTE DES TRAJETS
    // =====================================================

    public function index()
    {
        $f = [
            'depart' => trim($_GET['depart'] ?? ''),
            'arrivee' => trim($_GET['arrivee'] ?? ''),
            'date' => trim($_GET['date'] ?? ''),
            'prixMax' => trim($_GET['prixMax'] ?? '')
        ];

        $erreur = null;

        if (
            $f['date'] !== '' &&
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date'])
        ) {
            $erreur = 'Date invalide.';
            $f['date'] = '';
        }

        if (
            $f['prixMax'] !== '' &&
            (!is_numeric($f['prixMax']) || (float)$f['prixMax'] < 0)
        ) {
            $erreur = 'Prix maximum invalide.';
            $f['prixMax'] = '';
        }

        $this->render('trips/liste', [
            'trips' => $this->modele->rechercher($f),
            'f' => $f,
            'erreur' => $erreur
        ]);
    }

    // =====================================================
    // MES TRAJETS
    // =====================================================

    public function mesTrajets()
    {
        $u = $this->connecter();

        $this->title = 'Mes trajets | UniRide';

        $this->render('trips/mes-trajets', [
            'trips' => $this->modele->mesTrajets($u['idUser']),
            'csrf' => $this->csrf(),
            'admin' => $this->admin($u)
        ]);
    }

    // =====================================================
    // PUBLIER UN TRAJET
    // =====================================================

    public function publier()
    {
        $u = $this->connecter();

        $vehicules = $this->modele->vehiculesUtilisateur(
            $u['idUser']
        );

        $erreur = null;

        $d = [
            'idVehicule' => '',
            'lieuDepart' => '',
            'lieuArrivee' => '',
            'dateDepart' => '',
            'dateArrivee' => '',
            'prix' => '',
            'nbPlacesDisponibles' => '',
            'description' => '',
            'statut' => 'en_ligne',
            'arrets' => []
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();

            $d = $this->donneesFormulaire();
            $erreur = $this->valider($d, $u);

            if (!$erreur) {
                $id = $this->modele->enregistrer(
                    $d,
                    $u['idUser']
                );

                $this->redirect('detail-trajet&id=' . $id);
            }
        }

        $this->title = 'Publier un trajet | UniRide';

        $this->render('trips/formulaire', [
            'd' => $d,
            'vehicules' => $vehicules,
            'erreur' => $erreur,
            'csrf' => $this->csrf(),
            'mode' => 'creation'
        ]);
    }

    // =====================================================
    // GENERATION DE DESCRIPTION AVEC L'IA
    // =====================================================

    public function genererDescription()
    {
        $this->connecter();

        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);

            echo json_encode([
                'success' => false,
                'message' => 'Méthode non autorisée.'
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        // Vérification CSRF
        if (
            !hash_equals(
                $_SESSION['csrf_trip'] ?? '',
                $_POST['csrf'] ?? ''
            )
        ) {
            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Requête invalide. Rechargez la page.'
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        $depart = trim($_POST['lieuDepart'] ?? '');
        $arrivee = trim($_POST['lieuArrivee'] ?? '');
        $date = trim($_POST['dateDepart'] ?? '');

        // Vérification des champs
        if (
            $depart === '' ||
            $arrivee === '' ||
            $date === ''
        ) {
            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Veuillez remplir le départ, l’arrivée et la date.'
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        // Vérification des lieux
        if (
            mb_strtolower($depart) === mb_strtolower($arrivee)
        ) {
            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Le départ et la destination doivent être différents.'
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        // Vérification de la date
        $dateValide = DateTime::createFromFormat('!Y-m-d', $date);

        if (
            !$dateValide ||
            $dateValide->format('Y-m-d') !== $date ||
            $date < date('Y-m-d')
        ) {
            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Veuillez choisir une date valide.'
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        try {
            $ia = new AIService();

            $description = $ia->genererDescription(
                $depart,
                $arrivee,
                $date
            );

            echo json_encode([
                'success' => true,
                'description' => $description
            ], JSON_UNESCAPED_UNICODE);

        } catch (Throwable $e) {

            // Détail de l'erreur dans le journal Apache
            error_log('[UniRide AI] ' . $e->getMessage());

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' => 'Impossible de générer la description. Consultez le journal PHP.'
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    // =====================================================
    // RECOMMANDATIONS INTELLIGENTES
    // =====================================================

    public function recommandations()
    {
        $u = $this->connecter();

        $f = [
            'depart' => trim($_GET['depart'] ?? ''),
            'arrivee' => trim($_GET['arrivee'] ?? ''),
            'dateDepart' => trim($_GET['dateDepart'] ?? ''),
            'nbPlaces' => (int)($_GET['nbPlaces'] ?? 1)
        ];

        $erreur = null;
        $recommandations = [];

        if (
            $f['depart'] !== '' ||
            $f['arrivee'] !== '' ||
            $f['dateDepart'] !== ''
        ) {
            $date = DateTime::createFromFormat(
                '!Y-m-d',
                $f['dateDepart']
            );

            if (
                $f['depart'] === '' ||
                $f['arrivee'] === ''
            ) {
                $erreur = 'Veuillez saisir le départ et la destination.';
            } elseif (
                mb_strtolower($f['depart']) ===
                mb_strtolower($f['arrivee'])
            ) {
                $erreur = 'Le départ et la destination doivent être différents.';
            } elseif (
                !$date ||
                $date->format('Y-m-d') !== $f['dateDepart'] ||
                $f['dateDepart'] < date('Y-m-d')
            ) {
                $erreur = 'Veuillez choisir une date valide.';
            } elseif ($f['nbPlaces'] < 1) {
                $erreur = 'Le nombre de places doit être au moins égal à 1.';
            } else {
                $recommandations = $this->modele->recommander([
                    'depart' => $f['depart'],
                    'arrivee' => $f['arrivee'],
                    'dateDepart' => $f['dateDepart'],
                    'idUser' => (int)$u['idUser'],
                    'nbPlaces' => $f['nbPlaces']
                ]);
            }
        }

        $this->title = 'Recommandations intelligentes | UniRide';

        $this->render('trips/recommandations', [
            'recommandations' => $recommandations,
            'f' => $f,
            'erreur' => $erreur
        ]);
    }

    // =====================================================
    // MODIFIER UN TRAJET
    // =====================================================

    public function modifier()
    {
        $u = $this->connecter();

        $id = (int)($_GET['id'] ?? 0);
        $trip = $this->modele->trouver($id);

        if (
            !$trip ||
            (
                (int)$trip['idUser'] !== (int)$u['idUser'] &&
                !$this->admin($u)
            )
        ) {
            http_response_code(404);
            $this->render('404');
            return;
        }

        $vehicules = $this->modele->vehiculesUtilisateur(
            $trip['idUser']
        );

        $d = $trip;
        $d['arrets'] = $this->modele->arrets($id);

        $erreur = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();

            $d = $this->donneesFormulaire();

            $erreur = $this->valider(
                $d,
                $u,
                $trip['idUser']
            );

            if (!$erreur) {
                $this->modele->enregistrer(
                    $d,
                    $trip['idUser'],
                    $id
                );

                $this->redirect('detail-trajet&id=' . $id);
            }
        }

        $this->title = 'Modifier un trajet | UniRide';

        $this->render('trips/formulaire', [
            'd' => $d,
            'vehicules' => $vehicules,
            'erreur' => $erreur,
            'csrf' => $this->csrf(),
            'mode' => 'modification'
        ]);
    }

    // =====================================================
    // SUPPRIMER UN TRAJET
    // =====================================================

    public function supprimer()
    {
        $u = $this->connecter();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Méthode non autorisée.');
        }

        $this->verifierCsrf();

        $id = (int)($_POST['idTrip'] ?? 0);

        $trip = $this->modele->trouver($id);

        if (
            !$trip ||
            (
                (int)$trip['idUser'] !== (int)$u['idUser'] &&
                !$this->admin($u)
            )
        ) {
            http_response_code(403);
            die('Action non autorisée.');
        }

        $this->modele->supprimer($id);

        $this->redirect(
            $this->admin($u)
                ? 'gestion-trajets'
                : 'mes-trajets'
        );
    }

    // Compatibilité avec l'ancien nom de méthode
    public function supprimerf()
    {
        $this->supprimer();
    }

    // =====================================================
    // DETAIL D'UN TRAJET
    // =====================================================

    public function detail()
    {
        $id = (int)($_GET['id'] ?? 0);

        $trip = $this->modele->trouver($id);

        if (!$trip) {
            http_response_code(404);
            $this->render('404');
            return;
        }

        $u = $this->utilisateur();

        $peutGerer = $u && (
            (int)$trip['idUser'] === (int)$u['idUser'] ||
            $this->admin($u)
        );

        $this->title = 'Détail du trajet | UniRide';

        $this->render('trips/detail', [
            'trip' => $trip,
            'arrets' => $this->modele->arrets($id),
            'peutGerer' => $peutGerer,
            'utilisateur' => $u,
            'csrf' => $this->csrf()
        ]);
    }

    // =====================================================
    // GESTION ADMINISTRATEUR
    // =====================================================

    public function gestion()
    {
        $u = $this->connecter();

        if (!$this->admin($u)) {
            http_response_code(403);
            die('Accès réservé à l’administrateur.');
        }

        $this->title = 'Gestion des trajets | UniRide';

        $this->render('trips/gestion', [
            'trips' => $this->modele->tousLesTrajets(),
            'csrf' => $this->csrf()
        ]);
    }
}
