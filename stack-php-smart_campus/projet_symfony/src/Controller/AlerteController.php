<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\AlerteRepository;
use App\Repository\BatimentRepository;
use App\Repository\SalleRepository;

final class AlerteController extends AbstractController
{
    #[Route('/alerte', name: 'app_alerte')]
    public function index(
        Request $request,
        AlerteRepository $alerteRepository,
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository
    ): Response
    {
        // Récupérer les paramètres de filtrage
        $typeAlerte = $request->query->get('type_alerte');
        $batimentId = $request->query->get('batiment');
        $salleId = $request->query->get('salle');
        $gravite = $request->query->get('gravite');
        $date = $request->query->get('date');

        // Construire la requête avec les filtres
        $queryBuilder = $alerteRepository->createQueryBuilder('a')
            ->leftJoin('a.donnee', 'd')
            ->leftJoin('a.salle', 's')
            ->leftJoin('s.etage', 'e')
            ->leftJoin('e.batiment', 'b')
            ->addSelect('d', 's', 'e', 'b');

        //Filtre par type d'alerte (temp, co2, hum)
        if ($typeAlerte && $typeAlerte !== '') {
            $queryBuilder->andWhere('d.nom = :typeAlerte')
                ->setParameter('typeAlerte', $typeAlerte);
        }

        //Filtre par bâtiment
        if ($batimentId && $batimentId !== '') {
            $queryBuilder->andWhere('b.id = :batimentId')
                ->setParameter('batimentId', $batimentId);
        }

        //Filtre par salle
        if ($salleId && $salleId !== '') {
            $queryBuilder->andWhere('s.id = :salleId')
                ->setParameter('salleId', $salleId);
        }

        //Filtre par gravité
        if ($gravite && $gravite !== '') {
            $queryBuilder->andWhere('a.criticite = :gravite')
                ->setParameter('gravite', $gravite);
        }

        //Filtre par date
        if ($date && $date !== '') {
            $dateObj = \DateTime::createFromFormat('Y-m-d', $date);
            if ($dateObj) {
                $dateDebut = $dateObj->format('Y-m-d 00:00:00');
                $dateFin = $dateObj->format('Y-m-d 23:59:59');
                $queryBuilder->andWhere('d.dateCapture BETWEEN :dateDebut AND :dateFin')
                    ->setParameter('dateDebut', $dateDebut)
                    ->setParameter('dateFin', $dateFin);
            }
        }

        $alertes = $queryBuilder->getQuery()->getResult();
        $alerteNb = count($alertes);

        // Récupérer tous les bâtiments et salles
        $batiments = $batimentRepository->findAll();
        $salles = $salleRepository->findAll();

        return $this->render('alerte/index.html.twig', [
            'controller_name' => 'AlerteController',
            'alertes' => $alertes,
            'alerteNb' => $alerteNb,
            'batiments' => $batiments,
            'salles' => $salles,
            'filtres' => [
                'type_alerte' => $typeAlerte,
                'batiment' => $batimentId,
                'salle' => $salleId,
                'gravite' => $gravite,
                'date' => $date,
            ]
        ]);
    }

    #[Route('/alerte-usager', name: 'app_alerte_user')]
    public function alerteUser(
        Request $request,
        AlerteRepository $alerteRepository,
        BatimentRepository $batimentRepository,
        SalleRepository $salleRepository
    ): Response
    {
        // Récupérer les paramètres de filtrage
        $typeAlerte = $request->query->get('type_alerte');
        $batimentId = $request->query->get('batiment');
        $salleId = $request->query->get('salle');
        $gravite = $request->query->get('gravite');
        $date = $request->query->get('date');

        // Construire la requête avec les filtres
        $queryBuilder = $alerteRepository->createQueryBuilder('a')
            ->leftJoin('a.donnee', 'd')
            ->leftJoin('a.salle', 's')
            ->leftJoin('s.etage', 'e')
            ->leftJoin('e.batiment', 'b')
            ->addSelect('d', 's', 'e', 'b');

        //Filtre par type d'alerte (temp, co2, hum)
        if ($typeAlerte && $typeAlerte !== '') {
            $queryBuilder->andWhere('d.nom = :typeAlerte')
                ->setParameter('typeAlerte', $typeAlerte);
        }

        //Filtre par bâtiment
        if ($batimentId && $batimentId !== '') {
            $queryBuilder->andWhere('b.id = :batimentId')
                ->setParameter('batimentId', $batimentId);
        }

        //Filtre par salle
        if ($salleId && $salleId !== '') {
            $queryBuilder->andWhere('s.id = :salleId')
                ->setParameter('salleId', $salleId);
        }

        //Filtre par gravité
        if ($gravite && $gravite !== '') {
            $queryBuilder->andWhere('a.criticite = :gravite')
                ->setParameter('gravite', $gravite);
        }

        //Filtre par date
        if ($date && $date !== '') {
            $dateObj = \DateTime::createFromFormat('Y-m-d', $date);
            if ($dateObj) {
                $dateDebut = $dateObj->format('Y-m-d 00:00:00');
                $dateFin = $dateObj->format('Y-m-d 23:59:59');
                $queryBuilder->andWhere('d.dateCapture BETWEEN :dateDebut AND :dateFin')
                    ->setParameter('dateDebut', $dateDebut)
                    ->setParameter('dateFin', $dateFin);
            }
        }

        $alertes = $queryBuilder->getQuery()->getResult();
        $alerteNb = count($alertes);

        // Récupérer tous les bâtiments et salles
        $batiments = $batimentRepository->findAll();
        $salles = $salleRepository->findAll();

        return $this->render('alerte_user/index.html.twig', [
            'controller_name' => 'AlerteController',
            'alertes' => $alertes,
            'alerteNb' => $alerteNb,
            'batiments' => $batiments,
            'salles' => $salles,
            'filtres' => [
                'type_alerte' => $typeAlerte,
                'batiment' => $batimentId,
                'salle' => $salleId,
                'gravite' => $gravite,
                'date' => $date,
            ]
        ]);
    }
}
