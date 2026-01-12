<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Service\Alerte\AlerteFilterService;

final class AlerteController extends AbstractController
{
    #[Route('/alerte', name: 'app_alerte')]
    public function index(
        Request $request,
        AlerteFilterService $alerteFilterService,
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository
    ): Response
    {
        $alertes = $alerteFilterService->getFilteredAlertes($request);
        $filtres = $alerteFilterService->extractFilters($request);
        $alerteNb = count($alertes);

        $batiments = $batimentRepository->findAll();
        $salles = $salleRepository->findAll();

        return $this->render('alerte/index.html.twig', [
            'controller_name' => 'AlerteController',
            'alertes' => $alertes,
            'alerteNb' => $alerteNb,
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

        $batiments = $batimentRepository->findAll();
        $salles = $salleRepository->findAll();

        return $this->render('alerte_user/index.html.twig', [
            'controller_name' => 'AlerteController',
            'alertes' => $alertes,
            'alerteNb' => $alerteNb,
            'batiments' => $batiments,
            'salles' => $salles,
            'filtres' => $filtres
        ]);
    }
}
