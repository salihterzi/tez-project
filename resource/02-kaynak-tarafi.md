# Kaynak tarafı — veri aktarım talimatı

Bu belge, kurumsal veriyi **araştırma veritabanına yazacak** taraf içindir.
Araştırma tarafı kaynağa bağlanmaz; veriyi kaynak taraf yazar.

---

## 1. Bağlantı bilgileri

| | Değer |
|---|---|
| Sunucu | `<<<ARASTIRMA_SUNUCU_ADRESI>>>,1433` |
| Veritabanı | `kym_db` |
| Giriş | `kaynak_yazici` |
| Parola | *ayrı kanaldan iletilecek* |
| Yetki | `kym_db`nin dört tablosunda `SELECT, INSERT, DELETE` — başka hiçbir şey |

Bağlantı testi:
```sql
SELECT COUNT(*) FROM kym_db.dbo.materyal_erisim;
```

---

## 2. Hedef tablolar

Dördü de `kym_db.dbo` şemasında. Metin kolonları **`NVARCHAR`**, veritabanı harmanı
**`Turkish_CI_AS`** — Türkçe karakterler (`İ ı ş ğ ç ö ü`) için ikisi de gerekli.
`VARCHAR` ile yazılırsa karakterler **sessizce** `?` olur.

### `materyal_erisim` ve `deneme_sinav` (aynı yapı)

| Kolon | Tip | Not |
|---|---|---|
| `id` | `BIGINT` | **birincil anahtar** — kaynaktaki `id` birebir aktarılmalı |
| `takma_kimlik` | `NVARCHAR(64)` | öğrenci kimliği |
| `bolum_kodu` | `NVARCHAR(20)` | |
| `yil` | `SMALLINT` | **aşağıdaki uyarıya bakın** |
| `donem` | `SMALLINT` | |
| `ders_kodu` | `NVARCHAR(20)` | |
| `etkilesim_tipi` | `NVARCHAR(50)` | |
| `materyal_tipi` | `NVARCHAR(100)` | |
| `unite_no` | `NVARCHAR(50)` / `NVARCHAR(MAX)` | materyal: tek sayı · deneme sınavı: JSON olabilir |
| `islem_zamani` | `DATETIME2(0)` | **saniye çözünürlüğü** — daha incesi aktarımda yuvarlanır |

### `ogrenci`

`takma_kimlik` (PK), `ad`, `soyad`, `telefon`, `bolum_kodu`, `bolum_adi`,
`ogrenci_tipi`, `kayit_turu`, `sinif`, `yariyil`, `yas`, `cinsiyet`

### `ogrenci_aktiflik`

`takma_kimlik` + `durum_tarihi` (bileşik PK), `aktif_mi` (`BIT`)

> ⚠️ Bileşik anahtar varsayımı: aynı öğrenci için aynı günde **iki durum kaydı**
> varsa bu kısıt ihlal edilir. Öyle bir durum varsa bildirin, anahtarı değiştirelim.

---

## 3. Gece işi — ZORUNLU DESEN

### 3.1 İdempotens: önce sil, sonra yaz

Her yazımdan önce **o günün satırları silinmeli**:

```sql
DECLARE @gun date = CAST(GETDATE() - 1 AS date);   -- dün

DELETE FROM kym_db.dbo.materyal_erisim
WHERE islem_zamani >= CAST(@gun AS datetime2)
  AND islem_zamani <  DATEADD(day, 1, CAST(@gun AS datetime2));

INSERT INTO kym_db.dbo.materyal_erisim
    (id, takma_kimlik, bolum_kodu, yil, donem, ders_kodu,
     etkilesim_tipi, materyal_tipi, unite_no, islem_zamani)
SELECT id, takma_kimlik, bolum_kodu, yil, donem, ders_kodu,
       etkilesim_tipi, materyal_tipi, unite_no, islem_zamani
FROM   dbo.materyal_erisim
WHERE  islem_zamani >= CAST(@gun AS datetime2)
  AND  islem_zamani <  DATEADD(day, 1, CAST(@gun AS datetime2));
```

**Neden silme şart:** `id` birincil anahtar. Silmeden ikinci kez yazılırsa
`Violation of PRIMARY KEY constraint` alınır ve **INSERT'in tamamı geri alınır** —
o gecenin verisi hiç gelmez. İş yeniden çalıştırılabilir olmalı (yarıda kesilme,
elle tekrar, telafi).

**Aralık yarı açık olmalı:** `>= gün` ve `< gün+1`. `BETWEEN ... 23:59:59` kullanmayın —
saniye altı değerleri dışarıda bırakır.

`deneme_sinav` için aynı desen, tablo adı değişir.

### 3.2 Zamanlama

Dünün verisi **saat 00:30'dan önce** yazılmış olmalı.

Araştırma tarafı 01:00'da `kym_db`'yi okuyup kendi sistemine aktarıyor; 01:30'da da
bu veriden türetilen hesaplar başlıyor. Veri geç düşerse o gün **kaçar** — ertesi gece
telafi edilir ama bir gün gecikmeli olur.

### 3.3 Künye — haftada bir, tam tazeleme

`ogrenci` ve `ogrenci_aktiflik`'te tarih kolonu yok; kapsam diye bir şey olmadığı için
tamamı tazelenir. Haftada bir yeterli (ör. Pazar 00:30):

```sql
DELETE FROM kym_db.dbo.ogrenci;         -- TRUNCATE yetkisi verilmedi, DELETE kullanın
INSERT INTO kym_db.dbo.ogrenci (...) SELECT ... FROM dbo.ogrenci;
```

---

## 4. Netleştirilmesi gereken üç nokta

### 4.1 `yil` kolonu hangi yılı taşıyor? — EN KRİTİK

Araştırma tarafındaki mevcut veride `yil` **akademik yılın başlangıç yılı**:
`(yil=2024, donem=2)` satırları **Şubat–Haziran 2025** tarihlerini taşıyor.

Kaynak **takvim yılını** veriyorsa (Şubat–Haziran 2026 için `2026`), iki ardışık bahar
dönemi arasında etikette 2 yıl fark oluşur, gerçekte 1 yıl vardır. Çalışmanın tamamı
aynı öğrencinin dönemler arası değişimini ölçmeye dayandığı için bu **sessizce yanlış
sonuç** üretir.

**Lütfen teyit edin:** Şubat–Haziran 2026 verisi için `yil` kolonunda ne yazacak?

### 4.2 `etkilesim_tipi` ile `materyal_tipi` farkı

İkisinin aynı şeyi ifade ettiği bildirildi. Eğer `etkilesim_tipi` daha ince bir
kırılım taşıyorsa (ör. görüntüleme / indirme / oynatma ayrı satırlar), satır sayısı
önceki çıkarıma göre artar ve iki dönem karşılaştırılamaz hâle gelir.
**Önceki çıkarımla aynı granülerlikte olması gerekiyor.**

### 4.3 Şema dökümü

Eşlemeyi doğrulamak için tablo ve kolon listesi gerekiyor:

```sql
SELECT TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME, DATA_TYPE,
       CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE
FROM   INFORMATION_SCHEMA.COLUMNS
ORDER  BY TABLE_SCHEMA, TABLE_NAME, ORDINAL_POSITION;
```

---

## 5. Kişisel veri notu

`ad`, `soyad`, `telefon` kolonları tabloda **tanımlı ama kullanılmıyor** — araştırma
tarafı bu alanları kendi sistemine aktarmıyor (kurumsal çıkarımdan iletişim bilgisi
alınmıyor; mesaj gönderimi yalnızca onam veren öğrencinin ankette verdiği numaraya
yapılıyor). Göndermeseniz de olur; gönderirseniz `kym_db`de kalır, ileri gitmez.
