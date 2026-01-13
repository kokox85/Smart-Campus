<?php

namespace App\Controller\SalleController;

use App\Service\Salle\InfoSalleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for displaying room details and handling actions.
 */
final class InfoSalleController extends AbstractController
{
    public function __construct(
        private readonly InfoSalleService $infoSalleService
    ) {
    }

    /**
     * Display room info and handle installation requests.
     *
     * @param string $nomSalle
     * @param Request $request
     * @return Response
     */
    #[Route('/info-salle/{nomSalle}', name: 'app_info_salle', methods: ['GET', 'POST'])]
    public function index(string $nomSalle, Request $request): Response
    {
        $salle = $this->infoSalleService->getSalleByNom($nomSalle);

        if (!$salle) {
            throw $this->createNotFoundException('La salle "' . $nomSalle . '" n\'existe pas !');
        }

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

                if (isset($result['redirect']) && $result['redirect']) {
                    return $this->redirectToRoute($result['redirect']);
                }

                return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
            }
        }

        $data = $this->infoSalleService->prepareInfoSalleData($salle);

        return $this->render('info_salle/index.html.twig', $data);
    }

    /**
     * Handles cancellation of a request.
     * 
     * @param mixed $salle
     * @return array|null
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
