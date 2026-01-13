<?php

namespace App\Controller\SalleController;

use App\Service\Salle\ModifierSalleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class ModifierSalleController extends AbstractController
{
    public function __construct(
        private readonly ModifierSalleService $modifierSalleService
    ) {
    }

    #[Route('/modifier-salle/{nom_salle}', name: 'app_modifier_salle')]
    public function modifier(string $nom_salle, Request $request): Response
    {
        // Récupérer la salle via le service
        $salle = $this->modifierSalleService->getSalleByNom($nom_salle);

        if (!$salle) {
            throw $this->createNotFoundException("Salle '$nom_salle' introuvable !");
        }

        // Traitement du formulaire POST
        if ($request->isMethod('POST')) {
            $data = [
                'nom_salle' => $request->request->get('nom_salle'),
                'etage' => $request->request->get('etage'),
                'nb_fenetres' => $request->request->get('nb_fenetres'),
                'exposition' => $request->request->get('exposition'),
            ];

            // Déléguer la modification au service
            $result = $this->modifierSalleService->modifierSalle($salle, $data);

            if ($result['success']) {
                $this->addFlash('success', $result['message']);
                return $this->redirectToRoute('app_modifier_salle', [
                    'nom_salle' => $result['nouveauNom'],
                ]);
            } else {
                $this->addFlash('error', $result['message']);
                // Recharger les données pour réafficher le formulaire
                $viewData = $this->modifierSalleService->prepareModificationData($salle);
                return $this->render('modifier_salle/index.html.twig', $viewData);
            }
        }

        // Affichage du formulaire (GET)
        $data = $this->modifierSalleService->prepareModificationData($salle);
        return $this->render('modifier_salle/index.html.twig', $data);
    }
}
