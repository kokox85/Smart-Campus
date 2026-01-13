<?php

namespace App\Service\SystemeAcquisition;

use App\Entity\SystemeAcquisition;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service de gestion des Systèmes d'Acquisition
 * Centralise la logique métier liée aux SA
 */
class SystemeAcquisitionManager
{
    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    /**
     * Crée plusieurs systèmes d'acquisition en stock.
     * 
     * @param int $quantite Nombre de SA à créer
     * @return array{success: bool, message: string} Résultat de la création
     */
    public function createSystemesAcquisition(int $quantite): array
    {
        // Validation
        if ($quantite < 1 || $quantite > 100) {
            return [
                'success' => false,
                'message' => 'La quantité doit être entre 1 et 100.'
            ];
        }

        // Création des SA
        for ($i = 0; $i < $quantite; $i++) {
            $sa = new SystemeAcquisition();
            $sa->setDateCreation(new \DateTime());
            $sa->setEtat('stock-disponible');
            $this->em->persist($sa);
        }

        $this->em->flush();

        $message = $quantite === 1 
            ? 'Un nouveau SA a été ajouté au stock.'
            : "$quantite nouveaux SA ont été ajoutés au stock.";

        return [
            'success' => true,
            'message' => $message
        ];
    }

    /**
     * Change l'état d'un système d'acquisition.
     * 
     * @param SystemeAcquisition $sa Le SA à modifier
     * @param string $nouvelEtat Le nouvel état
     * @return array{success: bool, message: string} Résultat de la modification
     */
    public function changeEtat(SystemeAcquisition $sa, string $nouvelEtat): array
    {
        $allowedEtats = [
            'installé-opérationnel', 
            'installé-hs', 
            'stock-disponible', 
            'stock-hs',
            'à-installer',
            'à-désinstaller'
        ];

        if (!in_array($nouvelEtat, $allowedEtats)) {
            return [
                'success' => false,
                'message' => 'État invalide. États autorisés : ' . implode(', ', $allowedEtats)
            ];
        }

        $sa->setEtat($nouvelEtat);
        $this->em->flush();

        return [
            'success' => true,
            'message' => 'État mis à jour avec succès.'
        ];
    }

    /**
     * Récupère tous les systèmes d'acquisition
     *
     * @return SystemeAcquisition[]
     */
    public function getAllSystemesAcquisition(): array
    {
        return $this->em->getRepository(SystemeAcquisition::class)->findAll();
    }

    /**
     * Récupère un système d'acquisition par son ID
     *
     * @param int $id
     * @return SystemeAcquisition|null
     */
    public function getSystemeAcquisitionById(int $id): ?SystemeAcquisition
    {
        return $this->em->getRepository(SystemeAcquisition::class)->find($id);
    }

    /**
     * Récupère les SA par état
     * 
     * @param string $etat
     * @return SystemeAcquisition[]
     */
    public function getSystemesAcquisitionByEtat(string $etat): array
    {
        return $this->em->getRepository(SystemeAcquisition::class)->findBy(['etat' => $etat]);
    }

    /**
     * Récupère les statistiques des SA (optimisé avec une seule requête SQL)
     *
     * @return array Statistiques par état
     */
    public function getStatistics(): array
    {
        $repository = $this->em->getRepository(SystemeAcquisition::class);

        // Récupérer les statistiques avec une seule requête optimisée
        $statsByEtat = $repository->getStatisticsByEtat();

        // Initialiser avec tous les états possibles à 0
        $stats = [
            'installé-opérationnel' => 0,
            'installé-hs' => 0,
            'stock-disponible' => 0,
            'stock-hs' => 0,
            'à-installer' => 0,
            'à-désinstaller' => 0,
        ];

        // Fusionner avec les statistiques réelles
        $stats = array_merge($stats, $statsByEtat);

        // Calculer le total
        $stats['total'] = array_sum($statsByEtat);

        return $stats;
    }

    /**
     * Supprime un système d'acquisition
     * Ne peut supprimer que les SA en stock (stock-disponible ou stock-hs)
     * 
     * @param SystemeAcquisition $sa
     * @return array Tableau avec 'success' (bool) et 'message' (string)
     */
    public function deleteSystemeAcquisition(SystemeAcquisition $sa): array
    {
        $etat = $sa->getEtat();
        
        // Vérifier que le SA est bien en stock
        if ($etat !== 'stock-disponible' && $etat !== 'stock-hs') {
            return [
                'success' => false,
                'message' => 'Impossible de supprimer ce SA : il doit être en stock (stock-disponible ou stock-hs).'
            ];
        }

        $saId = $sa->getId();
        $this->em->remove($sa);
        $this->em->flush();

        return [
            'success' => true,
            'message' => "Le SA #$saId a été supprimé avec succès."
        ];
    }
}
