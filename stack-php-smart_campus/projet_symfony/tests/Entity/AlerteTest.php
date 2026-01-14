<?php

namespace App\Tests\Entity;

use App\Entity\Alerte;
use App\Entity\Salle;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité Alerte
 */
class AlerteTest extends TestCase
{
    public function testAlerteCreation(): void
    {
        $alerte = new Alerte();
        
        $this->assertNull($alerte->getId());
        $this->assertNull($alerte->getNomCapteur());
    }

    public function testSetAndGetNomCapteur(): void
    {
        $alerte = new Alerte();
        $alerte->setNomCapteur('temp');
        
        $this->assertEquals('temp', $alerte->getNomCapteur());
    }

    public function testSetAndGetValeur(): void
    {
        $alerte = new Alerte();
        $alerte->setValeur(25.5);
        
        $this->assertEquals(25.5, $alerte->getValeur());
    }

    public function testSetAndGetCriticite(): void
    {
        $alerte = new Alerte();
        $alerte->setCriticite('critique');
        
        $this->assertEquals('critique', $alerte->getCriticite());
    }

    public function testSetAndGetDateCapture(): void
    {
        $alerte = new Alerte();
        $date = new \DateTime('2026-01-14');
        $alerte->setDateCapture($date);
        
        $this->assertEquals($date, $alerte->getDateCapture());
    }

    public function testSetAndGetTendance(): void
    {
        $alerte = new Alerte();
        $alerte->setTendance('haut');
        
        $this->assertEquals('haut', $alerte->getTendance());
    }

    public function testSetAndGetSalle(): void
    {
        $alerte = new Alerte();
        $salle = new Salle();
        $alerte->setSalle($salle);
        
        $this->assertEquals($salle, $alerte->getSalle());
    }

    public function testFluentInterface(): void
    {
        $alerte = new Alerte();
        $salle = new Salle();
        $date = new \DateTime();
        
        $result = $alerte
            ->setNomCapteur('co2')
            ->setValeur(1200.0)
            ->setCriticite('avertissement')
            ->setDateCapture($date)
            ->setTendance('bas')
            ->setSalle($salle);
        
        $this->assertInstanceOf(Alerte::class, $result);
        $this->assertEquals('co2', $alerte->getNomCapteur());
    }
}
