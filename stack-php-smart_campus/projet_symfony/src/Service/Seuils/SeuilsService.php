<?php

namespace App\Service\Seuils;

use App\Entity\SeuilsSalle;
use App\Repository\SeuilsSalleRepository;
use Doctrine\ORM\EntityManagerInterface;

class SeuilsService
{
    private SeuilsSalleRepository $repository;
    private EntityManagerInterface $em;

    public function __construct(SeuilsSalleRepository $repository, EntityManagerInterface $em)
    {
        $this->repository = $repository;
        $this->em = $em;
    }

    public function getGlobalSeuils(): ?SeuilsSalle
    {
        return $this->repository->findGlobalSeuils();
    }

    public function fetchOrCreateGlobalSeuils(): SeuilsSalle
    {
        $seuils = $this->getGlobalSeuils();
        if (!$seuils) {
            $seuils = $this->createDefaultSeuils();
        }

        return $seuils;
    }

    public function createDefaultSeuils(): SeuilsSalle
    {
        $seuils = new SeuilsSalle();
        $seuils->setTemperatureOptimaleMin(17.0);
        $seuils->setTemperatureOptimaleMax(22.4);
        $seuils->setHumiditeOptimaleMin(40.0);
        $seuils->setHumiditeOptimaleMax(60.0);
        $seuils->setCo2OptimalMin(400);
        $seuils->setCo2OptimalMax(1000);

        return $seuils;
    }

    /**
     * Validate raw input data and return typed values.
     * Throws \InvalidArgumentException on validation errors.
     *
     * @param array $data
     * @return array{temperature_min:float,temperature_max:float,humidite_min:float,humidite_max:float,co2_min:int,co2_max:int}
     */
    public function validateData(array $data): array
    {
        if (!isset($data['temperature_min'], $data['temperature_max'], $data['humidite_min'], $data['humidite_max'], $data['co2_min'], $data['co2_max'])) {
            throw new \InvalidArgumentException('Données manquantes');
        }

        $tempMin = (float)$data['temperature_min'];
        $tempMax = (float)$data['temperature_max'];
        $humMin = (float)$data['humidite_min'];
        $humMax = (float)$data['humidite_max'];
        $co2Min = (int)$data['co2_min'];
        $co2Max = (int)$data['co2_max'];

        if ($tempMin < 0 || $tempMin > 40 || $tempMax < 0 || $tempMax > 40) {
            throw new \InvalidArgumentException('La température doit être entre 0°C et 40°C');
        }

        if ($tempMin >= $tempMax) {
            throw new \InvalidArgumentException('La température maximale doit être supérieure à la minimale');
        }

        if ($humMin < 0 || $humMin > 100 || $humMax < 0 || $humMax > 100) {
            throw new \InvalidArgumentException('L\'humidité doit être entre 0% et 100%');
        }

        if ($humMin >= $humMax) {
            throw new \InvalidArgumentException('L\'humidité maximale doit être supérieure à la minimale');
        }

        if ($co2Min < 0 || $co2Min > 5000 || $co2Max < 0 || $co2Max > 5000) {
            throw new \InvalidArgumentException('Le CO2 doit être entre 0 ppm et 5000 ppm');
        }

        if ($co2Min >= $co2Max) {
            throw new \InvalidArgumentException('Le CO2 maximal doit être supérieur au minimal');
        }

        return [
            'temperature_min' => $tempMin,
            'temperature_max' => $tempMax,
            'humidite_min' => $humMin,
            'humidite_max' => $humMax,
            'co2_min' => $co2Min,
            'co2_max' => $co2Max,
        ];
    }

    public function applyValuesToSeuils(SeuilsSalle $seuils, array $values): SeuilsSalle
    {
        $seuils->setTemperatureOptimaleMin($values['temperature_min']);
        $seuils->setTemperatureOptimaleMax($values['temperature_max']);
        $seuils->setHumiditeOptimaleMin($values['humidite_min']);
        $seuils->setHumiditeOptimaleMax($values['humidite_max']);
        $seuils->setCo2OptimalMin($values['co2_min']);
        $seuils->setCo2OptimalMax($values['co2_max']);

        return $seuils;
    }

    public function saveSeuils(SeuilsSalle $seuils): void
    {
        $this->em->persist($seuils);
        $this->em->flush();
    }

    public function preview(array $data): array
    {
        $validated = $this->validateData($data);
        $temp = new SeuilsSalle();
        $this->applyValuesToSeuils($temp, $validated);

        return $temp->getSeuilsCalcules();
    }
}
