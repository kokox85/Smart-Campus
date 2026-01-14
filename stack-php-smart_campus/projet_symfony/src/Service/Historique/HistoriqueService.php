<?php

namespace App\Service\Historique;

use App\Entity\Salle;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Service\Capture\Capture;

/**
 * Service métier pour l'historique des données de capteurs.
 *
 * Coordonne la récupération, le traitement et la préparation des données
 * pour l'affichage sous forme de graphiques.
 */
class HistoriqueService
{
    /**
     * Injection des dépendances via le constructeur.
     *
     * @param BatimentRepository $batimentRepository Pour charger les bâtiments
     * @param SalleRepository $salleRepository Pour charger les salles d'un bâtiment
     * @param Capture $captureService Pour récupérer les données de l'API
     * @param HistoriqueChartService $chartService Pour transformer les données en points de graphique
     */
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
     * @param array $filtres Les filtres du formulaire (batiment, salle, dateDebut, dateFin)
     * @return array<string, mixed> Les données pour la vue Twig
     */
    public function prepareHistoriqueData(array $filtres): array
    {
        // Extraction des filtres
        $batiment = $filtres['batiment'] ?? null;    // Objet Batiment ou null
        $salle = $filtres['salle'] ?? null;          // Objet Salle ou null
        $dateDebut = $filtres['dateDebut'] ?? null;  // Objet DateTime ou null
        $dateFin = $filtres['dateFin'] ?? null;      // Objet DateTime ou null

        // Charge tous les bâtiments pour le select du formulaire
        $batiments = $this->batimentRepository->findAll();

        // Initialisation des variables de sortie
        $salles = [];
        $donneesTemperature = [];
        $donneesCO2 = [];
        $donneesHumidite = [];

        // Si un bâtiment est sélectionné, charge ses salles
        if ($batiment) {
            $salles = $this->salleRepository->findByBatiment($batiment);
        }

        // Si tous les filtres sont renseignés, récupère les données de capteurs
        if ($salle && $dateDebut && $dateFin) {
            // Convertit les objets DateTime en strings au format attendu par l'API
            $dateDebutStr = $dateDebut instanceof \DateTimeInterface
                ? $dateDebut->format('Y-m-d H:i:s')
                : $dateDebut;
            $dateFinStr = $dateFin instanceof \DateTimeInterface
                ? $dateFin->format('Y-m-d H:i:s')
                : $dateFin;

            // Récupère et transforme les données en points de graphique
            $donneesGraphique = $this->getDonneesGraphique($salle, $dateDebutStr, $dateFinStr);
            $donneesTemperature = $donneesGraphique['temperature'];
            $donneesCO2 = $donneesGraphique['co2'];
            $donneesHumidite = $donneesGraphique['humidite'];
        }

        // Retourne toutes les données pour le template
        return [
            'batiments' => $batiments,                                  // Liste de tous les bâtiments
            'salles' => $salles,                                        // Salles du bâtiment sélectionné
            'salle' => $salle,                                          // Salle sélectionnée (objet)
            'donneesTemperature' => json_encode($donneesTemperature),   // Données JSON pour Chart.js
            'donneesCO2' => json_encode($donneesCO2),                   // Données JSON pour Chart.js
            'donneesHumidite' => json_encode($donneesHumidite),         // Données JSON pour Chart.js
            'batimentSelectionne' => $batiment?->getId(),               // ID pour présélection du select
            'salleSelectionnee' => $salle?->getId(),                    // ID pour présélection du select
            'dateDebut' => $dateDebut,                                  // Objet DateTime pour affichage
            'dateFin' => $dateFin,                                      // Objet DateTime pour affichage
        ];
    }

    /**
     * Récupère les données de capteurs depuis l'API et les transforme en points de graphique.
     *
     * @param Salle $salle La salle pour laquelle récupérer les données
     * @param string $dateDebut Date de début au format 'Y-m-d H:i:s'
     * @param string $dateFin Date de fin au format 'Y-m-d H:i:s'
     * @return array Tableau avec 3 clés : temperature, co2, humidite (chacune contient un tableau de points)
     */
    private function getDonneesGraphique(Salle $salle, string $dateDebut, string $dateFin): array
    {
        // Convertit les strings en objets DateTime pour l'API
        $debut = new \DateTime($dateDebut);
        $fin = new \DateTime($dateFin);

        $donneesEntities = [];

        // Vérifie que la salle a un nom de BDD configuré pour l'API
        if ($salle->getDbname()) {
            try {
                // Appel à l'API pour récupérer les données entre les deux dates
                // Format attendu : 'Y-m-d' (l'API ne gère que les dates, pas les heures)
                $donneesEntities = $this->captureService->getInterval(
                    $salle->getNomSalle(),
                    $debut->format('Y-m-d'),
                    $fin->format('Y-m-d')
                );
            } catch (\Exception $e) {
                // En cas d'erreur API, retourne un tableau vide (graphiques vides)
                $donneesEntities = [];
            }
        }

        // Transforme les données brutes en points de graphique (format Chart.js)
        // Retourne : ['temperature' => [...], 'co2' => [...], 'humidite' => [...]]
        return $this->chartService->transformerEnPointsGraphique($donneesEntities, $salle);
    }
}
