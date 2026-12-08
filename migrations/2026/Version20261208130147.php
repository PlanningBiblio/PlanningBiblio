<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208130147 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'MT55630: Make select_abs.notification_workflow non-nullable';
    }

    public function up(Schema $schema): void
    {
        $dbprefix = $_ENV['DATABASE_PREFIX'];

        $this->addSql("UPDATE {$dbprefix}select_abs SET notification_workflow = 'A' WHERE notification_workflow IS NULL");
        $this->addSql("ALTER TABLE {$dbprefix}select_abs MODIFY COLUMN notification_workflow char(1) NOT NULL DEFAULT 'A'");
    }

    public function down(Schema $schema): void
    {
        $dbprefix = $_ENV['DATABASE_PREFIX'];

        $this->addSql("ALTER TABLE {$dbprefix}select_abs MODIFY COLUMN notification_workflow char(1) NULL DEFAULT NULL");
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
