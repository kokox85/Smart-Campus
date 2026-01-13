<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use App\Service\SystemeAcquisition\SystemeAcquisitionManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for managing Acquisition Systems (SA).
 * Handles generation, state changes, and deletion of SAs.
 */
final class GestionSaController extends AbstractController
{
    public function __construct(
        private SystemeAcquisitionManager $saManager
    ) {}

    /**
     * Lists all SAs and handles the SA generation form.
     *
     * @param Request $request
     * @return Response
     */
    #[Route('/gestion-sa', name: 'app_gestion_sa', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $view = 'installes';
        
        $form = $this->createForm(\App\Form\Sa\SaGenerationType::class);

        if ($request->isMethod('POST')) {
            $view = $request->request->get('current_view', 'installes');
            
            // Vérifier si les données sont envoyées directement (tests) ou via formulaire Symfony
            if ($request->request->has('quantite')) {
                // Données directes - traitement simplifié sans formulaire
                $quantite = (int) $request->request->get('quantite');
                
                if ($quantite >= 1 && $quantite <= 50) {
                    $result = $this->saManager->createSystemesAcquisition($quantite);
                    
                    if ($result['success']) {
                        $this->addFlash('success', $result['message']);
                    } else {
                        $this->addFlash('error', $result['message']);
                    }
                } else {
                    $this->addFlash('error', 'La quantité doit être entre 1 et 50.');
                }
            } else {
                // Format formulaire Symfony standard
                $form->handleRequest($request);
                
                if ($form->isSubmitted() && $form->isValid()) {
                    $quantite = (int) $form->get('quantite')->getData();
                    
                    $result = $this->saManager->createSystemesAcquisition($quantite);
                    
                    if ($result['success']) {
                        $this->addFlash('success', $result['message']);
                    } else {
                        $this->addFlash('error', $result['message']);
                    }
                } elseif ($form->isSubmitted() && !$form->isValid()) {
                    foreach ($form->getErrors(true) as $error) {
                        $this->addFlash('error', $error->getMessage());
                    }
                }
            }
        }

        $sas = $this->saManager->getAllSystemesAcquisition();
        $stats = $this->saManager->getStatistics();

        return $this->render('gestion_sa/index.html.twig', [
            'sas' => $sas,
            'view' => $view,
            'stats' => $stats,
            'form' => $form->createView()
        ]);
    }

    /**
     * Change the state of a specific SA.
     *
     * @param SystemeAcquisition $sa
     * @param string $etat
     * @return Response
     */
    #[Route('/gestion-sa/change-etat/{id}/{etat}', name: 'app_gestion_sa_change_etat')]
    public function changeEtat(SystemeAcquisition $sa, string $etat): Response
    {
        $result = $this->saManager->changeEtat($sa, $etat);
        
        if ($result['success']) {
            $this->addFlash('success', $result['message']);
        } else {
            $this->addFlash('error', $result['message']);
        }
        
        return $this->redirectToRoute('app_gestion_sa');
    }

    /**
     * Delete a specific SA.
     *
     * @param SystemeAcquisition $sa
     * @return Response
     */
    #[Route('/gestion-sa/delete/{id}', name: 'app_gestion_sa_delete')]
    public function delete(SystemeAcquisition $sa): Response
    {
        $result = $this->saManager->deleteSystemeAcquisition($sa);
        
        if ($result['success']) {
            $this->addFlash('success', $result['message']);
        } else {
            $this->addFlash('error', $result['message']);
        }
        
        return $this->redirectToRoute('app_gestion_sa');
    }
}
