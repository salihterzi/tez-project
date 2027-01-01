# Zamanlama Katmanı: Dilim Tasarımı ve Uygulama Planı

Tarih: 2026-12-29 · Kaynak: çalışan kod + `python/kalibrasyon/dilim_esigi.py` ölçümleri + 2024/2 verisi

Mesaj **saatinin** nasıl belirlendiğine dair tasarım değişikliği önerisi. Gün seçimi
(`observed_days`, Günlük Kontrol kanalı) bu belgenin konusu **değildir** ve değişmiyor.

**Durum: öneri.** Hiçbir parçası uygulanmadı. Ölçümler gerçek veriyle koşuldu ve
yeniden üretilebilir (`python/kalibrasyon/dilim_esigi.py`).

---

## 1. Bugünkü yapı ve yedi kusuru

`MessageTimePriorityResolver::etkinSaatHesapla()` (`src/Service/MessageTimePriorityResolver.php:64`)
beyan edilen tercih ile gözlenen saat arasında hakemlik yapar. Beş kapı: `preference_set_at`
dolu → 14 günlük deneme penceresi geçmiş → gözlem var → gözlem `secenek_b_bireysel` →
dairesel fark > 4,0 saat. Beşi de geçilirse gözlem kazanır. Sonuç
`MessageDispatchScheduler::saatParcalari()` üzerinden `scheduled_message.target_at`'e yazılır.

| # | Kusur | Kanıt |
|---|---|---|
| K1 | **Gönderim saatinde hiçbir alt/üst sınır yok** — resolver ne döndürürse o yazılıyor | `MessageDispatchScheduler.php:84-90`. **5.270 öğrenci (%9,9)** bugün 09:00–22:00 dışında hedeflenmiş; en erken **00:00**, en geç **23:59** |
| K2 | **Ezme sessiz ve verilmiş sözün üstüne** | `EngagementFlowMessages::zamanSaatKapanis()`: *"seni **bu saate göre** hatırlatacağım."* 14 gün sonra bildirimsiz başka saate geçilebiliyor. Kuramsal rapor §2.2'deki "Tip 2 + şeffaf" konumlandırmasıyla çelişiyor |
| K3 | **`FARK_ESIGI_SAAT` = 4,0'ın özgün gerekçesi yok** | Yapısal dayanak 2026-12-29'da *yeniden kuruldu* (komşu beyan dilimleri arası en küçük mesafe), ama kayıtlarda iz yok |
| K4 | **`DENEME_PENCERESI_GUN` = 14, veri koşulunun zaman cinsinden vekili** | Her gün giren öğrenci 14 günde 14 gözlem, haftada bir giren 2 biriktirir; pencere ikisine aynı davranıyor. Veri kalitesi gerekçesi 4. kapıyla (`secenek_b_bireysel`) zaten **fazlalık** |
| K5 | **`VARSAYILAN_SAAT` = 10:00 hiçbir öğrenciye ulaşmıyor** | Üç fazın üçünde de gözlenen saat 53.431 öğrencinin tamamında dolu. Güvenlik valfi, doz kararı değil |
| K6 | **Dairesel ortalama sapması** — iki tepeli öğrencide tahmin tepelerin arasına düşüyor | Öğrenci 204206244: kütle 00–06 (90) ve 12–17 (74), 06–12'de **sıfır**; tahmin **06:13**. Yaygınlık: 09-öncesi grubunda tahmin civarında (±2 saat) erişiminin %5'inden azı olan öğrenci **%4,6** (gündüz grubunda %1,0) |
| K7 | **Sınav günleri sınav öncesi fazın dilim kestirimini kirletiyor** | §4, bulgu F4 |

K1 ve K6'nın birlikte sonucu: bugün bir öğrenciye, hiç erişiminin olmadığı bir saatte,
gece yarısı mesaj gidebiliyor.

---

## 2. Önerilen tasarım

### 2.1. Dilimler

| Dilim | Aralık | Genişlik | **Gönderim saati** |
|---|---|---|---|
| Sabah | 09:00–12:00 | 3 saat | **09:00** |
| Öğleden sonra | 12:00–17:00 | 5 saat | **12:00** |
| Akşam | 17:00–22:00 | 5 saat | **17:00** |
| Gece | 22:00–09:00 | 11 saat | **22:00** |

Dördü saatin tamamını boşluksuz kaplar (3+5+5+11 = 24). Gönderim saati **dilimin başıdır**:
mesaj çalışma penceresinin *üstüne* değil *başına* denk gelir — yönlendirme işlevi için
doğru olan budur (kuramsal rapor §4.2: alıcılık ölçülmüyor, tahmin ediliyor; mesajın amacı
erişimi tetiklemek).

**K1 kendiliğinden çözülür:** dört dilim başı da 09:00–22:00 arasında olduğu için ayrı bir
alt/üst sınır koşuluna gerek kalmaz. Gece yarısı gönderimi **yapısal olarak imkânsız** olur.

### 2.2. Karar kuralı

```
beyan var  → beyanın dilim başı                      (BEYAN ESAS, sessizce değişmez)
             └ gözlemin dilimi farklı + bayrak bireysel → BİR KEZ SOR (onay gelirse geç)
beyan yok  → gözlemin dilim başı; dilim dört kademeli yedekten gelir (bkz. §2.3)
```

**Beyan hiçbir koşulda sessizce değişmez.** Değişmesinin tek yolu öğrencinin onayıdır.
Bu, hem K2'yi kapatır hem de F1/F2'yle ampirik olarak desteklenir: gözlem sinyali zaten
beyanı ezecek kadar güçlü değildir.

### 2.3. Gözlenen dilim: beş kademeli yedek zinciri

**0. kademe BEYANDIR ve anketten gelir.** `ImportYbsAnketiCommand`, form **Soru 6**'dan
`preferred_study_time`'ı ve `temsilciSaat()` üzerinden `preferred_message_time`'ı yazar. Forma
katılmak çalışmaya katılmanın parçası olduğundan, **hiç geçmişi olmayan öğrencide bile** (ör.
birinci sınıf) beyan dönem başlamadan önce elde olur ve aşağıdaki zincir hiç devreye girmez.
Zincir yalnızca beyanı olmayanlar içindir: Soru 6'yı boş bırakanlar ya da **"Değişken"**
işaretleyenler.

**"DEĞİŞKEN" AYRI BİR KATEGORİDİR, EKSİK VERİ DEĞİL.** Öğrenci "zamanım değişken" dediğinde
bir şey beyan etmiştir: *"beni bir dilime sabitleme."* Üç sonucu vardır: (i) zincir kullanılır —
öğrenci sabit tercihi olmadığını söylediği için gözlemle bulmaya örtük izin vermiş sayılır;
(ii) tek seferlik soru **hiç sorulmaz** — ezilecek beyan yoktur ve "değişken" diyene "saatini
değiştirelim mi" demek anlamsızdır; (iii) tezde **eksik veri olarak değil, beyan edilmiş
kategori olarak** raporlanır. "Soru 6 boş" ile "Değişken" aynı yere (zincire) çıkar ama aynı
şey değildir — biri bilgi yokluğu, diğeri bilgidir.

**HARMAN DEĞİL, ZİNCİR (2026-12-30 kararı).** İlk uygun kademe alınır, karıştırma yapılmaz.

```
GECEN YIL KAYDI VAR MI?  (ayni donem · ayni faz · yontem = BIREYSEL)
│
├─ VAR  ──► bu donem birim >= GECMIS_BIRAKMA_ESIGI (= 4) ?
│             EVET  -> [A] bu donemin kendi dilimi
│             HAYIR -> [B] gecen yilin dilimi
│
└─ YOK  ──► bu donem birim >= 1 ?
              EVET  -> [A] bu donemin kendi dilimi      <- ESIK UYGULANMAZ
              HAYIR -> [C] populasyon dilimi -> 12:00

[A] = bu fazda birim varsa o fazin dilimi, yoksa bu donemin dilimi (diger fazlardan)
```

**EŞİK KOŞULLUDUR** — yalnızca karşılaştırılacak bir geçmiş varken uygulanır:

| Geçen yıl kaydı | Eşik | Gerekçe (ölçülmüş) |
|---|---|---|
| **Var** (bireysel) | **≥ 4** | Tek gözlem geçen yılı yenmez: **%46,0** < **%55,1** |
| **Yok** | **≥ 1** | Tek gözlem popülasyonu yener: **%46,0** > **%37,3** (F2) |

Koşulsuz bir eşik, geçmişi olmayan öğrenciyi 1–3 birimle gereksiz yere popülasyona iterdi —
ölçülmüş kayıpla: %46,0 yerine %37,3.

**Tüm sonuçlar:**

| Beyan | Geçen yıl | Bu dönem | Sonuç | İsabet |
|---|---|---|---|---|
| var | — | — | beyanın dilimi | — |
| var | — | ≥10, farklı dilim | beyanın dilimi **+ bir kez sor** | — |
| yok | bireysel | ≥ 4 | **[A]** bu dönemin dilimi | %53–63 |
| yok | bireysel | 0–3 | **[B]** geçen yılın dilimi | %55,1 |
| yok | yok / popülasyon | ≥ 1 | **[A]** bu dönemin dilimi | %46,0+ |
| yok | yok / popülasyon | 0 | **[C]** 12:00 | %37,3 |

| # | Kademe | Ölçülmüş isabet |
|---|---|---|
| 1 | Bu dönem, **bu fazdaki** kendi dilimi | n=20'de %68,6 (normal), %55 (sınav) |
| 2 | Bu dönem, kendi dilimi (**başka fazlardan**) | **%68,3–80,2** |
| 3 | **Geçen yılın aynı dönemi, aynı fazı** — satır bireyselse | ölçülmedi |
| 4 | **Bu dönemin** popülasyon dilimi | **%29,1–36,3** |
| 5 | **Varsayılan → 12:00** | — |

**EŞİĞİN YERİ VE KOŞULU ÖNEMLİ.** Eşik tek bir kademeye değil, **"bu dönem ↔ geçen yıl"
ayrımına** konur — ve yalnızca geçen yıl kaydı **varsa** uygulanır (yukarıdaki tablo).
Aksi hâlde 2. kademenin eşiği olmadığı için bu dönem tek bir erişimi olan öğrenci 2. kademeden
geçer ve **geçen yıla hiç sıra gelmez** — oysa Q'nun kodladığı soru tam olarak "bu dönemin ince
verisi, geçen yılın sağlam verisini yener mi"dir ve o karşılaştırma **1+2 birlikte ↔ 3**
arasındadır. Eşikten *sonraki* "faz-içi mi dönem-geneli mi" sorusunun kendi eşiğine ihtiyacı
yoktur: her iki seçenek de bireyseldir.

**2. kademenin gerekçesi (ölçüldü).** O fazda ≥5 birimi olan öğrencilerde, öğrencinin dönem
geneli dilimi o fazdaki dilimini **%70,9 / %68,3 / %80,2** oranında tutturuyor; faz bazlı
popülasyon dilimi ise **%30,0 / %29,1 / %36,3**. **2,2–2,4 kat** fark. *Çekince:* bu oran, o
fazda verisi **olan** öğrencilerde ölçüldü; 2. kademeyi kullanacak olanlar o fazda verisi
**olmayanlar** — gerçek isabet daha düşük olabilir, ama fark o kadar büyük ki ciddi bir düşüş
bile 2. kademeyi önde bırakır.

**3. kademe ÖNCEKİ YILIN AYNI DÖNEMİDİR**, bir önceki dönem değil: `(yil - 1, donem)`.
Projenin mevsim eşleşmesi ilkesiyle tutarlıdır (`saptanabilir_etki.py`; `method.md` §3.3).
Faz anahtarlıdır — `saat_tahmini_gecmisi`'nin birincil anahtarı (`ogrenci_no, yil, donem, faz`)
zaten buna uygundur. Yalnızca o satır **bireyselse** kullanılır; önceki dönem de popülasyona
düştüyse devralınacak bilgi yoktur → 4. kademe. Mevcut kod bu ayrımı zaten yapıyor
(`kisi_bazli_son_onselleri_getir()` sadece `secenek_b` kökenlileri okuyor).

**ETİKET TUZAĞI:** `yil` akademik yılın BAŞLANGIÇ yılıdır. Pilot `(2026, 2)` =
Şubat–Haziran 2027; önceki yılın aynı dönemi `(2025, 2)` = **Şubat–Haziran 2026** — veri
talebinin 1 numaralı kalemi. Gelmezse elde yalnızca `(2024, 2)` = Şubat–Haziran 2025 kalır ve
bu **iki yıl** öncesidir (§3.3); aynı mevsim ama bitişik değil.

**EŞİĞİN PİLOTTA İŞLEVSİZ KALMA İHTİMALİ.** `GECMIS_BIRAKMA_ESIGI`, yalnızca geçen yıl kaydı
olan öğrencilerde iş görür. O kayıt, veri talebinin **1 numaralı kalemine** (Şubat–Haziran 2026)
bağlıdır. Veri gelmezse zincir fiilen `bu dönemin dilimi (varsa) → popülasyon → 12:00`'ye iner
ve eşik hiç devreye girmez. Yani bu parametre, **verisi henüz elde olmayan bir kademe için**
türetilmiştir; değersiz değildir (veri gelirse hazırdır) ama pilotun ona bağlı olup olmayacağı
bugün belli değildir.

**4. ve 5. kademe pratikte birleşir.** Popülasyon dilimi tüm öğrencilerin verisi havuzlanarak
hesaplandığı için **ilk erişim olduğu an mevcuttur**. Dolayısıyla 5. kademe yalnızca "dönemde
henüz hiç kimse erişmemiş" penceresinde devreye girer — pratikte tek bir varsayılan değerdir.

### 2.3.1. İKİ AYRI EŞİK — karıştırılmamalı

Bu tasarımda birbirine benzeyen ama farklı soruları yanıtlayan iki eşik var. Oturumda ikisi de
"N" diye anıldı; **ayrı adlandırılmalılar.**

| | Neyi karşılaştırır | Soru | Değer | Kaynağı |
|---|---|---|---|---|
| **`SORMA_MIN_BIRIM`** | gözlem ↔ **beyan** | Gözlem, beyanı ezme ÖNERİSİ yapacak kadar güvenilir mi? | **10** | `dilim_esigi.py`, %60 isabet hedefi (F3) |
| **`GECMIS_BIRAKMA_ESIGI`** | bu dönem ↔ **geçen yıl** | Bu dönemin verisi, geçen yılın kestirimini BIRAKACAK kadar birikti mi? | **4** (3–5) | `dilim_kayma.py` (§3.4) |

İkisi bağımsızdır: `dilim_esigi.py`'nin isabet eğrisi yalnızca birincisini verir; dönem-içi
kayma ölçümü (§3.4) yalnızca ikincisini sınırlar.

### 2.3.2. `GECMIS_BIRAKMA_ESIGI` — ve Q_ORANI'nın gereksizleşmesi

**`Q_ORANI` bu tasarımda GEREKMİYOR.** Q yalnızca **harmanın** parçasıydı: iki kestirim
`ağırlık × mevcut + (1−ağırlık) × önceki` biçiminde karıştırılıyordu ve Q, ağırlığın
sonsuza gitmesini engelleyen tavandı (`n₀_max = σ²/Q`). Zincirde karıştırma yok → ağırlık yok →
Q yok. Bu aynı zamanda dilimin **kategorik** olmasıyla tutarlıdır: 13:00 ile 19:00 ortalanabilir
ama Sabah ile Akşam ortalanamaz.

**Ama Q'nun taşıdığı bilgi kaybolmuyor, yer değiştiriyor.** "Bu dönem ↔ geçen yıl" ayrımındaki
`GECMIS_BIRAKMA_ESIGI` tam olarak odur:

| | Harman dili | Zincir dili |
|---|---|---|
| Soru | Önceki dönem kaç gözleme eşdeğer? | Bu dönem kaç gözleme ulaşınca öncekini bırakalım? |
| Cevap | `n₀_max = w / Q_ORANI` ≈ 5 | **`GECMIS_BIRAKMA_ESIGI` = 4** (ölçüldü, §3.4) |
| Biçim | Varyans oranı (σ², τ², λ, Q), sin/cos ayrı | **Tek tam sayı** |

Niçin bu ayrımın gerçek bir eşiği olmak zorunda: F2'deki "eşik gerekmez" bulgusu
**bireysel ↔ popülasyon** karşılaştırmasıydı. Burada karşılaştırma **bireysel-bu-dönem ↔
bireysel-geçen-yıl**; bu dönemki tek bir gözlem, geçen yılın 50 gözlemli kestirimini yenmez.

Tezdeki cümle: *"Geçen yılın kestirimi, bu dönem `GECMIS_BIRAKMA_ESIGI` birime ulaşana kadar geçerlidir."*

**Kazanç:** varyans oranı yok · sin/cos ayrımı yok · şemada dilim başına sayım yok (yalnızca
kazanan dilim + `yontem` yeter) · **gündem maddesi 14 (Q) zamanlama katmanından tamamen çıkar**.

**Türetmesi:** §3.4'te ölçüldü — 3–5 aralığı, seçilen değer **4**. İkinci gerçek dönem
geldiğinde vekile gerek kalmadan doğrudan hesaplanabilir.

**UYGULAMA TUZAĞI — geçmiş tablosu dondurulmuş.** `gecmis_donem_var_mi()` bir kez hesaplanan
dönemi **yeniden hesaplamaz** (*"tarihte kalmış bir dönem bir daha değişmez"*). Dilim tasarımına
geçilirse kayıtlı geçmiş **eski yöntemle** üretilmiş kalır ve kendiliğinden düzelmez. İP-A,
geçmiş tablosunu **temizlemeli ya da sürümlemeli** ki geçmiş dönemler yeni yöntemle yeniden
hesaplansın.

### 2.4. Silinen ve yeniden türetilen sabitler

**Silinenler:** `FARK_ESIGI_SAAT` (4,0) · `DENEME_PENCERESI_GUN` (14) · ayrıca ayrı bir
gönderim penceresi kıskacına gerek kalmaz (dört dilim başı zaten 09:00–22:00 içinde).
`Q_ORANI` zamanlama katmanından çıkar (§2.3.2).

**`VARSAYILAN_SAAT` SİLİNMİYOR, YENİDEN TÜRETİLİYOR.** Zincirin terminal düğümü bir sabit
olmak zorundadır: popülasyon dilimi de yoksa gidilecek bir yer gerekir. Ama o sabit artık
gerekçesiz değil:

| | Önce | Sonra |
|---|---|---|
| Değer | 10:00 | **12:00** |
| Gerekçe | *"gün içi, makul bir an"* — gerekçe değil | 2025 Bahar havuzunun modal dilimi; 51 kesitte (20 haftalık kümülatif + 3 faz + 28 faz-içi günlük) değişmedi |
| Kategori | **I** | **A** |
| Rolü | Hiç ulaşılmayan güvenlik valfi (K5) | Zincirin terminal düğümü |

Yani `method.md` §7.7 silinerek değil **gerekçelendirilerek** kapanır.

**POPÜLASYON DİLİMİ GECELİK HESAPLANMAZ.** Dönem başına bir kez, önceki tamamlanmış dönemin
havuz modundan hesaplanıp sabit olarak taşınır. Gerekçeler: (i) dönem başında havuz incedir ve
tam da en çok ihtiyaç duyulduğu anda oynak olurdu — ölçümde 1. haftada Öğle ile Gece arasında
yalnızca **0,6 puan** vardı; (ii) gecelik değişen bir varsayılan, öğrencinin davranışı hiç
değişmediği hâlde saatinin kaymasına yol açar; (iii) sabit olması provenans verir (kategori A).
Sonuç olarak **"popülasyon dilimi henüz oluşmadı" hâli bu projede oluşamaz** — değer dönem
başlamadan önce elde olur.

Gerçekten hiçbir verinin olmadığı hâl yalnızca **hiç tamamlanmış dönemi olmayan taze bir
kurulumda** ortaya çıkar (sistem yeni bir kuruma kurulmuş). O durumda keyfî bir varsayılan
konur ve **keyfî olduğu beyan edilir**. Bu çalışma için geçerli değildir: 2025 Bahar elimizdedir.

---

## 3. Ölçümler

`python/kalibrasyon/dilim_esigi.py`, 2024/2 (Şubat–Haziran 2025). Sayım birimi ayrı
**(gün, dilim) çifti** — tek bir maraton seansın dilimi belirlemesini engellemek için
(T2 kalibrasyonundaki "öğrenci-günü çözünürlüğü" ilkesi).

Üç yapılandırma koşuldu:

| | Sınav öncesi pencere | Sınav günleri | Faz uzunluğu |
|---|---|---|---|
| A | 7 gün (2024/2'nin kendi takvimi) | dâhil | 9 gün |
| B | 14 gün | dâhil | 16 gün |
| **C — GEÇERLİ OLAN** | **14 gün** | **hariç** | **14 gün** |

**C niçin geçerli:** (i) pilot dönemin `sinav_oncesi_pencere_gun` değeri **14**'tür
(`BAHAR_2027_TAKVIMI`, PHP'nin `term_phases` tablosuyla hizalı) — 7 günle kalibre etmek
`method.md` §7.14'ün işaretlediği hatayı tekrarlamak olurdu; (ii) sınav günlerinde üretimde
**hiçbir proaktif mesaj gitmez** (`Phase::SinavGunu`'nde T1–T4 kapalı), dolayısıyla o günler
gönderim saatini bilgilendirmemelidir.

### 3.1. Modal dilim yoğunluğu (koşum C)

Öğrencinin birimlerinin kaçta kaçı **kendi** modal diliminde. Dört dilimde rastgele dağılım
**%25** verir.

| Faz | Öğrenci | Ortalama | Medyan | < %40 olan | **≥ %60 olan** |
|---|---|---|---|---|---|
| normal_hafta | 7.686 | **%48,0** | %45,7 | %28,7 | **%18,1** |
| ara_sinav_oncesi | 7.814 | %42,6 | %40,0 | %44,4 | %7,6 |
| final_oncesi | 7.091 | %41,7 | %40,0 | %47,7 | %6,5 |

### 3.2. İsabet(n) — bireysel modal dilim, popülasyona karşı (koşum C)

n birimlik alt-örneklemden çıkan modun, tüm veriden çıkan modu tutturma oranı.

| n | normal_hafta | ara_sınav | final |
|---|---|---|---|
| 1 | %45,6 | %37,0 | %37,2 |
| 5 | %54,4 | %43,0 | %42,9 |
| 10 | **%61,4** | %48,6 | %48,6 |
| 15 | %65,6 | %52,2 | %52,3 |
| 20 | %68,6 | %55,0 | %55,2 |
| **taban çizgisi** | **%36,5** | %35,0 | %34,7 |
| **popülasyon dilimi** | Öğleden sonra | Öğleden sonra | Öğleden sonra |

### 3.3. Koşumlar arası karşılaştırma

| | A (7g, sınav dâhil) | B (14g, sınav dâhil) | C (14g, sınav hariç) |
|---|---|---|---|
| ara_sınav modal pay | %39,7 | %42,0 | %42,6 |
| ara_sınav ≥%60 | %3,0 | %6,8 | %7,6 |
| ara_sınav isabet n=20 | %46,8 | %55,9 | %55,0 |
| ara_sınav taban | %36,2 | %30,5 | %35,0 |
| **ara_sınav pop. dilimi** | **Gece** | **Gece** | **Öğleden sonra** |
| normal_hafta modal pay | %47,1 | %48,0 | %48,0 |

---

### 3.4. Dönem-içi kayma ölçümü (KOŞULDU — `dilim_kayma.py`)

**Amaç:** `GECMIS_BIRAKMA_ESIGI`'ni kestirmek. İkinci gerçek dönem olmadan doğrudan
türetilemez, bu yüzden **dönem içi** kayma dönemler arası ilişkinin **vekili** olarak kullanılır.

**YANLILIĞIN YÖNÜ BELİRSİZDİR** — iki etki ters çalışır: (a) iki yarının arası ~2 ay, gerçekte
~12 ay olacak; daha uzun aralıkta kayma artar, eski veri değersizleşir, eşik **küçülür** → bu
ölçüm eşiği **büyük** gösterir. (b) YENİ(n), "gerçek"in hesaplandığı **aynı yarıdan**
örnekleniyor, ESKİ ise ayrık yarıdan; bu YENİ'ye yapısal avantaj verir → eşiği **küçük**
gösterir. Net yön belirsiz olduğundan sonuç ne alt ne üst sınırdır, **aynı mertebeden bir
tahmindir**.

**Yöntem:**
1. Yalnızca **normal_hafta** birimleri alınır — sınav fazları ve sınav günleri dışarıda.
   *(Niçin: faz karıştırması. Ham yarı-yarıya bölme, düşük etkinlikli erken dönemi yüksek
   etkinlikli geç dönemle kıyaslar ve ölçülen fark bireysel kayma değil **faz bileşimi** olur —
   F4/F6'da sınav dönemlerinin daha geç saatlere kaydığını zaten ölçtük.)*
2. normal_hafta birimleri öğrenci başına ikiye bölünür (takvim ortası değil, **birim sırası**
   ortası — böylece her iki yarıda da eşit veri olur).
3. Her iki yarıda da `>= MIN_YARI` birimi olan öğrenciler alınır.
4. Her yarı için modal dilim hesaplanır; **uyuşma oranı** ölçülür.
5. Uyuşmazlıklarda **kayma büyüklüğü** de raporlanır: komşu dilime mi, karşı dilime mi.

**Veri.** `(2024, 2)` = Şubat–Haziran 2025, tek gerçek dönem. `materyal_erisim_log` +
`sinav_sonucu` → olay günlüğü → `normal_hafta` süzülür, sınav günleri atılır → ayrı
(öğrenci, gün, dilim) birimleri. **285.917 birim, 32.158 öğrenci** (öğrenci başına ortalama 8,9).

#### Sonuçlar — iki koşum

| | MIN_YARI = 10 | MIN_YARI = 5 |
|---|---|---|
| Uygun öğrenci | **4.238** (%7,9 tüm öğrenciler, %13,2 erişimi olanlar) | **7.686** |
| Örneklenen | 3.000 | 3.000 |
| **ESKİ** (birinci yarının dilimi) | **%55,1** | **%53,7** |
| POPÜLASYON (Öğleden sonra) | %37,3 | %36,7 |
| Şans düzeyi (Σp²) | %25,9 | %25,9 |
| **Eşik (YENİ'nin ESKİ'yi geçtiği n)** | **5** | **3** |

İsabet eğrisi (MIN_YARI = 10): n=1 %46,0 · n=4 %53,0 · **n=5 %55,2** · n=6 %56,6 · n=10 %61,9 ·
n=20 %63,2. Geçiş **kıl payı**: ESKİ %55,1, YENİ(5) %55,2 — 0,1 puan.

#### Kaymanın ayrıştırılması (MIN_YARI = 10)

| Birinci yarı → ikinci yarı | Pay |
|---|---|
| Aynı dilim | %55,1 |
| **Komşu dilim** | **%34,0** |
| **Karşı dilim** | **%10,9** |

Dilimler çevrimseldir (Gece ↔ Sabah komşu); mesafe 2 olan tek çiftler Sabah↔Akşam ve
Öğle↔Gece'dir. Görünür "kayma"nın **üçte ikisi komşu dilime** — dilim sınırları keyfî kesme
noktaları olduğu ve modal dilim etkinliğin yalnızca %48'ini kapsadığı için (F1) bunun büyük
kısmı **kestirim gürültüsüdür**. Gerçek desen değişikliği (karşı dilime geçiş) yalnızca
**%10,9**: dönem içi davranış aslında oldukça kararlı.

#### Üç yanlılık ve net yön

| Yanlılık | Eşiği nasıl gösterir |
|---|---|
| (a) İki yarının arası ~2 ay, gerçekte ~12 ay olacak | **büyük** |
| (b) YENİ(n), "gerçek"in hesaplandığı aynı yarıdan örnekleniyor | küçük |
| (c) Ölçüme yalnızca en aktif %8 giriyor; desenleri tipikten kararlı | **büyük** |

MIN_YARI gevşetildiğinde (c) doğrudan sınandı: daha az aktif öğrenciler girince ESKİ'nin
isabeti düştü ve eşik 5 → 3'e indi. Ama gevşetmenin kendi bedeli var: "gerçek" yalnızca ~5
birimden hesaplandığı için **ölçütün kendisi gürültülü** olur ve YENİ(n) her n'de şişer
(n=5'te %60,1'e karşı %55,2) — yani gevşek koşum eşiği **aşağı** iter.

**Sonuç: gerçek değer 3–5 arasında, bu tasarımla daha fazla daraltılamaz.** Sağlam olan bulgu
şudur: **eşik küçüktür** — geçen yılın dilimi, bu dönemin bir avuç gözlemi kadar değerlidir,
düzinelerce değil.

**KARAR: `GECMIS_BIRAKMA_ESIGI` = 4** (aralığın ortası; beyan edilmiş işletim noktası,
kategori **C**; tasarımın 3–5 aralığında duyarsız olduğu kaydıyla). `Q_ORANI = 1/3`'ün ima
ettiği ≈5 bu aralığın üst ucundadır — yani o sabit bu ölçümle **tutarlıdır**, yalnızca biraz
temkinli tarafta.

**Sınırlılıklar (baştan beyan):** (i) bölme noktası keyfîdir; (ii) dönem-içi kayma ile
dönemler-arası kayma aynı şey değildir, yalnızca alt sınırdır; (iii) F1 gereği modal dilim
zaten etkinliğin %48'ini kapsıyor, yani "uyuşmazlık" bir kısmıyla kestirim gürültüsüdür,
gerçek kayma değil — ölçüm ikisini **ayıramaz**.

### 3.5. Faz özgüllüğü: hacim eşlenmiş sınama (KOŞULDU — `dilim_kayma.py`, TABLO 4–5)

**Amaç:** zincirin **1. kademesi** (bu fazdaki kendi dilimi) gerçekten **2. kademeden**
(bu dönemin kendi dilimi, diğer fazlardan) iyi mi? §2.3'te bu sıralama muhakemeye
dayanıyordu; burada ölçülüyor.

**Naif ölçüm çöker.** "Gerçek"i fazın TÜM verisinden hesaplarsan 1. kademe tanım gereği %100
çıkar. Bu yüzden faz ikiye bölünür ve ölçüt **ayrık** tutulur:

```
GERÇEK = mod(P2)                       <- hedef fazın ikinci yarısı (ölçüt)
[A1]   = mod(P1)                       <- hedef fazın birinci yarısı
[A2]   = mod(dönemin tümü − P2)        <- P1 + DİĞER fazların tümü
[POP]  = popülasyon modu               <- taban
```

#### TABLO 4 — hacim SERBEST

| Faz | Öğrenci | [A1] faz | [A2] dönem | [POP] Öğleden sonra | A1 = A2 çıkan |
|---|---|---|---|---|---|
| normal_hafta | 4.238 | %54,9 | **%59,5** | %36,8 | %76,1 |
| ara_sinav_oncesi | 2.363 | %36,4 | **%41,0** | %33,3 | %59,7 |
| final_oncesi | 2.453 | %38,6 | **%42,5** | %34,5 | %58,8 |

Üç fazda da dönem geneli kestirim önde (4,0–4,6 puan). **Ama bu ölçüm faz özgüllüğünü
örneklem hacminden AYIRMAZ:** `[A2] ⊃ [A1]`, yani A2 hem başka fazdan veri *ekliyor* hem de
daha *çok* veri kullanıyor. İki şey aynı anda değişiyor.

#### TABLO 5 — hacim EŞLENMİŞ (ayrıştırma)

Üçüncü kol kurulur: **[A2′]** = hedef fazın **DIŞINDAKİ** fazlardan, `|P1|` ile **eşit
sayıda** birim, yerine koymadan çekilir. Artık tek değişen faz kimliğidir. Alt örnekleme
**200 kez** yinelenir, isabet çekimler üzerinden ortalanır. Aynı öğrenci her iki kolda da
olduğu için **McNemar** kullanılır (bağımsız oran testi burada yanlış olurdu).

| Faz | Öğrenci | Elenen | [A1] faz | [A2′] dış, eşit n | Fark | *b* | *c* | χ² | McNemar *p* |
|---|---|---|---|---|---|---|---|---|---|
| normal_hafta | 3.260 | 978 | **%54,8** | %51,2 | **+3,7** | 722,9 | 603,5 | 10,58 | **0,001** |
| ara_sinav_oncesi | 2.270 | 93 | %36,5 | %37,8 | −1,3 | 412,1 | 441,3 | 0,94 | 0,333 |
| final_oncesi | 2.394 | 59 | %38,6 | %37,8 | +0,7 | 462,2 | 445,0 | 0,29 | 0,591 |

*b* = yalnız [A1] doğru · *c* = yalnız [A2′] doğru (çekim başına ortalama).

**BULGU YÖN DEĞİŞTİRİYOR.** Hacim sabitlendiğinde normal haftada öğrencinin **kendi fazından**
gelen veri, eşit sayıda dış faz verisini **anlamlı biçimde** geçiyor (+3,7 puan, *p* = 0,001).
Sınav fazlarında fark yok (*p* = 0,333 · 0,591). Yani TABLO 4'teki [A2] üstünlüğü faz
özgüllüğünün değersizliğine değil, **örneklem hacminin etkisine** işaret ediyor.

#### İki tablo birlikte

| Ölçüm | Bulgu |
|---|---|
| TABLO 4 (hacim serbest) | Dönem geneli, faz bazlıyı **4,0–4,6 puan** geçiyor |
| TABLO 5 (hacim eşlenmiş) | Faz bazlı, dış-fazı **3,7 puan** geçiyor (normal hafta) |

Çelişki değil, **iki ayrı etki**: hacim de bilgi taşıyor, faz kimliği de. Eşit hacimde kendi
fazın üstün; ama yeterince geniş dış veri özgüllüğü telafi ediyor. Kaba mertebe okuması
(temkinli): §3.4'te birim sayısını ikiye katlamak ~3 puan getiriyor; özgüllük ~3,7 puan
ediyorsa **özgüllük ≈ hacmi bir kez ikiye katlamak** mertebesinde. İki ölçüm farklı kurgular
olduğundan bu kesin bir dönüşüm değil.

**Zincirin şekli doğrulandı.** §2.3'teki `[A] = bu fazda birim varsa o fazın dilimi, yoksa bu
dönemin dilimi (diğer fazlardan)` kuralının her iki yarısı da ölçümle destekleniyor: eşit
hacimde faz özgüllüğü üstün (TABLO 5), hacim büyüdüğünde özgüllük tek başına yetmiyor
(TABLO 4) — bu yüzden faz önce, dönem geneli **yedek**.

#### Sınırlılıklar (dörtü de tezde raporlanacak — §8 madde 9)

| # | Sınırlılık | Denetim |
|---|---|---|
| i | Öğrenci kümesi daraldı: eşleme hedef faz dışında ≥ *n* birim istiyor; normal haftada **978 öğrenci (%23,1)** elendi — bunlar etkinliği ağırlıklı normal haftada toplananlar | [A1] tam kümede %54,9, dar kümede %54,8 → kayda değer sapma **yok** |
| ii | Bağış havuzu asimetrik: normal hafta için dış havuz sınav fazları, sınav fazları için ağırlıklı normal hafta | denetlenmedi; fazlar arası sonuç farkının bir kısmı buradan gelebilir |
| iii | Sınav fazlarında hiçbir kol tabandan belirgin ayrışmıyor (%36–38 ↔ %33–35) | F1 ile tutarlı: o fazlarda dilim kestiriminin kendisi zayıf |
| iv | [A1] belirlenimli, [A2′] 200 çekimin ortalaması; uyumsuz çiftler çekimler üzerinden ortalandı | rapor edilen değer kesin eşlenmiş testin kendisi değil, **yinelenen testlerin ortalaması** |

**KARAR: faz bazlı 1. kademe KORUNUR.** Sınav fazlarında anlamlı üstünlük göstermemesi
kaldırma gerekçesi değildir — kaldırmak isabeti artırmıyor, yalnızca kestirim yapısını fazlar
arasında tutarsızlaştırıyor. Kategori: kademenin **varlığı** H → **C**. Dikkat: taşınan şey
kademenin varlığıdır, `GECMIS_BIRAKMA_ESIGI`'nin **değeri** değil (§3.4, kategori yükseltme
yasağı — `method.md` §10 kural 1).

**Veri.** `(2024, 2)` = Şubat–Haziran 2025; 3.778.335 materyal erişimi (49.384 öğrenci),
362.667 sınav kaydı (9.793 öğrenci). TABLO 4–5 **tüm fazları** kullanır (§3.4'ün aksine
normal_hafta ile sınırlı değildir).

## 4. Bulgular

**F1 — Öğrencilerin baskın bir zaman dilimi yok.** Ana fazda modal dilim, öğrencinin
etkinliğinin yalnızca **%48'ini** kapsıyor; öğrencilerin yalnızca **%18,1'i** yoğunlaşmış
(≥%60). Sınav fazlarında %42, yoğunlaşmış oranı %7. Bu, zamanlama kişiselleştirmesinin
**üst sınırını** belirleyen ölçümdür ve üç koşumda da ayakta kalıyor.

**F2 — Bireysel kestirim her n'de popülasyonu yeniyor** (n=1'de bile: %45,6'ya karşı %36,5).
Dolayısıyla "şu kadar gözlemin altındaysa popülasyona düş" kuralının **anlamı yok**; dilim
*seçimi* için eşik gerekmez. Bugünkü `secenek_b_bireysel`/`secenek_a_fallback` ayrımının
arkasındaki `MIN_FAZ_GOZLEM_ESIGI` = 4, dilim tasarımında bu amaçla gereksizleşir.

**F2b — N bir GÜN sayısı değil, BİRİM sayısı.** Birim = ayrı (gün, dilim) çifti, ve sayım
faz boyunca **kümülatiftir** (kayan pencere değil). 10 birim takvimde 4–10 gün arasında
herhangi bir şeye denk gelebilir: aynı gün iki dilimde giren öğrenci o günden iki birim
üretir. Kümülatif olduğu için öğrenci eşiği bir kez geçtiğinde kalıcı olarak üstünde kalır —
"sonraki 10 birim" diye bir tetikleyici yoktur.

**F10 — ÖĞRENCİNİN KENDİ GEÇMİŞİ GERÇEKTEN DEĞERLİ, AMA AZ.** Dönem-içi vekil ölçümde (§3.4)
öğrencinin kendi eski verisi, ikinci yarının dilimini **%55,1** oranında tutturuyor; popülasyon
dilimi **%37,3**, şans düzeyi %25,9. Yani geçmiş, popülasyondan **17,8 puan** iyi — 3. kademe
boşuna değil. Buna karşılık bu dönemin **dört-beş birimi** o geçmişi geçiyor: geçen yılın
dilimi "bir avuç gözlem" kadar değerli, düzinelerce değil. Ayrıca görünür kaymanın üçte ikisi
komşu dilime, yalnızca **%10,9**'u karşı dilime — dönem içi davranış kararlı, uyuşmazlığın
çoğu kestirim gürültüsü.

**F11 — FAZ ÖZGÜLLÜĞÜ ÖLÇÜLDÜ: EŞİT HACİMDE İŞE YARIYOR.** Hacim serbestken dönem geneli
kestirim faz bazlıyı 4,0–4,6 puan geçiyor (TABLO 4), ama o karşılaştırmada `[A2] ⊃ [A1]` olduğu
için faz kimliği örneklem hacminden ayrışmıyor. Hacim eşlendiğinde (TABLO 5) bulgu yön
değiştiriyor: normal haftada öğrencinin kendi fazından gelen veri, **eşit sayıda** dış faz
verisini **3,7 puan** geçiyor (McNemar *p* = 0,001); sınav fazlarında fark yok (*p* = 0,333 ·
0,591). İki etki birden var — hacim de bilgi taşıyor, faz kimliği de — ve bu, §2.3 zincirinin
"faz önce, dönem geneli yedek" şeklini **ölçümle** doğruluyor. Ayrıntı: §3.5.

**F9 — GÖZLEM KATMANI DÖNEMİN İLK YARISINDA BOŞ.** İlk erişimin kümülatif dağılımı
(2024/2, resmî başlangıç 2025-02-10):

| Hafta | Erişimi olan (kümülatif) | Pay |
|---|---|---|
| 1 | 333 | **%0,6** |
| 3 | 597 | %1,1 |
| **4** | 12.065 | **%22,6** (canlı dersler başlıyor) |
| 8 | 25.423 | %47,6 |
| **10** | 44.217 | **%82,8** (ara sınav haftası) |
| 14 | 46.724 | %87,4 |

İlk üç hafta öğrencilerin **%99'unun hiç erişimi yok**. Beyanı olmayan ve geçen yıl verisi
bulunmayan öğrenci, zincirin 4./5. kademesinde — yani popülasyon diliminde — **günlerce değil
yaklaşık dokuz hafta** kalır; 14 haftalık dönemin ilk yarısında gözlem katmanı fiilen boştur.

**Bu, "beyan esas" kararını üçüncü ve bağımsız bir yönden doğrular:**

| Gerekçe | Kaynak |
|---|---|
| Etik — verilen söz bozulmamalı | K2 |
| Ampirik — gözlem sinyali zayıf (modal dilim etkinliğin %48'i) | F1 |
| **Zamansal — dönemin ilk yarısında gözlem yok** | **F9** |

T1 ile de tutarlıdır: ilk üç haftada neredeyse herkesin erişimi sıfır olduğundan T1 hemen
herkese tetiklenir ve o mesajların saati **tamamen beyandan** gelir.

**F8 — Faz bazlı kademe tek başına kalsaydı öğrencilerin %40'ı popülasyona düşerdi; zincirin
2. kademesi bunu %7,5'e indiriyor.** Faz başına hesapta, o fazda hiç erişimi olmayan öğrenci
kendi modal dilimine sahip olamaz:

| Faz | Erişimi olan | **Erişimi OLMAYAN** |
|---|---|---|
| normal_hafta | 32.158 | **21.273 (%39,8)** |
| ara_sinav_oncesi | 34.399 | **19.032 (%35,6)** |
| final_oncesi | 27.480 | **25.951 (%48,6)** |

Yani **yalnızca** faz bazlı hesap yapılsaydı, bir fazda öğrencilerin ~%40'ı için
"kişiselleştirilmiş saat" fiilen kişiselleştirilmiş olmayacak, hepsi aynı saati (popülasyon
diliminin başı) alacaktı. Bugünkü üretim de böyledir — yeni olan, sayının ölçülmüş olmasıdır.

**Buna karşılık dönemin TAMAMINDA hiç erişimi olmayan öğrenci yalnızca 3.991'dir (%7,5).**
normal_hafta'da erişimi olmayan 21.273 öğrencinin büyük kısmının **başka bir fazda** erişimi
vardır. Dolayısıyla bu sayı, faz bazlı kademeyi kaldırma gerekçesi değil, ona **yedek koyma**
gerekçesidir — ve §2.3'ün zinciri tam olarak bunu yapar:

| Zincir kademesi | Kime ulaşır | Popülasyona düşen |
|---|---|---|
| 1. Bu **fazdaki** kendi dilimi | fazda verisi olanlar | — |
| 2. Bu **dönemin** kendi dilimi (diğer fazlardan) | fazda verisi olmayan ama dönemde olanlar | — |
| **1 + 2 birlikte** | **%92,5** | **%7,5** |
| 4. Popülasyon dilimi → 12:00 | dönemde hiç verisi olmayan 3.991 öğrenci | %7,5 |

Yani %36–49 ↔ %7,5 farkı, "faz bazlı ↔ tek dilim" karşılaştırması **değil**; 2. kademenin
kapsamıdır. İki kademe birbirinin alternatifi değil, **sıralı**dır.

**Karar: faz bazlı 1. kademe KORUNUR, dönem geneli dilim 2. kademe olarak YEDEKTİR.**

*Bu karar, F8 ilk yazıldığında verilen "tek dilim" kararını değiştirmektedir.* O karar faz bazlı
kademenin ne **kaybettirdiğini** (kapsam) ölçüp ne **kazandırdığını** ölçmeden verilmişti;
§3.5'in hacim eşlenmiş sınaması (TABLO 5) ikincisini de ölçmüştür: eşit hacimde faz bazlı
kestirim, dış faz verisini normal haftada 3,7 puan geçmektedir (*p* = 0,001). Faz bazlı kademe
korunduğu için, "tek dilim"in sileceği söylenen üç şey de **silinmemektedir**: "sınav fazında
sorma kapalı" istisnası (F3), "kanıt faza özgü ama beyan global" asimetrisi (madde 3b) ve sınav
fazlarındaki zayıf kestirimler (TABLO 5'te %36–38) tasarımda kalmaktadır.

NOT — İKİ FARKLI YEDEK KARIŞTIRILMAMALI: `VARSAYILAN_SAAT` = 10:00 (PHP), yalnızca kolonda
hiç değer yokken devreye girer ve **~0 öğrenciye** ulaşır (K5). Popülasyon dilimi ise Python'un
yazdığı değerdir ve yukarıdaki orana ulaşır. Kolonun hiç boş kalmamasının sebebi zaten
Python'un o öğrenciler için popülasyon değerini yazmasıdır.

**F3 — Veri bir eşik dayatmıyor.** İsabet eğrisi monoton; dirsek yok, plato yok. Betiğin
"tabanı ilk geçen n" ölçütü üç fazda da **n=1** veriyor, ki anlamsız. Eşik ancak **beyan
edilmiş bir isabet hedefiyle** seçilebilir:

| Hedef | normal_hafta | sınav fazları |
|---|---|---|
| %55 | n ≈ 5 | n = 20 |
| **%60** | **n = 10** | **ulaşılamıyor** (maks %55) |

Öneri: **%60 hedefi → N = 10**, ve **sınav fazlarında hiç sorulmasın**. Kategori **C**
(işletim noktası ölçülmüş), A değil.

**F4 — Sınav günleri kirletiyor, ve bu bugünkü üretimi de etkiliyor.** Dört sınav günü
(04-19/20, 05-24/25) dönemin tüm etkinliğinin **%13,9'unu** taşıyor (577.274 olay; günlük
ortalamanın **beş katı**) ve saat deseni geceye kayık. Dâhil edildiklerinde sınav öncesi
fazının popülasyon dilimini tek başlarına **Gece'ye** çekiyorlar; hariç tutulunca **Öğleden
sonra** oluyor — **on saatlik fark**. `mesaj_zamanlamasi_hibrit.py` aynı `faz_ata()`'yı
kullandığı için bugün veritabanındaki `observed_time_window_ara_sinav_oncesi` /
`..._final_oncesi` değerleri de aynı kirlilikle hesaplanmıştır.

**F5 — Sınav *olayları* kirletici değil (hipotez reddedildi).** `sinav_sonucu` olaylarının
dilim dağılımı (%13,4 / %30,4 / %26,8 / %29,3) aynı penceredeki materyal erişimiyle
(%13,0 / %28,4 / %28,3 / %30,3) neredeyse birebir aynı. Sınavlar geniş pencerede açık ve
öğrenci saati kendisi seçiyor; `mat_sin_birlestir()`'in temkinli varsayımı ("serbestçe
seçilmiş olmayabilir") veriyle desteklenmiyor. Kirleten şey sınav *olayları* değil, sınav
*günlerindeki genel etkinlik yoğunluğu*.

**F6 — Kısa pencere ölçümü bastırıyordu.** 9 günlük fazda ≥10 birimi olan öğrenci günde
birden fazla dilimde girmek *zorunda* olduğu için yoğunluk mekanik olarak düşük çıkıyordu;
16 güne çıkınca yoğunlaşmış öğrenci oranı iki katından fazla arttı (%3,0 → %6,8).

**F7 — Dilime kabalaştırma, dairesel ortalama sapmasını kısmen yutuyor.** Tahmin 03:13 olan
ama kütlesi 22–24'te olan öğrenci Gece dilimine düşer ve 22:00 alır — doğru sonuç. Ama iki
uzak dilime yayılmış öğrencide yutmuyor (204206244: tahmin 06:13 → Gece → 22:00, kütlesi
00–06 **ve** 12–17). Tam çözüm, dilimi tahmin edilen saatten değil **doğrudan sayımdan**
türetmektir (İP-A).

---

## 5. İş paketleri

> **Dosya düzeyinde uygulama listesi ayrı belgededir:**
> `reports/zamanlama-uygulama-listesi.md`. Aşağısı genel çerçevedir.

| | İş | Şema | Bağımlılık | Boyut |
|---|---|---|---|---|
| **İP-A** | Python: modal dilim sayımı; `observed_time_window_*`'a **dilim başı** yazılır + dilim geçmişi (§2.3, 3. kademe) | **gerekir** (dilim geçmişi) | — | Orta |
| **İP-B** | PHP: resolver dilim okur; üç sabit silinir | **yok** | A | Orta |
| **İP-C** | Serbest yazma + Gece seçeneği | yok | — | Küçük |
| **İP-D** | Anket etiketleri ↔ dilim sınırları hizalaması | yok | C | Küçük |
| **İP-E** | Uyuşmazlıkta sorma akışı | **migration** | B | Büyük |
| **İP-F** | Gecelik hatta sınav günlerinin hariç tutulması | yok | — | Küçük |
| **İP-G** | Dilim kararlılığı (haftalık güncelleme / histerezis) | yok | A | Küçük |
| **İP-H** | **Saat self-servis** — öğrenci "akşam" yazarak dilimini değiştirebilsin (doz mekanizmasının aynısı) | yok | C | Küçük |

**İP-F bağımsız ve bugün yapılabilir** — F4'teki kirliliği dilim tasarımı olmadan da
düzeltir.

**İP-C bağımsız ve bedava.** `fromButonMetni()` bugün yalnızca `self::tryFrom($metin)`,
yani birebir ve büyük/küçük harfe duyarlı eşleşme: *"Gece"* çalışır, *"gece"* çalışmaz,
*"akşamları"* çalışmaz. Asıl normalleştirici (`fromAnketEtiketi`, kırılmaz boşluk U+00A0 ve
en dash U+2013 düzleştirmesi) yalnızca anket içe aktarımında kullanılıyor. İkisi
birleştirilmeli. Mesaj **reaktif** gönderildiği için (`whatsAppClient`, 24 saat penceresi)
şablon sürüm yükseltmesi **gerekmez**. Butonlar **kaldırılmamalı** — üç buton, Münscher
taksonomisindeki "seçenek çabasını azaltma" tekniğinin uygulamasıdır (kuramsal rapor §3.3);
WhatsApp'ın 3 buton sınırı yüzünden *Gece* yalnızca yazılarak verilebilir.

**İP-D ikinci bir işi daha kapatmalı: ÇOKLU SEÇİM → TEK SEÇİM (karar verildi, 2026-12-30).**
Form bugün *"birden fazla seçenek işaretleyebilirsiniz"* diyor, ama `preferred_study_time` tek
bir değer ve `temsilciSaat()` tek bir saat döner; `parsePreferredStudyTime()` birden fazla
işaretlenmişse **ilk tanınanı** alır, gerisini uyarı satırına yazar ama kullanmaz. Dilim
tasarımında beyan **esas** olduğu ve artık sessizce ezilmediği için beyanın yarısını atmak
eskisinden daha ağır bir kusurdur. **Karar: form tek seçime çevrilecek** — kodun kendi
TODO'sundaki iki seçenekten birincisi. `parsePreferredStudyTime()`'ın çoklu-seçim dalı
korunabilir (eski yanıtların içe aktarımı için) ama uyarı artık bir **veri hatası** olarak
raporlanmalı.

**İP-D niçin gerekli:** form etiketleri yeni sınırlarla çelişiyor —
`Sabah (06:00–12:00)` ↔ iç dilim 09:00–12:00; `Gece (22:00 sonrası)` ↔ iç dilim 22:00–09:00.
"Beyan esas" ilkesi, öğrencinin beyan ettiği şeyin ne anlama geldiğini doğru bilmesini
gerektirir. Form etik kurul dosyasına girecekse **dosya kapanmadan** düzeltilmeli.

**İP-E kapsamı tek satır:** yalnızca *beyanı olan + gözlemi farklı dilimde + bayrak bireysel
+ normal_hafta* durumunda sorulur. Beyanı olmayanda soracak bir şey yoktur (ezilecek beyan
yok). Soru **reaktif** gider: uyuşmazlık görülünce bayrak konur, öğrenci bir dahaki sefere
ne zaman yazarsa 24 saat penceresi açılır ve soru buton setiyle gönderilir — **şablon
gerekmez**.

**SİSTEM YALNIZCA BİR KEZ SORAR — cevap ne olursa olsun.** Tekrar sorma kuralı yoktur, çünkü
F1/F3 gereği dilim değişimlerinin önemli bir kısmı davranış değişimi değil **kestirim
gürültüsüdür** (n=20'de bile tahmin tam veriyle %31 oranında uyuşmuyor). Sistem kendi
gürültüsü yüzünden öğrenciyi rahatsız etmemelidir. Bunun yerine → İP-H.

### İP-H · Saat self-servis (doz mekanizmasının aynısı)

Bugün **doz self-servis**: öğrenci "3" yazınca `gunSayisiniGuncelle()`
(`WhatsAppWebhookController.php:472-474`) `weekly_hours_available`'ı doğrudan günceller, onay
mesajı gider, ve yetenek her Günlük Kontrol mesajında ilan edilir. **Saat için böyle bir şey
yoktur** — öğrenci saatini yalnızca M1'in zaman dalından, yani ancak bir tetikleyici alıp o
dalı seçerse değiştirebilir.

| | Öğrenci kendi değiştirebilir mi | İlan ediliyor mu |
|---|---|---|
| Doz (haftalık gün sayısı) | ✅ sayı yazarak, her an | ✅ her Günlük Kontrol mesajında |
| Saat (zaman dilimi) | ❌ | ❌ |

**Öneri:** `gunSayisiTalebiMi()` → `gunSayisiniGuncelle()` deseni saat için birebir
kopyalansın (`zamanDilimiTalebiMi()` → `zamanDilimiGuncelle()`), aynı `pendingFlowStep`
guard'ı ve aynı "önce gönder sonra kaydet" sırasıyla. Ayrıştırma İP-C'de zaten yapılıyor.
Böylece sistemin tekrar sorma ihtiyacı ortadan kalkar: desen değişirse öğrenci "öğle" yazar.

Gerekçe doz kararının gerekçesiyle aynıdır (2026-10-19) ve ARCS'in kişisel kontrol boyutuna
denk gelir. **Tek maliyeti ilan:** doz, proaktif Günlük Kontrol şablonunun gövdesinde
duyuruluyor; oraya bir cümle eklemek **altı şablonda sürüm yükseltmesi** demek. Daha ucuz yol,
yeteneği yalnızca tek seferlik uyuşmazlık sorusunda ve onay mesajlarında duyurmak —
keşfedilebilirliği düşük ama şablon gerektirmez.

---

## 6. Değerler nerede yaşayacak

| Değer | Sahibi | Nasıl güncellenir |
|---|---|---|
| Dilim sınırları (09–12, 12–17, 17–22, 22–09) | **yalnızca Python** | Elle, tasarım kararı |
| Dilim başlangıçları (09:00/12:00/17:00/22:00) | **PHP** `PreferredStudyTime::baslangicSaati()` | Elle, tasarım kararı |
| Sorma eşiği **N = 10 (yalnızca normal_hafta)** | **Python** | Elle, `dilim_esigi.py` çıktısından. Sınav fazlarında sorma KAPALI — hiçbir n %60 hedefine ulaşmıyor (F3). PHP'de tutulamaz: gözlem sayısını PHP bilmez |
| **Popülasyon dilimi / varsayılan** = 12:00 | **Python** (sabit) | **Dönem başına bir kez**, önceki tamamlanmış dönemin havuz modundan; elle taşınır. Gecelik hesaplanmaz — bkz. aşağıdaki not |
| Öğrencinin dilimi | `observed_time_window_*` (mevcut) | Her gece 01:40 |
| Güvenilirlik bayrağı | `observed_time_window_*_yontem` (mevcut) | Her gece |

**Sapma yüzeyi daraltılıyor:** PHP sınırları **bilmez**. Python kolona dilimin başlangıç
saatini yazar, PHP de beyan edilen dilimin başlangıç saatiyle **iki saati doğrudan
karşılaştırır**. PHP'nin "13:30 hangi dilime düşer" sorusunu sorması gerekmez; ortak
sözleşme dört *aralık* değil dört *saat* olur. (CLAUDE.md: elle yazılmış değerlerin
kaynağından sapması bu projede üç kez yaşandı.)

**Anlam kayması — yüksek sesle kaydedilmeli:** `_yontem` bugün *"n ≥ `MIN_FAZ_GOZLEM_ESIGI`
(4)"* demek ve o 4, λ formülünden geliyor. Yeni anlamı *"n ≥ 10"* ve o 10 alt-örneklemeden
geliyor. Aynı kolon, farklı anlam, farklı türetme. `GozlemYontemi` docblock'una ve
`degisken_kararlari.md`'ye yazılmazsa izi kaybolur.

**`dilim_esigi.py` cron'a girmez.** Kalibrasyon betiğidir (`kalibrasyon/t2_esik.py` ile aynı
statü) ve üç kez koşar: şimdi (2024/2), Şubat–Haziran 2026 verisi gelince, pilot bitince
kendi verisiyle. Ürettiği tek sabit **N**'dir; onu elle Python hattına taşımak gerekir.

---

## 7. Karara bağlanmayı bekleyenler

| # | Konu | Not |
|---|---|---|
| 1 | İP-E bu dönem mi, gelecek çalışma mı? | İP-B sonrası sistem zaten **güvenli** (sessiz ezme yok); İP-E isabeti geri kazandıran ama en riskli parça |
| ~~2~~ | ~~Dilim kararlılığı~~ | **ÇÖZÜLDÜ — haftalık güncelleme.** `zamanlama-uygulama-listesi.md` T8 |
| ~~3~~ | ~~Faz başına ayrı dilim mi, dönem boyunca tek dilim mi?~~ | **ÇÖZÜLDÜ — faz başına, dönem geneli YEDEK.** Hacim eşlenmiş sınamada faz bazlı kestirim normal haftada 3,7 puan önde (§3.5, TABLO 5; *p* = 0,001). İlk hâldeki "tek dilim" kararı bu ölçümle değişti; F8 düzeltildi. Üç faz kolonu **kalır**. |
| 3b | **Kanıt faza özgü, beyan global** | Sorma koşulu bugün `faz = normal_hafta` diyor; o fazda bulunan uyuşmazlık, onay alınırsa beyanı **dönem boyunca** değiştirir. **Olası çözüm:** sorma kararını faz dilimiyle değil **dönem geneli dilimle** karşılaştırmak — o zaman faz hiç girmez ve "sınav fazında sorma kapalı" istisnası da kalkar. Bedeli: `SORMA_MIN_BIRIM` = 10 normal_hafta için türetildi, dönem geneli için ayrıca ölçülmedi (dönem geneli zaten normal_hafta ağırlıklı olduğundan yakın olmalı) |
| 4 | Gece diliminin 11 saatlik genişliği | 22:30'da çalışanla 04:00'te çalışan aynı kutuda. Bölmek beşinci bir dilim demek; WhatsApp 3 buton sınırı ve anket sorusu zorlanır |
| ~~6~~ | ~~Dilim geçmişi şeması: kazanan dilim mi, sayımlar mı?~~ | **ÇÖZÜLDÜ — ayrı tablo `dilim_tahmini_gecmisi` + `hesap_surumu`.** Zincir kurulduğu için sayım harmanı gerekmez, kazanan dilim yeter. `zamanlama-uygulama-listesi.md` T1 |
| 5 | Onam formu ifadesi | "Mesajlar 09:00–22:00 arasında gelir" tek bir genel beyan olarak yeterli; kişi bazında gece izni gerekmiyor (en kötü durum 22:00) |

---

## 8. Tezde raporlanacak sınırlılıklar

1. **Baskın dilim yok (F1).** Modal dilim, öğrencinin etkinliğinin %48'ini (sınav fazlarında
   %42) kapsar; öğrencilerin %18,1'i (sınav fazlarında %7) yoğunlaşmıştır. Zamanlama
   kişiselleştirmesinin başarabileceğinin üst sınırı budur. Bu, **kendi başına bir bulgudur**:
   *uzaktan eğitim öğrencilerinin erişim saatleri gün içine dağılmıştır.*
2. **Dilim tespiti ile dilimin temsil gücü farklı şeylerdir.** Birincisi çalışıyor (n=20'de
   %68,6'ya karşı taban %36,5), ikincisi zayıf. İkisi ayrı raporlanmalı.
3. **Eşik N beyan edilmiş bir işletim noktasıdır** (%60 isabet hedefi), veriden türetilmiş
   değildir; eğri monotondur.
4. **Gece dilimi 11 saat genişliğindedir**; 06:00–09:00 arası çalışan öğrenciler (gözlem
   bazında **558 kişi, %1,0**) bir önceki akşam 22:00'de mesaj alır. Kabul edilmiş
   sınırlılıktır — ancak 09:00'da gönderim onlar için seanstan *sonra* varacağı için 22:00
   muhtemelen daha isabetlidir.
5. **Sınıfa özgü popülasyon dilimi hesaplanamaz.** `ogrenci` tablosunda `sinif` 53.431 satırın
   yalnızca **100'ünde** doludur (`method.md` §3.4). Birinci sınıfın (ya da herhangi bir sınıf
   düzeyinin) zamanlaması havuzdan sistematik olarak farklıysa bu ölçülemez. Pilot kohortu 3.
   sınıf olduğu için bu, popülasyon yedeğinin yanlış sınıftan türetilmiş olabileceği anlamına
   gelir.
6. **Ölçüm tek gerçek dönemden** (2025 Bahar, müdahale yokken, kurum geneli) gelir;
   `method.md` §3'teki dört taşınabilirlik sorusu aynen geçerlidir.
7. **`GECMIS_BIRAKMA_ESIGI` vekil ölçümden gelir.** İki gerçek ardışık aynı-mevsim dönemi
   olmadığı için dönem-içi kayma vekil olarak kullanıldı; üç yanlılık belirlendi ve ikisi
   eşiği olduğundan büyük gösteriyor. Değer 3–5 aralığında duyarsız; 4 seçildi. Şubat–Haziran
   2026 verisi geldiğinde doğrudan hesaplanmalı.
8. **Beraberlik kuralı artefaktı:** `dilim_esigi.py`'nin `_mod()`'u beraberlikte en küçük
   kodu seçiyor; bu, n=2'de küçük bir isabet çukuru üretiyor (%45,6 → %43,9). Sonuca etkisi
   yok ama tabloda görünüyor.
9. **Faz özgüllüğü sınamasının dört sınırlılığı** (§3.5, TABLO 5). (i) Hacim eşlemesi hedef faz
   dışında ≥ *n* birim istediğinden örneklem daraldı: normal haftada **978 öğrenci (%23,1)**
   kapsam dışı kaldı ve bunlar etkinliği ağırlıklı normal haftada toplananlardır; seçim etkisi
   [A1]'in tam (%54,9) ve dar (%54,8) kümedeki isabetiyle denetlendi, sapma görülmedi.
   (ii) Dış faz havuzu **asimetriktir** — normal hafta için havuz sınav fazları, sınav fazları
   için ağırlıklı normal haftadır; fazlar arası sonuç farkının bir kısmı buradan gelebilir, bu
   denetlenmedi. (iii) Sınav öncesi fazlarda hiçbir kol tabandan belirgin ayrışmaz
   (%36–38 ↔ %33–35); o fazlarda dilim kestiriminin kendisi zayıftır. (iv) [A1] belirlenimli,
   [A2′] 200 çekimin ortalamasıdır; uyumsuz çiftler çekimler üzerinden ortalandığından rapor
   edilen değer kesin eşlenmiş testin kendisi değil, yinelenen testlerin ortalamasıdır.
10. **Gönderim saati haftada bir güncellenir** (uygulama listesi T8). Gerçekten değişen bir
    desen gönderime **en fazla 6 gün** gecikmeli yansır. Gerekçe: dönem içi görünür kaymanın
    üçte ikisi komşu dilime, yalnızca %10,9'u karşı dilimedir (§3.4) — yani gecelik yazım
    büyük ölçüde kestirim gürültüsünü taşırdı.

---

## 9. Yeniden üretilebilirlik

| Sayı | Üretici | Komut |
|---|---|---|
| Modal yoğunluk, isabet eğrisi, eşik | `python/kalibrasyon/dilim_esigi.py` | `--yil 2024 --donem 2 --min-true-n 20 --sinav-oncesi-pencere 14 --haric-sinav-gunleri` |
| Koşum A / B karşılaştırması | aynı betik | parametresiz / `--sinav-oncesi-pencere 14` |
| Pencere dışı gönderim sayıları (K1) | doğrudan SQL | `student_profile.observed_time_window_normal` saat dağılımı |
| Dairesel ortalama sapması (K6) | doğrudan SQL | tahmin ↔ ham erişim saati karşılaştırması |
| Sınav günü payı (F4) | doğrudan SQL | 4 sınav gününün olay payı |

| `GECMIS_BIRAKMA_ESIGI` (3–5 → 4) | `python/kalibrasyon/dilim_kayma.py` | `--yil 2024 --donem 2` (ve `--min-yari 5` duyarlılık koşumu) |
| ESKİ/POPÜLASYON/şans isabetleri, kayma ayrıştırması | aynı betik | aynı |
| **TABLO 4** — faz ↔ dönem (hacim serbest) | aynı betik (`faz_vs_donem_olc()`) | `--yil 2024 --donem 2` |
| **TABLO 5** — faz özgüllüğü (hacim eşlenmiş, McNemar) | aynı betik (`faz_ozgullugu_esit_hacim()`) | `--yil 2024 --donem 2 --tekrar 200` |

CSV çıktıları: `python/var/dilim_esigi_gun.csv`, `..._14gun.csv`, `..._14gun_sinavsiz.csv`,
`dilim_kayma.csv`, `dilim_kayma_min5.csv`.

**K1, K6 ve F4'ün SQL'leri betiğe taşınmalı** — `/olcum` kuralı gereği tezde geçecek her sayı
numaralı bir tablo olarak bir betikten çıkmalı. Şu an sohbette koşulmuş durumdalar.
