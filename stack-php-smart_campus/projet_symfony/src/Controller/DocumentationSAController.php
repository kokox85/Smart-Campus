<?php

namespace App\Controller;

use App\Service\Documentation\DocumentationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for displaying SA documentation.
 */
final class DocumentationSAController extends AbstractController
{
    public function __construct(
        private readonly DocumentationService $documentationService
    ) {
    }

    /**
     * Renders the documentation page content.
     *
     * @return Response
     */
    #[Route('/documentation-sa', name: 'app_documentation_sa')]
    public function index(): Response
    {
        $result = $this->documentationService->getDocumentationContent();

        if (!$result['success']) {
            throw $this->createNotFoundException($result['error']);
        }

        return $this->render('documentation_sa/index.html.twig', [
            'markdown_content' => $result['content'],
        ]);
    }
}
