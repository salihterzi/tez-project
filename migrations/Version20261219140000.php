<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * MSSQL kurumsal çıkarımının karşılanması için şema hazırlığı (2026-12-19, kullanıcı kararı).
 *
 * Kaynak `kym_db.ham.ogrenci` şu alanları veriyor: takma_kimlik, ad, soyad, telefon,
 * bolum_kodu, bolum_adi, ogrenci_tipi, kayit_turu, sinif, yariyil, yas, cinsiyet.
 * Yedisinin hedefte karşılığı yoktu; "hepsi saklansın" kararı verildi — `sinif` ve
 * `bolum_kodu` zaten ŞART, çünkü birincil örneklem seçimi (3. sınıf / YBS) onlara dayanıyor
 * ve KARARLAR'daki "hedef bölüm belirsizliği" (YBS mi kurum geneli mi) bu kolonla çözülecek.
 */
final class Version20261219140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'ogrenci: yedi kurumsal alan eklendi + dogum_tarihi nullable (kaynak yas veriyor); '
            .'sinav_sonucu: puan/sure/dogru/yanlis/bos/soru_sayisi nullable (deneme_sinav çıkarımı '
            .'bu alanları içermiyor).';
    }

    public function up(Schema $schema): void
    {
        // --- ogrenci: kurumsal çıkarımın yedi alanı ---------------------------------
        // Hepsi NULL: mevcut 53.431 satırda karşılıkları yok ve aktarım gelene kadar
        // doldurulamaz. NOT NULL yapmak mevcut veriyi geçersiz kılardı.
        $this->addSql(<<<'SQL'
            ALTER TABLE ogrenci
                ADD bolum_kodu   VARCHAR(20)  DEFAULT NULL,
                ADD bolum_adi    VARCHAR(200) DEFAULT NULL,
                ADD ogrenci_tipi VARCHAR(50)  DEFAULT NULL,
                ADD kayit_turu   VARCHAR(50)  DEFAULT NULL,
                ADD sinif        SMALLINT     DEFAULT NULL,
                ADD yariyil      SMALLINT     DEFAULT NULL,
                ADD yas          SMALLINT     DEFAULT NULL
            SQL);

        // Örneklem seçimi bu iki kolon üzerinden filtreleyecek (3. sınıf, bölüm kodu).
        $this->addSql('CREATE INDEX idx_ogrenci_sinif ON ogrenci (sinif)');
        $this->addSql('CREATE INDEX idx_ogrenci_bolum_kodu ON ogrenci (bolum_kodu)');

        // --- dogum_tarihi artık NULL olabilir ---------------------------------------
        // NİYE (2026-12-19, kullanıcı kararı): kaynak çıkarımı `dogum_tarihi` VERMİYOR,
        // yerine anlık `yas` veriyor. Persona ({@see \App\Service\PersonaResolver}) bundan
        // sonra önce `yas`a bakacak. Kolonu NOT NULL bırakmak, yeni öğrenciler için UYDURMA
        // tarih yazmayı zorunlu kılardı — `app:generate-missing-ogrenciler` bugün tam olarak
        // bunu yapıyor (RASTGELE doğum tarihi), yani mevcut 53.431 öğrencinin personası zaten
        // gürültü. Gerçek `yas`a geçmek iyileştirme; uydurma tarihi kalıcılaştırmak değil.
        //
        // MEVCUT VERİ ETKİLENMEZ: bu satırların `dogum_tarihi`si yerinde kalır ve
        // PersonaResolver `yas` yoksa ondan hesaplamaya devam eder (geriye dönük uyumluluk).
        $this->addSql('ALTER TABLE ogrenci CHANGE dogum_tarihi dogum_tarihi DATE DEFAULT NULL');

        // --- sinav_sonucu: puan alanları nullable ------------------------------------
        // NİYE: kaynak `kym_db.ham.deneme_sinav` yalnızca şu alanları taşıyor —
        // id, takma_kimlik, bolum_kodu, yil, donem, ders_kodu, etkilesim_tipi,
        // materyal_tipi, unite_no, islem_zamani. Puan/süre/doğru/yanlış/boş/soru sayısı YOK.
        //
        // ERİŞİM SAYIMI ETKİLENMEZ: T1-T4 bu tablodan yalnızca `ogrenci_no` ve
        // `islem_zamani` okuyor (bkz. python/ogrenci_erisim_ozeti.py — erişim =
        // materyal_erisim_log ∪ sinav_sonucu). Puan tabanlı eşik kalibrasyonu
        // (python/t2_esik_kalibrasyonu.py) mevcut (2024,2) verisiyle yapılmaya devam eder.
        //
        // `uniteler` DIŞARIDA: kaynaktaki `unite_no` deneme sınavı tarafında JSON olabiliyor
        // (kullanıcı notu), yani o kolon doldurulabilir — NOT NULL kalıyor.
        $this->addSql(<<<'SQL'
            ALTER TABLE sinav_sonucu
                CHANGE puan        puan        SMALLINT DEFAULT NULL,
                CHANGE sure        sure        INT      DEFAULT NULL,
                CHANGE dogru       dogru       SMALLINT DEFAULT NULL,
                CHANGE yanlis      yanlis      SMALLINT DEFAULT NULL,
                CHANGE bos         bos         SMALLINT DEFAULT NULL,
                CHANGE soru_sayisi soru_sayisi SMALLINT DEFAULT NULL
            SQL);
    }

    public function down(Schema $schema): void
    {
        // GERİ ALMA VERİ KAYBETTİRİR — bu yüzden otomatik çalıştırılmamalı.
        // `dogum_tarihi`si NULL olan satırlar NOT NULL'a dönerken patlar; önce doldurulmalı.
        $this->addSql(<<<'SQL'
            ALTER TABLE sinav_sonucu
                CHANGE puan        puan        SMALLINT NOT NULL,
                CHANGE sure        sure        INT      NOT NULL,
                CHANGE dogru       dogru       SMALLINT NOT NULL,
                CHANGE yanlis      yanlis      SMALLINT NOT NULL,
                CHANGE bos         bos         SMALLINT NOT NULL,
                CHANGE soru_sayisi soru_sayisi SMALLINT NOT NULL
            SQL);
        $this->addSql('ALTER TABLE ogrenci CHANGE dogum_tarihi dogum_tarihi DATE NOT NULL');
        $this->addSql('DROP INDEX idx_ogrenci_bolum_kodu ON ogrenci');
        $this->addSql('DROP INDEX idx_ogrenci_sinif ON ogrenci');
        $this->addSql(<<<'SQL'
            ALTER TABLE ogrenci
                DROP bolum_kodu, DROP bolum_adi, DROP ogrenci_tipi,
                DROP kayit_turu, DROP sinif, DROP yariyil, DROP yas
            SQL);
    }
}
