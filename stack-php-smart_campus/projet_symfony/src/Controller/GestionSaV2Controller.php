<?php

namespace App\Controller;

use App\Entity\SystemeAcquisition;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GestionSaV2Controller extends AbstractController
{
    #[Route('/gestion-sa-v2', name: 'app_gestion_sa_v2', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $view = 'installes'; // Vue par défaut
        
        if ($request->isMethod('POST')) {
            $quantite = $request->request->get('quantite');
            $currentView = $request->request->get('current_view', 'installes');
            $view = $currentView; // Mémoriser la vue active
            
            if ($quantite) {
                $quantite = (int) $quantite;
                
                // Vérifier que la quantité est valide
                if ($quantite < 1 || $quantite > 100) {
                    $this->addFlash('error', 'La quantité doit être entre 1 et 100.');
                } else {
                    // Créer le nombre de SA demandé
                    for ($i = 0; $i < $quantite; $i++) {
                        $sa = new SystemeAcquisition();
                        $sa->setDateCreation(new \DateTime());
                        $sa->setStatut('Inactif'); // Statut par défaut requis
                        $sa->setStatutMaintenance('Fonctionnel'); // Statut maintenance par défaut requis
                        $sa->setEtat('stock-disponible');
                        // salle reste null (nullable)
                        $em->persist($sa);
                    }
                    
                    $em->flush();
                    
                    if ($quantite === 1) {
                        $this->addFlash('success', 'Un nouveau SA a été ajouté au stock.');
                    } else {
                        $this->addFlash('success', "$quantite nouveaux SA ont été ajoutés au stock.");
                    }
                }
            }
        }

        // Récupérer tous les SA pour affichage
        $sas = $em->getRepository(SystemeAcquisition::class)->findAll();

        return $this->render('gestion_sa_v2/index.html.twig', [
            'sas' => $sas,
            'view' => $view,
        ]);
    }

    #[Route('/gestion-sa-v2/change-etat/{id}/{etat}', name: 'app_gestion_sa_v2_change_etat')]
    public function changeEtat(SystemeAcquisition $sa, string $etat, EntityManagerInterface $em): Response
    {
        $allowedEtats = ['installé-opérationnel', 'installé-hs', 'stock-disponible', 'stock-hs'];
        
        if (in_array($etat, $allowedEtats)) {
            $sa->setEtat($etat);
            $em->flush();
            $this->addFlash('success', 'État mis à jour avec succès.');
        }
        
        return $this->redirectToRoute('app_gestion_sa_v2');
    }
}
