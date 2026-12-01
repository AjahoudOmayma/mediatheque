<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201123512 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE loan (id INT AUTO_INCREMENT NOT NULL, loaned_at DATETIME NOT NULL, due_at DATE NOT NULL, returned_at DATETIME DEFAULT NULL, renewals INT NOT NULL, member_id INT NOT NULL, copy_id INT NOT NULL, loan_site_id INT NOT NULL, return_site_id INT DEFAULT NULL, processed_by_id INT DEFAULT NULL, INDEX IDX_C5D30D037597D3FE (member_id), INDEX IDX_C5D30D03A8752772 (copy_id), INDEX IDX_C5D30D03D8F29832 (loan_site_id), INDEX IDX_C5D30D03E0950499 (return_site_id), INDEX IDX_C5D30D032FFD4FD3 (processed_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D037597D3FE FOREIGN KEY (member_id) REFERENCES member (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D03A8752772 FOREIGN KEY (copy_id) REFERENCES copy (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D03D8F29832 FOREIGN KEY (loan_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D03E0950499 FOREIGN KEY (return_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D032FFD4FD3 FOREIGN KEY (processed_by_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D037597D3FE');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D03A8752772');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D03D8F29832');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D03E0950499');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D032FFD4FD3');
        $this->addSql('DROP TABLE loan');
    }
}
