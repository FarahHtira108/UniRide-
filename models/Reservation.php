<?php
/**
 * MODEL Reservation — même structure que User / Vehicule (comme personnes.php)
 * Attributs + constructeur + getters/setters uniquement.
 * AUCUNE requête SQL ici (elles sont dans ReservationController).
 */
class Reservation
{
    // ---------- attributs ----------
    private int $idReservation = 0;
    private int $idUser = 0;
    private int $idTrip = 0;
    private string $dateReservation = '';
    private int $nbPlaces = 1;
    private string $statut = 'en_attente';

    // champs d'affichage remplis par les jointures (pas dans la table reservation)
    private string $client = '';
    private string $trajet = '';
    private string $dateDepart = '';
    private float $prix = 0;
    private string $statutPaiement = '';

    // ---------- constructeur ----------
    public function __construct(
        int $idUser = 0,
        int $idTrip = 0,
        int $nbPlaces = 1,
        string $statut = 'en_attente',
        string $dateReservation = '',
        int $idReservation = 0,
        string $client = '',
        string $trajet = '',
        string $dateDepart = '',
        float $prix = 0,
        string $statutPaiement = ''
    ) {
        $this->idUser = $idUser;
        $this->idTrip = $idTrip;
        $this->nbPlaces = $nbPlaces;
        $this->statut = $statut;
        $this->dateReservation = $dateReservation;
        $this->idReservation = $idReservation;
        $this->client = $client;
        $this->trajet = $trajet;
        $this->dateDepart = $dateDepart;
        $this->prix = $prix;
        $this->statutPaiement = $statutPaiement;
    }

    // ---------- getters ----------
    public function getIdReservation(): int { return $this->idReservation; }
    public function getIdUser(): int { return $this->idUser; }
    public function getIdTrip(): int { return $this->idTrip; }
    public function getDateReservation(): string { return $this->dateReservation; }
    public function getNbPlaces(): int { return $this->nbPlaces; }
    public function getStatut(): string { return $this->statut; }
    public function getClient(): string { return $this->client; }
    public function getTrajet(): string { return $this->trajet; }
    public function getDateDepart(): string { return $this->dateDepart; }
    public function getPrix(): float { return $this->prix; }
    public function getStatutPaiement(): string { return $this->statutPaiement; }
    public function getMontantTotal(): float { return round($this->prix * $this->nbPlaces, 2); }

    // ---------- setters ----------
    public function setIdReservation(int $v): void { $this->idReservation = $v; }
    public function setIdUser(int $v): void { $this->idUser = $v; }
    public function setIdTrip(int $v): void { $this->idTrip = $v; }
    public function setDateReservation(string $v): void { $this->dateReservation = $v; }
    public function setNbPlaces(int $v): void { $this->nbPlaces = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setClient(string $v): void { $this->client = $v; }
    public function setTrajet(string $v): void { $this->trajet = $v; }
    public function setDateDepart(string $v): void { $this->dateDepart = $v; }
    public function setPrix(float $v): void { $this->prix = $v; }
    public function setStatutPaiement(string $v): void { $this->statutPaiement = $v; }

    // créer un objet Reservation à partir d'une ligne SQL (tableau)
    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['idUser'] ?? 0),
            (int) ($row['idTrip'] ?? 0),
            (int) ($row['nbPlaces'] ?? 1),
            (string) ($row['statut'] ?? 'en_attente'),
            (string) ($row['dateReservation'] ?? ''),
            (int) ($row['idReservation'] ?? 0),
            (string) ($row['client'] ?? ''),
            (string) ($row['trajet'] ?? ''),
            (string) ($row['dateDepart'] ?? ''),
            (float) ($row['prix'] ?? 0),
            (string) ($row['statutPaiement'] ?? '')
        );
    }

    // tableau pour le JSON
    public function toArray(): array
    {
        return [
            'idReservation'   => $this->idReservation,
            'idUser'          => $this->idUser,
            'idTrip'          => $this->idTrip,
            'dateReservation' => $this->dateReservation,
            'nbPlaces'        => $this->nbPlaces,
            'statut'          => $this->statut,
            'client'          => $this->client,
            'trajet'          => $this->trajet,
            'dateDepart'      => $this->dateDepart,
            'prix'            => $this->prix,
            'montantTotal'    => $this->getMontantTotal(),
            'statutPaiement'  => $this->statutPaiement,
        ];
    }
}
