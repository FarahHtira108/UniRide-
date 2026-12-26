<?php
/**
 * models/FideliteCompteModel.php
 * Représente UN compte fidélité (+ infos utilisateur quand la requête fait une jointure).
 */
class FideliteCompteModel
{
    private int $idUser = 0;
    private int $points = 0;
    private string $niveau = 'BRONZE';       // BRONZE | ARGENT | OR
    private string $nom = '';
    private string $prenom = '';
    private string $email = '';
    private int $progression = 0;            // % dans le niveau courant (calculé par le contrôleur)
    private int $pointsRestants = 0;         // points avant le niveau suivant (calculé par le contrôleur)
    private string $prochainNiveau = '';     // '' si niveau max (calculé par le contrôleur)

    public function __construct() {}

    // ---------------- GETTERS ----------------
    public function getIdUser(): int { return $this->idUser; }
    public function getPoints(): int { return $this->points; }
    public function getNiveau(): string { return $this->niveau; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getEmail(): string { return $this->email; }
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
        return $c;
    }
}
