<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:fix-user-roles',
    description: 'Corrige les rôles des utilisateurs',
)]
class FixUserRolesCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $user = $this->userRepository->find(2);
        if ($user) {
            $user->setRoles(['ROLE_MEDECIN']);
            $this->entityManager->flush();
            $output->writeln('Rôles corrigés pour l\'utilisateur ID 2');
        } else {
            $output->writeln('Utilisateur ID 2 non trouvé');
        }

        return Command::SUCCESS;
    }
}