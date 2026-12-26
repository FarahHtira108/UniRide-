<?php
/**
 * controllers/AgentController.php
 * Agent IA : propose de nouvelles offres à partir des statistiques.
 * Aucune donnée personnelle n'est envoyée à l'API. L'admin valide chaque offre.
 */
require_once __DIR__ . '/../config/gemini.php';

class AgentController
{
    /** @return array ['ok' => bool, 'message' => string, 'offres' => array] */
    public function suggererOffres(array $offres, array $niveaux): array
    {
        $existantes = array_map(fn($o) => [
            'code' => $o->getCode(), 'reduction' => $o->getPourcentage(),
            'statut' => $o->getStatutAffiche(), 'utilisations' => $o->getNbUtilisations(),
        ], $offres);

        $prompt = "Tu es l'agent marketing d'UniRide, covoiturage universitaire en Tunisie. "
            . 'Date : ' . date('Y-m-d') . '. Offres existantes : ' . json_encode($existantes)
            . '. Comptes fidélité par niveau : ' . json_encode($niveaux)
            . '. Propose exactement 3 nouvelles offres. Réponds en JSON : un tableau d\'objets avec '
            . 'code (majuscules et chiffres, 3 à 20 caractères, différent des existants), '
            . 'description (français, 100 caractères max), pourcentage (entier de 5 à 30), '
            . 'maxUtilisations (entier), raison (une phrase courte fondée sur les chiffres).';

        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'x-goog-api-key: ' . GEMINI_API_KEY],
            CURLOPT_POSTFIELDS     => json_encode([
                'contents'         => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseMimeType' => 'application/json'],
            ]),
        ]);
        $reponse = curl_exec($ch);
        $code    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erreur  = curl_error($ch);

        if ($reponse === false) {
            return $this->echec('Connexion impossible : ' . $erreur);
        }
        $data = json_decode($reponse, true);
        if ($code !== 200) {
            return $this->echec("Erreur API $code : " . ($data['error']['message'] ?? 'inconnue'));
        }
        $liste = json_decode($data['candidates'][0]['content']['parts'][0]['text'] ?? '', true);
        if (!is_array($liste)) {
            return $this->echec('Réponse illisible, réessayez.');
        }

        $resultat = [];
        foreach (array_slice($liste, 0, 3) as $s) {
            if (!is_array($s)) {
                continue;
            }
            $resultat[] = [
                'code'            => strtoupper((string) ($s['code'] ?? '')),
                'description'     => mb_substr((string) ($s['description'] ?? ''), 0, 150),
                'pourcentage'     => (int) ($s['pourcentage'] ?? 0),
                'maxUtilisations' => max(1, (int) ($s['maxUtilisations'] ?? 50)),
                'dateExpiration'  => date('Y-m-d', strtotime('+7 days')), // limite d'une semaine
                'raison'          => (string) ($s['raison'] ?? ''),
            ];
        }
        return ['ok' => true, 'message' => count($resultat) . ' offres proposées.', 'offres' => $resultat];
    }

    private function echec(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'offres' => []];
    }
}
