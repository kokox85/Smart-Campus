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

        // Traitement du changement d'état de maintenance
        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');
            
            if ($action === 'changer_etat') {
                $nouvelEtat = $request->request->get('statut_maintenance');
                
                $etatsValides = ['Fonctionnel', 'Maintenance', 'Défaillant', 'A réparer', 'Hors service', 'Obsolète'];
                
                if (in_array($nouvelEtat, $etatsValides)) {
                    $sa->setStatutMaintenance($nouvelEtat);
                    $manager->persist($sa);
                    $manager->flush();
                    
                    $this->addFlash('success', 'État de maintenance mis à jour avec succès.');
                } else {
                    $this->addFlash('error', 'État de maintenance invalide.');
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
