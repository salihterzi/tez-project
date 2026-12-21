# Kurumsal veri aktarımı — yapılacaklar listesi

**Karar (2026-12-20):** kaynak **bize yazacak** (push). Biz kaynağa bağlanmıyoruz.

```
kurumsal kaynak ──[linked server, kaynak tarafında]──▶ BİZİM MSSQL (kym_db)
                                                              │
                                                 [aktarim konteyneri, 01:00]
                                                              ▼
                                                  MySQL (whatsapp_messenger)
```

`kym_db` bir **karantina**: gerçek öğrenci profilleri, mesaj geçmişi ve telefon
numaraları orada değil. Kaynağa verilen yetki yalnızca o dört tabloyla sınırlı.

---

## A. BİZİM YAPACAKLARIMIZ

### A1. MSSQL sunucusu — nerede duracak?
Şu an yalnızca **geliştirme makinesinde** bir SQL Server konteyneri var
(`compose.override.yaml`, Rosetta emülasyonu altında). Kaynağın yazacağı sunucu
bu olamaz — kalıcı, erişilebilir ve yedeklenen bir MSSQL gerekiyor.

- [ ] Hangi sunucuda duracağı kararlaştırıldı
- [ ] SQL Server kuruldu / mevcut bir örnek belirlendi
- [ ] **1433 portuna kaynak sunucudan GELEN bağlantı** açıldı
      ⚠️ Projede kayıtlı tespit: *kym.anadolu.edu.tr'ye **internetten** gelen
      bağlantılar kurumsal güvenlik duvarında süzülüyor (2026-11-24).* Kaynak aynı
      kurumsal ağdaysa iç ağdan gelen bağlantı ayrı değerlendirilir — ağ ekibiyle
      netleştirilmeli.

### A2. Veritabanı ve tabloları kur
- [ ] `resource/01-kym_db-kurulum.sql` çalıştırıldı (veritabanı + 4 tablo + yazıcı giriş)
- [ ] Parola `<<<...>>>` yer tutucusundan gerçek değerle değiştirildi
- [ ] Yazıcı girişle bağlanıp test satırı yazılabildiği doğrulandı

### A3. Kaynak ekibine talimatı ilet
- [ ] `resource/02-kaynak-tarafi.md` gönderildi
- [ ] Üç şey üzerinde mutabık kalındı: **tablo/kolon eşlemesi**, **zamanlama
      (00:30'dan önce)**, **idempotens deseni (DELETE+INSERT)**

### A4. Prod dağıtımı
- [ ] `deploy/veri.env` prod sunucuda oluşturuldu (gitignore'da, git'ten GELMEZ)
      → `MSSQL_HOST` = A1'deki sunucu, `MSSQL_DATABASE=kym_db`
      ⚠️ Bu dosya yoksa `prod-check` düşer ve `deploy.sh` her 5 dakikada bir
      dağıtımı başarısız kılar (çalışan site korunur ama güncelleme geçmez).
- [ ] `make prod-migrate` koşturuldu (iki yeni migration: `ogrenci` kolonları, `kosum_gecmisi`)
- [ ] Bağlantı sınandı: `exec aktarim python test_connection_mssql.py`
- [ ] İlk aktarım kuru koşuldu: `exec aktarim python mssql_aktarim.py --dun --dry-run`

### A5. İzleme
- [ ] `make durum-kosum` ile gece hattının koştuğu doğrulandı
- [ ] Haftalık künye tazelemesi cron'a eklendi (bkz. aşağıda "Açık konular")

---

## B. KAYNAK EKİBİNİN YAPACAKLARI

Ayrıntısı `resource/02-kaynak-tarafi.md` içinde. Özet:

- [ ] Bizim MSSQL'e linked server tanımladı
- [ ] Gece işi kuruldu: **her gece 00:30'dan önce** dünün satırlarını yazıyor
- [ ] Her yazımdan önce o günün satırlarını **siliyor** (idempotens)
- [ ] Künye (`ogrenci`, `ogrenci_aktiflik`) haftada bir tam tazeleniyor

---

## C. ZAMAN ÇİZELGESİ (tamamı Europe/Istanbul)

| Saat | Kim | İş |
|---|---|---|
| **00:30'dan önce** | kaynak | dünün satırlarını `kym_db`'ye yazar |
| 01:00 | `aktarim` | `kym_db` → MySQL (`mssql_aktarim.py --dun`) |
| 01:15 | `aktarim` | eksik günleri telafi (`--telafi 7`) |
| 01:30 | `python` | `ogrenci_erisim_ozeti.py` — **T1–T4'ün okuduğu tablo** |
| 01:40 | `python` | saat tahmini |
| 01:50 | `python` | gün tahmini |
| 02:30 | `php` | tetikleyici değerlendirmesi (karar + kuyruğa yazma) |
| her 15 dk | `php` | dispatcher (gerçek gönderim) |

**Sıra zorunlu.** Veri 01:00'dan sonra düşerse o gün kaçar; `--telafi` ertesi gece
yakalar ama veri bir gün gecikir. 01:30'dan sonra düşerse erişim özeti bayat veriyle
kurulur — bu hata 2026-11-11'de yaşandı (bayat `son_erisim_tarihi` yüzünden T2 **tüm**
öğrenciler için tetiklendi).

---

## D. AÇIK KONULAR

1. **Kaynak şema teyit edilmedi.** `01-kym_db-kurulum.sql`'deki tablo ve kolon adları
   kullanıcının verdiği alan listesinden türetildi. Kaynak ekibinden
   `INFORMATION_SCHEMA.COLUMNS` dökümü alınıp karşılaştırılmalı.
2. **`yil` kodlaması.** Mevcut veride `(2024,2)` = Şubat–Haziran **2025** (akademik yıl
   başlangıcı). Kaynak takvim yılı veriyorsa `(2026,2)` olarak düşer ve iki ön-dönem
   arasında etikette 2 yıl fark olur. **Karar: aynen yazılacak**, tutarsızlık varsa
   kaynakta düzeltilecek — ama eşleştirme/DiD mantığı bunu bilmek zorunda.
3. **`ogrenci_aktiflik`'in MySQL'de hedefi yok** — sahanlığa düşer, MySQL'e geçmez.
4. **`ogrenci` künyesi gece hattında tazelenmiyor** (kapsam kolonu yok). Haftalık
   cron satırı gerekiyor: `0 1 * * 0 ... mssql_aktarim.py --tablo ogrenci`
5. **`dogum_tarihi` ↔ `yas` çelişkisi.** Mevcut 53.431 satırın doğum tarihi RASTGELE
   üretilmişti; kaynak `yas` verince ikisi çelişiyor. Persona `yas`ı kullanıyor
   (doğru davranış) ama bayat tarihler tabloda duruyor.
