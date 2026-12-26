<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `profil_degisiklik_gecmisi` — doz ve sessizlik değişimlerinin OLAY kaydı (2026-12-26,
 * kullanıcı kararı; jüri oturumu 01'in S1/S2 bulguları).
 *
 * NİYE OLAY TABLOSU, NİYE SÜTUN DEĞİL: ilk tasarım `student_profile`'a
 * `weekly_hours_set_at` + `weekly_hours_kaynagi` + `silence_kaynagi` sütunları koyuyordu;
 * kullanıcı itirazı üzerine geri alındı. O tasarım yalnızca SON değişimi tutuyordu, oysa
 * cevaplanması gereken sorular seriye bakıyor:
 *   - öğrenci dozunu kaç kez değiştirdi (salınım ≠ tek seferlik düşüş)
 *   - İLK düşüş ne zamandı — "doz düşürmek, kopmanın habercisi mi?" sorusu ilk düşüşe bakar
 *   - düşürdükten sonra geri yükseltti mi (son değere bakan bir sütunda bu öğrenci hiç
 *     düşürmemiş görünür)
 * 7 → 3 → 1 → 7 gezen bir öğrencide tek sütun yalnızca son 7'yi gösterirdi.
 *
 * Projede `preference_set_at` / `last_barrier_type_set_at` aynı "yalnızca son değer" desenini
 * kullanıyor; o desen bu alanlar için YETERSİZ bulundu. Bu tablo ileride o alanların geçmişini
 * de alabilecek biçimde (`alan` ayırıcısıyla) genel tutuldu.
 *
 * ENTITY YOK, HAM SQL: `oturum_mesaji`, `islenen_webhook_mesaji` ve `kosum_gecmisi` ile aynı
 * desen — yazan tek şey {@see \App\Service\ProfilDegisiklikGecmisi}, okuyan tek şey Python
 * analiz betikleri. ORM yaşam döngüsüne sokmak hiçbir şey getirmezdi.
 * KABUL EDİLEN BEDEL: `doctrine:schema:update --dump-sql` bu tabloyu da "DROP TABLE" diye
 * önerir (hâlihazırda dört tablo için öneriyor) — beklenen gürültü.
 *
 * DEĞERLER METİN OLARAK: `alan` iki farklı tipte veri taşıyor (gün sayısı enum'u ve tarih),
 * bu yüzden `eski_deger`/`yeni_deger` VARCHAR. Tip güvenliği yazıcı servisin iki ayrı
 * metodunda ({@see \App\Service\ProfilDegisiklikGecmisi::dozKaydet()} /
 * `sessizlikKaydet()`), tabloda değil.
 *
 * ANALİZDE DİKKAT: `kaynak='anket'` satırları öğrencinin HAMLESİ DEĞİLDİR (toplu içe aktarım,
 * dönem başında herkese bir kez). Doz düşürme sinyali hesaplanırken dışarıda bırakılmalı.
 */
final class Version20261226130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'profil_degisiklik_gecmisi tablosu — doz (weekly_hours_available) ve sessizlik '
            .'(silence_until) değişimlerinin olay kaydı; jüri oturumu 01.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE profil_degisiklik_gecmisi (
                id             INT AUTO_INCREMENT NOT NULL,
                student_id     INT          NOT NULL,
                alan           VARCHAR(32)  NOT NULL,
                eski_deger     VARCHAR(64)  DEFAULT NULL,
                yeni_deger     VARCHAR(64)  DEFAULT NULL,
                kaynak         VARCHAR(32)  DEFAULT NULL,
                olusturulan_at DATETIME     NOT NULL,
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);
        $this->addSql('CREATE INDEX idx_pdg_student_at ON profil_degisiklik_gecmisi (student_id, olusturulan_at)');
        $this->addSql('CREATE INDEX idx_pdg_alan_at ON profil_degisiklik_gecmisi (alan, olusturulan_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE profil_degisiklik_gecmisi');
    }
}
