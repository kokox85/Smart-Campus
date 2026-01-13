<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller for testing error pages.
 */
class ErrorTestController extends AbstractController
{
    #[Route('/test-error/404', name: 'test_error_404')]
    public function test404(): Response
    {
        throw $this->createNotFoundException('Cette page de test pour le 404 n\'existe pas');
    }

    #[Route('/test-error/403', name: 'test_error_403')]
    public function test403(): Response
    {
        throw new AccessDeniedHttpException('Accès refusé pour tester la page 403');
    }

    #[Route('/test-error/500', name: 'test_error_500')]
    public function test500(): Response
    {
        // Provoquer une erreur volontairement
        throw new \Exception('Erreur de test pour la page 500');
    }

    #[Route('/test-error/403-role', name: 'test_error_403_role')]
    #[IsGranted('ROLE_SUPER_ADMIN')] // Rôle que personne n'a
    public function test403Role(): Response
    {
        return new Response('Si vous voyez ceci, vous avez le rôle SUPER_ADMIN');
    }
}
