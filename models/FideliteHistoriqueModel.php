<?php
/**
 * models/FideliteHistoriqueModel.php
 * Représente UNE ligne de l'historique des points d'un utilisateur.
 */
class FideliteHistoriqueModel
{
    private int $idHistorique = 0;
    private int $idUser = 0;
    private string $libelle = '';
    private int $points = 0;
    private string $dateHistorique = '';

    public function __construct() {}

    public function getIdHistorique(): int { return $this->idHistorique; }
    public function getIdUser(): int { return $this->idUser; }
    public function getLibelle(): string { return $this->libelle; }
    public function getPoints(): int { return $this->points; }
    public function getDateHistorique(): string { return $this->dateHistorique; }

    public function setIdHistorique(int $v): void { $this->idHistorique = $v; }
    public function setIdUser(int $v): void { $this->idUser = $v; }
    public function setLibelle(string $v): void { $this->libelle = $v; }
    public function setPoints(int $v): void { $this->points = $v; }
    public function setDateHistorique(string $v): void { $this->dateHistorique = $v; }

    public static function fromArray(array $row): self
    {
        $h = new self();
        $h->setIdHistorique((int) ($row['idHistorique'] ?? 0));
        $h->setIdUser((int) ($row['idUser'] ?? 0));
        $h->setLibelle((string) ($row['libelle'] ?? ''));
        $h->setPoints((int) ($row['points'] ?? 0));
        $h->setDateHistorique((string) ($row['dateHistorique'] ?? ''));
        return $h;
    }
}
