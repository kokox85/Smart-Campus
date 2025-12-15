<?php

namespace App\Controller\SalleController;

use App\Entity\Demande;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Repository\SalleRepository;
use App\Repository\SystemeAcquisitionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InfoSalleController extends AbstractController
{
    #[Route('/info-salle/{nomSalle}', name: 'app_info_salle', methods: ['GET', 'POST'])]
    public function index(
        string $nomSalle,
        SalleRepository $salleRepository,
        SystemeAcquisitionRepository $systemeAcquisitionRepository,
        Request $request,
        EntityManagerInterface $manager
    ): Response
    {
        // Récupération de la salle
        $salle = $salleRepository->findOneBy(['nomSalle' => $nomSalle]);

        if (!$salle) {
            throw $this->createNotFoundException('La salle "' . $nomSalle . '" n\'existe pas !');
        }

        // Récupérer toutes les demandes en cours pour cette salle
        $demandeInstallationEnCours = null;
        $demandeDesinstallationEnCours = null;
        $demandeEnCours = null; // Pour la compatibilité avec l'annulation
        
        foreach ($salle->getDemandes() as $demande) {
            if ($demande->getStatut() === 'En cours') {
                if ($demande->getTypeDemande() === 'installation') {
                    $demandeInstallationEnCours = $demande;
                } elseif ($demande->getTypeDemande() === 'désinstallation') {
                    $demandeDesinstallationEnCours = $demande;
                }
                // Pour l'annulation, on garde la première demande trouvée
                if (!$demandeEnCours) {
                    $demandeEnCours = $demande;
                }
            }
        }

        // Traitement des actions POST
        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');

            // Supprimer la salle
            if ($action === 'supprimer') {
                // Vérifier qu'il n'y a pas de demande en cours
                if ($demandeEnCours) {
                    $this->addFlash('error', 'Impossible de supprimer la salle : une demande est en cours.');
                    return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
                }
                
                // Vérifier qu'aucun SA actif n'est installé
                $hasActiveSA = false;
                foreach ($salle->getSystemesAcquisition() as $sa) {
                    if ($sa->getStatut() === 'Actif') {
                        $hasActiveSA = true;
                        break;
                    }
                }
                
                if ($hasActiveSA) {
                    $this->addFlash('error', 'Impossible de supprimer la salle : un système d\'acquisition est installé.');
                    return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
                }
                
                // Supprimer toutes les demandes liées à cette salle
                $demandeRepository = $manager->getRepository(Demande::class);
                $toutes_les_demandes = $demandeRepository->findBy(['salle' => $salle]);
                foreach ($toutes_les_demandes as $demande) {
                    $manager->remove($demande);
                }
                $manager->flush(); // Flush pour supprimer d'abord les demandes
                
                // Supprimer la salle
                $manager->remove($salle);
                $manager->flush(); // Flush pour supprimer la salle
                
                return $this->redirectToRoute('app_selectionner_salle');
            }

            // Annuler une demande en cours
            if ($action === 'annuler' && $demandeEnCours) {
                // Si c'est une demande d'installation qui est annulée, remettre le SA en Inactif
                if ($demandeEnCours->getTypeDemande() === 'installation') {
                    $sa = $demandeEnCours->getSystemeAcquisition();
                    if ($sa) {
                        $sa->setStatut('Inactif');
                        $manager->persist($sa);
                    }
                }
                
                $manager->remove($demandeEnCours);
                $manager->flush();
                
                $this->addFlash('success', 'Demande annulée avec succès.');
                return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
            }

            // Créer une demande d'installation
            if ($action === 'installer') {
                // Vérifier s'il y a déjà une demande d'installation en cours
                if ($demandeInstallationEnCours) {
                    $this->addFlash('error', 'Une demande d\'installation est déjà en cours pour cette salle.');
                    return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
                }
                // Vérifier qu'aucun SA actif n'est déjà installé
                $hasActiveSA = false;
                foreach ($salle->getSystemesAcquisition() as $sa) {
                    if ($sa->getStatut() === 'Actif') {
                        $hasActiveSA = true;
                        break;
                    }
                }
                
                if ($hasActiveSA) {
                    $this->addFlash('error', 'Un système d\'acquisition est déjà installé dans cette salle.');
                    return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
                }

                // Chercher un SA inactif disponible ET en état fonctionnel
                $saInactif = $systemeAcquisitionRepository->findOneBy([
                    'statut' => 'Inactif',
                    'statut_maintenance' => 'fonctionnel'
                ]);
                
                if (!$saInactif) {
                    // Vérifier s'il y a des demandes de désinstallation en cours (SA bientôt disponibles)
                    $demandeRepository = $manager->getRepository(Demande::class);
                    $demandesDesinstallation = $demandeRepository->createQueryBuilder('d')
                        ->where('d.typeDemande = :type')
                        ->andWhere('d.statut = :statut')
                        ->setParameter('type', 'désinstallation')
                        ->setParameter('statut', 'En cours')
                        ->getQuery()
                        ->getResult();
                    
                    if (empty($demandesDesinstallation)) {
                        $this->addFlash('error', 'Aucun système d\'acquisition disponible et aucune désinstallation en cours.');
                        return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
                    }
                    
                    // Créer une demande en attente (sans SA assigné pour le moment)
                    $demande = new Demande();
                    $demande->setTypeDemande('installation');
                    $demande->setDateDemande(new \DateTime());
                    $demande->setStatut('En cours');
                    $demande->setSalle($salle);
                    // Le SA sera assigné plus tard quand une désinstallation sera validée
                    
                    $manager->persist($demande);
                    $manager->flush();
                    
                    $this->addFlash('success', 'Demande d\'installation créée avec succès (en attente d\'un SA disponible).');
                    return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
                }

                $demande = new Demande();
                $demande->setTypeDemande('installation');
                $demande->setDateDemande(new \DateTime());
                $demande->setStatut('En cours');
                $demande->setSalle($salle);
                $demande->setSystemeAcquisition($saInactif);

                // Associer le SA à la salle dès qu'une demande est créée
                $saInactif->setSalle($salle);
                $saInactif->setStatut('En test'); // Passer en statut "En test" au lieu de "Actif"
                $manager->persist($saInactif);

                $manager->persist($demande);
                $manager->flush();

                $this->addFlash('success', 'Demande d\'installation créée avec succès.');
                return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
            }

            // Créer une demande de désinstallation
            if ($action === 'desinstaller') {
                // Vérifier s'il y a déjà une demande de désinstallation en cours
                if ($demandeDesinstallationEnCours) {
                    $this->addFlash('error', 'Une demande de désinstallation est déjà en cours pour cette salle.');
                    return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
                }
                
                // Chercher un SA actif dans cette salle
                $saInstalle = null;
                foreach ($salle->getSystemesAcquisition() as $sa) {
                    if ($sa->getStatut() === 'Actif') {
                        $saInstalle = $sa;
                        break;
                    }
                }
                
                if ($saInstalle === null) {
                    $this->addFlash('error', 'Aucun système d\'acquisition n\'est installé dans cette salle.');
                    return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
                }

                $demande = new Demande();
                $demande->setTypeDemande('désinstallation');
                $demande->setDateDemande(new \DateTime());
                $demande->setStatut('En cours');
                $demande->setSalle($salle);
                $demande->setSystemeAcquisition($saInstalle);

                $manager->persist($demande);
                $manager->flush();

                $this->addFlash('success', 'Demande de désinstallation créée avec succès.');
                return $this->redirectToRoute('app_info_salle', ['nomSalle' => $nomSalle]);
            }
        }

        // Déterminer si un SA est installé (statut Actif)
        $saInstalle = null;
        $hasAnySA = false; // Nouveau: vérifier si la salle a un SA (quel que soit le statut)
        foreach ($salle->getSystemesAcquisition() as $sa) {
            $hasAnySA = true; // La salle a au moins un SA
            if ($sa->getStatut() === 'Actif') {
                $saInstalle = $sa;
                break;
            }
        }

        // Compter le nombre de SA disponibles (statut "Inactif" ET en état fonctionnel)
        $nbSaDisponibles = $systemeAcquisitionRepository->count([
            'statut' => 'Inactif',
            'statut_maintenance' => 'fonctionnel'
        ]);
        
        // Compter le nombre de SA qui seront bientôt disponibles (demandes de désinstallation en cours)
        $demandeRepository = $manager->getRepository(Demande::class);
        $nbSaBientotDisponibles = $demandeRepository->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.typeDemande = :type')
            ->andWhere('d.statut = :statut')
            ->setParameter('type', 'désinstallation')
            ->setParameter('statut', 'En cours')
            ->getQuery()
            ->getSingleScalarResult();

        return $this->render('info_salle/index.html.twig', [
            'controller_name' => 'InfoSalleController',
            'salle' => $salle,
            'demandeEnCours' => $demandeEnCours,
            'demandeInstallationEnCours' => $demandeInstallationEnCours,
            'demandeDesinstallationEnCours' => $demandeDesinstallationEnCours,
            'saInstalle' => $saInstalle,
            'hasAnySA' => $hasAnySA,
            'nbSaDisponibles' => $nbSaDisponibles,
            'nbSaBientotDisponibles' => $nbSaBientotDisponibles,
        ]);
    }
}
