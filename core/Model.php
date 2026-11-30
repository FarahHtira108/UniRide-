<?php
// Classe mère des modèles : fournit la connexion PDO
abstract class Model {
    protected PDO $db;

    public function __construct() {
        $this->db = Config::getConnexion();
    }
}
