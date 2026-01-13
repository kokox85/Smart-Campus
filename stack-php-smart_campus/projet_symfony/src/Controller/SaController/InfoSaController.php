<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use App\Repository\SystemeAcquisitionRepository;
use App\Service\SystemeAcquisition\SystemeAcquisitionManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InfoSaController extends AbstractController
{
    public function __construct(
        private SystemeAcquisitionManager $saManager
    ) {}

    #[Route('/info-sa/{id}', name: 'app_info_sa', methods: ['GET', 'POST'])]
    public function index(
        int $id,
        SystemeAcquisitionRepository $systemeAcquisitionRepository,
        Request $request,
        EntityManagerInterface $em
    ): Response
    {
        // Récupération du SA
        $sa = $systemeAcquisitionRepository->find($id);

        if (!$sa) {
            throw $this->createNotFoundException('Le système d\'acquisition #' . $id . ' n\'existe pas !');
        }

        // Traitement de la modification du nom
        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');
            
            if ($action === 'modifier_nom') {
                $nouveauNom = $request->request->get('nom_sa');
                
                // Validation basique
                if ($nouveauNom !== null) {
                    $nouveauNom = trim($nouveauNom);
                    
                    // Mettre à jour le nom (peut être vide)
                    $sa->setNomSa($nouveauNom !== '' ? $nouveauNom : null);
                    $em->flush();
                    
                    $this->addFlash('success', 'Le nom du SA a été modifié avec succès.');
                } else {
                    $this->addFlash('error', 'Le nom du SA est invalide.');
                }
                
                return $this->redirectToRoute('app_info_sa', ['id' => $id]);
            }
        }

        return $this->render('info_sa/index.html.twig', [
            'controller_name' => 'InfoSaController',
            'sa' => $sa,
        ]);
    }
}
