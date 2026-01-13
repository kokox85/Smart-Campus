<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Repository\AlerteRepository;
use App\Service\Alerte\AlerteFilterService;
use App\Service\Alerte\AlerteGestion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

final class AlerteController extends AbstractController
{
    #[Route('/alerte', name: 'app_alerte')]
    public function index(
        Request $request,
        AlerteFilterService $alerteFilterService,
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository,
        AlerteGestion $alerteGestion
    ): Response
    {
        // Créer les alertes seulement si nécessaire
        $alerteGestion->createAlertesIfNeeded();
        
        $alertes = $alerteFilterService->getFilteredAlertes($request);
        $filtres = $alerteFilterService->extractFilters($request);
        $alerteNb = count($alertes);
        
        // Compter les alertes critiques
        $alertesCritiques = count(array_filter($alertes, function($alerte) {
            return $alerte->getCriticite() === 'critique';
        }));

        $batiments = $batimentRepository->findAll();
        $salles = $salleRepository->findAll();

        return $this->render('alerte/index.html.twig', [
            'controller_name' => 'AlerteController',
            'alertes' => $alertes,
            'alerteNb' => $alerteNb,
            'alertesCritiques' => $alertesCritiques,
            'batiments' => $batiments,
            'salles' => $salles,
            'filtres' => $filtres
        ]);
    }

    #[Route('/alerte-usager', name: 'app_alerte_user')]
    public function alerteUser(
        Request $request,
        AlerteFilterService $alerteFilterService,
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository
    ): Response
    {
        $alertes = $alerteFilterService->getFilteredAlertes($request);
        $filtres = $alerteFilterService->extractFilters($request);
        $alerteNb = count($alertes);
        
        // Compter les alertes critiques
        $alertesCritiques = count(array_filter($alertes, function($alerte) {
            return $alerte->getCriticite() === 'critique';
        }));

        $batiments = $batimentRepository->findAll();
        $salles = $salleRepository->findAll();

        return $this->render('alerte_user/index.html.twig', [
            'controller_name' => 'AlerteController',
            'alertes' => $alertes,
            'alerteNb' => $alerteNb,
            'alertesCritiques' => $alertesCritiques,
            'batiments' => $batiments,
            'salles' => $salles,
            'filtres' => $filtres
        ]);
    }

    #[Route('/alerte/delete/{id}', name: 'app_alerte_delete', methods: ['POST'])]
    public function delete(
        int $id,
        AlerteRepository $alerteRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse
    {
        $alerte = $alerteRepository->find($id);

        if (!$alerte) {
            return new JsonResponse(['error' => 'Alerte non trouvée'], 404);
        }

        $entityManager->remove($alerte);
        $entityManager->flush();

        return new JsonResponse(['success' => true]);
    }
}
