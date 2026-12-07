
<?php

// Front controller : toutes les pages PHP passent par index.php?page=xxx

session_start();
date_default_timezone_set('Africa/Tunis');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/core/helpers.php';

spl_autoload_register(function ($classe) {
    foreach (['core', 'controleurs', 'models'] as $dossier) {
        $f = __DIR__ . '/' . $dossier . '/' . $classe . '.php';

        if (is_file($f)) {
            require_once $f;
            return;
        }
    }
});

// Table de routage : page => [Contrôleur, méthode]

$routes = [
    'trips' => ['TripController', 'index'],

    'mes-trajets' => ['TripController', 'mesTrajets'],

    'publier-trajet' => ['TripController', 'publier'],

    'generer-description' => ['TripController', 'genererDescription'],

    'recommandations' => ['TripController', 'recommandations'],

    'ajouter-vehicule' => ['TripController', 'ajouterVehicule'],

    'modifier-trajet' => ['TripController', 'modifier'],

    'supprimer-trajet' => ['TripController', 'supprimer'],

    'detail-trajet' => ['TripController', 'detail'],

    'reserver-trajet' => ['TripController', 'reserver'],

    'gestion-trajets' => ['TripController', 'gestion'],

    'deconnexion' => ['HomeController', 'deconnexion'],
];

$page = $_GET['page'] ?? 'trips';

[$classe, $methode] = $routes[$page] ?? ['HomeController', 'notFound'];

(new $classe())->$methode();
