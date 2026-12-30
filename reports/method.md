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
| `T1_MIN_DAYS_SINCE_TERM_START` | 7 gün | `DailyTriggerEvaluator.php:56` | D |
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
| `VARSAYILAN_SAAT` | 10:00 | `MessageDispatchScheduler.php:43` | **I** |
| `DENEME_PENCERESI_GUN` | 14 gün | `MessageTimePriorityResolver.php:40` | **I** |
| `FARK_ESIGI_SAAT` | 4,0 saat | `:43` | **I** |
| `MIN_GOZLEM_ESIGI` | 4 gözlem | `mesaj_zamanlamasi_pipeline-v2.py:113` | **I** |
| `MIN_FAZ_GOZLEM_ESIGI` | 4 gözlem | `:242` | **B** (BLUP shrinkage) |
| `GUN_MIN_FAZ_GOZLEM_ESIGI` | 10 gözlem | `mesaj_zamanlamasi_gun_hibrit.py:118` | **A** (alt-örnekleme) |
| `KISISEL_GUN_SAYISI` | {normal 3, vize 4, final 4} | `:125` | **A** |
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
| `GENC_UST_SINIR` | 24 | `:35` | **I** (kodda itiraf edilmiş) |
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
ve `TOHUM` = 20261209 (`_sim_kohort_n_esik.py`), `DOGUM_TARIHI_MIN/MAX` (yalnızca sentetik veri
üretimi).

---

## 2. Veriden türetilenler (A) — en güçlü sınıf

### 2.1. T3'ün "iki ardışık yarılanma" yapısı

**Soru:** tek bir haftalık yarılanma, kalıcı düşüşü geçici dalgalanmadan ayırt edebilir mi?

**Veri:** 2024-2025 bahar dönemi, 2025-03-03 → 2025-05-25 penceresi, 48.786 öğrenci.

**Ölçüt:** üç gösterge birlikte — tetiklenen gün oranı, en az bir kez tetiklenen öğrenci oranı,
ve **kaldıraç** (tetiklenme sonrası 7 gün sessiz kalma olasılığının taban orana bölümü).

| Kural | Tetiklenen gün | En az bir kez tetiklenen öğrenci | Kaldıraç |
|---|---|---|---|
| Tek yarılanma (eski) | %55,4 | %95,1 | 1,37× |
| **İki ardışık (yürürlükte)** | **%12,1** | **%41,7** | **1,71×** |

**Reddedilen alternatifler de ölçüldü** — bu, türetmeyi savunulabilir kılan asıl ayrıntıdır:
"kendi haftalık ortalamasının altı" tetiklenmeyi %68'e çıkarıp kaldıracı 1,22'ye düşürdü
(ortalamanın altında kalmak tanım gereği haftaların yarısında olur); "koşul 7 gün üst üste
sürsün" gün oranını düşürdü ama öğrenci oranını %89,8'de bıraktı.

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

**Yöntem:** ampirik **alt-örnekleme** (`python/_sim_gun_esik.py`). Saat modelinin BLUP shrinkage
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

Normal haftada etkileşim daha dağınık, sınav öncesi ~7 günlük pencerede daha yoğun olduğu için
normal haftada 3, iki sınav öncesi fazında 4 gün bireysel veriden sıralanmaya çalışılır. Aynı
alt-örnekleme metodolojisiyle doğrulanmıştır.

### 2.5. Karşılaştırma kohortu için minimum n

`python/_sim_kohort_n_esik.py` — **parametrik varsayım yok.** Gerçek dağılımdan
(`ogrenci_erisim_ozeti.donem_kumulatif_erisim_sayisi`, ~53 bin öğrenci) yerine koymadan n kişilik
örneklemler çekilir (gerçek bir kohort seçimi gibi, 4000 tekrar, sabit tohum) ve her örneklem
için üç şey hesaplanır:

- medyan ve ondan türeyen T4 eşiği (medyan × 0,70),
- **karar uyuşmazlığı:** tam popülasyon eşiğine göre kararın kaç öğrenci için değiştiği (eşik
  skaler olduğu için iki karar kümesi iç içe aralıklardır; uyuşmazlık tam olarak iki eşik
  arasında kalan öğrenci oranıdır — `searchsorted` ile **tam hesap**, yaklaşım değil),
- **dejenere medyan riski:** `medyan × 0,70 ≤ 1` olduğunda T4 tamamen devre dışı kalır; küçük
  kohortlarda sıfır yığını bunu gerçekten üretiyor (havuzda sıfır oranı %7,5).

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
| `MIN_FAZ_GOZLEM_ESIGI` = 4 | `mixedlm` kalıntı/kişiler-arası varyansından (λ formülü) |
| `GUN_MIN_FAZ_GOZLEM_ESIGI` = 10 | alt-örnekleme + ızgara taraması |
| `KISISEL_GUN_SAYISI` = 3/4/4 | aynı alt-örnekleme, faz başına |
| Popülasyon fallback saatleri (Seçenek A) | aynı modelin popülasyon kolu |

**Grup A3 — veriden değil, kendi metin korpusumuzdan**

Hitap kademelerinin ayrım gücü (`metin_kodlama.py` TABLO D, 52 blok). Öğrenci davranışı
ölçmez; **üretilen metni** ölçer. Dolayısıyla dönem/popülasyon taşınabilirliği sorunu bu grubu
hiç ilgilendirmez — tek sınırı metin korpusunun kendisidir.

**Grup B — hiçbir veri kümesinden (karşılaştırma için)**

T3'ün 0,5'i, T4'ün 0,70'i, `PASIF_ESIGI_GUN`, `GUNLUK_UST_SINIR`, `DENEME_PENCERESI_GUN`,
`FARK_ESIGI_SAAT`, `VARSAYILAN_SAAT`, `GENC_UST_SINIR`, `MIN_GOZLEM_ESIGI`, `SESSIZLIK_ESIGI_GUN`,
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
BAHAR_2024_TAKVIMI:  sinav_oncesi_pencere_gun = 7    (varsayılan)
BAHAR_2027_TAKVIMI:  sinav_oncesi_pencere_gun = 14   (term_phases ile hizalamak için)
```

Bu fark bilinçli ve gerekçeli (PHP'nin `term_phases` tablosu fazları 14 gün tanımlıyor), ama
**bir sonucu beyan edilmemiş**: `KISISEL_GUN_SAYISI = 4`, sınav öncesi fazın **7 günlük**
olduğu bir dünyada türetildi ("sınav öncesi ~7 günlük pencerede etkileşim daha yoğun") ve
pilotta **14 günlük** bir faza uygulanıyor. 7 günden top-4 gün seçmekle 14 günden top-4 gün
seçmek aynı istatistiksel problem değildir. Bu, envanterdeki **en somut taşınabilirlik
kusurudur** ve düzeltmesi ucuzdur: `_sim_gun_esik.py` `BAHAR_2027_TAKVIMI` ile yeniden
koşturulmalı.

**3. Popülasyon eşleşmesi — ⚠⚠ en zayıf halka.** Kalibrasyon popülasyonu **kurum geneli**:
tüm programlar, tüm sınıflar. Pilot ise **3. sınıf YBS gönüllüleri**. Aradaki örtük varsayım
"davranış dağılımı alt popülasyonda da aynı"dır ve bu varsayım **sınanamıyor**, çünkü:

```
ogrenci tablosu: 53.431 satır
  bolum_kodu dolu: 100
  sinif dolu:      100  (1. sınıf 21 · 2. sınıf 31 · 3. sınıf 40 · 4. sınıf 8)
```

Yani geçmiş verideki 49.384 öğrencinin **bölümü ve sınıfı bilinmiyor**. Kalibrasyonu 3. sınıfla
sınırlamak teknik olarak mümkün değil. `_sim_kohort_n_esik.py` bu sınırlılığı zaten beyan ediyor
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

### 3.6. Madde madde: ne kadar taşınabilir?

| Değer | Taşınabilirlik | Niçin | Ne yapılmalı |
|---|---|---|---|
| **T3 (iki ardışık yarılanma)** | **yüksek** | Kural **göreli**: öğrencinin kendi önceki haftasıyla karşılaştırıyor. Popülasyon ya da dönem kayarsa kıyas noktası da birlikte kayar | Olduğu gibi taşınır; dönem sonunda doğrulanır |
| T2 (7 gün) | orta-iyi | Boşluk tabanlı, öğrenci-günü çözünürlüğünde ve **sabit takip ufku** kullanıyor — takvim uzunluğuna dayanıklı. Ayrıca işletim noktası zaten temkinli seçilmiş (F1 optimumu ≈ 30 gün iken 7) | Pilot sonunda kendi verisiyle yeniden kalibre et |
| Saat eşiği (λ, = 4) | orta | Formül taşınır; **sonuç** taşınmaz — λ popülasyonun varyans yapısına bağlı, pilot popülasyonu farklı | Pilot verisiyle λ yeniden hesaplanabilir (formül hazır) |
| `GUN_MIN_FAZ_GOZLEM_ESIGI` (10) | orta | Alt-örnekleme kurum geneli havuzda yapıldı | Pilot havuzu çok küçük; kurum geneli eşik korunur, bu **beyan edilmeli** |
| `KISISEL_GUN_SAYISI` (4) | **düşük** | 7 günlük pencerede türetildi, 14 günlük fazda kullanılıyor (§3.4/2) | `BAHAR_2027_TAKVIMI` ile yeniden türet |
| **T4 (medyan × 0,70)** | **düşük** | Eşik **mutlak** ve kohorta bağlı; pilot kohortu (~200) kalibrasyon havuzundan (49.384) hem küçük hem farklı popülasyon. Dejenere medyan riski gerçek (havuzda %7,5 sıfır) | Kohort medyanı pilotun **kendi kohortundan** hesaplanmalı, devralınmamalı; minimum n karara bağlanmalı (§7.10) |
| MDE (σ = 0,091) | orta | Kurum geneli dağılımdan; gönüllü alt popülasyonun varyansı farklı olacak. Betik zaten "büyüklük mertebesi" diyor | Gönüllü listesi kesinleşince σ yeniden hesaplanmalı |
| `r` = 0,65 | **yok** | İki ön-dönem gerektiriyor, bir tane var | Şubat–Haziran 2026 verisi kurumdan istenmeli; gelene kadar varsayım olarak raporlanmalı |
| `Q_ORANI` = 1/3 | **yok** | Gerçek dönem geçişi yok (§3.5) | İkinci gerçek dönem beklenecek; `_sim_q_esik.py` yorumu düzeltilmeli |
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

### 4.1. `MIN_FAZ_GOZLEM_ESIGI` = 4 — BLUP shrinkage

**Dikkat — iki ayrı sabit, aynı değer, farklı güç.** `MIN_GOZLEM_ESIGI` (popülasyon havuzuna
dahil olma eşiği) de 4'tür ama onun **türetmesi yoktur** (bkz. §7.13); aşağıdaki türetme yalnızca
`MIN_FAZ_GOZLEM_ESIGI` içindir. İkisinin aynı sayı olması tesadüf olabilir ve tezde ikisi tek bir
eşikmiş gibi raporlanmamalıdır.

Rastgele seçilmedi; **güvenilirlik katsayısından** türetildi:

```
lambda = n / (n + w),    w = sigma² / tau²(faz)
```

- `sigma²` = karma etkiler modelinin (`mixedlm`) kalıntı varyansı (`r.scale`),
- `tau²(faz)` = o fazın kişiler-arası (between-student) birleşik varyansı (`r.cov_re`),
- `lambda` = bireysel BLUP'un ne kadar "kendi verisine" dayandığını gösteren katsayı
  (0 = saf popülasyon, 1 = saf birey).

Eşik, λ'nın kabul edilebilir bir düzeye çıktığı n'dir: `n_eşik(faz) = w(faz) · λ/(1−λ)`.
Türetme betiği: `python/_sim_n_esik.py`.

Bu, projedeki **tek** "türetilmiş" sınıfındaki model eşiğidir ve `KARARLAR.md` bunu açıkça böyle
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

- **T1 = 7 gün:** dönem başında herkese T1 gitmesin diye bir bekleme; T2'nin ufkuyla aynı
  tutularak "bir hafta hiç girmemek" tek bir eşikle tanımlanmış olur. Hizalama argümanı — D'nin
  zayıf ucu.
- **Haftalık tavan 1:** dozu öğrencinin beyanından **ayırma** kararının sonucudur (2026-10-19).
  Beyan Günlük Kontrol'ü yönetir, tetikleyici tavanı sabittir. Sayının kendisi (1) muhakemeye
  dayanır; ama "beyandan bağımsız olması" yapısal bir karardır ve gerekçesi kayıtlıdır.

### 5.5. Sınav Öncesi fazının 14 günlüğü

`Version20260924213906.php`: Sınav Öncesi fazları 2027-03-27→04-09 ve 2027-05-15→05-28 — her ikisi
de **tam 14 gün**. Sınav tarihleri kurumsaldır (G); 14 gün, "iki hafta önceden" ilkesinin
takvime uygulanmasıdır (D).

### 5.6. Ayrık buton metinleri ve `DURDURMA_NIYETI`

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

### 7.1. `T3_DUSUS_ORANI` = 0,5 — oranın kendisi

**Durum:** T3'ün *yapısı* (iki ardışık) ampirik olarak türetildi (§2.1), ama **0,5'in kendisi**
hiçbir yerde gerekçelendirilmemiş. Ölçüm "iki ardışık yarılanma"yı tek yarılanmayla
karşılaştırıyor; 0,4 ya da 0,6 ile karşılaştırmıyor.

**Soru:** 0,5 nereden geldi — dokümandan devralınan "yarılanma" kavramının matematiksel
karşılığı mı, yoksa denenmiş bir değer mi? Aynı betikle 0,4/0,5/0,6 taranabilir mi?

**Önemi:** T3 tetiklenme oranı bu orana doğrudan bağlı. Tezde "yarılanma" diye bir kavram
kullanılıyorsa 0,5 tanım gereği zorunlu olur (o zaman kategori **D** olur ve tartışma biter) —
ama o zaman da "niye yarılanma" sorusu açık kalır.

### 7.2. `T4_KOHORT_ORANI` = 0,70

**Durum:** `KARARLAR.md`'de yalnızca kullanım kayıtları var ("kendi medyanının %70'inin altına
düşemez"), **türetme yok.** `Donem_Mesaj_Takvimi_ve_Sablonlari.docx`'ten devralınmış görünüyor.

**Soru:** %70 bir tasarım dokümanından mı geldi? %60 ya da %80 denendi mi? `_sim_kohort_n_esik.py`
zaten gerçek dağılımı okuyor — aynı betikle oran taraması yapmak **düşük maliyetli**.

**Önemi:** T4 zaten en zayıf tetikleyici; oranı gerekçesizse savunmada en kolay hedef.

### 7.3. `YANITSIZLIK_ESIGI_SAAT` = 72 — türetmesi yarım kaldı

**Durum:** özgün gerekçe 144 ≤ 168 aritmetiğiydi (§5.1); ikinci aşama kaldırılınca o kısıt
bağlamaz oldu. Yeni bir gerekçe yazılmadı.

**Soru:** tek aşamalı döngüde 72 saat hâlâ doğru mu? Küresel sessizlik 7 gündeyken hatırlatma
48 ya da 96 saatte gitse ne değişir?

**Önemi:** bu, kategorisi **sessizce düşmüş** bir sabit. Tezde hâlâ "haftalık tavana sığsın diye"
diye gerekçelendirilirse yanlış olur.

### 7.4. `PASIF_ESIGI_GUN` = 14

**Durum:** kod yorumu yalnızca ne yaptığını söylüyor (*"current_state=PASİF için: son erişimden
bu yana en az bu kadar gün geçmiş olmalı"*). **Gerekçe yok.**

**Soru:** 14, T2'nin iki katı olduğu için mi seçildi? `current_state` analizde kullanılacak mı —
kullanılmayacaksa eşik tezde hiç geçmez ve tartışma gereksiz olur.

### 7.5. `GUNLUK_UST_SINIR` = 10

**Durum:** docblock'ta yalnızca **taşınma** hikâyesi var (webhook'tan politika sınıfına, 2026-10-28)
— değerin kendisinin gerekçesi yok.

**Soru:** 10, bir güvenlik valfi mi (hiçbir normal akışta erişilemeyecek kadar yüksek) yoksa bir
doz kararı mı? İlkiyse tezde "güvenlik sınırı" diye, ikincisiyse gerekçesiyle yazılmalı.

**Gözlem:** haftalık tetikleyici tavanı 1, Günlük Kontrol en çok 7/hafta → normal akışta günde 10
mesaja erişmek pratikte imkânsız. Muhtemelen güvenlik valfi; ama bunu **beyan etmek** gerek.

### 7.6. `DENEME_PENCERESI_GUN` = 14 ve `FARK_ESIGI_SAAT` = 4,0

**Durum:** docblock ikisinin de **amacını** çok iyi anlatıyor (öğrenciye kendi seçimini test etme
hakkı; gözlemin tercihi ancak güvenilirse geçmesi) ama **sayıları** anlatmıyor.
`KARARLAR.md` bunları açıkça "muhakemeye dayanan" kategorisine yazmış — yani kategori **doğru
beyan edilmiş**, eksik olan türetme.

**Soru:** 4 saatlik dairesel fark ne demek — bir öğrencinin sabah/akşam ayrımı mı? Gerçek veride
tercih ile gözlenen saat arasındaki dairesel fark dağılımı nedir? O dağılım bakılırsa 4 saatin
nereye düştüğü görülür ve eşik **işletim noktası ölçülmüş** (C) sınıfına çıkar.

**Bu, envanterdeki en kolay yükseltilebilir maddedir** — veri zaten var.

### 7.7. `VARSAYILAN_SAAT` = 10:00

**Durum:** *"gün içi, makul bir an"*. Bu bir gerekçe değil.

**Soru:** ne tercihi ne gözlemi olan öğrenci kaç kişi olacak? Pilotta bu grup küçükse 10:00
önemsizdir ve öyle yazılmalı; büyükse popülasyon modunun kendisi (Seçenek A fallback) zaten
mevcut ve **daha iyi bir varsayılandır**.

### 7.8. `GENC_UST_SINIR` = 24

**Durum:** kodda **zaten itiraf edilmiş**: *"`templates.docx`'teki önceki 2'li Genç/Yetişkin
ayrımından devralındı… normun literatürde sayısal bir eşiği yoktur — bu sınır bir tasarım
tercihidir ve tezde böyle belirtilmelidir."* Eşiğin iki yanındaki öğrenciler (23–26) keyfî bir
kesme noktasıyla ayrılıyor.

**Soru:** tezde "tasarım tercihi" diye yazmakla yetinecek miyiz, yoksa hitap biçimini **beyanla**
sormak (`persona-sadelestirme-plani.md` açık karar #5) pilot öncesi devreye alınacak mı?

**Önemi:** bu, keyfîliği **ortadan kaldırabilecek** tek madde — çünkü beyan, eşiği gereksiz kılar.

### 7.9. T3 ve T4 ölçümlerinin üretici betikleri **yok**

**Durum:** §2.1 ve §2.2'deki tüm sayılar kod docblock'larında kayıtlı; `python/` ve `arsiv/`
altında üretici betik bulunamadı.

**Soru:** bu analizler nerede yapıldı — silindi mi, hiç dosyaya yazılmadı mı?

**Önemi:** **kritik.** `/olcum` kuralı gereği bu sayılar tezde ancak betikten üretilirse geçebilir.
Yoksa T3'ün tüm ampirik savunması (projenin en iyi türetmesi) kâğıt üzerinde kalır. İki betik
yazılmalı: `python/t3_kural_karsilastirmasi.py` ve `python/t4_kohort_medyani.py`.

### 7.10. Kohort minimum n'i **karara bağlanmamış**

**Durum:** `_sim_kohort_n_esik.py` soruyu doğru kuruyor ve cevaplıyor, ama kodda ya da
`KARARLAR.md`'de "kohort en az n kişi olmalı" diye bir kısıt yok.

**Soru:** betiğin çıktısı okundu mu? Hangi n seçildi? Seçilmediyse T4, küçük bir kohortta
dejenere medyan yüzünden sessizce devre dışı kalabilir — ve bunu fark etmenin bir yolu yok.

### 7.11. `Q_ORANI` = 1/3 ve `r` = 0,65 — bilinen borçlar

Bunlar **kayıp değil, ertelenmiş**: ikisi de kodda/betikte açıkça "ampirik olarak türetilmedi"
diye etiketli ve ikisi de aynı şeyi bekliyor — **ikinci bir tamamlanmış dönem.**

- `Q_ORANI`: `_sim_q_esik.py` hazır, DB'de 0 dönem geçişi var.
- `r` = 0,65: Şubat–Haziran 2026 (`yil=2025, donem=2`) kurumdan istenecek.

**Tuzak, betikte yazılı:** `yil` akademik yılın **başlangıç** yılıdır — (2024, 2) satırları
Şubat–Haziran 2025'i taşır. Yeni dönem (2025, 2) olarak yüklenmelidir; aksi hâlde "aynı mevsim
dönemi" eşleştirmesi **sessizce yanlış** çalışır.

### 7.12. `MIN_GOZLEM_ESIGI` = 4 — havuza giriş eşiği

**Durum:** tek satırlık yorum (*"bireysel modele dahil olmak için min. materyal erişimi"*),
türetme yok. `MIN_FAZ_GOZLEM_ESIGI` ile **aynı değer** olduğu için kolayca onun BLUP türetmesine
yazılabilir — ama o türetme faz başına güvenilirlik içindir, havuza giriş için değil.

**Soru:** 4, λ formülünden mi geldi yoksa oraya bakılarak mı yazıldı? Havuz eşiği popülasyon
fallback'inin kalitesini belirliyor (`_sim_gun_esik.py` havuzu bu eşikle kuruyor), yani
sonuçsuz bir sayı değil.

**Önemi:** düşük. Havuz 53 bin öğrenciden kuruluyor; eşik 3 ya da 5 olsaydı havuz büyüklüğü
pratikte aynı kalırdı. Ama tezde "türetildi" denmemeli.

### 7.13. `YAPISKAN_SON_VARYANT` ve `YENIDEN_ETKINLESTIRME_KELIMESI`

İkisi de tasarım kararı, ikisi de gerekçeli ama ikisi de ölçülmemiş:

- T1'de rotasyonun son varyantta durması → "hiç başlamamış öğrenciye engel sorusu sormaya devam
  et" kararı. Alternatifi (başa dönmek) denenmedi.
- "Merhaba" ile yeniden etkinleştirme → tek kelime neden yeterli? Yanlışlıkla yazılan "merhaba"
  sessizliği kaldırır (2026-12-10'da gerçekten oldu, öğrenci 2572).

---

### 7.14. `KISISEL_GUN_SAYISI` = 4 — türetme penceresi üretim penceresiyle uyuşmuyor

**Durum:** değerin kendisi ampirik olarak türetildi (A sınıfı, §2.4) — kusur türetmede değil,
**geçerlilik alanında**: türetme `sinav_oncesi_pencere_gun = 7` iken yapıldı, üretimde faz
**14 gün** (§3.4, madde 2). Türetmenin gerekçe cümlesi de bunu ele veriyor: *"sınav öncesi
~7 günlük pencerede etkileşim daha yoğun."*

**Soru:** 14 günlük pencerede de 4 gün mü, yoksa daha fazlası mı bireysel veriden güvenle
sıralanabilir? `_sim_gun_esik.py`'nin `BAHAR_2027_TAKVIMI` ile tekrar koşturulması gerekiyor.

**Önemi:** orta. Günlük Kontrol kanalının **hangi günlerde** çalışacağını belirliyor; yanlışsa
mesajlar öğrencinin yoğun günlerine denk gelmez. Düzeltmesi mevcut betikle, yeni analiz
yazmadan mümkün — bu yüzden listedeki en ucuz işlerden biri.

### 7.15. `_sim_q_esik.py`'nin "ikinci dönem" varsayımı bayat

**Durum:** betiğin 89. satırı (2027, 1)'i gerçek bir dönem geçişi sayıyor; değil (§3.5). Yorum
2026-10-18 tarihli, veri 2026-12-11'de üzerine yazıldı.

**Soru:** yorum düzeltilsin mi, yoksa `AKTIF_DONEM` doğrudan `None`'a mı alınsın? İkincisi daha
güvenli — betik şu an çalıştırılabilir durumda ve çalıştırılırsa sessizce yanlış bir Q üretir.

**Önemi:** yüksek, çünkü **sessiz** bir hata. Yanlış Q, saat modelinin hassasiyet harmanına hak
etmediği bir güven verir ve bu hiçbir yerde uyarı üretmez.

## 8. Özet: kategori dağılımı

| Kategori | Sayı | Hangi sabitler |
|---|---|---|
| **A** veriden türetilmiş | 5 | T3 yapısı, T4 kontrol noktaları, gün eşiği 10, kişisel gün 3/4/4 (⚠ yanlış pencere, §7.14), kohort n analizi |
| **B** formülden | 2 | `MIN_FAZ_GOZLEM_ESIGI`, MDE |
| **C** işletim noktası ölçülmüş | 2 | T2 Normal, T2 Sınav Öncesi |
| **D** yapısal | 5 | T1=7, haftalık tavan 1, faz 14 gün, `TOPLAM_GUN_SAYISI`=7, (72 saat — artık H) |
| **E** taksonomik | 4 | `T4_MIN_ANLAMLI_ESIK`, `T1_ENGEL_VARYANTI`, ayrık butonlar, `DURDURMA_NIYETI` |
| **F** kuramsal | 4 | Yaş 65, persona içeriği, cinsiyetin kaldırılması, α = 0,05 |
| **G** dış kısıt | 6 | takvim, sınav günleri, anket seçenekleri, Meta politikaları |
| **H** muhakeme (etiketli) | 5 | sessizlik 7 gün, `Q_ORANI`, `r`, yapışkan varyant, 72 saat |
| **I** izi sürülemedi | **9** | T3 oranı 0,5 · T4 oranı 0,70 · `PASIF_ESIGI_GUN` · `GUNLUK_UST_SINIR` · `DENEME_PENCERESI_GUN` · `FARK_ESIGI_SAAT` · `VARSAYILAN_SAAT` · `GENC_UST_SINIR` · `MIN_GOZLEM_ESIGI` |

**Okunuşu:** sistemin **ölçüm gerektiren** eşiklerinin çoğu gerçekten ölçülmüş (T2, T3 yapısı,
T4 kontrol noktaları, saat/gün model eşikleri). İzi sürülemeyen dokuz maddenin **ikisi doğrudan
tetikleyici eşiği** (T3'ün 0,5'i ve T4'ün 0,70'i) — tezde en çok sorulacak olanlar bunlar.
Kalan yedisi ya güvenlik valfi ya da ikincil zamanlama parametresi; onlar için doğru hamle
türetme aramak değil, **kategoriyi dürüstçe beyan etmek**.

**İkinci bir okuma ekseni (§3'ten):** kategori bir sayının *nereden geldiğini* söyler,
*nereye taşınabileceğini* söylemez. A sınıfındaki iki değer (T4 kontrol noktaları, kişisel gün
sayısı) taşınabilirlik açısından zayıftır; buna karşılık C sınıfındaki T2 ve A sınıfındaki T3
güçlüdür. Tezde iki eksen **ayrı** raporlanmalıdır: gerekçe kategorisi ve dış geçerlik.

---

## 9. Yeniden üretilebilirlik haritası

| Sayı | Üretici | Durum |
|---|---|---|
| T2 precision/recall sweep | `python/t2_esik_kalibrasyonu.py` | ✅ var |
| Gün modeli eşiği | `python/_sim_gun_esik.py` | ✅ var |
| Saat modeli eşiği (λ) | `python/_sim_n_esik.py` | ✅ var |
| `Q_ORANI` | `python/_sim_q_esik.py` | ✅ var, veri bekliyor |
| Kohort minimum n | `python/_sim_kohort_n_esik.py` | ✅ var, **sonucu karara bağlanmamış** |
| MDE / güç | `python/saptanabilir_etki.py` | ✅ var, `r` bekliyor |
| Hitap kademesi ayrım gücü | `python/metin_kodlama.py` TABLO D | ✅ var |
| Müdahale yükü, yanıt oranı, doz değişikliği, destek talebi | `make olcum` (4 betik) | ✅ var, pilot bekliyor |
| **T3 kural karşılaştırması** | — | ❌ **yok** (§7.9) |
| **T4 kohort medyanı serisi** | — | ❌ **yok** (§7.9) |
| **Övgü/düz oranı** | — | ❌ yok (eklenecek) |
| **Dairesel fark dağılımı** (`FARK_ESIGI_SAAT` için) | — | ❌ yok, ama veri var (§7.6) |
| **Gün eşiği, 14 günlük sınav öncesi penceresiyle** | `python/_sim_gun_esik.py` + `BAHAR_2027_TAKVIMI` | ⚠ betik var, **yanlış takvimle koşulmuş** (§7.14) |
| `Q_ORANI` (gerçek dönem geçişinden) | `python/_sim_q_esik.py` | ⛔ **çalıştırılmamalı** — (2027,1) sahte geçiş (§3.5) |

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
