<?php

namespace App\Controller\SalleController;

use App\Entity\Salle;
use App\Entity\Etage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AjouterSalleController extends AbstractController
{
    #[Route('/ajouter-salle', name: 'app_ajouter_salle')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {

            $nomSalle = strtoupper($request->request->get('nom_salle'));

            // Vérification du format (lettre suivie de chiffres)
            if (!preg_match('/^[A-Z](\d)\d{2}$/', $nomSalle, $matches)) {
                $this->addFlash('error',
                    'Le nom de la salle doit commencer par une lettre, 
                    suivie de 3 chiffres. Exemple : D207, C301'
                );
                return $this->redirectToRoute('app_ajouter_salle');
            }

            // Extraire le numéro d'étage automatiquement (premier chiffre après la lettre)
            $numeroEtage = (int)$matches[1];

            // Récupérer l'objet Etage correspondant
            $etage = $em->getRepository(Etage::class)->findOneBy(['numero_etage' => $numeroEtage]);
            
            if (!$etage) {
                $this->addFlash('error', 'L\'étage ' . $numeroEtage . ' n\'existe pas. Veuillez d\'abord créer cet étage.');
                return $this->redirectToRoute('app_ajouter_salle');
            }

            // Vérifier si une salle avec ce nom existe déjà
            $salleExistante = $em->getRepository(Salle::class)->findOneBy(['nom_salle' => $nomSalle]);

            if ($salleExistante) {
                $this->addFlash('error', 'Une salle nommée "' . $nomSalle . '" existe déjà.');
                return $this->redirectToRoute('app_ajouter_salle');
            }

            $salle = new Salle();
            $salle->setNomSalle($nomSalle);
            $salle->setEtage($etage); // Passer l'objet Etage au lieu d'un entier
            $salle->setNombreFenetre((int)$request->request->get('nb_fenetres'));
            $salle->setExposition($request->request->get('exposition'));

            $em->persist($salle);
            $em->flush();

            $this->addFlash('success', 'La salle "' . $nomSalle . '" a été ajoutée avec succès (étage ' . $numeroEtage . ') !');
            return $this->redirectToRoute('app_ajouter_salle');
        }

        return $this->render('ajouter_salle/index.html.twig');
    }
}
