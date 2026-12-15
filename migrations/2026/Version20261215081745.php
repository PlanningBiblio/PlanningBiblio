<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215081745 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'MT56366: Set default value to personnel::temps when the original value is not valid';
    }

    public function up(Schema $schema): void
    {
        $dbprefix = $_ENV['DATABASE_PREFIX'];

        $this->addSql("UPDATE `{$dbprefix}personnel` SET `temps` = '[]' WHERE json_valid(`temps`) = 0;");
    }

    public function down(Schema $schema): void
    {
    }
}
