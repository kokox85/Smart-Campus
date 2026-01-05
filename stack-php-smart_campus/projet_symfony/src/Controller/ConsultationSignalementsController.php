<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ConsultationSignalementsController extends AbstractController
{
    #[Route('consultation-signalements', name: 'app_consultation_signalement')]
    public function index(): Response
    {
        // Données statiques pour le test (Mock data)
        $signalements = [
            [
                'id' => 1,
                'batiment' => 'Bâtiment Informatique',
                'salle' => 'B105',
                'types' => ['Température', 'CO2'],
                'gravite' => 'critique',
                'date' => '18/12/2025 10:30',
                'description' => 'La climatisation semble en panne, il fait 28°C dans la salle et les étudiants se plaignent de maux de tête.'
            ],
            [
                'id' => 2,
                'batiment' => 'Bâtiment Sciences',
                'salle' => 'S003',
                'types' => ['Humidité'],
                'gravite' => 'moyen',
                'date' => '17/12/2025 15:45',
                'description' => 'Forte odeur d\'humidité près du fond de la salle, possible fuite au plafond.'
            ],
            [
                'id' => 3,
                'batiment' => 'Bâtiment Lettres',
                'salle' => 'L210',
                'types' => ['Température'],
                'gravite' => 'faible',
                'date' => '17/12/2025 09:12',
                'description' => null // Cas sans description
            ],
        ];

        return $this->render('consultation_signalements/index.html.twig', [
            'signalements' => $signalements,
        ]);
    }
}