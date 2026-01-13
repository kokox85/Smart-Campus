<?php

namespace App\Controller\SalleController;

use App\Service\Salle\GestionSalleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GestionSalleController extends AbstractController
{
    #[Route('/gestion-salle', name: 'app_gestion_salle', methods: ['GET', 'POST'])]
    public function index(Request $request, GestionSalleService $gestionSalleService): Response
    {
        // Vérifier que l'utilisateur est connecté et a le rôle CM
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if (!$this->isGranted('ROLE_CM')) {
            throw $this->createAccessDeniedException('Accès réservé aux Chargés de Mission uniquement.');
        }

        // Traitement du formulaire d'ajout de salle (POST)
        if ($request->isMethod('POST')) {
            $nomSalle = $request->request->get('nom_salle');
            $etageId = (int) $request->request->get('etage_id');
            $nbFenetres = (int) $request->request->get('nb_fenetres');
            $exposition = $request->request->get('exposition');

            // Déléguer la création au service
            $result = $gestionSalleService->createSalle($nomSalle, $etageId, $nbFenetres, $exposition);

            if ($result['success']) {
                $this->addFlash('success', $result['message']);
            } else {
                $this->addFlash('error', $result['message']);
            }

            return $this->redirectToRoute('app_gestion_salle');
        }

        // Affichage de la liste des salles (GET) - déléguer au service
        $data = $gestionSalleService->prepareGestionData();

        return $this->render('gestion_salle/index.html.twig', $data);
    }
}
