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
    public function findRecentAlertes(int $limit): array
    {
        return $this->createQueryBuilder('a')
            ->join('a.donnee', 'd')
            ->orderBy('d.dateCapture', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
