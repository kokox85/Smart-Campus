<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Repository\SystemeAcquisitionRepository;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AccueilController extends AbstractController
{
    #[Route('/accueil', name: 'app_accueil')]
    public function index(): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            return $this->redirectToRoute('app_page_de_liens');
        }

        // Redirection selon le rôle
        if (in_array('ROLE_TECHNICIEN', $user->getRoles())) {
            return $this->redirectToRoute('app_accueil_technicien');
        }
        
        if (in_array('ROLE_CM', $user->getRoles())) {
            return $this->redirectToRoute('app_accueil_cm');
        }

        // Par défaut, rediriger vers la page d'accueil publique
        return $this->redirectToRoute('app_page_de_liens');
    }

    #[Route('/accueil-technicien', name: 'app_accueil_technicien')]
    public function technicien(EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_TECHNICIEN');

        // Récupérer le nombre de demandes en attente
        $demandesEnAttente = $em->getRepository(\App\Entity\Demande::class)
            ->count(['statut' => 'En cours']);

        // Récupérer les 3 demandes les plus anciennes
        $demandesAnciennes = $em->getRepository(\App\Entity\Demande::class)
            ->createQueryBuilder('d')
            ->where('d.statut = :statut')
            ->setParameter('statut', 'En cours')
            ->orderBy('d.dateDemande', 'ASC')
            ->setMaxResults(3)
            ->getQuery()
            ->getResult();

        // Récapitulatif SA - nombre de SA installés (opérationnels ou hors service)
        $qb = $em->createQueryBuilder();
        $saInstalle = $qb->select('COUNT(sa.id)')
            ->from(\App\Entity\SystemeAcquisition::class, 'sa')
            ->where('sa.etat IN (:etats)')
            ->setParameter('etats', ['installé-opérationnel', 'installé-hs'])
            ->getQuery()
            ->getSingleScalarResult();
        
        // Nombre de SA en stock (disponibles ou hors service)
        $qb2 = $em->createQueryBuilder();
        $saStock = $qb2->select('COUNT(sa.id)')
            ->from(\App\Entity\SystemeAcquisition::class, 'sa')
            ->where('sa.etat IN (:etats)')
            ->setParameter('etats', ['stock-disponible', 'stock-hs'])
            ->getQuery()
            ->getSingleScalarResult();
        
        // Nombre de SA nécessitant une intervention (à installer, à désinstaller, à réparer)
        $qb3 = $em->createQueryBuilder();
        $saIntervention = $qb3->select('COUNT(sa.id)')
            ->from(\App\Entity\SystemeAcquisition::class, 'sa')
            ->where('sa.etat IN (:etats)')
            ->setParameter('etats', ['à-installer', 'à-désinstaller', 'à-réparer'])
            ->getQuery()
            ->getSingleScalarResult();

        return $this->render('accueil/technicien.html.twig', [
            'demandesEnAttente' => $demandesEnAttente,
            'demandesAnciennes' => $demandesAnciennes,
            'saInstalle' => $saInstalle,
            'saStock' => $saStock,
            'saIntervention' => $saIntervention,
        ]);
    }

    #[Route('/accueil-cm', name: 'app_accueil_cm')]
    public function cm(SystemeAcquisitionRepository $systemeAcquisitionRepository, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CM');

        $nbSaDisponibles = $systemeAcquisitionRepository->count([
            'etat' => 'stock-disponible'
        ]);

        // Nombre de SA en installation (état "à-installer")
        $nbSaInstallation = $systemeAcquisitionRepository->count([
            'etat' => 'à-installer'
        ]);

        // Nombre de SA en désinstallation (état "à-désinstaller")
        $nbSaDesinstallation = $systemeAcquisitionRepository->count([
            'etat' => 'à-désinstaller'
        ]);

        // Nombre total de demandes (installations + désinstallations)
        $nbDemandesTotal = $nbSaInstallation + $nbSaDesinstallation;

        // Récupérer les 3 alertes les plus récentes
        $alertes = $em->getRepository(\App\Entity\Alerte::class)
            ->createQueryBuilder('a')
            ->join('a.donnee', 'd')
            ->orderBy('d.dateCapture', 'DESC')
            ->setMaxResults(3)
            ->getQuery()
            ->getResult();

        return $this->render('accueil/cm.html.twig', [
            'nbSaDisponibles' => $nbSaDisponibles,
            'nbDemandesTotal' => $nbDemandesTotal,
            'nbSaInstallation' => $nbSaInstallation,
            'nbSaDesinstallation' => $nbSaDesinstallation,
            'alertes' => $alertes,
        ]);
    }
}
