<?php

namespace App\Service\Historique;

use App\Entity\Salle;

/**
 * Service pour transformer les données de captures en points de graphique
 */
/**
 * Service de transformation des données de capteurs en points pour les graphiques.
 */
class HistoriqueChartService
{
    /**
     * Transforme un tableau de CaptureDTO en points de graphique groupés par type.
     *
     * @param array $capturesDTO Liste des DTOs de capture
     * @param Salle $salle La salle filtrée
     * @return array{temperature: array, co2: array, humidite: array} Points pour les graphiques
     */
    public function transformerEnPointsGraphique(array $capturesDTO, Salle $salle): array
    {
        $donneesTemperature = [];
        $donneesCO2 = [];
        $donneesHumidite = [];

        // Séparer et formater les données par type pour JavaScript
        foreach ($capturesDTO as $captureDTO) {
            // Filtrer uniquement les données correspondant à la salle sélectionnée
            if ($captureDTO->localisation !== $salle->getNomSalle()) {
                continue;
            }

            $timestamp = $captureDTO->getDateCapture()->getTimestamp() * 1000; // milliseconds pour JS
            $value = is_numeric($captureDTO->getValeur()) ? (float)$captureDTO->getValeur() : 0.0;

            $point = [
                'x' => $timestamp,
                'y' => round($value, 2)
            ];

            $nomLower = strtolower($captureDTO->getNom());

            // Support des différents formats de noms (temp/temperature, hum/humidite)
            // On utilise str_contains pour être plus souple (ex: "temperature_sensor_1")
            if (str_contains($nomLower, 'temp')) {
                $donneesTemperature[] = $point;
            } elseif (str_contains($nomLower, 'co2')) {
                $donneesCO2[] = $point;
            } elseif (str_contains($nomLower, 'hum')) {
                $donneesHumidite[] = $point;
            }
        }

        // Trier par timestamp
        usort($donneesTemperature, fn($a, $b) => $a['x'] <=> $b['x']);
        usort($donneesCO2, fn($a, $b) => $a['x'] <=> $b['x']);
        usort($donneesHumidite, fn($a, $b) => $a['x'] <=> $b['x']);

        return [
            'temperature' => $donneesTemperature,
            'co2' => $donneesCO2,
            'humidite' => $donneesHumidite,
        ];
    }
}
