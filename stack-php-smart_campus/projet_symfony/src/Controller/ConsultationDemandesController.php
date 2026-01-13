<?php

namespace App\Controller;

use App\Service\Demande\ConsultationDemandesService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for consulting and archiving requests (Demandes).
 */
final class ConsultationDemandesController extends AbstractController
{
    public function __construct(
        private readonly ConsultationDemandesService $consultationDemandesService,
        private readonly EntityManagerInterface $em
    ) {
    }
    
    /**
     * Lists all request groups.
     *
     * @return Response
     */
    #[Route('/consultation-demandes', name: 'app_consultation_demandes')]
    public function index(): Response
    {
        $data = $this->consultationDemandesService->prepareConsultationData();

        return $this->render('consultation_demandes/index.html.twig', $data);
    }

    /**
     * Archives a request.
     *
     * @param int $id
     * @return Response
     */
    #[Route('/consultation-demandes/archiver/{id}', name: 'app_archiver_demande', methods: ['POST'])]
    public function archiver(int $id): Response
    {
        $demande = $this->em->getRepository(\App\Entity\Demande::class)->find($id);

        if (!$demande) {
            $this->addFlash('error', 'Demande introuvable.');
            return $this->redirectToRoute('app_consultation_demandes');
        }

        $result = $this->consultationDemandesService->archiverDemande($demande);

        if ($result['success']) {
            $this->addFlash('success', $result['message']);
            if ($result['info']) {
                $this->addFlash('info', $result['info']);
            }
        } else {
            $this->addFlash('error', $result['message']);
        }

        return $this->redirectToRoute('app_consultation_demandes');
    }
}
