<?php

namespace App\Command;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\MailerInterface;

#[AsCommand(
    name: 'app:test-email',
    description: 'Test l\'envoi d\'email',
)]
class TestEmailCommand extends Command
{
    public function __construct(private MailerInterface $mailer)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = (new TemplatedEmail())
            ->from('no.reply.smart.campus.17@gmail.com')
            ->to('no.reply.smart.campus.17@gmail.com') // Envoyer à soi-même pour tester
            ->subject('Test - Smart Campus')
            ->text('Ceci est un email de test depuis Smart Campus');

        try {
            $this->mailer->send($email);
            $io->success('Email envoyé avec succès !');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors de l\'envoi : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
