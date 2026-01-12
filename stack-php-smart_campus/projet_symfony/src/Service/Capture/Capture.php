<?php
namespace App\Service\Capture;

use App\Repository\SalleRepository;
use App\Service\Api\ApiClient;
use App\Service\Capture\CaptureDTO;
use Doctrine\DBAL\Query;
use Doctrine\ORM\EntityManagerInterface;

class Capture
{
    private ApiClient $api;
    private array $databases;
    private SalleRepository $salleRepository;
    private string $apiUsername;
    private string $apiPassword;

    public function __construct(
        ApiClient $api, 
        SalleRepository $salleRepository, 
        string $apiUsername,
        string $apiPassword,
        array $databases = []
    )
    {
        $this->api = $api;
        $this->salleRepository = $salleRepository;
        $this->apiUsername = $apiUsername;
        $this->apiPassword = $apiPassword;
        $this->databases = $databases;
    }


    public function getCaptures(string $NomSalle,array $headers = []): array
    {
        
        $salle = $this->salleRepository->findOneBy(['nomSalle' => $NomSalle]);
        if(empty($salle)) {
            throw new \Exception("Salle non trouvée : " . $NomSalle);
        }
        else {
        if($salle->getDbname() !== ""){
            $headers = [
                'dbname' => $salle->getDbname(),
                'username' => $this->apiUsername,
                'userpass' => $this->apiPassword,
            ];

            $raw = $this->api->get('/captures', [
            'headers' => $headers,
            ]);

            $result = [];
            foreach ($raw as $cap) {
                $result[] = $this->mapToDto($cap);
            }

            return $result;
        }
        }
    }


    public function getLast(string $NomSalle,array $headers = []): array
    {
        
        $salle = $this->salleRepository->findOneBy(['nomSalle' => $NomSalle]);
        if(empty($salle)) {
            throw new \Exception("Salle non trouvée : " . $NomSalle);
        }
        else {
        if($salle->getDbname() !== ""){
            $headers = [
                'dbname' => $salle->getDbname(),
                'username' => $this->apiUsername,
                'userpass' => $this->apiPassword,
            ];

            $result = [];
        
        // cherche la dernière valeur pour température
        $raw = $this->api->get('/captures/last', [
            'headers' => $headers,
            'query' => ['nom' => 'temp'],
        
        ]);

        if (is_array($raw) && !empty($raw)) {
            foreach ($raw as $cap) {
                $result[] = $this->mapToDto($cap);
            }
        }

        // cherche la dernière valeur pour humidité
        $raw = $this->api->get('/captures/last', [
            'headers' => $headers,
            'query' => ['nom' => 'hum'],
        
        ]);

        if (is_array($raw) && !empty($raw)) {
            foreach ($raw as $cap) {
                $result[] = $this->mapToDto($cap);
            }
        }

        // cherche la dernière valeur pour CO2

        $raw = $this->api->get('/captures/last', [
            'headers' => $headers,
            'query' => ['nom' => 'co2'],
        
        ]);

        if (is_array($raw) && !empty($raw)) {
            foreach ($raw as $cap) {
                $result[] = $this->mapToDto($cap);
            }
        }

        return $result;
        }
        }
    }

   
    public function getInterval(string $NomSalle, string $start, string $end): array
    {
        
        $salle = $this->salleRepository->findOneBy(['nomSalle' => $NomSalle]);

        // Si la salle n'existe pas
        if(empty($salle)) {
            throw new \Exception("Salle non trouvée : " . $NomSalle);
        }
        else {
        if($salle->getDbname() !== ""){
            $headers = [
                'dbname' => $salle->getDbname(),
                'username' => $this->apiUsername,
                'userpass' => $this->apiPassword,
            ];

            $raw = $this->api->get('/captures/interval', [
            'headers' => $headers,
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
        }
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