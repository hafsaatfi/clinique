<?php

namespace App\Command;

use App\Entity\Specialite;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:populate-specialites',
    description: 'Populate the database with medical specialties',
)]
class PopulateSpecialitesCommand extends Command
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

        $specialites = [
            // Médecine générale
            ['nom' => 'Médecine générale', 'description' => 'Médecine générale et de famille'],
            ['nom' => 'Médecin généraliste', 'description' => 'Praticien de médecine générale'],
            ['nom' => 'Médecine de famille', 'description' => 'Médecine familiale'],

            // Spécialités médicales
            ['nom' => 'Cardiologie', 'description' => 'Spécialité des maladies du cœur'],
            ['nom' => 'Dermatologie', 'description' => 'Spécialité des maladies de la peau'],
            ['nom' => 'Endocrinologie', 'description' => 'Spécialité des glandes endocrines'],
            ['nom' => 'Gastro-entérologie', 'description' => 'Spécialité de l\'appareil digestif'],
            ['nom' => 'Pneumologie', 'description' => 'Spécialité des maladies respiratoires'],
            ['nom' => 'Néphrologie', 'description' => 'Spécialité des maladies du rein'],
            ['nom' => 'Neurologie', 'description' => 'Spécialité du système nerveux'],
            ['nom' => 'Rhumatologie', 'description' => 'Spécialité des maladies articulaires'],
            ['nom' => 'Hématologie', 'description' => 'Spécialité des maladies du sang'],
            ['nom' => 'Oncologie', 'description' => 'Spécialité du cancer'],
            ['nom' => 'Gériatrie', 'description' => 'Médecine des personnes âgées'],
            ['nom' => 'Médecine interne', 'description' => 'Médecine des maladies complexes'],
            ['nom' => 'Maladies infectieuses', 'description' => 'Spécialité des infections'],
            ['nom' => 'Allergologie', 'description' => 'Spécialité des allergies'],

            // Psychologie & système nerveux
            ['nom' => 'Psychiatrie', 'description' => 'Spécialité des troubles mentaux'],
            ['nom' => 'Neuropsychiatrie', 'description' => 'Neurologie et psychiatrie'],

            // Femme & enfant
            ['nom' => 'Gynécologie-obstétrique', 'description' => 'Médecine de la femme et grossesse'],
            ['nom' => 'Pédiatrie', 'description' => 'Médecine des enfants'],
            ['nom' => 'Néonatologie', 'description' => 'Médecine des nouveau-nés'],

            // ORL & sens
            ['nom' => 'Ophtalmologie', 'description' => 'Spécialité des yeux'],
            ['nom' => 'Oto-rhino-laryngologie (ORL)', 'description' => 'ORL et chirurgie cervico-faciale'],

            // Chirurgie
            ['nom' => 'Chirurgie générale', 'description' => 'Chirurgie générale'],
            ['nom' => 'Chirurgie orthopédique', 'description' => 'Chirurgie des os et articulations'],
            ['nom' => 'Chirurgie cardiovasculaire', 'description' => 'Chirurgie du cœur'],
            ['nom' => 'Neurochirurgie', 'description' => 'Chirurgie du système nerveux'],
            ['nom' => 'Chirurgie plastique', 'description' => 'Chirurgie plastique et reconstructrice'],
            ['nom' => 'Chirurgie pédiatrique', 'description' => 'Chirurgie des enfants'],

            // Autres spécialités
            ['nom' => 'Urologie', 'description' => 'Spécialité de l\'appareil urinaire'],
            ['nom' => 'Radiologie', 'description' => 'Imagerie médicale'],
            ['nom' => 'Anesthésie-réanimation', 'description' => 'Anesthésie et soins intensifs'],
            ['nom' => 'Médecine du travail', 'description' => 'Médecine professionnelle'],
            ['nom' => 'Médecine du sport', 'description' => 'Médecine sportive'],
            ['nom' => 'Médecine d\'urgence', 'description' => 'Médecine d\'urgence'],
            ['nom' => 'Médecine légale', 'description' => 'Médecine légale et expertises'],
            ['nom' => 'Radiothérapie', 'description' => 'Traitement par radiations'],
        ];

        $repo = $this->entityManager->getRepository(Specialite::class);
        $created = 0;

        foreach ($specialites as $specialiteData) {
            $existing = $repo->findOneBy(['nom' => $specialiteData['nom']]);

            if (!$existing) {
                $specialite = new Specialite();
                $specialite->setNom($specialiteData['nom']);
                $specialite->setDescription($specialiteData['description']);

                $this->entityManager->persist($specialite);
                $created++;
                $io->writeln("Créé: {$specialiteData['nom']}");
            } else {
                $io->writeln("Existe déjà: {$specialiteData['nom']}");
            }
        }

        $this->entityManager->flush();

        $io->success("$created spécialité(s) créée(s). Total: " . count($specialites) . " spécialités disponibles.");

        return Command::SUCCESS;
    }
}
