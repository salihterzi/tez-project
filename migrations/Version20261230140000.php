<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Saat self-servisi — oturum hakkı bayrağı (2026-12-30).
 *
 * Öğrenci tek başına bir zaman dilimi adı yazarak beyanını güncelleyebiliyor; doz
 * mekanizmasının (`oturumda_sayi_yazildi`) birebir eşi. İki bayrak AYRI tutuluyor: dozunu
 * değiştiren öğrencinin aynı oturumda saatini değiştirememesi için gerekçe yok.
 *
 * Bayrak niçin var: onay mesajı günlük sayaçtan muaf olduğu için `Sabah → Akşam → Gece`
 * yazan öğrenci sınırsız giden mesaj üretebilirdi (dozdaki `3 → 5 → 2 → 7` deliğinin aynısı).
 */
final class Version20261230140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile.oturumda_dilim_yazildi — öğrencinin bu oturumda dilim adı yazarak '
            .'beyanını güncelleyip güncellemediği; oturum başına bir kez (doz bayrağının eşi).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile ADD oturumda_dilim_yazildi TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile DROP oturumda_dilim_yazildi');
    }
}
