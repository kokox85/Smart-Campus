<?php

namespace App\Controller\SalleController;

use App\Service\Salle\ModifierSalleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Controller for modifying room details.
 */
final class ModifierSalleController extends AbstractController
{
    public function __construct(
        private readonly ModifierSalleService $modifierSalleService
    ) {
    }

    /**
     * Handles the room modification form.
     *
     * @param string $nom_salle
     * @param Request $request
     * @return Response
     */
    #[Route('/modifier-salle/{nom_salle}', name: 'app_modifier_salle')]
    public function modifier(string $nom_salle, Request $request): Response
    {
        $salle = $this->modifierSalleService->getSalleByNom($nom_salle);

        if (!$salle) {
            throw $this->createNotFoundException("Salle '$nom_salle' introuvable !");
        }

        $form = $this->createForm(\App\Form\Salle\SalleType::class, $salle);

        if ($request->isMethod('POST')) {
             $postData = [
                'nomSalle' => $request->request->get('nom_salle'),
                'etage' => $request->request->get('etage'),
                'nombreFenetre' => $request->request->get('nb_fenetres'),
                'exposition' => $request->request->get('exposition'),
            ];
            
            $form->submit($postData);

            if ($form->isValid()) {
                $data = [
                    'nom_salle' => $salle->getNomSalle(),
                    'etage' => $salle->getEtage()->getId(),
                    'nb_fenetres' => $salle->getNombreFenetre(),
                    'exposition' => $salle->getExposition(),
                ];

                $result = $this->modifierSalleService->modifierSalle($salle, $data);

                if ($result['success']) {
                    $this->addFlash('success', $result['message']);
                    return $this->redirectToRoute('app_modifier_salle', [
                        'nom_salle' => $result['nouveauNom'],
                    ]);
                } else {
                    $this->addFlash('error', $result['message']);
                }
            } else {
                foreach ($form->getErrors(true) as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
            }
        }

        $viewData = $this->modifierSalleService->prepareModificationData($salle);
        $viewData['form'] = $form->createView();
        
        return $this->render('modifier_salle/index.html.twig', $viewData);
    }
}
