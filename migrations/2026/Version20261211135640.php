<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211135640 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'MT56213: Initialize dates in the conges table';
    }

    public function up(Schema $schema): void
    {
        $dbprefix = $_ENV['DATABASE_PREFIX'];

        $this->addSql("UPDATE {$dbprefix}conges SET `debut` = NULL WHERE `debut` <= '1900-01-01 00:00:00'");
        $this->addSql("UPDATE {$dbprefix}conges SET `fin` = NULL WHERE `fin` <= '1900-01-01 00:00:00'");
        $this->addSql("UPDATE {$dbprefix}conges SET `saisie` = NULL WHERE `saisie` <= '1900-01-01 00:00:00'");
        $this->addSql("UPDATE {$dbprefix}conges SET `modification` = NULL WHERE `modification` <= '1900-01-01 00:00:00'");
        $this->addSql("UPDATE {$dbprefix}conges SET `validation_n1` = NULL WHERE `validation_n1` <= '1900-01-01 00:00:00'");
        $this->addSql("UPDATE {$dbprefix}conges SET `validation` = NULL WHERE `validation` <= '1900-01-01 00:00:00'");
        $this->addSql("UPDATE {$dbprefix}conges SET `suppr_date` = NULL WHERE `suppr_date` <= '1900-01-01 00:00:00'");
    }

    public function down(Schema $schema): void
    {
        $dbprefix = $_ENV['DATABASE_PREFIX'];

        $this->addSql("UPDATE {$dbprefix}conges SET `debut` = '0000-00-00 00:00:00' WHERE `debut` IS NULL;");
        $this->addSql("UPDATE {$dbprefix}conges SET `fin` = '0000-00-00 00:00:00' WHERE `fin` IS NULL;");
        $this->addSql("UPDATE {$dbprefix}conges SET `saisie` = '0000-00-00 00:00:00' WHERE `saisie` IS NULL;");
        $this->addSql("UPDATE {$dbprefix}conges SET `modification` = '0000-00-00 00:00:00' WHERE `modification` IS NULL;");
        $this->addSql("UPDATE {$dbprefix}conges SET `validation_n1` = '0000-00-00 00:00:00' WHERE `validation_n1` IS NULL;");
        $this->addSql("UPDATE {$dbprefix}conges SET `validation` = '0000-00-00 00:00:00' WHERE `validation` IS NULL;");
        $this->addSql("UPDATE {$dbprefix}conges SET `suppr_date` = '0000-00-00 00:00:00' WHERE `suppr_date` IS NULL;");
    }
}
