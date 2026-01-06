<?php
namespace App\Service\Capture;

use App\Service\Api\ApiClient;
use App\Service\Capture\CaptureDTO;
use Doctrine\DBAL\Query;

class Capture
{
    private ApiClient $api;
    private array $defaultHeaders = [];

    public function __construct(ApiClient $api, array $defaultHeaders = [])
    {
        $this->api = $api;
        $this->defaultHeaders = $defaultHeaders;
    }

    public function getCaptures(array $filters = []): array
    {
        $raw = $this->api->get('/captures', [
            'headers' => $this->defaultHeaders,
            'query'   => $filters['query'] ?? [],
        ]);

        $result = [];
        foreach ($raw as $cap) {
            $result[] = $this->mapToDto($cap);
        }

        return $result;
    }

    public function getLast(): array
    {

        $result = [];
        
        // cherche la dernière valeur pour température
        $raw = $this->api->get('/captures/last', [
            'headers' => $this->defaultHeaders,
            'query' => ['nom' => 'temp',],
        
        ]);

        foreach ($raw as $cap) {
            $result[] = $this->mapToDto($cap);
        }

        // cherche la dernière valeur pour humidité
        $raw = $this->api->get('/captures/last', [
            'headers' => $this->defaultHeaders,
            'query' => ['nom' => 'hum',],
        
        ]);

        foreach ($raw as $cap) {
            $result[] = $this->mapToDto($cap);
        }

        // cherche la dernière valeur pour CO2

        $raw = $this->api->get('/captures/last', [
            'headers' => $this->defaultHeaders,
            'query' => ['nom' => 'co2',],
        
        ]);

        foreach ($raw as $cap) {
            $result[] = $this->mapToDto($cap);
        }   

        return $result;
    }

    public function getInterval(string $start, string $end): array
    {
        // Récupère les données comprises entre date1 et date2
        // D'après la doc API : paramètres date1 et date2 au format YYYY-MM-DD
        $raw = $this->api->get('/captures/interval', [
            'headers' => $this->defaultHeaders,
            'query'   => [
                'date1' => $start, 
                'date2' => $end
            ],
        ]);

        $result = [];
        foreach ($raw as $cap) {
            $result[] = $this->mapToDto($cap);
        }

        return $result;
    }

    private function mapToDto(array $cap): CaptureDTO
    {
        $id = $cap['id'] ?? null;
        $nom = $cap['nom'] ?? $cap['name'] ?? null;
        $val = $cap['valeur'] ?? $cap['value'] ?? null;
        $loc = $cap['localisation'] ?? null;
        $desc = $cap['description'] ?? null;
        $nomSa = $cap['nomsa'] ?? $cap['nom_sa'] ?? null;

        $dateRaw = $cap['dateCapture'] ?? $cap['date_capture'] ?? $cap['date'] ?? null;
        try {
            $date = $dateRaw ? new \DateTime($dateRaw) : new \DateTime();
        } catch (\Exception $e) {
            $date = new \DateTime();
        }

        return new CaptureDTO($id, $nom, $val, $date, $loc, $desc, $nomSa);
    }
}