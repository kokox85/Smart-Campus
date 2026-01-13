<?php

namespace App\Service\Historique;

use App\Entity\Salle;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Service\Capture\Capture;

/**
 * Service principal pour gérer la logique métier de l'historique
 */
class HistoriqueService
{
    public function __construct(
        private readonly BatimentRepository $batimentRepository,
        private readonly SalleRepository $salleRepository,
        private readonly Capture $captureService,
        private readonly HistoriqueChartService $chartService
    ) {
    }

    /**
     * Prépare toutes les données nécessaires pour l'affichage de l'historique
     */
    public function prepareHistoriqueData(array $filtres): array
    {
        $batimentId = $filtres['batimentId'] ?? null;
        $salleId = $filtres['salleId'] ?? null;
        $dateDebut = $filtres['dateDebut'] ?? null;
        $dateFin = $filtres['dateFin'] ?? null;

        // Récupérer tous les bâtiments pour le formulaire de sélection
        $batiments = $this->batimentRepository->findAll();

        // Initialiser les variables
        $salles = [];
        $donneesTemperature = [];
        $donneesCO2 = [];
        $donneesHumidite = [];
        $salle = null;

        // Si un bâtiment est sélectionné, récupérer ses salles
        if ($batimentId) {
            $batiment = $this->batimentRepository->find($batimentId);
            if ($batiment) {
                $salles = $this->salleRepository->findByBatiment($batiment);
            }
        }

        // Si tous les filtres sont remplis, récupérer et traiter les données
        if ($salleId && $dateDebut && $dateFin) {
            $salle = $this->salleRepository->find($salleId);
            if ($salle) {
                $donneesGraphique = $this->getDonneesGraphique($salle, $dateDebut, $dateFin);
                $donneesTemperature = $donneesGraphique['temperature'];
                $donneesCO2 = $donneesGraphique['co2'];
                $donneesHumidite = $donneesGraphique['humidite'];
            }
        }

        return [
            'batiments' => $batiments,
            'salles' => $salles,
            'salle' => $salle,
            'donneesTemperature' => json_encode($donneesTemperature),
            'donneesCO2' => json_encode($donneesCO2),
            'donneesHumidite' => json_encode($donneesHumidite),
            'batimentSelectionne' => $batimentId,
            'salleSelectionnee' => $salleId,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
        ];
    }

    /**
     * Récupère les données de capteurs et les transforme en points de graphique
     */
    private function getDonneesGraphique(Salle $salle, string $dateDebut, string $dateFin): array
    {
        $debut = new \DateTime($dateDebut);
        $fin = new \DateTime($dateFin);

        $donneesEntities = [];

        // On vérifie que la salle possède bien un nom de base de données pour l'API
        if ($salle->getDbname()) {
            try {
                // Récupérer les données depuis l'API entre les deux dates
                $donneesEntities = $this->captureService->getInterval(
                    $salle->getNomSalle(),
                    $debut->format('Y-m-d'),
                    $fin->format('Y-m-d')
                );
            } catch (\Exception $e) {
                $donneesEntities = [];
            }
        }

        // Transformer les données en points de graphique
        return $this->chartService->transformerEnPointsGraphique($donneesEntities, $salle);
    }
}
