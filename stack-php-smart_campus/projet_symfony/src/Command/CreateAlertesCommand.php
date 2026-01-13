<?php

namespace App\Command;

use App\Service\Alerte\AlerteGestion;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-alertes',
    description: 'Crée des alertes pour les salles dont les valeurs dépassent les seuils configurés',
)]
class CreateAlertesCommand extends Command
{
    public function __construct(
        private AlerteGestion $alerteGestion
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->info('Début de la création des alertes...');

        try {
            $this->alerteGestion->createAlertes();
            
            $io->success('Alertes créées avec succès !');
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur lors de la création des alertes : ' . $e->getMessage());
            
            return Command::FAILURE;
        }
    }
}
