<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250813094437 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE avion ADD capacite_economy INT NOT NULL, ADD capacite_premium INT NOT NULL, ADD capacite_business INT NOT NULL, ADD capacite_first INT NOT NULL, CHANGE capacite capacite INT DEFAULT NULL');
        $this->addSql('ALTER TABLE reservation CHANGE total total DOUBLE PRECISION DEFAULT NULL, CHANGE classe classe VARCHAR(50) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reservation CHANGE total total DOUBLE PRECISION DEFAULT \'0\', CHANGE classe classe VARCHAR(50) DEFAULT \'economy\'');
        $this->addSql('ALTER TABLE avion DROP capacite_economy, DROP capacite_premium, DROP capacite_business, DROP capacite_first, CHANGE capacite capacite INT NOT NULL');
    }
}
