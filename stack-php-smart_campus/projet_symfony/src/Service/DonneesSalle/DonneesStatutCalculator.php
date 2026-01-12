<?php

namespace App\Service\DonneesSalle;

/**
 * Service pour calculer les statuts et pourcentages des données de capteurs
 */
class DonneesStatutCalculator
{
    /**
     * Calcule le pourcentage de remplissage de la barre de progression
     * et détermine la classe et le label de statut
     */
    public function calculerPourcentageEtStatut(string $nom, float $valeur): array
    {
        $nomNormalise = strtolower($nom);

        $statutClasse = 'optimal';
        $statutLabel = 'Optimal';
        $labelIdeal = '';
        $dateActuelle = new \DateTime();
        $mois = (int) $dateActuelle->format('m');

        if ($nomNormalise === 'temperature') {
            return $this->calculerTemperature($valeur, $mois);
        } elseif ($nomNormalise === 'co2') {
            return $this->calculerCO2($valeur);
        } elseif ($nomNormalise === 'humidite') {
            return $this->calculerHumidite($valeur);
        }

        return ['pourcentage' => 0, 'statutClasse' => 'optimal', 'statutLabel' => '—', 'labelIdeal' => '—'];
    }

    private function calculerTemperature(float $valeur, int $mois): array
    {
        // Hiver (Novembre à Mai)
        if ($mois >= 11 || $mois <= 5) {
            $min = 0.0;
            $max = 40.0;
            $vertMin = 17.0;
            $vertMax = 21.0;
            $jauneFroidMin = 14.0;
            $jauneChaudMax = 23.0;
            $labelIdeal = "Idéal: 17-21°C";
        } else {
            // Été (Juin à Octobre)
            $min = 0.0;
            $max = 40.0;
            $vertMin = 24.0;
            $vertMax = 28.0;
            $jauneFroidMin = 22.0;
            $jauneChaudMax = 30.0;
            $labelIdeal = "Idéal: 24-28°C";
        }

        if ($valeur < $jauneFroidMin || $valeur > $jauneChaudMax) {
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

    private function calculerCO2(float $valeur): array
    {
        $min = 400.0;
        $max = 2000.0;
        $labelIdeal = "Idéal: 440-1000 ppm";

        if ($valeur >= 1500) {
            $statutClasse = 'danger-haut';
            $statutLabel = 'Élevé';
        } elseif ($valeur >= 1000) {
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

    private function calculerHumidite(float $valeur): array
    {
        $min = 20.0;
        $max = 80.0;
        $vertMin = 40.0;
        $vertMax = 60.0;
        $jauneMin = 35.0;
        $jauneMax = 65.0;
        $labelIdeal = "Idéal: 40-60%";

        if ($valeur < $jauneMin || $valeur >= $jauneMax) {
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

        // Garder au moins 5% pour la visibilité
        if ($pourcentage < 1 && $valeur > $min) {
            $pourcentage = 5;
        }

        return (int) round($pourcentage);
    }
}
