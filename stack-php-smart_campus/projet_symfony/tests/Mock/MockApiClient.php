<?php

namespace App\Tests\Mock;

use App\Service\Api\ApiClient;

/**
 * Mock du client API pour les tests.
 * Retourne des données simulées au lieu d'appeler l'API externe.
 */
class MockApiClient extends ApiClient
{
    private array $mockResponses = [];

    public function __construct()
    {
        // On ne passe pas de HttpClient car on mock tout
    }

    /**
     * Configure une réponse mockée pour un endpoint.
     */
    public function setMockResponse(string $endpoint, array $response): void
    {
        $this->mockResponses[$endpoint] = $response;
    }

    /**
     * Retourne des données simulées au lieu d'appeler l'API.
     */
    public function get(string $endpoint, array $options = []): array
    {
        // Si on a une réponse mockée configurée, la retourner
        if (isset($this->mockResponses[$endpoint])) {
            return $this->mockResponses[$endpoint];
        }

        // Sinon, retourner des données par défaut selon l'endpoint
        if (str_contains($endpoint, '/captures/last')) {
            return $this->getMockLastCaptures($options);
        }

        if (str_contains($endpoint, '/captures')) {
            return $this->getMockCaptures($options);
        }

        return [];
    }

    /**
     * Données mockées pour /captures/last
     */
    private function getMockLastCaptures(array $options): array
    {
        $nom = $options['query']['nom'] ?? 'temp';
        $now = (new \DateTime())->format('Y-m-d\TH:i:s+00:00');

        $mockData = [
            'temp' => [
                [
                    'id' => 1,
                    'nom' => 'temp',
                    'valeur' => '21.5',
                    'dateCapture' => $now,
                    'localisation' => 'TestSalle'
                ]
            ],
            'hum' => [
                [
                    'id' => 2,
                    'nom' => 'hum',
                    'valeur' => '45.0',
                    'dateCapture' => $now,
                    'localisation' => 'TestSalle'
                ]
            ],
            'co2' => [
                [
                    'id' => 3,
                    'nom' => 'co2',
                    'valeur' => '600',
                    'dateCapture' => $now,
                    'localisation' => 'TestSalle'
                ]
            ]
        ];

        return $mockData[$nom] ?? [];
    }

    /**
     * Données mockées pour /captures
     */
    private function getMockCaptures(array $options): array
    {
        $now = new \DateTime();
        $captures = [];

        // Générer quelques captures de test
        for ($i = 0; $i < 10; $i++) {
            $date = (clone $now)->modify("-{$i} hours")->format('Y-m-d\TH:i:s+00:00');
            
            $captures[] = [
                'id' => $i * 3 + 1,
                'nom' => 'temp',
                'valeur' => (string)(20 + rand(0, 5)),
                'dateCapture' => $date,
                'localisation' => 'TestSalle'
            ];
            $captures[] = [
                'id' => $i * 3 + 2,
                'nom' => 'hum',
                'valeur' => (string)(40 + rand(0, 20)),
                'dateCapture' => $date,
                'localisation' => 'TestSalle'
            ];
            $captures[] = [
                'id' => $i * 3 + 3,
                'nom' => 'co2',
                'valeur' => (string)(500 + rand(0, 500)),
                'dateCapture' => $date,
                'localisation' => 'TestSalle'
            ];
        }

        return $captures;
    }
}
