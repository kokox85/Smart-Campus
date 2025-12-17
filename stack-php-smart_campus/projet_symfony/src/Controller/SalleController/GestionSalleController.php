<?php

namespace App\Controller\SalleController;

use App\Entity\Salle;
use App\Entity\Etage;
use App\Entity\Batiment;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GestionSalleController extends AbstractController
{
    #[Route('/gestion-salle', name: 'app_gestion_salle', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        // Vérifier que l'utilisateur est connecté et a le rôle CM
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        if (!$this->isGranted('ROLE_CM')) {
            throw $this->createAccessDeniedException('Accès réservé aux Chargés de Mission uniquement.');
        }
        
        // Traitement du formulaire d'ajout de salle (POST)
        if ($request->isMethod('POST')) {
            $nomSalle = $request->request->get('nom_salle');
            $etageId = $request->request->get('etage_id');
            $nbFenetres = (int)$request->request->get('nb_fenetres');
            $exposition = $request->request->get('exposition');

            // Validation des champs requis
            if (empty($nomSalle) || empty($etageId) || empty($exposition)) {
                $this->addFlash('error', 'Tous les champs sont requis.');
                return $this->redirectToRoute('app_gestion_salle');
            }

            // Récupérer l'objet Etage
            $etage = $em->getRepository(Etage::class)->find($etageId);
            
            if (!$etage) {
                $this->addFlash('error', 'L\'étage sélectionné n\'existe pas.');
                return $this->redirectToRoute('app_gestion_salle');
            }

            // Vérifier si une salle avec ce nom existe déjà
            $salleExistante = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => $nomSalle]);

            if ($salleExistante) {
                $this->addFlash('error', 'Une salle nommée "' . $nomSalle . '" existe déjà.');
                return $this->redirectToRoute('app_gestion_salle');
            }

            // Créer la nouvelle salle
            $salle = new Salle();
            $salle->setNomSalle($nomSalle);
            $salle->setEtage($etage);
            $salle->setNombreFenetre($nbFenetres);
            $salle->setExposition($exposition);

            $em->persist($salle);
            $em->flush();

            $this->addFlash('success', 'La salle "' . $nomSalle . '" a été ajoutée avec succès !');
            return $this->redirectToRoute('app_gestion_salle');
        }

        // Affichage de la liste des salles (GET)
        $salles = $em->getRepository(Salle::class)->findAll();
        $batiments = $em->getRepository(Batiment::class)->findAll();

        // Préparer les données des étages pour le JavaScript
        $etagesParBatiment = [];
        foreach ($batiments as $batiment) {
            $etagesParBatiment[$batiment->getId()] = [];
            foreach ($batiment->getEtages() as $etage) {
                $etagesParBatiment[$batiment->getId()][] = [
                    'id' => $etage->getId(),
                    'numero' => $etage->getNumeroEtage()
                ];
            }
        }

        return $this->render('gestion_salle/index.html.twig', [
            'salles' => $salles,
            'batiments' => $batiments,
            'etages_json' => json_encode($etagesParBatiment),
        ]);
    }
}
