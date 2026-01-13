<?php

namespace App\Repository;

use App\Entity\Demande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DemandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Demande::class);
    }

    /**
     * Récupère les N demandes les plus anciennes pour un statut donné
     *
     * @return Demande[]
     */
    public function findOldestByStatut(string $statut, int $limit): array
    {
        return $this->createQueryBuilder('d')
            ->innerJoin('d.salle', 's')
            ->addSelect('s')
            ->where('d.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('d.dateDemande', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte le nombre de demandes en cours pour un type donné
     */
    public function countDemandesEnCoursByType(string $typeDemande): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.typeDemande = :type')
            ->andWhere('d.statut = :statut')
            ->setParameter('type', $typeDemande)
            ->setParameter('statut', 'En cours')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Récupère toutes les demandes non archivées (statut != 'Terminé')
     *
     * @return Demande[]
     */
    public function findDemandesNonArchivees(): array
    {
        return $this->createQueryBuilder('d')
            ->where('d.statut != :statut')
            ->setParameter('statut', 'Terminé')
            ->orderBy('d.dateDemande', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte le nombre de demandes non archivées par type
     */
    public function countDemandesNonArchiveesByType(string $typeDemande): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.statut != :statut')
            ->andWhere('d.typeDemande = :type')
            ->setParameter('statut', 'Terminé')
            ->setParameter('type', $typeDemande)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Trouve la première demande d'installation en attente (sans SA assigné)
     */
    public function findDemandeInstallationEnAttente(): ?Demande
    {
        return $this->createQueryBuilder('d')
            ->where('d.typeDemande = :type')
            ->andWhere('d.statut = :statut')
            ->andWhere('d.systemeAcquisition IS NULL')
            ->setParameter('type', 'installation')
            ->setParameter('statut', 'En cours')
            ->orderBy('d.dateDemande', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
