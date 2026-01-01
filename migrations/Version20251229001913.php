<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251229001913 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE rendez_vous RENAME INDEX fk_65e8aa0aed5ca9e6 TO IDX_65E8AA0AED5CA9E6');
        $this->addSql('ALTER TABLE rendez_vous RENAME INDEX fk_65e8aa0a4f31a84 TO IDX_65E8AA0A4F31A84');
        $this->addSql('ALTER TABLE services CHANGE description description LONGTEXT DEFAULT NULL, CHANGE duree_minutes duree_minutes INT NOT NULL, CHANGE is_active is_active TINYINT(1) NOT NULL, CHANGE created_at created_at DATETIME NOT NULL');
        $this->addSql('DROP INDEX idx_email ON users');
        $this->addSql('ALTER TABLE users ADD is_email_verified TINYINT(1) NOT NULL, ADD email_verification_token VARCHAR(255) DEFAULT NULL, CHANGE telephone telephone VARCHAR(20) NOT NULL, CHANGE adresse adresse LONGTEXT DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL, CHANGE is_active is_active TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE users RENAME INDEX email TO UNIQ_1483A5E9E7927C74');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE rendez_vous RENAME INDEX idx_65e8aa0aed5ca9e6 TO FK_65E8AA0AED5CA9E6');
        $this->addSql('ALTER TABLE rendez_vous RENAME INDEX idx_65e8aa0a4f31a84 TO FK_65E8AA0A4F31A84');
        $this->addSql('ALTER TABLE services CHANGE description description TEXT DEFAULT NULL, CHANGE duree_minutes duree_minutes INT DEFAULT 30, CHANGE is_active is_active TINYINT(1) DEFAULT 1, CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP');
        $this->addSql('ALTER TABLE users DROP is_email_verified, DROP email_verification_token, CHANGE telephone telephone VARCHAR(20) DEFAULT NULL, CHANGE adresse adresse TEXT DEFAULT NULL, CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP, CHANGE is_active is_active TINYINT(1) DEFAULT 1');
        $this->addSql('CREATE INDEX idx_email ON users (email)');
        $this->addSql('ALTER TABLE users RENAME INDEX uniq_1483a5e9e7927c74 TO email');
    }
}
