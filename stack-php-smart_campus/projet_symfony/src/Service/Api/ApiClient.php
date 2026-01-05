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
        $response = $this->client->request('GET', $this->baseUrl . $endpoint, $options);
        return $response->toArray();
    }
}