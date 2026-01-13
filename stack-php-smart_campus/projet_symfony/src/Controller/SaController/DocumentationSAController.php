<?php

namespace App\Controller\SaController;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DocumentationSAController extends AbstractController
{
    #[Route('/documentation-sa', name: 'app_documentation_sa')]
    public function index(): Response
    {
        // Lire le fichier README.md
        $readmePath = $this->getParameter('kernel.project_dir') . '/public/sa-documentation/README.md';
        
        if (!file_exists($readmePath)) {
            throw $this->createNotFoundException('Le fichier README.md n\'existe pas.');
        }
        
        $markdownContent = file_get_contents($readmePath);
        
        return $this->render('documentation_sa/index.html.twig', [
            'markdown_content' => $markdownContent,
        ]);
    }
}
