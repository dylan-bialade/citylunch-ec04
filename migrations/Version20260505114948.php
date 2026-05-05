<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260505114948 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE bag_items (id INT AUTO_INCREMENT NOT NULL, quantity INT NOT NULL, bag_id INT NOT NULL, product_id INT NOT NULL, INDEX IDX_1C28CBB06F5D8297 (bag_id), INDEX IDX_1C28CBB04584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE bags (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, courier_id INT NOT NULL, UNIQUE INDEX UNIQ_1ACE9C65E3D8151C (courier_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE couriers (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, first_name VARCHAR(80) NOT NULL, last_name VARCHAR(80) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_4272E150E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE products (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, type VARCHAR(20) NOT NULL, description LONGTEXT DEFAULT NULL, price NUMERIC(8, 2) NOT NULL, date DATE NOT NULL, available TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE bag_items ADD CONSTRAINT FK_1C28CBB06F5D8297 FOREIGN KEY (bag_id) REFERENCES bags (id)');
        $this->addSql('ALTER TABLE bag_items ADD CONSTRAINT FK_1C28CBB04584665A FOREIGN KEY (product_id) REFERENCES products (id)');
        $this->addSql('ALTER TABLE bags ADD CONSTRAINT FK_1ACE9C65E3D8151C FOREIGN KEY (courier_id) REFERENCES couriers (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bag_items DROP FOREIGN KEY FK_1C28CBB06F5D8297');
        $this->addSql('ALTER TABLE bag_items DROP FOREIGN KEY FK_1C28CBB04584665A');
        $this->addSql('ALTER TABLE bags DROP FOREIGN KEY FK_1ACE9C65E3D8151C');
        $this->addSql('DROP TABLE bag_items');
        $this->addSql('DROP TABLE bags');
        $this->addSql('DROP TABLE couriers');
        $this->addSql('DROP TABLE products');
    }
}
