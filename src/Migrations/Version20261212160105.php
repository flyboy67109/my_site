<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261212160105 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        // New tables, matching the entities
        $this->addSql('CREATE TABLE sections (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE TABLE posts (id INT AUTO_INCREMENT NOT NULL, log LONGTEXT NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, post_date VARCHAR(255) NOT NULL, section_id INT NOT NULL, clicks INT NOT NULL, build_hours INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE TABLE images (id INT AUTO_INCREMENT NOT NULL, file_name VARCHAR(255) NOT NULL, post_date VARCHAR(255) NOT NULL, sections_id INT NOT NULL, image_description LONGTEXT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, username VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, login VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');

        // Copy the data, keeping ids so section_id references stay valid
        $this->addSql('INSERT INTO sections (id, title) SELECT id, Title FROM section');
        $this->addSql('INSERT INTO posts (id, log, title, slug, post_date, section_id, clicks, build_hours) SELECT id, Log, Title, Slug, PostDate, Section_id, Clicks, buildHours FROM post');
        $this->addSql('INSERT INTO images (id, file_name, post_date, sections_id, image_description) SELECT id, fileName, postDate, Sections_Id, imageDescription FROM image');
        $this->addSql("INSERT INTO user (id, username, password, login) SELECT id, username, password, '' FROM users");
    }

    public function postUp(Schema $schema) : void
    {
        $sm = $this->connection->getSchemaManager();

        // A dry run never creates the tables, so there is nothing to check
        if (!$sm->tablesExist(['posts', 'sections', 'images', 'user'])) {
            return;
        }

        // Refuse to call it done if any rows went missing
        foreach ([['post', 'posts'], ['section', 'sections'], ['image', 'images'], ['users', 'user']] as [$old, $new]) {
            $a = (int) $this->connection->fetchColumn("SELECT COUNT(*) FROM $old");
            $b = (int) $this->connection->fetchColumn("SELECT COUNT(*) FROM $new");
            if ($a !== $b) {
                throw new \RuntimeException("Row count mismatch: $old=$a, $new=$b");
            }
        }
    }

    public function down(Schema $schema) : void
    {
        $this->addSql('DROP TABLE images');
        $this->addSql('DROP TABLE posts');
        $this->addSql('DROP TABLE sections');
        $this->addSql('DROP TABLE user');
    }
}
