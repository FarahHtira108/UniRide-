<?php
/**
 * CONTROLLER — comme personnesC.php
 * Toute la logique + les requêtes SQL sont ICI (pas dans le Model).
 * Session sécurisée via session_boot.php
 */
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/User.php';

class AuthController
{
    // ------------------------------------------------------------------
    // 1) Récupérer un utilisateur par email
    // ------------------------------------------------------------------
    public function getUserByEmail(string $email): ?User
    {
        // 1 préparation de la requête SQL
        $sql = 'SELECT * FROM appuser WHERE email = :email LIMIT 1';

        // 2 appel de la connexion
        $db = Config::getConnexion();

        // 3 exécution
        $query = $db->prepare($sql);
        $query->execute([':email' => $email]);

        // 4 retour
        $row = $query->fetch();
        return $row ? User::fromArray($row) : null;
    }

    // ------------------------------------------------------------------
    // 2) Récupérer un utilisateur par id
    // ------------------------------------------------------------------
    public function getUserById(int $id): ?User
    {
        $sql = 'SELECT * FROM appuser WHERE idUser = :id LIMIT 1';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $id]);
        $row = $query->fetch();
        return $row ? User::fromArray($row) : null;
    }

    // ------------------------------------------------------------------
    // 3) Vérifier si un email existe
    // ------------------------------------------------------------------
    public function emailExiste(string $email): bool
    {
        $sql = 'SELECT COUNT(*) FROM appuser WHERE email = :email';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':email' => $email]);
        return (int) $query->fetchColumn() > 0;
    }

    // ------------------------------------------------------------------
    // 4) Récupérer les rôles d'un utilisateur
    // ------------------------------------------------------------------
    public function getRoles(int $idUser): array
    {
        $sql = 'SELECT r.nomRole
                FROM role r
                JOIN userrole ur ON ur.idRole = r.idRole
                WHERE ur.idUser = :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $idUser]);
        return $query->fetchAll(PDO::FETCH_COLUMN);
    }

    // ------------------------------------------------------------------
    // 5) Ajouter un utilisateur (inscription)
    // ------------------------------------------------------------------
    public function ajouterUser(User $user, array $nomsRoles): int
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            // 1 préparation INSERT
            $sql = 'INSERT INTO appuser
                    (nom, prenom, email, password, telephone, adresse, dateInscription, statut, emailVerifie)
                    VALUES (:nom, :prenom, :email, :password, :telephone, :adresse, :dateInscription, :statut, :emailVerifie)';

            $query = $db->prepare($sql);
            $query->execute([
                ':nom'             => $user->getNom(),
                ':prenom'          => $user->getPrenom(),
                ':email'           => $user->getEmail(),
                ':password'        => $user->getPassword(), // déjà hashé
                ':telephone'       => $user->getTelephone(),
                ':adresse'         => $user->getAdresse(),
                ':dateInscription' => date('Y-m-d'),
                ':statut'          => 'actif',
                ':emailVerifie'    => 0,
            ]);

            $idUser = (int) $db->lastInsertId();

            // lier les rôles
            foreach ($nomsRoles as $nomRole) {
                $idRole = $this->getOrCreateRoleId($nomRole);
                $link = $db->prepare('INSERT INTO userrole (idUser, idRole) VALUES (:idUser, :idRole)');
                $link->execute([':idUser' => $idUser, ':idRole' => $idRole]);
            }

            $db->commit();
            return $idUser;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // 6) Modifier le profil
    // ------------------------------------------------------------------
    public function modifierProfil(int $id, array $donnees): bool
    {
        $sql = 'UPDATE appuser SET nom = :nom, prenom = :prenom, telephone = :telephone, adresse = :adresse';
        $params = [
            ':nom'       => $donnees['nom'],
            ':prenom'    => $donnees['prenom'],
            ':telephone' => $donnees['telephone'],
            ':adresse'   => $donnees['adresse'],
            ':id'        => $id,
        ];
        if (!empty($donnees['password'])) {
            $sql .= ', password = :password';
            $params[':password'] = password_hash($donnees['password'], PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE idUser = :id';

        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        return $query->execute($params);
    }

    // ------------------------------------------------------------------
    // helper rôle
    // ------------------------------------------------------------------
    private function getOrCreateRoleId(string $nomRole): int
    {
        $db = Config::getConnexion();
        $q = $db->prepare('SELECT idRole FROM role WHERE nomRole = :nom LIMIT 1');
        $q->execute([':nom' => $nomRole]);
        $id = $q->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $ins = $db->prepare('INSERT INTO role (nomRole) VALUES (:nom)');
        $ins->execute([':nom' => $nomRole]);
        return (int) $db->lastInsertId();
    }
}

// ==================================================================
// Point d'entrée JSON (routeur) — appelle les méthodes du contrôleur
// ==================================================================
header('Content-Type: application/json; charset=utf-8');

function rep($ok, $message = '', $extra = [])
{
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function champ(string $n): string
{
    return trim($_POST[$n] ?? '');
}

$ctrl = new AuthController();
$action = $_GET['action'] ?? '';

// CSRF sur les POST (sauf lecture session)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== 'session') {
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrf_validate($token)) {
        rep(false, 'Jeton de sécurité invalide. Rechargez la page.');
    }
}
if ($action !== 'session' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    rep(false, 'Méthode invalide.');
}

try {
    switch ($action) {

        case 'session':
            if (empty($_SESSION['idUser'])) {
                rep(false, '', ['csrf' => csrf_token()]);
            }
            $user = $ctrl->getUserById((int) $_SESSION['idUser']);
            if (!$user) {
                $_SESSION = [];
                session_destroy();
                rep(false, '', ['csrf' => csrf_token()]);
            }
            $roles = $ctrl->getRoles($user->getIdUser());
            $_SESSION['roles'] = $roles;
            rep(true, '', [
                'user'  => $user->toPublicArray(),
                'roles' => $roles,
                'csrf'  => csrf_token(),
            ]);

        case 'inscription':
            $nom = champ('nom');
            $prenom = champ('prenom');
            $email = champ('email');
            $telephone = champ('telephone');
            $adresse = champ('adresse');
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm'] ?? '';

            if ($nom === '' || $prenom === '') {
                rep(false, 'Nom et prénom obligatoires.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                rep(false, 'Email invalide.');
            }
            if (!preg_match('/^[0-9+ ]{8,15}$/', $telephone)) {
                rep(false, 'Téléphone invalide.');
            }
            if (strlen($password) < 8) {
                rep(false, 'Mot de passe : 8 caractères minimum.');
            }
            if ($password !== $confirm) {
                rep(false, 'Les mots de passe ne correspondent pas.');
            }
            if ($ctrl->emailExiste($email)) {
                rep(false, 'Cet email est déjà utilisé.');
            }

            $rolesAutorises = ['Utilisateur', 'Conducteur'];
            $rolesChoisis = array_values(array_intersect($rolesAutorises, (array) ($_POST['roles'] ?? [])));
            if (!$rolesChoisis) {
                rep(false, 'Choisissez au moins un rôle : Utilisateur ou Conducteur.');
            }

            $user = new User(
                $nom,
                $prenom,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $telephone,
                $adresse
            );
            $ctrl->ajouterUser($user, $rolesChoisis);
            rep(true, 'Compte créé ! Vous pouvez vous connecter.');

        case 'connexion':
            $email = champ('email');
            $password = $_POST['password'] ?? '';
            $user = $ctrl->getUserByEmail($email);

            if ($user && strlen($user->getPassword()) < 60) {
                rep(false, 'Colonne password trop courte. ALTER TABLE appuser MODIFY password VARCHAR(255);');
            }
            if (!$user || !password_verify($password, $user->getPassword())) {
                rep(false, 'Email ou mot de passe incorrect.');
            }
            if (strtolower(trim($user->getStatut())) !== 'actif') {
                rep(false, 'Votre compte est désactivé.');
            }

            session_regenerate_id(true);
            $_SESSION['idUser'] = $user->getIdUser();
            $_SESSION['last_activity'] = time();
            $roles = $ctrl->getRoles($user->getIdUser());
            $_SESSION['roles'] = $roles;

            rep(true, 'Connexion réussie.', ['roles' => $roles, 'csrf' => csrf_token()]);

        case 'profil':
            if (empty($_SESSION['idUser'])) {
                rep(false, 'Veuillez vous connecter.');
            }
            $donnees = [
                'nom'       => champ('nom'),
                'prenom'    => champ('prenom'),
                'telephone' => champ('telephone'),
                'adresse'   => champ('adresse'),
                'password'  => $_POST['password'] ?? '',
            ];
            if ($donnees['nom'] === '' || $donnees['prenom'] === '') {
                rep(false, 'Nom et prénom obligatoires.');
            }
            if (!preg_match('/^[0-9+ ]{8,15}$/', $donnees['telephone'])) {
                rep(false, 'Téléphone invalide.');
            }
            if ($donnees['password'] !== '' && strlen($donnees['password']) < 8) {
                rep(false, 'Mot de passe : 8 caractères minimum.');
            }
            $ctrl->modifierProfil((int) $_SESSION['idUser'], $donnees);
            rep(true, 'Profil mis à jour.');

        case 'deconnexion':
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
            rep(true, 'Déconnecté.');

        default:
            rep(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    rep(false, 'Erreur serveur : ' . $e->getMessage());
}
