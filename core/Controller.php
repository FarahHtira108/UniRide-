<?php
// Contrôleur de base : capture la vue de la page, puis l'injecte dans view/layout.php
abstract class Controller {

    /** Clé de la page courante (lien actif de la navbar) */
    protected $page = '';
    /** Titre de l'onglet <title> */
    protected $title = 'UniRide';

    // Rend view/<vue>.php dans le layout commun. $scripts = vue JS facultative propre à la page.
    protected function render($vue, array $data = [], $scripts = null) {
        $content      = $this->capture(__DIR__ . '/../view/' . $vue . '.php', $data);
        $extraScripts = $scripts ? $this->capture(__DIR__ . '/../view/' . $scripts . '.php', $data) : '';
        $title        = $this->title;
        $currentPage  = $this->page;
        $utilisateur  = $this->utilisateur();
        require_once __DIR__ . '/../view/layout.php';
    }

    private function capture($fichier, array $data) {
        extract($data);
        ob_start();
        require $fichier;
        return ob_get_clean();
    }

    protected function redirect($page) {
        header('Location: index.php?page=' . $page);
        exit;
    }

    // Utilisateur connecté (session partagée avec le module Utilisateurs) ou null
    protected function utilisateur() {
        if (empty($_SESSION['idUser'])) return null;
        $u = User::trouverParId($_SESSION['idUser']);
        if (!$u || strtolower(trim($u['statut'])) !== 'actif') return null;
        unset($u['password']);
        $u['roles'] = User::roles($u['idUser']);
        return $u;
    }
}
