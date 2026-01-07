<?php

namespace App\DataFixtures;

use App\Entity\Batiment;
use App\Entity\Etage;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Entity\Demande;
use App\Entity\Donnees;
use App\Entity\User;
use App\Entity\Alerte;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private array $sallesCreees = [];
    private array $systemesAcquisition = [];
    
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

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

        // Créer le 1er étage du bâtiment D avec la salle Secrétariat
        $etage1 = new Etage();
        $etage1->setNumeroEtage(1);
        $etage1->setNombreSalle(6); // 5 salles normales + Secrétariat
        $etage1->setBatiment($batimentInfo);
        $manager->persist($etage1);

        // Créer la salle Secrétariat au 1er étage
        $salleSecretariat = new Salle();
        $salleSecretariat->setNomSalle('Secretariat');
        $salleSecretariat->setNombreFenetre(2);
        $salleSecretariat->setExposition('Nord');
        $salleSecretariat->setEtage($etage1);
        $manager->persist($salleSecretariat);
        $this->sallesCreees[] = $salleSecretariat;

        // Créer les 5 salles normales de l'étage 1
        $expositions = ['Nord', 'Sud', 'Est', 'Ouest', 'Sud'];
        for ($salleNum = 1; $salleNum <= 5; $salleNum++) {
            $salle = new Salle();
            $salle->setNomSalle("D10{$salleNum}");
            $salle->setNombreFenetre(rand(2, 8));
            $salle->setExposition($expositions[$salleNum - 1]);
            $salle->setEtage($etage1);
            $manager->persist($salle);
            $this->sallesCreees[] = $salle;
        }

        // Créer les étages 2 et 3 du bâtiment D
        for ($etageNum = 2; $etageNum <= 3; $etageNum++) {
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

        // ====== SA en stock disponible (pas dans une salle) ======
        $saInactif1 = new SystemeAcquisition();
        $saInactif1->setEtat('stock-disponible');
        $saInactif1->setDateCreation(new \DateTime('-1 year'));
        $manager->persist($saInactif1);
        $this->systemesAcquisition[] = $saInactif1;

        $saInactif2 = new SystemeAcquisition();
        $saInactif2->setEtat('à-réparer');
        $saInactif2->setDateCreation(new \DateTime('-6 months'));
        $manager->persist($saInactif2);
        $this->systemesAcquisition[] = $saInactif2;

        $saInactif3 = new SystemeAcquisition();
        $saInactif3->setEtat('stock-hs');
        $saInactif3->setDateCreation(new \DateTime('-3 years'));
        $manager->persist($saInactif3);
        $this->systemesAcquisition[] = $saInactif3;

        $saInactif4 = new SystemeAcquisition();
        $saInactif4->setEtat('stock-hs');
        $saInactif4->setDateCreation(new \DateTime('-2 years'));
        $manager->persist($saInactif4);
        $this->systemesAcquisition[] = $saInactif4;

        // ====== SA à installer (demande d'installation en cours, dans une salle) ======
        $saInstaller1 = new SystemeAcquisition();
        $saInstaller1->setEtat('à-installer');
        $saInstaller1->setDateCreation(new \DateTime('-2 weeks'));
        $saInstaller1->setSalle($this->sallesCreees[5]); // D101
        $manager->persist($saInstaller1);
        $this->systemesAcquisition[] = $saInstaller1;

        $saInstaller2 = new SystemeAcquisition();
        $saInstaller2->setEtat('à-installer');
        $saInstaller2->setDateCreation(new \DateTime('-1 month'));
        $saInstaller2->setSalle($this->sallesCreees[6]); // D102
        $manager->persist($saInstaller2);
        $this->systemesAcquisition[] = $saInstaller2;

        // ====== SA installés et fonctionnels dans des salles ======
        $saActif1 = new SystemeAcquisition();
        $saActif1->setEtat('installé-opérationnel');
        $saActif1->setDateCreation(new \DateTime('-8 months'));
        $saActif1->setSalle($this->sallesCreees[0]); // D001
        $manager->persist($saActif1);
        $this->systemesAcquisition[] = $saActif1;

        $saActif2 = new SystemeAcquisition();
        $saActif2->setEtat('installé-opérationnel');
        $saActif2->setDateCreation(new \DateTime('-5 months'));
        $saActif2->setSalle($this->sallesCreees[1]); // D002
        $manager->persist($saActif2);
        $this->systemesAcquisition[] = $saActif2;

        $saActif3 = new SystemeAcquisition();
        $saActif3->setEtat('installé-opérationnel');
        $saActif3->setDateCreation(new \DateTime('-2 months'));
        $saActif3->setSalle($this->sallesCreees[2]); // D003
        $manager->persist($saActif3);
        $this->systemesAcquisition[] = $saActif3;

        $saActif4 = new SystemeAcquisition();
        $saActif4->setEtat('installé-opérationnel');
        $saActif4->setDateCreation(new \DateTime('-7 months'));
        $saActif4->setSalle($this->sallesCreees[25]); // C101
        $manager->persist($saActif4);
        $this->systemesAcquisition[] = $saActif4;

        // ====== SA à désinstaller (demande de désinstallation en cours, encore dans la salle) ======
        $saDesinstaller1 = new SystemeAcquisition();
        $saDesinstaller1->setEtat('à-désinstaller');
        $saDesinstaller1->setDateCreation(new \DateTime('-4 mois'));
        $saDesinstaller1->setSalle($this->sallesCreees[10]); // D201
        $manager->persist($saDesinstaller1);
        $this->systemesAcquisition[] = $saDesinstaller1;

        $saDesinstaller2 = new SystemeAcquisition();
        $saDesinstaller2->setEtat('à-désinstaller');
        $saDesinstaller2->setDateCreation(new \DateTime('-1 year'));
        $saDesinstaller2->setSalle($this->sallesCreees[11]); // D202
        $manager->persist($saDesinstaller2);
        $this->systemesAcquisition[] = $saDesinstaller2;

        // ====== SA installés mais hors service (en phase de test/réparation) ======
        $saTest1 = new SystemeAcquisition();
        $saTest1->setEtat('installé-hs');
        $saTest1->setDateCreation(new \DateTime('-3 weeks'));
        $saTest1->setSalle($this->sallesCreees[15]); // D301
        $manager->persist($saTest1);
        $this->systemesAcquisition[] = $saTest1;

        $saTest2 = new SystemeAcquisition();
        $saTest2->setEtat('installé-hs');
        $saTest2->setDateCreation(new \DateTime('-1 week'));
        $saTest2->setSalle($this->sallesCreees[20]); // C001
        $manager->persist($saTest2);
        $this->systemesAcquisition[] = $saTest2;

        $saInactifRT = new SystemeAcquisition();
        $saInactifRT->setEtat('stock-hs');
        $saInactifRT->setDateCreation(new \DateTime('-5 years'));
        $manager->persist($saInactifRT);
        $this->systemesAcquisition[] = $saInactifRT;

        // ====== SA Spécifique pour D103 (Problème Humidité/CO2) ======
        $saD103 = new SystemeAcquisition();
        $saD103->setEtat('installé-opérationnel');
        $saD103->setDateCreation(new \DateTime('-6 mois'));
        // D103 est la 3ème salle du 1er étage du bâtiment D.
        // Index dans $this->sallesCreees :
        // 0-4 : RDC
        // 5-9 : Etage 1 (D101, D102, D103, D104, D105)
        // Donc D103 est à l'index 7
        $saD103->setSalle($this->sallesCreees[7]); 
        $manager->persist($saD103);
        $this->systemesAcquisition[] = $saD103;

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

        // Pour saInstaller2 - Demande en cours
        $demandeInstall2 = new Demande();
        $demandeInstall2->setTypeDemande('installation');
        $demandeInstall2->setDateDemande(new \DateTime('-1 month'));
        $demandeInstall2->setStatut('En cours');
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

        // Pour saDesinstaller2 - Demande en cours
        $demandeDesinstall2 = new Demande();
        $demandeDesinstall2->setTypeDemande('désinstallation');
        $demandeDesinstall2->setDateDemande(new \DateTime('-2 weeks'));
        $demandeDesinstall2->setStatut('En cours');
        $demandeDesinstall2->setSalle($saDesinstaller2->getSalle());
        $demandeDesinstall2->setSystemeAcquisition($saDesinstaller2);
        $manager->persist($demandeDesinstall2);

        // ====== Demandes d'INSTALLATION ARCHIVÉES (historique) ======
        // Pour saDesinstaller1 (D201) - Installation précédente qui a été confirmée
        $demandeInstallArchivee1 = new Demande();
        $demandeInstallArchivee1->setTypeDemande('installation');
        $demandeInstallArchivee1->setDateDemande(new \DateTime('-5 months'));
        $demandeInstallArchivee1->setStatut('Terminé');
        $demandeInstallArchivee1->setSalle($saDesinstaller1->getSalle());
        $demandeInstallArchivee1->setSystemeAcquisition($saDesinstaller1);
        $manager->persist($demandeInstallArchivee1);

        // Pour saDesinstaller2 (D202) - Installation précédente qui a été confirmée
        $demandeInstallArchivee2 = new Demande();
        $demandeInstallArchivee2->setTypeDemande('installation');
        $demandeInstallArchivee2->setDateDemande(new \DateTime('-1 year -1 month'));
        $demandeInstallArchivee2->setStatut('Terminé');
        $demandeInstallArchivee2->setSalle($saDesinstaller2->getSalle());
        $demandeInstallArchivee2->setSystemeAcquisition($saDesinstaller2);
        $manager->persist($demandeInstallArchivee2);

        // ========================================
        // GÉNÉRATION DE DONNÉES SIMULÉES
        // ========================================
        
        // On sauvegarde d'abord tout ce qui a été créé (Bâtiments, Salles, SA, Demandes)
        $manager->flush();

        // On récupère les IDs des SA pour pouvoir libérer la mémoire ensuite
        $saIds = [];
        foreach ($this->systemesAcquisition as $sa) {
            if ($sa->getSalle()) {
                $saIds[] = $sa->getId();
            }
        }
        
        // On libère la mémoire
        $manager->clear();

        // Générer des données sur les 7 derniers jours (au lieu de 30)
        $dateDebut = new \DateTime('-2days');
        $dateFin = new \DateTime('now');
        
        $interval = new \DateInterval('P1D'); // 1 jour
        $period = new \DatePeriod($dateDebut, $interval, $dateFin);
        
        $jours = [];
        foreach ($period as $date) {
            $jours[] = $date->format('Y-m-d');
        }
        
        // Génération toutes les 15 minutes de 08:00 à 18:00
        $heures = [];
        for ($h = 0; $h <= 24; $h++) {
            foreach (['00', '15', '30', '45'] as $min) {
                // On s'arrête à 18:00 pile
                // if ($h == 18 && $min != '00') {
                //     continue;
                // }
                $heures[] = sprintf("%02d:%s", $h, $min);
            }
        }

        // Désactiver le logging SQL de Doctrine pour économiser la mémoire
        $manager->getConnection()->getConfiguration()->setSQLLogger(null);

        foreach ($saIds as $saId) {
            // On recharge le SA et sa Salle pour éviter les problèmes de "Detached Entity"
            $sa = $manager->find(SystemeAcquisition::class, $saId);
            $salle = $sa->getSalle();

            // Configuration spécifique pour D103
            $isD103 = ($salle && $salle->getNomSalle() === 'D103');

            $batchSize = 20;
            $i = 0;

            foreach ($jours as $jour) {
                // Pattern de température réaliste pour une journée de cours
                $tempBase = rand(18, 20);
                $humiditeBase = rand(45, 55);
                $co2Base = rand(400, 450);

                // Si c'est D103, on force des valeurs problématiques
                if ($isD103) {
                    $tempBase = rand(19, 21); // Température OK (entre 19 et 21)
                    $humiditeBase = rand(70, 85); // Humidité TROP HAUTE (> 65%)
                    $co2Base = rand(1100, 1300); // CO2 TROP HAUT (> 1000 ppm)
                }

                foreach ($heures as $idx => $heure) {
                    $dateCapture = new \DateTime("{$jour} {$heure}:00");

                    // Température
                    $tempVar = ($idx / count($heures)) * 4 + (rand(-3, 3) / 10);
                    $temp = $tempBase + $tempVar;
                    
                    // Pour D103, on s'assure que la température reste dans les clous (17-24°C en gros)
                    if ($isD103) {
                        $temp = max(18, min(23, $temp));
                    }

                    $donnee = new Donnees();
                    $donnee->setNom("temperature");
                    $donnee->setValeur(number_format($temp, 1, '.', ''));
                    $donnee->setDateCapture($dateCapture);
                    $donnee->setDescription("Température ambiante");
                    $donnee->setSalle($salle);
                    $donnee->setSystemeAcquisition($sa);
                    $manager->persist($donnee);

                    // Humidité
                    $humidite = max(30, min(70, $humiditeBase - ($tempVar * 2) + rand(-2, 2)));
                    
                    // Pour D103, on force l'humidité haute
                    if ($isD103) {
                        $humidite = rand(70, 90);
                    }

                    $donnee = new Donnees();
                    $donnee->setNom("humidite");
                    $donnee->setValeur((string)round($humidite));
                    $donnee->setDateCapture($dateCapture);
                    $donnee->setDescription("Taux d'humidité");
                    $donnee->setSalle($salle);
                    $donnee->setSystemeAcquisition($sa);
                    $manager->persist($donnee);

                    // CO2
                    $heureNum = (int)explode(':', $heure)[0];
                    $co2Variation = 0;
                    if ($heureNum >= 10 && $heureNum <= 12) {
                        $co2Variation = rand(250, 400);
                    } elseif ($heureNum >= 14 && $heureNum <= 16) {
                        $co2Variation = rand(200, 350);
                    } else {
                        $co2Variation = rand(0, 150);
                    }

                    $co2 = $co2Base + $co2Variation + rand(-30, 30);
                    
                    // Pour D103, on force le CO2 haut
                    if ($isD103) {
                        $co2 = rand(1200, 1800); // Toujours au-dessus de 1000 (orange/rouge)
                    }

                    $donnee = new Donnees();
                    $donnee->setNom("co2");
                    $donnee->setValeur((string)$co2);
                    $donnee->setDateCapture($dateCapture);
                    $donnee->setDescription("Niveau de CO2 en ppm");
                    $donnee->setSalle($salle);
                    $donnee->setSystemeAcquisition($sa);
                    $manager->persist($donnee);
                    
                    $i++;
                    if (($i % $batchSize) === 0) {
                        $manager->flush();
                        $manager->clear();
                        // Recharger les entités nécessaires après le clear
                        $sa = $manager->find(SystemeAcquisition::class, $saId);
                        $salle = $sa->getSalle();
                    }
                }
            }
            
            // On flush et on clear à la fin de chaque SA
            $manager->flush();
            $manager->clear();
        }

        // ========================================
        // UTILISATEURS
        // ========================================
        
        // Chargé de Mission
        $userCM = new User();
        $userCM->setEmail('chargerdemission@yahoo.com');
        $userCM->setNom('Martin');
        $userCM->setPrenom('Sophie');
        $userCM->setRoles(['ROLE_CM']);
        $userCM->setPassword($this->passwordHasher->hashPassword($userCM, 'password123'));
        $manager->persist($userCM);

        // Technicien
        $userTech = new User();
        $userTech->setEmail('technicien.smartcampus@yahoo.com');
        $userTech->setNom('Dubois');
        $userTech->setPrenom('Pierre');
        $userTech->setRoles(['ROLE_TECHNICIEN']);
        $userTech->setPassword($this->passwordHasher->hashPassword($userTech, 'password123'));
        $manager->persist($userTech);


        // ========================================
        // ALERTES
        // ========================================
        
        // Récupérer des salles pour créer les alertes
        $salleD103 = $manager->getRepository(Salle::class)->findOneBy(['nomSalle' => 'D103']);
        $salleD201 = $manager->getRepository(Salle::class)->findOneBy(['nomSalle' => 'D201']);
        $salleD301 = $manager->getRepository(Salle::class)->findOneBy(['nomSalle' => 'D301']);
        $salleD002 = $manager->getRepository(Salle::class)->findOneBy(['nomSalle' => 'D002']);
        
        // Récupérer des systèmes d'acquisition pour ces salles
        $saD103 = $manager->getRepository(SystemeAcquisition::class)->findOneBy(['salle' => $salleD103]);
        $saD201 = $manager->getRepository(SystemeAcquisition::class)->findOneBy(['salle' => $salleD201]);
        $saD301 = $manager->getRepository(SystemeAcquisition::class)->findOneBy(['salle' => $salleD301]);
        $saD002 = $manager->getRepository(SystemeAcquisition::class)->findOneBy(['salle' => $salleD002]);
        
        // Alerte 1 - Température critique en salle D103
        if ($salleD103 && $saD103) {
            $donneeTemp = new Donnees();
            $donneeTemp->setNom("temp");
            $donneeTemp->setValeur('28.5');
            $donneeTemp->setDateCapture(new \DateTime('now'));
            $donneeTemp->setDescription("Température élevée critique");
            $donneeTemp->setSalle($salleD103);
            $donneeTemp->setSystemeAcquisition($saD103);
            $manager->persist($donneeTemp);
            
            $alerte1 = new Alerte();
            $alerte1->setDonnee($donneeTemp);
            $alerte1->setSalle($salleD103);
            $alerte1->setCriticite('Critique');
            $manager->persist($alerte1);
        }
        
        // Alerte 2 - Humidité moyenne en salle D201
        if ($salleD201 && $saD201) {
            $donneeHum = new Donnees();
            $donneeHum->setNom("hum");
            $donneeHum->setValeur('75');
            $donneeHum->setDateCapture(new \DateTime('now'));
            $donneeHum->setDescription("Humidité élevée");
            $donneeHum->setSalle($salleD201);
            $donneeHum->setSystemeAcquisition($saD201);
            $manager->persist($donneeHum);
            
            $alerte2 = new Alerte();
            $alerte2->setDonnee($donneeHum);
            $alerte2->setSalle($salleD201);
            $alerte2->setCriticite('Moyen');
            $manager->persist($alerte2);
        }
        
        // Alerte 3 - CO2 critique en salle D301
        if ($salleD301 && $saD301) {
            $donneeCO2 = new Donnees();
            $donneeCO2->setNom("co2");
            $donneeCO2->setValeur('1800');
            $donneeCO2->setDateCapture(new \DateTime('now'));
            $donneeCO2->setDescription("Niveau de CO2 critique");
            $donneeCO2->setSalle($salleD301);
            $donneeCO2->setSystemeAcquisition($saD301);
            $manager->persist($donneeCO2);
            
            $alerte3 = new Alerte();
            $alerte3->setDonnee($donneeCO2);
            $alerte3->setSalle($salleD301);
            $alerte3->setCriticite('Critique');
            $manager->persist($alerte3);
        }
        
        // Alerte 4 - Température moyenne en salle D002
        if ($salleD002 && $saD002) {
            $donneeTempD002 = new Donnees();
            $donneeTempD002->setNom("temp");
            $donneeTempD002->setValeur('25.2');
            $donneeTempD002->setDateCapture(new \DateTime('now'));
            $donneeTempD002->setDescription("Température légèrement élevée");
            $donneeTempD002->setSalle($salleD002);
            $donneeTempD002->setSystemeAcquisition($saD002);
            $manager->persist($donneeTempD002);
            
            $alerte4 = new Alerte();
            $alerte4->setDonnee($donneeTempD002);
            $alerte4->setSalle($salleD002);
            $alerte4->setCriticite('Moyen');
            $manager->persist($alerte4);
        }

        $manager->flush();
    }
}