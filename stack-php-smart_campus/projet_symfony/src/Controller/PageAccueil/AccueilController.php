<?php

namespace App\Controller\PageAccueil;

use App\Service\Accueil\AccueilCMService;
use App\Service\Accueil\AccueilTechnicienService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AccueilController extends AbstractController
{
    #[Route('/accueil', name: 'app_accueil')]
    public function index(): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            return $this->redirectToRoute('app_page_de_liens');
        }

        // Redirection selon le rôle
        if (in_array('ROLE_TECHNICIEN', $user->getRoles())) {
            return $this->redirectToRoute('app_accueil_technicien');
        }
        
        if (in_array('ROLE_CM', $user->getRoles())) {
            return $this->redirectToRoute('app_accueil_cm');
        }

        // Par défaut, rediriger vers la page d'accueil publique
        return $this->redirectToRoute('app_page_de_liens');
    }

    #[Route('/accueil-technicien', name: 'app_accueil_technicien')]
    public function technicien(AccueilTechnicienService $accueilTechnicienService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_TECHNICIEN');

        // Déléguer la logique métier au service
        $data = $accueilTechnicienService->prepareDashboardData();

        return $this->render('accueil/technicien.html.twig', $data);
    }

    #[Route('/accueil-cm', name: 'app_accueil_cm')]
    public function cm(AccueilCMService $accueilCMService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CM');

        // Déléguer la logique métier au service
        $data = $accueilCMService->prepareDashboardData();

        return $this->render('accueil/cm.html.twig', $data);
    }
}
