<?php

namespace App\Controller\SalleController;

use App\Service\Salle\GestionSalleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for managing rooms (Salles).
 * Handles creation and listing of rooms.
 */
final class GestionSalleController extends AbstractController
{
    /**
     * Lists rooms and handles the room creation form.
     *
     * @param Request $request
     * @param GestionSalleService $gestionSalleService
     * @return Response
     */
    #[Route('/gestion-salle', name: 'app_gestion_salle', methods: ['GET', 'POST'])]
    public function index(Request $request, GestionSalleService $gestionSalleService): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if (!$this->isGranted('ROLE_CM')) {
            throw $this->createAccessDeniedException('Accès réservé aux Chargés de Mission uniquement.');
        }

        $salleData = new \App\Entity\Salle();
        $form = $this->createForm(\App\Form\Salle\SalleType::class, $salleData);

        if ($request->isMethod('POST')) {
            $postData = [
                'nomSalle' => $request->request->get('nom_salle'),
                'etage' => $request->request->get('etage_id'),
                'nombreFenetre' => $request->request->get('nb_fenetres'),
                'exposition' => $request->request->get('exposition'),
            ];
            
            $form->submit($postData);

            if ($form->isValid()) {
                /** @var \App\Entity\Salle $salle */
                $salle = $form->getData();
                
                $result = $gestionSalleService->createSalle(
                    $salle->getNomSalle(),
                    $salle->getEtage()->getId(),
                    $salle->getNombreFenetre(),
                    $salle->getExposition()
                );

                if ($result['success']) {
                    $this->addFlash('success', $result['message']);
                } else {
                    $this->addFlash('error', $result['message']);
                }

                return $this->redirectToRoute('app_gestion_salle');
            } else {
                 foreach ($form->getErrors(true) as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
            }
        }

        $data = $gestionSalleService->prepareGestionData();
        $data['form'] = $form->createView();

        return $this->render('gestion_salle/index.html.twig', $data);
    }
}
