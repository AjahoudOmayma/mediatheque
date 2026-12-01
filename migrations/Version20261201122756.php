<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201122756 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE member (id INT AUTO_INCREMENT NOT NULL, card_number VARCHAR(30) NOT NULL, phone VARCHAR(30) DEFAULT NULL, subscription_start DATE NOT NULL, subscription_end DATE NOT NULL, status VARCHAR(255) NOT NULL, user_id INT NOT NULL, plan_id INT NOT NULL, home_site_id INT NOT NULL, UNIQUE INDEX UNIQ_70E4FA78E4AF4C20 (card_number), UNIQUE INDEX UNIQ_70E4FA78A76ED395 (user_id), INDEX IDX_70E4FA78E899029B (plan_id), INDEX IDX_70E4FA78439DDD1E (home_site_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE member ADD CONSTRAINT FK_70E4FA78A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE member ADD CONSTRAINT FK_70E4FA78E899029B FOREIGN KEY (plan_id) REFERENCES subscription_plan (id)');
        $this->addSql('ALTER TABLE member ADD CONSTRAINT FK_70E4FA78439DDD1E FOREIGN KEY (home_site_id) REFERENCES site (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE member DROP FOREIGN KEY FK_70E4FA78A76ED395');
        $this->addSql('ALTER TABLE member DROP FOREIGN KEY FK_70E4FA78E899029B');
        $this->addSql('ALTER TABLE member DROP FOREIGN KEY FK_70E4FA78439DDD1E');
        $this->addSql('DROP TABLE member');
    }
}
