<?php

namespace App\Controller;

use App\Repository\DonneesRepository;
use App\Repository\SalleRepository;
use App\Repository\BatimentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

final class HistoriqueController extends AbstractController
{
    #[Route('/historique', name: 'app_historique')]
    public function index(
        Request $request, 
        ChartBuilderInterface $chartBuilder,
        DonneesRepository $donneesRepository, 
        SalleRepository $salleRepository,
        BatimentRepository $batimentRepository
    ): Response
    {
        // Récupérer tous les bâtiments pour le formulaire de sélection
        $batiments = $batimentRepository->findAll();
        
        // Récupérer les paramètres de filtrage
        $batimentId = $request->query->get('batiment');
        $salleId = $request->query->get('salle');
        $dateDebut = $request->query->get('date_debut');
        $dateFin = $request->query->get('date_fin');
        
        // Filtrer les salles par bâtiment si un bâtiment est sélectionné
        $salles = [];
        if ($batimentId) {
            $batiment = $batimentRepository->find($batimentId);
            if ($batiment) {
                // Récupérer les salles du bâtiment via les étages
                foreach ($batiment->getEtages() as $etage) {
                    foreach ($etage->getSalles() as $salle) {
                        $salles[] = $salle;
                    }
                }
            }
        } else {
            // Si aucun bâtiment n'est sélectionné, afficher toutes les salles
            $salles = $salleRepository->findAll();
        }
        
        $chartTemperature = null;
        $chartCO2 = null;
        $chartHumidite = null;
        $salle = null;
        
        // Si des filtres sont appliqués
        if ($salleId && $dateDebut && $dateFin) {
            $salle = $salleRepository->find($salleId);
            
            // Vérifier que la salle existe
            if (!$salle) {
                return $this->render('historique/index.html.twig', [
                    'batiments' => $batiments,
                    'salles' => $salles,
                    'chartTemperature' => null,
                    'chartCO2' => null,
                    'chartHumidite' => null,
                    'batimentSelectionne' => $batimentId,
                    'salleSelectionnee' => $salleId,
                    'dateDebut' => $dateDebut,
                    'dateFin' => $dateFin,
                    'salle' => null,
                ]);
            }
            
            // Convertir les dates en objets DateTime
            $dateDebutObj = \DateTime::createFromFormat('Y-m-d\TH:i', $dateDebut);
            $dateFinObj = \DateTime::createFromFormat('Y-m-d\TH:i', $dateFin);
            
            // Récupérer les données filtrées
            $donneesEntities = $donneesRepository->createQueryBuilder('d')
                ->where('d.salle = :salle')
                ->andWhere('d.dateCapture BETWEEN :debut AND :fin')
                ->setParameter('salle', $salle)
                ->setParameter('debut', $dateDebutObj)
                ->setParameter('fin', $dateFinObj)
                ->orderBy('d.dateCapture', 'ASC')
                ->getQuery()
                ->getResult();
            
            // Préparer les données pour le graphique
            $labels = [];
            $dataByNom = [];
            
            foreach ($donneesEntities as $donnee) {
                $dateLabel = $donnee->getDateCapture()->format('d/m H:i');
                $nom = $donnee->getNom();
                $valeur = floatval($donnee->getValeur());
                
                if (!in_array($dateLabel, $labels)) {
                    $labels[] = $dateLabel;
                }
                
                if (!isset($dataByNom[$nom])) {
                    $dataByNom[$nom] = [];
                }
                
                $dataByNom[$nom][] = $valeur;
            }
            
            // Debug: vérifier si on a des données
            if (empty($donneesEntities)) {
                // Pas de données trouvées, afficher un message
                $this->addFlash('warning', 'Aucune donnée trouvée pour cette période.');
            }
            
            // Créer un graphique pour la température
            if (isset($dataByNom['temperature'])) {
                $chartTemperature = $chartBuilder->createChart(Chart::TYPE_LINE);
                
                // Détecter la saison actuelle (novembre-mai = hiver, juin-août = été)
                $moisActuel = (int) date('m');
                $estHiver = ($moisActuel >= 11 || $moisActuel <= 5);
                
                // Objectifs selon la saison
                $tempObjectif = $estHiver ? 19 : 26;
                $tempMin = $estHiver ? 17 : 24;
                $tempMax = $estHiver ? 21 : 28;
                
                $chartTemperature->setData([
                    'labels' => $labels,
                    'datasets' => [
                        [
                            'label' => 'Température (°C)',
                            'backgroundColor' => 'rgb(255, 99, 132)',
                            'borderColor' => 'rgb(255, 99, 132)',
                            'data' => $dataByNom['temperature'],
                            'tension' => 0.4,
                            'fill' => false,
                            'order' => 1,
                        ],
                        // Ligne objectif (température idéale)
                        [
                            'label' => 'Objectif (' . $tempObjectif . '°C)',
                            'borderColor' => 'rgb(75, 192, 75)',
                            'backgroundColor' => 'rgb(75, 192, 75)',
                            'data' => array_fill(0, count($labels), $tempObjectif),
                            'borderWidth' => 2,
                            'fill' => false,
                            'pointRadius' => 0,
                            'order' => 2,
                        ],
                        // Ligne seuil minimum
                        [
                            'label' => 'Seuil min (' . $tempMin . '°C)',
                            'borderColor' => 'rgba(54, 162, 235, 0.6)',
                            'backgroundColor' => 'rgba(54, 162, 235, 0.6)',
                            'data' => array_fill(0, count($labels), $tempMin),
                            'borderWidth' => 3,
                            'fill' => false,
                            'pointRadius' => 0,
                            'order' => 3,
                        ],
                        // Ligne seuil maximum
                        [
                            'label' => 'Seuil max (' . $tempMax . '°C)',
                            'borderColor' => 'rgba(255, 159, 64, 0.6)',
                            'backgroundColor' => 'rgba(255, 159, 64, 0.6)',
                            'data' => array_fill(0, count($labels), $tempMax),
                            'borderWidth' => 2,
                            'fill' => false,
                            'pointRadius' => 0,
                            'order' => 3,
                        ],
                    ],
                ]);
                $chartTemperature->setOptions([
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'scales' => [
                        'y' => [
                            'beginAtZero' => false,
                            'title' => [
                                'display' => true,
                                'text' => 'Température (°C)',
                            ],
                        ],
                        'x' => [
                            'title' => [
                                'display' => true,
                                'text' => 'Heure',
                            ],
                        ],
                    ],
                    'plugins' => [
                        'title' => [
                            'display' => true,
                            'text' => '🌡️ Évolution de la température - Salle ' . $salle->getNomSalle(),
                            'font' => [
                                'size' => 16,
                            ],
                        ],
                        'legend' => [
                            'display' => true,
                            'position' => 'bottom',
                        ],
                    ],
                ]);
            }
            
            // Créer un graphique pour le CO2
            if (isset($dataByNom['co2'])) {
                $chartCO2 = $chartBuilder->createChart(Chart::TYPE_LINE);
                $chartCO2->setData([
                    'labels' => $labels,
                    'datasets' => [
                        [
                            'label' => 'CO2 (ppm)',
                            'backgroundColor' => 'rgb(255, 206, 86)',
                            'borderColor' => 'rgb(255, 206, 86)',
                            'data' => $dataByNom['co2'],
                            'tension' => 0.4,
                            'fill' => false,
                            'order' => 1,
                        ],
                        // Zone verte (440-1000 ppm) - limite supérieure
                        [
                            'label' => 'Zone verte max (1000 ppm)',
                            'borderColor' => 'rgba(75, 192, 75, 0.8)',
                            'backgroundColor' => 'rgba(75, 192, 75, 0.8)',
                            'data' => array_fill(0, count($labels), 1000),
                            'borderWidth' => 3,
                            'fill' => false,
                            'pointRadius' => 0,
                            'order' => 2,
                        ],
                        // Zone jaune (1000-1500 ppm) - limite supérieure
                        [
                            'label' => 'Zone jaune max (1500 ppm)',
                            'borderColor' => 'rgba(255, 159, 64, 0.8)',
                            'backgroundColor' => 'rgba(255, 159, 64, 0.8)',
                            'data' => array_fill(0, count($labels), 1500),
                            'borderWidth' => 3,
                            'fill' => false,
                            'pointRadius' => 0,
                            'order' => 3,
                        ],
                        // Zone rouge (>1500 ppm)
                        [
                            'label' => 'Zone rouge (>1500 ppm)',
                            'borderColor' => 'rgba(255, 99, 132, 0.8)',
                            'backgroundColor' => 'rgba(255, 99, 132, 0.8)',
                            'data' => array_fill(0, count($labels), 1500),
                            'borderWidth' => 2,
                            'fill' => false,
                            'pointRadius' => 0,
                            'order' => 4,
                        ],
                    ],
                ]);
                $chartCO2->setOptions([
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'scales' => [
                        'y' => [
                            'beginAtZero' => false,
                            'title' => [
                                'display' => true,
                                'text' => 'Concentration (ppm)',
                            ],
                        ],
                        'x' => [
                            'title' => [
                                'display' => true,
                                'text' => 'Heure',
                            ],
                        ],
                    ],
                    'plugins' => [
                        'title' => [
                            'display' => true,
                            'text' => '🌫️ Niveau de CO2 - Salle ' . $salle->getNomSalle(),
                            'font' => [
                                'size' => 16,
                            ],
                        ],
                        'legend' => [
                            'display' => true,
                            'position' => 'bottom',
                        ],
                    ],
                ]);
            }
            
            // Créer un graphique pour l'humidité
            if (isset($dataByNom['humidite'])) {
                $chartHumidite = $chartBuilder->createChart(Chart::TYPE_LINE);
                $chartHumidite->setData([
                    'labels' => $labels,
                    'datasets' => [
                        [
                            'label' => 'Humidité (%)',
                            'backgroundColor' => 'rgb(54, 162, 235)',
                            'borderColor' => 'rgb(54, 162, 235)',
                            'data' => $dataByNom['humidite'],
                            'tension' => 0.4,
                            'fill' => false,
                            'order' => 1,
                        ],
                        // Seuil critique d'humidité (70%)
                        [
                            'label' => 'Seuil critique (70%)',
                            'borderColor' => 'rgba(255, 99, 132, 0.8)',
                            'backgroundColor' => 'rgba(255, 99, 132, 0.8)',
                            'data' => array_fill(0, count($labels), 70),
                            'borderWidth' => 3,
                            'fill' => false,
                            'pointRadius' => 0,
                            'order' => 2,
                        ],
                    ],
                ]);
                $chartHumidite->setOptions([
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'scales' => [
                        'y' => [
                            'beginAtZero' => false,
                            'min' => 0,
                            'max' => 100,
                            'title' => [
                                'display' => true,
                                'text' => 'Humidité (%)',
                            ],
                        ],
                        'x' => [
                            'title' => [
                                'display' => true,
                                'text' => 'Heure',
                            ],
                        ],
                    ],
                    'plugins' => [
                        'title' => [
                            'display' => true,
                            'text' => '💧 Taux d\'humidité - Salle ' . $salle->getNomSalle(),
                            'font' => [
                                'size' => 16,
                            ],
                        ],
                        'legend' => [
                            'display' => true,
                            'position' => 'bottom',
                        ],
                    ],
                ]);
            }
        }
        
        return $this->render('historique/index.html.twig', [
            'batiments' => $batiments,
            'salles' => $salles,
            'chartTemperature' => $chartTemperature,
            'chartCO2' => $chartCO2,
            'chartHumidite' => $chartHumidite,
            'batimentSelectionne' => $batimentId,
            'salleSelectionnee' => $salleId,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'salle' => $salle,
        ]);
    }
}
