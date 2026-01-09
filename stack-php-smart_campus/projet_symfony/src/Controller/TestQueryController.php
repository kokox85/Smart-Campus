<?php

namespace App\Controller;

use App\Repository\BatimentRepository;
use App\Repository\DonneesRepository;
use App\Repository\SalleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TestQueryController extends AbstractController
{
    #[Route('/test-queries', name: 'app_test_queries')]
    public function index(
        DonneesRepository $donneesRepository,
        SalleRepository $salleRepository,
        \App\Service\Capture\Capture $captureService
    ): Response
    {
        try {
            $apiCaptures = $captureService->getInterval('D001', '2025-12-22', '2025-12-22');
        } catch (\Exception $e) {
            $apiCaptures = [];
            $apiError = $e->getMessage();
        }

        return $this->render('test_query/index.html.twig', [
            'controller_name' => 'TestQueryController',
            'api_captures' => $apiCaptures,
            'api_error' => $apiError ?? null,
        ]);
    }
}
