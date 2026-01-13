<?php

namespace App\Repository;

use App\Entity\Salle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Salle>
 *
 * @method Salle|null find($id, $lockMode = null, $lockVersion = null)
 * @method Salle|null findOneBy(array $criteria, array $orderBy = null)
 * @method Salle[]    findAll()
 * @method Salle[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SalleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Salle::class);
    }

    /**
     * Récupère toutes les Salles pour un Batiment donné via l'Etage.
     *
     * @return Salle[]
     */
    public function findByBatiment(int|\App\Entity\Batiment $batiment): array
    {
        $batimentId = is_int($batiment) ? $batiment : $batiment->getId();

        return $this->createQueryBuilder('s')
            // Joindre l'étage (relation manyToOne dans Salle)
            ->join('s.etage', 'e')
            // Filtrer sur l'ID du bâtiment (relation manyToOne dans Etage)
            ->andWhere('e.batiment = :batimentId')
            ->setParameter('batimentId', $batimentId)
            ->orderBy('s.nomSalle', 'ASC')
            ->getQuery()
            ->getResult();
    }
}