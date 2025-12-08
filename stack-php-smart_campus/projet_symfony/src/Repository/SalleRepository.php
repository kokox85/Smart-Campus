<?php

namespace App\Repository;

use App\Entity\Salle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SalleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Salle::class);
    }

    /**
     * Récupère les Salles en filtrant par l'ID du Bâtiment auquel appartient l'Étage.
     * * @param int $batimentId L'ID du Batiment.
     * @return \App\Entity\Salle[] Returns an array of Salle objects
     */
    public function findByBatiment(int $batimentId): array
    {
        // 's' est l'alias pour l'entité Salle
        return $this->createQueryBuilder('s')

            // 1. Jointure de Salle ('s') vers Etage ('e') via la propriété 'etage' de la Salle
            ->join('s.etage', 'e')

            // 2. Filtre : la propriété 'batiment' de l'Etage ('e') doit correspondre à l'ID
            // La propriété 'batiment' existe bien dans votre Entité Etage.
            ->andWhere('e.batiment = :batimentId')
            ->setParameter('batimentId', $batimentId)

            // 3. Tri par le nom de la salle
            ->orderBy('s.nom_salle', 'ASC')

            ->getQuery()
            ->getResult()
            ;
    }
}
