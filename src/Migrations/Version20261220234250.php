<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220234250 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The visits of the /doctrine page';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE visit (
                id INT AUTO_INCREMENT NOT NULL,
                worker INT NOT NULL,
                pid INT NOT NULL,
                coroutine INT NOT NULL,
                connection_id INT NOT NULL,
                visited_at DATETIME NOT NULL,
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE visit');
    }
}
