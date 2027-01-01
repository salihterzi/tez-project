# Yöntem: Eşiklerin ve Değerlerin Kaynağı

Bilimsel araştırma perspektifinden yöntem raporu · 2026-12-28 · Kaynak: çalışan kod + `python/` betikleri + `KARARLAR.md`

---

## 0. Bu raporun sorusu

Tezde geçen her sayı savunmada şu soruyla karşılaşır: **"Bu değer nereden geliyor?"** Kabul
edilebilir yalnızca dört cevap vardır:

1. **Veriden türetildi** — bir betik, bir veri kümesi, yeniden üretilebilir bir sonuç.
2. **Formülden türetildi** — bir denklem, girdileri ölçülmüş.
3. **Yapısal olarak zorunlu** — başka bir değer verildiğinde mantıken/aritmetik olarak bu çıkar.
4. **Dışarıdan dayatıldı** — kurumsal takvim, platform kısıtı, anket seçenekleri.

Bunların dışında kalan her şey **muhakemeye dayanandır** ve tezde *öyle* raporlanmalıdır.
Projenin kendi karar defteri bu ayrımı zaten kurmuş durumda (`KARARLAR.md`: *"türetilmiş /
işletim noktası ölçülmüş / muhakemeye dayanan"*, ve *"ölçmek türetilmiş yapmaz"*). Bu rapor o
sınıflandırmayı **sistemdeki her sabite** tek tek uygular.

**Yöntem.** `src/` altındaki tüm `const` tanımları, `python/` altındaki model sabitleri ve
`migrations/` içindeki faz tarihleri taranarak çıkarıldı; her biri için kod yorumu, `KARARLAR.md`
girdisi ve varsa üretici betik izlendi. İzi bulunamayanlar §7'da **ayrı** listelenmiştir — bu
rapor bir aklama belgesi değil, bir envanterdir.

### Sınıflandırma şeması

| Kod | Kategori | Savunmadaki gücü |
|---|---|---|
| **A** | Veriden türetilmiş (betik + veri kümesi) | en güçlü |
| **B** | Formülden türetilmiş (denklem + ölçülmüş girdi) | güçlü |
| **C** | İşletim noktası ölçülmüş (kalibrasyon yapıldı, seçim bilinçli olarak optimumdan sapıyor) | güçlü, ama sapma gerekçelendirilmeli |
| **D** | Yapısal/aritmetik zorunluluk | güçlü, türetme gösterilmeli |
| **E** | Taksonomik/mantıksal zorunluluk (aksi hâlde kavram çöker) | güçlü |
| **F** | Kuramsal literatür | orta — sayısal eşik literatürde varsa güçlü, yoksa değil |
| **G** | Dış kısıt (kurum, platform, anket) | tartışma dışı, ama belgelenmeli |
| **H** | Muhakemeye dayanan, **kodda böyle etiketlenmiş** | zayıf ama dürüst → sınırlılık |
| **I** | Devralınmış / izi sürülemedi | **savunulamaz** → §7'da tartışılacak |
| **J** | Teknik, sonuca etkisiz (parti boyutu, tohum vb.) | raporlanması gerekmez |

---

## 1. Tam envanter

Sistemdeki **her** sabit. "Yer" sütunu dosyayı ve satırı verir.

### 1.1. Müdahale eşikleri

| Sabit | Değer | Yer | Kat. |
|---|---|---|---|
| `T1_MIN_DAYS_SINCE_TERM_START` | 7 gün | `DailyTriggerEvaluator.php:59` | **D** (§5.4, md. 16) |
| `T2_THRESHOLD_DAYS_NORMAL` | 7 gün | `:78` | **C** |
| `T2_THRESHOLD_DAYS_SINAV_ONCESI` | 7 gün | `:88` | C |
| `T3_DUSUS_ORANI` | 0,5 | `:121` | **I** (yapı A, oran I) |
| T3 "iki ardışık" koşulu | — | `:121` docblock | **A** |
| `T4_KONTROL_NOKTALARI_HAFTA` | [4, 8, 12] | `:124` | D + A (oynatma çürütüldü) |
| `T4_KOHORT_ORANI` | 0,70 | `:127` | **I** |
| `T4_MIN_ANLAMLI_ESIK` | 1,0 | `:163` | **E** |
| `YANITSIZLIK_ESIGI_SAAT` | 72 saat | `ResponseFollowUpPolicy.php:41` | D |
| `SESSIZLIK_ESIGI_GUN` | 7 gün | `DailyTriggerEvaluator.php:72` | **H** |
| `PASIF_ESIGI_GUN` | 14 gün | `EvaluateDailyTriggersCommand.php:114` | **I** |

### 1.2. Sıklık ve doz

| Sabit | Değer | Yer | Kat. |
|---|---|---|---|
| `HAFTALIK_UST_SINIR` | 1 | `MessageFrequencyPolicy.php:37` | D/H |
| `GUNLUK_UST_SINIR` | 10 | `:50` | **I** |
| `WeeklyHoursAvailable` seçenekleri | 1–7 gün | `WeeklyHoursAvailable.php` | **G** (anket S5) |
| `gunSayisiUstSiniri()` | 1…7 | `:41` | G (birebir eşleme) |
| `SESSIZLIK_SURESIZ_GUN` | 36.500 gün | `EngagementFlowService.php:71` | J (100 yıl ≈ süresiz) |

### 1.3. Zamanlama

| Sabit | Değer | Yer | Kat. |
|---|---|---|---|
| `VARSAYILAN_SAAT` | **12:00** | `MessageDispatchScheduler.php:62` | **I** |
| ~~`DENEME_PENCERESI_GUN`~~ | — | **SABİT SİLİNDİ (2026-12-30)**, bkz. §7.6 | — |
| ~~`FARK_ESIGI_SAAT`~~ | — | **SABİT SİLİNDİ (2026-12-30)**, bkz. §7.6 | — |
| `MIN_GOZLEM_ESIGI` | 4 gözlem | `mesaj_zamanlamasi_pipeline-v2.py:138` | **H** (§7.12) |
| ~~`MIN_FAZ_GOZLEM_ESIGI`~~ | — | **ÜRETİMDE DEĞİL (2026-12-30)** — emekli saat modelinin eşiğiydi; türetmesi §4.1'de tarihsel kayıt olarak korunuyor | — |
| `GUN_MIN_FAZ_GOZLEM_ESIGI` | 10 gözlem | `mesaj_zamanlamasi_gun_hibrit.py:198` | **A** (alt-örnekleme) |
| `KISISEL_GUN_SAYISI` | **her fazda 4** | `mesaj_zamanlamasi_gun_hibrit.py:209` | **A** (§7.14) |
| `TOPLAM_GUN_SAYISI` | 7 | `:135` | D (hafta) |
| `Q_ORANI` | 1/3 | `mesaj_zamanlamasi_hibrit.py:97` | **H** (açıkça geçici) |
| `COLD_START_ALPHA` | 0,05 | `pipeline-v2.py:115` | F (konvansiyon) |

### 1.4. Takvim ve persona

| Sabit | Değer | Yer | Kat. |
|---|---|---|---|
| `TERM_START_DATE` | 2027-02-23 | `DailyTriggerEvaluator.php:52` | **G** |
| Faz takvimi (6 satır) | Normal / Sınav Öncesi / Sınav Günü | `Version20260924213906.php:26-31` | G + D |
| Sınav Öncesi faz uzunluğu | 14 gün | aynı migration | **D** |
| `SINAV_GUNU_TARIH_ARALIKLARI` | 2027-04-10/11, 05-29/30 | `TriggerMessageCatalog.php:441` | **G** |
| `ILERI_YAS_ALT_SINIR` | 65 | `YasGrubu.php:38` | **F** |
| `GENC_UST_SINIR` | **25** | `YasGrubu.php:63` | **F** (Arnett, 2000, s. 469) |
| `EN_YUKSEK_YARIYIL` | 8 | `ImportYbsAnketiCommand.php:81` | G |

### 1.5. Akış/metin sabitleri

| Sabit | Değer | Yer | Kat. |
|---|---|---|---|
| `T1_ENGEL_VARYANTI` | 3 | `DispatchScheduledMessagesCommand.php:61` | E (katalogla eşleşme zorunlu) |
| `YAPISKAN_SON_VARYANT` | yalnızca T1 | `TriggerMessageSelector.php:55` | H |
| `CIKIS_IFADESI` | "mesaj göndermeyi durdur" | `WhatsAppWebhookController.php:685` | G/H |
| `YENIDEN_ETKINLESTIRME_KELIMESI` | "merhaba" | `:673` | H |
| `CikisOnayi::BUTONLAR` | Evet, durdur / Hayır, devam | `CikisOnayi.php:32` | E (ayrıklık zorunlu) |
| `DURDURMA_NIYETI` (5 dizgi) | — | `YanitTipiSiniflandirici.php:36` | E (buton kümelerinden türetilmiş) |

### 1.6. Teknik (J — tezde raporlanmaz)

`TOPLU_ISLEM_PARCA_BOYUTU` = 1000 (üç repository), `BATCH_SIZE` = 200 (üç komut), `TEKRAR` = 4000
ve `TOHUM` = 20261209 (`gerekce/kohort_n_esik.py`), `DOGUM_TARIHI_MIN/MAX` (yalnızca sentetik veri
üretimi).

---

## 2. Veriden türetilenler (A) — en güçlü sınıf

### 2.1. T3'ün "iki ardışık yarılanma" yapısı

**Soru:** tek bir haftalık yarılanma, kalıcı düşüşü geçici dalgalanmadan ayırt edebilir mi?

**Veri:** 2024-2025 bahar dönemi, 2025-03-03 → 2025-05-25 penceresi (dönem başı + 21 gün —
T3 üç haftalık geçmiş gerektirdiği için daha erken tetiklenemez — final bitişine kadar),
49.440 öğrenci.

**Üretici:** `python/kalibrasyon/t3_dusus_orani.py`. **Tam çağrı** (pencere bayrakları olmadan
sayılar tutmaz, betik öntanımlı olarak 146 günlük ham veri aralığını kullanır):

```
python kalibrasyon/t3_dusus_orani.py --yil 2024 --donem 2 \
    --pencere-basi 2025-03-03 --pencere-sonu 2025-05-25
```

**Ölçüt:** üç gösterge birlikte — tetiklenen gün oranı, en az bir kez tetiklenen öğrenci oranı,
ve **kaldıraç** (tetiklenme sonrası 7 gün sessiz kalma olasılığının taban orana bölümü).

| Kural | Tetiklenen gün | En az bir kez tetiklenen öğrenci | Kaldıraç |
|---|---|---|---|
| Tek yarılanma (eski) | %51,9 | %65,1 | 1,44× |
| **İki ardışık (yürürlükte)** | **%13,0** | **%41,0** | **1,60×** |

> **SAYILAR 2027-01-01'DE DÜZELTİLDİ.** Bu tablo daha önce %55,4 / %95,1 / 1,37× ve
> %12,1 / %41,7 / 1,71× diyordu. Üretici betik o gün geri geldiğinde (iki gün "kayıp" olarak
> taşınmıştı) **beyan edilen sayılar yeniden üretilemedi** ve betiğin kendi doğrulama kontrolü
> düştü. Pencere kırpması farkın çoğunu kapattı — iki ardışık kuralın öğrenci payı %41,0, beyan
> edilen %41,7'ye çok yakın — ama tek yarılanmanın öğrenci payı hâlâ 30 puan uzak ve öğrenci
> sayısı 654 fazla (49.440 ↔ 48.786), yani popülasyonda belgelenmemiş bir süzgeç farkı var.
> Koşulabilir bir üretici dururken yeniden üretilemeyen sayıları korumak `/olcum`'a aykırı
> olduğundan betiğin çıktısı esas alındı. **İddia değişmedi:** iki ardışık kural hâlâ tek
> kuralın dörtte biri kadar tetikleniyor ve kaldıracı daha yüksek.

**Reddedilen alternatifler de ölçüldü** — bu, türetmeyi savunulabilir kılan asıl ayrıntıdır:
"kendi haftalık ortalamasının altı" tetiklenmeyi %68'e çıkarıp kaldıracı 1,22'ye düşürdü
(ortalamanın altında kalmak tanım gereği haftaların yarısında olur); "koşul 7 gün üst üste
sürsün" gün oranını düşürdü ama öğrenci oranını %89,8'de bıraktı.

> **REDDEDİLEN İKİ ALTERNATİFİN ÜRETİCİSİ YOK** (2027-01-01'de saptandı, `method.md` §7.9'a
> eklendi). `t3_dusus_orani.py`'nin `YAPILAR` listesi yalnızca `tek` ve `iki_ardisik` içeriyor;
> "kendi haftalık ortalamasının altı" ve "koşul 7 gün üst üste" hiçbir betikten üretilemiyor.
> Bu iki satır **tezde kullanılacaksa önce üretici yazılmalıdır** — yukarıdaki asıl tablo
> üretilebilir, bunlar değil.

**Bedeli açıkça kabul edildi:** iki karşılaştırma üç haftalık geçmiş gerektirdiği için T3 dönemin
ilk ~3 haftasında hiç tetiklenemez. T3 bir *eğilim* tetikleyicisi olduğundan kabul edildi.

**Kapsam boşluğu olmadığı gösterildi:** tamamen duran öğrenci T3'ün değil T2'nin işidir ve T2
daha yüksek önceliklidir; bir hafta düşüp toparlanan öğrenci ise zaten mesaj gerekmeyen gruptur.

> ⚠ **Üretici betik bulunamadı.** Bu sayılar `DailyTriggerEvaluator.php:121` docblock'unda
> kayıtlı ama `python/` ve `arsiv/` altında bunları üreten betik **yok**. `/olcum` kuralı gereği
> tezde geçecekse yeniden yazılmalıdır. Bkz. §7.9.

### 2.2. T4'ün kontrol noktaları ve kohort medyanının davranışı

**Veri:** 2024-2025 bahar, dönemde en az bir erişimi olan 49.384 öğrenci, resmî ders başlangıcı
2025-02-10'a göre.

| Hafta | Kohort medyanı (kümülatif erişim) |
|---|---|
| 4 | 0 |
| 8 | 1 |
| 12 | 19 |

**Bulgu:** T4'ün ön koşulu (`medyan × 0,70 > 1`) referans veride **yalnızca 12. haftada**
sağlanıyordu. Sebep de ölçüldü: bu popülasyonda ilk erişim **çift modlu** ve takvim olaylarına
kilitli — %23,2'si canlı derslerin başladığı 4. haftada, %25,0'ı ara sınav haftası olan 10.
haftada. Kümülatif bir kohort medyanı ara sınav sıçramasından önce ayırt edici değildir.

**Kontrol noktalarının neden oynatılmadığı da ölçümle çürütüldü:** "4'ü 6 yap" önerisi denendi,
resmî başlangıca göre 6. haftada medyan **hâlâ 0**. Ayrıca tek bir dönemin takvimine uydurulmuş
bir hafta sayısı savunulamazdı; [4, 8, 12] ise bir **ilkedir** (14 haftalık dönemde 4 hafta
arayla üç eşit nokta) — yani kusur haftalarda değil beyan edilmemiş ön koşuldaydı ve düzeltme
oraya yapıldı.

**Sonuç, sınırlılık olarak raporlanıyor:** T4, dört tetikleyici arasında ampirik olarak **en
zayıf** olanıdır.

> ⚠ Bu sayıların üretici betiği de bulunamadı (§7.9).

### 2.3. Gün modelinin eşiği (`GUN_MIN_FAZ_GOZLEM_ESIGI` = 10)

**Yöntem:** ampirik **alt-örnekleme** (`python/kalibrasyon/gun_esik.py`). Saat modelinin BLUP shrinkage
formülü **bilerek ödünç alınmadı**, çünkü gün modeli kategorik/top-N bir modeldir ve varyans
ayrıştırması aynı anlama gelmez.

1. Her faz için, o fazda ≥ `MIN_TRUE_N` gözlemi olan veri-zengin öğrenciler bulunur; bunların
   **tüm** verisinden çıkan top-N gün, o öğrenci için "gerçek" kabul edilir.
2. Artan n ile alt-örneklem çekilip tahminin gerçeğe yakınsaması ızgara taramasıyla izlenir.
3. Bireysel tahminin popülasyon taban çizgisini geçtiği n, eşik olur.

**Kapsamı sınırlıdır ve kodda yazılıdır:** eşik yalnızca `KISISEL_GUN_SAYISI` (3/4) için
geçerlidir; `TOPLAM_GUN_SAYISI`'nın (7) kalan günleri **her zaman** popülasyondan doldurulur —
onlar için eşik yoktur.

**Reddedilen alternatif:** bireysel veriden tüm 7 günü sıralamaya çalışmak denendi (`top_n=7`) ve
**hiçbir n'de** popülasyon taban çizgisini geçemedi.

### 2.4. Kişisel gün sayısı (3 / 4 / 4)

**Her fazda 4** (2027-01-01'e kadar: normal hafta 3, sınav öncesi fazları 4). Listenin kaç
sırasının öğrencinin kendi verisinden doldurulacağını belirler; kalanı popülasyondan tamamlanır.

**ÖNCEKİ GEREKÇE DÖNGÜSELDİ ve bu bölüm onu tekrarlıyordu:** değerin "aynı alt-örnekleme
metodolojisiyle doğrulandığı" yazıyordu, oysa `kalibrasyon/gun_esik.py` değeri **girdi olarak
okur** ve `top_n`'i hiç taramaz. Gerçek türetme 2027-01-01'de yapıldı
(`gerekce/kisisel_gun_sayisi.py`, iki boyutlu (N, n) taraması, ölçüt N'e özgü popülasyon
tabanı): 14 günlük pencerede ve üretim gözlem eşiğinde (n = 10) **N\* = 4, üç fazda da**.
Faz ayrımı bu eşikte desteklenmiyor; bir basamak yukarıda (N = 5) beliriyor. Tam kayıt:
`degisken_kararlari.md` madde 9, tartışma §7.14.

### 2.5. Karşılaştırma kohortu için minimum n

`python/gerekce/kohort_n_esik.py` — **parametrik varsayım yok.** Gerçek dağılımdan
(`ogrenci_erisim_ozeti.donem_kumulatif_erisim_sayisi`, ~53 bin öğrenci) yerine koymadan n kişilik
örneklemler çekilir (gerçek bir kohort seçimi gibi, 4000 tekrar, sabit tohum) ve her örneklem
için üç şey hesaplanır:

- medyan ve ondan türeyen T4 eşiği (medyan × `T4_KOHORT_ORANI`; **0,50**, 2026-12-29'da
  0,70'ten düşürüldü — betiğin sabiti güncel, düzyazısı 2026-12-31'de ona uyduruldu),
- **karar uyuşmazlığı:** tam popülasyon eşiğine göre kararın kaç öğrenci için değiştiği (eşik
  skaler olduğu için iki karar kümesi iç içe aralıklardır; uyuşmazlık tam olarak iki eşik
  arasında kalan öğrenci oranıdır — `searchsorted` ile **tam hesap**, yaklaşım değil),
- **dejenere medyan riski:** `medyan × 0,50 ≤ 1` olduğunda T4'ün ön koşulu
  (`T4_MIN_ANLAMLI_ESIK`) sağlanmaz ve tetikleyici tamamen devre dışı kalır.

**Bu risk havuz dağılımında DOĞRULANMADI** (2026-12-31 koşumu): aday n'lerin hiçbirinde
(20-5000, 4000 tekrar) dejenere medyan çıkmadı — havuz medyanı 29 ve n = 20'de bile 2,5.
yüzdebirlik 8. Betiğin önceki düzyazısı *"küçük kohortlarda sıfır yığını bunu gerçekten
üretiyor"* diyordu; bu ifade bu veriyle desteklenmiyor ve düzeltildi. Dejenere medyan
gerçek bir risk olarak **zaman ekseninde** duruyor (dönem başında kümülatif medyan 0'dır —
4. ve 8. hafta kontrol noktaları bu yüzden sessiz, bkz. `T4_MIN_ANLAMLI_ESIK`), örneklem
hacmi ekseninde değil. Betik dönem **sonu** anlık görüntüsünü örnekliyor
(`ogrenci_erisim_ozeti`'nde `student_id` birincil anahtar, öğrenci başına tek satır).

**KOHORT TANIMI DEĞİŞTİ (2026-12-31).** T4 kohortu artık havuzun tamamı değil, öğrencinin
**kendi bölümü** (kullanıcı kararı; `DailyTriggerEvaluator::kohortMedyanlariniHesapla()`).
Bu betik hâlâ **havuz dağılımından** örnekliyor, çünkü bölüm içi dağılım ölçülemiyor: `ogrenci`
tablosunda `bolum_kodu`/`bolum_adi` kolonları **var** ama tarihsel erişim havuzu anonim geldiği
için 53.431 satırın 53.331'inde boş. Bu yüzden buradaki n → uyuşmazlık eğrisi, bölüm kohortu
için **vekil** bir ölçüdür; bölüm içi dağılım daha homojen olacağından gerçek savrulma bir
miktar küçük olabilir.

Aday n'ler: 20, 30, 36, 50, 64, 100, 200, 500, 1000, 5000 — kullanıcının gerçek senaryosu
(5 bölüm, 200 öğrenci) dahil.

**Betiğin kendi beyan ettiği sınırlılık:** `ogrenci` tablosunda bölüm/program kolonu **yok**, bu
yüzden bölüm-içi dağılım ölçülemiyor; havuz dağılımı vekil olarak kullanılıyor.

> ⚠ Betik var ama **sonucu bir sabite dönüşmemiş** — kodda "minimum kohort n" diye bir kısıt
> yok. Bkz. §7.10.

---

## 3. Gruplama ve dış geçerlik: geçmiş dönem verisi bu döneme taşınabilir mi?

### 3.1. Geçmiş verinin kimliği — ortada **tek** bir gerçek dönem var

Veritabanı bugün (2026-12-28) sorgulandığında:

| Etiket | Erişim satırı | Öğrenci | Takvim penceresi | Niteliği |
|---|---|---|---|---|
| **(2024, 2)** | 3.778.335 | **49.384** | 2025-02-03 → 2025-06-28 | **Gerçek kurumsal veri** — ayrıca 934.649 giriş kaydı, 362.667 sınav sonucu |
| (2026, 2) | 40 | 7 | 2026-12-19 | Canlı duman testi |
| (2027, 1) | 31.836 | 301 | 2027-01-26 → 2027-06-18 | **Sentetik** — arketip öğrencilerin 750 günlük kaydırması |

**Etiket tuzağı (betikte yazılı):** `yil`, akademik yılın **başlangıç** yılıdır. Yani
**(2024, 2) = Şubat–Haziran 2025**. Yeni dönem (2025, 2) olarak yüklenmezse "aynı mevsim
dönemi" eşleştirmesi sessizce yanlış çalışır.

Sonuç: ampirik olarak türetilmiş **her** değer tek bir kaynaktan gelir — **2025 Bahar dönemi,
kurum geneli, 49.384 öğrenci, müdahale yokken.** İkinci bir gerçek dönem yoktur; (2027, 1)
aynı dönemin kaydırılmış kopyasıdır ve bağımsız bir gözlem **değildir**.

### 3.2. Gruplama: hangi değer hangi veri kümesinden

**Grup A1 — 2025 Bahar davranış verisinden doğrudan**

| Değer | Analiz birimi | n | Pencere |
|---|---|---|---|
| T2 = 7 gün (işletim noktası) | öğrenci-günü boşlukları, faza atanmış | 49.384 | dönem geneli, sabit takip ufku |
| T3 "iki ardışık yarılanma" | öğrenci-günü × haftalık pencereler | 48.786 | 2025-03-03 → 2025-05-25 |
| T4 kontrol noktası davranışı (medyan 0/1/19) | kümülatif erişim, kohort medyanı | 49.384 | resmî başlangıç 2025-02-10'a göre hafta 4/8/12 |
| İlk erişimin çift modluluğu (%23,2 / %25,0) | öğrenci başına ilk erişim haftası | 49.384 | dönem geneli |
| Kohort minimum n analizi | `donem_kumulatif_erisim_sayisi` dağılımı | ~53.431 | dönem sonu anlık görüntü |
| MDE'nin dağılım girdileri (ort. 0,069 · ss 0,091) | aktif gün oranı | 2024 bahar havuzu | dönem geneli |

**Grup A2 — 2025 Bahar üzerine kurulan modelden (veri → model → eşik)**

| Değer | Nereden |
|---|---|
| ~~`MIN_FAZ_GOZLEM_ESIGI` = 4~~ | `mixedlm` kalıntı/kişiler-arası varyansından (λ formülü) — **üretimde değil**, §4.1 |
| `GUN_MIN_FAZ_GOZLEM_ESIGI` = 10 | alt-örnekleme + ızgara taraması |
| `KISISEL_GUN_SAYISI` = 3/4/4 | aynı alt-örnekleme, faz başına |
| Popülasyon fallback saatleri (Seçenek A) | aynı modelin popülasyon kolu |

**Grup A3 — veriden değil, kendi metin korpusumuzdan**

Hitap kademelerinin ayrım gücü (`metin_kodlama.py` TABLO D, 52 blok). Öğrenci davranışı
ölçmez; **üretilen metni** ölçer. Dolayısıyla dönem/popülasyon taşınabilirliği sorunu bu grubu
hiç ilgilendirmez — tek sınırı metin korpusunun kendisidir.

**Grup B — hiçbir veri kümesinden (karşılaştırma için)**

T3'ün 0,5'i, `PASIF_ESIGI_GUN`, `GUNLUK_UST_SINIR`, `VARSAYILAN_SAAT`, `MIN_GOZLEM_ESIGI`,
`SESSIZLIK_ESIGI_GUN`,
`Q_ORANI`, `r`. Bunlar için taşınabilirlik sorusu **sorulmaz bile** — önce bir türetme gerekir
(§7).

### 3.3. Boşluk bir yıl değil, **iki yıl**

Kalibrasyon dönemi **2025 Bahar**, pilot dönemi **2027 Bahar** (başlangıç 2027-02-23). Arada
2026 Baharı var ve o dönemin verisi veritabanında **yok**. Yani "geçen yılın aynı dönemi"
ifadesi bu projede doğru değil: **iki yıl öncesinin** aynı dönemidir.

Bunun iki ayrı sonucu var:

- **Mevsim eşleşmesi korunuyor** (ikisi de bahar) — bu iyi haber ve tesadüf değil, tasarımın
  kendi şartı (`saptanabilir_etki.py`: *r, aynı öğrencilerin iki ardışık **aynı mevsim**
  dönemindeki oranları arasındaki korelasyondur*).
- **Ardışıklık yok.** İki dönem arasında bir dönemlik boşluk olması, kurumsal değişimi
  (platform güncellemesi, ders yapısı, kayıt profili) gözlemlenemez kılar. Değişim olmadığı
  **varsayılıyor**, gösterilmiyor.

### 3.4. Dört taşınabilirlik sorusu

Kalibrasyon verisiyle pilot arasındaki farkları dört başlıkta ayırmak gerekir; dördü de aynı
ağırlıkta değildir.

**1. Mevsim eşleşmesi — ✅ iyi.** İkisi de bahar dönemi. Uzaktan eğitimde dönem içi davranış
takvim olaylarına kilitli olduğu için (ölçümde görüldü: ilk erişimin %23,2'si canlı derslerin
başladığı haftada, %25,0'ı ara sınav haftasında) mevsim eşleşmesi **asıl** koruma budur.

**2. Takvim hizası — ⚠ kısmi, ve bir yerde açıkça bozuk.** Sınav tarihleri iki dönemde farklı
(2025: ara sınav 04-19/20, final 05-24/25 · 2027: 04-10/11, 05-29/30) — bu beklenen ve
`DonemTakvimi` tam da bunun için parametrik. Ama **sınav öncesi pencere uzunluğu** da farklı:

```
BAHAR_2024_TAKVIMI:  sinav_oncesi_pencere_gun = 14   (2027-01-01'e kadar: 7, VARSAYILANDAN)
BAHAR_2027_TAKVIMI:  sinav_oncesi_pencere_gun = 14
```

**KUSUR KAPANDI (2027-01-01, Z24).** 2027-01-01'e kadar iki takvim farklıydı ve fark
*bilinçli* sanılıyordu; değildi. `BAHAR_2024_TAKVIMI` bu alanı **hiç vermiyordu** ve
dataclass'ın `= 7` varsayılanını sessizce miras alıyordu — yani tüm kalibrasyon 7 günlük
pencerede koştu, üretim 14 günlük pencerede çalıştı.

Pencere **ölçüldü** (`gerekce/sinav_oncesi_pencere.py`) ve **14** çıktı; iki takvim de artık
açıkça 14 veriyor ve **alanın varsayılanı kaldırıldı** (vermeyen kod `TypeError` ile düşer).
Kusurun kaynağı sessiz mirastı; varsayılan kaldıkça yeni dönemde tekrarlanırdı.

`KISISEL_GUN_SAYISI` de aynı koşumda 14 günlük pencerede yeniden türetildi
(`gerekce/kisisel_gun_sayisi.py`): üç fazda da **N\* = 4**, faz ayrımı kaldırıldı. Ayrıntı
§7.14 ve `degisken_kararlari.md` madde 9.

**3. Popülasyon eşleşmesi — ⚠⚠ en zayıf halka.** Kalibrasyon popülasyonu **kurum geneli**:
tüm programlar, tüm sınıflar. Pilot ise **3. sınıf YBS gönüllüleri**. Aradaki örtük varsayım
"davranış dağılımı alt popülasyonda da aynı"dır ve bu varsayım **sınanamıyor**, çünkü:

```
ogrenci tablosu: 53.431 satır
  bolum_kodu dolu: 100
  sinif dolu:      100  (1. sınıf 21 · 2. sınıf 31 · 3. sınıf 40 · 4. sınıf 8)
```

Yani geçmiş verideki 49.384 öğrencinin **bölümü ve sınıfı bilinmiyor**. Kalibrasyonu 3. sınıfla
sınırlamak teknik olarak mümkün değil. `gerekce/kohort_n_esik.py` bu sınırlılığı zaten beyan ediyor
(*"`ogrenci` tablosunda bölüm/program kolonu YOK… havuz dağılımı vekil olarak kullanılıyor"*)
ama sınırlılık yalnızca T4'ü değil **bütün A1 grubunu** ilgilendiriyor.

**4. Müdahalesizden müdahaleliye — ⚠⚠⚠ yapısal ve kaçınılmaz.** Bütün eşikler **mesaj
gönderilmeyen** bir dönemde kalibre edildi. Pilotta aynı eşikler, mesaj alan öğrencilere
uygulanacak — ve müdahalenin kendisi davranışı değiştirirse (çalışmanın tüm amacı budur)
eşiklerin precision/recall değerleri **tanım gereği kayar**. Bu bir kusur değil, müdahale
araştırmasının yapısıdır; ama şu ifadeyi zorunlu kılar: kalibrasyon sonuçları
**müdahale öncesi işletim noktaları**dır, pilot dönemi için öngörü değildir.

### 3.5. `Q_ORANI`'nın "ikinci dönemi" sahte — bu raporun bulgusu

`_sim_q_esik.py:89` şunu söylüyor:

```python
AKTIF_DONEM = (2027, 1)  # (2026-10-18) 2024/2 -> 2027/1 geçişi artık gerçek veride var
```

Bu **yanıltıcı**, çünkü (2027, 1) 2024/2'nin 750 gün kaydırılmış kopyasıdır. Dönemler arası
kayma (Q) böyle bir "geçişten" türetilirse, ölçülen şey kayma değil **kaydırma artığıdır**.
Bugünkü sorgular bunu doğruluyor:

| Kanıt | Değer |
|---|---|
| `saat_tahmini_gecmisi` (2027,1) hesaplanma tarihi | **2026-10-17** |
| Aynı tablodaki satır sayısı | 160.293 = 53.431 × 3 faz (yani 53 binin tamamı) |
| Oysa `materyal_erisim_log` (2027,1) bugün | **301 öğrenci** |
| İki dönem eşleştirildiğinde aynı tahmini saat | 80.528 / 160.293 (**%50,2**) |
| Ortalama mutlak fark | **1,61 saat** |
| Aynı `n_gozlem` | 59.422 / 160.293 (%37,1) |

Okunuşu: o tahminler, **artık var olmayan** bir veri kümesinden (53 binin tam kaydırılmış
kopyası) üretilmiş; o kopya 2026-12-11'de 301 öğrencilik arketip simülasyonuyla
**üzerine yazılmış**. İki dönem arasındaki farkların kaynağı davranış değişimi değil,
kaydırmanın dönem sonunda **kesmesi** (145 günlük kaynak → 97 günlük hedef) ve bunun
`n_gozlem`'i düşürüp bazı öğrencileri popülasyon fallback'ine itmesi.

**İki betik birbiriyle çelişiyor** ve bu rapor çelişkiyi çözüyor:

- `saptanabilir_etki.py` / `mesaj_zamanlamasi_hibrit.py`: *"DB'de şu an 0 geçiş var"* → **doğru**.
- `_sim_q_esik.py:89`: *"geçiş artık gerçek veride var"* → **bayat/yanlış**, düzeltilmeli.

**Sonuç:** `Q_ORANI = 1/3` kategorisinde (**H**) kalır ve `_sim_q_esik.py` (2027, 1) üzerinde
**çalıştırılmamalıdır** — çalıştırılırsa yapay olarak küçük bir Q üretir ve saat modeline
hak etmediği bir güven verir.

> **KAPANIŞ NOTU (2026-12-31).** Betik **silindi**, yani bu uyarı artık uygulanamaz hale geldi;
> ve `Q_ORANI`'nın kendisi tasarımdan çıktı (harman yerine zincir — bkz. §7.15). Buradaki
> bulgu yine de **silinmedi**, çünkü Q'dan bağımsız olarak geçerli: `(2027, 1)` döneminin
> **sentetik** olduğunu ve `saat_tahmini_gecmisi`'ndeki 160.293 satırın artık var olmayan bir
> veri kümesinden üretildiğini gösteriyor. O tespit `GECMIS_BIRAKMA_ESIGI`'nin vekil ölçümle
> türetilmek zorunda kalmasının da sebebidir.

### 3.6. Madde madde: ne kadar taşınabilir?

| Değer | Taşınabilirlik | Niçin | Ne yapılmalı |
|---|---|---|---|
| **T3 (iki ardışık yarılanma)** | **yüksek** | Kural **göreli**: öğrencinin kendi önceki haftasıyla karşılaştırıyor. Popülasyon ya da dönem kayarsa kıyas noktası da birlikte kayar | Olduğu gibi taşınır; dönem sonunda doğrulanır |
| T2 (7 gün) | orta-iyi | Boşluk tabanlı, öğrenci-günü çözünürlüğünde ve **sabit takip ufku** kullanıyor — takvim uzunluğuna dayanıklı. Ayrıca işletim noktası zaten temkinli seçilmiş (F1 optimumu ≈ 30 gün iken 7) | Pilot sonunda kendi verisiyle yeniden kalibre et |
| Saat eşiği (λ, = 4) | orta | Formül taşınır; **sonuç** taşınmaz — λ popülasyonun varyans yapısına bağlı, pilot popülasyonu farklı | Pilot verisiyle λ yeniden hesaplanabilir (formül hazır) |
| `GUN_MIN_FAZ_GOZLEM_ESIGI` (10) | orta | Alt-örnekleme kurum geneli havuzda yapıldı | Pilot havuzu çok küçük; kurum geneli eşik korunur, bu **beyan edilmeli** |
| `KISISEL_GUN_SAYISI` (4) | orta | ~~7 günlük pencerede türetildi~~ — **2027-01-01'de 14 günlük pencerede yeniden türetildi** (§7.14); kalan risk popülasyon eşleşmesi | Pilot verisiyle yinelenmeli |
| **T4 (medyan × 0,70)** | **düşük** | Eşik **mutlak** ve kohorta bağlı; pilot kohortu (~200) kalibrasyon havuzundan (49.384) hem küçük hem farklı popülasyon. Dejenere medyan riski gerçek (havuzda %7,5 sıfır) | Kohort medyanı pilotun **kendi kohortundan** hesaplanmalı, devralınmamalı; minimum n karara bağlanmalı (§7.10) |
| MDE (σ = 0,091) | orta | Kurum geneli dağılımdan; gönüllü alt popülasyonun varyansı farklı olacak. Betik zaten "büyüklük mertebesi" diyor | Gönüllü listesi kesinleşince σ yeniden hesaplanmalı |
| `r` = 0,65 | **yok** | İki ön-dönem gerektiriyor, bir tane var | Şubat–Haziran 2026 verisi kurumdan istenmeli; gelene kadar varsayım olarak raporlanmalı |
| `Q_ORANI` = 1/3 | **yok** | Gerçek dönem geçişi yok (§3.5) | ~~İkinci dönem beklenecek~~ → **tasarımdan çıktı** (§7.15); yalnızca emekli saat modelinde |
| Hitap kademesi ayrımı | ilgisiz | Metin korpusunu ölçer, öğrenciyi değil | — |

### 3.7. Genel ilke: göreli kurallar taşınır, mutlak kurallar taşınmaz

Tablodaki dağılımın tesadüf olmayan bir örüntüsü var:

- **Göreli** eşikler (T3: kendi önceki haftası · T2: kendi son erişimi) iyi taşınıyor, çünkü
  referans noktası öğrencinin kendisidir ve popülasyon/dönem kaydığında birlikte kayar.
- **Mutlak** eşikler (T4: kohort medyanı · `KISISEL_GUN_SAYISI`: faz penceresi uzunluğu ·
  MDE: popülasyon varyansı) kötü taşınıyor, çünkü referans noktası **dışarıdadır** ve o dışarısı
  değişmiştir.

Bu, tezde savunulabilir bir tasarım ilkesi olarak yazılabilir — ve T4'ün neden "ampirik olarak
en zayıf tetikleyici" olduğunun da asıl sebebidir: zayıflığı eşiğinin değerinden değil,
**mutlak olmasından** geliyor.

### 3.8. Tezde kurulacak cümle

> Eşikler, 2025 Bahar dönemine ait kurumsal veriyle — **müdahale yokken** ve **kurum geneli**
> popülasyonda — kalibre edilmiştir. Pilot ise 2027 Bahar döneminde, 3. sınıf Yönetim Bilişim
> Sistemleri öğrencilerinden oluşan gönüllü bir alt örneklemde ve müdahale altında
> yürütülecektir. Üç farkın (iki yıllık zaman aralığı, popülasyon daralması, müdahalenin
> varlığı) her biri eşiklerin işletim noktasını kaydırabilir. Bu nedenle kalibrasyon sonuçları
> **müdahale öncesi işletim noktaları** olarak raporlanmakta, pilot dönemi için öngörü olarak
> sunulmamaktadır; dönem sonunda aynı betiklerle pilotun kendi verisi üzerinde yeniden
> hesaplanacaktır. Göreli tanımlı eşikler (T2, T3) bu kaymalara görece dayanıklı, kohort
> referansına dayanan T4 ise duyarlıdır.

---

## 4. Formülden türetilenler (B)

### 4.1. ~~`MIN_FAZ_GOZLEM_ESIGI`~~ = 4 — BLUP shrinkage · **ÜRETİMDE DEĞİL, tarihsel kayıt**

> **BU BÖLÜM TARİHSEL BİR KAYITTIR (2027-01-01'de netleştirildi).** Sabit 2026-12-30'da
> üretimden çıktı (sürekli saat kestirimi bırakıldı) ve **çalışan hiçbir kodda geçmiyor** —
> yalnızca yorumlarda ve bu belgede. Envanterden (§1) ve kategori sayımından (§8) da çıkarıldı.
>
> **AMA SİLİNMİYOR:** aşağıdaki türetme hâlâ yük taşıyor. `kalibrasyon/gun_esik.py` ve
> `kalibrasyon/dilim_esigi.py`, λ formülünü **bilerek ödünç almadıklarını** bu bölüme atıfla
> beyan ediyor (§4.3, 2. uyarı); ayrıca emekli saat modeli tezde **yöntem karşılaştırması**
> için duruyor. Gerekçe silinirse o iki beyan dayanaksız kalır.
>
> **ESKİ UYARI ARTIK GEÇERSİZ:** burada *"iki ayrı sabit, aynı değer — `MIN_GOZLEM_ESIGI` de
> 4'tür, karıştırılmamalı"* yazıyordu. İkiz ortadan kalktığı için karışma riski de kalktı;
> `MIN_GOZLEM_ESIGI` artık tek başına duruyor ve kendi kaydı **madde 13 / §7.12**'dedir.

Rastgele seçilmedi; **güvenilirlik katsayısından** türetildi:

```
lambda = n / (n + w),    w = sigma² / tau²(faz)
```

- `sigma²` = karma etkiler modelinin (`mixedlm`) kalıntı varyansı (`r.scale`),
- `tau²(faz)` = o fazın kişiler-arası (between-student) birleşik varyansı (`r.cov_re`),
- `lambda` = bireysel BLUP'un ne kadar "kendi verisine" dayandığını gösteren katsayı
  (0 = saf popülasyon, 1 = saf birey).

Eşik, λ'nın kabul edilebilir bir düzeye çıktığı n'dir: `n_eşik(faz) = w(faz) · λ/(1−λ)`.

**TÜRETME BETİĞİ SİLİNDİ (2026-12-31).** `python/_sim_n_esik.py` kaldırıldı, çünkü ürettiği
sabiti yalnızca **emekli** saat modeli (`mesaj_zamanlamasi_hibrit.py`) kullanıyordu; üretimdeki
dilim modeli `MIN_FAZ_GOZLEM_ESIGI`'yi hiç okumuyor. Formül ve sonuç yukarıda **korunmuştur**;
yeniden koşulamaz.

**BU SABİT ARTIK ÜRETİMDE DEĞİL.** 2026-12-30'a kadar `observed_time_window_*`'un hangi
yöntemle üretildiğini belirleyen eşik buydu; o tarihte sürekli saat kestirimi bırakıldı ve
yerine modal dilim + beş kademeli zincir geldi. Tezde bu eşik **yalnızca yöntem
karşılaştırmasında** anılmalı, yürürlükteki tasarımın parçası olarak değil.

Bu, projedeki **tek** "türetilmiş" sınıfındaki model eşiğiydi ve `KARARLAR.md` bunu açıkça böyle
raporlamaktadır (*"yalnızca bireysel saat tahminine geçiş eşiği, λ formülünden"*).

### 4.2. Saptanabilir en küçük etki (MDE)

`python/saptanabilir_etki.py` — tezin güç/örneklem tartışmasının tamamı.

**Neden MDE, güç değil:** güç hesabı beklenen etki büyüklüğünü (*d*) **bilmeyi** gerektirir, oysa
*d* bu çalışmada varsayımdır. MDE aynı denklemi ters çözer — gücü %80'de sabitler ve *d*'yi
çözer — böylece varsayımı ortadan kaldırır ve tasarımın **ne görebildiğini** söyler. Savunulacak
cümle budur; güç tabloları etik kurul dosyası için tutulur.

**Denklem** (fark-içinde-fark, değişim skoru üzerinde iki grup, z yaklaşımı):

```
d = (z_{1−α/2} + z_{güç}) · sqrt(1/n₁ + 1/n₂) · sqrt(2(1−r))
```

**Sonuç değişkeni:** `aktif_gün_oranı` = (en az bir materyal erişimi olan ayrı gün sayısı) /
(dönemdeki gün sayısı).

**Betiğin kendi beyan ettiği sınırlar** — tez metnine yazılmalı:

- **Dağılım çarpık.** 2024 bahar verisinde aktif gün oranının ortalaması 0,069, standart sapması
  0,091 — standart sapma ortalamadan büyük. Normal varsayımına dayanan *d* bu veride **kabadır**;
  gerçek analizde oran ölçeği/logit kullanılacağı için rakam değişecektir. MDE bir **büyüklük
  mertebesi** olarak okunmalıdır.
- z yaklaşımı; küçük örneklemde t dağılımı daha muhafazakârdır.
- Eşleştirmenin kazancı **yalnızca r üzerinden** modellenir; eşleştirme kalitesi (gözlenmeyen
  karıştırıcılar) güce değil **yanlılığa** etki eder ve burada yoktur.
- Kümelenme (ders, program) yok sayılmıştır.
- Hesap **güç** sorusunu yanıtlar, **iç geçerlik** sorusunu değil.

**Kategori notu (`KARARLAR.md`'den):** *"MDE türetilmiş (formülden + gerçek dağılımdan), ama r
hâlâ muhakemeye dayanan — kategori yükseltilmemeli."* Bu rapor o ayrımı korur: MDE **B**, r **H**.

---

### 4.3. Betiklerin kullandığı istatistiksel yöntemler — tez dökümü

**Niçin burada:** tezde "şu eşik şu betikten çıktı" demek yetmez; **hangi yöntemle** çıktığı da
yazılmalı. Aşağıdaki döküm sekiz betiğin tamamını kapsıyor (yalnızca kategori B'yi değil) ve her
satır betiğin kendi docblock'undaki **YÖNTEMİN ADI** bloğuyla birebir aynıdır — tek kaynak
koddur, bu tablo onun özetidir.

**Ortak özellik — BİR İSTİSNAYLA:** betiklerin çoğu hipotez testi kurmuyor, p-değeri
üretmiyor; yeniden örneklemeye ya da karşı-olgusal yeniden koşuma dayanıyorlar. Bu bilinçlidir:
sorular "fark anlamlı mı" değil, "karar kuralı hangi noktada değişiyor" biçiminde kurulmuştur.

**İSTİSNA: `dilim_kayma.py` McNemar testi kullanır** (süreklilik düzeltmeli ki-kare, p değeri
ile). Gerekçesi o betiğin kendi docblock'unda yazılı ve doğrudur: faz özgüllüğünü sınarken AYNI
öğrenci iki kural altında da değerlendirildiği için bağımsız oran testi **yanlış** olurdu;
eşlenmiş uyumsuz çiftlere bakmak gerekir.

    McNemar:  ki-kare = (|b − c| − 1)² / (b + c),    b, c = uyumsuz çiftler

Bu satır 2027-01-01'de **düzeltildi**: önceki hâli "sekiz betiğin hiçbiri" diyordu ve
`dilim_kayma.py` için YANLIŞTI. Hata, envanter yazılırken yapılan arama komutunun sessizce
boş dönmesinden kaynaklandı — iddia doğrulanmadan yazılmıştı.

#### Kalibrasyon betikleri (bir sabit üretir, koda elle taşınır)

| Betik | Ürettiği sabit | Yöntemin adı | Çekirdek formül | Seçim ölçütü |
|---|---|---|---|---|
| `kalibrasyon/dilim_esigi.py` | `SORMA_MIN_BIRIM` = 10 | Ampirik alt-örnekleme ile **kip sınıfı tutarlılığı** (resampling-based modal-class agreement) | `İsabet(n) = ort_ö (1/R) Σ_r 1[kip(S_ö,r⁽ⁿ⁾) = kip(S_ö^tam)]`, R = 200 | **Popülasyon taban çizgisini geçme noktası**: `n* = min{n : İsabet(n) > Taban}` |
| `kalibrasyon/dilim_kayma.py` | `GECMIS_BIRAKMA_ESIGI` = 4 | **Yarı-bölme (split-half) vekil karşılaştırması** + alt-örneklemeli kesişim · **faz özgüllüğü için McNemar** (eşlenmiş, süreklilik düzeltmeli) | `Yeni(n) = ort_ö (1/R) Σ_r 1[kip(S⁽ⁿ⁾⊂yarı₂) = kip(yarı₂)]`, R = 200 | **İki kestiricinin kesişimi**: `n* = min{n : Yeni(n) > Eski}` |
| `kalibrasyon/gun_esik.py` | `GUN_MIN_FAZ_GOZLEM_ESIGI` = 10 | Ampirik alt-örnekleme ile **top-N küme örtüşmesi** (set overlap) | `Örtüşme(n) = ort_ö (1/R) Σ_r \|topN(S⁽ⁿ⁾) ∩ topN(S^tam)\| / N`, R = 50 | **Beyan edilmiş hedef oran** τ = 0,70 |
| `kalibrasyon/t2_esik.py` | T2 eşikleri (gün) | **Tanı doğruluğu eşik taraması** (diagnostic-accuracy threshold sweep), sağ-sansür düzeltmeli | `F1(e) = 2·P·R/(P+R)`, `P = TP/(TP+FP)`, `R = TP/(TP+FN)` | **F1 tepesi**: `e* = argmax_e F1(e)`, faz başına |

#### Gerekçelendirme betikleri (tablo üretir, koda hiçbir şey taşımaz)

| Betik | Ürettiği tablo | Yöntemin adı | Çekirdek formül | Seçim ölçütü |
|---|---|---|---|---|
| `gerekce/gun_ekseni.py` | Gün ekseni TABLO 1–4 | **Betimsel oran analizi**, şans düzeyine göre okunan yoğunlaşma | `top-k payı(ö) = Σ_{i≤k} sıralı↓(sayım_ö) / Σ sayım_ö`; şans = k/7 | yok (sabit üretmez) |
| `gerekce/kohort_n_esik.py` | Kohort n TABLO 1 | **Monte Carlo yeniden örnekleme** ile medyanın örnekleme dağılımı | `DK(n) = sd(m(n))/ort(m(n))`; `uyuşmazlık = \|#{x<eşik_r} − #{x<eşik_pop}\| / N`, R = 4000 | yok (**kısıt bilerek konmadı**, §7.10) |
| `gerekce/sinav_gunu_tetikleyici.py` | Sınav günü TABLO 1–3 | **Karşı-olgusal yeniden koşum** (counterfactual replay) | `Δ = (ΣT3^hariç − ΣT3^dâhil) / ΣT3^dâhil`; pencere = `cum[t] − cum[t−7]` | yok (bedeli ölçer) |
| `gerekce/ipf_sinav_gunu_elemesi.py` | İP-F TABLO 1–5 | **Karşı-olgusal yeniden koşum** + betimsel oran karşılaştırması | `kip(S) = argmax_d Σ 1[dilim=d]`; `saat farkı = min(\|hA−hB\|, 24−\|hA−hB\|)` | yok (verilmiş kararı ölçer) |

#### Tezde dikkat edilecek dört nokta

1. **Alt-örnekleme yerine koymadan yapılır** (bootstrap DEĞİL). Gerekçe: gerçek bir kohort/gözlem
   seçimi de yerine koymadan olur; yerine koymalı örnekleme aynı gözlemi iki kez sayardı.
2. **λ = n/(n+w) BLUP formülü yalnızca `MIN_FAZ_GOZLEM_ESIGI` içindir** (§4.1) ve kategorik
   hedeflere **bilerek ödünç verilmedi**: sürekli bir kestirimin varyans ayrıştırması, kip
   sınıfı için aynı anlama gelmez. `gun_esik.py` ve `dilim_esigi.py` bu yüzden ampirik.
3. **Yüzde farkları "puan" olarak verilir** — iki oranın aritmetik farkı, yüzde değişimi değil.
4. **Dairesel ölçüler düz çıkarmayla hesaplanmaz**: saat 24'te döner, dilim kodu 4'te.
   22:00 ↔ 12:00 arası **10 saattir**, 14 değil.

#### Kullanılmayan yöntemler ve niçin

| Yöntem | Niçin kullanılmadı |
|---|---|
| Hipotez testi / p-değeri | Sorular karar kuralının kesişim noktası biçiminde kurulu; anlamlılık sınırı karar vermiyor. **İstisna:** `dilim_kayma.py`'nin faz özgüllüğü sınaması McNemar kullanır (yukarıda) |
| ROC / AUC | Karar tek bir işletim noktasında veriliyor (`t2_esik.py`), eğrinin tamamı değil |
| Sağkalım modeli (Kaplan-Meier / Cox) | T2 bir zaman-olay kestirimi değil, bir eşik kuralı. Sansür yalnızca **düzeltme** olarak giriyor |
| Entropi / Gini | "Kaç gün kişiselleştirilsin" sorusunun birimi top-k paydır, dağılım düzensizliği değil |
| Bootstrap güven aralığı | Yayılım raporlanıyor (%2,5–%97,5 yüzdebirlik) ama bir parametre hakkında çıkarım yapılmıyor |

---

## 5. Yapısal ve mantıksal zorunluluklar (D, E)

### 5.1. `YANITSIZLIK_ESIGI_SAAT` = 72 — haftalık tavandan aritmetik

Özgün türetme: yanıtsızlık döngüsü iki aşamalıydı (hatırlatma + sessize alma, her biri 72 saat)
ve **toplam 144 saat**, haftalık sıklık sınırının penceresine (168 saat) tam sığıyordu. Yani 72,
"bir hafta içinde iki aşama tamamlanabilsin" kısıtından çıkan bir sayıdır.

2026-12-27'de ikinci aşama kaldırıldı (yerini küresel sessizlik aldı), döngü tek aşamalı kaldı.
**Türetme bu yüzden artık yarım kalmıştır:** 144 ≤ 168 kısıtı 72'yi gerektiriyordu, ama tek
aşamada o kısıt bağlamıyor. 72 bugün **D'den H'ye kaymış** bir değerdir ve tezde böyle
raporlanmalıdır. Bkz. §7.3.

### 5.2. `SESSIZLIK_ESIGI_GUN` = 7 — hizalama argümanı

Kodda açıkça **muhakemeye dayanan** diye etiketlenmiştir. Gerekçesi bir hizalamadır:
tetikleyici tarafındaki mevcut yanıtsızlık ufku 72+72 ≈ 6 gündü; iki kanalın sessizlik ufkunu
yakın tutmak tutarlı olur. Ayrıca 7, takvim haftasıyla çakışır ve haftalık tavanın penceresiyle
aynı birimdir.

Bu argüman **zayıf ama dürüsttür** ve kodda öyle işaretlenmiştir. Tezde "kalibre edilmemiştir"
ibaresiyle raporlanmalıdır.

### 5.3. `T4_MIN_ANLAMLI_ESIK` = 1,0 — taksonomik zorunluluk

Veriye uydurulmuş bir sayı **değildir**. Türetme tamamen kavramsaldır: eşik 1'in altına inerse
T4'ün yakaladığı küme yalnızca "hiç erişimi olmayan" öğrencilerden oluşur — ki onlar zaten T1'in
kümesidir ve T1 öncelik sırasında T4'ün üstündedir. O durumda **T4 ayrı bir tetikleyici olmaktan
çıkar, T1'in alt kümesine dönüşür.**

İkinci bir gerekçe geçerlilikle ilgilidir: T4 metinleri kohort karşılaştırması içerir ("diğer
öğrencilere kıyasla daha az etkileşimde olduğunuz fark edildi"). Medyan öğrencinin de 0 erişimi
varken bu cümle **olgusal olarak yanlıştır** — kohort henüz başlamamıştır. Ön koşul, yanlış bir
karşılaştırma iddiasını engeller.

Bu, envanterdeki **en temiz** türetmelerden biridir: ölçüme ihtiyaç duymaz, aksini varsaymak
kavramı çökertir.

### 5.4. `T1_MIN_DAYS_SINCE_TERM_START` = 7 ve `HAFTALIK_UST_SINIR` = 1

- **T1 = 7 gün:** öğrenciye ilk temastan önce bir hafta tanınır; eşik T2'nin ufkuyla
  hizalanarak "bir hafta hiç girmemek" tek bir eşikle tanımlanmış olur. Hizalama argümanı —
  D'nin zayıf ucu.

  > **İDDİA 2027-01-01'DE DÜZELTİLDİ.** Burada önceden *"dönem başında herkese T1 gitmesin diye
  > bir bekleme"* yazıyordu. **Ölçüm bunu çürüttü:** 2024/2'de 7. günde öğrencilerin **%99,3'ünün**
  > hiç erişimi yok, yani T1 zaten herkese gidiyor; eşik kitlesel gönderimi engellemiyor, bir
  > hafta erteliyor.
  >
  > **Eşik ayırt edici DEĞİLDİR ve olması da amaçlanmaz.** Ayırt etme, T1'in üç basamaklı
  > varyant merdiveniyle gerçekleşiyor: haftalık tavan 1 olduğu için hiç erişmeyen öğrenci
  > 2. haftada varyant 1 (*başlangıç daveti*), 3. haftada varyant 2, **4. haftada varyant 3**
  > (*"niçin başlayamadın?"* — engel teşhisine tırmanma) alıyor ve orada KALIYOR
  > ({@see \App\Service\TriggerMessageSelector}::YAPISKAN_SON_VARYANT, md. 17).
  >
  > 2. haftada mesajın herkese gitmesi bir kusur değil, işlevin kendisi: o noktada "henüz
  > başlamadın" herkes için doğru ve mesaj bir uyarı değil **davettir**. Metin de buna uygun
  > (*"dersleriniz erişime açık, henüz başlanmamış"* — materyal 8. günden beri gerçekten açık).
  >
  > **GÖZLEM, TASARIM GEREKÇESİ DEĞİL:** referans dönemde nüfus tam da 4. hafta sonunda
  > ayrışıyor (%98,8 → **%77,2**), yani merdivenin engel sorusuna tırmandığı hafta. Ama bu
  > denk gelmedir: varyant sayısı (3) metin tasarımından, haftalık tavan (1) doz kararından,
  > ayrışmanın zamanı kurumun materyal/ders takviminden geliyor. Tezde "bu dönemde denk düştü"
  > diye yazılmalı, "böyle tasarlandı" diye değil.
- **Haftalık tavan 1:** dozu öğrencinin beyanından **ayırma** kararının sonucudur (2026-10-19).
  Beyan Günlük Kontrol'ü yönetir, tetikleyici tavanı sabittir. Sayının kendisi (1) muhakemeye
  dayanır; ama "beyandan bağımsız olması" yapısal bir karardır ve gerekçesi kayıtlıdır.

### 5.5. Sınav Öncesi fazının 14 günlüğü

`Version20260924213906.php`: Sınav Öncesi fazları 2027-03-27→04-09 ve 2027-05-15→05-28 — her ikisi
de **tam 14 gün**. Sınav tarihleri kurumsaldır (G); 14 gün, "iki hafta önceden" ilkesinin
takvime uygulanmasıdır (D).

### 5.6. `YAPISKAN_SON_VARYANT` — rotasyonun T1'de başa dönmemesi

**Bir eşik DEĞİL, küme üyeliği:** `[EngagementTrigger::T1->value => true]`
(`TriggerMessageSelector.php:55`, kullanım `:164`). Kalibre edilecek bir ölçek yoktur; karar
ikilidir — "başa dön" ya da "son varyantta kal".

**Taksonomik zorunluluk.** T1'in üç basamağı söz edimi bakımından aynı türden değildir:

| # | Metin | Tür |
|---|---|---|
| 1 | *"dersleriniz erişime açık, henüz başlanmamış…"* | davet |
| 2 | *"İlk adım yalnızca göz atmaktır…"* | davetin yeniden ifadesi |
| 3 | *"**birkaç kez yazdık** ama henüz başlamamışsınız. Sizce en çok hangisi engel oluyor?"* | **tırmanma** |

Üçüncü ileti **geçmişe atıf yapıyor** ("birkaç kez yazdık"). Rotasyon başa dönseydi sistem,
engel nedenini sorduktan sonraki hafta yine "başlamak ister misiniz?" derdi — bu yalnızca tuhaf
değil, **metnin kendi iddiasıyla çelişir**: geçmişi hatırladığını söyleyen sistem ertesi hafta
hatırlamamış gibi davranır. Yapışkanlık bu yüzden seçilmiş bir ayar değil, **varyant 3'ün ne
olduğundan çıkan sonuçtur** (kategori **E**).

**Küme üyeliği de türetilmiştir, serbest değildir:** T2/T3/T4'ün varyantları tırmanma değil
farklı ÇERÇEVELERDİR (ör. T4'te varyant 1 norm karşılaştırmalı, varyant 2 nötr), dolayısıyla
onlarda başa dönmek tutarsızlık yaratmaz ve kümeye girmezler.

**"Alternatifi denenmedi" ÇERÇEVESİ GEÇERSİZ (2027-01-01).** Bu madde §7.13'te *"ölçülmemiş"*
diye duruyordu. Alternatif denenmemiş değil, **denenebilir değil**: "başa dön" seçeneği metinle
çelişen bir davranış üretir, karşılaştırılacak bir işletim noktası bırakmaz.

**Yanıt vermeyen öğrenciyi etkilemez.** Yapışkanlık yalnızca **yanıt veren** öğrenci için bağlar
— docblock'un kendi senaryosu bu: *"'Daha sonra'ya her hafta basan öğrenci için GERÇEK bir
senaryo: her basış küresel sessizlik sayacını sıfırladığı için yayın kapanmaz."* Hiç yanıt
vermeyende küresel sessizlik (7 gün) yayını kapatır; o öğrenci varyant 3'te takılı kalmaz,
mesaj almamaya başlar. Yani "sürekli aynı soruyu soran sistem" riski bu sabitten doğmuyor.

**Üç yer birlikte doğru olmak zorunda** (katalog buton seti · `WhatsAppTemplate::butonlar()` kolu ·
dispatcher'ın `T1_ENGEL_VARYANTI` sabiti) ve bu `tests/Service/T1RotasyonTest.php` ile
çivilenmiştir — sapma `php -l`'den kaçardı.

### 5.7. Ayrık buton metinleri ve `DURDURMA_NIYETI`

`CikisOnayi::BUTONLAR` düz "Evet"/"Hayır" **kullanmaz**, çünkü o dizgiler başka buton
kümelerinde geçiyor (`Hatirlatma72Saat`, `T3SinavOncesiV1`, `T4SinavOncesiV1`). Teknik bir
çakışma doğmazdı (onay dalı router'dan önce çalışır) ama aynı dizginin iki anlama gelmesi bu
projede defalarca hataya yol açtı.

`YanitTipiSiniflandirici::DURDURMA_NIYETI`'nin beş dizgisi keyfî bir liste **değildir**: bilinen
buton kümelerinin birleşiminden türetilir (`FlowStep::cases()` üzerinden router'a sorularak) ve
içinden durdurma niyeti taşıyanlar seçilir.

---

## 6. Dış kısıtlar ve kuramsal dayanaklar (G, F)

### 6.1. Dış kısıtlar (G) — tartışma dışı, ama belgelenmeli

| Değer | Kaynak |
|---|---|
| Dönem başlangıcı 2027-02-23 | Kurumsal akademik takvim |
| Sınav günleri 2027-04-10/11, 05-29/30 | Kurumsal akademik takvim; "sınav zamanı tüm dersler için aynı" (kullanıcı netleştirmesi) |
| `weekly_hours_available` 1–7 | YBS kayıt formu Soru 5 ("Haftada eğitime ortalama kaç gün ayırabilirsiniz?") |
| `EN_YUKSEK_YARIYIL` = 8 | Lisans programı yapısı |
| Meta şablon tavanı 250 / silinen ad 4 hafta kilidi / 24 saat oturum penceresi | WhatsApp Cloud API politikası |
| `CIKIS_IFADESI` metni | T0'da öğrenciye **verilen söz** — değiştirilemez, çünkü ilan edilmiştir |

Meta'nın 24 saat penceresi yöntem açısından önemsiz görünür ama değildir: tepkisel mesajlar
(çıkış onayı, bayat basış bildirimi) **şablon onayı beklemeden** canlıya girebilir, proaktif
olanlar giremez. Yani bazı tasarım kararları platform kısıtının doğrudan sonucudur.

### 6.2. Kuramsal dayanaklar (F)

| Değer | Dayanak | Gücü |
|---|---|---|
| İleri Yaş sınırı **65** | Gerontoloji/WHO yakınsaması; kavramsal olarak Baltes ve Baltes (1990) SOC modeli ve Carstensen ve ark. (1999) sosyoemosyonel seçicilik | **güçlü** — literatürde yerleşik eşik |
| Persona kademelerinin içeriği | Knowles (1980) andragoji; Brown ve Levinson (1987) nezaket kuramı | güçlü (içerik için), sayısal eşik vermez |
| Cinsiyet ekseninin **kaldırılması** | Leaper ve Ayres (2007) *d* = 0,12; Hyde (2005) cinsiyet benzerlikleri hipotezi | **güçlü** — bir eksen literatüre dayanarak *silindi* |
| T1'in gerekçesi | Fogg (2009): davranış = motivasyon + yapabilme + uyaran | güçlü (tasarım kararını yönlendirdi: "Şimdi başla" kapanışına link eklendi) |
| `COLD_START_ALPHA` = 0,05 | İstatistik konvansiyonu | konvansiyon |

**Not:** cinsiyet ekseninin kaldırılması, bu projedeki en savunulabilir yöntem kararıdır —
grup düzeyindeki zayıf bir eğilimin (*d* = 0,12) bireysel atama kuralına dönüştürülmesi
reddedilmiştir. Savunmada bu, "kişiselleştirme eksenlerini nasıl seçtiniz" sorusunun en iyi
cevabıdır.

### 6.3. Hitap kademelerinin ayrım gücü ölçüldü

`python/metin_kodlama.py` TABLO D — 52 metin bloğunda üç personanın ikili karşılaştırması:

| Çift | Farklı | Benzerlik | Yalnız hitap | İçerik farkı |
|---|---|---|---|---|
| Genç–Yetişkin | 52/52 | 0,74 | 2 | 50 |
| Yetişkin–İleri Yaş | 27/52 | 0,94 | 0 | 27 |
| Genç–İleri Yaş | 52/52 | 0,70 | 2 | 50 |

"Yalnız hitap" = ikinci tekil biçimler ikinci çoğula indirgendiğinde **kapanan** fark sayısı.
Genç–Yetişkin farkının 50/52'si zamirin ötesindedir (açılış sözcüğü, emoji, normalleştirme
cümlesi, soru kalıbı) — yani eksen kaldırılınca ayrım yüzeysel bir sen/siz değişimine inmedi.

**Raporlanan sınırlılık:** İleri Yaş kademesi noktaların yalnızca %51,9'unda ayrışıyor ve
benzerlik 0,94. Ayrıştığı 27 noktada belirteç özerklik vurgusudur (İY'de 17/27, Y'de 3/27), bu
yüzden kademe korunuyor; ama ayrım gücünün Genç–Yetişkin'den **zayıf** olduğu artık sınırlılık
olarak yazılıdır.

---

## 7. Çıkaramadıklarım — tartışılacaklar

Bu bölüm raporun asıl işidir. Aşağıdaki değerler için **kodda, karar defterinde ve betiklerde iz
bulamadım.** Her biri için somut soru yazdım.

Son iki madde (§7.14, §7.15) izi sürülemeyen değerler değil, §3'ün taşınabilirlik incelemesinden
çıkan **türetme kusurlarıdır** — ama aynı listede, çünkü ikisi de kapatılacak iş.

> **BU BÖLÜM BİR GELEN KUTUSUDUR** (kural, 2026-12-31 · `CLAUDE.md`). Burası teşhis koyar, karar
> vermez. Bir madde ancak `reports/degisken_kararlari.md`'ye bir madde yazılarak **kapanır**;
> §7'de yerine tek satırlık bir işaret kalır. Kural yazılı olmadığı için §7.1 ve §7.3 iki gün
> boyunca karara bağlanmış oldukları hâlde "açık" görünmüştü — ve o hâlleriyle bir açık-madde
> listesine alıntılandılar.

### 7.1. ~~`T3_DUSUS_ORANI` = 0,5~~ — **KAPANDI (2026-12-29): kategori I → D, tanımsal**

→ **`degisken_kararlari.md` madde 1.** Karar: oran, "yarılanma" kavramının aritmetik
karşılığıdır; **oran taraması tezde raporlanmayacak.** Gerekçe ampirik değil iletişimsel —
2026-11-06 ölçümünde karşılaştırılan dört tanımın dördü de `× 0,50` çarpanını taşıyor, yani oran
hiçbir zaman serbest bırakılmadı; serbest olan ve ölçülen eksen **yapı** oldu (tek karşılaştırma
→ iki ardışık). Tez metni ve "tanım ile sonuç karıştırılmamalı" uyarısı (iki ardışık yarılanma
⟹ çeyreğe inme, tersi değil) orada yazılı.

### 7.2. ~~`T4_KOHORT_ORANI` = 0,70~~ — **KAPANDI (2026-12-29), ama ölçümün kapsamı daraldı**

**Durum:** oran **0,70 → 0,50** yapıldı ve artık taranmış bir eğri üzerinde beyan edilmiş bir
işletim noktası (kategori **I → C**). Tarama, gerekçe ve neden daha aşağı inilmediği
`DailyTriggerEvaluator::T4_KOHORT_ORANI` docblock'unda ve `degisken_kararlari.md`'de.

**Kalan borç ikiye ayrıldı:**

1. **Üretici betik kayıp.** `python/kalibrasyon/t4_kohort_orani.py` yazıldı, gerçek veriyle
   koşuldu, sonra commit edilmediği için diskten kayboldu; sonuç CSV'leri `python/var/` altında
   duruyor ama üretici yok. `/olcum` kuralı gereği tablo tezde ancak betik geri yazılırsa geçer.
2. **Ölçüm havuz medyanıyla yapıldı, kohort artık bölüm** (2026-12-31). Oranın kendisi ölçeksiz
   olduğu için taşınıyor; "tetiklenen pay / kaldıraç" sütunları bölüm kohortunda birebir geçerli
   DEĞİL. Bölüm bilgisi dolu bir dönem verisi gelince tarama bölüm bazında yeniden koşulmalı.

### 7.3b. T3'ün haftalık sayımları sınav günü şişmesi taşıyor — **KABUL EDİLDİ (2026-12-31)**

**Durum:** `ogrenci_erisim_ozeti` (T1–T4'ün okuduğu tek tablo) sınav günlerini **elemiyor**;
zamanlama modelleri eliyor (İP-F/Z15). Asimetri bir gözden kaçma değil, **ölçülmüş bir karar**:
iki hat farklı soru soruyor — zamanlama *"mesajı ne zaman göndereyim"* (sınav günü verisi
kullanılamaz, o günlerde hiç mesaj gitmiyor), tetikleyiciler *"öğrenci kopuyor mu"* (sınav günü
girişi gerçek bir etkileşim kanıtı).

**Ölçüm:** `python/gerekce/sinav_gunu_tetikleyici.py` (üretim semantiğiyle — her gün
değerlendirme, kayan `[t-7,t)` / `[t-14,t-7)` / `[t-21,t-14)` pencereleri).

| | DÂHİL | HARİÇ | fark |
|---|---|---|---|
| T3, öğrenci-gün | 116.824 | 103.766 | **%−11,2** |
| T3, ayrı öğrenci-hafta | 53.333 | 45.782 | **%−14,2** |

Sınav günleri dönemin %13,9'u, ama içinde bulundukları 7 günlük pencerenin **%30,4 / %31,2'si**.
Kaybolan tetiklenmelerin **%100'ü** `gecen_hafta` (%49,0) ya da `onceki_hafta` (%51,0)
penceresinde sınav günü taşıyordu — kayıp dönem geneline yayılmıyor, tam olarak sınav günlerinin
düştüğü yerde yoğunlaşıyor.

**Niçin yine de elenmedi:** eleme bu tabloda yapılırdı ve tabloyu T1/T2 de okuyor. Elenseydi
2.402 öğrencinin `son_erisim`'i NULL olur (T1'in "hiç erişim yok" kümesi), 11.086 öğrencininki
geriye kayardı — 2.702'sinde kayma ≥ 7 gün, yani tek başına T2 eşiğini geçirirdi. Yalnızca T3
için ayrı üç sütun açmak da reddedildi (aynı tabloda iki semantik).

**Tezde raporlanacak cümle:** *"T3 tetiklenmelerinin yaklaşık %14'ü sınav haftası sıçramasının
komşuluğunda oluşan yapay yarılanmalardır."*

### 7.3. ~~`YANITSIZLIK_ESIGI_SAAT` = 72~~ — **KAPANDI (2026-12-29): kategori D → H, gerekçe yeniden yazıldı**

→ **`degisken_kararlari.md` madde 3.** Karar: **değer korunuyor, gerekçesi değişiyor.** Özgün
aritmetik (144 ≤ 168) ikinci aşama kalkınca bağlayıcı olmaktan çıktı; yerine **kadans
tutarlılığı** kondu — 72 saat nominal haftalık kadansın yarısından azdır, böylece hatırlatma
kendi tetikleyicisiyle aynı hafta içinde kalır ve öğrenciye yanıt için dört gün bırakır.

**Argümanın sınırı orada açıkça beyan edilmiş:** haftalık sayaç kayan 168 saatlik pencere değil
**ISO takvim haftasıdır** (`StudentProfile.php:1050-1051`), dolayısıyla "pencerenin yarısı"
ifadesi nominal kadans için doğrudur, güvence altına alınmış kadans için değil — bu yüzden
aritmetik zorunluluk olarak sunulmamalı. Kalibrasyon pilot sonrası
(`python/haftalik_yanit_orani.py` hazır).

### 7.4. ~~`PASIF_ESIGI_GUN` = 14~~ — **KAPANDI (2027-01-01): kategori I → H**

→ **`degisken_kararlari.md` madde 12.** Karar: **muhakeme yeter**; tezde "kalibre edilmemiştir"
diye raporlanacak.

**Maddenin sorusu cevaplandı: `current_state` analizde KULLANILMIYOR** — `make olcum` ve
`python/olcum_raporu.py` ona hiç bakmıyor, `PASİF` hiçbir raporda geçmiyor. Davranışsal tek
okuyucu M1'in yeniden sorulma kapısı (`StudentProfileRepository:58`) ve o kapı yalnızca
"AKTİF mi, değil mi" diye soruyor. `gecenGun ≥ 14` olan her öğrencide T2 (eşik 7) zaten
tetiklendiği için eşik olmasaydı etiket `Yavaslayan` olurdu — **ikisi de `!= AKTİF`**, yani eşik
o kapıyı değiştiremiyor. **Bugün hiçbir davranışa etkisi yok.**

Kategori **J** (teknik, sonuca etkisiz) de savunulabilirdi; kullanıcı daha temkinli olan **H**'yi
seçti — kalibre edilmemiş bir sabiti beyan etmek atlamaktan güvenlidir.

**KOŞULLU YENİDEN AÇMA:** `current_state` analizde **sonuç değişkeni** olarak kullanılırsa
("pasifleşme oranı düştü mü") 14 bir müdahale parametresi değil **ölçüm tanımı** hâline gelir ve
gerekçelendirilmesi zorunlu olur. Madde 12'nin 2. sınırlılığı bu koşulu kayda geçiriyor.

### 7.5. ~~`GUNLUK_UST_SINIR` = 10~~ — **KAPANDI (2027-01-01): kategori I → H**

→ **`degisken_kararlari.md` madde 11.** Karar: **muhakeme yeter**; değer korunuyor, tezde
"kalibre edilmemiştir" diye raporlanacak.

**BU MADDENİN KENDİ TEŞHİSİ YANLIŞTI ve ölçümle çürütüldü.** Burada *"haftalık tetikleyici tavanı
1, Günlük Kontrol en çok 7/hafta → normal akışta günde 10 mesaja erişmek pratikte imkânsız,
muhtemelen güvenlik valfi"* yazıyordu. Akıl yürütme, sayacın **proaktif mesajları** saydığını
varsayıyordu; oysa sayaç oturum içindeki **iki yönlü diyaloğu** sayıyor (gelen + giden).

`oturum_mesaji` tablosundan ölçüldü (23 oturum-gün, tek öğrenci, test verisi): **en uzun
oturum-gün tam 10** ve o akış sınır tarafından kesilmeden kendi kapanışıyla bitti. Ayrıştırması
temiz akış **7** + öğrencinin hatalı adımları **3**. Yani 10 erişilebilir bir sınır ve payı
üç hatalı adım — **güvenlik valfi değil, dar bir tavan.**

**Birim de düzeltildi:** sayaç hem gün değişince (`gunlukMesajSayisi()` tarih karşılaştırması) hem
proaktif gönderimde (`oturumuBaslat()`) sıfırlanıyor, yani sınır **oturum-gün** başına. Sabitin
docblock'u yalnızca günü, `KARARLAR.md`'nin 2026-10-28 kaydı yalnızca oturumu söylüyordu.

### 7.6. ~~`DENEME_PENCERESI_GUN` = 14 ve `FARK_ESIGI_SAAT` = 4,0~~ — **BORÇ GEÇERSİZ (2026-12-30): SABİTLER SİLİNDİ**

**Durum:** iki sabit de **koddan kaldırıldı.** `MessageTimePriorityResolver` tek cümleye indi:
*"beyan varsa beyanın dilim başı, yoksa gözlenen dilimin başı"* — beyan hiçbir koşulda sessizce
ezilmiyor. Sınıfın docblock'u silinen iki kapıyı ve niçin silindiklerini kayıt olarak taşıyor.

**Gerekçe (özet):** (i) verilmiş sözün üstüneydi — `zamanSaatKapanis()` öğrenciye *"seni bu saate
göre hatırlatacağım"* diyor, 14 gün sonra sistem hiçbir bildirim göndermeden başka saate
geçebiliyordu (Hansen ve Jespersen, 2013 — Tip 2 + şeffaf kadranla çelişki); (ii) gözlem sinyali
ezmeye yetecek güçte değil (modal dilim etkinliğin %48'i); (iii) `FARK_ESIGI_SAAT`'in gerekçesi
sonradan kurulmuştu (§10 kural 1).

**Yerine geçen:** ezme değil **bir kez ÖNERİ** (`SORMA_MIN_BIRIM` = 10, yalnızca `normal_hafta`).

**Bu maddenin önerdiği ölçüm (dairesel fark dağılımı) artık GEREKSİZ:** ölçülecek bir eşik yok.
Borç kapanmadı — **konusu ortadan kalktı.**

### 7.7. `VARSAYILAN_SAAT` = **12:00** (2026-12-30'da 10:00'dan değişti)

**Durum:** değer `MessageDispatchScheduler.php:62`'de 12:00 ve artık dilim tasarımıyla
hizalı — `Öğleden sonra` diliminin başlangıç saati, yani `dilim.py::VARSAYILAN_DILIM`'in
PHP tarafındaki karşılığı. Gerekçesi "gün içi makul bir an" değil, **varsayılan dilimin
başlangıcı**; kategori yine de **I** kalıyor çünkü varsayılan dilimin kendisi beyan edilmiş
bir tercih.

**Bu maddenin önerdiği çözüm ZATEN UYGULANDI:** popülasyon modu artık gözlem zincirinin
dördüncü kademesi (bu fazdaki kendi dilimi → bu dönemin kendi dilimi → geçen yılın aynı dönemi
→ **popülasyon** → 12:00), yani 12:00'a ancak popülasyon kademesi de boş dönerse düşülüyor.

**Kalan soru (daraldı):** pilotta kaç öğrenci beşinci kademeye kadar düşüyor? Sıfıra yakınsa
sabit önemsizdir ve tezde öyle yazılmalı.

### 7.8. ~~`GENC_UST_SINIR` = 24~~ — **KAPANDI: 25 ve literatüre bağlandı (kategori I → F)**

**Durum:** değer **25** (`YasGrubu.php:63`) ve gerekçesi kodda yazılı: Arnett (2000, s. 469)
beliren yetişkinlik aralığının (18–25) üst ucu. Artık devralınmış bir tasarım tercihi değil,
**literatürden gelen bir sınır** — bu maddenin "keyfî kesme noktası" teşhisi geçersiz.

**Not:** eşiğin işletimsel önemi zaten sınırlı — veride en büyük yaş 57 ve 65+ sayısı 0, yani
persona fiilen İKİ kademeli (`degisken_kararlari.md` madde 6b).

**Soru:** tezde "tasarım tercihi" diye yazmakla yetinecek miyiz, yoksa hitap biçimini **beyanla**
sormak (`persona-sadelestirme-plani.md` açık karar #5) pilot öncesi devreye alınacak mı?

**Önemi:** bu, keyfîliği **ortadan kaldırabilecek** tek madde — çünkü beyan, eşiği gereksiz kılar.

### 7.9. ~~T3 ve T4 ölçümlerinin üretici betikleri yok~~ — **BÜYÜK ÖLÇÜDE KAPANDI (2027-01-01)**

**Durum:** iki üretici betik de geri geldi ve `python/kalibrasyon/` altına alındı:
`t3_dusus_orani.py` (§2.1) ve `t4_kohort_orani.py` (§2.2 / md. 2). İkisi de 2026-12-29'da
yazılmış, commit edilmedikleri için diskten kaybolmuş ve iki gün "üretici yok" borcu olarak
taşınmışlardı. Çıktıları artık `kalibrasyon/raporlar/` altına yazılıyor (`python/var/`
gitignore'daydı — kaybın zemini buydu).

**HER İKİSİ DE TAM ÇAĞRI GEREKTİRİYOR; öntanımlı koşum beyan edilen sayıları ÜRETMEZ:**

| Betik | Zorunlu bayrak | Olmadan ne olur |
|---|---|---|
| `t4_kohort_orani.py` | `--ogrenci-sayisi 53431` | Yalnızca veride görünen 49.440 satır alınır, medyan 20 çıkar; 0,50'de %37,0 / 1,56× / %57,9 (beyan: %38,9 / 1,63× / %63,2) |
| `t3_dusus_orani.py` | `--pencere-basi 2025-03-03 --pencere-sonu 2025-05-25` | Ham veri aralığının tamamı (146 gün) kullanılır; %15,2 / %53,5 / 1,50× |

**T4 BİREBİR ÜRETTİ** — md. 2'deki beş satırın tamamı. **T3 ÜRETEMEDİ:** pencere kırpmasıyla iki
ardışık kuralın öğrenci payı %41,0 (beyan %41,7) düzeyine geldi ama tek yarılanmanın öğrenci
payı 30 puan uzak kaldı ve öğrenci sayısı 654 fazla. §2.1'in sayıları bu nedenle **betiğin
çıktısıyla değiştirildi**; iddia değişmedi.

**KALAN BORÇ — reddedilen iki alternatifin üreticisi yok.** `t3_dusus_orani.py`'nin `YAPILAR`
listesi yalnızca `tek` ve `iki_ardisik` içeriyor; "kendi haftalık ortalamasının altı" (%68,
kaldıraç 1,22) ve "koşul 7 gün üst üste" (%89,8) **hiçbir betikten üretilemiyor.** Bu iki sayı
tezde kullanılacaksa `YAPILAR`'a iki yapı daha eklenmelidir — mevcut betikte, yeni analiz
gerekmeden.

### 7.10. Kohort minimum n'i — **okundu, kısıt KONMADI (beyan edilmiş risk)**

**Durum (2026-12-31):** betiğin çıktısı okundu ve kohort tanımı bölüm bazına geçirilirken
tartışıldı; kodda **"kohort en az n kişi olmalı" diye bir kısıt yok** ve bilerek konmadı.
Gerekçe: üretimde bölüm listesi dolduğunda n'in binler mertebesinde olması bekleniyor
(bugünkü 12-25 kişilik bölüm kovaları 100 satırlık test verisinden geliyor), o hacimde karar
uyuşmazlığı %1-2 seviyesinde.

**Açık kalan ve tezde raporlanacak olan:** pilotta bölüm n'i küçük kalırsa karar uyuşmazlığı
ölçülüp beyan edilmeli (n = 20'de ortalama %6,6, en kötü %16,6; n = 200'de %2,3). Dejenere
medyan riski bu eksende doğrulanmadı — bkz. §2.5.

### 7.11. `Q_ORANI` = 1/3 ve `r` = 0,65 — bilinen borçlar

Bunlar **kayıp değil, ertelenmiş**: ikisi de kodda/betikte açıkça "ampirik olarak türetilmedi"
diye etiketli ve ikisi de aynı şeyi bekliyor — **ikinci bir tamamlanmış dönem.**

- ~~`Q_ORANI`~~: tasarımdan çıktı (zincir harmanı kaldırdı), betik silindi — bkz. §7.15.
- ~~`r` = 0,65~~: **KAPANDI (2027-01-01) → `degisken_kararlari.md` madde 15.** Karar: *muhakeme
  yeter*, kategori **H**, ve tezde **nokta değil BANT** raporlanacak. Betik duyarlılık bandını
  zaten üretiyordu; artık tez paragrafını da ölçtüğü sayılardan kuruyor.

  **İki iddia ayrıldı:** 60 gönüllü + 1:3 eşleşmede MDE, r ∈ {0,50; 0,65; 0,80} için
  **0,42 / 0,35 / 0,26** — yani mutlak düzey tamamen r'ye bağlı. Buna karşılık **tasarım
  sıralaması r'den BAĞIMSIZ**: eşlenmiş kohort her r değerinde randomize koldan daha küçük
  etkileri saptıyor. Ayrıca hesap **güce** etki ediyor, **yanlılığa** etmiyor — yanlış r sonucu
  yanlış yapmaz, çalışmayı gereğinden küçük yapar.

  **MÜDAHALEYE ETKİSİ YOK (doğrulandı):** `r` ve `did_etkisi()` yalnızca bu betikte geçiyor;
  hiçbir üretim kodu okumuyor. Kime/ne zaman/hangi metin sorularından tamamen bağımsız.

  Şubat–Haziran 2026 (`yil=2025, donem=2`) geldiğinde `--r` ile yeniden koşulacak.

**Tuzak, betikte yazılı:** `yil` akademik yılın **başlangıç** yılıdır — (2024, 2) satırları
Şubat–Haziran 2025'i taşır. Yeni dönem (2025, 2) olarak yüklenmelidir; aksi hâlde "aynı mevsim
dönemi" eşleştirmesi **sessizce yanlış** çalışır.

### 7.12. ~~`MIN_GOZLEM_ESIGI` = 4~~ — **KAPANDI (2027-01-01): kategori I → H**

→ **`degisken_kararlari.md` madde 13.** Karar: **muhakeme yeter**; çıktıya duyarsızlığı ölçüldü
ve beyan edilecek.

**ÖLÇÜM:** eşik 1'den 10'a tarandığında havuz 47.038 → 33.192'ye iniyor ama **popülasyon top-7 gün
sıralaması üç fazda da birebir aynı kalıyor.** Yani eşik, kestirimi değil yalnızca havuzun
tanımını etkiliyor.

**Bu maddenin gerekçesi yanlıştı, sonucu doğruydu:** burada *"eşik 3 ya da 5 olsaydı havuz
büyüklüğü pratikte aynı kalırdı"* yazıyordu — havuz büyüklüğü aynı kalmıyor (eşik başına
%3–4 oynuyor); değişmeyen şey sıralama.

**Maddenin asıl endişesi de ortadan kalktı:** karışma riski doğuran ikiz sabit
`MIN_FAZ_GOZLEM_ESIGI` 2026-12-30'da üretimden çıktı ve 2027-01-01'de envanterden, kategori
sayımından ve kod yorumlarından "emekli" olarak işaretlendi (§4.1). Türetmesi silinmedi — §4.3'ün
2. uyarısı ona atıfla duruyor.

### 7.13. ~~`YENIDEN_ETKINLESTIRME_KELIMESI`~~ — **KAPANDI (2027-01-01): kategori H**

→ **`degisken_kararlari.md` madde 18.** Karar: *muhakeme yeter*; sözcük seçimi ölçüme
dayanmamaktadır ("kalibre edilmemiştir" ifadesi uymaz — ortada ölçek yok).

**Tezde BİRLİKTE beyan edilecek iki şey:** (i) düşük sürtünmeli bir sözcük seçmek bilinçli bir
**geri alınabilirlik** tercihidir — susturulmuş öğrenciye aktif şablon gitmediği için basılacak
buton yoktur, geri dönüşün tek yolu serbest metindir; (ii) bedeli **kazara etkinleştirmedir** ve
bu bir kez gerçekleşmiştir (2026-12-10, öğrenci 2572).

**PİLOT ÖLÇÜM KALEMİ (yeni):** kaç yeniden etkinleştirmenin kazara olduğu ölçülebilir — öğrenci
"merhaba" yazdıktan sonra akışa devam etti mi, yoksa bir daha hiç yanıt vermedi mi. `TODO.md`.

> **`YAPISKAN_SON_VARYANT` BU MADDEDEN ÇIKARILDI (2027-01-01) → §5.6, kategori E.** Burada
> *"alternatifi (başa dönmek) denenmedi"* diye duruyordu. Yanlış çerçeveydi: bir eşik değil küme
> üyeliği, ve alternatif denenmemiş değil **denenebilir değil** — T1'in üçüncü iletisi geçmişe
> atıf yapan bir tırmanma olduğu için başa dönmek metnin kendi iddiasıyla çelişir.

---

### 7.14. `KISISEL_GUN_SAYISI` = {normal 3 · vize 4 · final 4} — türetme penceresi üretim penceresiyle uyuşmuyor

**Durum:** değerin kendisi ampirik olarak türetildi (A sınıfı, §2.4) — kusur türetmede değil,
**geçerlilik alanında**: türetme `sinav_oncesi_pencere_gun = 7` iken yapıldı, üretimde faz
**14 gün** (§3.4, madde 2). Türetmenin gerekçe cümlesi de bunu ele veriyor: *"sınav öncesi
~7 günlük pencerede etkileşim daha yoğun."*

**ÖLÇÜLDÜ (2027-01-01).** İki betik yazıldı ve koşuldu:

1. `gerekce/sinav_oncesi_pencere.py` — pencere **14 olmalı**. Olaya hizalanmış 7 günlük
   bloklarda son hafta her iki sınavda da 1,85× / 1,84×; ikinci hafta ara sınavda arka plan
   sürüklenmesinin **2,61 katı**, finalde sürüklenmeden ayırt edilemiyor (1,05×). Yani 14'ün
   kanıtı esas olarak ara sınavdan geliyor — **asimetri tezde beyan edilmeli.** Üretimin
   `term_phases` değeri zaten 14; tutarsız olan Python varsayılanı (7).
2. `gerekce/kisisel_gun_sayisi.py` — 14 günlük pencerede (N × n) taraması, ölçüt **N'e özgü
   popülasyon tabanı** (sabit τ N'ler arasında karşılaştırılamaz; taban N ile yükseliyor:
   %38,8 → %68,7). Üretim eşiğinde (n = 10) **N\* = 4, üç fazda da aynı**.

**Sonuç: 3/4 faz ayrımı ölçümle DESTEKLENMİYOR.** `normal_hafta` fazla temkinli (3 yerine 4
taşıyabiliyor), sınav fazlarının 4'ü doğrulandı. Tek değer (4) yeterli.

**(N, n) ÇİFTİ BİRLİKTE KARAR VERİLİR:** N = 5, n = 10'da üç fazda da tabanı geçemiyor;
geçtiği en küçük n faza göre **12 (sınav fazları) ↔ 20 (normal hafta)**. Bu iki sabit bağımsız
seçilemez.

**Faz ayrımı hakkındaki sonucu niteleyen bulgu:** ayrım üretim eşiğinde (n = 10) desteklenmiyor
ama **bir basamak yukarıda beliriyor** — N = 5 için sınav fazları 12, normal hafta 20 gözlem
istiyor. Yani üretimdeki 3/4 ayrımı yanlış yönde değil, **yanlış eşikte** tanımlanmış; özgün
gerekçe ("sınav öncesinde etkinlik daha dar bir gün kümesine toplanır") N = 5 basamağında
kısmen doğrulanıyor.

**Önemi:** orta. Günlük Kontrol kanalının **hangi günlerde** çalışacağını belirliyor; yanlışsa
mesajlar öğrencinin yoğun günlerine denk gelmez. Düzeltmesi mevcut betikle, yeni analiz
yazmadan mümkün — bu yüzden listedeki en ucuz işlerden biri.

### 7.15. ~~`_sim_q_esik.py`'nin "ikinci dönem" varsayımı bayat~~ — KAPANDI (2026-12-31)

**Nasıl kapandı:** betik **silindi**. Açılış gerekçesi *"çalıştırılırsa sessizce yanlış bir Q
üretir"* idi; artık çalıştırılamıyor.

Asıl sebep daha derin: `Q_ORANI` **tasarımdan çıktı**. O sabit yalnızca hassasiyet harmanının
parçasıydı (`ağırlık × mevcut + (1−ağırlık) × önceki`) ve harmanın sonsuza gitmesini engelleyen
tavandı. 2026-12-30'da harman yerine **zincir** geldi: ilk uygun kademe alınıyor, karıştırma
yok → ağırlık yok → Q yok. Bu aynı zamanda dilimin **kategorik** olmasıyla tutarlı — 13:00 ile
19:00 ortalanabilir ama Sabah ile Akşam ortalanamaz.

Q'nun taşıdığı bilgi kaybolmadı, **yer değiştirdi**: "önceki dönem kaç gözleme eşdeğer" sorusu,
zincirde "bu dönem kaç gözleme ulaşınca öncekini bırakalım" sorusuna dönüştü ve
`GECMIS_BIRAKMA_ESIGI` = 4 olarak **ölçüldü** (`kalibrasyon/dilim_kayma.py`). Q'nun ima ettiği
≈5 o aralığın üst ucundadır, yani geriye dönük olarak tutarlıdır.

**Kalan borç yok** — ama `Q_ORANI = 1/3` emekli saat modelinde hâlâ tanımlı ve o model tezde
yöntem karşılaştırması için duruyor. Orada kategori **H** olarak kalır; türetmesi artık
koşulamaz.

## 8. Özet: kategori dağılımı

| Kategori | Sayı | Hangi sabitler |
|---|---|---|
| **A** veriden türetilmiş | 5 | T3 yapısı, T4 kontrol noktaları, gün eşiği 10, kişisel gün 3/4/4 (⚠ yanlış pencere, §7.14), kohort n analizi |
| **B** formülden | **1** | MDE *(2027-01-01: `MIN_FAZ_GOZLEM_ESIGI` üretimde olmadığı için sayımdan çıkarıldı — türetmesi §4.1'de tarihsel kayıt)* |
| **C** işletim noktası ölçülmüş | 2 | T2 Normal, T2 Sınav Öncesi |
| **D** yapısal | 5 | T1=7, haftalık tavan 1, faz 14 gün, `TOPLAM_GUN_SAYISI`=7, **T3 oranı 0,50** (§7.1) |
| **E** taksonomik | **5** | `T4_MIN_ANLAMLI_ESIK`, `T1_ENGEL_VARYANTI`, ayrık butonlar, `DURDURMA_NIYETI`, **`YAPISKAN_SON_VARYANT`** (§5.6) |
| **F** kuramsal | 4 | Yaş 65, persona içeriği, cinsiyetin kaldırılması, α = 0,05 |
| **G** dış kısıt | 6 | takvim, sınav günleri, anket seçenekleri, Meta politikaları |
| **H** muhakeme (etiketli) | **8** | sessizlik 7 gün, `Q_ORANI`, `r`, 72 saat, `GUNLUK_UST_SINIR` (§7.5), `PASIF_ESIGI_GUN` (§7.4), `MIN_GOZLEM_ESIGI` (§7.12), **`YENIDEN_ETKINLESTIRME_KELIMESI`** (§7.13) · *(2027-01-01: `YAPISKAN_SON_VARYANT` buradan **E**'ye taşındı, §5.6)* |
| **I** izi sürülemedi | **1** | `VARSAYILAN_SAAT` |

**I sınıfı dokuzdan dörde indi.** Beşi karara bağlandı, ikisinin sabiti silindi: T3 oranı → **D** (§7.1, tanımsal) · T4 oranı → **C** (§7.2, taranmış işletim noktası) · `GENC_UST_SINIR` → **F** (§7.8, Arnett 2000) · `YANITSIZLIK_ESIGI_SAAT` → **H** (§7.3, D'den düştü) · `DENEME_PENCERESI_GUN` ve `FARK_ESIGI_SAAT` → **sabitler koddan kaldırıldı** (§7.6).

**Okunuşu:** sistemin **ölçüm gerektiren** eşiklerinin çoğu gerçekten ölçülmüş (T2, T3 yapısı,
T4 kontrol noktaları, saat/gün model eşikleri). İzi sürülemeyen maddeler arasında **artık hiçbir
tetikleyici eşiği yok** — T3'ün 0,5'i ve T4'ün 0,70'i 2026-12-29'da karara bağlandı ve tezde en
çok sorulacak olanlar bunlardı. Geriye kalan tek madde `VARSAYILAN_SAAT`'tir;
onlar için doğru hamle türetme aramak değil, **kategoriyi dürüstçe beyan etmek**.

**İkinci bir okuma ekseni (§3'ten):** kategori bir sayının *nereden geldiğini* söyler,
*nereye taşınabileceğini* söylemez. A sınıfındaki iki değer (T4 kontrol noktaları, kişisel gün
sayısı) taşınabilirlik açısından zayıftır; buna karşılık C sınıfındaki T2 ve A sınıfındaki T3
güçlüdür. Tezde iki eksen **ayrı** raporlanmalıdır: gerekçe kategorisi ve dış geçerlik.

---

## 9. Yeniden üretilebilirlik haritası

> Her betiğin kullandığı **istatistiksel yöntemin adı ve formülü** için bkz. **§4.3**.

| Sayı | Üretici | Durum |
|---|---|---|
| T2 precision/recall sweep | `python/kalibrasyon/t2_esik.py` | ✅ var |
| Gün modeli eşiği | `python/kalibrasyon/gun_esik.py` | ✅ var |
| Saat modeli eşiği (λ) | ~~`python/_sim_n_esik.py`~~ | ❌ **betik silindi (2026-12-31)** — sabit emekli saat modeline ait, formül §4.1'de korundu |
| ~~`Q_ORANI`~~ | ~~`python/_sim_q_esik.py`~~ | ❌ **betik silindi**, sabit tasarımdan çıktı (§7.15) |
| Sınav öncesi pencere (7 ↔ 14) | `python/gerekce/sinav_oncesi_pencere.py` TABLO 1–3 | ✅ var (§7.14) |
| `KISISEL_GUN_SAYISI` (N × n taraması) | `python/gerekce/kisisel_gun_sayisi.py` TABLO 1–4 | ✅ var (§7.14) |
| İP-F sınav günü elemesi (dilim ekseni) | `python/gerekce/ipf_sinav_gunu_elemesi.py` TABLO 1–5 | ✅ var |
| Sınav günü ↔ tetikleyici hattı | `python/gerekce/sinav_gunu_tetikleyici.py` TABLO 1–3 | ✅ var (§7.3b) |
| Kohort minimum n | `python/gerekce/kohort_n_esik.py` TABLO 1 | ✅ var, **kısıt konmadı — beyan edilmiş risk** (§7.10) |
| MDE / güç | `python/gerekce/saptanabilir_etki.py` TABLO 1–5 | ✅ var — **bant raporlanıyor**, nokta değil (§7.11, md. 15) |
| Hitap kademesi ayrım gücü | `python/metin_kodlama.py` TABLO D | ✅ var |
| Müdahale yükü, yanıt oranı, doz değişikliği, destek talebi | `make olcum` (4 betik) | ✅ var, pilot bekliyor |
| T3 kural karşılaştırması | `python/kalibrasyon/t3_dusus_orani.py` | ✅ var — **pencere bayrakları şart** (§7.9); §2.1 sayıları düzeltildi |
| T4 oran taraması | `python/kalibrasyon/t4_kohort_orani.py` | ✅ var — **`--ogrenci-sayisi` şart** (§7.9); md. 2'yi birebir üretti |
| T3 reddedilen alternatifler | — | ❌ **yok** — `YAPILAR`'a iki yapı eklenmeli (§7.9) |
| **Övgü/düz oranı** | — | ❌ yok (eklenecek) |
| ~~Dairesel fark dağılımı~~ (`FARK_ESIGI_SAAT` için) | — | **GEREKSİZ** — sabit silindi (§7.6) |
| **Gün eşiği, 14 günlük sınav öncesi penceresiyle** | `python/kalibrasyon/gun_esik.py` + `BAHAR_2027_TAKVIMI` | ⚠ betik var, **yanlış takvimle koşulmuş** (§7.14) |
| ~~`Q_ORANI` (gerçek dönem geçişinden)~~ | ~~`python/_sim_q_esik.py`~~ | ❌ **gereksiz** — zincir harmanı kaldırdı (§7.15); betik silindi |

---

## 10. Tezde nasıl raporlanmalı

Önerilen yapı: Yöntem bölümüne **tek bir numaralı tablo** — her eşik için *değer · kategori ·
dayanak · sınırlılık*. Üç kural:

1. **Kategori yükseltilmez.** Ölçmek türetilmiş yapmaz; bir sayının yanında ölçüm olması, o
   sayının o ölçümden *çıktığı* anlamına gelmez (T3'ün 0,5'i tam olarak bu tuzaktadır — yapısı
   ölçüldü, oranı ölçülmedi).
2. **Reddedilen alternatifler saklanır.** T3'ün ve gün modelinin savunulabilirliği, denenip
   çürütülen alternatiflerin kayıtlı olmasından geliyor. Alternatifsiz bir türetme, seçilmiş bir
   sonuçtan ayırt edilemez.
3. **"Muhakemeye dayanan" bir kusur değil, bir beyandır.** Kalibre edilmemiş eşikleri gizlemek
   yerine listelemek, çalışmayı zayıflatmaz — hangi sonuçların o eşiklere duyarlı olduğunu
   söyleyebilmek güçlendirir.
