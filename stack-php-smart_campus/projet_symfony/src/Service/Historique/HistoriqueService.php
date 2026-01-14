<?php

namespace App\Service\Historique;

use App\Entity\Salle;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Service\Capture\Capture;

/**
 * Service principal pour gérer la logique métier de l'historique
 */
/**
 * Service principal de gestion de l'historique des données des salles.
 * Coordonne la récupération des données et leur préparation pour l'affichage.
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
     * Prépare toutes les données nécessaires pour l'affichage de l'historique.
     *
     * @param array $filtres Les filtres du formulaire
     * @return array<string, mixed> Les données pour la vue
     */
    public function prepareHistoriqueData(array $filtres): array
    {
        $batiment = $filtres['batiment'] ?? null;
        $salle = $filtres['salle'] ?? null;
        $dateDebut = $filtres['dateDebut'] ?? null;
        $dateFin = $filtres['dateFin'] ?? null;

        // Récupérer tous les bâtiments pour le formulaire de sélection
        $batiments = $this->batimentRepository->findAll();

        // Initialiser les variables
        $salles = [];
        $donneesTemperature = [];
        $donneesCO2 = [];
        $donneesHumidite = [];

        // Si un bâtiment est sélectionné, récupérer ses salles
        if ($batiment) {
            $salles = $this->salleRepository->findByBatiment($batiment);
        }

        // Si tous les filtres sont remplis, récupérer et traiter les données
        if ($salle && $dateDebut && $dateFin) {
            $dateDebutStr = $dateDebut instanceof \DateTimeInterface
                ? $dateDebut->format('Y-m-d H:i:s')
                : $dateDebut;
            $dateFinStr = $dateFin instanceof \DateTimeInterface
                ? $dateFin->format('Y-m-d H:i:s')
                : $dateFin;

            $donneesGraphique = $this->getDonneesGraphique($salle, $dateDebutStr, $dateFinStr);
            $donneesTemperature = $donneesGraphique['temperature'];
            $donneesCO2 = $donneesGraphique['co2'];
            $donneesHumidite = $donneesGraphique['humidite'];
        }

        return [
            'batiments' => $batiments,
            'salles' => $salles,
            'salle' => $salle,
            'donneesTemperature' => json_encode($donneesTemperature),
            'donneesCO2' => json_encode($donneesCO2),
            'donneesHumidite' => json_encode($donneesHumidite),
            'batimentSelectionne' => $batiment?->getId(),
            'salleSelectionnee' => $salle?->getId(),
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
