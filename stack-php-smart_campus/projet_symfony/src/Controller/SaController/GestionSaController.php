<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use App\Service\SystemeAcquisition\SystemeAcquisitionManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GestionSaController extends AbstractController
{
    public function __construct(
        private SystemeAcquisitionManager $saManager
    ) {}

    #[Route('/gestion-sa', name: 'app_gestion_sa', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $view = 'installes'; // Vue par défaut
        
        if ($request->isMethod('POST')) {
            $quantite = $request->request->get('quantite');
            $currentView = $request->request->get('current_view', 'installes');
            $view = $currentView; // Mémoriser la vue active
            
            if ($quantite) {
                $quantite = (int) $quantite;
                
                // Utiliser le service pour créer les SA
                $result = $this->saManager->createSystemesAcquisition($quantite);
                
                if ($result['success']) {
                    $this->addFlash('success', $result['message']);
                } else {
                    $this->addFlash('error', $result['message']);
                }
            }
        }

        // Récupérer tous les SA via le service
        $sas = $this->saManager->getAllSystemesAcquisition();
        
        // Optionnel : Récupérer les statistiques
        $stats = $this->saManager->getStatistics();

        return $this->render('gestion_sa/index.html.twig', [
            'sas' => $sas,
            'view' => $view,
            'stats' => $stats, // Bonus : statistiques disponibles dans le template
        ]);
    }

    #[Route('/gestion-sa/change-etat/{id}/{etat}', name: 'app_gestion_sa_change_etat')]
    public function changeEtat(SystemeAcquisition $sa, string $etat): Response
    {
        // Utiliser le service pour changer l'état
        $result = $this->saManager->changeEtat($sa, $etat);
        
        if ($result['success']) {
            $this->addFlash('success', $result['message']);
        } else {
            $this->addFlash('error', $result['message']);
        }
        
        return $this->redirectToRoute('app_gestion_sa');
    }

    #[Route('/gestion-sa/delete/{id}', name: 'app_gestion_sa_delete')]
    public function delete(SystemeAcquisition $sa): Response
    {
        // Utiliser le service pour supprimer le SA
        $result = $this->saManager->deleteSystemeAcquisition($sa);
        
        if ($result['success']) {
            $this->addFlash('success', $result['message']);
        } else {
            $this->addFlash('error', $result['message']);
        }
        
        return $this->redirectToRoute('app_gestion_sa');
    }
}
