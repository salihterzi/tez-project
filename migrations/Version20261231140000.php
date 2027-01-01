<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Sapma sorusu (İP-E) — üç kolon, 2026-12-31.
 *
 * Tasarım: {@see \App\Enum\ZamanGuncellemeDurumu} (durum makinesi ve niçinleri orada).
 *
 * NİÇİN ÜÇ KOLON, TEK DEĞİL:
 *   `zaman_guncelleme_durumu` — durum makinesi; "bir kez sorulur" kuralını tutan tek şey.
 *   `zaman_onerisi_dilim`     — REDDEDİLEN öneri. Olmadan "dilim değişti mi" sorulamaz,
 *                               dolayısıyla ret hiç yeniden kurulamazdı.
 *   `zaman_onerisi_sayisi`    — etik tavan (2). Sonuçtan bağımsız, her soruda artar.
 *
 * DURUM `NOT NULL DEFAULT 'yok'`: burada `NULL`'ın ayrı bir anlamı YOK — "öneri yok" zaten
 * `yok` ile ifade ediliyor. Bu, bu oturumdaki diğer üç kolondan bilinçli olarak FARKLI
 * (`calisilamayan_gunler`, `yanit_tipi`, `weekly_hours_available` — onlarda `NULL` "yanıt
 * alınmadı" demek ve `[]`/`'serbest_metin'`/varsayılan ile birleştirilmemeli). Ayrım şu:
 * oradakiler ÖĞRENCİDEN gelen veri, burası SİSTEMİN kendi durumu.
 */
final class Version20261231140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile: sapma sorusunun durum makinesi (zaman_guncelleme_durumu), '
            .'reddedilen öneri (zaman_onerisi_dilim) ve etik tavan sayacı (zaman_onerisi_sayisi).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE student_profile
                ADD zaman_guncelleme_durumu ENUM('yok','onerilecek','soruldu','reddedildi')
                    NOT NULL DEFAULT 'yok',
                ADD zaman_onerisi_dilim VARCHAR(16) DEFAULT NULL,
                ADD zaman_onerisi_sayisi SMALLINT NOT NULL DEFAULT 0
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile '
            .'DROP zaman_guncelleme_durumu, DROP zaman_onerisi_dilim, DROP zaman_onerisi_sayisi');
    }
}
