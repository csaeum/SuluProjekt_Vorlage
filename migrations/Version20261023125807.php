<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261023125807 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE iw_sulu_tailwind_theme_config (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(64) NOT NULL, label VARCHAR(128) NOT NULL, tokens JSON NOT NULL, menu_config JSON NOT NULL, footer_config JSON NOT NULL, block_styles JSON NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, created_by INT DEFAULT NULL, changed_by INT DEFAULT NULL, UNIQUE INDEX UNIQ_64A7BB845E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE iw_sulu_tailwind_theme_webspace (id INT AUTO_INCREMENT NOT NULL, webspace_key VARCHAR(64) NOT NULL, theme_id INT NOT NULL, UNIQUE INDEX UNIQ_9B523011AE248174 (webspace_key), INDEX IDX_9B52301159027487 (theme_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE iw_sulu_tailwind_theme_webspace ADD CONSTRAINT FK_9B52301159027487 FOREIGN KEY (theme_id) REFERENCES iw_sulu_tailwind_theme_config (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE iw_sulu_tailwind_theme_webspace DROP FOREIGN KEY FK_9B52301159027487');
        $this->addSql('DROP TABLE iw_sulu_tailwind_theme_config');
        $this->addSql('DROP TABLE iw_sulu_tailwind_theme_webspace');
    }
}
