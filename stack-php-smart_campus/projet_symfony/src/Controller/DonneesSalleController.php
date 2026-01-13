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
use Symfony\Component\Form\FormFactoryInterface;

/**
 * Controller responsible for displaying sensor data for rooms.
 * Handles data visualization and filtering.
 */
final class DonneesSalleController extends AbstractController
{
    public function __construct(
        private DonneesProcessingService $donneesProcessing,
        private SystemeAcquisitionInfoService $saInfoService
    ) {}

    /**
     * Display the dashboard with sensor data, filtered by building and room.
     *
     * @param BatimentRepository $batimentRepository
     * @param SalleRepository $salleRepository
     * @param CaptureService $captureService
     * @param Request $request
     * @param SeuilsSalleRepository $seuilsRepository
     * @return Response
     */
    #[Route('/donnees', name: 'app_donnees_salle')]
    public function index(
        BatimentRepository $batimentRepository,
        SalleRepository    $salleRepository,
        CaptureService     $captureService,
        Request            $request,
        SeuilsSalleRepository $seuilsRepository,
        FormFactoryInterface $formFactory
    ): Response
    {
        $batiments = $batimentRepository->findAll();
        
        $formFilter = $formFactory->createNamed('', \App\Form\Filter\DonneesSalleFilterType::class);
        $formFilter->handleRequest($request);

        $idBatimentChoisi = $request->request->get('batiment') ?? $request->query->get('batiment');
        $idSalleChoisie = $request->request->get('salle') ?? $request->query->get('salle');
        
        if ($formFilter->isSubmitted() && $formFilter->isValid()) {
            $data = $formFilter->getData();
            if(!empty($data['batiment'])) $idBatimentChoisi = $data['batiment']->getId();
            if(!empty($data['salle'])) $idSalleChoisie = $data['salle']->getId();
        }

        $donneesAvecPourcentage = [];
        $salleChoisie = null;
        $derniereDate = null;
        $capteur = null;
        $dateCreationCapteur = null;

        if ($idSalleChoisie) {
            $salleChoisie = $salleRepository->find($idSalleChoisie);

            if ($salleChoisie) {
                $captures = [];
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

    /**
     * Embeddable view for sensor data.
     *
     * @param BatimentRepository $batimentRepository
     * @param SalleRepository $salleRepository
     * @param CaptureService $captureService
     * @param Request $request
     * @param SeuilsSalleRepository $seuilsRepository
     * @return Response
     */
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

    /**
     * JSON API to retrieve rooms for a specific building.
     *
     * @param int $idBatiment
     * @param SalleRepository $salleRepository
     * @return Response
     */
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