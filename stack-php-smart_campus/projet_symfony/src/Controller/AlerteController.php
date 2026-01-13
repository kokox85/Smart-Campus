<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;
use App\Repository\AlerteRepository;
use App\Service\Alerte\AlerteFilterService;
use App\Service\Alerte\AlerteGestion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Form\FormFactoryInterface;

/**
 * Controller for managing and viewing alerts.
 */
final class AlerteController extends AbstractController
{
    /**
     * Display alerts with filtering options.
     *
     * @param Request $request
     * @param AlerteFilterService $alerteFilterService
     * @param BatimentRepository $batimentRepository
     * @param SalleRepository $salleRepository
     * @param AlerteGestion $alerteGestion
     * @return Response
     */
    #[Route('/alerte', name: 'app_alerte')]
    public function index(
        Request $request,
        AlerteFilterService $alerteFilterService,
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository,
        AlerteGestion $alerteGestion,
        FormFactoryInterface $formFactory
    ): Response
    {
        $alerteGestion->createAlertesIfNeeded();

        $form = $formFactory->createNamed('', \App\Form\Filter\AlerteFilterType::class);
        $form->handleRequest($request);
        
        $alertes = $alerteFilterService->getFilteredAlertes($request);
        $filtres = $alerteFilterService->extractFilters($request);
        $alerteNb = count($alertes);
        
        $alertesCritiques = count(array_filter($alertes, function($alerte) {
            return $alerte->getCriticite() === 'critique';
        }));

        $batiments = $batimentRepository->findAll();
        $salles = $salleRepository->findAll();

        return $this->render('alerte/index.html.twig', [
            'controller_name' => 'AlerteController',
            'alertes' => $alertes,
            'alerteNb' => $alerteNb,
            'alertesCritiques' => $alertesCritiques,
            'batiments' => $batiments,
            'salles' => $salles,
            'filtres' => $filtres,
            'form' => $form->createView()
        ]);
    }

    /**
     * Display alerts for users (subset of features).
     *
     * @param Request $request
     * @param AlerteFilterService $alerteFilterService
     * @param BatimentRepository $batimentRepository
     * @param SalleRepository $salleRepository
     * @return Response
     */
    #[Route('/alerte-usager', name: 'app_alerte_user')]
    public function alerteUser(
        Request $request,
        AlerteFilterService $alerteFilterService,
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository,
        FormFactoryInterface $formFactory
    ): Response
    {
        $form = $formFactory->createNamed('', \App\Form\Filter\AlerteFilterType::class);
        $form->handleRequest($request);

        $alertes = $alerteFilterService->getFilteredAlertes($request);
        $filtres = $alerteFilterService->extractFilters($request);
        $alerteNb = count($alertes);
        
        $alertesCritiques = count(array_filter($alertes, function($alerte) {
            return $alerte->getCriticite() === 'critique';
        }));

        $batiments = $batimentRepository->findAll();
        $salles = $salleRepository->findAll();

        return $this->render('alerte_user/index.html.twig', [
            'controller_name' => 'AlerteController',
            'alertes' => $alertes,
            'alerteNb' => $alerteNb,
            'alertesCritiques' => $alertesCritiques,
            'batiments' => $batiments,
            'salles' => $salles,
            'filtres' => $filtres,
            'form' => $form->createView()
        ]);
    }

    /**
     * Delete an alert.
     *
     * @param int $id
     * @param AlerteRepository $alerteRepository
     * @param EntityManagerInterface $entityManager
     * @return JsonResponse
     */
    #[Route('/alerte/delete/{id}', name: 'app_alerte_delete', methods: ['POST'])]
    public function delete(
        int $id,
        AlerteRepository $alerteRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse
    {
        $alerte = $alerteRepository->find($id);

        if (!$alerte) {
            return new JsonResponse(['error' => 'Alerte non trouvée'], 404);
        }

        $entityManager->remove($alerte);
        $entityManager->flush();

        return new JsonResponse(['success' => true]);
    }
}
