<?php

namespace App\Controller;

use App\Service\Historique\HistoriqueService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for viewing history of data/events.
 */
final class HistoriqueController extends AbstractController
{
    /**
     * Displays the history page with optional filters.
     *
     * @param Request $request
     * @param HistoriqueService $historiqueService
     * @return Response
     */
    #[Route('/historique', name: 'app_historique')]
    public function index(Request $request, HistoriqueService $historiqueService): Response
    {
        $filtres = [
            'batimentId' => $request->query->get('batiment'),
            'salleId' => $request->query->get('salle'),
            'dateDebut' => $request->query->get('date_debut'),
            'dateFin' => $request->query->get('date_fin'),
        ];

        $data = $historiqueService->prepareHistoriqueData($filtres);

        return $this->render('historique/index.html.twig', $data);
    }
}
