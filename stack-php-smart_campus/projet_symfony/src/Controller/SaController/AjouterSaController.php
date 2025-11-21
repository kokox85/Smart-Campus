<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AjouterSaController extends AbstractController
{
    #[Route('/ajouter-sa', name: 'app_ajouter_sa', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            // Récupérer la quantité depuis le formulaire (par défaut 1)
            $quantite = (int) $request->request->get('quantite', 1);
            
            // Vérifier que la quantité est valide
            if ($quantite < 1 || $quantite > 100) {
                $this->addFlash('error', 'La quantité doit être entre 1 et 100.');
                return $this->redirectToRoute('app_ajouter_sa');
            }
            
            $idsAjoutes = [];
            
            // Créer le nombre de SA demandé
            for ($i = 0; $i < $quantite; $i++) {
                $sa = new SystemeAcquisition();

                // Remplir les champs obligatoires
                $sa->setDateCreation(new \DateTime());
                $sa->setStatut('Inactif'); // ou autre valeur par défaut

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

            return $this->redirectToRoute('app_ajouter_sa');
        }

        // Compter le nombre de SA disponibles en stock (statut Inactif)
        $nbSaDisponibles = $em->getRepository(SystemeAcquisition::class)->count(['statut' => 'Inactif']);

        return $this->render('ajouter_sa/index.html.twig', [
            'nbSaDisponibles' => $nbSaDisponibles,
        ]);
    }
}