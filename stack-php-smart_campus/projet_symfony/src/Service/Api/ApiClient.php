<?php

namespace App\Service\Api;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service Client pour communiquer avec l'API externe (K8S).
 */
class ApiClient {
    private HttpClientInterface $client;
    private string $baseUrl = "https://sae34.k8s.iut-larochelle.fr/api";

    public function __construct(HttpClientInterface $client) {
        $this->client = $client;
    }

    /**
     * Effectue une requête GET sur l'API.
     *
     * @param string $endpoint Le point de terminaison de l'API (ex: '/captures')
     * @param array $options Les options de la requête HTTP
     * @return array Les données retournées par l'API
     * @throws \Exception En cas d'erreur de communication
     */
    public function get(string $endpoint, array $options = []): array {
        try {
            $url = $this->baseUrl . $endpoint;
            error_log("API Request: $url with options: " . json_encode($options));
            
            $response = $this->client->request('GET', $url, $options);
            $statusCode = $response->getStatusCode();
            $data = $response->toArray();
            
            error_log("API Response [$statusCode] for $endpoint: " . json_encode($data));
            
            // L'API retourne un format Hydra JSON-LD, extraire hydra:member
            if (isset($data['hydra:member'])) {
                return $data['hydra:member'];
            }
            
            return $data;
        } catch (\Exception $e) {
            error_log("API Error for $endpoint: " . $e->getMessage());
            throw $e;
        }
    }
}