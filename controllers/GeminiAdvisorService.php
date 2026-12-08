<?php
declare(strict_types=1);

require_once __DIR__ . '/FideliteController.php';

/**
 * controllers/GeminiAdvisorService.php
 * Service métier avancé (Front Office) : Conseiller IA Offres & Fidélité via l'API Google Gemini.
 */
class GeminiAdvisorService
{
    private const API_BASE = 'https://generativelanguage.googleapis.com/v1beta';

    private string $apiKey;
    private string $model;
    private int $timeout;

    public function __construct(?array $config = null)
    {
        if ($config === null) {
            $path = __DIR__ . '/../config/api.php';
            $config = is_file($path) ? (array) require $path : [];
        }

        $this->apiKey  = trim((string) ($config['gemini_api_key'] ?? ''));
        $this->model   = trim((string) ($config['gemini_model'] ?? 'gemini-3.5-flash-lite'));
        if ($this->model === '') {
            $this->model = 'gemini-3.5-flash-lite';
        }
        $this->timeout = max(5, min(60, (int) ($config['timeout_seconds'] ?? 20)));
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * Génère une recommandation personnalisée à partir du compte fidélité,
     * des offres éligibles et de l'historique de l'utilisateur courant.
     *
     * @param OffreModel[]              $offres
     * @param FideliteHistoriqueModel[] $historique
     */
    public function conseiller(
        FideliteCompteModel $compte,
        array $offres,
        array $historique,
        string $trajet,
        ?float $prixDt,
        string $question
    ): array {
        if (!$this->isConfigured()) {
            return [
                'ok'      => false,
                'message' => "Clé API Google Gemini non configurée. Ajoutez votre clé dans config/api.php (voir GUIDE_API_GEMINI.md).",
            ];
        }

        $trajet   = mb_substr(trim($trajet), 0, 120);
        $question = mb_substr(trim($question), 0, 400);
        if ($question === '') {
            $question = "Analyse mes offres disponibles et mon solde de points fidélité pour me conseiller.";
        }
        if ($prixDt !== null && ($prixDt <= 0 || $prixDt > 10000)) {
            $prixDt = null;
        }

        // Indexer uniquement les offres réellement utilisables par cet utilisateur
        $eligibleByCode = [];
        $offresContext  = [];
        $nbDejaUtilisees = 0;

        foreach ($offres as $o) {
            if ($o->isDejaUtilisee()) {
                $nbDejaUtilisees++;
                continue;
            }
            if ($o->getStatutAffiche() !== 'ACTIF') {
                continue;
            }
            $code = strtoupper($o->getCode());
            $eligibleByCode[$code] = $o;
            $restant = $o->getMaxUtilisations() === null
                ? 'illimité'
                : max(0, $o->getMaxUtilisations() - $o->getNbUtilisations()) . ' place(s) restante(s)';
            $offresContext[] = [
                'code'            => $code,
                'description'     => $o->getDescription(),
                'reduction_pct'   => $o->getPourcentage(),
                'date_expiration' => $o->getDateExpiration(),
                'disponibilite'   => $restant,
            ];
        }

        $histContext = [];
        foreach (array_slice($historique, 0, 6) as $h) {
            $histContext[] = [
                'libelle' => $h->getLibelle(),
                'points'  => $h->getPoints(),
                'date'    => $h->getDateOperation(),
            ];
        }

        $pointsRestants = $compte->getPointsRestants();
        $trajetsNecessaires = $pointsRestants > 0
            ? (int) ceil($pointsRestants / FideliteController::POINTS_PAR_TRAJET)
            : 0;

        $contextPayload = [
            'date_du_jour' => date('Y-m-d'),
            'etudiant'     => [
                'prenom_nom'              => trim($compte->getPrenom() . ' ' . $compte->getNom()),
                'points_actuels'          => $compte->getPoints(),
                'niveau_actuel'           => $compte->getNiveau(),
                'prochain_niveau'         => $compte->getProchainNiveau() !== '' ? $compte->getProchainNiveau() : 'NIVEAU_MAX',
                'points_restants_palier'  => $pointsRestants,
                'points_par_trajet'       => FideliteController::POINTS_PAR_TRAJET,
                'trajets_pour_prochain'   => $trajetsNecessaires,
                'offres_deja_utilisees'   => $nbDejaUtilisees,
            ],
            'offres_eligibles'  => $offresContext,
            'historique_recent' => $histContext,
            'demande'           => [
                'trajet_prevu'   => $trajet !== '' ? $trajet : null,
                'prix_estime_dt' => $prixDt,
                'question'       => $question,
            ],
        ];

        $systemInstruction = "Tu es le conseiller intelligent Offres & Fidélité d'UniRide (covoiturage universitaire en Tunisie, monnaie DT). "
            . "Réponds uniquement en français, de façon claire, concrète et concise (pas de blabla). "
            . "Règles strictes : "
            . "1) Ne recommande un code promo dans 'code_recommande' QUE s'il figure exactement dans 'offres_eligibles'. Si aucune offre n'est éligible, renvoie une chaîne vide ''. "
            . "2) Respecte la règle de fidélité exacte (+10 pts/trajet, Bronze 0-99, Argent 100-299, Or 300+). "
            . "3) Si 'prix_estime_dt' est fourni avec un code éligible, calcule l'économie et le prix final exacts en DT. "
            . "4) Mentionne si une offre éligible expire bientôt.";

        $userPrompt = "Voici les données réelles du compte étudiant et sa demande (JSON) :\n"
            . json_encode($contextPayload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $requestBody = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => $userPrompt]],
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.35,
                'maxOutputTokens'  => 1200,
                'responseMimeType' => 'application/json',
                'responseSchema'   => [
                    'type'       => 'OBJECT',
                    'properties' => [
                        'titre' => [
                            'type' => 'STRING',
                        ],
                        'conseil' => [
                            'type' => 'STRING',
                        ],
                        'code_recommande' => [
                            'type' => 'STRING',
                        ],
                        'trajets_pour_niveau_suivant' => [
                            'type' => 'INTEGER',
                        ],
                        'prochaine_action' => [
                            'type' => 'STRING',
                        ],
                    ],
                    'required' => [
                        'titre',
                        'conseil',
                        'code_recommande',
                        'trajets_pour_niveau_suivant',
                        'prochaine_action',
                    ],
                ],
            ],
        ];

        $usedModel = $this->model;
        $resp = $this->callGenerateContent($usedModel, $requestBody);

        // Si le modèle configuré est indisponible (404/503) ou incompatible texte (400),
        // basculer automatiquement sur un modèle texte Gemini Flash actif via /models.
        if (!$resp['ok'] && $this->shouldFallbackModel($resp)) {
            $tries = 0;
            foreach ($this->discoverTextFlashModels() as $candidate) {
                if ($candidate === $usedModel) {
                    continue;
                }
                if (++$tries > 3) {
                    break;
                }
                $attempt = $this->callGenerateContent($candidate, $requestBody);
                if ($attempt['ok']) {
                    $usedModel = $candidate;
                    $resp = $attempt;
                    break;
                }
                if (!$this->shouldFallbackModel($attempt)) {
                    $resp = $attempt;
                    break;
                }
            }
        }

        if (!$resp['ok']) {
            return [
                'ok'      => false,
                'message' => $resp['message'],
            ];
        }

        $parsed = $this->parseGeminiPayload($resp['data']);
        if ($parsed === null) {
            return [
                'ok'      => false,
                'message' => "Réponse inattendue de l'API Gemini. Veuillez réessayer.",
            ];
        }

        // Validation côté PHP : impossible de recommander un code inexistant, expiré ou déjà utilisé
        $recommendedCode = strtoupper(trim((string) ($parsed['code_recommande'] ?? '')));
        $recommendedPct  = 0;
        $economieDt      = null;
        $prixFinalDt     = null;

        if ($recommendedCode !== '' && isset($eligibleByCode[$recommendedCode])) {
            $offer = $eligibleByCode[$recommendedCode];
            $recommendedPct = $offer->getPourcentage();
            if ($prixDt !== null) {
                $economieDt  = round($prixDt * ($recommendedPct / 100), 2);
                $prixFinalDt = round(max(0.0, $prixDt - $economieDt), 2);
            }
        } else {
            $recommendedCode = '';
        }

        return [
            'ok'               => true,
            'model'            => $usedModel,
            'titre'            => trim((string) ($parsed['titre'] ?? 'Recommandation IA UniRide')),
            'conseil'          => trim((string) ($parsed['conseil'] ?? '')),
            'recommended_code' => $recommendedCode,
            'recommended_pct'  => $recommendedPct,
            'prix_initial_dt'  => $prixDt,
            'economie_dt'      => $economieDt,
            'prix_final_dt'    => $prixFinalDt,
            'trajets_restants' => $trajetsNecessaires,
            'prochain_niveau'  => $compte->getProchainNiveau(),
            'prochaine_action' => trim((string) ($parsed['prochaine_action'] ?? '')),
            'trajet'           => $trajet,
            'generated_at'     => date('H:i:s'),
        ];
    }

    private function callGenerateContent(string $model, array $body): array
    {
        $url = self::API_BASE . '/models/' . rawurlencode($model) . ':generateContent';
        return $this->httpRequest('POST', $url, $body);
    }

    private function shouldFallbackModel(array $resp): bool
    {
        if (!empty($resp['is_timeout'])) {
            return true;
        }
        $code = (int) ($resp['http_code'] ?? 0);
        if ($code === 404 || $code === 503) {
            return true;
        }
        return $code === 400 && empty($resp['is_auth_error']);
    }

    /** @return string[] */
    private function discoverTextFlashModels(): array
    {
        $res = $this->httpRequest('GET', self::API_BASE . '/models');
        if (!$res['ok'] || empty($res['data']['models']) || !is_array($res['data']['models'])) {
            return [];
        }

        $excluded = [
            '-tts', '-image', '-audio', '-transcribe', 'robotics',
            'computer-use', 'deep-research', 'nano-banana', 'lyria',
            'embedding', 'customtools', 'antigravity',
        ];
        $preferredOrder = [
            'gemini-3.5-flash-lite',
            'gemini-flash-lite-latest',
            'gemini-3.5-flash',
            'gemini-3.8-flash',
            'gemini-3.7-flash',
            'gemini-3.6-flash',
            'gemini-flash-latest',
            'gemini-3-flash-preview',
            'gemini-2.5-flash',
        ];

        $availableFlash = [];
        $availableOther = [];

        foreach ($res['data']['models'] as $m) {
            $name = (string) ($m['name'] ?? '');
            $methods = (array) ($m['supportedGenerationMethods'] ?? []);
            if (!in_array('generateContent', $methods, true)) {
                continue;
            }
            $short = str_starts_with($name, 'models/') ? substr($name, 7) : $name;
            if (!str_starts_with($short, 'gemini-')) {
                continue;
            }
            $isExcluded = false;
            foreach ($excluded as $bad) {
                if (str_contains($short, $bad)) {
                    $isExcluded = true;
                    break;
                }
            }
            if ($isExcluded) {
                continue;
            }
            if (str_contains($short, 'flash')) {
                $availableFlash[$short] = true;
            } else {
                $availableOther[$short] = true;
            }
        }

        $ordered = [];
        foreach ($preferredOrder as $p) {
            if (isset($availableFlash[$p])) {
                $ordered[] = $p;
                unset($availableFlash[$p]);
            }
        }
        foreach (array_keys($availableFlash) as $extraFlash) {
            $ordered[] = $extraFlash;
        }
        foreach (array_keys($availableOther) as $other) {
            $ordered[] = $other;
        }
        return $ordered;
    }

    private function parseGeminiPayload(array $apiData): ?array
    {
        $parts = (array) ($apiData['candidates'][0]['content']['parts'] ?? []);
        $text  = '';
        foreach ($parts as $part) {
            if (!is_array($part) || !empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        // Retirer d'éventuelles balises Markdown ```json ... ```
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $text, $m)) {
            $text = $m[1];
        }

        $decoded = json_decode($text, true);
        if (is_array($decoded) && isset($decoded['conseil'])) {
            return $decoded;
        }

        return [
            'titre'                       => 'Conseil personnalisé UniRide',
            'conseil'                     => $text,
            'code_recommande'             => '',
            'trajets_pour_niveau_suivant' => 0,
            'prochaine_action'            => '',
        ];
    }

    private function resolveCaBundlePath(): ?string
    {
        $iniCa = trim((string) ini_get('curl.cainfo'));
        if ($iniCa !== '' && is_file($iniCa)) {
            return $iniCa;
        }
        $openSslCa = trim((string) ini_get('openssl.cafile'));
        if ($openSslCa !== '' && is_file($openSslCa)) {
            return $openSslCa;
        }

        $xamppCandidates = [
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
            'C:\\xampp\\perl\\vendor\\lib\\Mozilla\\CA\\cacert.pem',
        ];
        foreach ($xamppCandidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    protected function httpRequest(string $method, string $url, ?array $jsonBody = null): array
    {
        $headers = [
            'Content-Type: application/json; charset=UTF-8',
            'x-goog-api-key: ' . $this->apiKey,
        ];
        $payload = $jsonBody !== null ? json_encode($jsonBody, JSON_UNESCAPED_UNICODE) : null;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ];

            $caPath = $this->resolveCaBundlePath();
            if ($caPath !== null) {
                $opts[CURLOPT_CAINFO] = $caPath;
            }

            if ($method === 'POST') {
                $opts[CURLOPT_POST]       = true;
                $opts[CURLOPT_POSTFIELDS] = (string) $payload;
            }

            curl_setopt_array($ch, $opts);
            $rawBody  = curl_exec($ch);
            $curlErr  = curl_error($ch);
            $curlNo   = curl_errno($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($rawBody === false) {
                if ($curlNo === 60 || $curlNo === 77) {
                    return [
                        'ok'      => false,
                        'message' => "Erreur certificat SSL XAMPP (cURL {$curlNo}). Vérifiez curl.cainfo dans php.ini (voir GUIDE_API_GEMINI.md).",
                    ];
                }
                return [
                    'ok'         => false,
                    'http_code'  => 0,
                    'is_timeout' => ($curlNo === 28),
                    'message'    => "Impossible de contacter l'API Google Gemini : " . $curlErr,
                ];
            }

            return $this->handleHttpResponse($httpCode, (string) $rawBody);
        }

        // Solution de secours si php_curl est désactivé
        $sslOpts = ['verify_peer' => true, 'verify_peer_name' => true];
        $caPath = $this->resolveCaBundlePath();
        if ($caPath !== null) {
            $sslOpts['cafile'] = $caPath;
        }

        $ctx = stream_context_create([
            'http' => [
                'method'        => $method,
                'header'        => implode("\r\n", $headers),
                'content'       => $method === 'POST' ? (string) $payload : '',
                'timeout'       => $this->timeout,
                'ignore_errors' => true,
            ],
            'ssl' => $sslOpts,
        ]);

        $rawBody = @file_get_contents($url, false, $ctx);
        $httpCode = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpCode = (int) $m[1];
        }

        if ($rawBody === false) {
            return [
                'ok'      => false,
                'message' => "Impossible de contacter l'API Google Gemini (activez l'extension cURL ou vérifiez la connexion Internet).",
            ];
        }

        return $this->handleHttpResponse($httpCode, $rawBody);
    }

    private function handleHttpResponse(int $httpCode, string $rawBody): array
    {
        $decoded = json_decode($rawBody, true);
        if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded)) {
            return [
                'ok'        => true,
                'http_code' => $httpCode,
                'data'      => $decoded,
            ];
        }

        $apiMsg = (string) ($decoded['error']['message'] ?? '');
        $isAuthError = $httpCode === 401
            || $httpCode === 403
            || ($httpCode === 400 && preg_match('/api.?key|permission|unauthorized|unauthenticated/i', $apiMsg) === 1);

        if ($isAuthError) {
            return [
                'ok'            => false,
                'http_code'     => $httpCode,
                'is_auth_error' => true,
                'message'       => "Clé API Google Gemini invalide ou non autorisée. Vérifiez config/api.php." . ($apiMsg !== '' ? " ({$apiMsg})" : ''),
            ];
        }
        if ($httpCode === 400) {
            return [
                'ok'        => false,
                'http_code' => $httpCode,
                'message'   => "Requête refusée par l'API Gemini (HTTP 400)" . ($apiMsg !== '' ? " : {$apiMsg}" : '.'),
            ];
        }
        if ($httpCode === 429) {
            return [
                'ok'        => false,
                'http_code' => $httpCode,
                'message'   => "Quota de l'API Google Gemini temporairement atteint. Réessayez dans quelques secondes.",
            ];
        }
        if ($httpCode === 503) {
            return [
                'ok'        => false,
                'http_code' => $httpCode,
                'message'   => "Le service Google Gemini est temporairement surchargé (HTTP 503). Réessayez dans quelques secondes.",
            ];
        }

        return [
            'ok'        => false,
            'http_code' => $httpCode,
            'message'   => "Erreur API Gemini (HTTP {$httpCode})" . ($apiMsg !== '' ? " : {$apiMsg}" : '.'),
        ];
    }
}
