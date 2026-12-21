<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `kosum_gecmisi` — zamanlanmış işlerin koşum kaydı (2026-12-20, kullanıcı kararı).
 *
 * NİYE VAR: bu sistemin başarısızlık biçimi SESSİZ DURMA. Altı zamanlanmış iş altı ayrı
 * log dosyasına serbest metin yazıyordu; "dün gece ne koşmadı" sorusunu cevaplamak için
 * üç konteynerde üç dosya açmak gerekiyordu. 2026-11-10'da tam bu yaşandı — 5 gün boyunca
 * aynı hata loglandı, kimse görmedi.
 *
 * ENTITY YOK, HAM SQL: `oturum_mesaji` ve `islenen_webhook_mesaji` ile aynı desen. Tabloyu
 * hem PHP (console olay dinleyicisi) hem Python (bağlam yöneticisi) yazıyor; Doctrine
 * entity'si eklemek ORM yaşam döngüsüne sokmaktan başka bir şey getirmezdi.
 * KABUL EDİLEN BEDEL: `doctrine:schema:update --dump-sql` bu tabloyu da "DROP TABLE"
 * diye önerir (hâlihazırda dört tablo için öneriyor) — beklenen gürültü.
 *
 * ÜÇ DURUM AYIRT EDİLEBİLİR (bu yüzden satır BAŞTA açılıp SONDA kapanıyor):
 *   durum='basarili' + bitis_at dolu  → koştu, bitti
 *   durum='calisiyor' + eski baslangic_at → ÇÖKTÜ ya da asıldı (OOM, konteyner durdu)
 *   satır YOK                          → HİÇ BAŞLAMADI (cron tetiklemedi)
 * Yalnızca bitişte yazılsaydı üçüncü ile ikinci ayırt edilemezdi; değerlendirme komutu
 * 53.431 öğrenciyle `memory_limit=1024M` istiyor, yani OOM gerçek bir ihtimal.
 */
final class Version20261220120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'kosum_gecmisi tablosu — zamanlanmış işlerin başlangıç/bitiş/durum kaydı '
            .'(console olay dinleyicisi + Python bağlam yöneticisi yazar).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE kosum_gecmisi (
                id            INT AUTO_INCREMENT NOT NULL,
                is_adi        VARCHAR(64)  NOT NULL,
                baslangic_at  DATETIME     NOT NULL,
                bitis_at      DATETIME     DEFAULT NULL,
                durum         VARCHAR(16)  NOT NULL,
                cikis_kodu    SMALLINT     DEFAULT NULL,
                detay         JSON         DEFAULT NULL,
                hata_detay    TEXT         DEFAULT NULL,
                INDEX idx_kosum_gecmisi_is (is_adi, baslangic_at),
                INDEX idx_kosum_gecmisi_durum (durum, baslangic_at),
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE kosum_gecmisi');
    }
}
