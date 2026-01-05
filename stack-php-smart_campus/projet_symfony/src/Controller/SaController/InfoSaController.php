<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use App\Repository\SystemeAcquisitionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InfoSaController extends AbstractController
{
    #[Route('/info-sa/{id}', name: 'app_info_sa', methods: ['GET', 'POST'])]
    public function index(
        int $id,
        SystemeAcquisitionRepository $systemeAcquisitionRepository,
        Request $request,
        EntityManagerInterface $manager
    ): Response
    {
        // Récupération du SA
        $sa = $systemeAcquisitionRepository->find($id);

        if (!$sa) {
            throw $this->createNotFoundException('Le système d\'acquisition #' . $id . ' n\'existe pas !');
        }

        // Traitement du changement d'état
        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');
            
            if ($action === 'changer_etat') {
                $nouvelEtat = $request->request->get('etat');
                
                $etatsValides = ['stock-disponible', 'stock-hs', 'installé-opérationnel', 'installé-hs', 'à-installer', 'à-désinstaller', 'à-réparer'];
                
                if (in_array($nouvelEtat, $etatsValides)) {
                    $sa->setEtat($nouvelEtat);
                    $manager->persist($sa);
                    $manager->flush();
                    
                    $this->addFlash('success', 'État mis à jour avec succès.');
                } else {
                    $this->addFlash('error', 'État invalide.');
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
