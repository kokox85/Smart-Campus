<?php

namespace App\Service\Api;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class ApiClient {
    private $client;
    private $baseUrl = "https://sae34.k8s.iut-larochelle.fr/api";

    public function __construct(HttpClientInterface $client) {
        $this->client = $client;
    }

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