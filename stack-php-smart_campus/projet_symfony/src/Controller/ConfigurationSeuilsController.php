<?php

namespace App\Controller;

use App\Entity\SeuilsSalle;
use App\Repository\SeuilsSalleRepository;
use App\Service\Seuils\SeuilsService;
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
    public function index(SeuilsService $seuilsService): Response
    {
        // Vérifier que l'utilisateur est un Chargé de Mission
        $this->denyAccessUnlessGranted('ROLE_CM');

        // Récupérer les seuils globaux ou créer des seuils par défaut
        $seuils = $seuilsService->fetchOrCreateGlobalSeuils();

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
    public function save(Request $request, SeuilsService $seuilsService): JsonResponse
    {
        // Vérifier que l'utilisateur est un Chargé de Mission
        $this->denyAccessUnlessGranted('ROLE_CM');

        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Données invalides'
            ], 400);
        }

        try {
            $values = $seuilsService->validateData($data);
            $seuils = $seuilsService->fetchOrCreateGlobalSeuils();
            $seuilsService->applyValuesToSeuils($seuils, $values);
            $seuilsService->saveSeuils($seuils);

            return new JsonResponse([
                'success' => true,
                'message' => 'Seuils enregistrés avec succès',
                'seuils' => method_exists($seuils, 'getSeuilsCalcules') ? $seuils->getSeuilsCalcules() : []
            ]);

        } catch (\InvalidArgumentException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement : ' . $e->getMessage()
            ], 500);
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
    public function previsualiser(Request $request, SeuilsService $seuilsService): JsonResponse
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
            $result = $seuilsService->preview($data);

            return new JsonResponse([
                'success' => true,
                'seuils' => $result
            ]);
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du calcul : ' . $e->getMessage()
            ], 500);
        }
    }
}