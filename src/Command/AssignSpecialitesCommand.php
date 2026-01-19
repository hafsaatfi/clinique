<?php

namespace App\Command;

use App\Entity\Specialite;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:assign-specialites',
    description: 'Assign specialties to existing doctors',
)]
class AssignSpecialitesCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        // No arguments needed
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $userRepo = $this->entityManager->getRepository(User::class);
        $specialiteRepo = $this->entityManager->getRepository(Specialite::class);

        // Récupérer tous les médecins sans spécialité
        $medecins = $userRepo->createQueryBuilder('u')
            ->where('u.roles LIKE :role')
            ->andWhere('u.specialite IS NULL')
            ->setParameter('role', '%ROLE_MEDECIN%')
            ->getQuery()
            ->getResult();

        if (empty($medecins)) {
            $io->success('Tous les médecins ont déjà une spécialité assignée.');
            return Command::SUCCESS;
        }

        // Récupérer quelques spécialités populaires
        $specialites = $specialiteRepo->findBy(['nom' => [
            'Médecine générale',
            'Cardiologie',
            'Dermatologie',
            'Gynécologie-obstétrique',
            'Pédiatrie'
        ]]);

        if (empty($specialites)) {
            $io->error('Aucune spécialité trouvée. Veuillez d\'abord exécuter la commande app:populate-specialites.');
            return Command::FAILURE;
        }

        $assigned = 0;
        foreach ($medecins as $medecin) {
            // Assigner une spécialité au hasard parmi les spécialités disponibles
            $specialite = $specialites[array_rand($specialites)];
            $medecin->setSpecialite($specialite);

            $io->writeln("Assigné {$specialite->getNom()} à {$medecin->getNom()} {$medecin->getPrenom()}");
            $assigned++;
        }

        $this->entityManager->flush();

        $io->success("$assigned médecin(s) se sont vu assigner une spécialité.");

        return Command::SUCCESS;
    }
}