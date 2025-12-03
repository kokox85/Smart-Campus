<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SupprimerSaController extends AbstractController
{
    #[Route('/supprimer-sa', name: 'app_supprimer_sa', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            // Vérifier si c'est une suppression ou un ajout
            $quantite = $request->request->get('quantite');
            $id = $request->request->get('id');

            // Si quantite est présent, c'est un ajout de SA
            if ($quantite) {
                $quantite = (int) $quantite;
                
                // Vérifier que la quantité est valide
                if ($quantite < 1 || $quantite > 100) {
                    $this->addFlash('error', 'La quantité doit être entre 1 et 100.');
                    return $this->redirectToRoute('app_supprimer_sa');
                }
                
                $idsAjoutes = [];
                
                // Créer le nombre de SA demandé
                for ($i = 0; $i < $quantite; $i++) {
                    $sa = new SystemeAcquisition();
                    $sa->setDateCreation(new \DateTime());
                    $sa->setStatut('Inactif');
                    $sa->setStatutMaintenance('Défaillant');
                    $em->persist($sa);
                }
                
                $em->flush();

                // Récupérer les IDs des SA ajoutés (les derniers créés)
                $lastSas = $em->getRepository(SystemeAcquisition::class)->findBy(
                    [],
                    ['id' => 'DESC'],
                    $quantite
                );
                
                foreach ($lastSas as $sa) {
                    $idsAjoutes[] = $sa->getId();
                }
                
                // Inverser pour avoir l'ordre croissant
                $idsAjoutes = array_reverse($idsAjoutes);
                
                if ($quantite === 1) {
                    $message = "Un nouveau SA a été ajouté à votre stock. Le numéro attribué au SA ajouté est : " . $idsAjoutes[0];
                } else {
                    $premierId = $idsAjoutes[0];
                    $dernierId = $idsAjoutes[count($idsAjoutes) - 1];
                    $message = "$quantite nouveaux SA ont été ajoutés à votre stock. Les numéros des SA ajoutés vont de $premierId à $dernierId";
                }
                
                $this->addFlash('success', $message);
                return $this->redirectToRoute('app_supprimer_sa');
            }
            
            // Sinon, c'est une suppression de SA
            if ($id) {
                $sa = $em->getRepository(SystemeAcquisition::class)->find($id);

                if ($sa) {
                    // Vérifier si le SA est actif (utilisé dans une demande ou assigné)
                    if ($sa->getStatut() === 'Actif') {
                        $this->addFlash('error', 'Impossible de supprimer le SA #' . $id . ' : il est actuellement actif (utilisé dans une demande ou assigné à une salle).');
                    } else {
                        $em->remove($sa);
                        $em->flush();

                        $this->addFlash('success', 'Le SA #' . $id . ' a été supprimé de la base de données.');
                    }
                } else {
                    $this->addFlash('error', 'Le SA #' . $id . ' n\'existe pas dans la base de données.');
                }
            } else {
                $this->addFlash('error', 'Veuillez saisir un ID valide.');
            }

            return $this->redirectToRoute('app_supprimer_sa');
        }

        // Récupérer tous les SA pour affichage
        $sas = $em->getRepository(SystemeAcquisition::class)->findAll();

        // Compter le nombre de SA disponibles en stock (statut Inactif)
        $nbSaDisponibles = $em->getRepository(SystemeAcquisition::class)->count(['statut' => 'Inactif']);
        
        // Compter le nombre de SA utilisés (statut Actif)
        $nbSaUtilises = $em->getRepository(SystemeAcquisition::class)->count(['statut' => 'Actif']);

        return $this->render('supprimer_sa/index.html.twig', [
            'sas' => $sas,
            'nbSaDisponibles' => $nbSaDisponibles,
            'nbSaUtilises' => $nbSaUtilises,
        ]);
    }
}
