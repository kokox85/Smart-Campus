<?php
namespace App\Service\Capture;

use App\Service\Api\ApiClient;

class Capture
{
    private ApiClient $api;

    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }

    public function getCaptures(array $filters = []): array
    {
        return $this->api->get('/captures', [
            'headers' => $filters['headers'] ?? [],
            'query'   => $filters['query'] ?? [],
        ]);
    }

    public function getLast(array $headers = []): array
    {
        return $this->api->get('/captures/last', ['headers' => $headers]);
    }

    public function getInterval(string $start, string $end, array $headers = []): array
    {
        return $this->api->get('/captures/interval', [
            'headers' => $headers,
            'query'   => ['start' => $start, 'end' => $end],
        ]);
    }

    public function postCapture(array $payload, array $headers = []): array
    {
        return $this->api->post('/captures', $payload); // ajouter headers si nécessaire
    }
}