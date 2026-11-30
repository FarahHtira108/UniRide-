<?php
// Contrôleur Trajets (partie publique) : reçoit la requête, appelle le modèle, choisit la vue
class TrajetController extends Controller {
    private Trajet $modele;

    public function __construct() {
        $this->modele = new Trajet();
    }

    // index.php?page=trajets  -> liste + recherche
    public function index() {
        $f = ['depart'  => trim($_GET['depart'] ?? ''),  'arrivee' => trim($_GET['arrivee'] ?? ''),
              'date'    => trim($_GET['date'] ?? ''),    'prixMax' => trim($_GET['prixMax'] ?? '')];
        $erreur = null;
        if ($f['date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date'])) { $erreur = 'Date invalide.'; $f['date'] = ''; }
        if ($f['prixMax'] !== '' && !is_numeric($f['prixMax']))                  { $erreur = 'Prix maximum invalide.'; $f['prixMax'] = ''; }

        $this->render('trajets/liste', ['trajets' => $this->modele->rechercher($f), 'f' => $f, 'erreur' => $erreur], 'Trajets');
    }
}
