<?php

namespace App\Tests\Entity;

use App\Entity\Demande;
use App\Entity\Salle;
use App\Entity\SystemeAcquisition;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité Demande
 */
class DemandeTest extends TestCase
{
    public function testDemandeCreation(): void
    {
        $demande = new Demande();
        
        $this->assertNull($demande->getId());
        $this->assertNull($demande->getTypeDemande());
        $this->assertNull($demande->getStatut());
    }

    public function testSetAndGetTypeDemande(): void
    {
        $demande = new Demande();
        $demande->setTypeDemande('installation');
        
        $this->assertEquals('installation', $demande->getTypeDemande());
    }

    public function testSetAndGetDateDemande(): void
    {
        $demande = new Demande();
        $date = new \DateTime('2026-01-14');
        $demande->setDateDemande($date);
        
        $this->assertEquals($date, $demande->getDateDemande());
    }

    public function testSetAndGetStatut(): void
    {
        $demande = new Demande();
        $demande->setStatut('en-attente');
        
        $this->assertEquals('en-attente', $demande->getStatut());
    }

    public function testSetAndGetSalle(): void
    {
        $demande = new Demande();
        $salle = new Salle();
        $demande->setSalle($salle);
        
        $this->assertEquals($salle, $demande->getSalle());
    }

    public function testSetAndGetSystemeAcquisition(): void
    {
        $demande = new Demande();
        $sa = new SystemeAcquisition();
        $demande->setSystemeAcquisition($sa);
        
        $this->assertEquals($sa, $demande->getSystemeAcquisition());
    }

    public function testSystemeAcquisitionCanBeNull(): void
    {
        $demande = new Demande();
        $demande->setSystemeAcquisition(null);
        
        $this->assertNull($demande->getSystemeAcquisition());
    }

    public function testFluentInterface(): void
    {
        $demande = new Demande();
        $salle = new Salle();
        $date = new \DateTime();
        
        $result = $demande
            ->setTypeDemande('désinstallation')
            ->setDateDemande($date)
            ->setStatut('terminée')
            ->setSalle($salle);
        
        $this->assertInstanceOf(Demande::class, $result);
        $this->assertEquals('désinstallation', $demande->getTypeDemande());
    }
}
