<?php

class Vehicule
{

    private int $idVehicule = 0;
    private string $marque = '';
    private string $modele = '';
    private string $immatriculation = '';
    private string $couleur = '';
    private int $annee = 0;
    private int $nbPlaces = 0;
    private string $typeVehicule = '';
    private string $statut = 'disponible';
    private int $idUser = 0;
    private string $proprietaire = ''; // rempli par la jointure (back-office)

    public function __construct(
        string $marque = '',
        string $modele = '',
        string $immatriculation = '',
        string $couleur = '',
        int $annee = 0,
        int $nbPlaces = 0,
        string $typeVehicule = '',
        string $statut = 'disponible',
        int $idUser = 0,
        int $idVehicule = 0,
        string $proprietaire = ''
    ) {
        $this->marque = $marque;
        $this->modele = $modele;
        $this->immatriculation = $immatriculation;
        $this->couleur = $couleur;
        $this->annee = $annee;
        $this->nbPlaces = $nbPlaces;
        $this->typeVehicule = $typeVehicule;
        $this->statut = $statut;
        $this->idUser = $idUser;
        $this->idVehicule = $idVehicule;
        $this->proprietaire = $proprietaire;
    }


    public function getIdVehicule(): int { return $this->idVehicule; }
    public function getMarque(): string { return $this->marque; }
    public function getModele(): string { return $this->modele; }
    public function getImmatriculation(): string { return $this->immatriculation; }
    public function getCouleur(): string { return $this->couleur; }
    public function getAnnee(): int { return $this->annee; }
    public function getNbPlaces(): int { return $this->nbPlaces; }
    public function getTypeVehicule(): string { return $this->typeVehicule; }
    public function getStatut(): string { return $this->statut; }
    public function getIdUser(): int { return $this->idUser; }
    public function getProprietaire(): string { return $this->proprietaire; }


    public function setIdVehicule(int $v): void { $this->idVehicule = $v; }
    public function setMarque(string $v): void { $this->marque = $v; }
    public function setModele(string $v): void { $this->modele = $v; }
    public function setImmatriculation(string $v): void { $this->immatriculation = $v; }
    public function setCouleur(string $v): void { $this->couleur = $v; }
    public function setAnnee(int $v): void { $this->annee = $v; }
    public function setNbPlaces(int $v): void { $this->nbPlaces = $v; }
    public function setTypeVehicule(string $v): void { $this->typeVehicule = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setIdUser(int $v): void { $this->idUser = $v; }
    public function setProprietaire(string $v): void { $this->proprietaire = $v; }

    public static function fromArray(array $row): self
    {
        return new self(
            (string) ($row['marque'] ?? ''),
            (string) ($row['modele'] ?? ''),
            (string) ($row['immatriculation'] ?? ''),
            (string) ($row['couleur'] ?? ''),
            (int) ($row['annee'] ?? 0),
            (int) ($row['nbPlaces'] ?? 0),
            (string) ($row['typeVehicule'] ?? ''),
            (string) ($row['statut'] ?? 'disponible'),
            (int) ($row['idUser'] ?? 0),
            (int) ($row['idVehicule'] ?? 0),
            (string) ($row['proprietaire'] ?? '')
        );
    }


    public function toArray(): array
    {
        return [
            'idVehicule'      => $this->idVehicule,
            'marque'          => $this->marque,
            'modele'          => $this->modele,
            'immatriculation' => $this->immatriculation,
            'couleur'         => $this->couleur,
            'annee'           => $this->annee,
            'nbPlaces'        => $this->nbPlaces,
            'typeVehicule'    => $this->typeVehicule,
            'statut'          => $this->statut,
            'idUser'          => $this->idUser,
            'proprietaire'    => $this->proprietaire,
        ];
    }
}
