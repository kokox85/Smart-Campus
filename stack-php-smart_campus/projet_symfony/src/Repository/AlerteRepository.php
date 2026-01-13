<?php

namespace App\Repository;

use App\Entity\Alerte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Alerte>
 */
class AlerteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Alerte::class);
    }

        /**
     * Récupère les N alertes les plus récentes triées par date de capture
     *
     * @return Alerte[]
     */
    public function findRecentAlertes(int $limit = 5): array
    {
        return $this->createQueryBuilder('a')
        ->orderBy(
            "CASE WHEN a.criticite = 'Critique' THEN 1 WHEN a.criticite = 'Moyen' THEN 2 ELSE 3 END",
            'ASC'
        )
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
     
}
