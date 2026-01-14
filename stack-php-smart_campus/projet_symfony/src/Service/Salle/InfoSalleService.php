<?php

namespace App\Service\Salle;

use App\Entity\Demande;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Repository\SalleRepository;
use App\Repository\SystemeAcquisitionRepository;
use App\Repository\DemandeRepository;
use App\Repository\DonneesRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service pour gérer la logique métier complexe d'InfoSalle
 */
class InfoSalleService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SalleRepository $salleRepository,
        private readonly SystemeAcquisitionRepository $systemeAcquisitionRepository,
        private readonly DemandeRepository $demandeRepository,
        private readonly DonneesRepository $donneesRepository
    ) {
    }

    /**
     * Récupère une salle par son nom
     */
    public function getSalleByNom(string $nomSalle): ?Salle
    {
        return $this->salleRepository->findOneBy(['nomSalle' => $nomSalle]);
    }

    /**
     * Prépare toutes les données pour l'affichage de la page info-salle.
     *
     * @param Salle $salle La salle concernée
     * @return array<string, mixed> Données complètes pour la vue
     */
    public function prepareInfoSalleData(Salle $salle): array
    {
        $demandes = $this->getDemandesEnCours($salle);
        $saInstalle = $this->getSaInstalle($salle);
        $hasAnySA = count($salle->getSystemesAcquisition()) > 0;

        return [
            'controller_name' => 'InfoSalleController',
            'salle' => $salle,
            'demandeEnCours' => $demandes['demandeEnCours'],
            'demandeInstallationEnCours' => $demandes['demandeInstallationEnCours'],
            'demandeDesinstallationEnCours' => $demandes['demandeDesinstallationEnCours'],
            'saInstalle' => $saInstalle,
            'hasAnySA' => $hasAnySA,
            'nbSaDisponibles' => $this->getNbSaDisponibles(),
            'nbSaBientotDisponibles' => $this->getNbSaBientotDisponibles(),
        ];
    }

    /**
     * Récupère les demandes en cours pour une salle
     */
    private function getDemandesEnCours(Salle $salle): array
    {
        $demandeInstallationEnCours = null;
        $demandeDesinstallationEnCours = null;
        $demandeEnCours = null;

        // Utiliser le repository pour récupérer les demandes de la base de données
        // au lieu de la collection de l'entité pour éviter les problèmes de synchronisation
        $demandes = $this->demandeRepository->findBy(['salle' => $salle]);
        
        foreach ($demandes as $demande) {
            if ($demande->getStatut() === 'En cours') {
                if ($demande->getTypeDemande() === 'installation') {
                    $demandeInstallationEnCours = $demande;
                } elseif ($demande->getTypeDemande() === 'désinstallation') {
                    $demandeDesinstallationEnCours = $demande;
                }
                if (!$demandeEnCours) {
                    $demandeEnCours = $demande;
                }
            }
        }

        return [
            'demandeInstallationEnCours' => $demandeInstallationEnCours,
            'demandeDesinstallationEnCours' => $demandeDesinstallationEnCours,
            'demandeEnCours' => $demandeEnCours,
        ];
    }

    /**
     * Récupère le SA installé dans une salle
     */
    private function getSaInstalle(Salle $salle): ?\App\Entity\SystemeAcquisition
    {
        foreach ($salle->getSystemesAcquisition() as $sa) {
            $etat = $sa->getEtat();
            if ($etat === 'installé-opérationnel' || $etat === 'installé-hs') {
                return $sa;
            }
        }
        return null;
    }

    /**
     * Compte le nombre de SA disponibles
     */
    private function getNbSaDisponibles(): int
    {
        return $this->systemeAcquisitionRepository->count(['etat' => 'stock-disponible']);
    }

    /**
     * Compte le nombre de SA bientôt disponibles (désinstallations en cours)
     */
    private function getNbSaBientotDisponibles(): int
    {
        return $this->demandeRepository->countDemandesEnCoursByType('désinstallation');
    }

    /**
     * Supprime une salle
     *
     * @return array ['success' => bool, 'message' => string, 'redirect' => string|null]
     */
    public function deleteSalle(Salle $salle): array
    {
        $demandes = $this->getDemandesEnCours($salle);

        // Vérifier qu'il n'y a pas de demande en cours
        if ($demandes['demandeEnCours']) {
            return [
                'success' => false,
                'message' => 'Impossible de supprimer la salle : une demande est en cours.',
                'redirect' => null
            ];
        }

        // Vérifier qu'aucun SA installé n'est présent
        if ($this->hasSaInstalle($salle)) {
            return [
                'success' => false,
                'message' => 'Impossible de supprimer la salle : un système d\'acquisition est installé.',
                'redirect' => null
            ];
        }

        // Supprimer tous les systèmes d'acquisition liés (dissocier d'abord pour éviter les contraintes FK)
        foreach ($salle->getSystemesAcquisition() as $sa) {
            $sa->setSalle(null);
            $this->em->persist($sa);
        }
        
        // Supprimer toutes les données liées (table donnees - legacy)
        $donnees = $this->donneesRepository->findBy(['salle' => $salle]);
        foreach ($donnees as $donnee) {
            $this->em->remove($donnee);
        }
        
        // Supprimer toutes les demandes liées
        $toutes_les_demandes = $this->demandeRepository->findBy(['salle' => $salle]);
        foreach ($toutes_les_demandes as $demande) {
            $this->em->remove($demande);
        }
        $this->em->flush();

        // Supprimer la salle
        $this->em->remove($salle);
        $this->em->flush();

        return [
            'success' => true,
            'message' => 'Salle supprimée avec succès.',
            'redirect' => 'app_gestion_salle'
        ];
    }

    /**
     * Vérifie si la salle a un SA installé
     */
    private function hasSaInstalle(Salle $salle): bool
    {
        // Recharger explicitement les systèmes d'acquisition pour éviter les problèmes de lazy loading
        $systemesAcquisition = $this->em->getRepository(SystemeAcquisition::class)->findBy(['salle' => $salle]);
        
        foreach ($systemesAcquisition as $sa) {
            $etat = $sa->getEtat();
            if ($etat === 'installé-opérationnel' || $etat === 'installé-hs') {
                return true;
            }
        }
        return false;
    }

    /**
     * Annule une demande
     *
     * @return array ['success' => bool, 'message' => string]
     */
    public function annulerDemande(Demande $demande): array
    {
        $sa = $demande->getSystemeAcquisition();
        if ($demande->getTypeDemande() === 'installation') {
            // Remettre le SA en stock
            if ($sa) {
                $sa->setEtat('stock-disponible');
                $sa->setSalle(null);
                $this->em->persist($sa);
            }
        } elseif ($demande->getTypeDemande() === 'désinstallation') {
            // Remettre le SA en état installé-opérationnel et s'assurer qu'il reste lié à la salle
            if ($sa) {
                $sa->setEtat('installé-opérationnel');
                // On ne touche pas à la salle, il reste lié
                $this->em->persist($sa);
            }
        }

        $this->em->remove($demande);
        $this->em->flush();

        return [
            'success' => true,
            'message' => 'Demande annulée avec succès.'
        ];
    }

    /**
     * Crée une demande d'installation
     *
     * @return array ['success' => bool, 'message' => string]
     */
    public function createDemandeInstallation(Salle $salle): array
    {
        $demandes = $this->getDemandesEnCours($salle);

        // Vérifier s'il y a déjà une demande d'installation en cours
        if ($demandes['demandeInstallationEnCours']) {
            return [
                'success' => false,
                'message' => 'Une demande d\'installation est déjà en cours pour cette salle.'
            ];
        }

        // Vérifier qu'aucun SA n'est déjà installé
        if ($this->hasSaInstalle($salle)) {
            return [
                'success' => false,
                'message' => 'Un système d\'acquisition est déjà installé dans cette salle.'
            ];
        }

        // Chercher un SA disponible
        $saInactif = $this->systemeAcquisitionRepository->findOneBy(['etat' => 'stock-disponible']);

        if (!$saInactif) {
            // Vérifier s'il y a des désinstallations en cours
            $nbDesinstallationsEnCours = $this->getNbSaBientotDisponibles();

            if ($nbDesinstallationsEnCours === 0) {
                return [
                    'success' => false,
                    'message' => 'Aucun système d\'acquisition disponible et aucune désinstallation en cours.'
                ];
            }

            // Créer une demande en attente
            $demande = new Demande();
            $demande->setTypeDemande('installation');
            $demande->setDateDemande(new \DateTime());
            $demande->setStatut('En cours');
            $demande->setSalle($salle);

            $this->em->persist($demande);
            $this->em->flush();

            return [
                'success' => true,
                'message' => 'Demande d\'installation créée avec succès (en attente d\'un SA disponible).'
            ];
        }

        // Créer la demande avec le SA
        $demande = new Demande();
        $demande->setTypeDemande('installation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle);
        $demande->setSystemeAcquisition($saInactif);

        $saInactif->setSalle($salle);
        $saInactif->setEtat('à-installer');
        $this->em->persist($saInactif);

        $this->em->persist($demande);
        $this->em->flush();

        return [
            'success' => true,
            'message' => 'Demande d\'installation créée avec succès.'
        ];
    }

    /**
     * Crée une demande de désinstallation
     *
     * @return array ['success' => bool, 'message' => string]
     */
    public function createDemandeDesinstallation(Salle $salle): array
    {
        $demandes = $this->getDemandesEnCours($salle);

        // Vérifier s'il y a déjà une demande de désinstallation en cours
        if ($demandes['demandeDesinstallationEnCours']) {
            return [
                'success' => false,
                'message' => 'Une demande de désinstallation est déjà en cours pour cette salle.'
            ];
        }

        // Chercher un SA installé
        $saInstalle = $this->getSaInstalle($salle);

        if ($saInstalle === null) {
            return [
                'success' => false,
                'message' => 'Aucun système d\'acquisition n\'est installé dans cette salle.'
            ];
        }

        $demande = new Demande();
        $demande->setTypeDemande('désinstallation');
        $demande->setDateDemande(new \DateTime());
        $demande->setStatut('En cours');
        $demande->setSalle($salle);
        $demande->setSystemeAcquisition($saInstalle);

        $saInstalle->setEtat('à-désinstaller');
        $this->em->persist($saInstalle);

        $this->em->persist($demande);
        $this->em->flush();

        return [
            'success' => true,
            'message' => 'Demande de désinstallation créée avec succès.'
        ];
    }
}
