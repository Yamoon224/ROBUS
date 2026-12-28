<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PixelInnovService
{
    private string $apiKey;
    public const UNAVAILABLE_MESSAGE = 'Service de transfert momentanément indisponible, réessayez plus tard.';

    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey  = config('services.pixel_innov.api_key', '');
        $this->baseUrl = config('services.pixel_innov.sandbox', false)
            ? 'https://standbox-api.pixelinnov.net/api_v1'
            : 'https://proxy-coreapi.pixelinnov.net/api_v1';
    }

    /**
     * Initialiser une transaction (tous providers, tous pays)
     * Le service_id dans $data détermine le provider et le pays
     */
    public function initializeTransaction(array $data): array
    {
        if ($this->apiKey === '') {
            Log::error('Pixel Innov — clé API absente (PIXEL_INNOV_API_KEY / PIXEL_INNOV_API_KEY_XAF non définie)');

            return [
                'statut_code' => 500,
                'message'     => 'Clé API Pixel Innov non configurée sur le serveur.',
            ];
        }

        try {
            $response = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(30)
                ->post($this->baseUrl . '/transaction/airtime', array_merge($data, [
                    'api_key' => $this->apiKey,
                ]));

            $result = $response->json() ?? [];

            // Réponse vide, non JSON ou erreur serveur : on garde une trace exploitable même avec
            // LOG_LEVEL=warning (statut HTTP + corps brut, sans la clé API) et on renvoie un message clair.
            if (empty($result) || $response->serverError()) {
                Log::warning('Pixel Innov — réponse indisponible à l\'init', [
                    'http'        => $response->status(),
                    'body'        => mb_substr($response->body(), 0, 1000),
                    'service_id'  => $data['service_id'] ?? null,
                    'destination' => $data['destination'] ?? null,
                    'amount'      => $data['amount'] ?? null,
                ]);

                if (empty($result)) {
                    $result = [
                        'statut_code' => $response->status() ?: 503,
                        'code'        => 'EMPTY_RESPONSE',
                        'message'     => self::UNAVAILABLE_MESSAGE,
                    ];
                }
            }

            Log::info('Pixel Innov — init transaction', [
                'payload_sent'   => array_merge($data, ['api_key' => substr($this->apiKey, 0, 6) . '***']),
                'http'           => $response->status(),
                'full_response'  => $result,
                'statut_code'    => $result['statut_code'] ?? null,
                'transaction_id' => $result['data']['transaction_id'] ?? null,
                'state'          => $result['data']['state'] ?? null,
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::error('Pixel Innov — erreur init', ['error' => $e->getMessage()]);
            return ['statut_code' => 500, 'message' => $e->getMessage()];
        }
    }

    /**
     * Vérifier le statut d'une transaction côté Pixel Innov
     * POST /transaction/status  { api_key, transaction_ids }
     */
    public function checkTransactionStatus(string $transactionId): array
    {
        try {
            $response = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(15)
                ->post($this->baseUrl . '/transaction/status', [
                    'api_key'         => $this->apiKey,
                    'transaction_ids' => $transactionId,
                ]);

            return $response->json() ?? [];
        } catch (\Exception $e) {
            Log::error('Pixel Innov — erreur status', ['error' => $e->getMessage()]);
            return ['statut_code' => 500, 'message' => $e->getMessage()];
        }
    }

    /**
     * Vérifier le hash IPN : SHA256(api_key + transaction_id)
     */
    public function verifyIpnHash(string $transactionId, string $receivedHash): bool
    {
        $expected = hash('sha256', $this->apiKey . $transactionId);
        return hash_equals($expected, $receivedHash);
    }

    /**
     * Confirme aupres de Pixel Innov (appel serveur a serveur) que l'etat annonce par un IPN
     * est reel. Le hash de l'IPN ne suffit pas : il ne depend que de la cle API et de l'id de
     * transaction, donc une cle API divulguee permettrait de forger de faux IPN.
     * Retourne false si Pixel est injoignable, ne connait pas la transaction, ou annonce un autre etat.
     */
    public function confirmRemoteState(string $transactionId, string $claimedState): bool
    {
        foreach ([false, true] as $isXaf) {
            $service = (new static())->setXaf($isXaf);
            if ($service->getApiKey() === '') {
                continue;
            }

            $remote = $service->checkTransactionStatus($transactionId);
            $data = $remote['data'] ?? null;
            $state = is_array($data) ? ($data['state'] ?? ($data[0]['state'] ?? '')) : '';

            if ($state !== '') {
                return strtoupper((string) $state) === strtoupper($claimedState);
            }
        }

        Log::warning('Pixel Innov - etat distant introuvable pour un IPN', ['transaction_id' => $transactionId]);

        return false;
    }

    /**
     * Sélectionne la clé API selon le type de devise du service.
     * is_xaf=true → config pixel_innov_xaf, sinon → config pixel_innov
     */
    public function setXaf(bool $isXaf): static
    {
        $configKey    = $isXaf ? 'pixel_innov_xaf' : 'pixel_innov';
        $this->apiKey = config("services.{$configKey}.api_key", '');
        return $this;
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }
}
