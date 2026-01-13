<?php

namespace App\Service\Documentation;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * Service pour gérer la documentation des systèmes d'acquisition
 */
class DocumentationService
{
    public function __construct(
        private readonly ParameterBagInterface $params
    ) {
    }

    /**
     * Récupère le contenu du fichier README.md de la documentation SA.
     *
     * @return array{success: bool, content: ?string, error: ?string} Le résultat contenant le contenu Markdown ou une erreur
     */
    public function getDocumentationContent(): array
    {
        $readmePath = $this->params->get('kernel.project_dir') . '/public/sa-documentation/README.md';

        if (!file_exists($readmePath)) {
            return [
                'success' => false,
                'content' => null,
                'error' => 'Le fichier README.md n\'existe pas.'
            ];
        }

        $markdownContent = file_get_contents($readmePath);

        if ($markdownContent === false) {
            return [
                'success' => false,
                'content' => null,
                'error' => 'Impossible de lire le fichier README.md.'
            ];
        }

        return [
            'success' => true,
            'content' => $markdownContent,
            'error' => null
        ];
    }
}
