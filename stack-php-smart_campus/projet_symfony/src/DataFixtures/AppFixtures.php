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
        // BÂTIMENT INFORMATIQUE
        // ========================================
        $batimentInfo = new Batiment();
        $batimentInfo->setNomBatiment("Informatique");
        $batimentInfo->setNombreEtage(4); // RDC + 3 étages
        $batimentInfo->setNombreSalle(12);
        $batimentInfo->setAdresse("123 Avenue de l'Informatique");
        $batimentInfo->setVille("Paris");
        $batimentInfo->setCodePostal("75013");
        $manager->persist($batimentInfo);

        // Créer les étages du bâtiment Informatique
        $etages = [];
        for ($i = 0; $i <= 3; $i++) {
            $etage = new Etage();
            $etage->setNumeroEtage($i);
            $etage->setNombreSalle(3);
            $etage->setBatiment($batimentInfo);
            $manager->persist($etage);
            $etages[$i] = $etage;
        }

        // ========================================
        // DONNÉES DES SALLES ET SYSTÈMES D'ACQUISITION
        // ========================================
        // Équipe | Salle | Nom SA | dbname | username
        $sallesData = [
            ['equipe' => 'K1-1', 'salle' => 'D205', 'sa' => 'ESP-005', 'dbname' => 'sae34bdk1eq1', 'username' => 'k1eq1'],
            ['equipe' => 'K1-2', 'salle' => 'D206', 'sa' => 'ESP-009', 'dbname' => 'sae34bdk1eq2', 'username' => 'k1eq2'],
            ['equipe' => 'K1-3', 'salle' => 'D207', 'sa' => 'ESP-004', 'dbname' => 'sae34bdk1eq3', 'username' => 'k1eq3'],
            ['equipe' => 'K2-1', 'salle' => 'D204', 'sa' => 'ESP-007', 'dbname' => 'sae34bdk2eq1', 'username' => 'k2eq1'],
            ['equipe' => 'K2-2', 'salle' => 'D203', 'sa' => 'ESP-008', 'dbname' => 'sae34bdk2eq2', 'username' => 'k2eq2'],
            ['equipe' => 'K2-3', 'salle' => 'D303', 'sa' => 'ESP-018', 'dbname' => 'sae34bdk2eq3', 'username' => 'k2eq3'],
            ['equipe' => 'L1-1', 'salle' => 'D304', 'sa' => 'ESP-013+024', 'dbname' => 'sae34bdl1eq1', 'username' => 'l1eq1'],
            ['equipe' => 'L1-2', 'salle' => 'C101', 'sa' => 'ESP-021+022', 'dbname' => 'sae34bdl1eq2', 'username' => 'l1eq2'],
            ['equipe' => 'L1-3', 'salle' => 'D109', 'sa' => 'ESP-023+012', 'dbname' => 'sae34bdl1eq3', 'username' => 'l1eq3'],
            ['equipe' => 'L2-1', 'salle' => 'Secretariat', 'sa' => 'ESP-015', 'dbname' => 'sae34bdl2eq1', 'username' => 'l2eq1'],
            ['equipe' => 'L2-2', 'salle' => 'D001', 'sa' => 'ESP-020', 'dbname' => 'sae34bdl2eq2', 'username' => 'l2eq2'],
            ['equipe' => 'L2-3', 'salle' => 'D002', 'sa' => 'ESP-014', 'dbname' => 'sae34bdl2eq3', 'username' => 'l2eq3'],
        ];

        // Créer les salles et les systèmes d'acquisition
        $sallesMap = [];
        foreach ($sallesData as $data) {
            // Déterminer l'étage en fonction du nom de la salle
            $nomSalle = $data['salle'];
            $etageNum = 0;
            
            if ($nomSalle === 'Secrétariat') {
                $etageNum = 1; // Secrétariat est à l'étage 1
            } elseif (preg_match('/^[DC](\d)/', $nomSalle, $matches)) {
                $etageNum = (int)$matches[1]; // Le premier chiffre après la lettre indique l'étage
            }
            
            // Créer la salle
            $salle = new Salle();
            $salle->setNomSalle($nomSalle);
            $salle->setNombreFenetre(rand(2, 6));
            $salle->setExposition(['Nord', 'Sud', 'Est', 'Ouest'][rand(0, 3)]);
            $salle->setDbname($data['dbname']);
            $salle->setEtage($etages[$etageNum]);
            $manager->persist($salle);
            $sallesMap[$nomSalle] = $salle;
            $this->sallesCreees[] = $salle;
            
            // Créer le système d'acquisition
            $sa = new SystemeAcquisition();
            $sa->setEtat('installé-opérationnel');
            $sa->setDateCreation(new \DateTime('-6 months'));
            $sa->setNomSa($data['sa']);
            $sa->setSalle($salle);
            $manager->persist($sa);
            $this->systemesAcquisition[] = $sa;
        }

        // ========================================
        // SYSTÈMES D'ACQUISITION SUPPLÉMENTAIRES (stock)
        // ========================================
        
        // SA en stock disponible
        $saInactif1 = new SystemeAcquisition();
        $saInactif1->setEtat('stock-disponible');
        $saInactif1->setDateCreation(new \DateTime('-1 year'));
        $manager->persist($saInactif1);
        $this->systemesAcquisition[] = $saInactif1;

        // SA à installer avec salle et demande
        // Créer la salle de destination
        $salleInstallation = new Salle();
        $salleInstallation->setNomSalle('Salle-Installation-Test');
        $salleInstallation->setNombreFenetre(3);
        $salleInstallation->setExposition('Sud');
        $salleInstallation->setDbname(null);
        $salleInstallation->setEtage($etages[2]); // Étage 2
        $manager->persist($salleInstallation);
        $this->sallesCreees[] = $salleInstallation;

        // Créer le SA à installer
        $saInstallation = new SystemeAcquisition();
        $saInstallation->setEtat('à-installer');
        $saInstallation->setNomSa('Sa-Installation-Test');
        $saInstallation->setDateCreation(new \DateTime('-1 week'));
        $saInstallation->setSalle($salleInstallation); // Lié à la salle de destination
        $manager->persist($saInstallation);
        $this->systemesAcquisition[] = $saInstallation;

        // Créer la demande d'installation
        $demandeInstallation = new Demande();
        $demandeInstallation->setTypeDemande('installation');
        $demandeInstallation->setDateDemande(new \DateTime('-1 week'));
        $demandeInstallation->setStatut('en-cours');
        $demandeInstallation->setSalle($salleInstallation);
        $demandeInstallation->setSystemeAcquisition($saInstallation);
        $manager->persist($demandeInstallation);

        // SA à désinstaller avec historique complet
        // Créer la salle où le SA est installé
        $salleDesinstallation = new Salle();
        $salleDesinstallation->setNomSalle('Salle-Desinstallation-Test');
        $salleDesinstallation->setNombreFenetre(4);
        $salleDesinstallation->setExposition('Ouest');
        $salleDesinstallation->setDbname(null);
        $salleDesinstallation->setEtage($etages[1]); // Étage 1
        $manager->persist($salleDesinstallation);
        $this->sallesCreees[] = $salleDesinstallation;

        // Créer le SA installé à désinstaller
        $saADesinstaller = new SystemeAcquisition();
        $saADesinstaller->setEtat('à-désinstaller');
        $saADesinstaller->setNomSa('Sa-Desinstallation-Test');
        $saADesinstaller->setDateCreation(new \DateTime('-2 years'));
        $saADesinstaller->setSalle($salleDesinstallation); // SA actuellement installé
        $manager->persist($saADesinstaller);
        $this->systemesAcquisition[] = $saADesinstaller;

        // Demande d'installation terminée (historique)
        $demandeInstallationTerminee = new Demande();
        $demandeInstallationTerminee->setTypeDemande('installation');
        $demandeInstallationTerminee->setDateDemande(new \DateTime('-2 years'));
        $demandeInstallationTerminee->setStatut('Terminé');
        $demandeInstallationTerminee->setSalle($salleDesinstallation);
        $demandeInstallationTerminee->setSystemeAcquisition($saADesinstaller);
        $manager->persist($demandeInstallationTerminee);

        // Demande de désinstallation en cours
        $demandeDesinstallation = new Demande();
        $demandeDesinstallation->setTypeDemande('désinstallation');
        $demandeDesinstallation->setDateDemande(new \DateTime('-3 days'));
        $demandeDesinstallation->setStatut('en-cours');
        $demandeDesinstallation->setSalle($salleDesinstallation);
        $demandeDesinstallation->setSystemeAcquisition($saADesinstaller);
        $manager->persist($demandeDesinstallation);

        $saInactif3 = new SystemeAcquisition();
        $saInactif3->setEtat('stock-hs');
        $saInactif3->setDateCreation(new \DateTime('-3 years'));
        $manager->persist($saInactif3);
        $this->systemesAcquisition[] = $saInactif3;

        // ========================================
        // GÉNÉRATION DE DONNÉES SIMULÉES
        // ========================================
        
        // On sauvegarde d'abord tout ce qui a été créé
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

        // Générer des données sur les 2 derniers jours
        $dateDebut = new \DateTime('-2days');
        $dateFin = new \DateTime('now');
        
        $interval = new \DateInterval('P1D'); // 1 jour
        $period = new \DatePeriod($dateDebut, $interval, $dateFin);
        
        $jours = [];
        foreach ($period as $date) {
            $jours[] = $date->format('Y-m-d');
        }
        
        // Génération toutes les 15 minutes (24h)
        $heures = [];
        for ($h = 0; $h <= 24; $h++) {
            foreach (['00', '15', '30', '45'] as $min) {
                $heures[] = sprintf("%02d:%s", $h, $min);
            }
        }

        // Désactiver le logging SQL de Doctrine pour économiser la mémoire
        $manager->getConnection()->getConfiguration()->setSQLLogger(null);

        foreach ($saIds as $saId) {
            // On recharge le SA et sa Salle
            $sa = $manager->find(SystemeAcquisition::class, $saId);
            $salle = $sa->getSalle();

            $batchSize = 20;
            $i = 0;

            foreach ($jours as $jour) {
                // Pattern de température réaliste
                $tempBase = rand(19, 21);
                $humiditeBase = rand(45, 55);
                $co2Base = rand(400, 450);

                foreach ($heures as $idx => $heure) {
                    $dateCapture = new \DateTime("{$jour} {$heure}:00");

                    // Température
                    $tempVar = ($idx / count($heures)) * 4 + (rand(-3, 3) / 10);
                    $temp = $tempBase + $tempVar;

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

        $manager->flush();
    }
}
