<?php

declare(strict_types=1);

/*
 * This file is part of SuluProjekt_Vorlage.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261122105728 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the image origin table of the Tailwind theme bundle (credits and AI label)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE iw_sulu_tailwind_theme_media_origin (origin VARCHAR(32) NOT NULL, media_id INT NOT NULL, PRIMARY KEY (media_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE iw_sulu_tailwind_theme_media_origin ADD CONSTRAINT FK_28C95F97EA9FDD75 FOREIGN KEY (media_id) REFERENCES me_media (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE iw_sulu_tailwind_theme_media_origin DROP FOREIGN KEY FK_28C95F97EA9FDD75');
        $this->addSql('DROP TABLE iw_sulu_tailwind_theme_media_origin');
    }
}
