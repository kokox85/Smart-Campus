<?php
namespace App\Service\Capture;

use App\Repository\SalleRepository;
use App\Service\Api\ApiClient;
use App\Service\Capture\CaptureDTO;
use Doctrine\DBAL\Query;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service de gestion des captures via l'API.
 */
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
    ) {
        $this->api = $api;
        $this->salleRepository = $salleRepository;
        $this->apiUsername = $apiUsername;
        $this->apiPassword = $apiPassword;
        $this->databases = $databases;
    }

    /**
     * Récupère toutes les captures pour une salle donnée.
     *
     * @param string $nomSalle Le nom de la salle
     * @param array $headers En-têtes HTTP additionnels
     * @return array Liste des captures (CaptureDTO)
     * @throws \Exception Si la salle n'existe pas
     */
    public function getCaptures(string $nomSalle, array $headers = []): array
    {
        $salle = $this->salleRepository->findOneBy(['nomSalle' => $nomSalle]);

        if (empty($salle)) {
            throw new \Exception("Salle non trouvée : " . $nomSalle);
        }

        if ($salle->getDbname() !== "") {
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

        return [];
    }

    /**
     * Récupère les dernières captures (température, humidité, co2) pour une salle.
     *
     * @param string $nomSalle Le nom de la salle
     * @param array $headers En-têtes HTTP additionnels
     * @return array Liste des dernières captures (CaptureDTO)
     * @throws \Exception Si la salle n'existe pas
     */
    public function getLast(string $nomSalle, array $headers = []): array
    {
        $salle = $this->salleRepository->findOneBy(['nomSalle' => $nomSalle]);

        if (empty($salle)) {
            throw new \Exception("Salle non trouvée : " . $nomSalle);
        }

        $result = [];

        if ($salle->getDbname() !== "") {
            $headers = [
                'dbname' => $salle->getDbname(),
                'username' => $this->apiUsername,
                'userpass' => $this->apiPassword,
            ];

            // Liste des types à récupérer
            $types = ['temp', 'hum', 'co2'];

            foreach ($types as $type) {
                $raw = $this->api->get('/captures/last', [
                    'headers' => $headers,
                    'query' => ['nom' => $type],
                ]);

                if (is_array($raw) && !empty($raw)) {
                    foreach ($raw as $cap) {
                        $result[] = $this->mapToDto($cap);
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Récupère les captures sur un intervalle de temps.
     * 
     * @param string $nomSalle Le nom de la salle
     * @param string $start Date de début (Y-m-d)
     * @param string $end Date de fin (Y-m-d)
     * @return array Liste des captures
     * @throws \Exception Si la salle n'existe pas
     */
    public function getInterval(string $nomSalle, string $start, string $end): array
    {
        $salle = $this->salleRepository->findOneBy(['nomSalle' => $nomSalle]);

        if (empty($salle)) {
            throw new \Exception("Salle non trouvée : " . $nomSalle);
        }

        if ($salle->getDbname() !== "") {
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

        return [];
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