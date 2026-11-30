<?php
// Pages générales : déconnexion et page introuvable
class HomeController extends Controller {
    protected $page  = '';
    protected $title = 'UniRide';

    public function deconnexion() {
        session_destroy();
        header('Location: view/index.html');
        exit;
    }

    public function notFound() {
        http_response_code(404);
        $this->title = 'Page introuvable | UniRide';
        $this->render('404');
    }
}
