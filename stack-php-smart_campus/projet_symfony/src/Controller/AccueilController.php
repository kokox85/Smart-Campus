<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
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
    public function technicien(EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_TECHNICIEN');

        // Récapitulatif SA
        $saInstalle = $em->getRepository(\App\Entity\SystemeAcquisition::class)
            ->count(['statut' => 'Actif']);
        
        $saStock = $em->getRepository(\App\Entity\SystemeAcquisition::class)
            ->count(['statut' => 'Inactif']);
        
        $saIntervention = $em->getRepository(\App\Entity\SystemeAcquisition::class)
            ->count(['statut' => 'Installer']);

        return $this->render('accueil/technicien.html.twig', [
            'saInstalle' => $saInstalle,
            'saStock' => $saStock,
            'saIntervention' => $saIntervention,
        ]);
    }

    #[Route('/accueil-cm', name: 'app_accueil_cm')]
    public function cm(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CM');

        return $this->render('accueil/cm.html.twig');
    }
}
