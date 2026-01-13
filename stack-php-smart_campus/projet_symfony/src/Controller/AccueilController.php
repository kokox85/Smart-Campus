<?php

namespace App\Controller;

use App\Service\Accueil\AccueilTechnicienService;
use App\Service\Accueil\AccueilCMService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for the homepage and role-based redirects.
 */
class AccueilController extends AbstractController
{
    /**
     * Redirects users based on their role.
     *
     * @return Response
     */
    #[Route('/accueil', name: 'app_accueil')]
    public function index(): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            return $this->redirectToRoute('app_page_de_liens');
        }

        if (in_array('ROLE_TECHNICIEN', $user->getRoles())) {
            return $this->redirectToRoute('app_accueil_technicien');
        }
        
        if (in_array('ROLE_CM', $user->getRoles())) {
            return $this->redirectToRoute('app_accueil_cm');
        }

        return $this->redirectToRoute('app_page_de_liens');
    }

    /**
     * Technician dashboard.
     *
     * @param AccueilTechnicienService $accueilTechnicienService
     * @return Response
     */
    #[Route('/accueil-technicien', name: 'app_accueil_technicien')]
    public function technicien(AccueilTechnicienService $accueilTechnicienService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_TECHNICIEN');

        $data = $accueilTechnicienService->prepareDashboardData();

        return $this->render('accueil/technicien.html.twig', $data);
    }

    /**
     * Campus Manager (CM) dashboard.
     *
     * @param AccueilCMService $accueilCMService
     * @return Response
     */
    #[Route('/accueil-cm', name: 'app_accueil_cm')]
    public function cm(AccueilCMService $accueilCMService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CM');

        $data = $accueilCMService->prepareDashboardData();

        return $this->render('accueil/cm.html.twig', $data);
    }
}
