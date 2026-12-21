-- ===========================================================================
-- BİZİM MSSQL SUNUCUMUZDA ÇALIŞTIRILIR — kym_db kurulumu + yazıcı yetkisi
-- (2026-12-20)
--
-- Senaryo: KAYNAK BİZE YAZAR (push). Biz kaynağa bağlanmıyoruz; bu yüzden burada
-- linked server TANIMLANMAZ — onu kaynak ekibi kendi tarafında kuracak
-- (bkz. resource/02-kaynak-tarafi.md).
--
-- SIRA:
--   § 1  veritabanı            (bir kez)
--   § 2  tablolar              (bir kez; şema değişirse yeniden)
--   § 3  yazıcı giriş + yetki  (bir kez)
--   § 4  doğrulama
--
-- PAROLAYI DEĞİŞTİR: <<<...>>> yer tutucuları gerçek değerlerle doldurulmalı.
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- § 1. VERİTABANI
-- ---------------------------------------------------------------------------
-- TÜRKÇE HARMAN ŞART: varsayılan harmanda "İ/ı/ş/ğ" karşılaştırmaları yanlış sonuç
-- verir. MySQL tarafındaki utf8mb4_unicode_ci'nin karşılığı budur.
IF DB_ID(N'kym_db') IS NULL
    CREATE DATABASE kym_db COLLATE Turkish_CI_AS;
GO
USE kym_db;
GO

-- ---------------------------------------------------------------------------
-- § 2. TABLOLAR
-- ---------------------------------------------------------------------------
-- TÜRKÇE: tüm metin kolonları NVARCHAR. VARCHAR kullanılırsa sunucunun code
-- page'ine göre "Ö/ğ/ş/İ" SESSİZCE "?" olur. Mevcut `materyal_tipi` değerleri bunu
-- zorunlu kılıyor: "Etkileşimli İçerik", "Çıkmış Sınav Soruları AÖF Yaz Okulu"...
--
-- `islem_zamani` DATETIME2(0): hedef MySQL kolonu DATETIME (saniye çözünürlüğü).
-- Daha ince çözünürlük aktarımda sessizce yuvarlanırdı.
--
-- `unite_no` TİP FARKI: materyal tarafında tek sayı, deneme sınavı tarafında JSON
-- olabilir. İkisi de NVARCHAR alınıyor; dönüşüm `python/mssql_aktarim.py`de yapılıyor,
-- çünkü hedef tipler farklı (smallint vs json).
--
-- `id` BİRİNCİL ANAHTAR: kaynağın idempotens deseninin dayanağı. Silmeden ikinci kez
-- yazılırsa PK ihlali verir ve INSERT'in tamamı geri alınır — iş yeniden
-- çalıştırılabilir olsun diye kaynak önce o günü silmek ZORUNDA
-- (bkz. resource/02-kaynak-tarafi.md § 3.1).

DROP TABLE IF EXISTS dbo.materyal_erisim;
GO
CREATE TABLE dbo.materyal_erisim (
    id              BIGINT          NOT NULL PRIMARY KEY,
    takma_kimlik    NVARCHAR(64)    NOT NULL,
    bolum_kodu      NVARCHAR(20)    NULL,
    yil             SMALLINT        NOT NULL,
    donem           SMALLINT        NOT NULL,
    ders_kodu       NVARCHAR(20)    NOT NULL,
    etkilesim_tipi  NVARCHAR(50)    NULL,
    materyal_tipi   NVARCHAR(100)   NULL,
    unite_no        NVARCHAR(50)    NULL,
    islem_zamani    DATETIME2(0)    NOT NULL
);
GO
CREATE INDEX IX_materyal_kapsam  ON dbo.materyal_erisim (yil, donem, islem_zamani);
CREATE INDEX IX_materyal_kimlik  ON dbo.materyal_erisim (takma_kimlik);
GO

DROP TABLE IF EXISTS dbo.deneme_sinav;
GO
CREATE TABLE dbo.deneme_sinav (
    id              BIGINT          NOT NULL PRIMARY KEY,
    takma_kimlik    NVARCHAR(64)    NOT NULL,
    bolum_kodu      NVARCHAR(20)    NULL,
    yil             SMALLINT        NOT NULL,
    donem           SMALLINT        NOT NULL,
    ders_kodu       NVARCHAR(20)    NOT NULL,
    etkilesim_tipi  NVARCHAR(50)    NULL,
    materyal_tipi   NVARCHAR(100)   NULL,
    unite_no        NVARCHAR(MAX)   NULL,  -- JSON olabilir (kullanıcı notu)
    islem_zamani    DATETIME2(0)    NOT NULL
);
GO
CREATE INDEX IX_deneme_kapsam ON dbo.deneme_sinav (yil, donem, islem_zamani);
CREATE INDEX IX_deneme_kimlik ON dbo.deneme_sinav (takma_kimlik);
GO

-- ---------------------------------------------------------------------------
-- ogrenci — künye. DİKKAT: `ad`, `soyad`, `telefon` VAR, yani bu çıkarım
-- KİMLİK BELİRLEYİCİ kişisel veri taşıyor (takma kimlik yalnızca öğrenci
-- NUMARASINI gizliyor). KVKK açısından `materyal_erisim`den farklı bir sınıf.
--
-- `dogum_tarihi` YOK, yerine `yas` geliyor — hedefteki `ogrenci.dogum_tarihi`
-- NOT NULL ve PERSONA yalnızca ondan türetiliyor (bkz. CLAUDE.md). Yaş bir
-- ANLIK GÖRÜNTÜ; "dönem başına göre yaş" ondan geriye hesaplanamaz.
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS dbo.ogrenci;
GO
CREATE TABLE dbo.ogrenci (
    takma_kimlik    NVARCHAR(64)    NOT NULL PRIMARY KEY,
    ad              NVARCHAR(100)   NULL,
    soyad           NVARCHAR(100)   NULL,
    telefon         NVARCHAR(20)    NULL,
    bolum_kodu      NVARCHAR(20)    NULL,
    bolum_adi       NVARCHAR(200)   NULL,
    ogrenci_tipi    NVARCHAR(50)    NULL,
    kayit_turu      NVARCHAR(50)    NULL,
    sinif           SMALLINT        NULL,
    yariyil         SMALLINT        NULL,
    yas             SMALLINT        NULL,
    cinsiyet        NVARCHAR(10)    NULL
);
GO
CREATE INDEX IX_ogrenci_bolum ON dbo.ogrenci (bolum_kodu);
CREATE INDEX IX_ogrenci_sinif ON dbo.ogrenci (sinif);
GO

-- ---------------------------------------------------------------------------
-- ogrenci_aktiflik — öğrencinin zaman içindeki aktiflik durumu.
-- Hedefte KARŞILIĞI YOK. KARARLAR'da (2026-11-12) "kayıt dondurma kayıtları"
-- bilinçli olarak talep DIŞINDA bırakılmıştı; bu tablo fiilen o bilgiyi getiriyor.
-- Tutulursa aktif gün oranının PAYDASINI düzeltmekte kullanılabilir.
--
-- Birincil anahtar (takma_kimlik, durum_tarihi) VARSAYIM — kaynakta bir `id`
-- olup olmadığı bilinmiyor; aynı gün iki durum kaydı varsa bu kısıt patlar.
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS dbo.ogrenci_aktiflik;
GO
CREATE TABLE dbo.ogrenci_aktiflik (
    takma_kimlik    NVARCHAR(64)    NOT NULL,
    durum_tarihi    DATE            NOT NULL,
    aktif_mi        BIT             NULL,
    CONSTRAINT PK_ogrenci_aktiflik PRIMARY KEY (takma_kimlik, durum_tarihi)
);
GO

-- ---------------------------------------------------------------------------
-- § 3. YAZICI GİRİŞ VE YETKİ — kaynak ekibine verilecek kimlik
-- ---------------------------------------------------------------------------
-- EN DAR YETKİ: yalnızca `kym_db`nin dört tablosunda SELECT/INSERT/DELETE.
--   - DELETE gerekli, çünkü idempotens deseni "o günü sil, yeniden yaz"
--     (bkz. resource/02-kaynak-tarafi.md). Onsuz ikinci koşum PK ihlaliyle düşer.
--   - SELECT gerekli, çünkü kaynak kendi yazdığını doğrulamak isteyecek.
--   - UPDATE/DDL/başka veritabanı YOK.
--
-- `whatsapp_messenger` (MySQL) bu kimlikle ERİŞİLEMEZ — ayrı sunucu, ayrı kimlik.
-- Gerçek öğrenci profilleri, mesaj geçmişi ve telefon numaraları orada; `kym_db`
-- bir karantina.
IF NOT EXISTS (SELECT 1 FROM sys.server_principals WHERE name = N'kaynak_yazici')
    CREATE LOGIN kaynak_yazici WITH PASSWORD = N'<<<GUCLU_PAROLA>>>',
        CHECK_POLICY = ON, DEFAULT_DATABASE = kym_db;
GO

USE kym_db;
GO
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'kaynak_yazici')
    CREATE USER kaynak_yazici FOR LOGIN kaynak_yazici;
GO

GRANT SELECT, INSERT, DELETE ON dbo.materyal_erisim  TO kaynak_yazici;
GRANT SELECT, INSERT, DELETE ON dbo.deneme_sinav     TO kaynak_yazici;
GRANT SELECT, INSERT, DELETE ON dbo.ogrenci          TO kaynak_yazici;
GRANT SELECT, INSERT, DELETE ON dbo.ogrenci_aktiflik TO kaynak_yazici;
GO

-- Künye tabloları haftada bir TAM tazeleniyor. `TRUNCATE` DDL sayıldığı için
-- yukarıdaki DELETE yetkisi onu KAPSAMAZ; kaynak ekibi TRUNCATE kullanacaksa
-- ek yetki gerekir. Vermemek daha güvenli — `DELETE FROM` da aynı işi görür,
-- yalnızca daha yavaştır (53 bin satır için önemsiz).
-- İstenirse: GRANT ALTER ON dbo.ogrenci TO kaynak_yazici;  -- TRUNCATE için
GO

-- ---------------------------------------------------------------------------
-- § 4. DOĞRULAMA
-- ---------------------------------------------------------------------------
-- Tablolar ve satır sayıları
SELECT s.name + '.' + t.name AS tablo, p.rows AS satir
FROM sys.tables t
JOIN sys.schemas s   ON s.schema_id = t.schema_id
JOIN sys.partitions p ON p.object_id = t.object_id AND p.index_id IN (0, 1)
ORDER BY 1;

-- Harman Türkçe mi
SELECT name, collation_name FROM sys.databases WHERE name = N'kym_db';

-- Yazıcının yetkileri (fazlası OLMAMALI)
SELECT OBJECT_NAME(major_id) AS tablo, permission_name, state_desc
FROM sys.database_permissions
WHERE grantee_principal_id = USER_ID(N'kaynak_yazici')
ORDER BY 1, 2;
GO

-- Türkçe karakter gidiş-dönüş testi (NVARCHAR + Turkish_CI_AS doğru mu)
INSERT INTO dbo.ogrenci (takma_kimlik, ad, soyad, bolum_adi, sinif, yas, cinsiyet)
VALUES (N'999999999', N'İsmail', N'Çağlayan', N'Yönetim Bilişim Sistemleri Bölümü', 3, 22, N'E');
SELECT ad, soyad, bolum_adi FROM dbo.ogrenci WHERE takma_kimlik = N'999999999';
DELETE FROM dbo.ogrenci WHERE takma_kimlik = N'999999999';
GO
