<?php
/**
 * CONTROLLER admin — comme personnesC.php
 * Toutes les requêtes SQL admin sont ICI.
 * Contrôle d'accès (rôle admin) à chaque requête.
 */
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Admin.php';

class AdminController
{
    // ------------------------------------------------------------------
    // Rôles d'un utilisateur
    // ------------------------------------------------------------------
    public function getRoles(int $idUser): array
    {
        $sql = 'SELECT r.nomRole FROM role r
                JOIN userrole ur ON ur.idRole = r.idRole
                WHERE ur.idUser = :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $idUser]);
        return $query->fetchAll(PDO::FETCH_COLUMN);
    }

    public function estAdmin(int $idUser): bool
    {
        foreach ($this->getRoles($idUser) as $nom) {
            if (stripos($nom, 'admin') !== false) {
                return true;
            }
        }
        return false;
    }

    public function getUserById(int $id): ?Admin
    {
        $sql = 'SELECT * FROM appuser WHERE idUser = :id LIMIT 1';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $id]);
        $row = $query->fetch();
        return $row ? Admin::fromArray($row) : null;
    }

    // ------------------------------------------------------------------
    // Liste des utilisateurs (READ)
    // ------------------------------------------------------------------
    public function getUtilisateurs(string $recherche = '', string $statut = ''): array
    {
        $sql = 'SELECT u.idUser, u.nom, u.prenom, u.email, u.telephone, u.adresse,
                       u.dateInscription, u.statut, u.emailVerifie,
                       GROUP_CONCAT(r.idRole) AS roleIds,
                       GROUP_CONCAT(r.nomRole SEPARATOR \', \') AS roles
                FROM appuser u
                LEFT JOIN userrole ur ON ur.idUser = u.idUser
                LEFT JOIN role r ON r.idRole = ur.idRole
                WHERE (u.nom LIKE :q OR u.prenom LIKE :q2 OR u.email LIKE :q3 OR u.telephone LIKE :q4)';
        $like = '%' . $recherche . '%';
        $params = [':q' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
        if ($statut !== '') {
            $sql .= ' AND LOWER(u.statut) = :statut';
            $params[':statut'] = $statut;
        }
        $sql .= ' GROUP BY u.idUser ORDER BY u.idUser DESC';

        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    // ------------------------------------------------------------------
    // Stats dashboard
    // ------------------------------------------------------------------
    public function getStats(): array
    {
        $db = Config::getConnexion();
        $total    = (int) $db->query('SELECT COUNT(*) FROM appuser')->fetchColumn();
        $actifs   = (int) $db->query("SELECT COUNT(*) FROM appuser WHERE LOWER(statut) = 'actif'")->fetchColumn();
        $mois     = (int) $db->query("SELECT COUNT(*) FROM appuser WHERE dateInscription >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();
        $verifies = (int) $db->query('SELECT COUNT(*) FROM appuser WHERE emailVerifie = 1')->fetchColumn();
        $parRole  = $db->query(
            'SELECT r.nomRole, COUNT(ur.idUser) AS n FROM role r
             LEFT JOIN userrole ur ON ur.idRole = r.idRole
             GROUP BY r.idRole, r.nomRole'
        )->fetchAll();
        $derniers = $db->query(
            'SELECT idUser, nom, prenom, email, dateInscription, statut
             FROM appuser ORDER BY idUser DESC LIMIT 5'
        )->fetchAll();
        return [
            'total' => $total, 'actifs' => $actifs, 'inactifs' => $total - $actifs,
            'mois' => $mois, 'verifies' => $verifies, 'parRole' => $parRole, 'derniers' => $derniers,
        ];
    }

    // ------------------------------------------------------------------
    // Email déjà pris ?
    // ------------------------------------------------------------------
    public function emailPris(string $email, int $exceptId = 0): bool
    {
        $sql = 'SELECT COUNT(*) FROM appuser WHERE email = :email AND idUser <> :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':email' => $email, ':id' => $exceptId]);
        return (int) $query->fetchColumn() > 0;
    }

    // ------------------------------------------------------------------
    // Ajouter / modifier utilisateur (CREATE / UPDATE)
    // ------------------------------------------------------------------
    public function enregistrerUtilisateur(Admin $admin, array $roleIds): int
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            if ($admin->getIdUser() === 0) {
                $sql = 'INSERT INTO appuser
                        (nom, prenom, email, password, telephone, adresse, dateInscription, statut, emailVerifie)
                        VALUES (:nom, :prenom, :email, :password, :telephone, :adresse, :dateInscription, :statut, :emailVerifie)';
                $query = $db->prepare($sql);
                $query->execute([
                    ':nom' => $admin->getNom(), ':prenom' => $admin->getPrenom(), ':email' => $admin->getEmail(),
                    ':password' => $admin->getPassword(), // déjà hashé
                    ':telephone' => $admin->getTelephone(), ':adresse' => $admin->getAdresse(),
                    ':dateInscription' => date('Y-m-d'),
                    ':statut' => $admin->getStatut(), ':emailVerifie' => $admin->getEmailVerifie(),
                ]);
                $idUser = (int) $db->lastInsertId();
            } else {
                $idUser = $admin->getIdUser();
                $sql = 'UPDATE appuser SET nom=:nom, prenom=:prenom, email=:email,
                        telephone=:telephone, adresse=:adresse, statut=:statut, emailVerifie=:emailVerifie';
                $params = [
                    ':nom' => $admin->getNom(), ':prenom' => $admin->getPrenom(), ':email' => $admin->getEmail(),
                    ':telephone' => $admin->getTelephone(), ':adresse' => $admin->getAdresse(),
                    ':statut' => $admin->getStatut(), ':emailVerifie' => $admin->getEmailVerifie(),
                    ':id' => $idUser,
                ];
                if ($admin->getPassword() !== '') {
                    $sql .= ', password=:password';
                    $params[':password'] = $admin->getPassword(); // déjà hashé
                }
                $sql .= ' WHERE idUser=:id';
                $db->prepare($sql)->execute($params);
            }
            $this->majRoles($idUser, $roleIds);
            $db->commit();
            return $idUser;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    private function majRoles(int $idUser, array $roleIds): void
    {
        $db = Config::getConnexion();
        $db->prepare('DELETE FROM userrole WHERE idUser = :id')->execute([':id' => $idUser]);
        $ins = $db->prepare('INSERT INTO userrole (idUser, idRole) VALUES (:idUser, :idRole)');
        foreach (array_unique(array_map('intval', $roleIds)) as $idRole) {
            if ($idRole > 0) {
                $ins->execute([':idUser' => $idUser, ':idRole' => $idRole]);
            }
        }
    }

    // ------------------------------------------------------------------
    // Changer statut
    // ------------------------------------------------------------------
    public function changerStatut(int $id, string $statut): bool
    {
        $sql = 'UPDATE appuser SET statut = :statut WHERE idUser = :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        return $query->execute([':statut' => $statut, ':id' => $id]);
    }

    // ------------------------------------------------------------------
    // Supprimer utilisateur (DELETE)
    // ------------------------------------------------------------------
    public function supprimerUtilisateur(int $id): void
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM userrole WHERE idUser = :id')->execute([':id' => $id]);
            $db->prepare('DELETE FROM appuser WHERE idUser = :id')->execute([':id' => $id]);
            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // Rôles CRUD
    // ------------------------------------------------------------------
    public function getRolesList(): array
    {
        $sql = 'SELECT r.idRole, r.nomRole, COUNT(ur.idUser) AS nbUsers
                FROM role r
                LEFT JOIN userrole ur ON ur.idRole = r.idRole
                GROUP BY r.idRole, r.nomRole
                ORDER BY r.idRole';
        $db = Config::getConnexion();
        return $db->query($sql)->fetchAll();
    }

    public function roleExiste(string $nom, int $exceptId = 0): bool
    {
        $sql = 'SELECT COUNT(*) FROM role WHERE nomRole = :nom AND idRole <> :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':nom' => $nom, ':id' => $exceptId]);
        return (int) $query->fetchColumn() > 0;
    }

    public function enregistrerRole(int $id, string $nom): bool
    {
        $db = Config::getConnexion();
        if ($id) {
            $query = $db->prepare('UPDATE role SET nomRole = :nom WHERE idRole = :id');
            return $query->execute([':nom' => $nom, ':id' => $id]);
        }
        $query = $db->prepare('INSERT INTO role (nomRole) VALUES (:nom)');
        return $query->execute([':nom' => $nom]);
    }

    public function nbUtilisateursRole(int $id): int
    {
        $sql = 'SELECT COUNT(*) FROM userrole WHERE idRole = :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $id]);
        return (int) $query->fetchColumn();
    }

    public function supprimerRole(int $id): bool
    {
        $sql = 'DELETE FROM role WHERE idRole = :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        return $query->execute([':id' => $id]);
    }
}

// ==================================================================
// Point d'entrée JSON + garde admin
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

$ctrl = new AdminController();

if (empty($_SESSION['idUser'])) {
    rep(false, 'Veuillez vous connecter.', ['code' => 'connexion']);
}

$idMoi = (int) $_SESSION['idUser'];
if (!$ctrl->estAdmin($idMoi)) {
    unset($_SESSION['roles']);
    rep(false, 'Accès réservé aux administrateurs.', ['code' => 'interdit']);
}
$_SESSION['roles'] = $ctrl->getRoles($idMoi);

$action = $_GET['action'] ?? '';
$writes = [
    'utilisateur_enregistrer', 'utilisateur_statut', 'utilisateur_supprimer',
    'role_enregistrer', 'role_supprimer',
];
if (in_array($action, $writes, true)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        rep(false, 'Méthode invalide.');
    }
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrf_validate($token)) {
        rep(false, 'Jeton de sécurité invalide. Rechargez la page.');
    }
}

try {
    switch ($action) {
        case 'moi':
            $u = $ctrl->getUserById($idMoi);
            rep(true, '', [
                'nom' => ($u ? $u->getPrenom() : '') . ' ' . ($u ? $u->getNom() : ''),
                'idUser' => $idMoi,
                'roles' => $_SESSION['roles'],
                'csrf' => csrf_token(),
            ]);

        case 'stats':
            rep(true, '', ['stats' => $ctrl->getStats(), 'csrf' => csrf_token()]);

        case 'utilisateurs':
            rep(true, '', [
                'utilisateurs' => $ctrl->getUtilisateurs(trim($_GET['q'] ?? ''), strtolower(trim($_GET['statut'] ?? ''))),
                'moi' => $idMoi,
                'csrf' => csrf_token(),
            ]);

        case 'roles':
            rep(true, '', ['roles' => $ctrl->getRolesList(), 'csrf' => csrf_token()]);

        case 'utilisateur_enregistrer':
            $d = [
                'idUser' => (int) champ('idUser'),
                'nom' => champ('nom'),
                'prenom' => champ('prenom'),
                'email' => champ('email'),
                'telephone' => champ('telephone'),
                'adresse' => champ('adresse'),
                'statut' => champ('statut') === 'inactif' ? 'inactif' : 'actif',
                'emailVerifie' => isset($_POST['emailVerifie']) ? 1 : 0,
                'password' => $_POST['password'] ?? '',
            ];
            $roleIds = (isset($_POST['roles']) && is_array($_POST['roles'])) ? $_POST['roles'] : [];

            if ($d['nom'] === '' || $d['prenom'] === '') {
                rep(false, 'Nom et prénom obligatoires.');
            }
            if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                rep(false, 'Email invalide.');
            }
            if (!preg_match('/^[0-9+ ]{8,15}$/', $d['telephone'])) {
                rep(false, 'Téléphone invalide.');
            }
            if (!$d['idUser'] && strlen($d['password']) < 8) {
                rep(false, 'Mot de passe : 8 caractères minimum.');
            }
            if ($d['idUser'] && $d['password'] !== '' && strlen($d['password']) < 8) {
                rep(false, 'Mot de passe : 8 caractères minimum.');
            }
            if ($ctrl->emailPris($d['email'], $d['idUser'])) {
                rep(false, 'Cet email est déjà utilisé.');
            }
            if ($d['idUser'] === $idMoi && $d['statut'] === 'inactif') {
                rep(false, 'Vous ne pouvez pas désactiver votre propre compte.');
            }
            if ($d['idUser'] === $idMoi) {
                $keep = false;
                foreach ($ctrl->getRolesList() as $role) {
                    if (in_array($role['idRole'], $roleIds) && stripos($role['nomRole'], 'admin') !== false) {
                        $keep = true;
                    }
                }
                if (!$keep) {
                    rep(false, 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
                }
            }
            $admin = new Admin(
                $d['nom'], $d['prenom'], $d['email'],
                $d['password'] !== '' ? password_hash($d['password'], PASSWORD_DEFAULT) : '',
                $d['telephone'], $d['adresse'], $d['statut'], $d['emailVerifie'],
                '', $d['idUser']
            );
            $ctrl->enregistrerUtilisateur($admin, $roleIds);
            rep(true, $d['idUser'] ? 'Utilisateur modifié.' : 'Utilisateur créé.');

        case 'utilisateur_statut':
            $idUser = (int) champ('idUser');
            $statut = champ('statut') === 'inactif' ? 'inactif' : 'actif';
            if ($idUser === $idMoi && $statut === 'inactif') {
                rep(false, 'Vous ne pouvez pas désactiver votre propre compte.');
            }
            $ctrl->changerStatut($idUser, $statut);
            rep(true, 'Statut mis à jour.');

        case 'utilisateur_supprimer':
            $idUser = (int) champ('idUser');
            if ($idUser === $idMoi) {
                rep(false, 'Vous ne pouvez pas supprimer votre propre compte.');
            }
            $ctrl->supprimerUtilisateur($idUser);
            rep(true, 'Utilisateur supprimé.');

        case 'role_enregistrer':
            $idRole = (int) champ('idRole');
            $nomRole = champ('nomRole');
            if ($nomRole === '' || strlen($nomRole) > 50) {
                rep(false, 'Nom du rôle invalide (1 à 50 caractères).');
            }
            if ($ctrl->roleExiste($nomRole, $idRole)) {
                rep(false, 'Ce rôle existe déjà.');
            }
            $ctrl->enregistrerRole($idRole, $nomRole);
            rep(true, $idRole ? 'Rôle modifié.' : 'Rôle créé.');

        case 'role_supprimer':
            $idRole = (int) champ('idRole');
            if ($ctrl->nbUtilisateursRole($idRole) > 0) {
                rep(false, 'Impossible : des utilisateurs ont encore ce rôle.');
            }
            $ctrl->supprimerRole($idRole);
            rep(true, 'Rôle supprimé.');

        default:
            rep(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    rep(false, 'Erreur serveur : ' . $e->getMessage());
}
