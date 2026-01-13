<?php

namespace App\Service\Security;

use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Service pour gérer la sécurité et l'authentification.
 */
class SecurityService
{
    public function __construct(
        private AuthenticationUtils $authenticationUtils
    ) {
    }

    /**
     * Récupère les données nécessaires pour l'affichage de la page de connexion.
     * 
     * @return array{error: ?\Symfony\Component\Security\Core\Exception\AuthenticationException, lastUsername: string} Les données de connexion
     */
    public function getLoginData(): array
    {
        // Récupérer l'erreur de connexion s'il y en a une
        $error = $this->authenticationUtils->getLastAuthenticationError();

        // Récupérer le dernier nom d'utilisateur saisi
        $lastUsername = $this->authenticationUtils->getLastUsername();

        return [
            'error' => $error,
            'lastUsername' => $lastUsername
        ];
    }
}
