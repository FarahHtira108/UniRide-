
<?php

class AIService
{
    public function __construct()
    {
        // Aucun abonnement ou clé API nécessaire.
    }

    public function genererDescription(
        string $depart,
        string $arrivee,
        string $date
    ): string {

        $depart = trim($depart);
        $arrivee = trim($arrivee);

        if ($depart === '' || $arrivee === '') {
            throw new Exception("Les lieux du trajet sont obligatoires.");
        }

        // Formatage de la date
        $dateObj = DateTime::createFromFormat('!Y-m-d', $date);

        if ($dateObj !== false) {
            $dateFormatee = $dateObj->format('d/m/Y');
        } else {
            $dateFormatee = $date;
        }

        // Modèles de descriptions
        $descriptions = [
            "Trajet de $depart vers $arrivee le $dateFormatee. Voyage confortable, départ ponctuel et places disponibles. Bienvenue à bord !",

            "Départ de $depart en direction de $arrivee le $dateFormatee. Profitez d'un trajet agréable et convivial.",

            "Je propose un trajet de $depart à $arrivee le $dateFormatee. Rejoignez-moi pour un déplacement simple et confortable !",

            "Voyage prévu de $depart vers $arrivee le $dateFormatee. Places disponibles pour partager ce trajet en toute convivialité.",

            "Direction $arrivee depuis $depart le $dateFormatee ! Réservez votre place pour profiter de ce déplacement."
        ];

        // Choisir automatiquement une description
        $index = abs(crc32($depart . $arrivee . $date)) % count($descriptions);

        $description = $descriptions[$index];

        // Limiter à 200 caractères
        return mb_substr($description, 0, 200, 'UTF-8');
    }
}
