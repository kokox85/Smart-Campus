<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GestionSaController extends AbstractController
{
    #[Route('/gestion-sa', name: 'app_gestion_sa', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            // Vérifier si c'est une suppression multiple, une suppression simple ou un ajout
            $quantite = $request->request->get('quantite');
            $id = $request->request->get('id');
            $ids = $request->request->all('ids');

            // Si quantite est présent, c'est un ajout de SA
            if ($quantite) {
                $quantite = (int) $quantite;
                
                // Vérifier que la quantité est valide
                if ($quantite < 1 || $quantite > 100) {
                    $this->addFlash('error', 'La quantité doit être entre 1 et 100.');
                    return $this->redirectToRoute('app_gestion_sa');
                }
                
                $idsAjoutes = [];
                
                // Créer le nombre de SA demandé
                for ($i = 0; $i < $quantite; $i++) {
                    $sa = new SystemeAcquisition();
                    $sa->setDateCreation(new \DateTime());
                    $sa->setEtat('stock-disponible');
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
                return $this->redirectToRoute('app_gestion_sa');
            }
            
            // Suppression multiple de SA
            if (!empty($ids)) {
                $idsSupprimes = [];
                $idsActifs = [];
                $idsInexistants = [];
                
                foreach ($ids as $saId) {
                    $sa = $em->getRepository(SystemeAcquisition::class)->find($saId);
                    
                    if ($sa) {
                        if (in_array($sa->getEtat(), ['installé-opérationnel', 'installé-hs'])) {
                            $idsActifs[] = $saId;
                        } else {
                            $em->remove($sa);
                            $idsSupprimes[] = $saId;
                        }
                    } else {
                        $idsInexistants[] = $saId;
                    }
                }
                
                $em->flush();
                
                // Messages de retour
                if (!empty($idsSupprimes)) {
                    $count = count($idsSupprimes);
                    $message = $count === 1 
                        ? "Le SA #" . $idsSupprimes[0] . " a été supprimé."
                        : "$count SA ont été supprimés (ID: " . implode(', ', $idsSupprimes) . ").";
                    $this->addFlash('success', $message);
                }
                
                if (!empty($idsActifs)) {
                    $count = count($idsActifs);
                    $message = $count === 1
                        ? "Le SA #" . $idsActifs[0] . " n'a pas pu être supprimé car il est actif."
                        : "$count SA n'ont pas pu être supprimés car ils sont actifs (ID: " . implode(', ', $idsActifs) . ").";
                    $this->addFlash('error', $message);
                }
                
                if (!empty($idsInexistants)) {
                    $message = "SA introuvables (ID: " . implode(', ', $idsInexistants) . ").";
                    $this->addFlash('error', $message);
                }
                
                return $this->redirectToRoute('app_gestion_sa');
            }
            
            // Suppression simple de SA
            if ($id) {
                $sa = $em->getRepository(SystemeAcquisition::class)->find($id);

                if ($sa) {
                    // Vérifier si le SA est installé (utilisé dans une demande ou assigné)
                    if (in_array($sa->getEtat(), ['installé-opérationnel', 'installé-hs'])) {
                        $this->addFlash('error', 'Impossible de supprimer le SA #' . $id . ' : il est actuellement installé (utilisé dans une demande ou assigné à une salle).');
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

            return $this->redirectToRoute('app_gestion_sa');
        }

        // Récupérer tous les SA pour affichage
        $sas = $em->getRepository(SystemeAcquisition::class)->findAll();

        // Compter le nombre de SA disponibles en stock
        $nbSaDisponibles = $em->getRepository(SystemeAcquisition::class)->count([
            'etat' => 'stock-disponible'
        ]);
        
        // Compter le nombre de SA installés
        $qb = $em->createQueryBuilder();
        $nbSaUtilises = $qb->select('COUNT(sa.id)')
            ->from(SystemeAcquisition::class, 'sa')
            ->where('sa.etat IN (:etats)')
            ->setParameter('etats', ['installé-opérationnel', 'installé-hs'])
            ->getQuery()
            ->getSingleScalarResult();
        
        // Compter le nombre de SA à installer
        $nbSaInstallation = $em->getRepository(SystemeAcquisition::class)->count(['etat' => 'à-installer']);
        
        // Compter le nombre de SA à désinstaller
        $nbSaDesinstallation = $em->getRepository(SystemeAcquisition::class)->count(['etat' => 'à-désinstaller']);
        
        // Compter le nombre de SA hors service en stock
        $nbSaTest = $em->getRepository(SystemeAcquisition::class)->count(['etat' => 'stock-hs']);

        return $this->render('gestion_sa/index.html.twig', [
            'sas' => $sas,
            'nbSaDisponibles' => $nbSaDisponibles,
            'nbSaUtilises' => $nbSaUtilises,
            'nbSaInstallation' => $nbSaInstallation,
            'nbSaDesinstallation' => $nbSaDesinstallation,
            'nbSaTest' => $nbSaTest,
        ]);
    }
}
