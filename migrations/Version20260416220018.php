<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260416220018 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE visitor_badge (id INT AUTO_INCREMENT NOT NULL, ip_address VARCHAR(45) NOT NULL, badge_code VARCHAR(50) NOT NULL, badge_name VARCHAR(100) NOT NULL, unlocked_at VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE visitor_stats (id INT AUTO_INCREMENT NOT NULL, ip_address VARCHAR(45) NOT NULL, xp INT NOT NULL, level INT NOT NULL, publications_count INT NOT NULL, comments_count INT NOT NULL, likes_given INT NOT NULL, likes_received INT NOT NULL, last_activity VARCHAR(255) NOT NULL, first_activity VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_5962635322FFD58C (ip_address), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE banned_ip CHANGE warning_count warning_count INT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE visitor_badge');
        $this->addSql('DROP TABLE visitor_stats');
        $this->addSql('ALTER TABLE banned_ip CHANGE warning_count warning_count INT DEFAULT 0 NOT NULL');
    }
}
