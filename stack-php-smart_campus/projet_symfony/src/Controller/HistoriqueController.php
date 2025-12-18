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
        
        // Initialiser les variables
        $salles = [];
        $donneesTemperature = [];
        $donneesCO2 = [];
        $donneesHumidite = [];
        $salle = null;
        
        // Si un bâtiment est sélectionné, récupérer ses salles
        if ($batimentId) {
            $batiment = $batimentRepository->find($batimentId);
            if ($batiment) {
                $salles = [];
                foreach ($batiment->getEtages() as $etage) {
                    $sallesDeLEtage = $salleRepository->findBy(['etage' => $etage]);
                    $salles = array_merge($salles, $sallesDeLEtage);
                }
            }
        }
        
        // Si tous les filtres sont remplis, récupérer et traiter les données
        if ($salleId && $dateDebut && $dateFin) {
            $salle = $salleRepository->find($salleId);
            $debut = new \DateTime($dateDebut);
            $fin = new \DateTime($dateFin);
            
            // Récupérer TOUTES les données brutes (toutes les 15 min)
            $donneesEntities = $donneesRepository->createQueryBuilder('d')
                ->where('d.salle = :salle')
                ->andWhere('d.dateCapture BETWEEN :debut AND :fin')
                ->setParameter('salle', $salle)
                ->setParameter('debut', $debut)
                ->setParameter('fin', $fin)
                ->orderBy('d.dateCapture', 'ASC')
                ->getQuery()
                ->getResult();

            // Séparer et formater les données par type pour JavaScript
            foreach ($donneesEntities as $donnee) {
                $timestamp = $donnee->getDateCapture()->getTimestamp() * 1000; // milliseconds pour JS
                $value = is_numeric($donnee->getValeur()) ? (float)$donnee->getValeur() : 0.0;
                
                $point = [
                    'x' => $timestamp,
                    'y' => round($value, 2)
                ];
                
                $nomLower = strtolower($donnee->getNom());
                
                if ($nomLower === 'temperature') {
                    $donneesTemperature[] = $point;
                } elseif ($nomLower === 'co2') {
                    $donneesCO2[] = $point;
                } elseif ($nomLower === 'humidite') {
                    $donneesHumidite[] = $point;
                }
            }
            
            // Trier par timestamp
            usort($donneesTemperature, fn($a, $b) => $a['x'] <=> $b['x']);
            usort($donneesCO2, fn($a, $b) => $a['x'] <=> $b['x']);
            usort($donneesHumidite, fn($a, $b) => $a['x'] <=> $b['x']);
        }
        
        return $this->render('historique/index.html.twig', [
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
        ]);
    }
}
