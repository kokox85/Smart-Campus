<?php

namespace App\Controller;

use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Service\Capture\Capture as CaptureService;
use App\Service\DonneesSalle\DonneesProcessingService;
use App\Service\DonneesSalle\SystemeAcquisitionInfoService;
use App\Repository\SeuilsSalleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DonneesSalleController extends AbstractController
{
    public function __construct(
        private DonneesProcessingService $donneesProcessing,
        private SystemeAcquisitionInfoService $saInfoService
    ) {}

    #[Route('/donnees', name: 'app_donnees_salle')]
    public function index(
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository,
        CaptureService $captureService,
        Request $request,
        SeuilsSalleRepository $seuilsRepository,
    ): Response {
        $data = $this->getDonneesSalle($batimentRepository, $salleRepository, $captureService, $request, $seuilsRepository);
        return $this->render('donnees_salle/index.html.twig', $data);
    }

    #[Route('/donnees-embed', name: 'app_donnees_salle_embed')]
    public function embed(
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository,
        CaptureService $captureService,
        Request $request,
        SeuilsSalleRepository $seuilsRepository,
    ): Response {
        $data = $this->getDonneesSalle($batimentRepository, $salleRepository, $captureService, $request, $seuilsRepository);
        return $this->render('donnees_salle/embed.html.twig', $data);
    }

    /**
     * Centralise la logique de récupération des données et la sélection par défaut
     */
    private function getDonneesSalle(
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository,
        CaptureService $captureService,
        Request $request,
        SeuilsSalleRepository $seuilsRepository
    ): array {
        $batiments = $batimentRepository->findAll();

        // 1. Récupération des IDs envoyés par le formulaire
        $idBatimentChoisi = $request->request->get('batiment');
        $idSalleChoisie = $request->request->get('salle');

        // 2. Sélection par défaut si aucun bâtiment n'est sélectionné
        if (!$idBatimentChoisi && !empty($batiments)) {
            $idBatimentChoisi = $batiments[0]->getId();

            // Si aucune salle n'est sélectionnée, on cherche la 1ère salle valide du bâtiment
            if (!$idSalleChoisie) {
                $sallesDuBatiment = $salleRepository->findByBatiment($idBatimentChoisi);
                foreach ($sallesDuBatiment as $salle) {
                    if ($salle->getDbname() !== null) {
                        $idSalleChoisie = $salle->getId();
                        break;
                    }
                }
            }
        }

        $donneesAvecPourcentage = [];
        $salleChoisie = null;
        $derniereDate = null;
        $capteur = null;
        $dateCreationCapteur = null;

        // 3. Traitement de la salle sélectionnée
        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);

            if ($salleChoisie) {
                try {
                    $captures = $captureService->getLast($salleChoisie->getNomSalle());
                } catch (\Exception $e) {
                    $captures = [];
                }

                if (!empty($captures)) {
                    $derniereDate = $captures[0]->getDateCapture();
                    $seuils = $seuilsRepository->findOneBy([]);
                    $donneesAvecPourcentage = $this->donneesProcessing->traiterDonnees($captures, $seuils);
                }

                $infoCapteur = $this->saInfoService->getInfosCapteur($salleChoisie);
                $capteur = $infoCapteur['capteur'];
                $dateCreationCapteur = $infoCapteur['dateCreation'];
            }
        }

        return [
            'batiments'           => $batiments,
            'donnees'             => $donneesAvecPourcentage,
            'idSalleChoisie'      => $idSalleChoisie,
            'salleChoisie'        => $salleChoisie,
            'derniereDate'        => $derniereDate,
            'capteur'             => $capteur,
            'dateCreationCapteur' => $dateCreationCapteur,
            'idBatimentChoisi'    => $idBatimentChoisi,
        ];
    }

    #[Route('/salles-par-batiment/{idBatiment}', name: 'app_salles_par_batiment', methods: ['GET'])]
    public function getSallesParBatiment(int $idBatiment, SalleRepository $salleRepository): Response
    {
        $salles = $salleRepository->findByBatiment($idBatiment);

        $data = [];
        foreach ($salles as $salle) {
            if ($salle->getDbname() != null) {
                $data[] = [
                    'id' => $salle->getId(),
                    'nom' => $salle->getNomSalle() ?? 'Salle sans nom',
                ];
            }
        }

        return $this->json($data);
    }
}