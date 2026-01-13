<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

class AuthenticationSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private RouterInterface $router
    ) {}

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): RedirectResponse
    {
        $user = $token->getUser();
        $roles = $user->getRoles();

        // Redirection selon le rôle
        if (in_array('ROLE_TECHNICIEN', $roles)) {
            return new RedirectResponse($this->router->generate('app_accueil_technicien'));
        }

        if (in_array('ROLE_CM', $roles)) {
            return new RedirectResponse($this->router->generate('app_accueil_cm'));
        }

        // Par défaut, rediriger vers la page d'accueil
        return new RedirectResponse($this->router->generate('app_accueil'));
    }
}
