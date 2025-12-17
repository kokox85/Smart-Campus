<?php

namespace App\Controller;

use App\Entity\SystemeAcquisition;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GestionSaV2Controller extends AbstractController
{
    #[Route('/gestion-sa-v2', name: 'app_gestion_sa_v2')]
    public function index(EntityManagerInterface $em): Response
    {
        // Récupérer tous les SA pour affichage
        $sas = $em->getRepository(SystemeAcquisition::class)->findAll();

        return $this->render('gestion_sa_v2/index.html.twig', [
            'sas' => $sas,
        ]);
    }
}
