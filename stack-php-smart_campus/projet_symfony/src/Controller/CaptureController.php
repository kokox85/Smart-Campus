<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\DonneesRepository;

class CaptureController extends AbstractController
{
    #[Route('/api/captures', name: 'api_captures', methods: ['GET'])]
    public function getCaptures(): JsonResponse
    {
        $jsonFile = $this->getParameter('kernel.project_dir') . '/assets/json/captures.json';
        
        if (!file_exists($jsonFile)) {
            return $this->json(['error' => 'Fichier non trouvé'], Response::HTTP_NOT_FOUND);
        }
        
        $jsonData = file_get_contents($jsonFile);
        $captures = json_decode($jsonData, true);
        
        return $this->json($captures);
    }

    #[Route('/captures', name: 'captures_index')]
    public function index(): Response
    {
        return $this->render('capture/index.html.twig');
    }

    #[Route('/api/test', name: 'captures_index_test')]
    public function getDataList(DonneesRepository $donneesRepository): JsonResponse
    {
        $donneesList = $donneesRepository->findAll();

        return $this->json([
            'donnes' => $donneesList,
        ]);
    }
}