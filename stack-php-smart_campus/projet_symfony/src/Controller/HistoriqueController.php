<?php

namespace App\Controller;

use App\Service\Historique\HistoriqueService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\FormFactoryInterface;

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
     * @param FormFactoryInterface $formFactory
     * @return Response
     */
    #[Route('/historique', name: 'app_historique')]
    public function index(
        Request $request,
        HistoriqueService $historiqueService,
        FormFactoryInterface $formFactory
    ): Response
    {
        $form = $formFactory->createNamed('', \App\Form\Filter\HistoriqueFilterType::class);
        $form->handleRequest($request);

        $data = $form->getData();
        $filtres = [
            'batiment' => $data['batiment'] ?? null,
            'salle' => $data['salle'] ?? null,
            'dateDebut' => $data['date_debut'] ?? null,
            'dateFin' => $data['date_fin'] ?? null,
        ];

        $data = $historiqueService->prepareHistoriqueData($filtres);
        $data['form'] = $form->createView();

        return $this->render('historique/index.html.twig', $data);
    }
}
