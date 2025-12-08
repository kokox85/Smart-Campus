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
    public function load(ObjectManager $manager): void
    {
        // Créer des bâtiments
        $batiment1 = new Batiment();
        $batiment1->setNomBatiment("Bâtiment A - Sciences");
        $batiment1->setNombreEtage(3);
        $batiment1->setNombreSalle(30);
        $batiment1->setAdresse("123 Avenue des Sciences");
        $batiment1->setVille("Paris");
        $batiment1->setCodePostal("75013");
        $manager->persist($batiment1);

        $batiment2 = new Batiment();
        $batiment2->setNomBatiment("Bâtiment B - Informatique");
        $batiment2->setNombreEtage(4);
        $batiment2->setNombreSalle(40);
        $batiment2->setAdresse("456 Rue de l'Innovation");
        $batiment2->setVille("Paris");
        $batiment2->setCodePostal("75014");
        $manager->persist($batiment2);

        // Créer des étages pour Bâtiment A
        $etage1Bat1 = new Etage();
        $etage1Bat1->setNumeroEtage(1);
        $etage1Bat1->setNombreSalle(10);
        $etage1Bat1->setBatiment($batiment1);
        $manager->persist($etage1Bat1);

        $etage2Bat1 = new Etage();
        $etage2Bat1->setNumeroEtage(2);
        $etage2Bat1->setNombreSalle(10);
        $etage2Bat1->setBatiment($batiment1);
        $manager->persist($etage2Bat1);

        // Créer des étages pour Bâtiment B
        $etage1Bat2 = new Etage();
        $etage1Bat2->setNumeroEtage(1);
        $etage1Bat2->setNombreSalle(10);
        $etage1Bat2->setBatiment($batiment2);
        $manager->persist($etage1Bat2);

        $etage2Bat2 = new Etage();
        $etage2Bat2->setNumeroEtage(2);
        $etage2Bat2->setNombreSalle(10);
        $etage2Bat2->setBatiment($batiment2);
        $manager->persist($etage2Bat2);

        // Créer des salles pour Étage 1 Bâtiment A
        $salle1 = new Salle();
        $salle1->setNomSalle("A101");
        $salle1->setNombreFenetre(3);
        $salle1->setExposition("Nord");
        $salle1->setEtage($etage1Bat1);
        $manager->persist($salle1);

        $salle2 = new Salle();
        $salle2->setNomSalle("A102");
        $salle2->setNombreFenetre(2);
        $salle2->setExposition("Sud");
        $salle2->setEtage($etage1Bat1);
        $manager->persist($salle2);

        $salle3 = new Salle();
        $salle3->setNomSalle("A103");
        $salle3->setNombreFenetre(4);
        $salle3->setExposition("Est");
        $salle3->setEtage($etage1Bat1);
        $manager->persist($salle3);

        // Créer des salles pour Étage 2 Bâtiment A
        $salle4 = new Salle();
        $salle4->setNomSalle("A201");
        $salle4->setNombreFenetre(2);
        $salle4->setExposition("Ouest");
        $salle4->setEtage($etage2Bat1);
        $manager->persist($salle4);

        // Créer des salles pour Bâtiment B
        $salle5 = new Salle();
        $salle5->setNomSalle("B101");
        $salle5->setNombreFenetre(5);
        $salle5->setExposition("Sud/Est");
        $salle5->setEtage($etage1Bat2);
        $manager->persist($salle5);

        $salle6 = new Salle();
        $salle6->setNomSalle("B102");
        $salle6->setNombreFenetre(3);
        $salle6->setExposition("Nord/Ouest");
        $salle6->setEtage($etage1Bat2);
        $manager->persist($salle6);

        // Créer des systèmes d'acquisition
        $sa1 = new SystemeAcquisition();
        $sa1->setStatut("Actif");
        $sa1->setDateCreation(new \DateTime('2024-01-15'));
        $sa1->setStatutMaintenance("Fonctionnel");
        $sa1->setSalle($salle1);
        $manager->persist($sa1);

        $sa2 = new SystemeAcquisition();
        $sa2->setStatut("Actif");
        $sa2->setDateCreation(new \DateTime('2024-02-20'));
        $sa2->setStatutMaintenance("Fonctionnel");
        $sa2->setSalle($salle2);
        $manager->persist($sa2);

        $sa3 = new SystemeAcquisition();
        $sa3->setStatut("Inactif");
        $sa3->setDateCreation(new \DateTime('2023-12-10'));
        $sa3->setStatutMaintenance("En maintenance");
        $sa3->setSalle($salle3);
        $manager->persist($sa3);

        $sa4 = new SystemeAcquisition();
        $sa4->setStatut("En test");
        $sa4->setDateCreation(new \DateTime('2024-03-05'));
        $sa4->setStatutMaintenance("A réparer");
        $sa4->setSalle($salle5);
        $manager->persist($sa4);

        $sa5 = new SystemeAcquisition();
        $sa5->setStatut("Actif");
        $sa5->setDateCreation(new \DateTime('2024-01-25'));
        $sa5->setStatutMaintenance("Fonctionnel");
        $sa5->setSalle($salle6);
        $manager->persist($sa5);

        // Créer des demandes
        $demande1 = new Demande();
        $demande1->setTypeDemande("installation");
        $demande1->setDateDemande(new \DateTime('2024-11-01'));
        $demande1->setStatut("En cours");
        $demande1->setSalle($salle1);
        $demande1->setSystemeAcquisition($sa1);
        $manager->persist($demande1);

        $demande2 = new Demande();
        $demande2->setTypeDemande("désinstallation");
        $demande2->setDateDemande(new \DateTime('2024-11-15'));
        $demande2->setStatut("En cours");
        $demande2->setSalle($salle3);
        $demande2->setSystemeAcquisition($sa3);
        $manager->persist($demande2);

        $demande3 = new Demande();
        $demande3->setTypeDemande("installation");
        $demande3->setDateDemande(new \DateTime('2024-10-20'));
        $demande3->setStatut("En cours");
        $demande3->setSalle($salle4);
        $demande3->setSystemeAcquisition($sa1);
        $manager->persist($demande3);

        $demande4 = new Demande();
        $demande4->setTypeDemande("installation");
        $demande4->setDateDemande(new \DateTime('2024-11-25'));
        $demande4->setStatut("En cours");
        $demande4->setSalle($salle5);
        $demande4->setSystemeAcquisition($sa4);
        $manager->persist($demande4);

        // Créer des données de capteurs pour la salle A101 (toutes les 15 minutes de 9h à 14h le 03/12/2025)
        $temperatures = [18.5, 19.2, 19.8, 20.5, 21.2, 22.1, 22.8, 23.2, 23.5, 23.8, 23.6, 23.2, 22.8, 22.3, 21.9, 21.5, 21.0, 20.6, 20.2, 19.8];
        $humidites = [55, 54, 53, 52, 50, 48, 46, 45, 44, 43, 44, 45, 46, 47, 48, 49, 50, 51, 52, 53];
        $co2Levels = [420, 450, 480, 520, 580, 650, 720, 780, 820, 850, 840, 810, 780, 750, 720, 680, 640, 600, 560, 520];
        
        $heures = ['09:00', '09:15', '09:30', '09:45', '10:00', '10:15', '10:30', '10:45', '11:00', '11:15', '11:30', '11:45', '12:00', '12:15', '12:30', '12:45', '13:00', '13:15', '13:30', '13:45'];
        
        for ($i = 0; $i < count($heures); $i++) {
            // Température pour salle A101
            $donnee = new Donnees();
            $donnee->setNom("temperature");
            $donnee->setValeur((string)$temperatures[$i]);
            $donnee->setDateCapture(new \DateTime("2025-12-03 {$heures[$i]}:00"));
            $donnee->setDescription("Température ambiante de la salle A101");
            $donnee->setSalle($salle1);
            $donnee->setSystemeAcquisition($sa1);
            $manager->persist($donnee);
            
            // Humidité pour salle A101
            $donnee = new Donnees();
            $donnee->setNom("humidite");
            $donnee->setValeur((string)$humidites[$i]);
            $donnee->setDateCapture(new \DateTime("2025-12-03 {$heures[$i]}:00"));
            $donnee->setDescription("Taux d'humidité de la salle A101");
            $donnee->setSalle($salle1);
            $donnee->setSystemeAcquisition($sa1);
            $manager->persist($donnee);
            
            // CO2 pour salle A101
            $donnee = new Donnees();
            $donnee->setNom("co2");
            $donnee->setValeur((string)$co2Levels[$i]);
            $donnee->setDateCapture(new \DateTime("2025-12-03 {$heures[$i]}:00"));
            $donnee->setDescription("Niveau de CO2 en ppm");
            $donnee->setSalle($salle1);
            $donnee->setSystemeAcquisition($sa1);
            $manager->persist($donnee);
        }
        
        // Données pour salle A102 (toutes les 15 minutes de 9h à 14h)
        $temperaturesA102 = [19.0, 19.5, 20.0, 20.6, 21.3, 21.9, 22.4, 22.8, 23.1, 23.3, 23.2, 22.9, 22.5, 22.1, 21.7, 21.3, 20.9, 20.5, 20.1, 19.7];
        $luminosites = [150, 200, 280, 350, 420, 480, 520, 550, 580, 600, 590, 570, 540, 510, 470, 420, 360, 290, 220, 180];
        
        for ($i = 0; $i < count($heures); $i++) {
            // Température pour salle A102
            $donnee = new Donnees();
            $donnee->setNom("temperature");
            $donnee->setValeur((string)$temperaturesA102[$i]);
            $donnee->setDateCapture(new \DateTime("2025-12-03 {$heures[$i]}:00"));
            $donnee->setDescription("Température ambiante de la salle A102");
            $donnee->setSalle($salle2);
            $donnee->setSystemeAcquisition($sa2);
            $manager->persist($donnee);
            
            // Luminosité pour salle A102
            $donnee = new Donnees();
            $donnee->setNom("luminosite");
            $donnee->setValeur((string)$luminosites[$i]);
            $donnee->setDateCapture(new \DateTime("2025-12-03 {$heures[$i]}:00"));
            $donnee->setDescription("Niveau de luminosité en lux");
            $donnee->setSalle($salle2);
            $donnee->setSystemeAcquisition($sa2);
            $manager->persist($donnee);
        }
        
        // Données pour salle B101 (toutes les 15 minutes de 9h à 14h)
        $temperaturesB101 = [20.0, 20.5, 21.0, 21.6, 22.2, 22.8, 23.3, 23.7, 24.0, 24.2, 24.0, 23.7, 23.3, 22.9, 22.5, 22.1, 21.7, 21.3, 20.9, 20.5];
        $occupations = [0, 0, 5, 12, 18, 20, 22, 23, 25, 24, 22, 20, 18, 15, 12, 10, 8, 5, 2, 0];
        
        for ($i = 0; $i < count($heures); $i++) {
            // Température pour salle B101
            $donnee = new Donnees();
            $donnee->setNom("temperature");
            $donnee->setValeur((string)$temperaturesB101[$i]);
            $donnee->setDateCapture(new \DateTime("2025-12-03 {$heures[$i]}:00"));
            $donnee->setDescription("Température ambiante de la salle B101");
            $donnee->setSalle($salle5);
            $donnee->setSystemeAcquisition($sa4);
            $manager->persist($donnee);
            
            // Occupation pour salle B101
            $donnee = new Donnees();
            $donnee->setNom("occupation");
            $donnee->setValeur((string)$occupations[$i]);
            $donnee->setDateCapture(new \DateTime("2025-12-03 {$heures[$i]}:00"));
            $donnee->setDescription("Nombre de personnes détectées");
            $donnee->setSalle($salle5);
            $donnee->setSystemeAcquisition($sa4);
            $manager->persist($donnee);
        }
        
        // Données pour salle B102 (toutes les 15 minutes de 9h à 14h)
        $temperaturesB102 = [19.5, 20.0, 20.5, 21.1, 21.7, 22.2, 22.6, 23.0, 23.3, 23.5, 23.4, 23.1, 22.7, 22.3, 21.9, 21.5, 21.1, 20.7, 20.3, 19.9];
        
        for ($i = 0; $i < count($heures); $i++) {
            // Température pour salle B102
            $donnee = new Donnees();
            $donnee->setNom("temperature");
            $donnee->setValeur((string)$temperaturesB102[$i]);
            $donnee->setDateCapture(new \DateTime("2025-12-03 {$heures[$i]}:00"));
            $donnee->setDescription("Température ambiante de la salle B102");
            $donnee->setSalle($salle6);
            $donnee->setSystemeAcquisition($sa5);
            $manager->persist($donnee);
        }

        // ============================================
        // DONNÉES SUR 2 SEMAINES pour la salle A101
        // Du 25/11/2025 au 06/12/2025 (2 semaines de cours)
        // Scénario : Salle de cours informatique avec TD le matin et TP l'après-midi
        // ============================================
        
        // Définir les jours de la semaine 1 (25/11 au 29/11)
        $semaine1 = [
            '2025-11-25', // Lundi
            '2025-11-26', // Mardi
            '2025-11-27', // Mercredi
            '2025-11-28', // Jeudi
            '2025-11-29', // Vendredi
        ];
        
        // Définir les jours de la semaine 2 (02/12 au 06/12)
        $semaine2 = [
            '2025-12-02', // Lundi
            '2025-12-03', // Mardi (déjà des données)
            '2025-12-04', // Mercredi
            '2025-12-05', // Jeudi
            '2025-12-06', // Vendredi
        ];
        
        $tousLesJours = array_merge($semaine1, $semaine2);
        
        // Pattern de température pour une journée type (9h à 17h45, toutes les 30 minutes)
        // Matinée froide (fenêtres fermées) → midi chaud (occupation max) → après-midi stable
        $tempPattern = [
            '09:00' => 18.5, '09:30' => 19.2, '10:00' => 19.8, '10:30' => 20.3,
            '11:00' => 20.9, '11:30' => 21.5, '12:00' => 22.1, '12:30' => 22.6,
            '13:00' => 22.8, '13:30' => 23.0, '14:00' => 23.2, '14:30' => 23.1,
            '15:00' => 22.9, '15:30' => 22.6, '16:00' => 22.2, '16:30' => 21.8,
            '17:00' => 21.3, '17:30' => 20.8,
        ];
        
        // Pattern d'humidité pour une journée (inversement corrélé à la température)
        $humPattern = [
            '09:00' => 58, '09:30' => 56, '10:00' => 54, '10:30' => 52,
            '11:00' => 50, '11:30' => 48, '12:00' => 46, '12:30' => 44,
            '13:00' => 43, '13:30' => 42, '14:00' => 42, '14:30' => 43,
            '15:00' => 44, '15:30' => 46, '16:00' => 48, '16:30' => 50,
            '17:00' => 52, '17:30' => 54,
        ];
        
        // Pattern de CO2 pour une journée (suit l'occupation de la salle)
        // TD 9h-12h (30 étudiants) → Pause déjeuner → TP 13h-18h (20 étudiants par groupe)
        $co2Pattern = [
            '09:00' => 420, '09:30' => 520, '10:00' => 620, '10:30' => 720,
            '11:00' => 780, '11:30' => 820, '12:00' => 850, '12:30' => 800, // Fin TD, aération
            '13:00' => 650, '13:30' => 580, '14:00' => 680, '14:30' => 750, // Début TP
            '15:00' => 790, '15:30' => 810, '16:00' => 780, '16:30' => 720, // Pause TP
            '17:00' => 660, '17:30' => 550, // Fin journée
        ];
        
        foreach ($tousLesJours as $jour) {
            // Sauter le 03/12 car on a déjà des données pour cette journée
            if ($jour === '2025-12-03') {
                continue;
            }
            
            foreach ($tempPattern as $heure => $temp) {
                $dateCapture = new \DateTime("{$jour} {$heure}:00");
                
                // Température
                $donnee = new Donnees();
                $donnee->setNom("temperature");
                $donnee->setValeur((string)$temp);
                $donnee->setDateCapture($dateCapture);
                $donnee->setDescription("Température ambiante de la salle A101");
                $donnee->setSalle($salle1);
                $donnee->setSystemeAcquisition($sa1);
                $manager->persist($donnee);
                
                // Humidité
                $donnee = new Donnees();
                $donnee->setNom("humidite");
                $donnee->setValeur((string)$humPattern[$heure]);
                $donnee->setDateCapture($dateCapture);
                $donnee->setDescription("Taux d'humidité de la salle A101");
                $donnee->setSalle($salle1);
                $donnee->setSystemeAcquisition($sa1);
                $manager->persist($donnee);
                
                // CO2
                $donnee = new Donnees();
                $donnee->setNom("co2");
                $donnee->setValeur((string)$co2Pattern[$heure]);
                $donnee->setDateCapture($dateCapture);
                $donnee->setDescription("Niveau de CO2 en ppm");
                $donnee->setSalle($salle1);
                $donnee->setSystemeAcquisition($sa1);
                $manager->persist($donnee);
            }
        }

        $manager->flush();
    }
}