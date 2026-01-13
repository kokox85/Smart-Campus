<?php

namespace App\Repository;

use App\Entity\SystemeAcquisition;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SystemeAcquisitionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SystemeAcquisition::class);
    }

    /**
     * Compte le nombre de systèmes d'acquisition ayant l'un des états donnés
     */
    public function countByEtats(array $etats): int
    {
        return (int) $this->createQueryBuilder('sa')
            ->select('COUNT(sa.id)')
            ->where('sa.etat IN (:etats)')
            ->setParameter('etats', $etats)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Récupère les statistiques groupées par état (optimisé avec une seule requête SQL)
     *
     * @return array Tableau associatif [etat => count]
     */
    public function getStatisticsByEtat(): array
    {
        $results = $this->createQueryBuilder('sa')
            ->select('sa.etat, COUNT(sa.id) as count')
            ->groupBy('sa.etat')
            ->getQuery()
            ->getResult();

        // Transformer en tableau associatif
        $stats = [];
        foreach ($results as $result) {
            $stats[$result['etat']] = (int) $result['count'];
        }

        return $stats;
    }
}
