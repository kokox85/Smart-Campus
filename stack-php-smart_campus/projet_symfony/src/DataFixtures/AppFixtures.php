<?php

namespace App\DataFixtures;

use App\Entity\Batiment;
use App\Entity\Etage;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use App\Entity\Demande;
use App\Entity\Donnees;
use App\Entity\User;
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
        $batimentInfo->setNomBatiment("Bâtiment Info");
        $batimentInfo->setNombreEtage(3);
        $batimentInfo->setNombreSalle(15); // 5 salles par étage
        $batimentInfo->setAdresse("123 Avenue de l'Informatique");
        $batimentInfo->setVille("Paris");
        $batimentInfo->setCodePostal("75013");
        $manager->persist($batimentInfo);

        // Créer les 3 étages du bâtiment Info
        for ($etageNum = 1; $etageNum <= 3; $etageNum++) {
            $etage = new Etage();
            $etage->setNumeroEtage($etageNum);
            $etage->setNombreSalle(5);
            $etage->setBatiment($batimentInfo);
            $manager->persist($etage);

            // Créer 5 salles par étage
            $expositions = ['Nord', 'Sud', 'Est', 'Ouest', 'Sud-Est'];
            for ($salleNum = 1; $salleNum <= 5; $salleNum++) {
                $salle = new Salle();
                $salle->setNomSalle("INFO-{$etageNum}0{$salleNum}");
                $salle->setNombreFenetre(rand(2, 4));
                $salle->setExposition($expositions[$salleNum - 1]);
                $salle->setEtage($etage);
                $manager->persist($salle);
                $this->sallesCreees[] = $salle;
            }
        }

        // ========================================
        // BÂTIMENT GÉNIE CIVIL
        // ========================================
        $batimentGC = new Batiment();
        $batimentGC->setNomBatiment("Bâtiment Génie Civil");
        $batimentGC->setNombreEtage(2);
        $batimentGC->setNombreSalle(10); // 5 salles par étage
        $batimentGC->setAdresse("456 Rue du Génie Civil");
        $batimentGC->setVille("Paris");
        $batimentGC->setCodePostal("75014");
        $manager->persist($batimentGC);

        // Créer les 2 étages du bâtiment Génie Civil
        for ($etageNum = 1; $etageNum <= 2; $etageNum++) {
            $etage = new Etage();
            $etage->setNumeroEtage($etageNum);
            $etage->setNombreSalle(5);
            $etage->setBatiment($batimentGC);
            $manager->persist($etage);

            // Créer 5 salles par étage
            $expositions = ['Nord', 'Sud', 'Est', 'Ouest', 'Nord-Est'];
            for ($salleNum = 1; $salleNum <= 5; $salleNum++) {
                $salle = new Salle();
                $salle->setNomSalle("GC-{$etageNum}0{$salleNum}");
                $salle->setNombreFenetre(rand(2, 4));
                $salle->setExposition($expositions[$salleNum - 1]);
                $salle->setEtage($etage);
                $manager->persist($salle);
                $this->sallesCreees[] = $salle;
            }
        }

        // ========================================
        // CRÉER DES SYSTÈMES D'ACQUISITION POUR PLUSIEURS SALLES
        // ========================================

        // Créer des SA pour les 10 premières salles
        for ($i = 0; $i < min(10, count($this->sallesCreees)); $i++) {
            $salle = $this->sallesCreees[$i];

            $sa = new SystemeAcquisition();
            $sa->setStatut('Actif');
            $sa->setDateCreation(new \DateTime('-' . rand(3, 12) . ' months'));
            $sa->setStatutMaintenance('Fonctionnel');
            $sa->setSalle($salle);
            $manager->persist($sa);
            $this->systemesAcquisition[] = $sa;
        }

        // ========================================
        // CRÉER DES DEMANDES
        // ========================================
        $typesDemandes = ['installation', 'désinstallation', 'maintenance'];
        $statutsDemandes = ['En cours', 'Validée', 'Refusée'];

        // Créer 8 demandes
        for ($i = 0; $i < 8; $i++) {
            $demande = new Demande();
            $demande->setTypeDemande($typesDemandes[array_rand($typesDemandes)]);
            $demande->setDateDemande(new \DateTime('-' . rand(1, 60) . ' days'));
            $demande->setStatut($statutsDemandes[array_rand($statutsDemandes)]);
            $demande->setSalle($this->sallesCreees[array_rand($this->sallesCreees)]);
            if (!empty($this->systemesAcquisition)) {
                $demande->setSystemeAcquisition($this->systemesAcquisition[array_rand($this->systemesAcquisition)]);
            }
            $manager->persist($demande);
        }

        // ========================================
        // CRÉER DES DONNÉES DE CAPTEURS RÉALISTES
        // ========================================

        // Générer des données pour TOUTES les salles avec SA
        $heures = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];

        // Générer pour les 7 derniers jours
        $jours = [];
        for ($j = 7; $j >= 1; $j--) {
            $date = new \DateTime();
            $date->modify("-{$j} days");
            $jours[] = $date->format('Y-m-d');
        }

        // Pour chaque SA créé
        foreach ($this->systemesAcquisition as $sa) {
            foreach ($jours as $jour) {
                // Pattern de température réaliste pour une journée de cours
                $tempBase = rand(18, 20);
                $humiditeBase = rand(45, 55);
                $co2Base = rand(400, 450);

                foreach ($heures as $idx => $heure) {
                    $dateCapture = new \DateTime("{$jour} {$heure}:00");

                    // Température : augmente progressivement dans la journée
                    $tempVar = ($idx / count($heures)) * 4 + (rand(-3, 3) / 10);
                    $temp = $tempBase + $tempVar;

                    $donnee = new Donnees();
                    $donnee->setNom("temperature");
                    $donnee->setValeur(number_format($temp, 1, '.', ''));
                    $donnee->setDateCapture($dateCapture);
                    $donnee->setDescription("Température ambiante");
                    $donnee->setSalle($sa->getSalle());
                    $donnee->setSystemeAcquisition($sa);
                    $manager->persist($donnee);

                    // Humidité : inversement proportionnelle à la température
                    $humidite = max(30, min(70, $humiditeBase - ($tempVar * 2) + rand(-2, 2)));

                    $donnee = new Donnees();
                    $donnee->setNom("humidite");
                    $donnee->setValeur((string)round($humidite));
                    $donnee->setDateCapture($dateCapture);
                    $donnee->setDescription("Taux d'humidité");
                    $donnee->setSalle($sa->getSalle());
                    $donnee->setSystemeAcquisition($sa);
                    $manager->persist($donnee);

                    // CO2 : augmente avec l'occupation (pic entre 10h et 16h)
                    $heureNum = (int)explode(':', $heure)[0];
                    $co2Variation = 0;
                    if ($heureNum >= 10 && $heureNum <= 12) {
                        $co2Variation = rand(250, 400); // Cours du matin - forte occupation
                    } elseif ($heureNum >= 14 && $heureNum <= 16) {
                        $co2Variation = rand(200, 350); // Cours de l'après-midi
                    } else {
                        $co2Variation = rand(0, 150); // Début/fin de journée
                    }

                    $co2 = $co2Base + $co2Variation + rand(-30, 30);

                    $donnee = new Donnees();
                    $donnee->setNom("co2");
                    $donnee->setValeur((string)$co2);
                    $donnee->setDateCapture($dateCapture);
                    $donnee->setDescription("Niveau de CO2 en ppm");
                    $donnee->setSalle($sa->getSalle());
                    $donnee->setSystemeAcquisition($sa);
                    $manager->persist($donnee);
                }
            }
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