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
        $avecEquipements = $this->assurerTablesEquipements();
        $db->beginTransaction();
        try {
            if ($avecEquipements) {
                // on retire explicitement les associations équipements (en plus du ON DELETE CASCADE)
                $db->prepare('DELETE FROM vehicule_equipement WHERE idVehicule = :id')->execute([':id' => $id]);
            }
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

    // ---------- Équipements du véhicule (tables equipement + vehicule_equipement) ----------

    /**
     * Crée les tables si db/equipements.sql n'a pas encore été importé (sans effet sinon).
     * Ne lève jamais d'exception : en cas d'échec (droits MySQL), les équipements sont simplement
     * indisponibles et le reste du module véhicules continue de fonctionner.
     */
    public function assurerTablesEquipements(): bool
    {
        static $etat = null;
        if ($etat !== null) {
            return $etat;
        }
        try {
            $db = Config::getConnexion();
            $db->exec('CREATE TABLE IF NOT EXISTS equipement (
                idEquipement int(11) NOT NULL AUTO_INCREMENT,
                libelle varchar(100) NOT NULL,
                PRIMARY KEY (idEquipement),
                UNIQUE KEY uq_equipement_libelle (libelle)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci');
            $db->exec('CREATE TABLE IF NOT EXISTS vehicule_equipement (
                idVehicule int(11) NOT NULL,
                idEquipement int(11) NOT NULL,
                PRIMARY KEY (idVehicule, idEquipement),
                KEY fk_ve_equipement (idEquipement),
                CONSTRAINT fk_ve_vehicule FOREIGN KEY (idVehicule) REFERENCES vehicule (idVehicule) ON DELETE CASCADE,
                CONSTRAINT fk_ve_equipement FOREIGN KEY (idEquipement) REFERENCES equipement (idEquipement) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci');
            if ((int) $db->query('SELECT COUNT(*) FROM equipement')->fetchColumn() === 0) {
                $db->exec("INSERT INTO equipement (libelle) VALUES
                    ('Climatisation'), ('Airbags'), ('Ceintures de sécurité'), ('GPS'), ('Wi-Fi'), ('Coffre spacieux')");
            }
            $etat = true;
        } catch (PDOException $e) {
            error_log('[UniRide] Tables équipements indisponibles : ' . $e->getMessage());
            $etat = false;
        }
        return $etat;
    }

    /** @return array<int,array{idEquipement:int,libelle:string}> catalogue des équipements */
    public function getEquipements(): array
    {
        if (!$this->assurerTablesEquipements()) {
            return [];
        }
        $rows = Config::getConnexion()->query('SELECT idEquipement, libelle FROM equipement ORDER BY idEquipement')->fetchAll();
        return array_map(fn($r) => ['idEquipement' => (int) $r['idEquipement'], 'libelle' => $r['libelle']], $rows);
    }

    /**
     * Équipements de plusieurs véhicules en une seule requête.
     * @param int[] $idsVehicules
     * @return array<int,int[]> idVehicule => [idEquipement, ...]
     */
    public function getEquipementsParVehicules(array $idsVehicules): array
    {
        if (!$idsVehicules || !$this->assurerTablesEquipements()) {
            return [];
        }
        $in = implode(',', array_fill(0, count($idsVehicules), '?'));
        $q = Config::getConnexion()->prepare(
            "SELECT idVehicule, idEquipement FROM vehicule_equipement WHERE idVehicule IN ($in) ORDER BY idEquipement"
        );
        $q->execute(array_values($idsVehicules));
        $res = [];
        foreach ($q->fetchAll() as $r) {
            $res[(int) $r['idVehicule']][] = (int) $r['idEquipement'];
        }
        return $res;
    }

    /**
     * Valide la liste envoyée par le formulaire (equipements[]).
     * @return array [int[] ids valides sans doublon, ?string message d'erreur]
     */
    public function validerEquipements($brut): array
    {
        if ($brut === null || $brut === '' || $brut === []) {
            return [[], null];
        }
        if (!is_array($brut)) {
            return [[], 'Équipements invalides.'];
        }
        $existants = array_column($this->getEquipements(), 'idEquipement');
        $ids = [];
        foreach ($brut as $v) {
            if (!is_scalar($v) || !ctype_digit((string) $v) || !in_array((int) $v, $existants, true)) {
                return [[], 'Équipement invalide.'];
            }
            $ids[(int) $v] = (int) $v;
        }
        return [array_values($ids), null];
    }

    /** Remplace les équipements d'un véhicule par la liste donnée (liste vide = tout retirer). */
    public function enregistrerEquipements(int $idVehicule, array $ids): void
    {
        if (!$this->assurerTablesEquipements()) {
            return;
        }
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM vehicule_equipement WHERE idVehicule = :id')->execute([':id' => $idVehicule]);
            $ins = $db->prepare('INSERT INTO vehicule_equipement (idVehicule, idEquipement) VALUES (:v, :e)');
            foreach ($ids as $e) {
                $ins->execute([':v' => $idVehicule, ':e' => $e]);
            }
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            throw $e;
        }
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

    // ---------- Identification du véhicule par IA (Gemini gratuit ou Claude, vision) ----------

    private const IA_MODELES = ['gemini' => 'gemini-3.5-flash-lite', 'claude' => 'claude-sonnet-4-6'];
    private const IA_URLS = [
        'gemini' => 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
        'claude' => 'https://api.anthropic.com/v1/messages',
    ];

    private function configIA(): array
    {
        $cfg = ['fournisseur' => 'gemini', 'api_key' => '', 'model' => '', 'api_url' => '', 'timeout' => 40, 'cainfo' => ''];
        $fichier = __DIR__ . '/../config_ai.php';
        if (is_file($fichier)) {
            $lu = include $fichier;
            if (is_array($lu)) {
                $cfg = array_merge($cfg, $lu);
            }
        }
        $cfg['fournisseur'] = strtolower(trim((string) $cfg['fournisseur']));
        if (!isset(self::IA_MODELES[$cfg['fournisseur']])) {
            $cfg['fournisseur'] = 'gemini';
        }
        $f = $cfg['fournisseur'];
        $cfg['api_key'] = trim((string) $cfg['api_key']);
        if ($cfg['api_key'] === '') {
            $cfg['api_key'] = trim((string) getenv($f === 'gemini' ? 'GEMINI_API_KEY' : 'ANTHROPIC_API_KEY'));
        }
        if (trim((string) $cfg['model']) === '') {
            $cfg['model'] = self::IA_MODELES[$f];
        }
        if (trim((string) $cfg['api_url']) === '') {
            $cfg['api_url'] = $f === 'gemini' ? sprintf(self::IA_URLS['gemini'], rawurlencode($cfg['model'])) : self::IA_URLS['claude'];
        }
        return $cfg;
    }

    /** Réduit l'image (max 1280 px, JPEG) pour un envoi rapide ; sinon envoie le fichier tel quel. */
    private function imagePourIA(string $chemin, string $mime): array
    {
        $brut = (string) file_get_contents($chemin);
        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($brut);
            if ($src !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                $ratio = min(1, 1280 / max($w, $h));
                $nw = max(1, (int) round($w * $ratio));
                $nh = max(1, (int) round($h * $ratio));
                $dst = imagecreatetruecolor($nw, $nh);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                ob_start();
                imagejpeg($dst, null, 85);
                $jpeg = ob_get_clean();
                imagedestroy($src);
                imagedestroy($dst);
                if ($jpeg) {
                    return [base64_encode($jpeg), 'image/jpeg'];
                }
            }
        }
        return [base64_encode($brut), $mime];
    }

    private function nettoyerTexteIA($v, int $min, int $max, bool $chiffres): string
    {
        $v = trim(strip_tags((string) $v));
        $v = preg_replace($chiffres ? '/[^\p{L}0-9 \-]/u' : '/[^\p{L} \-]/u', '', $v);
        $v = trim(preg_replace('/\s+/u', ' ', $v));
        $v = mb_substr($v, 0, $max);
        return mb_strlen($v) >= $min ? $v : '';
    }

    /** POST JSON via cURL. @return array [code HTTP, réponse décodée|null, n° erreur cURL, texte erreur cURL] */
    private function posterJson(array $cfg, array $entetes, array $corps): array
    {
        $ch = curl_init($cfg['api_url']);
        $opts = [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) $cfg['timeout'],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => array_merge(['content-type: application/json'], $entetes),
            CURLOPT_POSTFIELDS => json_encode($corps, JSON_UNESCAPED_UNICODE),
        ];
        if (!empty($cfg['cainfo'])) {
            $opts[CURLOPT_CAINFO] = $cfg['cainfo'];
        }
        curl_setopt_array($ch, $opts);
        $brut = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $errtxt = curl_error($ch);
        curl_close($ch);
        return [$code, $brut === false ? null : json_decode((string) $brut, true), $errno, $errtxt];
    }

    private function messageErreurIA(string $f, int $code, string $detail): string
    {
        error_log('[UniRide IA] ' . $f . ' HTTP ' . $code . ' : ' . $detail);
        $d = strtolower($detail);
        if ($code === 401 || $code === 403 || ($code === 400 && (strpos($d, 'api key') !== false || strpos($d, 'api_key') !== false))) {
            return 'La clé API est invalide ou refusée (voir config_ai.php).';
        }
        if ($code === 429) {
            return "Quota gratuit atteint ou service saturé. Patientez une minute puis réessayez.";
        }
        if ($code === 404) {
            return "Modèle IA introuvable : vérifiez 'model' dans config_ai.php.";
        }
        if ($code === 400 && strpos($d, 'credit') !== false) {
            return 'Le crédit du compte API est épuisé.';
        }
        if ($code === 503 || $code === 529) {
            return "Le service d'analyse est surchargé. Réessayez dans un instant.";
        }
        return "L'analyse a échoué (erreur $code).";
    }

    private const IA_CONSIGNE = "Tu identifies les véhicules routiers sur des photos pour un formulaire de covoiturage. "
        . "Sois honnête : si tu n'es pas sûr de la marque ou du modèle, laisse la chaîne vide plutôt que d'inventer. "
        . "Appuie-toi sur la calandre, les phares, le logo, la silhouette et les badges visibles. "
        . "Types : citadine (petite voiture urbaine), berline, SUV (inclut crossover et 4x4), "
        . "monospace (minivan), utilitaire (camionnette, fourgon, pick-up). "
        . "Couleur : tiens compte de l'éclairage (nuit, ombre, reflets) et donne la couleur réelle la plus probable de la carrosserie. "
        . "Plaque : ne la transcris que si tu la lis nettement, caractère par caractère ; sinon laisse vide. "
        . "Écris-la avec des chiffres et lettres latines uniquement, séparés par des espaces ; "
        . "sur une plaque tunisienne, le mot arabe « تونس » s'écrit TUN (ex : 123 TUN 4567). "
        . "Places : nombre de places assises habituel de ce modèle (conducteur compris). "
        . "Année : année de mise en circulation estimée d'après le design de la génération visible.";

    /** Appel Gemini (Google AI Studio). @return array ['in'=>array] ou ['err'=>string] */
    private function appelerGemini(array $cfg, string $b64, string $media): array
    {
        $corps = [
            'systemInstruction' => ['parts' => [['text' => self::IA_CONSIGNE]]],
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['inlineData' => ['mimeType' => $media, 'data' => $b64]],
                    ['text' => "Identifie ce véhicule. Réponds uniquement par un objet JSON avec exactement ces clés : "
                        . "\"vehicule_visible\" (booléen : true seulement si un véhicule routier est clairement visible), "
                        . "\"marque\" (ex: Peugeot, chaîne vide si incertain), \"modele\" (ex: 208, chaîne vide si incertain), "
                        . "\"couleur\" (couleur principale en français, minuscules, 1 ou 2 mots), "
                        . "\"type\" (l'une de : citadine, berline, SUV, monospace, utilitaire, inconnu), "
                        . "\"confiance\" (haute, moyenne ou faible), "
                        . "\"plaque_lisible\" (booléen : true seulement si tu lis la plaque sans doute), "
                        . "\"immatriculation\" (texte de la plaque, chaîne vide si illisible), "
                        . "\"nb_places\" (entier de 1 à 9, 0 si inconnu), "
                        . "\"annee\" (entier : année estimée, 0 si inconnue)."],
                ],
            ]],
            'generationConfig' => ['temperature' => 0.1, 'maxOutputTokens' => 600, 'responseMimeType' => 'application/json'],
        ];
        [$code, $rep, $errno, $errtxt] = $this->posterJson($cfg, ['x-goog-api-key: ' . $cfg['api_key']], $corps);
        if ($rep === null && $errno) {
            return ['err' => $this->messageReseauIA($errno, $errtxt)];
        }
        if ($code !== 200 || !is_array($rep)) {
            return ['err' => $this->messageErreurIA('gemini', $code, is_array($rep) ? (string) ($rep['error']['message'] ?? '') : '')];
        }
        $texte = '';
        foreach (($rep['candidates'][0]['content']['parts'] ?? []) as $part) {
            if (isset($part['text']) && empty($part['thought'])) {
                $texte .= $part['text'];
            }
        }
        $texte = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($texte)));
        $in = json_decode($texte, true);
        if (!is_array($in) && preg_match('/\{.*\}/s', $texte, $m)) {
            $in = json_decode($m[0], true);
        }
        return is_array($in) ? ['in' => $in] : ['err' => "La réponse de l'IA est inexploitable."];
    }

    /** Appel Claude (Anthropic). @return array ['in'=>array] ou ['err'=>string] */
    private function appelerClaude(array $cfg, string $b64, string $media): array
    {
        $corps = [
            'model' => $cfg['model'],
            'max_tokens' => 400,
            'system' => self::IA_CONSIGNE,
            'tools' => [[
                'name' => 'fiche_vehicule',
                'description' => 'Enregistre les caractéristiques du véhicule visible sur la photo.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'vehicule_visible' => ['type' => 'boolean', 'description' => 'true seulement si un véhicule routier est clairement visible.'],
                        'marque' => ['type' => 'string', 'description' => 'Marque (ex: Peugeot). Chaîne vide si incertain.'],
                        'modele' => ['type' => 'string', 'description' => 'Modèle (ex: 208). Chaîne vide si incertain.'],
                        'couleur' => ['type' => 'string', 'description' => 'Couleur principale en français, minuscules, un ou deux mots.'],
                        'type' => ['type' => 'string', 'enum' => array_merge(self::TYPES, ['inconnu'])],
                        'confiance' => ['type' => 'string', 'enum' => ['haute', 'moyenne', 'faible']],
                        'plaque_lisible' => ['type' => 'boolean', 'description' => 'true seulement si la plaque est lue sans doute.'],
                        'immatriculation' => ['type' => 'string', 'description' => 'Texte de la plaque (lettres latines/chiffres), vide si illisible.'],
                        'nb_places' => ['type' => 'integer', 'description' => 'Places assises habituelles du modèle (1 à 9), 0 si inconnu.'],
                        'annee' => ['type' => 'integer', 'description' => 'Année de mise en circulation estimée, 0 si inconnue.'],
                    ],
                    'required' => ['vehicule_visible', 'marque', 'modele', 'couleur', 'type', 'confiance', 'plaque_lisible', 'immatriculation', 'nb_places', 'annee'],
                ],
            ]],
            'tool_choice' => ['type' => 'tool', 'name' => 'fiche_vehicule'],
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $media, 'data' => $b64]],
                    ['type' => 'text', 'text' => 'Identifie ce véhicule : marque, modèle, couleur et type.'],
                ],
            ]],
        ];
        [$code, $rep, $errno, $errtxt] = $this->posterJson($cfg, ['x-api-key: ' . $cfg['api_key'], 'anthropic-version: 2023-06-01'], $corps);
        if ($rep === null && $errno) {
            return ['err' => $this->messageReseauIA($errno, $errtxt)];
        }
        if ($code !== 200 || !is_array($rep)) {
            return ['err' => $this->messageErreurIA('claude', $code, is_array($rep) ? (string) ($rep['error']['message'] ?? '') : '')];
        }
        foreach (($rep['content'] ?? []) as $bloc) {
            if (($bloc['type'] ?? '') === 'tool_use' && ($bloc['name'] ?? '') === 'fiche_vehicule' && is_array($bloc['input'] ?? null)) {
                return ['in' => $bloc['input']];
            }
        }
        return ['err' => "La réponse de l'IA est inexploitable."];
    }

    private function messageReseauIA(int $errno, string $errtxt): string
    {
        error_log('[UniRide IA] cURL ' . $errno . ' : ' . $errtxt);
        if ($errno === 60 || $errno === 77) {
            return "Certificat SSL introuvable : renseignez 'cainfo' dans config_ai.php.";
        }
        return "Le service d'analyse est injoignable (vérifiez la connexion Internet).";
    }

    /**
     * Envoie la photo à l'IA et renvoie les champs détectés.
     * @return array ['ok'=>bool, 'message'=>string, 'data'=>array, 'confiance'=>string]
     */
    public function identifierVehicule(string $cheminImage): array
    {
        $manuel = ' Vous pouvez remplir les champs manuellement.';
        $cfg = $this->configIA();
        if ($cfg['api_key'] === '') {
            return ['ok' => false, 'message' => "L'identification par IA n'est pas encore configurée (clé API manquante dans config_ai.php)." . $manuel];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'message' => "L'extension PHP cURL n'est pas activée sur le serveur." . $manuel];
        }

        // limite simple par session : 15 analyses toutes les 10 minutes
        $maintenant = time();
        $hist = array_filter($_SESSION['ia_hist'] ?? [], fn($t) => $t > $maintenant - 600);
        if (count($hist) >= 15) {
            return ['ok' => false, 'message' => 'Trop d\'analyses en peu de temps. Réessayez dans quelques minutes.' . $manuel];
        }
        $hist[] = $maintenant;
        $_SESSION['ia_hist'] = array_values($hist);

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($cheminImage);
        [$b64, $media] = $this->imagePourIA($cheminImage, $mime);

        $res = $cfg['fournisseur'] === 'claude'
            ? $this->appelerClaude($cfg, $b64, $media)
            : $this->appelerGemini($cfg, $b64, $media);
        if (isset($res['err'])) {
            return ['ok' => false, 'message' => $res['err'] . $manuel];
        }
        $in = $res['in'];

        // On ne fait jamais confiance au texte de l'IA : on le nettoie comme le formulaire le ferait
        $type = '';
        foreach (self::TYPES as $t) {
            if (strcasecmp($t, trim((string) ($in['type'] ?? ''))) === 0) {
                $type = $t;
            }
        }
        $data = [
            'marque' => $this->nettoyerTexteIA($in['marque'] ?? '', 2, 50, true),
            'modele' => $this->nettoyerTexteIA($in['modele'] ?? '', 1, 50, true),
            'couleur' => mb_strtolower($this->nettoyerTexteIA($in['couleur'] ?? '', 2, 30, false)),
            'typeVehicule' => $type,
        ];

        // Immatriculation : seulement si l'IA affirme la lire nettement ; même format que le formulaire
        $plaque = '';
        $lisible = $in['plaque_lisible'] ?? false;
        if ($lisible === true || $lisible === 'true') {
            $plaque = strtoupper(trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 \-]/', ' ', (string) ($in['immatriculation'] ?? '')))));
            if (!preg_match('/^[A-Z0-9 \-]{4,20}$/', $plaque)) {
                $plaque = '';
            }
        }
        $places = (int) ($in['nb_places'] ?? 0);
        $annee = (int) ($in['annee'] ?? 0);
        $estimations = [];
        if ($places >= 1 && $places <= 9) {
            $data['nbPlaces'] = (string) $places;
            $estimations[] = 'nombre de places';
        }
        if ($annee >= 1990 && $annee <= (int) date('Y') + 1) {
            $data['annee'] = (string) $annee;
            $estimations[] = 'année';
        }
        if ($plaque !== '') {
            $data['immatriculation'] = $plaque;
        }
        $confiance = in_array($in['confiance'] ?? '', ['haute', 'moyenne', 'faible'], true) ? $in['confiance'] : 'faible';

        $visible = $in['vehicule_visible'] ?? false;
        if ($visible === 'false' || !$visible || !array_filter($data)) {
            return ['ok' => false, 'message' => "Aucun véhicule n'a pu être reconnu sur cette photo." . $manuel];
        }
        $message = $confiance === 'faible'
            ? 'Détection peu fiable : vérifiez et corrigez les champs avant d\'enregistrer.'
            : 'Informations détectées par l\'IA : vérifiez-les et modifiez-les si besoin avant d\'enregistrer.';
        if (in_array('', [$data['marque'], $data['modele']], true)) {
            $message .= ' Certains champs n\'ont pas pu être déterminés : complétez-les.';
        }
        if ($plaque !== '') {
            $message .= ' Relisez bien l\'immatriculation lue sur la photo.';
        }
        if ($estimations) {
            $liste = array_map(fn($e) => $e === 'année' ? 'l\'année' : 'le ' . $e, $estimations);
            $phrase = ucfirst(implode(' et ', $liste));
            $message .= ' ' . $phrase . (count($estimations) > 1 ? ' sont des estimations' : ' est une estimation') . ' à confirmer.';
        }
        return ['ok' => true, 'message' => $message, 'data' => $data, 'confiance' => $confiance];
    }

    // ---------- Calendrier de disponibilité (colonne vehicule.disponibilites : liste JSON de créneaux) ----------
    // Créneau : {"id":1,"date":"2026-12-10","debut":"08:00","fin":"18:00","etat":"disponible|indisponible"}

    public const DISPO_ETATS = ['disponible', 'indisponible'];
    private const DISPO_MAX = 500;        // créneaux maximum par véhicule
    private const DISPO_MAX_JOURS = 62;   // jours maximum par enregistrement

    /** Message clair pour l'utilisateur (colonne absente = script db/disponibilites.sql non exécuté) */
    public function messageErreurDispo(PDOException $e): string
    {
        if ((int) ($e->errorInfo[1] ?? 0) === 1054 || $e->getCode() === '42S22') {
            return "La colonne « disponibilites » n'existe pas encore dans la table vehicule. "
                . "Exécutez le script db/disponibilites.sql dans phpMyAdmin (base uniride > onglet SQL).";
        }
        error_log('[UniRide dispo] ' . $e->getMessage());
        return 'Erreur de base de données : impossible de traiter les disponibilités.';
    }

    public function getDisponibilites(int $idVehicule, bool $verrou = false): array
    {
        $q = Config::getConnexion()->prepare(
            'SELECT disponibilites FROM vehicule WHERE idVehicule = :id' . ($verrou ? ' FOR UPDATE' : '')
        );
        $q->execute([':id' => $idVehicule]);
        $json = $q->fetchColumn();
        $brut = $json ? json_decode((string) $json, true) : [];
        $liste = [];
        foreach ((is_array($brut) ? $brut : []) as $c) {
            if (is_array($c) && isset($c['id'], $c['date'], $c['debut'], $c['fin'], $c['etat'])
                && in_array($c['etat'], self::DISPO_ETATS, true)) {
                $liste[] = ['id' => (int) $c['id'], 'date' => (string) $c['date'], 'debut' => (string) $c['debut'],
                            'fin' => (string) $c['fin'], 'etat' => $c['etat']];
            }
        }
        usort($liste, fn($a, $b) => strcmp($a['date'] . $a['debut'], $b['date'] . $b['debut']));
        return $liste;
    }

    private function sauverDisponibilites(int $idVehicule, array $liste): void
    {
        $json = json_encode(array_values($liste), JSON_UNESCAPED_UNICODE);
        if (strlen($json) > 60000) {
            throw new Exception('Trop de créneaux enregistrés pour ce véhicule.');
        }
        Config::getConnexion()->prepare('UPDATE vehicule SET disponibilites = :d WHERE idVehicule = :id')
            ->execute([':d' => $json, ':id' => $idVehicule]);
    }

    private function dateValide(string $d): bool
    {
        $x = DateTime::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }

    private function heureValide(string $h): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h);
    }

    /**
     * Crée un créneau par date, ou modifie le créneau $idDispo (une seule date).
     * @return string|null message d'erreur, ou null si tout est enregistré
     */
    public function enregistrerDisponibilites(int $idVehicule, int $idDispo, array $dates, string $etat, string $debut, string $fin): ?string
    {
        if (!in_array($etat, self::DISPO_ETATS, true)) {
            return 'État invalide.';
        }
        if (!$this->heureValide($debut) || !$this->heureValide($fin)) {
            return 'Heures invalides (format HH:MM).';
        }
        if ($debut >= $fin) {
            return "L'heure de fin doit être après l'heure de début.";
        }
        $dates = array_values(array_unique(array_filter(array_map('trim', $dates), fn($d) => $d !== '')));
        if (!$dates) {
            return 'Sélectionnez au moins un jour dans le calendrier.';
        }
        if (count($dates) > self::DISPO_MAX_JOURS) {
            return 'Sélectionnez au maximum ' . self::DISPO_MAX_JOURS . ' jours à la fois.';
        }
        $aujourdhui = date('Y-m-d');
        foreach ($dates as $d) {
            if (!$this->dateValide($d)) {
                return 'Date invalide.';
            }
            if ($d < $aujourdhui) {
                return 'Impossible de définir une disponibilité sur un jour passé.';
            }
        }
        if ($idDispo > 0 && count($dates) !== 1) {
            return 'Une modification concerne un seul jour.';
        }

        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $existants = $this->getDisponibilites($idVehicule, true);   // verrou : évite deux écritures simultanées
            $idMax = 0;
            foreach ($existants as $c) {
                $idMax = max($idMax, $c['id']);
            }
            $autres = $existants;
            if ($idDispo > 0) {
                $autres = array_values(array_filter($existants, fn($c) => $c['id'] !== $idDispo));
                if (count($autres) === count($existants)) {
                    $db->rollBack();
                    return 'Créneau introuvable.';
                }
            }
            foreach ($dates as $d) {
                foreach ($autres as $c) {
                    if ($c['date'] === $d && $debut < $c['fin'] && $fin > $c['debut']) {
                        $db->rollBack();
                        return 'Chevauchement avec un créneau existant le ' . date('d/m/Y', strtotime($d))
                            . ' (' . $c['debut'] . ' - ' . $c['fin'] . ').';
                    }
                }
            }
            $nouveaux = [];
            foreach ($dates as $d) {
                $nouveaux[] = ['id' => $idDispo > 0 ? $idDispo : ++$idMax, 'date' => $d, 'debut' => $debut, 'fin' => $fin, 'etat' => $etat];
            }
            if (count($autres) + count($nouveaux) > self::DISPO_MAX) {
                $db->rollBack();
                return 'Limite de ' . self::DISPO_MAX . ' créneaux atteinte pour ce véhicule : supprimez d\'anciens créneaux.';
            }
            $this->sauverDisponibilites($idVehicule, array_merge($autres, $nouveaux));
            $db->commit();
            return null;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /** @return bool false si le créneau n'existe pas */
    public function supprimerDisponibilite(int $idVehicule, int $idDispo): bool
    {
        $db = Config::getConnexion();
        $db->beginTransaction();
        try {
            $existants = $this->getDisponibilites($idVehicule, true);
            $reste = array_values(array_filter($existants, fn($c) => $c['id'] !== $idDispo));
            if (count($reste) === count($existants)) {
                $db->rollBack();
                return false;
            }
            $this->sauverDisponibilites($idVehicule, $reste);
            $db->commit();
            return true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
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
$actionsConducteur = ['mes_vehicules', 'vehicule_enregistrer', 'vehicule_supprimer', 'identifier_photo',
    'dispo_lister', 'dispo_enregistrer', 'dispo_supprimer'];
$actionsAdmin = ['admin_vehicules', 'admin_statut', 'admin_supprimer'];
$ecritures = ['vehicule_enregistrer', 'vehicule_supprimer', 'admin_statut', 'admin_supprimer', 'identifier_photo',
    'dispo_enregistrer', 'dispo_supprimer'];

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
                'equipements' => $ctrl->getEquipements(),
                'csrf' => csrf_token(),
            ]);

        case 'mes_vehicules':
            $mesVehicules = $ctrl->getVehiculesByUser($idMoi);
            $equipParVehicule = $ctrl->getEquipementsParVehicules(array_map(fn($v) => $v->getIdVehicule(), $mesVehicules));
            $liste = array_map(function ($v) use ($ctrl, $equipParVehicule) {
                $a = $v->toArray();
                $a['photo'] = $ctrl->getPhotoPrincipale($v->getIdVehicule());
                $a['equipements'] = $equipParVehicule[$v->getIdVehicule()] ?? [];
                return $a;
            }, $mesVehicules);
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
            [$idsEquipements, $erreurEquipements] = $ctrl->validerEquipements($_POST['equipements'] ?? null);
            if ($erreurEquipements) {
                $erreurs['equipements'] = $erreurEquipements;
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
                $ctrl->enregistrerEquipements($id, $idsEquipements);
                if ($aPhoto) {
                    $ctrl->enregistrerPhoto($id, $_FILES['photo']);
                }
                rep(true, 'Véhicule modifié.');
            }
            $nouvelId = $ctrl->ajouterVehicule($v);
            $ctrl->enregistrerEquipements($nouvelId, $idsEquipements);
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

        case 'identifier_photo':
            $f = $_FILES['photo'] ?? null;
            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                rep(false, "Choisissez d'abord une photo du véhicule.");
            }
            $erreurPhoto = $ctrl->validerPhoto($f);
            if ($erreurPhoto) {
                rep(false, $erreurPhoto);
            }
            $res = $ctrl->identifierVehicule($f['tmp_name']);
            rep($res['ok'], $res['message'], ['vehicule' => $res['data'] ?? null, 'confiance' => $res['confiance'] ?? null]);

        case 'dispo_lister':
        case 'dispo_enregistrer':
        case 'dispo_supprimer':
            $idV = (int) ($action === 'dispo_lister' ? ($_GET['idVehicule'] ?? 0) : champ('idVehicule'));
            $vDispo = $ctrl->getVehiculeById($idV);
            if (!$vDispo || $vDispo->getIdUser() !== $idMoi) {
                rep(false, 'Action non autorisée.');   // un conducteur ne gère que ses véhicules
            }
            try {
                if ($action === 'dispo_lister') {
                    rep(true, '', ['disponibilites' => $ctrl->getDisponibilites($idV), 'csrf' => csrf_token()]);
                }
                if ($action === 'dispo_supprimer') {
                    if (!$ctrl->supprimerDisponibilite($idV, (int) champ('idDispo'))) {
                        rep(false, 'Créneau introuvable.');
                    }
                    rep(true, 'Disponibilité supprimée.', ['disponibilites' => $ctrl->getDisponibilites($idV)]);
                }
                $idDispo = (int) champ('idDispo');
                $erreurDispo = $ctrl->enregistrerDisponibilites(
                    $idV, $idDispo, explode(',', champ('dates')), champ('etat'), champ('debut'), champ('fin')
                );
                if ($erreurDispo) {
                    rep(false, $erreurDispo);
                }
                rep(true, $idDispo > 0 ? 'Disponibilité modifiée.' : 'Disponibilités enregistrées.',
                    ['disponibilites' => $ctrl->getDisponibilites($idV)]);
            } catch (PDOException $e) {
                rep(false, $ctrl->messageErreurDispo($e), ['code' => 'dispo_erreur']);
            }

        default:
            rep(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    rep(false, 'Erreur serveur : ' . $e->getMessage());
}
