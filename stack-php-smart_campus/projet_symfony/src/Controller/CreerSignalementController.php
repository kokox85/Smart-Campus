<?php

namespace App\Controller;

use App\Entity\Signalements;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CreerSignalementController extends AbstractController
{
    #[Route('/signalement', name: 'app_creer_signalement', methods: ['GET', 'POST'])]
    public function index(
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $batiments = $batimentRepository->findAll();

        // Récupération des données du formulaire
        $idBatimentChoisi = $request->request->get('batiment');
        $idSalleChoisie = $request->request->get('salle');

        // --- LOGIQUE D'ENREGISTREMENT ---
        if ($request->isMethod('POST') && $idSalleChoisie) {
            $salle = $salleRepository->find($idSalleChoisie);

            if ($salle) {
                $signalement = new Signalements();

                // On remplit l'entité avec les données de la requête
                $signalement->setSalle($salle);
                $signalement->setElements($request->request->all('types')); // Récupère le tableau types[]
                $signalement->setGravite($request->request->get('gravite'));
                $signalement->setDescription($request->request->get('description'));
                $signalement->setDatecreat(new \DateTimeImmutable());

                // Sauvegarde en base de données
                $em->persist($signalement);
                $em->flush();

                // Message de succès
                $this->addFlash('success', 'Le signalement a été enregistré avec succès !');

                // Redirection pour éviter de renvoyer le formulaire en rafraîchissant la page
                return $this->redirectToRoute('app_creer_signalement');
            }
        }

        $salleChoisie = null;
        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);
        }

        return $this->render('creer_signalement/index.html.twig', [
            'batiments' => $batiments,
            'idBatimentChoisi' => $idBatimentChoisi,
            'idSalleChoisie' => $idSalleChoisie,
            'salleChoisie' => $salleChoisie,
        ]);
    }
}