<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260415162244 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE `likes` (id INT AUTO_INCREMENT NOT NULL, ip_address VARCHAR(45) DEFAULT NULL, created_at DATETIME NOT NULL, publication_id INT DEFAULT NULL, commentaire_id INT DEFAULT NULL, INDEX IDX_49CA4E7D38B217A7 (publication_id), INDEX IDX_49CA4E7DBA9CD190 (commentaire_id), UNIQUE INDEX unique_like (ip_address, publication_id, commentaire_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE `likes` ADD CONSTRAINT FK_49CA4E7D38B217A7 FOREIGN KEY (publication_id) REFERENCES publication (id)');
        $this->addSql('ALTER TABLE `likes` ADD CONSTRAINT FK_49CA4E7DBA9CD190 FOREIGN KEY (commentaire_id) REFERENCES commentaire (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `likes` DROP FOREIGN KEY FK_49CA4E7D38B217A7');
        $this->addSql('ALTER TABLE `likes` DROP FOREIGN KEY FK_49CA4E7DBA9CD190');
        $this->addSql('DROP TABLE `likes`');
    }
}
