<?php
declare(strict_types=1);

/**
 * models/OffreModel.php
 * Représente UNE offre de la table `offre` (+ données jointes depuis `offre_utilisation`).
 */
class OffreModel
{
    private int $idOffre = 0;
    private string $code = '';
    private string $description = '';
    private int $pourcentage = 0;
    private string $dateExpiration = '';
    private ?int $maxUtilisations = null;    // null = illimité
    private string $statut = 'ACTIF';        // ACTIF | DESACTIVE
    private int $nbUtilisations = 0;         // agrégat via LEFT JOIN offre_utilisation
    private bool $dejaUtilisee = false;      // jointure offre_utilisation pour l'utilisateur courant
    private string $statutAffiche = 'ACTIF'; // ACTIF | EXPIRE | EPUISE | DESACTIVE

    public function __construct() {}

    // ---------------- GETTERS ----------------
    public function getIdOffre(): int { return $this->idOffre; }
    public function getCode(): string { return $this->code; }
    public function getDescription(): string { return $this->description; }
    public function getPourcentage(): int { return $this->pourcentage; }
    public function getDateExpiration(): string { return $this->dateExpiration; }
    public function getMaxUtilisations(): ?int { return $this->maxUtilisations; }
    public function getStatut(): string { return $this->statut; }
    public function getNbUtilisations(): int { return $this->nbUtilisations; }
    public function isDejaUtilisee(): bool { return $this->dejaUtilisee; }
    public function getStatutAffiche(): string { return $this->statutAffiche; }

    // ---------------- SETTERS ----------------
    public function setIdOffre(int $v): void { $this->idOffre = $v; }
    public function setCode(string $v): void { $this->code = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setPourcentage(int $v): void { $this->pourcentage = $v; }
    public function setDateExpiration(string $v): void { $this->dateExpiration = $v; }
    public function setMaxUtilisations(?int $v): void { $this->maxUtilisations = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setNbUtilisations(int $v): void { $this->nbUtilisations = $v; }
    public function setDejaUtilisee(bool $v): void { $this->dejaUtilisee = $v; }
    public function setStatutAffiche(string $v): void { $this->statutAffiche = $v; }

    // ---------------- LIGNE SQL -> OBJET ----------------
    public static function fromArray(array $row): self
    {
        $o = new self();
        $o->setIdOffre((int) ($row['idOffre'] ?? 0));
        $o->setCode((string) ($row['code'] ?? ''));
        $o->setDescription((string) ($row['description'] ?? ''));
        $o->setPourcentage((int) ($row['pourcentage'] ?? 0));
        $o->setDateExpiration((string) ($row['dateExpiration'] ?? ''));
        $o->setMaxUtilisations(isset($row['maxUtilisations']) && $row['maxUtilisations'] !== '' ? (int) $row['maxUtilisations'] : null);
        $o->setStatut((string) ($row['statut'] ?? 'ACTIF'));
        $o->setNbUtilisations((int) ($row['nbUtilisations'] ?? 0));
        $o->setDejaUtilisee(!empty($row['dejaUtilisee']));
        return $o;
    }
}
