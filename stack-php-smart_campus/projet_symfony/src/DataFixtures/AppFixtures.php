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

        // Créer des données de capteurs
        $donnee1 = new Donnees();
        $donnee1->setNom("Température");
        $donnee1->setValeur("20");
        $donnee1->setDateCapture(new \DateTime('2024-12-03 10:00:00'));
        $donnee1->setDescription("Température ambiante de la salle A101");
        $donnee1->setSalle($salle1);
        $donnee1->setSystemeAcquisition($sa1);
        $manager->persist($donnee1);

        $donnee2 = new Donnees();
        $donnee2->setNom("Humidité");
        $donnee2->setValeur("45");
        $donnee2->setDateCapture(new \DateTime('2024-12-03 10:00:00'));
        $donnee2->setDescription("Taux d'humidité de la salle A101");
        $donnee2->setSalle($salle1);
        $donnee2->setSystemeAcquisition($sa1);
        $manager->persist($donnee2);

        $donnee3 = new Donnees();
        $donnee3->setNom("CO2");
        $donnee3->setValeur("500");
        $donnee3->setDateCapture(new \DateTime('2024-12-03 10:00:00'));
        $donnee3->setDescription("Niveau de CO2 en ppm");
        $donnee3->setSalle($salle1);
        $donnee3->setSystemeAcquisition($sa1);
        $manager->persist($donnee3);

        $donnee4 = new Donnees();
        $donnee4->setNom("Température");
        $donnee4->setValeur("21.5");
        $donnee4->setDateCapture(new \DateTime('2024-12-03 10:05:00'));
        $donnee4->setDescription("Température ambiante de la salle A102");
        $donnee4->setSalle($salle2);
        $donnee4->setSystemeAcquisition($sa2);
        $manager->persist($donnee4);

        $donnee5 = new Donnees();
        $donnee5->setNom("Luminosité");
        $donnee5->setValeur("450");
        $donnee5->setDateCapture(new \DateTime('2024-12-03 10:05:00'));
        $donnee5->setDescription("Niveau de luminosité en lux");
        $donnee5->setSalle($salle2);
        $donnee5->setSystemeAcquisition($sa2);
        $manager->persist($donnee5);

        $donnee6 = new Donnees();
        $donnee6->setNom("Température");
        $donnee6->setValeur("23.2");
        $donnee6->setDateCapture(new \DateTime('2024-12-03 10:10:00'));
        $donnee6->setDescription("Température ambiante de la salle B101");
        $donnee6->setSalle($salle5);
        $donnee6->setSystemeAcquisition($sa4);
        $manager->persist($donnee6);

        $donnee11 = new Donnees();
        $donnee11->setNom("Humidité");
        $donnee11->setValeur("72");
        $donnee11->setDateCapture(new \DateTime('2024-12-03 10:00:00'));
        $donnee11->setDescription("Taux d'humidité de la salle A101");
        $donnee11->setSalle($salle5);
        $donnee11->setSystemeAcquisition($sa4);
        $manager->persist($donnee11);

        $donnee10 = new Donnees();
        $donnee10->setNom("CO2");
        $donnee10->setValeur("1231");
        $donnee10->setDateCapture(new \DateTime('2024-12-03 10:00:00'));
        $donnee10->setDescription("Niveau de CO2 en ppm");
        $donnee10->setSalle($salle5);
        $donnee10->setSystemeAcquisition($sa4);
        $manager->persist($donnee10);

        $donnee7 = new Donnees();
        $donnee7->setNom("Occupation");
        $donnee7->setValeur("15");
        $donnee7->setDateCapture(new \DateTime('2024-12-03 10:10:00'));
        $donnee7->setDescription("Nombre de personnes détectées");
        $donnee7->setSalle($salle5);
        $donnee7->setSystemeAcquisition($sa4);
        $manager->persist($donnee7);

        $donnee8 = new Donnees();
        $donnee8->setNom("Température");
        $donnee8->setValeur("10");
        $donnee8->setDateCapture(new \DateTime('2024-12-03 10:15:00'));
        $donnee8->setDescription("Température ambiante de la salle B102");
        $donnee8->setSalle($salle6);
        $donnee8->setSystemeAcquisition($sa5);
        $manager->persist($donnee8);

        $donnee12 = new Donnees();
        $donnee12->setNom("Humidité");
        $donnee12->setValeur("80");
        $donnee12->setDateCapture(new \DateTime('2024-12-03 10:00:00'));
        $donnee12->setDescription("Taux d'humidité de la salle A101");
        $donnee12->setSalle($salle6);
        $donnee12->setSystemeAcquisition($sa5);
        $manager->persist($donnee12);

        $donnee9 = new Donnees();
        $donnee9->setNom("CO2");
        $donnee9->setValeur("1700");
        $donnee9->setDateCapture(new \DateTime('2024-12-03 10:00:00'));
        $donnee9->setDescription("Niveau de CO2 en ppm");
        $donnee9->setSalle($salle6);
        $donnee9->setSystemeAcquisition($sa5);
        $manager->persist($donnee9);

        $manager->flush();
    }
}