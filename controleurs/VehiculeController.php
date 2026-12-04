<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Vehicule.php';

class VehiculeController
{
    public const TYPES = ['citadine', 'berline', 'SUV', 'monospace', 'utilitaire'];
    public const STATUTS = ['disponible', 'indisponible', 'en_maintenance'];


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

    private function aRole(array $roles, string $mot): bool
    {
        foreach ($roles as $nom) {
            if (stripos($nom, $mot) !== false) {
                return true;
            }
        }
        return false;
    }

    public function estConducteur(array $roles): bool { return $this->aRole($roles, 'conducteur'); }
    public function estAdmin(array $roles): bool { return $this->aRole($roles, 'admin'); }

    /** Retourne "Prénom Nom" si le compte existe et est actif, sinon null */
    public function getNomSiActif(int $idUser): ?string
    {
        $sql = 'SELECT prenom, nom, statut FROM appuser WHERE idUser = :id LIMIT 1';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $idUser]);
        $row = $query->fetch();
        if (!$row || strtolower(trim($row['statut'])) !== 'actif') {
            return null;
        }
        return $row['prenom'] . ' ' . $row['nom'];
    }

    
    public function getVehiculeById(int $id): ?Vehicule
    {
        $sql = 'SELECT * FROM vehicule WHERE idVehicule = :id LIMIT 1';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':id' => $id]);
        $row = $query->fetch();
        return $row ? Vehicule::fromArray($row) : null;
    }

    /** @return Vehicule[] véhicules d'un conducteur */
    public function getVehiculesByUser(int $idUser): array
    {
        $sql = 'SELECT * FROM vehicule WHERE idUser = :u ORDER BY idVehicule DESC';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([':u' => $idUser]);
        return array_map(fn($r) => Vehicule::fromArray($r), $query->fetchAll());
    }

    /** @return Vehicule[] tous les véhicules (admin) */
    public function getTousVehicules(): array
    {
        $sql = "SELECT v.*, CONCAT(u.prenom, ' ', u.nom) AS proprietaire
                FROM vehicule v LEFT JOIN appuser u ON u.idUser = v.idUser
                ORDER BY v.idVehicule DESC";
        $db = Config::getConnexion();
        $rows = $db->query($sql)->fetchAll();
        return array_map(fn($r) => Vehicule::fromArray($r), $rows);
    }

    public function getStats(): array
    {
        $db = Config::getConnexion();
        $total = (int) $db->query('SELECT COUNT(*) FROM vehicule')->fetchColumn();
        $q = $db->prepare('SELECT COUNT(*) FROM vehicule WHERE statut = :s');
        $q->execute([':s' => 'disponible']);
        $dispo = (int) $q->fetchColumn();
        $q->execute([':s' => 'en_maintenance']);
        $maint = (int) $q->fetchColumn();
        return ['total' => $total, 'disponibles' => $dispo, 'maintenance' => $maint];
    }

        public function valider(array $d, int $ignorerId = 0): array
    {
        $e = [];
        if (!preg_match('/^[\p{L}0-9 \-]{2,50}$/u', $d['marque'])) {
            $e['marque'] = 'Marque : 2 à 50 caractères (lettres, chiffres, espaces, tirets).';
        }
        if (!preg_match('/^[\p{L}0-9 \-]{1,50}$/u', $d['modele'])) {
            $e['modele'] = 'Modèle : 1 à 50 caractères (lettres, chiffres, espaces, tirets).';
        }
        if (!preg_match('/^[A-Z0-9 \-]{4,20}$/', $d['immatriculation'])) {
            $e['immatriculation'] = 'Immatriculation : 4 à 20 caractères (lettres, chiffres, espaces, tirets).';
        }
        if (!preg_match('/^[\p{L} \-]{2,30}$/u', $d['couleur'])) {
            $e['couleur'] = 'Couleur : 2 à 30 lettres.';
        }
        $max = (int) date('Y') + 1;
        if (!ctype_digit($d['annee']) || (int) $d['annee'] < 1990 || (int) $d['annee'] > $max) {
            $e['annee'] = "Année : un nombre entre 1990 et $max.";
        }
        if (!ctype_digit($d['nbPlaces']) || (int) $d['nbPlaces'] < 1 || (int) $d['nbPlaces'] > 9) {
            $e['nbPlaces'] = 'Nombre de places : un nombre entre 1 et 9.';
        }
        if (!in_array($d['typeVehicule'], self::TYPES, true)) {
            $e['typeVehicule'] = 'Type de véhicule invalide.';
        }
        if (!in_array($d['statut'], self::STATUTS, true)) {
            $e['statut'] = 'Statut invalide.';
        }
        if (!$e) {
            $sql = 'SELECT idVehicule FROM vehicule WHERE immatriculation = :i AND idVehicule <> :id LIMIT 1';
            $db = Config::getConnexion();
            $query = $db->prepare($sql);
            $query->execute([':i' => $d['immatriculation'], ':id' => $ignorerId]);
            if ($query->fetch()) {
                $e['immatriculation'] = 'Cette immatriculation existe déjà.';
            }
        }
        return $e;
    }


    public function ajouterVehicule(Vehicule $v): int
    {
        $sql = 'INSERT INTO vehicule (marque, modele, immatriculation, couleur, annee, nbPlaces, typeVehicule, statut, idUser)
                VALUES (:marque, :modele, :immat, :couleur, :annee, :nb, :type, :statut, :idUser)';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            ':marque' => $v->getMarque(), ':modele' => $v->getModele(), ':immat' => $v->getImmatriculation(),
            ':couleur' => $v->getCouleur(), ':annee' => $v->getAnnee(), ':nb' => $v->getNbPlaces(),
            ':type' => $v->getTypeVehicule(), ':statut' => $v->getStatut(), ':idUser' => $v->getIdUser(),
        ]);
        return (int) $db->lastInsertId();
    }

    public function modifierVehicule(Vehicule $v): bool
    {
        $sql = 'UPDATE vehicule SET marque = :marque, modele = :modele, immatriculation = :immat, couleur = :couleur,
                annee = :annee, nbPlaces = :nb, typeVehicule = :type, statut = :statut
                WHERE idVehicule = :id';
        $db = Config::getConnexion();
        $query = $db->prepare($sql);
        return $query->execute([
            ':marque' => $v->getMarque(), ':modele' => $v->getModele(), ':immat' => $v->getImmatriculation(),
            ':couleur' => $v->getCouleur(), ':annee' => $v->getAnnee(), ':nb' => $v->getNbPlaces(),
            ':type' => $v->getTypeVehicule(), ':statut' => $v->getStatut(), ':id' => $v->getIdVehicule(),
        ]);
    }

    public function supprimerVehicule(int $id): bool
    {
        $db = Config::getConnexion();
        $anciennes = $this->getUrlsPhotos($id);
        $db->beginTransaction();
        try {
            // la table vehiculephoto n'a pas de ON DELETE CASCADE : on supprime les photos d'abord
            $db->prepare('DELETE FROM vehiculephoto WHERE idVehicule = :id')->execute([':id' => $id]);
            $ok = $db->prepare('DELETE FROM vehicule WHERE idVehicule = :id')->execute([':id' => $id]);
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            throw $e;
        }
        foreach ($anciennes as $u) {
            $this->supprimerFichier($u);
        }
        return $ok;
    }

    // ---------- Photos du véhicule (table vehiculephoto) ----------
    public const PHOTO_DIR = __DIR__ . '/../uploads/vehicules/';
    public const PHOTO_URL = 'uploads/vehicules/';   // chemin relatif à la racine du projet
    public const PHOTO_MAX = 5 * 1024 * 1024;
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @return string[] */
    public function getUrlsPhotos(int $idVehicule): array
    {
        $q = Config::getConnexion()->prepare('SELECT urlPhoto FROM vehiculephoto WHERE idVehicule = :id');
        $q->execute([':id' => $idVehicule]);
        return $q->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Photo principale (ou la plus récente) d'un véhicule, ou null */
    public function getPhotoPrincipale(int $idVehicule): ?string
    {
        $q = Config::getConnexion()->prepare(
            'SELECT urlPhoto FROM vehiculephoto WHERE idVehicule = :id ORDER BY estPrincipale DESC, idPhoto DESC LIMIT 1'
        );
        $q->execute([':id' => $idVehicule]);
        $u = $q->fetchColumn();
        return $u ? (string) $u : null;
    }

    private function supprimerFichier(string $url): void
    {
        $nom = basename($url);   // basename : empêche toute sortie du dossier d'upload
        $chemin = self::PHOTO_DIR . $nom;
        if ($nom !== '' && is_file($chemin)) {
            @unlink($chemin);
        }
    }

    /** Valide le fichier envoyé. Retourne un message d'erreur ou null (null aussi si aucun fichier). */
    public function validerPhoto(?array $f): ?string
    {
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            return 'La photo est trop volumineuse (5 Mo maximum).';
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return "Échec de l'envoi de la photo.";
        }
        if ($f['size'] > self::PHOTO_MAX) {
            return 'La photo dépasse 5 Mo.';
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) {
            return 'Format de photo invalide (JPG, PNG ou WebP).';
        }
        return null;
    }

    /** Enregistre la photo (remplace l'ancienne) dans uploads/ + table vehiculephoto */
    public function enregistrerPhoto(int $idVehicule, array $f): void
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!is_dir(self::PHOTO_DIR) && !mkdir(self::PHOTO_DIR, 0775, true)) {
            throw new Exception("Impossible de créer le dossier d'upload.");
        }
        $nom = 'v' . $idVehicule . '_' . bin2hex(random_bytes(8)) . '.' . self::PHOTO_TYPES[$mime];
        if (!move_uploaded_file($f['tmp_name'], self::PHOTO_DIR . $nom)) {
            throw new Exception("Impossible d'enregistrer la photo.");
        }
        $anciennes = $this->getUrlsPhotos($idVehicule);
        $db = Config::getConnexion();
        $db->prepare('DELETE FROM vehiculephoto WHERE idVehicule = :id')->execute([':id' => $idVehicule]);
        $db->prepare('INSERT INTO vehiculephoto (idVehicule, urlPhoto, estPrincipale, dateAjout)
                      VALUES (:id, :url, 1, CURDATE())')
           ->execute([':id' => $idVehicule, ':url' => self::PHOTO_URL . $nom]);
        foreach ($anciennes as $u) {
            $this->supprimerFichier($u);
        }
    }

    public function changerStatut(int $id, string $statut): bool
    {
        $db = Config::getConnexion();
        $query = $db->prepare('UPDATE vehicule SET statut = :s WHERE idVehicule = :id');
        return $query->execute([':s' => $statut, ':id' => $id]);
    }
}

header('Content-Type: application/json; charset=utf-8');

function rep($ok, $message = '', $extra = [])
{
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function champ(string $n): string
{
    return trim((string) ($_POST[$n] ?? ''));
}

$ctrl = new VehiculeController();

// 1) connecté ? compte encore actif ?
if (empty($_SESSION['idUser'])) {
    rep(false, 'Veuillez vous connecter.', ['code' => 'connexion']);
}
$idMoi = (int) $_SESSION['idUser'];
$nomMoi = $ctrl->getNomSiActif($idMoi);
if ($nomMoi === null) {
    $_SESSION = [];
    rep(false, 'Veuillez vous connecter.', ['code' => 'connexion']);
}

$roles = $ctrl->getRoles($idMoi);
$_SESSION['roles'] = $roles;
$conducteur = $ctrl->estConducteur($roles);
$admin = $ctrl->estAdmin($roles);

$action = $_GET['action'] ?? '';
$actionsConducteur = ['mes_vehicules', 'vehicule_enregistrer', 'vehicule_supprimer'];
$actionsAdmin = ['admin_vehicules', 'admin_statut', 'admin_supprimer'];
$ecritures = ['vehicule_enregistrer', 'vehicule_supprimer', 'admin_statut', 'admin_supprimer'];

if (in_array($action, $actionsConducteur, true) && !$conducteur) {
    rep(false, 'Accès réservé aux conducteurs.', ['code' => 'interdit']);
}
if (in_array($action, $actionsAdmin, true) && !$admin) {
    rep(false, 'Accès réservé aux administrateurs.', ['code' => 'interdit']);
}


if (in_array($action, $ecritures, true)) {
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

        case 'acces':
            rep(true, '', [
                'nom' => $nomMoi, 'roles' => $roles, 'conducteur' => $conducteur, 'admin' => $admin,
                'types' => VehiculeController::TYPES, 'statuts' => VehiculeController::STATUTS,
                'csrf' => csrf_token(),
            ]);

        case 'mes_vehicules':
            $liste = array_map(function ($v) use ($ctrl) {
                $a = $v->toArray();
                $a['photo'] = $ctrl->getPhotoPrincipale($v->getIdVehicule());
                return $a;
            }, $ctrl->getVehiculesByUser($idMoi));
            rep(true, '', ['vehicules' => $liste, 'csrf' => csrf_token()]);

        case 'vehicule_enregistrer':
            $id = (int) champ('idVehicule');
            $donnees = [
                'marque' => champ('marque'),
                'modele' => champ('modele'),
                'immatriculation' => strtoupper(champ('immatriculation')),
                'couleur' => champ('couleur'),
                'annee' => champ('annee'),
                'nbPlaces' => champ('nbPlaces'),
                'typeVehicule' => champ('typeVehicule'),
                'statut' => champ('statut') ?: 'disponible',
            ];
            if ($id > 0) {
                $existant = $ctrl->getVehiculeById($id);
                if (!$existant || $existant->getIdUser() !== $idMoi) {
                    rep(false, 'Action non autorisée.');   // un conducteur ne touche que ses véhicules
                }
            }
            $erreurs = $ctrl->valider($donnees, $id);
            $erreurPhoto = $ctrl->validerPhoto($_FILES['photo'] ?? null);
            if ($erreurPhoto) {
                $erreurs['photo'] = $erreurPhoto;
            }
            if ($erreurs) {
                rep(false, $erreurs['photo'] ?? 'Veuillez corriger les champs en erreur.', ['erreurs' => $erreurs]);
            }
            $aPhoto = !empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK;
            $v = new Vehicule(
                $donnees['marque'], $donnees['modele'], $donnees['immatriculation'], $donnees['couleur'],
                (int) $donnees['annee'], (int) $donnees['nbPlaces'], $donnees['typeVehicule'],
                $donnees['statut'], $idMoi, $id
            );
            if ($id > 0) {
                $ctrl->modifierVehicule($v);
                if ($aPhoto) {
                    $ctrl->enregistrerPhoto($id, $_FILES['photo']);
                }
                rep(true, 'Véhicule modifié.');
            }
            $nouvelId = $ctrl->ajouterVehicule($v);
            if ($aPhoto) {
                $ctrl->enregistrerPhoto($nouvelId, $_FILES['photo']);
            }
            rep(true, 'Véhicule ajouté.');

        case 'vehicule_supprimer':
            $v = $ctrl->getVehiculeById((int) champ('idVehicule'));
            if (!$v || $v->getIdUser() !== $idMoi) {
                rep(false, 'Action non autorisée.');
            }
            try {
                $ctrl->supprimerVehicule($v->getIdVehicule());
            } catch (PDOException $e) {
                rep(false, 'Suppression impossible : ce véhicule est utilisé ailleurs.');
            }
            rep(true, 'Véhicule supprimé.');


        case 'admin_vehicules':
            $liste = array_map(fn($v) => $v->toArray(), $ctrl->getTousVehicules());
            rep(true, '', ['vehicules' => $liste, 'stats' => $ctrl->getStats(), 'csrf' => csrf_token()]);

        case 'admin_statut':
            $statut = champ('statut');
            if (!in_array($statut, VehiculeController::STATUTS, true)) {
                rep(false, 'Statut invalide.');
            }
            if (!$ctrl->getVehiculeById((int) champ('idVehicule'))) {
                rep(false, 'Véhicule introuvable.');
            }
            $ctrl->changerStatut((int) champ('idVehicule'), $statut);
            rep(true, 'Statut mis à jour.');

        case 'admin_supprimer':
            $v = $ctrl->getVehiculeById((int) champ('idVehicule'));
            if (!$v) {
                rep(false, 'Véhicule introuvable.');
            }
            try {
                $ctrl->supprimerVehicule($v->getIdVehicule());
            } catch (PDOException $e) {
                rep(false, 'Suppression impossible : ce véhicule est utilisé ailleurs.');
            }
            rep(true, 'Véhicule supprimé.');

        default:
            rep(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    rep(false, 'Erreur serveur : ' . $e->getMessage());
}
