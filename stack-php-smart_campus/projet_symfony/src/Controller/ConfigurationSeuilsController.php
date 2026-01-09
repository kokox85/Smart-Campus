<?php

namespace App\Controller;

use App\Entity\SeuilsSalle;
use App\Repository\SeuilsSalleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ConfigurationSeuilsController extends AbstractController
{
    #[Route('/configuration-seuils', name: 'app_configuration_seuils')]
    public function index(
        SeuilsSalleRepository $seuilsRepository
    ): Response {
        // Vérifier que l'utilisateur est un Chargé de Mission
        $this->denyAccessUnlessGranted('ROLE_CM');

        // Récupérer les seuils globaux ou créer des seuils par défaut
        $seuils = $seuilsRepository->findGlobalSeuils();
        
        if (!$seuils) {
            // Valeurs par défaut (celles actuellement dans le code)
            $seuils = new SeuilsSalle();
            $seuils->setTemperatureOptimaleMin(17.0);
            $seuils->setTemperatureOptimaleMax(22.4);
            $seuils->setHumiditeOptimaleMin(40.0);
            $seuils->setHumiditeOptimaleMax(60.0);
            $seuils->setCo2OptimalMin(400);
            $seuils->setCo2OptimalMax(1000);
        }

        return $this->render('configuration_seuils/index.html.twig', [
            'seuils' => $seuils,
        ]);
    }

    #[Route('/configuration-seuils/enregistrer', name: 'app_configuration_seuils_save', methods: ['POST'])]
    public function save(
        Request $request,
        SeuilsSalleRepository $seuilsRepository,
        EntityManagerInterface $em
    ): JsonResponse {
        // Vérifier que l'utilisateur est un Chargé de Mission
        $this->denyAccessUnlessGranted('ROLE_CM');

        // Récupérer les données du formulaire
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Données invalides'
            ], 400);
        }

        // Récupérer ou créer les seuils globaux
        $seuils = $seuilsRepository->findGlobalSeuils();
        if (!$seuils) {
            $seuils = new SeuilsSalle();
        }

        try {
            // Validation manuelle des valeurs
            $tempMin = (float)$data['temperature_min'];
            $tempMax = (float)$data['temperature_max'];
            $humMin = (float)$data['humidite_min'];
            $humMax = (float)$data['humidite_max'];
            $co2Min = (int)$data['co2_min'];
            $co2Max = (int)$data['co2_max'];

            // Vérifier les plages
            if ($tempMin < 0 || $tempMin > 40 || $tempMax < 0 || $tempMax > 40) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'La température doit être entre 0°C et 40°C'
                ], 400);
            }

            if ($tempMin >= $tempMax) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'La température maximale doit être supérieure à la minimale'
                ], 400);
            }

            if ($humMin < 0 || $humMin > 100 || $humMax < 0 || $humMax > 100) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'L\'humidité doit être entre 0% et 100%'
                ], 400);
            }

            if ($humMin >= $humMax) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'L\'humidité maximale doit être supérieure à la minimale'
                ], 400);
            }

            if ($co2Min < 0 || $co2Min > 5000 || $co2Max < 0 || $co2Max > 5000) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Le CO2 doit être entre 0 ppm et 5000 ppm'
                ], 400);
            }

            if ($co2Min >= $co2Max) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Le CO2 maximal doit être supérieur au minimal'
                ], 400);
            }

            // Valider et assigner les valeurs
            $seuils->setTemperatureOptimaleMin($tempMin);
            $seuils->setTemperatureOptimaleMax($tempMax);
            $seuils->setHumiditeOptimaleMin($humMin);
            $seuils->setHumiditeOptimaleMax($humMax);
            $seuils->setCo2OptimalMin($co2Min);
            $seuils->setCo2OptimalMax($co2Max);

            // Sauvegarder
            $em->persist($seuils);
            $em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Seuils enregistrés avec succès',
                'seuils' => $seuils->getSeuilsCalcules()
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement : ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/configuration-seuils/previsualiser', name: 'app_configuration_seuils_preview', methods: ['POST'])]
    public function previsualiser(Request $request): JsonResponse
    {
        // Vérifier que l'utilisateur est un Chargé de Mission
        $this->denyAccessUnlessGranted('ROLE_CM');

        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Données invalides'
            ], 400);
        }

        try {
            // Créer un objet temporaire pour calculer les seuils
            $tempSeuils = new SeuilsSalle();
            $tempSeuils->setTemperatureOptimaleMin((float)$data['temperature_min']);
            $tempSeuils->setTemperatureOptimaleMax((float)$data['temperature_max']);
            $tempSeuils->setHumiditeOptimaleMin((float)$data['humidite_min']);
            $tempSeuils->setHumiditeOptimaleMax((float)$data['humidite_max']);
            $tempSeuils->setCo2OptimalMin((int)$data['co2_min']);
            $tempSeuils->setCo2OptimalMax((int)$data['co2_max']);

            return new JsonResponse([
                'success' => true,
                'seuils' => $tempSeuils->getSeuilsCalcules()
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du calcul : ' . $e->getMessage()
            ], 500);
        }
    }
}
