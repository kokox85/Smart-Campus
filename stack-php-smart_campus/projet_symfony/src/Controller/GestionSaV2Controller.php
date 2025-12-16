<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GestionSaV2Controller extends AbstractController
{
    #[Route('/gestion-sa-v2', name: 'app_gestion_sa_v2')]
    public function index(): Response
    {
        return $this->render('gestion_sa_v2/index.html.twig', [
            'controller_name' => 'GestionSaV2Controller',
        ]);
    }
}
