<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Initial migration for User entity
 */
final class Version20250114000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create users table with validation constraints';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE users (
            id INT AUTO_INCREMENT NOT NULL, 
            login VARCHAR(8) NOT NULL, 
            phone VARCHAR(8) NOT NULL, 
            pass VARCHAR(8) NOT NULL, 
            role VARCHAR(10) DEFAULT "user" NOT NULL, 
            PRIMARY KEY(id), 
            UNIQUE KEY unique_login_pass (login, pass)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE users');
    }
}