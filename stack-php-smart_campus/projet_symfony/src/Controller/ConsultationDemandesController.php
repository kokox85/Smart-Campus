<?php

namespace App\Controller;

use App\Entity\Demande;
use App\Repository\DemandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ConsultationDemandesController extends AbstractController
{
    #[Route('/consultation-demandes', name: 'app_consultation_demandes')]
    public function index(Request $request, DemandeRepository $demandeRepository): Response
    {
        // Récupérer le filtre depuis la requête (par défaut "tout")
        $filtre = $request->query->get('filtre', 'tout');
        
        // Récupérer les demandes non archivées (statut != 'Terminé')
        $queryBuilder = $demandeRepository->createQueryBuilder('d')
            ->where('d.statut != :statut')
            ->setParameter('statut', 'Terminé')
            ->orderBy('d.dateDemande', 'ASC');
        
        // Appliquer le filtre si nécessaire
        if ($filtre === 'installation') {
            $queryBuilder->andWhere('d.typeDemande = :type')
                ->setParameter('type', 'installation');
        } elseif ($filtre === 'désinstallation') {
            $queryBuilder->andWhere('d.typeDemande = :type')
                ->setParameter('type', 'désinstallation');
        }
        
        $demandes = $queryBuilder->getQuery()->getResult();

        // Compter les demandes par type
        $nbDemandesInstallation = $demandeRepository->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.statut != :statut')
            ->andWhere('d.typeDemande = :type')
            ->setParameter('statut', 'Terminé')
            ->setParameter('type', 'installation')
            ->getQuery()
            ->getSingleScalarResult();

        $nbDemandesDesinstallation = $demandeRepository->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.statut != :statut')
            ->andWhere('d.typeDemande = :type')
            ->setParameter('statut', 'Terminé')
            ->setParameter('type', 'désinstallation')
            ->getQuery()
            ->getSingleScalarResult();

        return $this->render('consultation_demandes/index.html.twig', [
            'demandes' => $demandes,
            'filtre' => $filtre,
            'nbDemandesInstallation' => $nbDemandesInstallation,
            'nbDemandesDesinstallation' => $nbDemandesDesinstallation,
        ]);
    }

    #[Route('/consultation-demandes/archiver/{id}', name: 'app_archiver_demande', methods: ['POST'])]
    public function archiver(int $id, EntityManagerInterface $em): Response
    {
        $demande = $em->getRepository(Demande::class)->find($id);
        
        if (!$demande) {
            $this->addFlash('error', 'Demande introuvable.');
            return $this->redirectToRoute('app_consultation_demandes');
        }

        if ($demande->getTypeDemande() == 'installation') {
            // Marquer la demande comme terminée
            $demande->setStatut('Terminé');
            
            $sa = $demande->getSystemeAcquisition();
            $salle = $demande->getSalle();
            
            if ($sa && $salle) {
                // Mettre le SA comme Actif
                $sa->setStatut('Actif');
                
                // La relation est déjà gérée via systemesAcquisition (OneToMany)
                // Pas besoin de setSaId, la relation existe déjà via setSalle du SA
                
                $em->persist($sa);
            }
            
            $em->persist($demande);
            $em->flush();
            
            $this->addFlash('success', 'La demande d\'installation a été confirmée avec succès.');
        }
        elseif ($demande->getTypeDemande() == 'désinstallation') {
            // Marquer la demande comme terminée
            $demande->setStatut('Terminé');
            
            $sa = $demande->getSystemeAcquisition();
            $salle = $demande->getSalle();
            
            if ($sa && $salle) {
                // Mettre le SA comme Inactif
                $sa->setStatut('Inactif');
                
                // Pour détacher le SA de la salle
                $salle->removeSystemeAcquisition($sa);
                $sa->setSalle(null);
                
                $em->persist($sa);
                $em->persist($salle);
                
                // Chercher une demande d'installation en attente (sans SA assigné)
                $demandeEnAttente = $em->getRepository(Demande::class)
                    ->createQueryBuilder('d')
                    ->where('d.typeDemande = :type')
                    ->andWhere('d.statut = :statut')
                    ->andWhere('d.systemeAcquisition IS NULL')
                    ->setParameter('type', 'installation')
                    ->setParameter('statut', 'En cours')
                    ->orderBy('d.dateDemande', 'ASC')
                    ->setMaxResults(1)
                    ->getQuery()
                    ->getOneOrNullResult();
                
                if ($demandeEnAttente) {
                    // Assigner le SA libéré à la demande en attente
                    $demandeEnAttente->setSystemeAcquisition($sa);
                    $sa->setStatut('En test');
                    $sa->setSalle($demandeEnAttente->getSalle());
                    
                    $em->persist($demandeEnAttente);
                    $em->persist($sa);
                    
                    $this->addFlash('info', 'Le SA libéré a été automatiquement assigné à une demande d\'installation en attente.');
                }
            }
            
            $em->persist($demande);
            $em->flush();
            
            $this->addFlash('success', 'La demande de désinstallation a été confirmée avec succès.');
        }
        
        return $this->redirectToRoute('app_consultation_demandes');
    }
}
