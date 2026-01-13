<?php

namespace App\Controller\SalleController;

use App\Service\Salle\GestionSalleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for managing rooms (Salles).
 * Handles creation and listing of rooms.
 */
final class GestionSalleController extends AbstractController
{
    /**
     * Lists rooms and handles the room creation form.
     *
     * @param Request $request
     * @param GestionSalleService $gestionSalleService
     * @return Response
     */
    #[Route('/gestion-salle', name: 'app_gestion_salle', methods: ['GET', 'POST'])]
    public function index(Request $request, GestionSalleService $gestionSalleService): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if (!$this->isGranted('ROLE_CM')) {
            throw $this->createAccessDeniedException('Accès réservé aux Chargés de Mission uniquement.');
        }

        $salleData = new \App\Entity\Salle();
        $form = $this->createForm(\App\Form\Salle\SalleType::class, $salleData);

        if ($request->isMethod('POST')) {
            // Récupérer les données brutes du POST
            $nomSalle = $request->request->get('nom_salle');
            $etageId = $request->request->get('etage_id');
            $nbFenetres = $request->request->get('nb_fenetres');
            $exposition = $request->request->get('exposition');

            // Validation manuelle simple
            if (empty($nomSalle) || empty($etageId) || $nbFenetres === null || empty($exposition)) {
                $this->addFlash('error', 'Tous les champs sont requis.');
                return $this->redirectToRoute('app_gestion_salle');
            }

            $result = $gestionSalleService->createSalle(
                $nomSalle,
                (int) $etageId,
                (int) $nbFenetres,
                $exposition
            );

            if ($result['success']) {
                $this->addFlash('success', $result['message']);
            } else {
                $this->addFlash('error', $result['message']);
            }

            return $this->redirectToRoute('app_gestion_salle');
        }

        $data = $gestionSalleService->prepareGestionData();
        $data['form'] = $form->createView();

        return $this->render('gestion_salle/index.html.twig', $data);
    }
}
