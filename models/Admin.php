<?php
/**
 * MODEL Admin — même structure que User (comme personnes.php)
 * Attributs + constructeur + getters/setters uniquement.
 * AUCUNE requête SQL ici.
 */
class Admin
{
    // ---------- attributs (portées comme dans l'exemple) ----------
    private int $idUser = 0;
    public string $nom = '';
    protected string $prenom = '';
    private string $email = '';
    private string $password = '';
    private string $telephone = '';
    private string $adresse = '';
    private string $dateInscription = '';
    private string $statut = 'actif';
    private int $emailVerifie = 0;

    // ---------- constructeur ----------
    public function __construct(
        string $nom = '',
        string $prenom = '',
        string $email = '',
        string $password = '',
        string $telephone = '',
        string $adresse = '',
        string $statut = 'actif',
        int $emailVerifie = 0,
        string $dateInscription = '',
        int $idUser = 0
    ) {
        $this->idUser = $idUser;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
        $this->password = $password;
        $this->telephone = $telephone;
        $this->adresse = $adresse;
        $this->statut = $statut;
        $this->emailVerifie = $emailVerifie;
        $this->dateInscription = $dateInscription;
    }

    // ---------- getters ----------
    public function getIdUser(): int { return $this->idUser; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getEmail(): string { return $this->email; }
    public function getPassword(): string { return $this->password; }
    public function getTelephone(): string { return $this->telephone; }
    public function getAdresse(): string { return $this->adresse; }
    public function getDateInscription(): string { return $this->dateInscription; }
    public function getStatut(): string { return $this->statut; }
    public function getEmailVerifie(): int { return $this->emailVerifie; }

    // ---------- setters ----------
    public function setIdUser(int $v): void { $this->idUser = $v; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setPrenom(string $v): void { $this->prenom = $v; }
    public function setEmail(string $v): void { $this->email = $v; }
    public function setPassword(string $v): void { $this->password = $v; }
    public function setTelephone(string $v): void { $this->telephone = $v; }
    public function setAdresse(string $v): void { $this->adresse = $v; }
    public function setDateInscription(string $v): void { $this->dateInscription = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setEmailVerifie(int $v): void { $this->emailVerifie = $v; }

    // créer un objet Admin à partir d'une ligne SQL (tableau)
    public static function fromArray(array $row): self
    {
        return new self(
            (string) ($row['nom'] ?? ''),
            (string) ($row['prenom'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['password'] ?? ''),
            (string) ($row['telephone'] ?? ''),
            (string) ($row['adresse'] ?? ''),
            (string) ($row['statut'] ?? 'actif'),
            (int) ($row['emailVerifie'] ?? 0),
            (string) ($row['dateInscription'] ?? ''),
            (int) ($row['idUser'] ?? 0)
        );
    }

    // tableau public (sans mot de passe) pour le JSON
    public function toPublicArray(): array
    {
        return [
            'idUser'          => $this->idUser,
            'nom'             => $this->nom,
            'prenom'          => $this->prenom,
            'email'           => $this->email,
            'telephone'       => $this->telephone,
            'adresse'         => $this->adresse,
            'dateInscription' => $this->dateInscription,
            'statut'          => $this->statut,
            'emailVerifie'    => $this->emailVerifie,
        ];
    }
}
