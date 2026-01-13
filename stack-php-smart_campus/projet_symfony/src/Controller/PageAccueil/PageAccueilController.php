<?php

namespace App\Controller\PageAccueil;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for the main public landing page.
 */
final class PageAccueilController extends AbstractController
{
    /**
     * Renders the main index page.
     *
     * @return Response
     */
    #[Route('/', name: 'app_page_de_liens')]
    public function index(): Response
    {
        return $this->render('page_accueil/index.html.twig', [
            'controller_name' => 'PageAccueilController',
        ]);
    }
}
