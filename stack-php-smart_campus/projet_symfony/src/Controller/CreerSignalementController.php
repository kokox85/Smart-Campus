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
use Symfony\Component\Form\FormFactoryInterface;

final class CreerSignalementController extends AbstractController
{
    #[Route('/signalement', name: 'app_creer_signalement', methods: ['GET', 'POST'])]
    public function index(
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository,
        Request $request,
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory
    ): Response {
        $batiments = $batimentRepository->findAll();
        $signalement = new Signalements();
        
        // Utilisation d'un formulaire nommé "" pour mapper directement les champs POST (nommés batiment, salle, etc.)
        // sans le préfixe 'signalement[...]'. Cela permet de garder le template/JS existant compatible.
        $form = $formFactory->createNamed('', \App\Form\SignalementType::class, $signalement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $signalement->setDatecreat(new \DateTimeImmutable());
            $em->persist($signalement);
            $em->flush();

            $this->addFlash('success', 'Le signalement a été enregistré avec succès !');
            return $this->redirectToRoute('app_creer_signalement');
        }

        $idBatimentChoisi = $request->get('batiment');
        $idSalleChoisie = $request->get('salle');
        $salleChoisie = null;

        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);
        }

        return $this->render('creer_signalement/index.html.twig', [
            'batiments' => $batiments,
            'idBatimentChoisi' => $idBatimentChoisi,
            'idSalleChoisie' => $idSalleChoisie,
            'salleChoisie' => $salleChoisie,
            'form' => $form->createView()
        ]);
    }
}