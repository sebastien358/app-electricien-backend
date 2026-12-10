<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209142704 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE picture ADD url VARCHAR(255) NOT NULL, ADD testimonial_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE picture ADD CONSTRAINT FK_16DB4F891D4EC6B1 FOREIGN KEY (testimonial_id) REFERENCES testimonial (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_16DB4F891D4EC6B1 ON picture (testimonial_id)');
        $this->addSql('ALTER TABLE testimonial ADD rating INT NOT NULL, ADD name VARCHAR(50) NOT NULL, ADD work_type VARCHAR(40) NOT NULL, ADD testimonial VARCHAR(255) NOT NULL, ADD created_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE picture DROP FOREIGN KEY FK_16DB4F891D4EC6B1');
        $this->addSql('DROP INDEX IDX_16DB4F891D4EC6B1 ON picture');
        $this->addSql('ALTER TABLE picture DROP url, DROP testimonial_id');
        $this->addSql('ALTER TABLE testimonial DROP rating, DROP name, DROP work_type, DROP testimonial, DROP created_at');
    }
}
