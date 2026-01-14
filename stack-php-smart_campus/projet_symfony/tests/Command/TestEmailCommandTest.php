<?php

namespace App\Tests\Command;

use App\Command\TestEmailCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mailer\MailerInterface;

/**
 * Tests unitaires pour TestEmailCommand
 */
class TestEmailCommandTest extends TestCase
{
    public function testExecuteSuccess(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())
            ->method('send');

        $command = new TestEmailCommand($mailer);
        $commandTester = new CommandTester($command);

        $exitCode = $commandTester->execute([]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Email envoyé avec succès', $commandTester->getDisplay());
    }

    public function testExecuteFailure(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())
            ->method('send')
            ->willThrowException(new \Exception('Erreur SMTP'));

        $command = new TestEmailCommand($mailer);
        $commandTester = new CommandTester($command);

        $exitCode = $commandTester->execute([]);

        $this->assertEquals(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Erreur lors de l\'envoi', $commandTester->getDisplay());
        $this->assertStringContainsString('Erreur SMTP', $commandTester->getDisplay());
    }

    public function testCommandConfiguration(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $command = new TestEmailCommand($mailer);

        $this->assertEquals('app:test-email', $command->getName());
        $this->assertStringContainsString('Test l\'envoi d\'email', $command->getDescription());
    }
}
