<?php

namespace App\DataFixtures;

use App\Entity\Batiment;
use App\Entity\Etage;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Entity\Demande;
use App\Entity\Donnees;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    private array $sallesCreees = [];
    private array $systemesAcquisition = [];

    public function load(ObjectManager $manager): void
    {
        // ========================================
        // BÂTIMENT INFORMATIQUE (D)
        // ========================================
        $batimentInfo = new Batiment();
        $batimentInfo->setNomBatiment("Informatique");
        $batimentInfo->setNombreEtage(4); // RDC + 3 étages
        $batimentInfo->setNombreSalle(20);
        $batimentInfo->setAdresse("123 Avenue de l'Informatique");
        $batimentInfo->setVille("Paris");
        $batimentInfo->setCodePostal("75013");
        $manager->persist($batimentInfo);

        // RDC (étage 0) du bâtiment D
        $etageRDC = new Etage();
        $etageRDC->setNumeroEtage(0);
        $etageRDC->setNombreSalle(5);
        $etageRDC->setBatiment($batimentInfo);
        $manager->persist($etageRDC);

        $sallesRDC = [
            ['nom' => 'D001', 'fenetres' => 2, 'expo' => 'Nord'],
            ['nom' => 'D002', 'fenetres' => 3, 'expo' => 'Sud'],
            ['nom' => 'D003', 'fenetres' => 4, 'expo' => 'Est'],
            ['nom' => 'Salle Serveurs D', 'fenetres' => 0, 'expo' => 'Nord'],
            ['nom' => 'Salle Imprimante D', 'fenetres' => 1, 'expo' => 'Ouest'],
        ];

        foreach ($sallesRDC as $salleData) {
            $salle = new Salle();
            $salle->setNomSalle($salleData['nom']);
            $salle->setNombreFenetre($salleData['fenetres']);
            $salle->setExposition($salleData['expo']);
            $salle->setEtage($etageRDC);
            $manager->persist($salle);
            $this->sallesCreees[] = $salle;
        }

        // Créer les 3 étages du bâtiment D
        for ($etageNum = 1; $etageNum <= 3; $etageNum++) {
            $etage = new Etage();
            $etage->setNumeroEtage($etageNum);
            $etage->setNombreSalle(5);
            $etage->setBatiment($batimentInfo);
            $manager->persist($etage);

            $expositions = ['Nord', 'Sud', 'Est', 'Ouest', 'Sud'];
            for ($salleNum = 1; $salleNum <= 5; $salleNum++) {
                $salle = new Salle();
                $salle->setNomSalle("D{$etageNum}0{$salleNum}");
                $salle->setNombreFenetre(rand(2, 8));
                $salle->setExposition($expositions[$salleNum - 1]);
                $salle->setEtage($etage);
                $manager->persist($salle);
                $this->sallesCreees[] = $salle;
            }
        }

        // ========================================
        // BÂTIMENT RÉSEAUX ET TÉLÉCOM (RT)
        // ========================================
        $batimentRT = new Batiment();
        $batimentRT->setNomBatiment("Réseaux et Télécom");
        $batimentRT->setNombreEtage(4); // RDC + 3 étages
        $batimentRT->setNombreSalle(20);
        $batimentRT->setAdresse("456 Rue des Télécommunications");
        $batimentRT->setVille("Paris");
        $batimentRT->setCodePostal("75014");
        $manager->persist($batimentRT);

        // RDC (étage 0) du bâtiment RT
        $etageRDCRT = new Etage();
        $etageRDCRT->setNumeroEtage(0);
        $etageRDCRT->setNombreSalle(5);
        $etageRDCRT->setBatiment($batimentRT);
        $manager->persist($etageRDCRT);

        $sallesRDCRT = [
            ['nom' => 'C001', 'fenetres' => 2, 'expo' => 'Nord'],
            ['nom' => 'C002', 'fenetres' => 3, 'expo' => 'Sud'],
            ['nom' => 'C003', 'fenetres' => 5, 'expo' => 'Est'],
            ['nom' => 'Salle Serveurs C', 'fenetres' => 0, 'expo' => 'Nord'],
            ['nom' => 'C004', 'fenetres' => 2, 'expo' => 'Ouest'],
        ];

        foreach ($sallesRDCRT as $salleData) {
            $salle = new Salle();
            $salle->setNomSalle($salleData['nom']);
            $salle->setNombreFenetre($salleData['fenetres']);
            $salle->setExposition($salleData['expo']);
            $salle->setEtage($etageRDCRT);
            $manager->persist($salle);
            $this->sallesCreees[] = $salle;
        }

        // Créer les 3 étages du bâtiment RT
        for ($etageNum = 1; $etageNum <= 3; $etageNum++) {
            $etage = new Etage();
            $etage->setNumeroEtage($etageNum);
            $etage->setNombreSalle(5);
            $etage->setBatiment($batimentRT);
            $manager->persist($etage);

            $expositions = ['Nord', 'Sud', 'Est', 'Ouest', 'Nord'];
            for ($salleNum = 1; $salleNum <= 5; $salleNum++) {
                $salle = new Salle();
                $salle->setNomSalle("C{$etageNum}0{$salleNum}");
                $salle->setNombreFenetre(rand(2, 10));
                $salle->setExposition($expositions[$salleNum - 1]);
                $salle->setEtage($etage);
                $manager->persist($salle);
                $this->sallesCreees[] = $salle;
            }
        }

        // ========================================
        // CRÉER DES SYSTÈMES D'ACQUISITION
        // ========================================

        // ====== SA "Inactif" (stock disponible, pas dans une salle) ======
        $saInactif1 = new SystemeAcquisition();
        $saInactif1->setStatut('Inactif');
        $saInactif1->setDateCreation(new \DateTime('-1 year'));
        $saInactif1->setStatutMaintenance('Fonctionnel');
        $manager->persist($saInactif1);
        $this->systemesAcquisition[] = $saInactif1;

        $saInactif2 = new SystemeAcquisition();
        $saInactif2->setStatut('Inactif');
        $saInactif2->setDateCreation(new \DateTime('-6 months'));
        $saInactif2->setStatutMaintenance('A réparer');
        $manager->persist($saInactif2);
        $this->systemesAcquisition[] = $saInactif2;

        $saInactif3 = new SystemeAcquisition();
        $saInactif3->setStatut('Inactif');
        $saInactif3->setDateCreation(new \DateTime('-3 years'));
        $saInactif3->setStatutMaintenance('Obsolète');
        $manager->persist($saInactif3);
        $this->systemesAcquisition[] = $saInactif3;

        $saInactif4 = new SystemeAcquisition();
        $saInactif4->setStatut('Inactif');
        $saInactif4->setDateCreation(new \DateTime('-2 years'));
        $saInactif4->setStatutMaintenance('Hors service');
        $manager->persist($saInactif4);
        $this->systemesAcquisition[] = $saInactif4;

        // ====== SA "Installer" (demande d'installation en cours, dans une salle) ======
        $saInstaller1 = new SystemeAcquisition();
        $saInstaller1->setStatut('Installer');
        $saInstaller1->setDateCreation(new \DateTime('-2 weeks'));
        $saInstaller1->setStatutMaintenance('Fonctionnel');
        $saInstaller1->setSalle($this->sallesCreees[5]); // D101
        $manager->persist($saInstaller1);
        $this->systemesAcquisition[] = $saInstaller1;

        $saInstaller2 = new SystemeAcquisition();
        $saInstaller2->setStatut('Installer');
        $saInstaller2->setDateCreation(new \DateTime('-1 month'));
        $saInstaller2->setStatutMaintenance('Fonctionnel');
        $saInstaller2->setSalle($this->sallesCreees[6]); // D102
        $manager->persist($saInstaller2);
        $this->systemesAcquisition[] = $saInstaller2;

        // ====== SA "Actif" (installés et fonctionnels dans des salles) ======
        $saActif1 = new SystemeAcquisition();
        $saActif1->setStatut('Actif');
        $saActif1->setDateCreation(new \DateTime('-8 months'));
        $saActif1->setStatutMaintenance('Fonctionnel');
        $saActif1->setSalle($this->sallesCreees[0]); // D001
        $manager->persist($saActif1);
        $this->systemesAcquisition[] = $saActif1;

        $saActif2 = new SystemeAcquisition();
        $saActif2->setStatut('Actif');
        $saActif2->setDateCreation(new \DateTime('-5 months'));
        $saActif2->setStatutMaintenance('Fonctionnel');
        $saActif2->setSalle($this->sallesCreees[1]); // D002
        $manager->persist($saActif2);
        $this->systemesAcquisition[] = $saActif2;

        $saActif3 = new SystemeAcquisition();
        $saActif3->setStatut('Actif');
        $saActif3->setDateCreation(new \DateTime('-2 months'));
        $saActif3->setStatutMaintenance('Fonctionnel');
        $saActif3->setSalle($this->sallesCreees[2]); // D003
        $manager->persist($saActif3);
        $this->systemesAcquisition[] = $saActif3;

        $saActif4 = new SystemeAcquisition();
        $saActif4->setStatut('Actif');
        $saActif4->setDateCreation(new \DateTime('-7 months'));
        $saActif4->setStatutMaintenance('Fonctionnel');
        $saActif4->setSalle($this->sallesCreees[25]); // C101
        $manager->persist($saActif4);
        $this->systemesAcquisition[] = $saActif4;

        // ====== SA "Désinstaller" (demande de désinstallation en cours, encore dans la salle) ======
        $saDesinstaller1 = new SystemeAcquisition();
        $saDesinstaller1->setStatut('Désinstaller');
        $saDesinstaller1->setDateCreation(new \DateTime('-4 months'));
        $saDesinstaller1->setStatutMaintenance('Fonctionnel');
        $saDesinstaller1->setSalle($this->sallesCreees[10]); // D201
        $manager->persist($saDesinstaller1);
        $this->systemesAcquisition[] = $saDesinstaller1;

        $saDesinstaller2 = new SystemeAcquisition();
        $saDesinstaller2->setStatut('Désinstaller');
        $saDesinstaller2->setDateCreation(new \DateTime('-1 year'));
        $saDesinstaller2->setStatutMaintenance('Fonctionnel');
        $saDesinstaller2->setSalle($this->sallesCreees[11]); // D202
        $manager->persist($saDesinstaller2);
        $this->systemesAcquisition[] = $saDesinstaller2;

        // ====== SA "Test" (installés dans des salles, en phase de test) ======
        $saTest1 = new SystemeAcquisition();
        $saTest1->setStatut('Test');
        $saTest1->setDateCreation(new \DateTime('-3 weeks'));
        $saTest1->setStatutMaintenance('Défaillant');
        $saTest1->setSalle($this->sallesCreees[15]); // D301
        $manager->persist($saTest1);
        $this->systemesAcquisition[] = $saTest1;

        $saTest2 = new SystemeAcquisition();
        $saTest2->setStatut('Test');
        $saTest2->setDateCreation(new \DateTime('-1 week'));
        $saTest2->setStatutMaintenance('Défaillant');
        $saTest2->setSalle($this->sallesCreees[20]); // C001
        $manager->persist($saTest2);
        $this->systemesAcquisition[] = $saTest2;

        $saInactifRT = new SystemeAcquisition();
        $saInactifRT->setStatut('Inactif');
        $saInactifRT->setDateCreation(new \DateTime('-5 years'));
        $saInactifRT->setStatutMaintenance('Hors service');
        $manager->persist($saInactifRT);
        $this->systemesAcquisition[] = $saInactifRT;

        // ========================================
        // CRÉER DES DEMANDES (cohérentes avec les statuts SA)
        // ========================================
        
        // ====== Demandes d'INSTALLATION ======
        // Chaque SA "Installer" DOIT avoir une demande d'installation
        
        // Pour saInstaller1 - Demande en cours
        $demandeInstall1 = new Demande();
        $demandeInstall1->setTypeDemande('installation');
        $demandeInstall1->setDateDemande(new \DateTime('-2 weeks'));
        $demandeInstall1->setStatut('En cours');
        $demandeInstall1->setSalle($saInstaller1->getSalle());
        $demandeInstall1->setSystemeAcquisition($saInstaller1);
        $manager->persist($demandeInstall1);

        // Pour saInstaller2 - Demande validée (en attente de confirmation technicien)
        $demandeInstall2 = new Demande();
        $demandeInstall2->setTypeDemande('installation');
        $demandeInstall2->setDateDemande(new \DateTime('-1 month'));
        $demandeInstall2->setStatut('Validée');
        $demandeInstall2->setSalle($saInstaller2->getSalle());
        $demandeInstall2->setSystemeAcquisition($saInstaller2);
        $manager->persist($demandeInstall2);

        // ====== Demandes de DÉSINSTALLATION ======
        // Chaque SA "Désinstaller" DOIT avoir une demande de désinstallation
        
        // Pour saDesinstaller1 - Demande en cours
        $demandeDesinstall1 = new Demande();
        $demandeDesinstall1->setTypeDemande('désinstallation');
        $demandeDesinstall1->setDateDemande(new \DateTime('-1 week'));
        $demandeDesinstall1->setStatut('En cours');
        $demandeDesinstall1->setSalle($saDesinstaller1->getSalle());
        $demandeDesinstall1->setSystemeAcquisition($saDesinstaller1);
        $manager->persist($demandeDesinstall1);

        // Pour saDesinstaller2 - Demande validée (en attente de confirmation technicien)
        $demandeDesinstall2 = new Demande();
        $demandeDesinstall2->setTypeDemande('désinstallation');
        $demandeDesinstall2->setDateDemande(new \DateTime('-2 weeks'));
        $demandeDesinstall2->setStatut('Validée');
        $demandeDesinstall2->setSalle($saDesinstaller2->getSalle());
        $demandeDesinstall2->setSystemeAcquisition($saDesinstaller2);
        $manager->persist($demandeDesinstall2);

        $manager->flush();
    }
}