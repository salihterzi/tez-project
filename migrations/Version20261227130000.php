<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `student_profile.bayat_basis_bildirildi` — bayat buton bildiriminin oturum hakkı
 * (2026-12-27, `sessizlik-tasarimi-taslak.md` §3.3).
 *
 * NİYE AYRI BAYRAK: `secenek_hatirlatmasi_gonderildi` "yazdığın metni tanımadım" bildirimini
 * yönetiyor; bu ise "tanıdım ama bu soruya ait değil" bildirimini. Tek bayrağa bağlansaydı bir
 * bayat basış, öğrencinin serbest metin hakkını da harcardı.
 *
 * ÇIKIŞ NİYETİ BU SINIRIN DIŞINDA: bayat bir durdurma butonuna basış her seferinde karşılık
 * alır ve bu bayrağa hiç bakmaz (bkz. {@see \App\Enum\YanitTipi::BayatCikisNiyeti}) — bir çıkış
 * talebini oturum hakkıyla yutmak, jüri oturumu 01'in S1'inde bulunan "sessizce başarısız olan
 * çıkış" arızasının aynısı olurdu.
 *
 * {@see \App\Entity\StudentProfile::oturumuBaslat()} içinde sıfırlanır — her proaktif mesajla
 * birlikte öğrenci yeniden bir bildirim hakkı kazanır.
 */
final class Version20261227130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile.bayat_basis_bildirildi — bayat buton bildiriminin oturum hakkı '
            .'(çıkış niyeti bu sınırın dışındadır).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE student_profile ADD bayat_basis_bildirildi TINYINT(1) DEFAULT 0 NOT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile DROP bayat_basis_bildirildi');
    }
}
