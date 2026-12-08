<?php
declare(strict_types=1);

/**
 * models/FideliteHistoriqueModel.php
 * Représente UNE ligne de la table `points_historique` (+ jointure `appuser`).
 */
class FideliteHistoriqueModel
{
    private int $idHistorique = 0;
    private int $idUser = 0;
    private string $libelle = '';
    private int $points = 0;
    private string $dateOperation = '';
    private string $nom = '';
    private string $prenom = '';
    private string $email = '';

    public function __construct() {}

    public function getIdHistorique(): int { return $this->idHistorique; }
    public function getIdUser(): int { return $this->idUser; }
    public function getLibelle(): string { return $this->libelle; }
    public function getPoints(): int { return $this->points; }
    public function getDateOperation(): string { return $this->dateOperation; }
    public function getDateHistorique(): string { return $this->dateOperation; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getEmail(): string { return $this->email; }

    public function setIdHistorique(int $v): void { $this->idHistorique = $v; }
    public function setIdUser(int $v): void { $this->idUser = $v; }
    public function setLibelle(string $v): void { $this->libelle = $v; }
    public function setPoints(int $v): void { $this->points = $v; }
    public function setDateOperation(string $v): void { $this->dateOperation = $v; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setPrenom(string $v): void { $this->prenom = $v; }
    public function setEmail(string $v): void { $this->email = $v; }

    public static function fromArray(array $row): self
    {
        $h = new self();
        $h->setIdHistorique((int) ($row['idHistorique'] ?? 0));
        $h->setIdUser((int) ($row['idUser'] ?? 0));
        $h->setLibelle((string) ($row['libelle'] ?? ''));
        $h->setPoints((int) ($row['points'] ?? 0));
        $h->setDateOperation((string) ($row['dateOperation'] ?? ($row['dateHistorique'] ?? '')));
        $h->setNom((string) ($row['nom'] ?? ''));
        $h->setPrenom((string) ($row['prenom'] ?? ''));
        $h->setEmail((string) ($row['email'] ?? ''));
        return $h;
    }
}
