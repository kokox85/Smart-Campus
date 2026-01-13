<?php

namespace App\Controller\SaController;

use App\Entity\SystemeAcquisition;
use App\Repository\SystemeAcquisitionRepository;
use App\Service\SystemeAcquisition\SystemeAcquisitionManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InfoSaController extends AbstractController
{
    public function __construct(
        private SystemeAcquisitionManager $saManager
    ) {}

    #[Route('/info-sa/{id}', name: 'app_info_sa', methods: ['GET'])]
    public function index(
        int $id,
        SystemeAcquisitionRepository $systemeAcquisitionRepository
    ): Response
    {
        // Récupération du SA
        $sa = $systemeAcquisitionRepository->find($id);

        if (!$sa) {
            throw $this->createNotFoundException('Le système d\'acquisition #' . $id . ' n\'existe pas !');
        }

        return $this->render('info_sa/index.html.twig', [
            'controller_name' => 'InfoSaController',
            'sa' => $sa,
        ]);
    }
}
