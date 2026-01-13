<?php

namespace App\Controller;

use App\Entity\SeuilsSalle;
use App\Repository\SeuilsSalleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for configuring global sensor thresholds.
 */
class ConfigurationSeuilsController extends AbstractController
{
    /**
     * Display the thresholds configuration page.
     *
     * @param SeuilsSalleRepository $seuilsRepository
     * @return Response
     */
    #[Route('/configuration-seuils', name: 'app_configuration_seuils')]
    public function index(
        SeuilsSalleRepository $seuilsRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_CM');

        $seuils = $seuilsRepository->findGlobalSeuils();
        
        if (!$seuils) {
            $seuils = new SeuilsSalle();
            $seuils->setTemperatureOptimaleMin(17.0);
            $seuils->setTemperatureOptimaleMax(22.4);
            $seuils->setHumiditeOptimaleMin(40.0);
            $seuils->setHumiditeOptimaleMax(60.0);
            $seuils->setCo2OptimalMin(400);
            $seuils->setCo2OptimalMax(1000);
        }

        return $this->render('configuration_seuils/index.html.twig', [
            'seuils' => $seuils,
        ]);
    }

    /**
     * Save the thresholds via AJAX.
     *
     * @param Request $request
     * @param SeuilsSalleRepository $seuilsRepository
     * @param EntityManagerInterface $em
     * @return JsonResponse
     */
    #[Route('/configuration-seuils/enregistrer', name: 'app_configuration_seuils_save', methods: ['POST'])]
    public function save(
        Request $request,
        SeuilsSalleRepository $seuilsRepository,
        EntityManagerInterface $em
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_CM');

        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Données invalides'
            ], 400);
        }

        $seuils = $seuilsRepository->findGlobalSeuils();
        if (!$seuils) {
            $seuils = new SeuilsSalle();
        }

        $form = $this->createForm(\App\Form\ConfigurationSeuilsType::class, $seuils);
        $form->submit($data);

        if ($form->isValid()) {
            $em->persist($seuils);
            $em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Seuils enregistrés avec succès',
                'seuils' => method_exists($seuils, 'getSeuilsCalcules') ? $seuils->getSeuilsCalcules() : []
            ]);
        }

        $errors = [];
        foreach ($form->getErrors(true) as $error) {
           $errors[] = $error->getMessage();
        }

        return new JsonResponse([
            'success' => false,
            'message' => implode(', ', $errors)
        ], 400);
    }

    /**
     * Preview threshold effects (AJAX).
     *
     * @param Request $request
     * @return JsonResponse
     */
    #[Route('/configuration-seuils/previsualiser', name: 'app_configuration_seuils_preview', methods: ['POST'])]
    public function previsualiser(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_CM');

        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Données invalides'
            ], 400);
        }

        try {
            $tempSeuils = new SeuilsSalle();
            $tempSeuils->setTemperatureOptimaleMin((float)$data['temperature_min']);
            $tempSeuils->setTemperatureOptimaleMax((float)$data['temperature_max']);
            $tempSeuils->setHumiditeOptimaleMin((float)$data['humidite_min']);
            $tempSeuils->setHumiditeOptimaleMax((float)$data['humidite_max']);
            $tempSeuils->setCo2OptimalMin((int)$data['co2_min']);
            $tempSeuils->setCo2OptimalMax((int)$data['co2_max']);

            return new JsonResponse([
                'success' => true,
                'seuils' => $tempSeuils->getSeuilsCalcules()
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du calcul : ' . $e->getMessage()
            ], 500);
        }
    }
}
