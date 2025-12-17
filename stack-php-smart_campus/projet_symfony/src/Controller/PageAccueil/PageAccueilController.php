<?php

namespace App\Controller\PageAccueil;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageAccueilController extends AbstractController
{
    #[Route('/', name: 'app_page_de_liens')]
    public function index(): Response
    {
        return $this->render('page_accueil/index.html.twig', [
            'controller_name' => 'PageAccueilController',
        ]);
    }
}
