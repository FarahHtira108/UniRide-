<?php
declare(strict_types=1);

/**
 * models/FideliteCompteModel.php
 * Représente UN compte de la table `fidelitecompte` (+ jointure `appuser`, `userrole`, `role`, `offre_utilisation`).
 */
class FideliteCompteModel
{
    private int $idUser = 0;
    private int $points = 0;
    private string $niveau = 'BRONZE';       // BRONZE | ARGENT | OR
    private string $nom = '';
    private string $prenom = '';
    private string $email = '';
    private string $telephone = '';
    private string $statutUser = 'actif';
    private string $roles = '';
    private int $nbOffresUtilisees = 0;
    private int $progression = 0;            // % dans le niveau courant
    private int $pointsRestants = 0;         // points avant le niveau suivant
    private string $prochainNiveau = '';     // '' si niveau max

    public function __construct() {}

    // ---------------- GETTERS ----------------
    public function getIdUser(): int { return $this->idUser; }
    public function getPoints(): int { return $this->points; }
    public function getNiveau(): string { return $this->niveau; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getEmail(): string { return $this->email; }
    public function getTelephone(): string { return $this->telephone; }
    public function getStatutUser(): string { return $this->statutUser; }
    public function getRoles(): string { return $this->roles; }
    public function getNbOffresUtilisees(): int { return $this->nbOffresUtilisees; }
    public function getProgression(): int { return $this->progression; }
    public function getPointsRestants(): int { return $this->pointsRestants; }
    public function getProchainNiveau(): string { return $this->prochainNiveau; }

    // ---------------- SETTERS ----------------
    public function setIdUser(int $v): void { $this->idUser = $v; }
    public function setPoints(int $v): void { $this->points = $v; }
    public function setNiveau(string $v): void { $this->niveau = $v; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setPrenom(string $v): void { $this->prenom = $v; }
    public function setEmail(string $v): void { $this->email = $v; }
    public function setTelephone(string $v): void { $this->telephone = $v; }
    public function setStatutUser(string $v): void { $this->statutUser = $v; }
    public function setRoles(string $v): void { $this->roles = $v; }
    public function setNbOffresUtilisees(int $v): void { $this->nbOffresUtilisees = $v; }
    public function setProgression(int $v): void { $this->progression = $v; }
    public function setPointsRestants(int $v): void { $this->pointsRestants = $v; }
    public function setProchainNiveau(string $v): void { $this->prochainNiveau = $v; }

    // ---------------- LIGNE SQL -> OBJET ----------------
    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setIdUser((int) ($row['idUser'] ?? 0));
        $c->setPoints((int) ($row['points'] ?? 0));
        $c->setNiveau((string) ($row['niveau'] ?? 'BRONZE'));
        $c->setNom((string) ($row['nom'] ?? ''));
        $c->setPrenom((string) ($row['prenom'] ?? ''));
        $c->setEmail((string) ($row['email'] ?? ''));
        $c->setTelephone((string) ($row['telephone'] ?? ''));
        $c->setStatutUser((string) ($row['statut'] ?? 'actif'));
        $c->setRoles((string) ($row['roles'] ?? ''));
        $c->setNbOffresUtilisees((int) ($row['nbOffresUtilisees'] ?? 0));
        return $c;
    }
}
