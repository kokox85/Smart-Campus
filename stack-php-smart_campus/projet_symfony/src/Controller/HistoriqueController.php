<?php

namespace App\Controller;

use App\Service\Historique\HistoriqueService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HistoriqueController extends AbstractController
{
    #[Route('/historique', name: 'app_historique')]
    public function index(Request $request, HistoriqueService $historiqueService): Response
    {
        // Récupérer les paramètres de filtrage depuis la requête
        $filtres = [
            'batimentId' => $request->query->get('batiment'),
            'salleId' => $request->query->get('salle'),
            'dateDebut' => $request->query->get('date_debut'),
            'dateFin' => $request->query->get('date_fin'),
        ];

        // Déléguer la logique métier au service
        $data = $historiqueService->prepareHistoriqueData($filtres);

        return $this->render('historique/index.html.twig', $data);
    }
}
