<?php

namespace App\Service\DonneesSalle;

use App\Entity\SeuilsSalle;
use App\Repository\SeuilsSalleRepository;

/**
 * Service pour calculer les pourcentages et statuts des données de capteurs.
 * Utilise des seuils configurables stockés en base de données.
 */
class DonneesStatutCalculator
{
    public function __construct(
        private SeuilsSalleRepository $seuilsRepository
    ) {}

    /**
     * Calcule le pourcentage et le statut d'une valeur par rapport aux seuils.
     *
     * @param string $nom Type de mesure
     * @param float $valeur Valeur mesurée
     * @param SeuilsSalle|null $seuils Configuration des seuils
     * @return array{pourcentage: float, statutClasse: string, statutLabel: string, labelIdeal: string}
     */
    public function calculerPourcentageEtStatut(string $nom, float $valeur, ?SeuilsSalle $seuils = null): array
    {
        // Si pas de seuils fournis, utiliser les seuils par défaut depuis le repository
        if ($seuils === null) {
            $seuils = $this->seuilsRepository->findOneBy([]) ?? $this->creerSeuilsParDefaut();
        }

        $nomNormalise = strtolower($nom);

        if ($nomNormalise === 'temperature') {
            return $this->calculerTemperature($valeur, $seuils);
        } elseif ($nomNormalise === 'co2') {
            return $this->calculerCO2($valeur, $seuils);
        } elseif ($nomNormalise === 'humidite') {
            return $this->calculerHumidite($valeur, $seuils);
        }

        return ['pourcentage' => 0, 'statutClasse' => 'optimal', 'statutLabel' => '—', 'labelIdeal' => '—'];
    }

    private function calculerTemperature(float $valeur, SeuilsSalle $seuils): array
    {
        $min = 0.0;
        $max = 40.0;
        
        $vertMin = $seuils->getTemperatureOptimaleMin();
        $vertMax = $seuils->getTemperatureOptimaleMax();
        $critMin = $seuils->getTemperatureCritiqueMin();
        $critMax = $seuils->getTemperatureCritiqueMax();
        
        $labelIdeal = "Idéal: {$vertMin}-{$vertMax}°C";

        if ($valeur < $critMin || $valeur > $critMax) {
            $statutClasse = 'danger-haut';
            $statutLabel = 'Critique';
        } elseif ($valeur < $vertMin || $valeur > $vertMax) {
            $statutClasse = 'warning';
            $statutLabel = ($valeur < $vertMin) ? 'Froid' : 'Chaud';
        } else {
            $statutClasse = 'optimal';
            $statutLabel = 'Optimal';
        }

        return [
            'pourcentage' => $this->calculerPourcentage($valeur, $min, $max),
            'statutClasse' => $statutClasse,
            'statutLabel' => $statutLabel,
            'labelIdeal' => $labelIdeal,
        ];
    }

    private function calculerCO2(float $valeur, SeuilsSalle $seuils): array
    {
        $min = 400.0;
        $max = 2000.0;
        
        $vertMin = $seuils->getCo2OptimalMin();
        $vertMax = $seuils->getCo2OptimalMax();
        $critMax = $seuils->getCo2CritiqueMax();
        
        $labelIdeal = "Idéal: {$vertMin}-{$vertMax} ppm";

        if ($valeur >= $critMax) {
            $statutClasse = 'danger-haut';
            $statutLabel = 'Élevé';
        } elseif ($valeur >= $vertMax) {
            $statutClasse = 'warning';
            $statutLabel = 'Modéré';
        } else {
            $statutClasse = 'optimal';
            $statutLabel = 'Optimal';
        }

        return [
            'pourcentage' => $this->calculerPourcentage($valeur, $min, $max),
            'statutClasse' => $statutClasse,
            'statutLabel' => $statutLabel,
            'labelIdeal' => $labelIdeal,
        ];
    }

    private function calculerHumidite(float $valeur, SeuilsSalle $seuils): array
    {
        $min = 20.0;
        $max = 80.0;

        $vertMin = $seuils->getHumiditeOptimaleMin();
        $vertMax = $seuils->getHumiditeOptimaleMax();
        $critMin = $seuils->getHumiditeCritiqueMin();
        $critMax = $seuils->getHumiditeCritiqueMax();

        $labelIdeal = "Idéal: {$vertMin}-{$vertMax}%";

        if ($valeur < $critMin || $valeur >= $critMax) {
            $statutClasse = 'danger-haut';
            $statutLabel = 'Critique';
        } elseif ($valeur < $vertMin || $valeur > $vertMax) {
            $statutClasse = 'warning';
            $statutLabel = ($valeur < $vertMin) ? 'Faible' : 'Élevé';
        } else {
            $statutClasse = 'optimal';
            $statutLabel = 'Optimal';
        }

        return [
            'pourcentage' => $this->calculerPourcentage($valeur, $min, $max),
            'statutClasse' => $statutClasse,
            'statutLabel' => $statutLabel,
            'labelIdeal' => $labelIdeal,
        ];
    }

    private function calculerPourcentage(float $valeur, float $min, float $max): int
    {
        if ($valeur <= $min) {
            return 0;
        }
        
        if ($valeur >= $max) {
            return 100;
        }

        $plage = $max - $min;
        if ($plage == 0) {
            return 50;
        }

        $pourcentage = (($valeur - $min) / $plage) * 100;

        // Garder au moins 5% si la valeur est supérieure à min (pour la visibilité de la barre)
        if ($pourcentage < 1 && $valeur > $min) {
            $pourcentage = 5;
        }

        return (int) round($pourcentage);
    }

    /**
     * Crée un objet SeuilsSalle avec les valeurs par défaut
     */
    private function creerSeuilsParDefaut(): SeuilsSalle
    {
        $seuils = new SeuilsSalle();
        $seuils->setTemperatureOptimaleMin(19.0);
        $seuils->setTemperatureOptimaleMax(21.0);
        $seuils->setHumiditeOptimaleMin(40.0);
        $seuils->setHumiditeOptimaleMax(60.0);
        $seuils->setCo2OptimalMin(400);
        $seuils->setCo2OptimalMax(1000);
        
        return $seuils;
    }
}
