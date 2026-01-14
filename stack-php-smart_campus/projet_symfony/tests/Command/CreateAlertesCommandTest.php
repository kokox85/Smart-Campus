<?php

namespace App\Tests\Command;

use App\Command\CreateAlertesCommand;
use App\Service\Alerte\AlerteGestion;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Tests unitaires pour CreateAlertesCommand
 */
class CreateAlertesCommandTest extends TestCase
{
    public function testExecuteSuccess(): void
    {
        $alerteGestion = $this->createMock(AlerteGestion::class);
        $alerteGestion->expects($this->once())
            ->method('createAlertes');

        $command = new CreateAlertesCommand($alerteGestion);
        $commandTester = new CommandTester($command);

        $exitCode = $commandTester->execute([]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Début de la création des alertes', $commandTester->getDisplay());
        $this->assertStringContainsString('Alertes créées avec succès', $commandTester->getDisplay());
    }

    public function testExecuteFailure(): void
    {
        $alerteGestion = $this->createMock(AlerteGestion::class);
        $alerteGestion->expects($this->once())
            ->method('createAlertes')
            ->willThrowException(new \Exception('Erreur de test'));

        $command = new CreateAlertesCommand($alerteGestion);
        $commandTester = new CommandTester($command);

        $exitCode = $commandTester->execute([]);

        $this->assertEquals(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Erreur lors de la création des alertes', $commandTester->getDisplay());
        $this->assertStringContainsString('Erreur de test', $commandTester->getDisplay());
    }

    public function testCommandConfiguration(): void
    {
        $alerteGestion = $this->createMock(AlerteGestion::class);
        $command = new CreateAlertesCommand($alerteGestion);

        $this->assertEquals('app:create-alertes', $command->getName());
        $this->assertStringContainsString('Crée des alertes', $command->getDescription());
    }
}
