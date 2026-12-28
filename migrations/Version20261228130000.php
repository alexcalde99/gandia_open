<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Añade la columna `name` a `user` (perfil editable del administrador).
 */
final class Version20261228130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Añade name a user para la edición del perfil del administrador';
    }

    public function up(Schema $schema): void
    {
        // El DEFAULT '' es el que declara el mapping y, además, evita que la sentencia falle
        // al añadir una columna NOT NULL a una tabla que ya tiene filas (SQLite y MySQL estricto).
        $this->addSql("ALTER TABLE `user` ADD name VARCHAR(120) NOT NULL DEFAULT ''");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` DROP name');
    }
}
