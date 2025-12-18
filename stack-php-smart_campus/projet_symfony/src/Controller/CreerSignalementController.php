<?php

namespace App\Controller;

use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CreerSignalementController extends AbstractController
{

    #[Route('/signalement', name: 'app_creer_signalement')]
    public function index(
        BatimentRepository $batimentRepository,
        SalleRepository    $salleRepository,
        Request            $request
    ): Response {
        // 1. On récupère TOUS les bâtiments pour la première liste déroulante
        $batiments = $batimentRepository->findAll();

        // 2. On récupère les IDs envoyés par le formulaire (POST)
        $idBatimentChoisi = $request->request->get('batiment');
        $idSalleChoisie = $request->request->get('salle');

        // 3. On récupère l'objet Salle complet si un ID est présent (pour l'affichage Twig)
        $salleChoisie = null;
        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);
        }

        // 4. On ENVOIE toutes les variables à la vue
        return $this->render('creer_signalement/index.html.twig', [
            'batiments' => $batiments,
            'idBatimentChoisi' => $idBatimentChoisi,
            'idSalleChoisie' => $idSalleChoisie,
            'salleChoisie' => $salleChoisie,
        ]);
    }
}