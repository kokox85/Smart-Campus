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
        SalleRepository    $salleRepository,
        CaptureService     $captureService,
        Request            $request,
        SeuilsSalleRepository $seuilsRepository, 
    ): Response
    {
        $batiments = $batimentRepository->findAll();
        $idBatimentChoisi = $request->request->get('batiment');
        $idSalleChoisie = $request->request->get('salle');

        $donneesAvecPourcentage = [];
        $salleChoisie = null;
        $derniereDate = null;
        $capteur = null;
        $dateCreationCapteur = null;

        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);

            if ($salleChoisie) {
                // Récupération des données via API
                $captures = [];
                try {
                    $captures = $captureService->getLast($salleChoisie->getNomSalle());
                } catch (\Exception $e) {
                    $captures = [];
                }

                if (!empty($captures)) {
                    $derniereDate = $captures[0]->getDateCapture();
                    
                    // Récupération des seuils configurés
                    $seuils = $seuilsRepository->findOneBy([]);
                    
                    // Traitement des données via le service
                    $donneesAvecPourcentage = $this->donneesProcessing->traiterDonnees($captures, $seuils);
                }

                // Récupération des infos du système d'acquisition
                $infoCapteur = $this->saInfoService->getInfosCapteur($salleChoisie);
                $capteur = $infoCapteur['capteur'];
                $dateCreationCapteur = $infoCapteur['dateCreation'];
            }
        }

        return $this->render('donnees_salle/index.html.twig', [
            'batiments'           => $batiments,
            'donnees'             => $donneesAvecPourcentage,
            'idSalleChoisie'      => $idSalleChoisie,
            'salleChoisie'        => $salleChoisie,
            'derniereDate'        => $derniereDate,
            'capteur'             => $capteur,
            'dateCreationCapteur' => $dateCreationCapteur,
            'idBatimentChoisi'    => $idBatimentChoisi,
        ]);
    }

    #[Route('/donnees-embed', name: 'app_donnees_salle_embed')]
    public function embed(
        BatimentRepository $batimentRepository,
        SalleRepository    $salleRepository,
        CaptureService     $captureService,
        Request            $request,
        SeuilsSalleRepository $seuilsRepository, 
    ): Response
    {
        $batiments = $batimentRepository->findAll();
        $idBatimentChoisi = $request->request->get('batiment');
        $idSalleChoisie = $request->request->get('salle');

        $donneesAvecPourcentage = [];
        $salleChoisie = null;
        $derniereDate = null;
        $capteur = null;
        $dateCreationCapteur = null;

        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);

            if ($salleChoisie) {
                // Récupération des données via API
                $captures = [];
                try {
                    $captures = $captureService->getLast($salleChoisie->getNomSalle());
                } catch (\Exception $e) {
                    $captures = [];
                }

                if (!empty($captures)) {
                    $derniereDate = $captures[0]->getDateCapture();
                    
                    // Récupération des seuils configurés
                    $seuils = $seuilsRepository->findOneBy([]);
                    
                    // Traitement des données via le service
                    $donneesAvecPourcentage = $this->donneesProcessing->traiterDonnees($captures, $seuils);
                }

                // Récupération des infos du système d'acquisition
                $infoCapteur = $this->saInfoService->getInfosCapteur($salleChoisie);
                $capteur = $infoCapteur['capteur'];
                $dateCreationCapteur = $infoCapteur['dateCreation'];
            }
        }

        return $this->render('donnees_salle/embed.html.twig', [
            'batiments'           => $batiments,
            'donnees'             => $donneesAvecPourcentage,
            'idSalleChoisie'      => $idSalleChoisie,
            'salleChoisie'        => $salleChoisie,
            'derniereDate'        => $derniereDate,
            'capteur'             => $capteur,
            'dateCreationCapteur' => $dateCreationCapteur,
            'idBatimentChoisi'    => $idBatimentChoisi,
        ]);
    }

    #[Route('/salles-par-batiment/{idBatiment}', name: 'app_salles_par_batiment', methods: ['GET'])]
    public function getSallesParBatiment(int $idBatiment, SalleRepository $salleRepository): Response
    {
        $salles = $salleRepository->findByBatiment($idBatiment);

        $data = [];
        foreach ($salles as $salle) {
            $nomSalle = $salle->getNomSalle() ?? 'Salle sans nom';
            if($salle->getDbname() != null)
            {
                $data[] = [
                'id' => $salle->getId(),
                'nom' => $nomSalle,
            ];
            }
            
        }

        return $this->json($data);
    }
}