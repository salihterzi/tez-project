# Zamanlama Akışı — Bir Mesaj Saatini Nasıl Buluyor

Tarih: 2026-12-30 · Durum: **uygulandı ve ÜRETİME ALINDI** (İP-F, İP-C, İP-A, İP-B, İP-G)
Tasarım ve gerekçeler: `zamanlama-dilim-plani.md` · Kararlar: `degisken_kararlari.md`
Uygulama listesi: `zamanlama-uygulama-listesi.md`

Bu belge **ne olduğunu** anlatır; *niçin* sorusunun cevabı plandadır.

---

## 0. Üretime alındı — ölçülen sonuç

İmaj yeniden kuruldu (cron doğrulandı), geçiş `--zorla` ile bir kez koşuldu ve 53.431 öğrenci
satırı güncellendi. Bekçi sorgusu temiz: kolonlarda yalnızca dört dilim başlangıcı var.

| | Eski yöntem | Yeni yöntem |
|---|---|---|
| **09:00–22:00 penceresi dışında** | **5.257 öğrenci** | **0** |
| En erken gönderim | 00:00 | **09:00** |
| En geç gönderim | 23:59 | **22:00** |
| Farklı saat değeri | **1.404** | **4** |

Gece yarısı gönderimi artık **yapısal olarak imkânsız** — bir sabitin doğru ayarlanmış olmasına
değil, değer kümesinin kendisine bağlı. Plan K1'in "pencere dışında mesaj alacak öğrenci"
bulgusu kapandı.

**Gönderim saati dağılımı (geçiş sonrası):**

| Dilim | normal_hafta | ara_sınav_öncesi | final_öncesi |
|---|---|---|---|
| 09:00 Sabah | 9.505 | 9.457 | 9.493 |
| **12:00 Öğleden sonra** | **23.620** | **22.875** | **23.124** |
| 17:00 Akşam | 10.520 | 11.598 | 11.416 |
| 22:00 Gece | 9.786 | 9.501 | 9.398 |

22:00 alan 9.786 öğrenci (%18,3) onam beyanıyla uyumludur: en geç gönderim **tam 22:00**,
yani pencerenin sınırı.

Geçiş öncesi değerler `yedek_saat_20261230` tablosunda duruyor. Kuyruk geçişten etkilenmedi
(17 satır, bekleyen 0). Koşum kaydı: `kosum_gecmisi` id=357, `basarili`, 94 saniye.

---

## 1. Dört dilim

Gün dörde bölünür ve mesaj **dilimin BAŞINDA** gider — ortasında ya da bir "temsilci saatte"
değil, çünkü öğrenci dilimin tamamını önünde bulmalı.

| Dilim | Aralık | Gönderim saati |
|---|---|---|
| Sabah | 09:00 – 12:00 | **09:00** |
| Öğleden sonra | 12:00 – 17:00 | **12:00** |
| Akşam | 17:00 – 22:00 | **17:00** |
| Gece | **22:00 – 09:00** | **22:00** |

Gece 11 saat geniştir ve bu **beyan edilmiş bir sınırlılıktır**: 06:00–09:00 arası çalışan
öğrenci (gözlem bazında 558 kişi, %1,0) bir önceki akşam 22:00'de mesaj alır. 09:00'daki
gönderim onlar için seanstan *sonra* varacağı için 22:00 muhtemelen daha isabetlidir.

**Sınırların tek sahibi `python/dilim.py`.** PHP sınırları **bilmez** — yalnızca dört
başlangıç saatini bilir (`PreferredStudyTime::baslangicSaati()`) ve iki saati doğrudan
karşılaştırır. "13:30 hangi dilime düşer" sorusu PHP'de hiç sorulmaz: ortak sözleşme dört
*aralık* değil dört *saat*, yani sapma yüzeyi 8 sayıdan 4'e iner. İki ucuz bekçi bunu
çiviliyor — PHP'de `PreferredStudyTimeTest::testBaslangicSaatleriPythonIleAyni()`, Python'da
gecelik koşumun sonundaki `kolon_bekcisi()` sorgusu.

---

## 2. Karar kuralı — tek cümle

> **Beyan varsa beyanın dilim başı, yoksa gözlenen dilimin başı.**

Beyan hiçbir koşulda sessizce ezilmez. Bu, 2026-12-30'dan önceki davranışın **tersidir**:
o güne kadar öğrencinin kendi etkileşiminden türeyen bir gözlem, beyandan 4 saatten fazla
saparsa 14 gün sonra beyanın önüne geçiyordu — hem de öğrenciye hiçbir bildirim gitmeden,
*"seni bu saate göre hatırlatacağım"* sözünün üstüne.

Ezmenin yerine **öneri** geldi: gözlem başka bir dilimi işaret ediyor ve bu dönem ≥ 10 birim
birikmişse sistem **bir kez** sorar, kararı öğrenci verir. *(Bu akış — İP-E — henüz yazılmadı;
bayrak hesaplanıyor ama yalnızca raporlanıyor: son koşumda 10.615 öğrenci eşiği geçti.)*

**"Değişken" eksik veri değildir.** Öğrenci "zamanım değişken" dediğinde bir şey beyan
etmiştir: *"beni bir dilime sabitleme."* Mekanik olarak `baslangicSaati()` `null` döner ve
gözleme düşülür — bu tesadüf değil, tasarımdır ve testle çivilenmiştir.

---

## 3. Gözlenen dilim nasıl bulunuyor — beş kademeli zincir

Harman **yok**; ilk uygun kademe alınır.

```
GEÇEN YIL KAYDI VAR MI?  (aynı dönem · aynı faz · yöntem = BİREYSEL)
│
├─ VAR  ──► bu dönem birim >= GECMIS_BIRAKMA_ESIGI (= 4) ?
│             EVET  -> [A] bu dönemin kendi dilimi
│             HAYIR -> [B] geçen yılın dilimi
│
└─ YOK  ──► bu dönem birim >= 1 ?
              EVET  -> [A] bu dönemin kendi dilimi      <- EŞİK UYGULANMAZ
              HAYIR -> [C] popülasyon dilimi -> 12:00

[A] = bu fazda birim varsa O FAZIN dilimi, yoksa bu dönemin dilimi (diğer fazlardan)
```

**Eşik koşulludur** — yalnızca karşılaştırılacak bir geçmiş varken uygulanır. Koşulsuz bir
eşik, geçmişi olmayan öğrenciyi 1–3 birimle gereksiz yere popülasyona iterdi; ölçülmüş
kayıpla: %46,0 yerine %37,3.

**[A]'nın içindeki sıra ölçüldü.** Hacim eşlendiğinde öğrencinin kendi fazından gelen veri,
eşit sayıda dış-faz verisini normal haftada **3,7 puan** geçiyor (McNemar *p* = 0,001). Yani
"faz önce, dönem geneli yedek" sırası muhakeme değil, ölçüm temellidir.

**Birim = ayrı bir (öğrenci, faz, GÜN, DİLİM) çifti** — olay sayısı değil. Aynı gün iki
dilimde giren öğrenci o günden iki birim üretir; aynı dilimde 40 kez tıklayan bir birim
üretir. Sayım faz boyunca kümülatiftir.

### Kademelerin gerçek dağılımı (2024/2 koşumu, 53.431 öğrenci × 3 faz)

| Kademe | `yontem` etiketi | Satır | Pay |
|---|---|---|---|
| [A] bu fazdaki kendi dilimi | `secenek_b_bireysel` | 92.441 | **%57,7** |
| [A] bu dönemin dilimi (diğer fazlardan) | `secenek_b_donem` | 48.673 | **%30,4** |
| [B] geçen yılın aynı dönemi | `secenek_b_onceki` | 0 | %0 |
| [C] popülasyon → 12:00 | `secenek_a_fallback` | 19.179 | **%12,0** |

[B]'nin sıfır olması beklenen: (2023,2) verisi yok. Pilotta da sıfır kalabilir — o kademe
veri talebinin 1 numaralı kalemine (Şubat–Haziran 2026) bağlı.

---

## 4. Zamanın akışı — bir gün nasıl geçiyor

```
01:30  ogrenci_erisim_ozeti.py        -> T1-T4'ün okuduğu erişim tablosu
01:40  mesaj_zamanlamasi_dilim.py     -> modal dilim + zincir
         ├─ sınav günleri elenir (İP-F)
         ├─ birimler çıkarılır, modal dilim bulunur
         ├─ zincir uygulanır
         ├─ dilim_tahmini_gecmisi'ne HER GÜN yazılır
         └─ student_profile'a YALNIZCA PAZARTESİ yazılır   <-- haftalık kapı
01:50  mesaj_zamanlamasi_gun_hibrit.py -> observed_days (HANGİ GÜN)
02:30  app:degerlendir-gunluk-tetikleyiciler
         -> T1-T4 kararı, hedef zaman hesaplanır, ScheduledMessage KUYRUĞA girer
15dk   app:zamanlanmis-mesajlari-gonder
         -> target_at <= NOW() olan satırlar GERÇEKTEN gönderilir
```

**Haftalık kapı (karar Y4).** Dilim her gece hesaplanır ama öğrenciye uygulanan değer hafta
boyunca sabit kalır. Gerekçe: dönem içi görünür kaymanın üçte ikisi **komşu** dilime, yalnızca
%10,9'u karşı dilimedir — gecelik yazım bu gürültüyü doğrudan öğrencinin telefonuna taşırdı.
14 haftalık dönemde gönderim saati gecelik yazımda ~98 kez, haftalık yazımda en fazla 14 kez
değişir. **Bedeli:** gerçekten değişen desen gönderime en fazla **6 gün** gecikmeli yansır.

İki istisna: (i) kolon henüz boşsa gün gözetilmeden yazılır (dönem başı), (ii) `--zorla`
bayrağı kapıyı açar — **yalnızca yöntem geçişi için, elle; cron'da asla**.

---

## 5. Gün ve saat iki ayrı eksen

| Eksen | Kaynak | Ne zaman güncellenir |
|---|---|---|
| **Hangi gün** | `observed_days` (`mesaj_zamanlamasi_gun_hibrit.py`) | her gece |
| **Hangi saat** | `observed_time_window_*` + beyan | **haftada bir (pazartesi)** |
| Kaç mesaj | haftalık tavan **sabit 1** | pazartesi kadansı |

`MessageDispatchScheduler` ikisini birleştirir: **Günlük Kontrol** hem günü hem saati uygular
(`hedefZaman()`); **M1 / varyant / hatırlatma / sınav günü** için gün her zaman bugündür,
yalnızca saat uygulanır (`hedefZamanBugun()`).

---

## 6. Öğrenci saatini kendisi nasıl söyler

| Yol | Nerede | Durum | Kaynak etiketi |
|---|---|---|---|
| **Anket Soru 6** | `app:import-ybs-anketi` | çalışıyor — forma katılmak çalışmaya katılmanın parçası olduğundan beyan dönem başlamadan elde olur ve zincir hiç devreye girmez | `anket` |
| **M1 zaman dalı** | 3 buton: Sabah / Öğle / Akşam | çalışıyor | `buton` |
| **M1'de serbest yazma** | "gece", "akşamları", "gece yarısı"… | **yeni (İP-C)** — Gece 4. dilim ve WhatsApp şablon başına 3 butonla sınırlı; soru metni duyuruyor | `buton` |
| **Self-servis güncelleme** | **her günlük mesajda ilan ediliyor** | **yeni (İP-H)** — kod tamam, şablonlar Meta'ya yüklenmeyi bekliyor | `yazarak` |

Kaynak etiketi `profil_degisiklik_gecmisi`'ne yazılır ({@see DilimKaynagi}): olmadan öğrencinin
kendi hamlesi 53 binlik anket içe aktarımıyla aynı torbaya düşer ve tezin "öğrenci zamanını
kendi ayarladı mı" sorusu yanıtlanamaz.

### Self-servis: dozun birebir eşi

Günlük mesaj artık iki ekseni birden duyuruyor:

> *"Not: haftada kaç gün mesaj istediğini (1-7 arası) ya da hangi vakti tercih ettiğini
> (Sabah, Öğleden sonra, Akşam, Gece) yazman yeterli."*

| Koşul | Dozda | Dilimde |
|---|---|---|
| Tam metin eşleşmesi | ✅ | ✅ `akşamları daha rahatım` RED |
| Açık akış yokken | ✅ | ✅ **zorunlu** — M1'in saat adımı tam olarak dilim adı bekliyor |
| Oturumda bir kez | ✅ | ✅ **ayrı bayrak** — dozunkiyle paylaşılmıyor |
| Günlük sayaçtan muaf | ✅ | ✅ |
| Önce gönder sonra kaydet | ✅ | ✅ |
| İz bırakır | ✅ | ✅ |
| **Buton basışı sayılmaz** | — | ✅ **yalnızca dilimde** |

Son satır dozda yok çünkü rakamlar hiçbir butonun metni değil. Dilim adları ise M1 saat
sorusunun buton metinleri; geçmiş bir mesajın butonuna **basan** öğrenci bir şey yazmıyor,
eski bir mesaja dokunuyor — o bayat basış dalına ait.

**Üç grup bu ilan olmadan hiçbir kola sahip değildi:** beyanı olmayan öğrenci (saatini sistem
seçiyor, sapma sorusu ona hiç gitmiyor), vardiyalı çalışan (deseni iki haftada bir dönüyor,
kümülatif kip dilim onda ayırt edici olmuyor), ve hiç sapma yaşamayan öğrenci.

Serbest metin normalize ediliyor: kırılmaz boşluk (U+00A0), dar boşluk, en/em dash, eksi
işareti düzleşiyor; Türkçe `İ`/`I` doğru küçülüyor (`mb_strtolower('İ')` tek bir `i`
ÜRETMEZ). Çıkış niyetinin dilim sanılmaması denetleyicinin **sırasıyla** korunuyor — çıkış
dalı dilim dalından önce çalışır — ve varyant listesi kasıtlı olarak dar tutuldu.

---

## 7. Değerler nerede yaşıyor

| Değer | Sahibi | Nasıl güncellenir |
|---|---|---|
| Dilim sınırları | **`python/dilim.py`** | elle, tasarım kararı |
| Dört başlangıç saati | **aynı dosya** + PHP'de `baslangicSaati()` aynasını tutar | elle, iki taraf BİRLİKTE |
| `SORMA_MIN_BIRIM` = 10 | `mesaj_zamanlamasi_dilim.py` | elle, `dilim_esigi.py` çıktısından |
| `GECMIS_BIRAKMA_ESIGI` = 4 | aynı dosya | elle, `dilim_kayma.py` çıktısından |
| `VARSAYILAN_DILIM` / `VARSAYILAN_SAAT` = 12:00 | Python sabiti + `MessageDispatchScheduler` | **dönem başına bir kez**, önceki dönemin havuz modundan |
| Öğrencinin dilimi | `observed_time_window_*` | her gece hesap, **pazartesi yazım** |
| Hangi kademe | `observed_time_window_*_yontem` | aynı turda |
| `hesap_surumu` | `dilim_tahmini_gecmisi` | yöntem değişince artırılır |

---

## 8. Bu akışın bilinen sınırları

1. **Öğrencilerin baskın bir zaman dilimi yok.** Modal dilim, etkinliğin yalnızca %48'ini
   (sınav fazlarında %42) kapsıyor; yalnızca %18,1'i yoğunlaşmış. Zamanlama
   kişiselleştirmesinin **üst sınırı** budur ve kendi başına bir bulgudur.
2. **Gece dilimi 11 saat.** 06:00–09:00 arası çalışan %1,0 bir önceki akşam mesaj alır.
3. **Saat haftada bir güncellenir** → gerçek desen değişikliği en fazla 6 gün gecikir.
4. **Sınav günleri elendi** → yalnızca o günlerde etkinliği olan ~2.400 öğrenci (dönemde
   birimi olmayan: 3.991 → **6.393**, %7,5 → %12,0) kişiselleştirmeyi tamamen kaybediyor.
5. **Gözlem katmanı dönemin ilk yarısında boş.** İlk üç hafta öğrencilerin %99'unun hiç
   erişimi yok; 8. haftada bile %52,4'ünün yok. Beyanı olmayan öğrenci yaklaşık dokuz hafta
   popülasyon diliminde kalır.
6. **Popülasyon yedeği yanlış sınıftan olabilir.** `ogrenci.sinif` 53.431 satırın yalnızca
   100'ünde dolu; pilot kohortu 3. sınıf ama havuz kurum geneli.
7. **`GECMIS_BIRAKMA_ESIGI` vekil ölçümden** ve pilotta işlevsiz kalabilir (geçen yıl kaydı
   olmayabilir).
8. **Ölçümlerin tamamı tek gerçek dönemden** (2025 Bahar, müdahale yokken, kurum geneli).

---

## 9. Yapılmayanlar

| # | İş | Niçin önemli |
|---|---|---|
| ~~Z1~~ | ~~`docker compose build python`~~ | ✅ **Tamam** — cron doğrulandı, emekli betik zamanlı değil |
| ~~Z2~~ | ~~`--zorla` ile yöntem geçişi~~ | ✅ **Tamam** — 53.431 satır, bekçi temiz |
| **Z3** | **commit** | bu oturumda iki betik untracked oldukları için zaten kayboldu |
| Z4 | İP-E — sapma varyantı | Tasarımı karara bağlandı; sıralama tersine çevrildi (İP-H önce) |
| Z5 | İP-H + altı şablon | karar verildi, uygulanmadı |
| Z6 | İP-D — anket formu | form etiketleri dilim sınırlarıyla çelişiyor |
| Z12 | `yedek_saat_20261230` tablosu | Doctrine'in bilmediği, geçiş için oluşturulmuş tablo — bırakılacak mı, düşürülecek mi |

Tam liste ve gerekçeler: `TODO.md` → "Zamanlama dilim tasarımı — 2026-12-30".
