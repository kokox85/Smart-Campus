<?php

namespace App\Controller\SalleController;

use App\Entity\Salle;
use App\Entity\Etage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class ModifierSalleController extends AbstractController
{
    #[Route('/modifier-salle/{nom_salle}', name: 'app_modifier_salle')]
    public function modifier(string $nom_salle, Request $request, EntityManagerInterface $em): Response
    {
        $salle = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => $nom_salle]);

        if (!$salle) {
            throw $this->createNotFoundException("Salle '$nom_salle' introuvable !");
        }


        if ($request->isMethod('POST')) {
            $nouveauNom = strtoupper($request->request->get('nom_salle'));
            $numeroEtage = (int)$request->request->get('etage');

            // Récupérer l'objet Etage correspondant
            $etage = $em->getRepository(Etage::class)->findOneBy(['numero_etage' => $numeroEtage]);
            
            if (!$etage) {
                $this->addFlash('error', 'L\'étage ' . $numeroEtage . ' n\'existe pas.');
                return $this->render('modifier_salle/index.html.twig', [
                    'salle' => $salle,
                    'etages' => $em->getRepository(Etage::class)->findAll(),
                ]);
            }

            $salleExistante = $em->getRepository(Salle::class)->findOneBy(['nomSalle' => $nouveauNom]);

            if ($salleExistante && $salleExistante->getId() !== $salle->getId()) {
                $this->addFlash('error', 'Ce nom de salle est déjà utilisé !');

                return $this->render('modifier_salle/index.html.twig', [
                    'salle' => $salle,
                    'etages' => $em->getRepository(Etage::class)->findAll(),
                ]);
            }

            $salle->setNomSalle($nouveauNom);
            $salle->setEtage($etage); // Passer l'objet Etage
            $salle->setNombreFenetre($request->request->get('nb_fenetres')); // Corriger le nom de la méthode
            $salle->setExposition($request->request->get('exposition'));

            $em->flush();

            $this->addFlash('success', "Salle modifiée avec succès !");

            return $this->redirectToRoute('app_modifier_salle', [
                'nom_salle' => $salle->getNomSalle(),
            ]);
        }

        return $this->render('modifier_salle/index.html.twig', [
            'salle' => $salle,
            'etages' => $em->getRepository(Etage::class)->findAll(),
        ]);
    }
}