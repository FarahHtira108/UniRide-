<?php
/**
 * controllers/StatController.php
 * Calcul des statistiques (à partir des offres et des comptes déjà chargés).
 */
class StatController
{
    /** Nombre d'offres par statut affiché */
    public function offresParStatut(array $offres): array
    {
        $r = ['ACTIF' => 0, 'EXPIRE' => 0, 'EPUISE' => 0, 'DESACTIVE' => 0];
        foreach ($offres as $o) {
            $r[$o->getStatutAffiche()]++;
        }
        return $r;
    }

    /** Nombre de comptes par niveau */
    public function comptesParNiveau(array $comptes): array
    {
        $r = ['BRONZE' => 0, 'ARGENT' => 0, 'OR' => 0];
        foreach ($comptes as $c) {
            $r[$c->getNiveau()]++;
        }
        return $r;
    }

    /** Utilisations par code, du plus utilisé au moins utilisé */
    public function utilisationsParCode(array $offres): array
    {
        $r = [];
        foreach ($offres as $o) {
            $r[$o->getCode()] = $o->getNbUtilisations();
        }
        arsort($r);
        return $r;
    }
}
