<?php

namespace App\Service\Accueil;

use App\Repository\SystemeAcquisitionRepository;
use App\Repository\AlerteRepository;

/**
 * Service pour gérer la logique métier de l'accueil CM (Chef de Maintenance)
 */
class AccueilCMService
{
    public function __construct(
        private readonly SystemeAcquisitionRepository $systemeAcquisitionRepository,
        private readonly AlerteRepository $alerteRepository
    ) {
    }

    /**
     * Prépare toutes les données pour le tableau de bord CM.
     *
     * @return array<string, mixed> Les données du dashboard incluant les statistiques et alertes
     */
    public function prepareDashboardData(): array
    {
        $nbSaInstallation = $this->countSaEnInstallation();
        $nbSaDesinstallation = $this->countSaEnDesinstallation();

        return [
            'nbSaDisponibles' => $this->countSaDisponibles(),
            'nbSaInstallation' => $nbSaInstallation,
            'nbSaDesinstallation' => $nbSaDesinstallation,
            'nbDemandesTotal' => $nbSaInstallation + $nbSaDesinstallation,
            'alertes' => $this->getAlertesRecentes(3),
        ];
    }

    /**
     * Compte le nombre de SA disponibles en stock
     */
    private function countSaDisponibles(): int
    {
        return $this->systemeAcquisitionRepository->count(['etat' => 'stock-disponible']);
    }

    /**
     * Compte le nombre de SA en cours d'installation
     */
    private function countSaEnInstallation(): int
    {
        return $this->systemeAcquisitionRepository->count(['etat' => 'à-installer']);
    }

    /**
     * Compte le nombre de SA en cours de désinstallation
     */
    private function countSaEnDesinstallation(): int
    {
        return $this->systemeAcquisitionRepository->count(['etat' => 'à-désinstaller']);
    }

    /**
     * Récupère les N alertes les plus récentes
     */
    private function getAlertesRecentes(int $limit): array
    {
        return $this->alerteRepository->findRecentAlertes($limit);
    }
}
