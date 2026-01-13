<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use App\Repository\SystemeAcquisitionRepository;
use App\Service\SystemeAcquisition\SystemeAcquisitionManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\FormFactoryInterface;

/**
 * Controller for displaying SA details and renaming.
 */
final class InfoSaController extends AbstractController
{
    public function __construct(
        private SystemeAcquisitionManager $saManager
    ) {}

    /**
     * Display SA info and handle renaming.
     *
     * @param int $id
     * @param SystemeAcquisitionRepository $systemeAcquisitionRepository
     * @param Request $request
     * @param EntityManagerInterface $em
     * @return Response
     */
    #[Route('/info-sa/{id}', name: 'app_info_sa', methods: ['GET', 'POST'])]
    public function index(
        int $id,
        SystemeAcquisitionRepository $systemeAcquisitionRepository,
        Request $request,
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory
    ): Response
    {
        $sa = $systemeAcquisitionRepository->find($id);

        if (!$sa) {
            throw $this->createNotFoundException('Le système d\'acquisition #' . $id . ' n\'existe pas !');
        }
        
        $form = $formFactory->createNamed('', \App\Form\Sa\SaRenameType::class, ['nom_sa' => $sa->getNomSa()]);

        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');
            
            if ($action === 'modifier_nom') {
                $form->handleRequest($request);
                
                if ($form->isSubmitted() && $form->isValid()) {
                    $nouveauNom = $form->getData()['nom_sa'];
                    
                    $sa->setNomSa($nouveauNom);
                    $em->flush();
                    
                    $this->addFlash('success', 'Le nom du SA a été modifié avec succès.');
                    return $this->redirectToRoute('app_info_sa', ['id' => $id]);
                } else {
                    foreach ($form->getErrors(true) as $error) {
                        $this->addFlash('error', $error->getMessage());
                    }
                }
            }
        }

        return $this->render('info_sa/index.html.twig', [
            'controller_name' => 'InfoSaController',
            'sa' => $sa,
            'form' => $form->createView()
        ]);
    }
}
