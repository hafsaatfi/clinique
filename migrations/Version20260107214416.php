<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107214416 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Supprimer le champ prix de la table specialite car le prix est maintenant géré par médecin';
    }

    public function up(Schema $schema): void
    {
        // Supprimer le champ prix de la table specialite
        $this->addSql('ALTER TABLE specialite DROP prix');
    }

    public function down(Schema $schema): void
    {
        // Remettre le champ prix dans la table specialite
        $this->addSql('ALTER TABLE specialite ADD prix NUMERIC(10, 2) DEFAULT NULL');
    }
}
