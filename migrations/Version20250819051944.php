<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250819051944 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE reservation_historique (id INT AUTO_INCREMENT NOT NULL, reservation_id INT DEFAULT NULL, action VARCHAR(50) NOT NULL, donnees_avant JSON NOT NULL, donnees_apres JSON DEFAULT NULL, date_action DATETIME NOT NULL, utilisateur VARCHAR(255) DEFAULT NULL, INDEX IDX_8D151C58B83297E7 (reservation_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE reservation_historique ADD CONSTRAINT FK_8D151C58B83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reservation_historique DROP FOREIGN KEY FK_8D151C58B83297E7');
        $this->addSql('DROP TABLE reservation_historique');
    }
}
