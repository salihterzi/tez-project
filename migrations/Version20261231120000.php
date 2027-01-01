<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Gün ekseninde beyan: çalışılamayan günler (veto) — 2026-12-31, İP-D2.
 *
 * Tasarım ve ölçümler: `reports/zamanlama-uygulama-listesi.md` §9b.
 *
 * NİÇİN: gün ekseninde öğrencinin HİÇ beyanı yoktu — anket yalnızca KAÇ gün soruyordu,
 * *hangi* günler sorusunu tamamen sistem yanıtlıyordu. Ölçüldü: gün satırlarının yalnızca
 * %14,4'ü bireysel, listenin 4.–7. sıraları HİÇ bireysel değil, öğrencilerin %57,3'ü için
 * liste baştan sona popülasyon. Buna karşılık Günlük Kontrol mesajı "bugün çalışma
 * günlerinden biri" diye bir İDDİA kuruyordu ve çoğu öğrenci için dayanağı yoktu.
 *
 * NULL İLE BOŞ DİZİ AYNI ŞEY DEĞİL — analizde birleştirilmemeli:
 *   `NULL` = Soru 6 yanıtlanmadı (eksik veri)
 *   `[]`   = "Kısıtım yok" işaretlendi (BEYAN EDİLMİŞ kategori)
 * Aynı tuzak `weekly_hours_kaynagi = NULL` ve `yanit_tipi = NULL` için de kayıtlı.
 */
final class Version20261231120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile.calisilamayan_gunler — öğrencinin anket Soru 6\'da işaretlediği, '
            .'ders çalışmasının mümkün olmadığı günler; Günlük Kontrol ve T1-T4 kanallarında '
            .'gönderim süzgeci olarak kullanılır.';
    }

    public function up(Schema $schema): void
    {
        // `observed_days` ile AYNI desen: JSON, nullable, PHP okur.
        // FARKI: `observed_days`'i Python YAZAR, bunu anket içe aktarımı (PHP) yazar.
        $this->addSql('ALTER TABLE student_profile ADD calisilamayan_gunler JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile DROP calisilamayan_gunler');
    }
}
