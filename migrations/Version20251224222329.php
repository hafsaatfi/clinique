<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251224222329 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create default admin user';
    }

    public function up(Schema $schema): void
    {
        // Créer un compte admin par défaut
        $this->addSql("INSERT INTO user (email, roles, password, nom, prenom, telephone, is_active) VALUES ('admin@admin.com', '[\"ROLE_ADMIN\"]', '\$2y\$13\$p5AVaEk6NFr4k65e7xomJOLoXxHyw90EnUyOZ8LDm2/OY.y7NGtg2', 'Admin', 'System', '0123456789', 1)");
    }

    public function down(Schema $schema): void
    {
        // Supprimer le compte admin
        $this->addSql("DELETE FROM user WHERE email = 'admin@admin.com'");
    }
}
