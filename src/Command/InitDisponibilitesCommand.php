<?php

namespace App\Command;

use App\Entity\Disponibilite;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:init-disponibilites',
    description: 'Initialise les disponibilités pour tous les jours de la semaine',
)]
class InitDisponibilitesCommand extends Command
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

        $jours = [
            'Lundi',
            'Mardi',
            'Mercredi',
            'Jeudi',
            'Vendredi',
            'Samedi'
        ];

        $repo = $this->entityManager->getRepository(Disponibilite::class);
        $created = 0;

        foreach ($jours as $jour) {
            $existing = $repo->findOneBy(['jourSemaine' => $jour]);

            if (!$existing) {
                $dispo = new Disponibilite();
                $dispo->setJourSemaine($jour);

                // Horaires spécifiques pour samedi
                if ($jour === 'Samedi') {
                    $dispo->setHeureDebut(new \DateTimeImmutable('09:00:00'));
                    $dispo->setHeureFin(new \DateTimeImmutable('13:00:00'));
                    $dispo->setQuotaMax(8); // Quota réduit pour samedi
                } else {
                    $dispo->setHeureDebut(new \DateTimeImmutable('09:00:00'));
                    $dispo->setHeureFin(new \DateTimeImmutable('17:00:00'));
                    $dispo->setQuotaMax(10);
                }

                $this->entityManager->persist($dispo);
                $created++;
                $io->writeln("Créé: $jour");
            } else {
                $io->writeln("Existe déjà: $jour");
            }
        }

        $this->entityManager->flush();

        $io->success("$created disponibilité(s) créée(s). Total: " . count($jours) . " jours configurés.");

        return Command::SUCCESS;
    }
}
