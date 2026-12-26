<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Doz düşürme ve sessizlik kaynağı izleri (2026-12-26, jüri oturumu 01'in S1/S2 bulguları).
 *
 * NİYE VAR: sistemin öğrenciye sunduğu korumalar (dozu düşürme, 1/2 hafta ara, süresiz
 * sessizlik) KODDA VARDI ama hiçbiri VERİ ÜRETMİYORDU — `weekly_hours_available` yalnızca son
 * değeri tutuyor, `silence_until` ise hangi daldan yazıldığını söylemiyordu. Bu yüzden
 * `Degerlendirme_Tasarimi` 4.4'ün maliyet göstergeleri üretilemiyordu ve jürinin "zarar
 * verdiğinizi hangi gözlenebilir sinyalden anlayacaksınız" sorusunun cevabı yoktu.
 *
 * ÜÇ SÜTUN, İKİ SİNYAL:
 *   weekly_hours_set_at + weekly_hours_kaynagi → "öğrenci dozunu dönemin kaçıncı haftasında,
 *       hangi yoldan düşürdü" (kaynak ayrımı şart: setter'ı anket import'u da çağırıyor ve
 *       53 binden fazla satır yazıyor — ayrım olmadan öğrencinin hamlesi görünmez)
 *   silence_kaynagi → "ara verme mi, süresiz sessizlik mi, açık çıkış mı" (4.4'ün tek
 *       tanımsız oranı yerine dört kategorili tablo; süre `silence_until` farkından çıkar)
 *
 * ZAMANLAMA: dönem başlangıcından (2027-02-23) ÖNCE girmeli. Dönem ortasında eklenirse seri
 * ikiye bölünür ve hafta hafta karşılaştırma yapılamaz.
 *
 * GERİYE DÖNÜK VERİ YOK: mevcut 53.431 satırda üç sütun da NULL kalır. `weekly_hours_available`
 * dolu ama `weekly_hours_kaynagi` NULL olan satır = "anket import'undan önce yazılmış, kaynağı
 * bilinmiyor" demektir; analizde `anket` ile BİRLEŞTİRİLMEMELİ.
 *
 * ENUM DİZGİLERİ: {@see \App\Enum\WeeklyHoursKaynagi} ve {@see \App\Enum\SessizlikKaynagi} ile
 * birebir aynı sırada tutuluyor (proje kuralı: elle yazılan enum dizgileri kaynağından sapıyor
 * — üç sapma bulundu, biri veri kaybı riskiydi).
 */
final class Version20261226120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile: weekly_hours_set_at + weekly_hours_kaynagi + silence_kaynagi '
            .'(doz düşürme ve sessizlik kaynağı izleri; jüri oturumu 01).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE student_profile
                ADD weekly_hours_set_at DATETIME DEFAULT NULL
                    COMMENT '(DC2Type:datetime_immutable)',
                ADD weekly_hours_kaynagi ENUM('anket','rakam','buton') DEFAULT NULL,
                ADD silence_kaynagi ENUM('zaman_dali','hatirlatma_72','serbest_cikis','arastirmaci') DEFAULT NULL
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE student_profile
                DROP weekly_hours_set_at,
                DROP weekly_hours_kaynagi,
                DROP silence_kaynagi
            SQL);
    }
}
