<?php

namespace App\Service\Demande;

use App\Entity\Demande;
use App\Repository\DemandeRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service pour gérer la logique métier de consultation et archivage des demandes
 */
class ConsultationDemandesService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly DemandeRepository $demandeRepository
    ) {
    }

    /**
     * Prépare les données pour l'affichage de la page de consultation.
     *
     * @return array<string, mixed> Les données pour la vue
     */
    public function prepareConsultationData(): array
    {
        $demandes = $this->demandeRepository->findDemandesNonArchivees();
        $nbDemandesInstallation = $this->demandeRepository->countDemandesNonArchiveesByType('installation');
        $nbDemandesDesinstallation = $this->demandeRepository->countDemandesNonArchiveesByType('désinstallation');

        return [
            'demandes' => $demandes,
            'nbDemandesInstallation' => $nbDemandesInstallation,
            'nbDemandesDesinstallation' => $nbDemandesDesinstallation,
        ];
    }

    /**
     * Archive une demande (marque comme terminée et met à jour les SA)
     *
     * @return array ['success' => bool, 'message' => string, 'info' => string|null]
     */
    public function archiverDemande(Demande $demande): array
    {
        if ($demande->getTypeDemande() === 'installation') {
            return $this->archiverDemandeInstallation($demande);
        }

        if ($demande->getTypeDemande() === 'désinstallation') {
            return $this->archiverDemandeDesinstallation($demande);
        }

        return [
            'success' => false,
            'message' => 'Type de demande inconnu.',
            'info' => null
        ];
    }

    /**
     * Archive une demande d'installation.
     *
     * @param Demande $demande La demande à archiver
     * @return array Résultat de l'opération
     */
    private function archiverDemandeInstallation(Demande $demande): array
    {
        $demande->setStatut('Terminé');

        $sa = $demande->getSystemeAcquisition();
        $salle = $demande->getSalle();

        if ($sa && $salle) {
            $sa->setEtat('installé-opérationnel');
            $this->em->persist($sa);
        }

        $this->em->persist($demande);
        $this->em->flush();

        return [
            'success' => true,
            'message' => 'La demande d\'installation a été confirmée avec succès.',
            'info' => null
        ];
    }

    /**
     * Archive une demande de désinstallation.
     *
     * @param Demande $demande La demande à archiver
     * @return array Résultat de l'opération
     */
    private function archiverDemandeDesinstallation(Demande $demande): array
    {
        $demande->setStatut('Terminé');

        $sa = $demande->getSystemeAcquisition();
        $salle = $demande->getSalle();

        $infoMessage = null;

        if ($sa && $salle) {
            // Mettre le SA comme stock-disponible
            $sa->setEtat('stock-disponible');

            // Détacher le SA de la salle
            $salle->removeSystemeAcquisition($sa);
            $sa->setSalle(null);

            $this->em->persist($sa);
            $this->em->persist($salle);

            // Chercher une demande d'installation en attente (sans SA assigné)
            $demandeEnAttente = $this->demandeRepository->findDemandeInstallationEnAttente();

            if ($demandeEnAttente) {
                // Assigner le SA libéré à la demande en attente
                $demandeEnAttente->setSystemeAcquisition($sa);
                $sa->setEtat('à-installer');
                $sa->setSalle($demandeEnAttente->getSalle());

                $this->em->persist($demandeEnAttente);
                $this->em->persist($sa);

                $infoMessage = 'Le SA libéré a été automatiquement assigné à une demande d\'installation en attente.';
            }
        }

        $this->em->persist($demande);
        $this->em->flush();

        return [
            'success' => true,
            'message' => 'La demande de désinstallation a été confirmée avec succès.',
            'info' => $infoMessage
        ];
    }
}
