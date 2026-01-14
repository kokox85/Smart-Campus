<?php

namespace App\Service\Alerte;

use App\Repository\AlerteRepository;
use Symfony\Component\HttpFoundation\Request;

class AlerteFilterService
{
    public function __construct(
        private AlerteRepository $alerteRepository
    ) {
    }

    /**
     * Récupère les alertes filtrées selon les paramètres de la requête
     *
     * @param Request $request
     * @return array
     */
    public function getFilteredAlertes(Request $request): array
    {
        $typeAlerte = $request->query->get('type_alerte');
        $batimentId = $request->query->get('batiment');
        $salleId = $request->query->get('salle');
        $gravite = $request->query->get('gravite');
        $date = $request->query->get('date');
        $recherche = $request->query->get('recherche');

        $queryBuilder = $this->alerteRepository->createQueryBuilder('a')
            ->leftJoin('a.salle', 's')
            ->leftJoin('s.etage', 'e')
            ->leftJoin('e.batiment', 'b')
            ->addSelect('s', 'e', 'b');

        $this->applyFilters($queryBuilder, $typeAlerte, $batimentId, $salleId, $gravite, $date, $recherche);

        // Tri par criticité (Critique en premier) puis par date décroissante
        $queryBuilder->addOrderBy(
            "CASE WHEN a.criticite = 'Critique' THEN 1 WHEN a.criticite = 'Moyen' THEN 2 ELSE 3 END",
            'ASC'
        )->addOrderBy('a.dateCapture', 'DESC');

        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * Applique les filtres au QueryBuilder.
     *
     * @param mixed $queryBuilder Instance de QueryBuilder (Doctrine)
     * @param string|null $typeAlerte Type de capteur
     * @param string|null $batimentId ID du bâtiment
     * @param string|null $salleId ID de la salle
     * @param string|null $gravite Niveau de gravité
     * @param string|null $date Date de l'alerte
     * @param string|null $recherche Terme de recherche
     */
    private function applyFilters(
        $queryBuilder,
        ?string $typeAlerte,
        ?string $batimentId,
        ?string $salleId,
        ?string $gravite,
        ?string $date,
        ?string $recherche
    ): void {
        if ($typeAlerte && $typeAlerte !== '') {
            $queryBuilder->andWhere('a.nomCapteur = :typeAlerte')
                ->setParameter('typeAlerte', $typeAlerte);
        }

        if ($batimentId && $batimentId !== '') {
            $queryBuilder->andWhere('b.id = :batimentId')
                ->setParameter('batimentId', $batimentId);
        }

        if ($salleId && $salleId !== '') {
            $queryBuilder->andWhere('s.id = :salleId')
                ->setParameter('salleId', $salleId);
        }

        if ($gravite && $gravite !== '') {
            $queryBuilder->andWhere('a.criticite = :gravite')
                ->setParameter('gravite', $gravite);
        }

        if ($date && $date !== '') {
            $this->applyDateFilter($queryBuilder, $date);
        }

        if ($recherche && $recherche !== '') {
            $this->applySearchFilter($queryBuilder, $recherche);
        }
    }

    /**
     * Applique le filtre de date
     */
    private function applyDateFilter($queryBuilder, string $date): void
    {
        $dateObj = \DateTime::createFromFormat('Y-m-d', $date);
        if ($dateObj) {
            $dateDebut = $dateObj->format('Y-m-d 00:00:00');
            $dateFin = $dateObj->format('Y-m-d 23:59:59');
            $queryBuilder->andWhere('a.dateCapture BETWEEN :dateDebut AND :dateFin')
                ->setParameter('dateDebut', $dateDebut)
                ->setParameter('dateFin', $dateFin);
        }
    }

    /**
     * Applique le filtre de recherche sur le nom de la salle et le type d'alerte
     */
    private function applySearchFilter($queryBuilder, string $recherche): void
    {
        $searchTerm = '%' . strtolower($recherche) . '%';
        $queryBuilder->andWhere(
            $queryBuilder->expr()->orX(
                $queryBuilder->expr()->like('LOWER(s.nomSalle)', ':searchTerm'),
                $queryBuilder->expr()->like('LOWER(b.nom_batiment)', ':searchTerm'),
                $queryBuilder->expr()->like('LOWER(a.nomCapteur)', ':searchTerm'),
                $queryBuilder->expr()->like('LOWER(a.criticite)', ':searchTerm')
            )
        )->setParameter('searchTerm', $searchTerm);
    }

    /**
     * Extrait les filtres de la requête sous forme de tableau
     *
     * @param Request $request
     * @return array
     */
    public function extractFilters(Request $request): array
    {
        return [
            'type_alerte' => $request->query->get('type_alerte'),
            'batiment' => $request->query->get('batiment'),
            'salle' => $request->query->get('salle'),
            'gravite' => $request->query->get('gravite'),
            'date' => $request->query->get('date'),
            'recherche' => $request->query->get('recherche'),
        ];
    }
}
