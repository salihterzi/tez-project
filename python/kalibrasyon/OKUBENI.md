# `python/kalibrasyon/` — kalibrasyon betikleri

Bu klasördeki betiklerin **hiçbiri cron'da değildir** ve hiçbiri sistemin çalışmasına
karışmaz. Elle, ara sıra koşulurlar.

**Bu klasör yalnızca KALİBRASYON içindir:** her betik bir **sabit** üretir ve o sabit koda
**elle taşınır**.

Numaralı tez tablosu üreten ama koda hiçbir şey taşımayan betikler ayrı klasördedir:
**`python/gerekce/`**. Ayrım kasıtlı — biri sistemi değiştirir, diğeri yalnızca anlatır.

## Betikler

| Betik | Tür | Ürettiği şey | Nerede kullanılıyor |
|---|---|---|---|
| `dilim_esigi.py` | kalibrasyon | `SORMA_MIN_BIRIM` = 10 | `mesaj_zamanlamasi_dilim.py` |
| `dilim_kayma.py` | kalibrasyon | `GECMIS_BIRAKMA_ESIGI` = 4 | `mesaj_zamanlamasi_dilim.py` |
| `gun_esik.py` | kalibrasyon | `GUN_MIN_FAZ_GOZLEM_ESIGI` = 10 | `mesaj_zamanlamasi_gun_hibrit.py` |
| `t2_esik.py` | kalibrasyon | T2 eşiği | `DailyTriggerEvaluator` (PHP) |
| `_ortak.py` | altyapı | Yol kurulumu + ortak yardımcılar | bu klasör **ve** `gerekce/` |

> `gun_ekseni.py` (gün ekseni TABLO 1–4) ve `kohort_n_esik.py` (kohort n TABLO 1) 2026-12-31'de
> **`python/gerekce/`** altına taşındı. `kohort_n_esik.py` bu tabloda bir süre *"T4 kohort eşiği
> → `DailyTriggerEvaluator` (PHP)"* diye yazılıydı: **yanlıştı.** O betik koda taşınan bir sabit
> üretmiyor (bir n → uyuşmazlık eğrisi üretiyor, ondan `KOHORT_MIN_N` çıkarılmadı); eşiği
> belirleyen `T4_KOHORT_ORANI` ise kayıp `t4_kohort_orani.py`'den gelir (`method.md` §7.2).
> Satır, "ne üretiyor" sorusunu yanlış cevapladığı için kaldırıldı — tam da bu projede üç kez
> görülmüş "elle yazılmış dizgi kaynağından sapıyor" sınıfı.
> `_ortak.py`'yi oradan import ediyor: bağımlılık yönü **gerekce → kalibrasyon**. Kopyalamak
> yerine import edildi — iki kopya bu projede üç kez sapmıştır.

## Niçin ayrı klasör

Üç sebep:

1. **Cron'dakilerle karışmasınlar.** `python/` kökünde dört üretim betiği var ve yanlışlıkla
   elle çalıştırılmaları gerçek sonuç doğurur. Kalibrasyon betikleri zararsızdır (yazmazlar).
2. **`_sim_` öneki yanıltıcıydı.** O önek "geçici deneme" demekti ve bu betikleri geçici
   gösteriyordu — oysa **kategori B'deki canlı sabitlerin tek üreticisi** onlar. TODO madde 3
   bunu zaten sorun olarak kaydetmişti.
3. **Ortak iskelet.** Hepsi `python/` kökünü `sys.path`'e eklemek ve pipeline'ı yol üzerinden
   yüklemek zorunda; `_ortak.py` bunu bir kez çözüyor.

## Çıktılar

CSV'ler **`python/kalibrasyon/raporlar/`** altına yazılır (2026-12-31, kullanıcı kararı:
*"kalibrasyon ve gerekçe raporları da kendi klasörlerinde olmalı"*). Dizin betiğin kendi
konumundan türetilir (`_ortak.rapor_dizini(__file__)`), sabit yazılmaz — betik taşınırsa çıktı
dizini onunla gider. **`python/var/`'ın aksine gitignore'da DEĞİL**; içerik dökümü ve
`t4_*.csv`'nin niçin yerine konamaz olduğu o klasörün `OKUBENI.md`'sinde.

`gun_esik.py` ve `t2_esik.py` **CSV yazmaz**, yalnızca ekrana basar.

## Çalıştırma

```
docker compose exec python python kalibrasyon/<betik>.py --yil 2024 --donem 2
```

`gun_esik.py` parametresizdir (dönem kod içinde sabit).

**ÖNKOŞUL:** `--yil/--donem` verilen dönem için `pipeline.TAKVIM_KAYITLARI`'nda takvim kaydı
olmalı (sınav tarihleri), yoksa FAZ ataması yapılamaz. Betikler bu durumda açık hata verir,
sessizce tahmin etmez.

`gerekce/gun_ekseni.py`'nin TABLO 3 ve 4'ü ayrıca `gun_tahmini_gecmisi`'nden okur — o dönem
için `mesaj_zamanlamasi_gun_hibrit.py` koşmuş olmalı.

## Ne zaman koşulur

| An | Niçin |
|---|---|
| Şimdi (2024/2 verisiyle) | Mevcut sabitlerin ve tez tablolarının kaynağı |
| Şubat–Haziran 2026 verisi gelince | Sabitler ikinci dönemde de aynı mı? (`method.md` §3 taşınabilirlik) |
| Pilot bitince | Pilot kendi verisiyle ne söylüyor? |
| Bir sayı sorgulanınca | Tek komutla yeniden üretilir |

## Elle taşınan değer = sapma riski

Bu klasörün ürettiği sabitler koda **elle** yazılıyor. İki yerde elle tutulan her değer bu
projede sapmıştır (CLAUDE.md: üç sapma, biri veri kaybı riskiydi). Bir sabiti değiştirirken:

1. Betiği koş, çıktıyı **kaydet** (CSV `python/var/` altına yazılır)
2. Kodu güncelle
3. `KARARLAR.md`'ye tarih + eski/yeni değer + gerekçeyle yaz
4. Varsa bekçi testini güncelle

## Çıktılar

`python/var/` altına CSV olarak yazılır ve **gitignore'dadır** — ara üründür, her koşumda
yeniden üretilebilir. Tezde geçecek sayı metne yazılır, CSV'ye güvenilmez.

Dosya adları dönemi içerir (`gun_ekseni_2024_2.csv`): aksi halde ikinci bir dönem koşumu
ilkinin üstüne yazar ve dönem karşılaştırması imkânsız hale gelir.

## Yöntem

Her betiğin kullandığı **istatistiksel yöntemin adı ve formülü**, betiğin kendi
docblock'undaki **YÖNTEMİN ADI** bloğundadır. Sekizinin toplu dökümü (tezde kullanılacak hâliyle,
kullanılmayan yöntemlerin niçin kullanılmadığı dâhil): **`reports/method.md` §4.3**.

Bu klasördeki dördü de **yeniden örneklemeye** dayanır; `dilim_kayma.py` ayrıca faz
özgüllüğünü **McNemar** testiyle sınar (eşlenmiş, süreklilik düzeltmeli ki-kare) — diğer üçünde
hipotez testi yoktur:
`dilim_esigi` kip sınıfı tutarlılığı · `dilim_kayma` yarı-bölme vekil karşılaştırması ·
`gun_esik` top-N küme örtüşmesi · `t2_esik` tanı doğruluğu eşik taraması (F1).
