<?php
/**
 * MODEL Paiement — même structure que User / Vehicule (comme personnes.php)
 * Attributs + constructeur + getters/setters uniquement.
 * AUCUNE requête SQL ici (elles sont dans PaiementController).
 */
class Paiement
{
    // ---------- attributs ----------
    private int $idPaiement = 0;
    private int $idReservation = 0;
    private float $montant = 0;
    private string $datePaiement = '';
    private string $modePaiement = '';
    private string $statut = 'paye';

    // champs d'affichage remplis par les jointures
    private string $client = '';
    private string $trajet = '';

    // ---------- constructeur ----------
    public function __construct(
        int $idReservation = 0,
        float $montant = 0,
        string $modePaiement = '',
        string $statut = 'paye',
        string $datePaiement = '',
        int $idPaiement = 0,
        string $client = '',
        string $trajet = ''
    ) {
        $this->idReservation = $idReservation;
        $this->montant = $montant;
        $this->modePaiement = $modePaiement;
        $this->statut = $statut;
        $this->datePaiement = $datePaiement;
        $this->idPaiement = $idPaiement;
        $this->client = $client;
        $this->trajet = $trajet;
    }

    // ---------- getters ----------
    public function getIdPaiement(): int { return $this->idPaiement; }
    public function getIdReservation(): int { return $this->idReservation; }
    public function getMontant(): float { return $this->montant; }
    public function getDatePaiement(): string { return $this->datePaiement; }
    public function getModePaiement(): string { return $this->modePaiement; }
    public function getStatut(): string { return $this->statut; }
    public function getClient(): string { return $this->client; }
    public function getTrajet(): string { return $this->trajet; }

    // ---------- setters ----------
    public function setIdPaiement(int $v): void { $this->idPaiement = $v; }
    public function setIdReservation(int $v): void { $this->idReservation = $v; }
    public function setMontant(float $v): void { $this->montant = $v; }
    public function setDatePaiement(string $v): void { $this->datePaiement = $v; }
    public function setModePaiement(string $v): void { $this->modePaiement = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setClient(string $v): void { $this->client = $v; }
    public function setTrajet(string $v): void { $this->trajet = $v; }

    // créer un objet Paiement à partir d'une ligne SQL (tableau)
    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['idReservation'] ?? 0),
            (float) ($row['montant'] ?? 0),
            (string) ($row['modePaiement'] ?? ''),
            (string) ($row['statut'] ?? 'paye'),
            (string) ($row['datePaiement'] ?? ''),
            (int) ($row['idPaiement'] ?? 0),
            (string) ($row['client'] ?? ''),
            (string) ($row['trajet'] ?? '')
        );
    }

    // tableau pour le JSON
    public function toArray(): array
    {
        return [
            'idPaiement'    => $this->idPaiement,
            'idReservation' => $this->idReservation,
            'montant'       => $this->montant,
            'datePaiement'  => $this->datePaiement,
            'modePaiement'  => $this->modePaiement,
            'statut'        => $this->statut,
            'client'        => $this->client,
            'trajet'        => $this->trajet,
        ];
    }
}
