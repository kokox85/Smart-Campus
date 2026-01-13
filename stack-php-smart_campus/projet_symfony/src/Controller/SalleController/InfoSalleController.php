<?php

namespace App\Controller\SalleController;

use App\Service\Salle\InfoSalleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InfoSalleController extends AbstractController
{
    public function __construct(
        private readonly InfoSalleService $infoSalleService
    ) {
    }

    #[Route('/info-salle/{nomSalle}', name: 'app_info_salle', methods: ['GET', 'POST'])]
    public function index(string $nomSalle, Request $request): Response
    {
        // Récupération de la salle via le service
        $salle = $this->infoSalleService->getSalleByNom($nomSalle);

        if (!$salle) {
            throw $this->createNotFoundException('La salle "' . $nomSalle . '" n\'existe pas !');
        }

        // Traitement des actions POST
        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');
            $result = null;

            match ($action) {
                'supprimer' => $result = $this->infoSalleService->deleteSalle($salle),
                'annuler' => $result = $this->handleAnnuler($salle),
                'installer' => $result = $this->infoSalleService->createDemandeInstallation($salle),
                'desinstaller' => $result = $this->infoSalleService->createDemandeDesinstallation($salle),
                default => null
            };

            if ($result) {
                if ($result['success']) {
                    $this->addFlash('success', $result['message']);
                } else {
                    $this->addFlash('error', $result['message']);
                }

                // Gérer la redirection pour la suppression
                if (isset($result['redirect']) && $result['redirect']) {
                    return $this->redirectToRoute($result['redirect']);
                }

                return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
            }
        }

        // Préparer les données pour l'affichage
        $data = $this->infoSalleService->prepareInfoSalleData($salle);

        return $this->render('info_salle/index.html.twig', $data);
    }

    /**
     * Gère l'annulation d'une demande
     */
    private function handleAnnuler($salle): ?array
    {
        $demandes = $this->infoSalleService->prepareInfoSalleData($salle);
        $demandeEnCours = $demandes['demandeEnCours'];

        if ($demandeEnCours) {
            return $this->infoSalleService->annulerDemande($demandeEnCours);
        }

        return null;
    }
}
