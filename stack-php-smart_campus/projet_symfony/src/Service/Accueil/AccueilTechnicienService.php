<?php

namespace App\Service\Accueil;

use App\Repository\DemandeRepository;
use App\Repository\SystemeAcquisitionRepository;

/**
 * Service pour gérer la logique métier de l'accueil technicien
 */
class AccueilTechnicienService
{
    public function __construct(
        private readonly DemandeRepository $demandeRepository,
        private readonly SystemeAcquisitionRepository $systemeAcquisitionRepository
    ) {
    }

    /**
     * Prépare toutes les données pour le tableau de bord technicien.
     *
     * @return array<string, mixed> Les données du dashboard incluant les demandes et états des SA
     */
    public function prepareDashboardData(): array
    {
        return [
            'demandesEnAttente' => $this->countDemandesEnAttente(),
            'demandesAnciennes' => $this->getDemandesAnciennesEnCours(),
            'saInstalle' => $this->countSaInstalles(),
            'saStock' => $this->countSaEnStock(),
            'saIntervention' => $this->countSaNecessitantIntervention(),
        ];
    }

    /**
     * Compte le nombre de demandes en attente
     */
    private function countDemandesEnAttente(): int
    {
        return $this->demandeRepository->count(['statut' => 'En cours']);
    }

    /**
     * Récupère les 3 demandes les plus anciennes en cours
     */
    private function getDemandesAnciennesEnCours(): array
    {
        return $this->demandeRepository->findOldestByStatut('En cours', 3);
    }

    /**
     * Compte le nombre de systèmes d'acquisition installés
     */
    private function countSaInstalles(): int
    {
        return $this->systemeAcquisitionRepository->countByEtats([
            'installé-opérationnel',
            'installé-hs'
        ]);
    }

    /**
     * Compte le nombre de systèmes d'acquisition en stock
     */
    private function countSaEnStock(): int
    {
        return $this->systemeAcquisitionRepository->countByEtats([
            'stock-disponible',
            'stock-hs'
        ]);
    }

    /**
     * Compte le nombre de systèmes d'acquisition nécessitant une intervention
     */
    private function countSaNecessitantIntervention(): int
    {
        return $this->systemeAcquisitionRepository->countByEtats([
            'à-installer',
            'à-désinstaller'
        ]);
    }
}
