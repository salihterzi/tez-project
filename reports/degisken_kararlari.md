# Değişken Kararları

Eşik ve sabit değerlerin gerekçelerinin karara bağlandığı oturumun kaydı. Her madde için:
değer ve yeri, karar, gerekçe kategorisi, varsa ölçüm, **tezde yazılması önerilen metin**, ve
beyan edilmesi gereken sınırlılık.

**Kaynaklar.** Envanter ve kategori şeması: `reports/method.md`. Kuramsal çerçeve karşılıkları:
`reports/mesaj-gonderim-sureci-kuramsal-cozumleme.md`. Karar geçmişi: `KARARLAR.md`.
**Kod esastır** — bu dosyadaki her değer `dosya:satır` ile koda bağlıdır.

**Kategori şeması** (`method.md` §0): **A** veriden türetilmiş · **B** formülden türetilmiş ·
**C** işletim noktası ölçülmüş · **D** yapısal/aritmetik zorunluluk · **E** taksonomik zorunluluk ·
**F** kuramsal literatür · **G** dış kısıt · **H** muhakemeye dayanan (kodda etiketli) ·
**I** izi sürülemedi · **J** teknik, sonuca etkisiz.

**Kural** (`method.md` §10): kategori yükseltilmez. Bir sayının yanında ölçüm olması, o sayının
o ölçümden çıktığı anlamına gelmez.

---

## 1. `T3_DUSUS_ORANI` = 0,50

| | |
|---|---|
| **Yer** | `src/Service/DailyTriggerEvaluator.php:121`, kullanım `:269-270` |
| **Karar** | **Tanımsal** — "yarılanma" kavramının aritmetik karşılığı. Oran taraması tezde raporlanmayacak. |
| **Tarih** | 2026-12-29 |
| **Kategori** | **I → D** |

**Gerekçe.** Proje baştan beri "yarılanma" terimini kullanıyor (`KARARLAR.md`, `CLAUDE.md`,
`Kisisellestirilmis_Mesaj_Modeli.docx`, PHP docblock'u) ve 2026-11-06 ölçümünde karşılaştırılan
dört tanımın dördü de `× 0,50` çarpanını taşıyor — yani oran hiçbir zaman serbest bırakılmamış,
serbest olan ve ölçülen eksen **yapı** olmuştur (tek karşılaştırma → iki ardışık). "Niçin
yarılanma" sorusunun cevabı ampirik değil iletişimseldir: yarılanma, öğrenciye, komisyona ve
koda aynı biçimde aktarılabilen bir birimdir; alanyazında %50'lik bir düşüş eşiği
bulunmadığından alternatifi de alanyazından gelmez.

**Dikkat — tanım ile sonuç karıştırılmamalı.** Kural iki ayrı karşılaştırmadır
(`buHafta < gecenHafta × 0,50` **ve** `gecenHafta < oncekiHafta × 0,50`). Bu koşul "çeyreğe
inme"yi gerektirir ancak ona eşdeğer değildir. Karşı örnek — (önceki, geçen, bu) = (12, 11, 2):
öğrenci çeyreğe inmiştir (2 < 3) fakat kural tetiklenmez (11 < 6 değildir). Mantıksal yön tek
taraflıdır: iki ardışık yarılanma ⟹ çeyreğe inme, tersi geçerli değildir.

### Tezde yazılması önerilen

> T3 tetikleyicisi, öğrencinin haftalık materyal erişimindeki **iki ardışık yarılanma** ile
> tanımlanmıştır: ilgili haftadaki erişim sayısı bir önceki haftanın, bir önceki haftadaki
> erişim sayısı da ondan önceki haftanın yarısının altında kalmalıdır. Oranın 0,50 olması
> kalibrasyon sonucu değil, "yarılanma" kavramının aritmetik karşılığıdır; bu nedenle tanımsal
> bir değer olarak raporlanmaktadır. Kuralın *yapısı* ise ampirik olarak türetilmiştir: tek
> karşılaştırmaya dayanan ilk tanım, 2025 Bahar dönemi verisinde (48.786 öğrenci) öğrenci-günlerin
> %55,4'ünde ve öğrencilerin %95,1'inde tetiklenmekte, yani haftalık erişimin yarıya inmesi bu
> popülasyonda bir sapma değil olağan dalgalanma niteliği taşımaktaydı. İkinci yarılanma koşulu
> tetiklenmeyi %12,1 öğrenci-günü ve %41,7 öğrenciye indirirken ileri yönlü isabeti artırmıştır
> (tetiklenme sonrası yedi gün sessiz kalma olasılığının taban orana bölümü 1,37'den 1,71'e
> yükselmiştir).

**Terminoloji uyarısı (tez metni için).** Tanım "iki ardışık haftalık yarılanma" olarak
yazılmalı; "iki haftada çeyreğe inme" yalnızca ardından gelen sezgisel açıklama cümlesi olarak
kullanılmalıdır. İkinci ifade tek başına tanım yerine geçerse kural olduğundan geniş tarif
edilmiş olur.

**Sınırlılık.** Kuralın ilk uygulanabildiği an dönemin dördüncü haftasıdır: iki karşılaştırma üç
haftalık geçmiş gerektirir. T3 bir eğilim tetikleyicisi olduğundan bu kabul edilmiştir.

**Üretici betik: VAR (2027-01-01'de geri geldi).** `python/kalibrasyon/t3_dusus_orani.py` —
2026-12-29'da yazılmış, duman
testinden geçmiş ama gerçek veriyle hiç koşulmadan **diskten kaybolmuştur** (commit edilmemişti;
projede, konteynerde ve git geçmişinde kopyası yok). Kararın kendisi bundan etkilenmez — oran
**tanımsaldır**, ölçüme dayanmaz. Ancak `method.md` §7.9'un borcu (T3'ün %55,4 → %12,1 ve
1,37× → 1,71× sayılarının üretici betiği) **AÇIK KALMIŞTIR**; o sayılar tezde geçecekse betik
yeniden yazılmalıdır.

---

## 2. `T4_KOHORT_ORANI` = 0,50 *(önceki değer: 0,70)*

| | |
|---|---|
| **Yer** | `src/Service/DailyTriggerEvaluator.php:127`, kullanım `:205` (ön koşul) ve `:273` |
| **Karar** | **0,70 → 0,50.** Taranmış eğri üzerinde beyan edilmiş işletim noktası. |
| **Tarih** | 2026-12-29 |
| **Kategori** | **I → C** |

> **YENİDEN ÜRETİLEBİLİRLİK DOĞRULANDI (2027-01-01).** Aşağıdaki beş satırın tamamı birebir
> üretildi — ama yalnızca şu tam çağrıyla:
> `python kalibrasyon/t4_kohort_orani.py --yil 2024 --donem 2 --oranlar 0.20 0.30 0.50 0.70 1.00 --ogrenci-sayisi 53431`
> `--ogrenci-sayisi` olmadan betik yalnızca veride görünen 49.440 öğrenciyi alır, medyan 20 çıkar
> ve 0,50'de %37,0 / 1,56× / %57,9 verir. Üretim semantiği sıfır erişimlileri dâhil ettiği için
> doğru olan bayraklı koşumdur.

**Ölçüm.** `python/kalibrasyon/t4_kohort_orani.py`, 2024/2 dönemi (Şubat–Haziran 2025), 53.431
öğrenci, üretim semantiği (erişim kaydı olmayan 3.991 öğrenci sıfır olarak dâhil). Sonuç
değişkeni, kontrol noktasından **sonraki** ayrık pencerede tanımlanmıştır; aksi hâlde yordayıcı
sonucun bir parçası olurdu.

| oran | tetiklenen pay | kaldıraç | duyarlılık |
|---|---|---|---|
| 0,20 | %29,7 | 1,68 | %49,7 |
| 0,30 | %32,8 | 1,67 | %54,7 |
| **0,50** | **%38,9** | **1,63** | **%63,2** |
| 0,70 | %44,4 | 1,57 | %69,8 |
| 1,00 | %49,5 | 1,52 | %75,1 |

**Gerekçe.** Veri bir optimum dayatmamaktadır: kaldıraç tüm aralıkta 1,52–1,68 arasında, yani
%10'luk bir bantta kalmaktadır. Seçim bu nedenle beyan edilmiş bir ölçütle yapılmıştır ve o
ölçüt duyarlılık değildir — kopmakta olan öğrenciyi yakalamak T1'in (hiç erişim yok) ve T2'nin
(yedi gün sessizlik) işidir ve her ikisi de öncelik sırasında T4'ün üstündedir. T4'ün kendine
özgü işlevi norm karşılaştırması tekniğini uygulamaktır ve bu teknik ancak karşılaştırma
gerçekten anlamlı olduğunda çalışır. 0,70 bu açıdan eğrinin en elverişsiz noktasında
bulunuyordu: kohortun neredeyse yarısına dokunurken, yalın "medyanın altında" kuralından yalnızca
0,05 daha isabetliydi.

**Alt sınır ampirik değil taksonomiktir.** 0,20'de eşik 3,2'ye iner ve yakalanan küme T1'in
kümesine yakınsar; 0,10'da kaldıraç zaten düşmektedir (1,64). Oranın daha aşağı çekilmemesinin
nedeni, T4'ün ayrı bir tetikleyici olmaktan çıkmasıdır (bkz. `T4_MIN_ANLAMLI_ESIK`).

**Davranışsal yan etki — kayıt altına alındı.** Ön koşul `kohortMedyanı × oran > 1` olduğundan,
oranın düşürülmesi T4'ün etkinleşmesini geciktirir: 0,70'te kohort medyanının 2 olması yeterliyken
0,50'de 3 olması gerekmektedir (medyan 2'de eşik tam 1,00 çıkar ve kesin eşitsizlik sağlanmaz).
Senaryo sınaması `test-senaryolari/s5.sh` ile güncellenmiş ve sekiz senaryonun tamamı doğrulanmıştır.

### Tezde yazılması önerilen

> T4 tetikleyicisi, dönemin 4., 8. ve 12. haftalarındaki kontrol noktalarında, öğrencinin
> kümülatif materyal erişiminin kohort medyanının belirli bir oranının altında kalması durumunda
> devreye girmektedir. Bu oran 2025 Bahar dönemi verisi üzerinde 0,10–1,00 aralığında taranmıştır.
> İleri yönlü kaldıraç tüm aralıkta 1,52–1,68 arasında kalmış, en yüksek değerine 0,20'de
> ulaşmıştır; ancak o noktada duyarlılık %49,7'ye düşmekte ve yakalanan küme hiç erişimi olmayan
> öğrencileri hedefleyen T1'in kümesine yakınsamaktadır. Kohort konumunun, kesme noktasından
> bağımsız olarak zayıf bir yordayıcı olduğu görülmüştür; bunun nedeni dağılımın ağır çarpık
> olması ve "medyanın altında" kümesinin birbirine benzemeyen öğrencileri bir arada toplamasıdır.
> Bu nedenle oran, en yüksek kaldıraç yerine, karşılaştırma ifadesinin anlamlılığını koruyan bir
> **işletim noktası** olarak 0,50'de belirlenmiştir; eşik, kohort medyanının yarısıdır. T4'ün
> gerekçesi yordama isabeti değil, uyguladığı norm karşılaştırması tekniğidir (Münscher, Vetter ve
> Scheuerle, 2016); teknik, öğrencinin açık izni (`social_comparison_optin`) koşuluna
> bağlanmıştır.

**Sınırlılıklar (tez metnine yazılmalı).**
1. Oran, tek bir dönemin **tek** kontrol noktasından ölçülmüştür. Referans veride kohort medyanı
   4. haftada 0, 8. haftada 0–1 olduğundan ön koşul yalnızca 12. haftada sağlanmış, diğer iki
   kontrol noktası her oranda sessiz kalmıştır. Bu bulgu, T4'ün dört tetikleyici arasında
   ampirik olarak en zayıfı olduğu değerlendirmesini desteklemektedir.
2. Eşik **mutlak** tanımlıdır (referansı öğrencinin dışındadır), bu nedenle dönem ve popülasyon
   değişimine T2 ve T3'ten daha duyarlıdır (`method.md` §3.7).
3. Kohort medyanının hangi popülasyon üzerinden hesaplanacağı **açık karardır** (aşağıdaki
   "Açık maddeler"). Üretim, erişim kaydı olmayan öğrencileri medyana dâhil etmekte ve 12. haftada
   medyan 16 çıkmaktadır; yalnızca en az bir erişimi olanlarda 20'dir. Eşik buna göre 8,0 ya da
   10,0 olur.
4. Şubat–Haziran 2026 dönemi verisi sağlandığında aynı betikle yeniden hesaplanmalıdır.
5. **Ölçüm havuz medyanıyla yapılmış, kohort tanımı sonradan değişmiştir** (2026-12-31,
   kullanıcı kararı): T4 karşılaştırma kohortu artık havuzun tamamı değil, öğrencinin **kendi
   bölümüdür** (`DailyTriggerEvaluator::kohortMedyanlariniHesapla()`). Yukarıdaki tarama tek bir
   53.431 kişilik medyan üzerinden koşulmuştur. Oranın kendisi ölçeksiz olduğu için taşınmakta,
   ancak **"tetiklenen pay" ve "kaldıraç" sütunları bölüm kohortunda birebir geçerli değildir** —
   bölüm medyanları havuz medyanından farklı çıkabilir. Bölüm bilgisi dolu bir dönem verisi
   geldiğinde tarama bölüm bazında yinelenmelidir.
6. **Bölüm kohortunda örneklem hacmi riski beyan edilmiştir:** `gerekce/kohort_n_esik.py` TABLO 1,
   n = 20'de kohort medyanının %95 aralığını 8–73 ve tam popülasyon eşiğine göre karar
   uyuşmazlığını ortalama %6,6 (en kötü %16,6) ölçmüştür; n = 200'de %2,3, n = 1000'de %1,0.
   Minimum n kısıtı **konmamıştır** (üretimde bölüm başına n'in binler mertebesinde olması
   beklenmektedir); pilotta bölüm n'i küçük kalırsa uyuşmazlık ölçülüp raporlanmalıdır.

**Üretici betik: VAR (2027-01-01'de geri geldi).** `python/kalibrasyon/t4_kohort_orani.py` —
2026-12-29'da yazılmış, gerçek
veriyle koşulmuş (yukarıdaki tüm sayılar ondan) ve sonra **diskten kaybolmuştur** (commit
edilmemişti). Sonuçlar **`python/kalibrasyon/raporlar/`** altında duruyor
(`t4_kohort_orani.csv`, `t4_genis.csv`, `t4_medyan.csv` — 2026-12-31'de `python/var/`'dan
taşındı ve **izlemeye alındı**, çünkü o ölçümün tek kalan çıktısı onlar), ama **üretici kayıp**.

Bunun iki sonucu var: (i) `method.md` §7.9'un ikinci borcu (kontrol noktası kohort medyanı
serisi) **kapanmamıştır**; (ii) yukarıdaki ölçüm tablosu, `/olcum` kuralı gereği tezde ancak
betik yeniden yazılıp CSV'deki sayılar yeniden üretildikten sonra geçebilir. Değerin kendisi
(0,50) kodda uygulanmış ve testlerle doğrulanmıştır — etkilenen şey karar değil,
**provenansıdır**.

**Kayıtlı seriye ilişkin düzeltme.** Docblock'ta ve raporlarda geçen 0 / 1 / 19 serisi, haftanın
**belirli günlerine** ait değerlerdir ve yalnızca en az bir erişimi olan popülasyonda geçerlidir;
haftanın yedi günü boyunca medyan değişmektedir (12. haftada 19–20 aralığı). Üretim semantiğinde
seri **0 / 0 / 16**'dır. Tez metninde hangi gün ve hangi popülasyon raporlanıyorsa beyan
edilmelidir.

---

## 3. `YANITSIZLIK_ESIGI_SAAT` = 72

| | |
|---|---|
| **Yer** | `src/Service/ResponseFollowUpPolicy.php:41`, kullanım `:53`; çağrı `EvaluateDailyTriggersCommand.php:340` |
| **Karar** | **Muhakeme yeter.** Değer korunuyor, gerekçesi yeniden yazılıyor. |
| **Tarih** | 2026-12-29 |
| **Kategori** | **D → H** |

**Niçin kategori düştü.** Özgün türetme aritmetikti: yanıtsızlık döngüsü iki aşamalıydı
(hatırlatma + sessize alma, her biri 72 saat), toplam 144 saat ve haftalık sıklık penceresine
(168 saat) sığıyordu. İkinci aşama 2026-12-27'de kaldırılıp yerini küresel sessizlik kuralı
alınca bu kısıt bağlayıcı olmaktan çıkmış, değer aynı kalmış fakat gerekçesi geçersizleşmiştir.

**Yeni gerekçe — aritmetik değil, kadans tutarlılığı.** 72 saat (üç gün), nominal haftalık
kadansın yarısından azdır; böylece hatırlatma olağan akışta kendi tetikleyicisiyle aynı hafta
içinde kalır ve öğrenciye yanıt için dört gün bırakır. Bu, `SESSIZLIK_ESIGI_GUN` gerekçesiyle
aynı sınıftan bir hizalama argümanıdır: zayıf ama dürüsttür.

**Bu gerekçenin sınırı açıkça belirtilmelidir.** Haftalık sayaç kayan 168 saatlik bir pencere
değil, **ISO takvim haftasıdır** (`StudentProfile.php:1050-1051`). Dolayısıyla iki tetikleyici
arasındaki asgari boşluk 168 saat olarak garanti edilmemektedir; "pencerenin yarısı" ifadesi
nominal kadans için doğrudur, güvence altına alınmış kadans için değildir. Bu nedenle argüman
aritmetik bir zorunluluk olarak sunulmamalıdır.

**İşlevi.** Eşik yalnızca "bir kez daha hatırlat" kararını değil, öğrenciye **ara verme ve
durdurma seçeneğinin ne kadar çabuk sunulacağını** da belirler: hatırlatma şablonunun butonları
*Evet · 1 hafta sonra · Mesaj göndermeyin*'dir (`WhatsAppTemplate.php:267`).

### Tezde yazılması önerilen

> Gönderilen bir yönlendirme mesajına 72 saat içinde yanıt verilmediğinde, ilgili tetikleyici
> için bir kez ve yalnızca bir kez hatırlatma gönderilmektedir. Hatırlatma haftalık sıklık
> sınırının dışındadır; buna karşılık öğrencinin talep ettiği susturma ile bekleyen mesaj
> denetimlerine tabidir. Eşik **kalibre edilmemiştir**: üç günlük süre, nominal haftalık
> kadansın yarısından az olacak biçimde, hatırlatmanın kendi tetikleyicisiyle aynı hafta içinde
> kalmasını ve öğrenciye yanıt için süre bırakmasını sağlamak üzere seçilmiştir. Dönem sonunda
> yanıt gecikmesi dağılımı üzerinden yeniden değerlendirilecektir.

**Sınırlılık.** Türetme verisi pilot öncesinde mevcut değildir; eşiğin kalibrasyonu gönderilmiş
mesaj ve gelen yanıt geçmişi gerektirir. Ölçüm aracı hazırdır:
`python/haftalik_yanit_orani.py`.

---

## 4. `SESSIZLIK_ESIGI_GUN` = 7

| | |
|---|---|
| **Yer** | `src/Service/DailyTriggerEvaluator.php:72` |
| **Karar** | **Muhakeme yeter.** Değer korunuyor, hizalama gerekçesi yeniden yazılıyor. |
| **Tarih** | 2026-12-29 |
| **Kategori** | **H** (değişmedi) |

**İşlevi.** Son **dinleyen** mesajdan bu kadar gün geçtiyse ilgili öğrenci için tüm proaktif
kanallar durur — tetikleyiciler **ve** Günlük Kontrol. Taban çizgisi üç değerin en yenisidir:
son dinleyen gelen mesaj, `silence_until`, ilk giden proaktif temas.

**Gerekçe zincirine ilişkin bulgu.** Koddaki hizalama gerekçesi ("tetikleyici tarafındaki mevcut
ufuk da 72+72 ≈ 6 gün") artık mevcut olmayan bir ufka atıf yapmaktadır: o iki aşamalı döngü,
bu kuralın **yerine geçtiği** mekanizmadır ve aynı gün kaldırılmıştır. Zincir
7 gün ← ~6 gün ← 72+72 ← 144 ≤ 168 ← iki aşamalı döngü biçiminde kökünde geçersizdir. Süreklilik
argümanı olarak savunulabilir, aritmetik gerekçe olarak sunulamaz. Geriye kalan bağımsız dayanak
**7 = takvim haftası**, yani haftalık sıklık sınırıyla aynı birim olmasıdır.

### Tezde yazılması önerilen

> Öğrenciden yanıt gelmediği sürece yönlendirme mesajlarının süresiz biçimde sürmemesi için
> küresel bir sessizlik kuralı tanımlanmıştır: son dinleyen iletiden itibaren yedi gün geçtiğinde
> ilgili öğrenci için bütün proaktif kanallar durdurulmaktadır. Eşik **kalibre edilmemiştir**;
> yedi gün, haftalık sıklık sınırının penceresiyle aynı birim olduğu ve kaldırılan iki aşamalı
> yanıtsızlık döngüsünün yaklaşık altı günlük ufkuyla süreklilik sağladığı için seçilmiştir. Bu
> kural, öğrenciden herhangi bir eylem beklemeyen tek koruma mekanizmasıdır ve çalışmanın
> "sistem bir hatırlatıcıdır, yönetici değildir" çerçevesinin kodla karşılığıdır.

**Sınırlılık.** Eşik aynı zamanda bir **doz parametresidir**: yanıt vermeyen öğrenci için
müdahalenin toplam süresini ve en kötü durumda alınacak mesaj sayısının üst sınırını belirler.
Kalibrasyonu, sessizliğe giren öğrencilerin yeniden etkileşime geçme olasılığının gün bazında
dağılımını gerektirir; bu veri pilot öncesinde mevcut değildir.

---

## 5. `HAFTALIK_UST_SINIR` = 1

| | |
|---|---|
| **Yer** | `src/Service/MessageFrequencyPolicy.php:37`; sayaç `StudentProfile::recordMessageSent()` `:1048-1058` |
| **Karar** | **Muhakeme yeter.** Değer korunuyor; gerekçe "asgari doz / sınır değer" olarak yeniden yazılıyor, Pazartesi kadansı beyan ediliyor. |
| **Tarih** | 2026-12-29 |
| **Kategori** | **H** (sınır değer argümanıyla D'ye yakın) |

**Kapsam.** Yalnızca tetikleyici-kaynaklı (M1 / T1–T4 varyantı) mesajlar. Kapsam dışı: 72 saat
hatırlatması, Günlük Kontrol, Sınav Günü mesajı.

**Gerekçe — iki parçalı.** Dozun öğrencinin beyanından **ayrılması** yapısal bir karardır ve
gerekçesi kayıtlıdır (2026-10-19): önceden `weekly_hours_available` tetikleyici sayısını da
belirliyordu ve haftada dört veya daha fazla gün beyan eden öğrenciye aynı durum sorusu haftada
birden çok kez sorulmaktaydı. Sayının kendisi ise **aralığın sınırındadır**, iç noktasında değil:
1, kanalı tamamen kapatmadan seçilebilecek en düşük dozdur. "Dozu asgaride tut" ilkesi beyan
edildiğinde 1 zorunlu olarak çıkar; bu nedenle "niçin 1, niçin 2 değil" sorusu T4'ün oranındaki
gibi açık bir aralık sorusu değildir.

**Pazartesi kadansı — tasarlanmış kural değil, sayacın yan ürünü.** Sayaç ISO hafta (Pazartesi
başlangıç) bazında sıfırlanır ve karar motoru her gece çalışır; bu ikisi birleşince haftalık
tavana tabi tetikleyiciler fiilen **her haftanın ilk uygun gününde** gönderilir ve ilk mesajdan
sonra kadans kendiliğinden Pazartesi'ye oturur. Davranış kodda bu adla belgelenmiştir
(`StudentProfile.php:1032-1046`) ve orada açık bir uyarı vardır: kadans sayacın ISO-hafta tabanlı
olmasına bağlıdır, sayaç kayan yedi güne çevrilirse kadans bozulur. **Bu nedenle sayaç
değiştirilmemelidir.**

### Tezde yazılması önerilen

> Tetikleyici kaynaklı yönlendirme mesajlarının sıklığı öğrenci başına haftada en fazla bir ile
> sınırlandırılmıştır. Bu sınır, öğrencinin beyan ettiği haftalık çalışma gününden bağımsızdır;
> beyan yalnızca Günlük Kontrol kanalının kaç gün çalışacağını belirler. Ayrışmanın gerekçesi,
> beyanın doz belirleyicisi olarak kullanıldığı ilk tasarımda haftada dört veya daha fazla gün
> bildiren öğrencilere aynı durum sorusunun hafta içinde birden çok kez yöneltilmesidir. Sınırın
> bir olarak belirlenmesi, kanalın işlevini koruyan en düşük doz olması nedeniyledir.
> Uygulamada, haftalık sayacın takvim haftası (Pazartesi) esasına göre sıfırlanması ve karar
> motorunun her gece çalışması sonucunda bu mesajlar fiilen haftanın ilk uygun gününde
> gönderilmekte, ilk iletiden sonra kadans haftalık biçimde Pazartesi gününe oturmaktadır. Bu
> davranış tasarlanmış bir kural değil, sayaç mekanizmasının bir sonucudur ve bu niteliğiyle
> raporlanmaktadır.

**Sınırlılıklar.**
1. Pazartesi kadansı bir **uygulama ayrıntısına** bağlıdır (ISO hafta sayacı); tasarım gereği
   değildir ve sayaç değiştirilirse ortadan kalkar.
2. Kadansa **giriş anında** dar bir kenar durum mümkündür: ilk uygunluğu pazar gününe denk gelen
   öğrenci pazar ve ertesi pazartesi olmak üzere bir gün arayla iki ileti alabilir. Bu en fazla
   bir kez gerçekleşir; sonrasında kadans pazartesiye kilitlenir. T1 için söz konusu değildir
   (dönem başlangıcı salı olduğundan ilk tetiklenme de salıya denk gelir).
3. Sıklık sınırı yalnızca tetikleyici kanalını kapsar; öğrencinin bir hafta içinde alabileceği
   toplam ileti sayısı, Günlük Kontrol ve hatırlatma kanalları nedeniyle daha yüksektir. Haftalık
   toplam yük `python/ogrenci_haftalik_yuk.py` ile kanal kırılımında ölçülmektedir.

---

## 6. `GENC_UST_SINIR` = 25 *(önceki değer: 24)*

| | |
|---|---|
| **Yer** | `src/Enum/YasGrubu.php:63`, kullanım `fromYas()` `:71` |
| **Karar** | **24 → 25.** Gerekçe Arnett (2000)'e bağlandı. |
| **Tarih** | 2026-12-29 |
| **Kategori** | **I → F** |

**Niçin değişti.** Önceki değer `templates.docx`'teki iki kademeli Genç/Yetişkin ayrımından
devralınmıştı ve izi sürülemiyordu; kod bunu zaten itiraf ediyordu. Arnett (2000) beliren
yetişkinliği (emerging adulthood) ergenlikten de genç yetişkinlikten de ayrı bir gelişim dönemi
olarak tanımlar ve odağına **18–25 yaş aralığını** alır (s. 469). Sınır bu aralığın üst ucudur.

**Koda birebir oturuyor.** `fromYas()` kapsayıcı olduğundan (`<= 25`) 18–25 bandı tam karşılanır
ve ayrı bir alt sınır kuralı gerekmez: popülasyonun en küçük yaşı zaten 18'dir.

**Cinsiyet kararıyla tutarlıdır.** Cinsiyet ekseni, grup düzeyindeki bir **eğilimden** bireyin
dil kullanımının yordanması nedeniyle kaldırılmıştı (Leaper ve Ayres, 2007, *d* = 0,12). Burada
birey hakkında çıkarım yoktur: Türkçenin hitap **normunun** toplumsal sınırı konumlandırılmaktadır.
Arnett sınırın yerini verir, mekanizmayı değil.

### Ölçüm (`ogrenci`, 53.431 öğrenci, dönem başlangıcı 2027-02-23, doğum tarihi %100 dolu)

| | Adet | Pay |
|---|---|---|
| Genç, eski eşik (≤24) | 9.505 | %17,8 |
| **Genç, yeni eşik (≤25)** | **10.874** | **%20,4** |
| Arnett bandı (18–25) | 10.874 | %20,4 — yeni eşikle **birebir aynı** |
| Değişimden etkilenen (25 yaş) | 1.369 | %2,6 |
| Sınır bandı (23–26) | 5.538 | %10,4 |

Yaş aralığı 18–57, ortalama 37,1. Sınır bandının %10,4 olması, eşiğin "pratikte konusuz"
sayılamayacağını gösterir; T3'ün oranındaki gibi bir duyarsızlık argümanı burada kurulamaz.

### Tezde yazılması önerilen

> Hitap kademesinin alt sınırı, beliren yetişkinlik döneminin üst ucuna göre belirlenmiştir.
> Arnett (2000), beliren yetişkinliği ergenlikten ve genç yetişkinlikten ayrı bir gelişim dönemi
> olarak tanımlar ve odağına 18–25 yaş aralığını alır (s. 469); dönemin ayırt ediciliğini
> demografik çeşitlilik, öznel yetişkinlik algısı ve kimlik keşfiyle temellendirir (ss. 470–474).
> Bu çalışmada 25 yaş ve altındaki öğrenciler Genç kademesine atanmaktadır. Ölçüt kronolojik yaş
> olarak işletimselleştirilmiştir; buna karşılık Arnett'in yetişkinliğe geçişte öne çıkardığı
> ölçütler kendi sorumluluğunu üstlenmek, bağımsız karar vermek ve ekonomik bağımsızlıktır
> (s. 473) ve bunlar özneldir. Dönemin evrensel olmadığı, kültürel koşullara bağlı olduğu da
> ayrıca belirtilmektedir (ss. 470, 478). Kronolojik işletimselleştirme bu nedenle çerçeveden bir
> sapmadır ve sınırlılık olarak raporlanmaktadır; beyana dayalı hitap tercihi gelecek çalışmaya
> bırakılmıştır.

**Sınırlılıklar.**
1. **Çerçeveden sapma:** ölçüt kronolojik, Arnett'inki özneldir (s. 473).
2. **Kültürel koşulluluk** (ss. 470, 478) bu popülasyonda somuttur: ortalama yaş 37,1 ve
   öğrencilerin %56,5'i 35–64 aralığındadır — açıköğretimdeki çalışan yetişkin profili,
   çerçevenin dayandığı örneklemlerden farklıdır.
3. Kesme noktasının iki yanındaki öğrenciler (23–26 bandı, 5.538 kişi) bir yaş farkıyla farklı
   hitap kademesine düşmektedir; sınırın kendisi bir konvansiyondur.

**Kayıp belge.** Docblock'un çıkış kapısı olarak gönderme yaptığı `persona-sadelestirme-plani.md`
(açık karar #5) **mevcut değildir** — ne diskte ne git geçmişinde; hiç işlenmemiş. CLAUDE.md'nin
uyardığı "untracked dosyalar kayboluyor" durumunun örneğidir. Atıf kaldırıldı.

**Uygulandığı yerler.** `src/Enum/YasGrubu.php` (sabit + docblock), `tests/Service/PersonaResolverTest.php`
(sınır vakaları 24/25 → 25/26, bir test eklendi), `senaryo-test-plani.md` (S3.3 beklentisi GY'ye
döndü, S3.3b eklendi). Doğrulama: `php -l` ✓, `lint:container` ✓, `phpunit` 103/103 ✓.

---

## 6b. `ILERI_YAS_ALT_SINIR` = 65 — kademe bu popülasyonda boş

| | |
|---|---|
| **Yer** | `src/Enum/YasGrubu.php:66`, kullanım `fromYas()` `:72` |
| **Karar** | **Eşik değişmiyor** (dayanağı güçlü). Bulgu: kademe hiç tetiklenmiyor; tezde böyle raporlanacak. |
| **Tarih** | 2026-12-29 |
| **Kategori** | **F** (değişmedi) |

**Eşiğin dayanağı sağlam.** Gerontoloji/WHO yakınsaması; kavramsal temeli Baltes ve Baltes (1990)
Seçici Optimizasyon ve Telafi modeli ile Carstensen ve ark. (1999) sosyoemosyonel seçicilik
kuramıdır. Metinlerdeki "kendi önceliklerinize göre" vurgusu bunun dile çevrilmiş hâlidir.
Envanterdeki en güçlü kuramsal dayanaklardan biridir.

**Bulgu: eşik hiçbir öğrenciyi yakalamıyor.** `ogrenci` tablosundaki 53.431 öğrencinin doğum
tarihi tam doludur ve dönem başlangıcı itibarıyla:

| | Değer |
|---|---|
| En küçük yaş | 18 |
| **En büyük yaş** | **57** |
| 65 yaş ve üstü | **0** |

**Sonuçları.**
1. Persona **işletimsel olarak üç değil iki kademelidir.** Karar tablolarındaki "Persona: 3"
   ifadesi nominal olarak doğru, uygulamada yanıltıcıdır.
2. `python/metin_kodlama.py` TABLO D'deki karşılaştırmaların üçte biri (Yetişkin–İleri Yaş 27/52,
   Genç–İleri Yaş 52/52) **hiç gönderilmeyecek metni** ölçmektedir. İleri Yaş kademesinin zayıf
   ayrım gücü (benzerlik 0,94) artık savunulması gereken bir sorun değildir — ancak bu da beyan
   edilmelidir.
3. Kademe kodda **ileriye dönük olarak korunmaktadır**; kaldırılması önerilmez, çünkü dayanağı
   güçlüdür ve ileriki dönemlerde kayıt profili değişebilir.

### Tezde yazılması önerilen

> Hitap kademelerinin üçüncüsü olan İleri Yaş, 65 yaş ve üstü öğrenciler için tanımlanmıştır;
> sınır gerontoloji alanyazınındaki yerleşik eşiktir ve kavramsal olarak seçici optimizasyon ve
> telafi modeli (Baltes ve Baltes, 1990) ile sosyoemosyonel seçicilik kuramına (Carstensen ve
> ark., 1999) dayandırılmıştır. Buna karşılık çalışma popülasyonunda bu kademeye düşen öğrenci
> bulunmamaktadır: kayıtlı 53.431 öğrencinin dönem başlangıcı itibarıyla en büyük yaşı 57'dir.
> Kademe, kayıt profilinin değişebileceği ileriki dönemler için sistemde korunmakla birlikte,
> bu çalışmada kişiselleştirme fiilen iki kademe (Genç ve Yetişkin) üzerinden işlemektedir ve
> bulgular bu çerçevede yorumlanmalıdır.

**Sınırlılık.** Üç kademeli persona tasarımının yalnızca ikisi sınanmıştır; İleri Yaş kademesinin
metinleri ve bunlara ilişkin ayrım gücü ölçümü (TABLO D) pilot döneminde doğrulanmamıştır.

---

## 7. `FARK_ESIGI_SAAT` = 4,0

| | |
|---|---|
| **Yer** | `src/Service/MessageTimePriorityResolver.php:43`, kullanım `:107` |
| **Karar** | **Değer korunuyor; yapısal dayanak kabul edildi.** |
| **Tarih** | 2026-12-29 |
| **Kategori** | **I → D** |

**İşlevi.** Beyan edilen tercih ile gözlenen saat çeliştiğinde hakemlik eder. Beş kapının
sonuncusudur: `preference_set_at` dolu → 14 günlük deneme penceresi geçmiş → gözlem var →
gözlem **bireysel** (`SecenekBBireysel`; popülasyon fallback'i asla ezemez) → **dairesel fark
> 4,0 saat**. Beşi de geçilirse gözlem kazanır ve mesajın `target_at` saati ona göre kurulur.

**Yapısal dayanak.** Tercih serbest bir saat değildir: anket Soru 6 dört kaba dilim sunar ve
her biri bir temsilci saate eşlenir — Sabah 09:00, Öğleden sonra 13:00, Akşam 19:00, Gece 23:00
(`PreferredStudyTime::temsilciSaat()`). Komşu temsilci saatler arası dairesel mesafeler
**4 · 6 · 4 · 10**'dur; en küçüğü tam **4,0**. Eşik katı eşitsizlikle uygulandığından kuralın
anlamı şudur: *gözlemin yalnızca komşu dilime denk gelmesi beyanı ezmeye yetmez; bir dilimden
daha uzakta olması gerekir.*

Türetme öğrenci davranışında değil **seçenek kümesindedir** — bu yüzden gözlenen tercih verisi
olmadan da geçerlidir. Veritabanında yalnızca **9** tercih kaydı, **11** `preferred_study_time`
kaydı vardır; tercih–gözlem fark dağılımı hesaplanamaz. Seçenek kümesi dış kısıttır (kategori G).

**Dürüstlük kaydı.** Bunun özgün gerekçe olduğuna dair iz **yoktur**; yeniden kurulmuş bir
dayanaktır. `method.md` §10 kural 1 gereği tezde böyle belirtilmelidir.

**`method.md` §7.6 düzeltilecek.** Orada bu madde *"envanterdeki en kolay yükseltilebilir
madde — veri zaten var"* diye işaretli; **veri yoktur** (yukarıdaki sayılar).

### Tezde yazılması önerilen

> Öğrencinin beyan ettiği zaman tercihi ile davranışından gözlenen saat çeliştiğinde, gözlenen
> saatin beyanın yerine geçebilmesi için iki koşul birlikte aranmaktadır: gözlemin öğrencinin
> kendi etkileşiminden türemiş olması ve beyan edilen saatten dairesel uzaklığının dört saati
> aşması. Dört saatlik eşik keyfî bir değer değildir: beyan, anket formunda dört kaba zaman
> dilimi üzerinden alınmakta ve her dilim bir temsilci saate eşlenmektedir (09:00, 13:00, 19:00,
> 23:00); komşu dilimler arasındaki en küçük dairesel mesafe tam olarak dört saattir. Eşik katı
> eşitsizlikle uygulandığından, gözlemin yalnızca komşu dilime denk gelmesi beyanın yerine
> geçmesi için yeterli olmamakta, bundan daha uzak olması gerekmektedir. Böylece beyanın
> geçersiz sayılması, gözlemin farklı bir zaman dilimine işaret etmesi koşuluna bağlanmıştır.
> Bu dayanağın karar anında kurulduğuna dair bir kayıt bulunmamakta, değer sonradan yapısal
> olarak gerekçelendirilmektedir.

**SONRAKİ GELİŞME — 2026-12-29, aynı oturum.** Bu sabit, önerilen dilim tasarımında
**tamamen siliniyor**: beyan bir *dilim* olduğu için "ne kadar uzak uzaktır" sorusu ortadan
kalkıyor, yerine "gözlem başka bir dilimde mi" geliyor. Tasarım, ölçümleri ve iş paketleri
`reports/zamanlama-dilim-plani.md`'de. **Karar henüz uygulanmadı**; aşağıdaki kayıt kodun
BUGÜNKÜ hâlini anlatır ve plan onaylanana kadar geçerlidir.

**Sınırlılıklar.**
1. Dayanak sonradan kurulmuştur (yukarıdaki dürüstlük kaydı).
2. Gözlenen saatin kendi **ölçüm gürültüsü** ölçülmemiştir. Gürültü tabanı 4,0'ın üzerindeyse
   sistem, ölçüm hatasını gerçek fark sanıp beyanı ezebilir. Bu bir türetme değil
   **operasyonel sağlamadır**; yapılması önerilir, kategoriyi değiştirmez.
3. **Ezme sessizdir ve verilmiş bir sözün üstünedir** — aşağıdaki açık madde (d).

---

## 8. `DENEME_PENCERESI_GUN` = 14 — **kaldırılıyor**

| | |
|---|---|
| **Yer** | `src/Service/MessageTimePriorityResolver.php:40`, kullanım `:116` |
| **Karar** | **Vazgeçiyoruz** — dilim tasarımında gereksizleşiyor |
| **Tarih** | 2026-12-30 |
| **Kategori** | I → *(kaldırıldı)* |

**Niçin gereksizleşiyor.** Pencerenin iki gerekçesi vardı ve ikisi de düşüyor: (i) *veri
kalitesi* — zaten ayrı bir kapı (`secenek_b_bireysel`) bunu yapıyordu, yani fazlalıktı;
(ii) *özerklik* — yeni tasarımda beyan **hiçbir koşulda sessizce ezilmiyor**, dolayısıyla
korunacak bir şey kalmıyor. Ayrıca 14 gün, veri koşulunun **zaman cinsinden vekiliydi**: her
gün giren öğrenci 14 günde 14 gözlem, haftada bir giren 2 biriktiriyordu; pencere ikisine aynı
davranıyordu.

**Durum: tasarım önerisinin parçası, henüz uygulanmadı.** Bkz. `reports/zamanlama-dilim-plani.md` §2.4.

---

## 9. `KISISEL_GUN_SAYISI` = **4** *(önceki değer: {normal 3 · vize 4 · final 4})*

| | |
|---|---|
| **Yer** | `python/mesaj_zamanlamasi_gun_hibrit.py:185`, kullanım `:246` (`model_kur_ve_tahmin_et_gun_hibrit`) |
| **Karar** | **Faz ayrımı kaldırılıyor, tek değer 4.** Normal hafta 3 → 4; sınav fazlarının 4'ü doğrulandı. |
| **Tarih** | 2027-01-01 |
| **Kategori** | **I → A** *(üretici betik + veri kümesi; kategori ancak sabit güncellendiğinde A olur — bkz. "Durum")* |
| **Üretici** | `python/gerekce/kisisel_gun_sayisi.py` (TABLO 1–4) · çıktı `python/gerekce/raporlar/kisisel_gun_sayisi_2024_2_p14.{csv,md}` |

**DURUM — SABİT HENÜZ DEĞİŞTİRİLMEDİ.** Üretimde hâlâ `{normal_hafta: 3, ara_sinav_oncesi: 4,
final_oncesi: 4}` duruyor; değişiklik 53 bin satırlık yeniden koşum ve yeni `hesap_surumu`
gerektirdiği için onay bekliyor (`TODO.md` Z24). §10 kural 1 gereği kategori, **sabit
güncellenene kadar** `normal_hafta` için **I** olarak okunmalıdır: ölçümün bir sayının yanında
durması, o sayının ölçümden geldiği anlamına gelmez.

**Ne yapar.** Gün modeli her öğrenci-faz için yedi günlük sıralı bir liste yazar
(`TOPLAM_GUN_SAYISI = 7`). Bu sabit, listenin kaç **sırasının** öğrencinin kendi erişim
geçmişinden doldurulacağını belirler; kalan sıralar her zaman popülasyon sıralamasından
tamamlanır. Öğrencinin fiilen aldığı günler listenin yalnızca ilk `weekly_hours_available`
tanesidir (`MessageDispatchScheduler.php:222`, `array_slice`), dolayısıyla sabit **ancak dozu
kendisinden büyük olan öğrenciler için bağlayıcıdır**.

**Hangi iddiayı taşır.** JITAI çerçevesinde **alıcılık** (receptivity) bileşeni — müdahalenin
alınabileceği anın kestirimi (Nahum-Shani ve ark., 2018). Kuramsal çözümlemenin 4.2. alt
bölümü zamanlama katmanını doğrudan bu bileşene bağlar. Sabit, "gün ekseninde kişiselleştirme
yapılmaktadır" önermesinin **niceliğidir**: dört ise listenin %57'si bireyseldir, sıfır ise
kişiselleştirme yoktur.

**Önceki gerekçenin izi DÖNGÜSELDİ.** Kod ve `method.md` §2.4, değerin *"ampirik
alt-örnekleme ile türetildiği"* ve üreticisinin `kalibrasyon/gun_esik.py` olduğunu söylüyordu.
O betik değeri **girdi olarak okur** (`FAZ_TOP_N = gun_mod.KISISEL_GUN_SAYISI`, `gun_esik.py:85`)
ve `top_n`'i hiç taramaz; yani 3/4 varsayımı altında *başka* bir sabiti üretir. Elde bulunan tek
ampirik olgu `top_n = 7`'nin başarısız olmasıydı — bu **7'yi eler, 3/4'ü seçmez.**

### Ölçüm

`gerekce/kisisel_gun_sayisi.py`, 2024/2 dönemi, üretim semantiği birebir (`mat_sin_birlestir()`
ile materyal + sınav olayı, sınav günleri hariç = `hesap_surumu` 3). Sınav öncesi pencere
**14 gün** alınmıştır (bkz. aşağıdaki not). Yöntem **iki boyutlu ampirik alt-örnekleme**:
veri-zengin öğrencinin (≥ 30 gözlem) tüm verisinden çıkan en sık N gün "gerçek" sıralama kabul
edilir; her (N, n) çifti için gözlemlerinden yerine koymadan n tanesi çekilir (60 yineleme,
tohum 20270101) ve örtüşme `|kesişim| / N` olarak ölçülür.

**Ölçüt, N'e özgü popülasyon taban çizgisidir** — sabit bir hedef oran DEĞİL. Örtüşme N'ye
bölündüğü için N büyüdükçe mekanik olarak kolaylaşır ve taban da yükselir; normal haftada
N = 2'de %38,8 iken N = 6'da %68,7'dir. Sabit bir eşik (örn. τ = 0,70) farklı N değerlerini
karşılaştırılamaz kılar. `top_n = 7`'nin eskiden "başarısız" görünmesinin gerçek nedeni de
budur: bireysel örtüşme düşük olduğu için değil, **tabanın da yükselmesiyle aradaki açığın
kapanması** nedeniyle.

Üretimdeki gözlem eşiğinde (`GUN_MIN_FAZ_GOZLEM_ESIGI` = 10) tabanı geçen en büyük N:

| Faz | üretimdeki değer | tabanı geçen N | **N\*** | sonuç |
|---|---|---|---|---|
| `normal_hafta` | 3 | 2, 3, 4 | **4** | üretim **temkinli** — bir sıra daha kişiselleştirilebilir |
| `ara_sinav_oncesi` | 4 | 2, 3, 4 | **4** | **doğrulandı** |
| `final_oncesi` | 4 | 2, 3, 4 | **4** | **doğrulandı** |

**Faz ayrımı bu eşikte desteklenmemektedir**: N\* üç fazda da aynıdır.

### (N, n) çifti bağımsız seçilemez

N = 5, n = 10'da üç fazda da tabanı geçemez. Geçtiği en küçük n **faza göre değişir**:

| Faz | N = 5 için gereken asgari gözlem |
|---|---|
| `ara_sinav_oncesi` | 12 |
| `final_oncesi` | 12 |
| `normal_hafta` | 20 |

Bu, faz ayrımı hakkındaki sonucu niteler: ayrım **üretim eşiğinde gereksiz, bir basamak
yukarıda gerekçelidir** ve yönü üretimdekiyle aynıdır (sınav fazları daha yüksek). Dolayısıyla
özgün gerekçe — *"sınav öncesi pencerede etkinlik daha dar bir gün kümesine toplanır"* —
**yanlış değil, yanlış eşikte uygulanmıştır.** İki sabit birlikte seçilmelidir.

### Tezde yazılması önerilen

> Teze yazılacak paragraflar **elle yazılmamakta**, betik koşulduğunda ölçtüğü sayılardan
> üretilmektedir: `python/gerekce/raporlar/kisisel_gun_sayisi_2024_2_p14.md`. Metin, betik
> yeniden koşulduğunda kendiliğinden güncellenir; bu dosyadaki özet ile o dosya arasında fark
> çıkarsa **betiğin çıktısı esastır.**

**Sınırlılıklar.**
1. Bulgular tek bir döneme (2024/2) ve iki sınav tarihine dayanmaktadır.
2. "Gerçek" sıralama öğrencinin kendi verisinin tamamından türetildiğinden ölçüm **kendi
   kaynağını kestirmekte** ve bireysel tarafa yapısal üstünlük sağlamaktadır; bu, ölçülen sınırı
   olduğundan **geniş** gösterme yönünde bir yanlılıktır (`dilim_kayma.py`'deki aynı yanlılık).
3. Ölçüm, sınav öncesi pencereyi **14 gün** varsayar. Bu değerin kendi gerekçesi ayrı bir
   ölçümdedir (`gerekce/sinav_oncesi_pencere.py`) ve **o ölçümün dayanağı asimetriktir**: on
   dört günün kanıtı esas olarak ara sınavdan gelmekte, final öncesinde ikinci haftanın artışı
   arka plan eğiliminden ayırt edilememektedir. Pencere 7 güne çekilirse bu maddenin tamamı
   yeniden koşulmalıdır.
4. Sabitin pratik erişimi doz beyanına bağlıdır: dozu N'den küçük olan öğrenci için değerin
   büyütülmesi hiçbir şey değiştirmez.

**Kaynak.** Nahum-Shani, I., Smith, S. N., Spring, B. J., Collins, L. M., Witkiewitz, K.,
Tewari, A. ve Murphy, S. A. (2018). Just-in-time adaptive interventions (JITAIs) in mobile
health: Key components and design principles for ongoing health behavior support.
*Annals of Behavioral Medicine, 52*(6), 446–462.

---

## 10. `VARSAYILAN_SAAT` = 12:00 *(önceki değer: 10:00)*

| | |
|---|---|
| **Yer** | `src/Service/MessageDispatchScheduler.php:43` |
| **Karar** | **10:00 → 12:00.** Silinmiyor, **yeniden türetiliyor** |
| **Tarih** | 2026-12-30 |
| **Kategori** | **I → A** |

**Önceki hâli gerekçesizdi.** Docblock yalnızca *"gün içi, makul bir an"* diyordu;
`method.md` §7.7 bunu *"bu bir gerekçe değil"* diye işaretlemişti. Ayrıca **hiçbir öğrenciye
ulaşmıyordu**: üç fazın üçünde de gözlenen saat 53.431 öğrencinin tamamında doluydu, çünkü
Python hattı veri yetersizse popülasyon değerini yazıyordu.

**Yeni değer ölçülmüş.** Dönem geneli havuzlanmış (gün, dilim) birimleri, sınav günleri hariç:

| Dilim | Birim | Pay |
|---|---|---|
| **Öğleden sonra (12:00)** | 212.237 | **%31,0** |
| Akşam (17:00) | 186.798 | %27,2 |
| Gece (22:00) | 168.030 | %24,5 |
| Sabah (09:00) | 118.654 | %17,3 |

**Kararlılığı 51 kesitte sınandı ve hiç değişmedi:** 20 haftalık kümülatif + 3 faz toplamı +
28 faz-içi günlük. En kırılgan nokta 1. hafta (Öğle %32,9'a karşı Gece %32,3 — 0,6 puan);
2. haftadan itibaren fark açılıyor ve kapanmıyor.

**Rolü değişti.** Artık "hiç ulaşılmayan güvenlik valfi" değil, dilim zincirinin **terminal
düğümü**: beyanı, bu dönem verisi ve geçen yıl kaydı olmayan öğrenci bunu alır. Dönem boyunca
hiç erişimi olmayan öğrenci sayısı **3.991 (%7,5)**.

**Dönem başına bir kez hesaplanır, gecelik değil** — önceki tamamlanmış dönemin havuz modundan.
Gecelik hesap dönem başında oynak olurdu (1. hafta 0,6 puan) ve öğrencinin davranışı değişmediği
hâlde saatini kaydırırdı.

### Tezde yazılması önerilen

> Beyanı bulunmayan ve davranış verisi henüz oluşmamış öğrenciler için varsayılan gönderim
> saati, bir önceki tamamlanmış döneme ait erişim kayıtlarının havuzlanmasıyla belirlenmiştir.
> 2025 Bahar döneminde öğrenci-gün-dilim birimlerinin %31,0'ı öğleden sonra dilimine (12:00–17:00)
> düşmekte, bu dilim diğer üçünün hepsinden önde gelmektedir. Değer dönem boyunca sabit tutulmakta
> ve her dönem başında, en son tamamlanmış dönemin verisiyle yeniden hesaplanmaktadır.

**Sınırlılıklar.** (i) Mod zayıftır — %31,0, dört dilimin en büyüğü ama ezici değil; (ii) değer
kurum geneli havuzdan gelir, pilot ise 3. sınıf YBS — `method.md` §3.4'ün popülasyon uyuşmazlığı
buraya da geçer; (iii) sınıf düzeyine özgü bir popülasyon dilimi hesaplanamaz (`sinif` 53.431
satırın yalnızca 100'ünde dolu).

**Durum: tasarım önerisinin parçası, henüz uygulanmadı.**

---

## 11. `GUNLUK_UST_SINIR` = 10

| | |
|---|---|
| **Yer** | `src/Service/MessageFrequencyPolicy.php:50`, kullanım `:68` (`gunlukSiklikUygunMu()`) |
| **Karar** | **Muhakeme yeter.** Değer korunuyor, gerekçesi yazılıyor; tezde "kalibre edilmemiştir" diye raporlanacak. |
| **Tarih** | 2027-01-01 |
| **Kategori** | **I → H** |

**Ne yapar.** Bir öğrenciye **oturum-gün** başına gidebilecek toplam mesaj sayısı — gelen + giden,
her iki yön sayılır. Sınıra ulaşıldığında açık bir akış varsa nazik bir kapanış metni gönderilir
(`EngagementFlowMessages::gunlukMesajSiniriKapanis()`, 2026-10-18 kararı); akış kapalıysa hiç
gönderilmez (2026-10-30 kararı).

**BİRİM İKİ SINIRLA BİRDEN SIFIRLANIR** — bu, belgelerin hiçbirinde tam olarak yazılı değildi ve
2027-01-01'de koddan çıkarıldı:

- `StudentProfile::gunlukMesajSayisi()` gün değişince **0 döndürür** (`daily_message_at` tarih
  karşılaştırması, gece yarısı ayrı bir sıfırlama işi yok) → **günlük** sıfırlama;
- `StudentProfile::oturumuBaslat()` her proaktif gönderimde sayacı **1'e çeker** → **oturumluk**
  sıfırlama.

Yani etkin sınır "oturum-gün başına 10"; hangi sınır önce gelirse. Sabitin docblock'u yalnızca
GÜNÜ, `KARARLAR.md`'nin 2026-10-28 kaydı yalnızca OTURUMU söylüyordu — **ikisi de yarım
doğruydu.** Docblock 2027-01-01'de düzeltildi.

**Hangi iddiayı taşır.** "Sistem öğrenciyi aşırı diyaloğa sürüklemez" iddiasının **tek sayısal
güvencesi**; dürtme literatüründeki *ucuz kaçınma* ölçütünün karşılığı. Dekoratif değildir:
sınıra ulaşıldığında gönderilecek metin yazılmış ve iki kez revize edilmiştir.

### Karar gerekçesi

Sınır **kaldırılamaz** — reaktif akışın uzunluğunu sınırlayan başka bir mekanizma yok. Değerin
kendisi için izlenebilir bir türetme de **yok**: docblock yalnızca sabitin webhook'tan politika
sınıfına taşınma hikâyesini anlatıyor (2026-10-28), 10'u değil. Bu yüzden dürüst sınıflandırma
**H**'dir: değer muhakemeye dayanıyor ve tezde öyle raporlanacak.

### Destekleyici gözlem — TÜRETME DEĞİLDİR

`method.md` §10 kural 1 gereği açıkça ayrılmalı: aşağıdaki gözlem kararı **desteklemektedir,
üretmemektedir**. Üretici betik yoktur; sayılar `oturum_mesaji` tablosundan doğrudan sorgulanmıştır.

Oturum-gün başına mesaj dağılımı (23 oturum-gün, **tek öğrenci**, test verisi): 1 → 5 kez ·
2 → 1 · 3 → 6 · 5 → 4 · 6 → 3 · 7 → 1 · 9 → 2 · **10 → 1**. **En uzun oturum-gün tam 10**;
aşan yok, yani uygulama çalışıyor.

Sınıra değen oturum **kesilmedi, kendi kapanışıyla bitti** (M1 açılışı → "Zamanım yok" → üç
seçenek → "Haftada 1 kısa oturum" → saat sorusu → "Sabah" → kapanış). Ayrıştırması:

| | Mesaj |
|---|---|
| Temiz akış (hatasız yol) | 7 |
| Öğrencinin erken/yanlış yanıtları + "butonlardan birini seçin" hatırlatması | +3 |
| **Toplam** | **10** |

Yani sınır, en uzun meşru akışın üzerine **tam üç hatalı adım** payı bırakıyor.

**BU GÖZLEM ÖNCEKİ TEŞHİSİ ÇÜRÜTTÜ.** `method.md` §7.5, *"haftalık tavan 1 + Günlük Kontrol
7/hafta → normal akışta günde 10 mesaja erişmek pratikte imkânsız, muhtemelen güvenlik valfi"*
diyordu. Akıl yürütme yanlıştı: sayaç proaktif mesajları değil, oturum içindeki **iki yönlü
diyaloğu** sayıyor. Sınır erişilebilir ve fiilen erişildi — **güvenlik valfi değil, dar bir
tavan.**

### Tezde yazılması önerilen

> Bir öğrenciyle aynı oturum ve gün içinde karşılıklı olarak en çok on ileti teatisi
> yapılmaktadır; sınıra ulaşıldığında açık bir yönlendirme akışı varsa kapanış iletisiyle
> sonlandırılmakta, yoksa sistem sessiz kalmaktadır. Bu sınır **kalibre edilmemiştir**: en uzun
> yönlendirme akışının yedi ileti sürdüğü ve sınırın bunun üzerine üç hatalı adım payı bıraktığı
> gözlenmiş, ancak değer bir ölçümden türetilmemiştir. Sınırın işlevi, dürtme yaklaşımının
> gerektirdiği düşük maliyetli kaçınma ilkesi uyarınca etkileşimin öğrenci açısından
> yük oluşturmasını engellemektir.

**Sınırlılıklar.**
1. Gözlem **tek öğrencinin** 23 oturum-gününe dayanmaktadır (test verisi); "akışların yüzde kaçı
   kesiliyor" sorusuna cevap vermez. Pilot verisiyle yinelenmelidir.
2. Pay dardır: en uzun meşru akış sınırın yedi altısındadır ve gözlenen tek uzun akış tam sınıra
   değmiştir. Bir hatalı adım daha olsaydı akış **kapanış iletisini göremeden** kesilecekti;
   pilotta kesilme görülürse sınır yükseltilmelidir.
3. Alan adı (`daily_message_count`) ve sabit adı (`GUNLUK_UST_SINIR`) birimi eksik anlatıyor
   (oturum sıfırlamasını söylemiyor). Yeniden adlandırma migration gerektirdiği için
   **yapılmadı**; docblock'lara yazıldı.

---

## 12. `PASIF_ESIGI_GUN` = 14

| | |
|---|---|
| **Yer** | `src/Command/EvaluateDailyTriggersCommand.php:115`, kullanım `:974` (`belirleDurum()`) |
| **Karar** | **Muhakeme yeter.** Değer korunuyor; tezde "kalibre edilmemiştir" diye raporlanacak. |
| **Tarih** | 2027-01-01 |
| **Kategori** | **I → H** |

**Ne yapar.** `current_state` durum makinesinde, son erişimden ≥ 14 gün geçen öğrenciyi `PASİF`
olarak etiketler. Üretici değil, **etiketleyicidir**: hiçbir mesaj, kapı ya da zamanlama
üretmez.

**Nereden geldi.** **İz yok** — kod yorumu yalnızca ne yaptığını söylüyor, `KARARLAR.md`'de kayıt
yok. (14'ün T2 eşiğinin iki katı olması akla yakın bir açıklama ama hiçbir yerde böyle beyan
edilmemiş; bu yüzden türetme sayılmaz.)

### Davranışa etkisi ÖLÇÜLDÜ: bugün yok

`current_state`'i okuyan tek davranışsal yer M1'in yeniden sorulma kapısıdır
(`StudentProfileRepository::findStudentIdsWithValidBarrierType()`, `:58`):

```sql
WHERE last_barrier_type IS NOT NULL AND current_state != 'AKTİF'
```

Kapı yalnızca "AKTİF mi, değil mi" diye sorar. Durum makinesinde `PASİF` dalı şu sırayla gelir:

```php
if ($gecenGun >= 14)  return Pasif;                    // != AKTİF
return match ($trigger) { T2, T3 => Yavaslayan, ... };  // != AKTİF
```

`gecenGun ≥ 14` olan her öğrencide **T2 zaten tetiklenmiştir** (T2 eşiği 7, her iki fazda da),
yani eşik olmasaydı etiket `Yavaslayan` olurdu. **İkisi de `!= AKTİF`** — dolayısıyla eşik o
kapıyı değiştiremez.

Ölçüm hattında da kullanılmıyor: `make olcum` ve `python/olcum_raporu.py` `current_state`'e hiç
bakmıyor; `PASİF` hiçbir raporda geçmiyor.

`gecenGun`'ün kendisi saklanmaz, her koşumda türetilir:
`ogrenci_erisim_ozeti.son_erisim_tarihi` → `$today->diff($sonErisim)->days`
(`DailyTriggerEvaluator.php:381-382`). `diff()->days` **tam 24 saatlik blok** sayar, yani eşik
son erişimin SAATİNE göre yarım gün kayabilir — sessizlik tabanında 2026-12-28'de düzeltilen
tuzağın aynısı, burada düzeltilmemiş (etkisi yok olduğu için kabul edildi).

### Karar gerekçesi

Kategori **J** (teknik, sonuca etkisiz) da savunulabilirdi ve ilk önerilen oydu; kullanıcı daha
temkinli olan **H**'yi seçti. Gerekçe: kalibre edilmemiş bir sabiti **beyan etmek** hiçbir zaman
yanlış olmaz, atlamak ise gizleme izlenimi verebilir. Ayrıca tezde `PASİF` kademesinden söz
edilirse *"bu durumu nasıl tanımladınız"* sorusu gelir; tek cümlelik beyan onu baştan karşılar.

### Tezde yazılması önerilen

> Sistem her öğrenci için günlük olarak yeniden hesaplanan bir durum etiketi tutmakta, son
> erişiminden bu yana on dört gün geçen öğrenciyi **pasif** olarak işaretlemektedir. Bu eşik
> **kalibre edilmemiştir** ve bir müdahale kararı üretmemektedir: etiket yalnızca engel
> teşhisi akışının yeniden sorulup sorulmayacağını belirleyen "etkin değil" koşulunu
> beslemekte, o koşul ise pasif ile yavaşlayan durumlarını ayırt etmemektedir.

**Sınırlılıklar.**
1. Değerin izlenebilir bir türetmesi yoktur.
2. **Bu madde, `current_state` analizde SONUÇ DEĞİŞKENİ olarak kullanılırsa YENİDEN AÇILMALIDIR.**
   Araştırma deseninin sonuç değişkeni etkileşimdir ve "pasifleşme oranı düştü mü" doğal bir ölçü
   olurdu; o durumda 14, bir müdahale parametresi değil bir **ölçüm tanımı** hâline gelir ve
   gerekçelendirilmesi zorunlu olur.
3. `diff()->days` takvim gününe normalize edilmediği için eşik, son erişimin saatine göre yarım
   gün kayar. Bugün sonuca etkisi olmadığı için düzeltilmedi; madde 2'nin koşulu gerçekleşirse
   bu da düzeltilmelidir.

---

## 13. `MIN_GOZLEM_ESIGI` = 4

| | |
|---|---|
| **Yer** | `python/mesaj_zamanlamasi_pipeline-v2.py:138`, kullanım `mesaj_zamanlamasi_gun_hibrit.py:293` |
| **Karar** | **Muhakeme yeter.** Değer korunuyor; çıktıya duyarsızlığı ÖLÇÜLDÜ ve beyan edilecek. |
| **Tarih** | 2027-01-01 |
| **Kategori** | **I → H** |

**Ne yapar.** Tek işlevi var: gün modelinin **popülasyon yedek havuzunu** kurmak
(`counts_toplam >= min_gozlem`). Havuzdaki öğrencilerin verisinden popülasyonun top-7 gün
sıralaması çıkar; o sıralama bireysel günü olmayan öğrencilerin listesinin tamamını ve
**herkesin** `KISISEL_GUN_SAYISI`'nın ötesindeki sıralarını doldurur.

**Nereden geldi.** **İz yok** — tek satırlık yorum, türetme yok.

### Çıktıya duyarsız — ÖLÇÜLDÜ

Eşik 1'den 10'a tarandı (2024/2, üretim semantiği: materyal + sınav olayı, sınav günleri hariç):

| Eşik | Havuzdaki öğrenci | Popülasyon top-7 sıralaması |
|---|---|---|
| 1 | 47.038 | Pazartesi · Salı · Perşembe · Çarşamba · Cuma · Cumartesi · Pazar |
| 3 | 40.935 | aynı |
| **4** | **39.252** | aynı |
| 5 | 37.908 | aynı |
| 10 | 33.192 | aynı |

**Üç fazda da, sekiz eşik değerinin hepsinde sıralama birebir aynı.** Havuz büyüklüğü eşik başına
~1.300–1.700 öğrenci (%3–4) oynuyor ama çıktı hiç oynamıyor; 47 binden 33 bine inmek bile günlerin
sırasını değiştirmiyor.

**§7.12'NİN GEREKÇESİ YANLIŞTI, SONUCU DOĞRUYDU.** Orada *"eşik 3 ya da 5 olsaydı havuz büyüklüğü
pratikte aynı kalırdı"* yazıyordu — havuz büyüklüğü **aynı kalmıyor**; değişmeyen şey sıralama.
Doğru sonuca yanlış yoldan varılmıştı.

### İKİZ SABİT ORTADAN KALKTI — bu maddenin asıl endişesi buydu

§7.12 ve §4.1, sabitin `MIN_FAZ_GOZLEM_ESIGI` ile **aynı değerde** olması nedeniyle *"kolayca onun
BLUP türetmesine yazılabilir"* diye uyarıyordu. O ikiz **2026-12-30'da üretimden çıktı** (sürekli
saat kestirimi bırakıldı) ve çalışan hiçbir kodda geçmiyor. 2027-01-01'de kavram karmaşası
giderildi (kullanıcı kararı: *"hiç kullanılmıyor ise her yerden silelim"*):

- `method.md` §1 envanterinde **canlı bir sabit gibi** duruyordu (`:242`, kategori B) → üstü
  çizildi, "üretimde değil" notu kondu;
- §8'in kategori **B sayımı 2 → 1** (yalnızca MDE kaldı);
- §4.1 başlığı "tarihsel kayıt" olarak işaretlendi; §3 taşınabilirlik satırı da;
- kod yorumlarında (`gun_hibrit.py` ×2, `kalibrasyon/dilim_esigi.py`, `src/Enum/GozlemYontemi.php`)
  artık "EMEKLİ" olduğu yazılı.

**§4.1'in TÜRETMESİ SİLİNMEDİ** — hâlâ yük taşıyor: `gun_esik.py` ve `dilim_esigi.py`, λ formülünü
**bilerek ödünç almadıklarını** o bölüme atıfla beyan ediyor (§4.3, 2. uyarı), ve emekli saat
modeli tezde yöntem karşılaştırması için duruyor. Gerekçe silinseydi o iki beyan dayanaksız
kalırdı.

### Tezde yazılması önerilen

> Popülasyon yedeği, dönem boyunca en az dört erişim kaydı bulunan öğrencilerden oluşturulmaktadır.
> Bu eşik **kalibre edilmemiştir**; buna karşılık çıktıya duyarsızlığı ölçülmüştür: eşik birden ona
> kadar değiştirildiğinde havuzun büyüklüğü 47.038'den 33.192'ye inmekte, ancak üç fazın üçünde de
> elde edilen gün sıralaması **değişmemektedir**. Eşik bu nedenle kestirimin kendisini değil
> yalnızca havuzun tanımını etkilemektedir.

**Sınırlılıklar.**
1. Duyarsızlık **taşınabilir bir bulgu değildir.** 53 bin kişilik kurumsal havuza özgü olabilir;
   pilot kohortu küçükse (≈200 gönüllü) havuz eşiği sıralamayı pekâlâ oynatabilir. Pilot verisiyle
   yinelenmelidir.
2. Ölçümün üretici betiği **yoktur** — sayılar doğrudan sorgulanmıştır. Tezde bu tablo geçecekse
   `gerekce/` altına taşınmalıdır (§10 kural 1: gözlem kararı destekler, üretmez).
3. Sabit **silinmedi.** Kullanıcının *"hiç kullanılmıyor ise sil"* koşulu bu sabit için
   sağlanmıyor: havuzu o kuruyor. Silinseydi havuz tanımı fiilen "≥ 1 olay"a (47.038 öğrenci)
   dönerdi — bu veride çıktı değişmezdi ama **bir davranış değişikliği** olurdu ve pilot
   popülasyonunda sonucu bilinmiyor.

---

## 15. `r` = 0,65 — eşleştirme korelasyonu

| | |
|---|---|
| **Yer** | `python/gerekce/saptanabilir_etki.py:69` (`R_DUYARLILIK`), varsayılan `--r` |
| **Karar** | **Muhakeme yeter** — ve tezde **nokta değil BANT** raporlanacak. |
| **Tarih** | 2027-01-01 |
| **Kategori** | **H** (zaten etiketliydi; betik "bir VARSAYIMDIR" diyor) |

**Ne yapar.** Aynı öğrencilerin iki ardışık **aynı mevsim** dönemindeki aktif gün oranları
arasındaki korelasyon. Güç hesabına tek bir yerden giriyor:
`did_etkisi(d, r) = d / √(2·(1−r))` — yani **eşleştirmenin kazancı yalnızca r üzerinden**
modelleniyor.

**Nereden geldi.** "Ek A varsayımı". Bu, izi kaybolmuş bir sabit DEĞİL: betik açıkça
*"varsayılan r = 0,65 bir VARSAYIMDIR"* diye etiketliyor. Kategori H'nin tanımı da budur.

### Müdahaleye etkisi YOK — doğrulandı

`r` ve `did_etkisi()` yalnızca bu betikte geçiyor; **hiçbir üretim kodu okumuyor** (ne PHP, ne
cron'daki üç betik, ne kuyruk, ne tetikleyiciler). Kime, ne zaman, hangi metnin gideceği bu
değerden bağımsız. Betik hiç koşulmasa sistem aynı çalışır. Bu madde **değerlendirme**
bölümünün sınırlılığıdır, müdahale tasarımının değil.

### İki iddia ayrılmalı

| İddia | r'ye bağlı mı |
|---|---|
| Randomizasyon yerine eşlenmiş kohort seçimi | **Hayır** — sıralama her r'de aynı |
| "60 gönüllüyle d = 0,35 saptanır" | **Evet, tamamen** |
| Bulunan etkinin doğruluğu | **Hayır** — r güce etki eder, **yanlılığa etmez** |

60 gönüllü, 1:3 eşleşme:

| r | MDE (d) |
|---|---|
| 0,50 | 0,42 |
| **0,65** | **0,35** |
| 0,80 | 0,26 |

**Somut risk:** gerçek r 0,50 ise 60 gönüllüyle ancak 0,42 görülebilir; 0,35'lik gerçek bir etki
varsa **kaçırılır ve "etki yok" denir.** Bu ampirik bir hata değil, bir **güç eksikliğidir** — ve
sonradan anlaşılır.

### Karar gerekçesi

Nokta tahmine bağlanmaya gerek yok: betik zaten bir duyarlılık bandı (0,50 / 0,65 / 0,80)
üretiyor. Bant raporlamak, varsayımı bir zayıflık olmaktan çıkarıp **beyan edilmiş bir duyarlılık
analizine** çeviriyor — üstelik tasarım sıralaması zaten r'den bağımsız olduğu için asıl iddia hiç
zedelenmiyor.

### Tezde yazılması önerilen

> Metin **elle yazılmıyor**, betik koşulduğunda ölçtüğü sayılardan üretiliyor:
> `python/gerekce/raporlar/saptanabilir_etki.md` (dört paragraf). Bu dosyadaki özetle o dosya
> arasında fark çıkarsa **betiğin çıktısı esastır.**

**Sınırlılıklar.**
1. r hesaplanabilmek için **iki ön-dönem** gerektiriyor; veritabanında **bir** tane var
   (Şubat–Haziran 2025 = `yil=2024, donem=2`). İkincisi kurumdan istenecek.
2. **DÖNEM ETİKETLEME TUZAĞI:** `yil` akademik yılın **başlangıç** yılıdır. Yeni dönem
   `(2025, 2)` olarak yüklenmelidir; aksi hâlde "aynı mevsim dönemi" eşleştirmesi **sessizce
   yanlış** çalışır.
3. Hesap normal yaklaşım kullanıyor ve dağılımın çarpık olduğu betikte beyan edilmiş; MDE bir
   **büyüklük mertebesi** olarak okunmalıdır.

---

## 16. `T1_MIN_DAYS_SINCE_TERM_START` = 7

| | |
|---|---|
| **Yer** | `src/Service/DailyTriggerEvaluator.php:59`, kullanım `:333`/`:395` |
| **Karar** | **Değer ve kategori DEĞİŞMİYOR.** Yalnızca yazılı gerekçedeki yanlış iddia düzeltiliyor. |
| **Tarih** | 2027-01-01 |
| **Kategori** | **D** (yapısal hizalama — `method.md` §8'de zaten D'ydi ama karar oturumundan geçmemişti) |

**Ne yapar.** T1 ("hiç erişim yok") ancak dönem başından ≥ 7 gün geçtikten sonra tetiklenebilir.

**Gerekçe (doğru hâli).** Öğrenciye ilk temastan önce bir hafta tanınır; eşik **T2'nin ufkuyla
hizalanarak** "bir hafta hiç girmemek" tek bir eşikle tanımlanmış olur. Bu bir hizalama
argümanıdır — D sınıfının zayıf ucu, ama beyan edilmiş ve tutarlı.

### Çürütülen iddia

§5.4 önceden *"dönem başında herkese T1 gitmesin diye bir bekleme"* diyordu. Ölçüm (2024/2,
53.431 kayıtlı öğrenci) bunu çürüttü:

| Dönem günü | Hiç erişimi yok | T1'in varyantı |
|---|---|---|
| 7 ← eşik | **%99,3** (53.056) | 1 — davet |
| 14 | %98,9 | 2 — davet |
| 21 | %98,8 | 3 — *"niçin başlayamadın?"* |
| **28** | **%77,2** (41.263) | 3 (yapışkan) |
| 42 | %63,0 | 3 |

7. günde T1 fiilen **herkese** gidiyor; eşik kitlesel gönderimi engellemiyor, bir hafta
erteliyor.

### Ara yol: eşik ayırt etmiyor, MERDİVEN ayırt ediyor

Doğru çerçeve şu: **eşik ayırt edici değildir ve olması da amaçlanmaz.** T1 tek seferlik bir
uyarı değil, haftalık tavan 1 altında işleyen **üç basamaklı bir tırmanma merdivenidir** — 2.
hafta davet, 3. hafta davet, **4. hafta engel sorusu** (`T1Secenek3`) ve orada yapışkan kalır
(md. 17).

2. haftada mesajın herkese gitmesi kusur değil **işlev**: o noktada "henüz başlamadın" herkes
için doğrudur ve mesaj bir uyarı değil davettir. Metin de buna uygun — *"bu dönem dersleriniz
erişime açık, henüz başlanmamış"* — ve materyal gerçekten açıktır: 22 materyal tipi dönemin
**8. gününde** erişime açılmış, kayıtlar/kitap/Sorularla Öğrenelim ise dönem başından **önce**
(gün −7 ve −3).

### Gözlem — tasarım gerekçesi DEĞİL

Referans dönemde nüfus tam da **4. hafta sonunda** ayrışıyor (%98,8 → %77,2), yani merdivenin
engel sorusuna tırmandığı hafta. Ama bu bir **denk gelmedir**: varyant sayısı (3) metin
tasarımından, haftalık tavan (1) doz kararından, ayrışmanın zamanı ise kurumun materyal/ders
takviminden geliyor. Tezde *"bu dönemde denk düştü"* diye yazılmalı, *"böyle tasarlandı"* diye
değil.

### Tezde yazılması önerilen

> T1 tetikleyicisi, dönem başlangıcından itibaren en az bir hafta geçmiş olan ve hiçbir erişim
> kaydı bulunmayan öğrencilere uygulanmaktadır. Bir haftalık bekleme, T2'nin gözlem ufkuyla
> hizalanarak "bir hafta hiç girmemek" ölçütünün tek bir eşikle tanımlanmasını sağlamaktadır.
> **Bu eşik ayırt edici değildir:** referans dönemde ikinci haftanın başında öğrencilerin
> %99,3'ünün henüz hiçbir erişimi bulunmamaktadır; dolayısıyla ileti bu aşamada bir uyarı değil,
> bir **başlangıç daveti** niteliğindedir. Ayırt etme işlevi, haftalık sıklık sınırı altında
> işleyen üç basamaklı ileti dizisinin üçüncü basamağında — engel nedenini soran ve o noktada
> sabitlenen iletide — gerçekleşmektedir.

**Sınırlılıklar.**
1. Eşik **ampirik olarak türetilmemiştir**; T2 ile hizalama gerekçesine dayanır.
2. Merdiven ile nüfusun ayrışma zamanının örtüşmesi **tasarlanmamıştır**; tek dönemin takvimine
   özgü bir denk gelmedir ve başka bir dönemde örtüşmeyebilir.
3. Ölçüm tek döneme (2024/2) dayanmaktadır.

---

## 17. `YAPISKAN_SON_VARYANT` — rotasyon T1'de başa dönmez

| | |
|---|---|
| **Yer** | `src/Service/TriggerMessageSelector.php:55`, kullanım `:164` |
| **Karar** | **Korunuyor.** Kategori H değil **E** — kalibre edilecek bir ölçek yok. |
| **Tarih** | 2027-01-01 (sabitin kendisi 2026-12-27) |
| **Kategori** | **E** (taksonomik zorunluluk) |

**BİR EŞİK DEĞİL, KÜME ÜYELİĞİ.** `[EngagementTrigger::T1->value => true]` — sayı almıyor, hangi
tetikleyicilerin son varyantta kalacağını tanımlıyor. Karar ikilidir: "başa dön" ya da "son
varyantta kal". Bu yüzden *"kalibre edilmemiştir"* ifadesi buraya **uymaz**.

### Niçin taksonomik zorunluluk

T1'in üç basamağı söz edimi bakımından aynı türden değil:

| # | Metin | Tür |
|---|---|---|
| 1 | *"dersleriniz erişime açık, henüz başlanmamış…"* | davet |
| 2 | *"İlk adım yalnızca göz atmaktır…"* | davetin yeniden ifadesi |
| 3 | *"**birkaç kez yazdık** ama henüz başlamamışsınız. Sizce en çok hangisi engel oluyor?"* | **tırmanma** |

Üçüncü ileti **geçmişe atıf yapıyor.** Rotasyon başa dönseydi sistem, engel nedenini sorduktan
sonraki hafta yine "başlamak ister misiniz?" derdi — bu, **metnin kendi iddiasıyla çelişir**:
geçmişi hatırladığını söyleyen sistem ertesi hafta hatırlamamış gibi davranır. Yapışkanlık bu
nedenle seçilmiş bir ayar değil, varyant 3'ün ne olduğundan çıkan sonuçtur.

**Küme üyeliği de türetilmiştir:** T2/T3/T4'ün varyantları tırmanma değil farklı ÇERÇEVELERDİR
(T4'te varyant 1 norm karşılaştırmalı, varyant 2 nötr), dolayısıyla onlarda başa dönmek
tutarsızlık yaratmaz ve kümeye girmezler.

### İki yanlış çerçeve düzeltildi

1. **`method.md` §7.13** bu maddeyi *"ölçülmemiş, alternatifi (başa dönmek) denenmedi"* diye
   listeliyordu. Alternatif denenmemiş değil, **denenebilir değil**: "başa dön" metinle çelişen
   bir davranış üretir, karşılaştırılacak bir işletim noktası bırakmaz. Madde §7.13'ten çıkarılıp
   **§5.6**'ya (yapısal/mantıksal zorunluluklar) taşındı; §8'in **E** sayımı 4 → 5 oldu.
2. Bu oturumda önce **H** önerilmişti ("kalibre edilmemiştir" diye raporlansın). Kullanıcının
   *"bu bir parametre mi, bir değer mi alıyor?"* sorusu çerçeveyi düzeltti: ortada ölçek yok.

### Madde 16 ile bağı

T1'in **ayırt etme işlevi buradan geliyor.** Eşik (7 gün) ayırt etmiyor — referans dönemde
7. günde öğrencilerin %99,3'ünün hiç erişimi yok. Ayırt eden, 4. haftada engel sorusuna tırmanıp
orada duran merdiven. Bu sabit kaldırılsa T1 sonsuz bir "başlamak ister misin?" döngüsüne döner.

### Yanıt vermeyen öğrenciyi etkilemez

Yapışkanlık yalnızca **yanıt veren** öğrenci için bağlar (docblock'un kendi senaryosu:
*"'Daha sonra'ya her hafta basan öğrenci… her basış küresel sessizlik sayacını sıfırladığı için
yayın kapanmaz"*). Hiç yanıt vermeyende küresel sessizlik (7 gün) yayını kapatır; o öğrenci
varyant 3'te takılı kalmaz, mesaj almamaya başlar. "Sürekli aynı soruyu soran sistem" riski bu
sabitten doğmuyor.

### Tezde yazılması önerilen

> Hiç erişim kaydı bulunmayan öğrenciye gönderilen ileti dizisi üç basamaklıdır ve üçüncü
> basamak, önceki iletilere açıkça atıf yaparak engelin nedenini sormaktadır. Dizi bu basamakta
> **sabitlenmekte**, başa dönmemektedir: üçüncü ileti geçmişe atıf yaptığından, ardından yeniden
> "başlamak ister misiniz?" sorulması iletinin kendi ifadesiyle çelişirdi. Bu nedenle sabitlenme
> bir ayar değil, ileti dizisinin kuruluşundan doğan bir zorunluluktur.

**Sınırlılıklar.**
1. İki kuralın (sabitlenme ↔ başa dönme) **karşılaştırmalı etkisi ölçülmemiştir** ve
   ölçülemez de — alternatif, metinle çelişen bir davranış üretir. Pilot sonrası yanıt oranı
   verisi yalnızca mevcut kuralın sonucunu gösterebilir.
2. Üç yerin (katalog buton seti · `WhatsAppTemplate::butonlar()` kolu · dispatcher'ın
   `T1_ENGEL_VARYANTI` sabiti) birlikte doğru kalması `tests/Service/T1RotasyonTest.php` ile
   korunuyor; sapma `php -l`'den kaçardı.

---

## 18. `YENIDEN_ETKINLESTIRME_KELIMESI` = "merhaba"

| | |
|---|---|
| **Yer** | `src/Controller/WhatsAppWebhookController.php:757`, yüklem `:795`, kapı `:369` |
| **Karar** | **Muhakeme yeter.** Sözcük korunuyor; gerekçe ve bedeli birlikte beyan edilecek. |
| **Tarih** | 2027-01-01 |
| **Kategori** | **H** |

**Ne yapar.** Susturulmuş öğrencinin mesajları kendi isteğiyle yeniden başlatmak için yazması
gereken sözcük. Eşleşme normalize edilerek yapılıyor (baştaki/sondaki boşluk ve noktalama atılır,
Türkçe "İ"/"I" tekilleştirilir, sonra küçük harfe çevrilir).

**NİÇİN TEK SÖZCÜK — yapısal.** Susturulmuş öğrenciye aktif bir şablon gitmediği için **basılacak
buton yoktur**; geri dönüşün tek yolu serbest metindir. Bu bir platform kısıtıdır (G'ye yakın);
**sözcüğün seçimi** ise muhakemeye dayanır (H). Sayı olmadığı için "kalibre edilmemiştir" ifadesi
uymaz — doğru ifade *"sözcük seçimi ölçüme dayanmamaktadır"*.

**Hangi iddiayı taşır.** *"Öğrenci istediği an dönebilir"* — dürtmenin **ucuz kaçınma** ölçütünün
simetriği: çıkış ucuzsa dönüş de ucuz olmalı. Çalışmanın etik çerçevesinin parçası.

### Sözcük öğrenciye AÇIKÇA söyleniyor

> *"Anlaşıldı, bundan sonra size mesaj göndermeyeceğiz. Fikriniz değişirse **"Merhaba" yazmanız
> yeterli**; mesajlar yeniden başlar."* (`EngagementFlowMessages.php:195-197`)

Bu iki yönlü bir sonuç doğuruyor ve **ikisi de tezde yazılmalı**:

**(i) Söz tutuluyor ve kod bunu titizlikle yapıyor.** `silence_until` ancak onay mesajı
**başarıyla gittikten sonra** temizleniyor (`wamid` kontrolü, `:1107`); mutlak sessizlik
bayrakları (`mesaj_cikisi_at`, `mesaj_cikisi_kaynagi`) da birlikte kalkıyor — *"yoksa
`silence_until` temizlenmiş ama muhafız açık kalır ve öğrenci bu onaydan sonra bir daha hiçbir
yanıt alamaz"*.

**(ii) Bedeli kazara etkinleştirme — ve BİR KEZ GERÇEKLEŞTİ.** "Merhaba" Türkçede en sıradan
selamlama; susturulmuş öğrenci başka bir sebeple yazdığında sessizlik kalkıyor. 2026-12-10'da
öğrenci 2572'de yaşandı.

### Tasarım gerilimi, bilinçli olarak tek tarafta

| | Düşük sürtünme ("merhaba") | Yüksek sürtünme ("DEVAM ET") |
|---|---|---|
| Söz tutulabilirliği | **yüksek** | düşük (öğrenci unutursa dönüş yolu fiilen kapanır) |
| Kazara tetiklenme | **var** (gerçekleşti) | yok |

Mevcut tasarım birinciyi seçiyor. Kapılar bu riski sınırlıyor: yeniden etkinleştirme yalnızca
**açık akış yokken** (`pendingFlowStep === null`) ve **sessizlik gerçekten aktifken** çalışıyor —
akış ortasında yazılan "merhaba" sessizliği kaldırmıyor.

### Tezde yazılması önerilen

> İletileri durduran öğrenciye, fikrini değiştirmesi hâlinde tek bir sözcük yazmasının yeterli
> olacağı açıkça bildirilmektedir. Sözcüğün gündelik bir selamlama olarak seçilmesi, **geri
> dönüşün çıkış kadar düşük maliyetli olmasını** sağlama amacını taşımaktadır; susturulmuş
> öğrenciye etkin bir ileti şablonu gönderilmediğinden, geri dönüşün tek yolu serbest metindir.
> **Bu tercih ölçüme dayanmamaktadır** ve bir bedeli bulunmaktadır: gündelik bir sözcük, başka
> bir amaçla yazıldığında da iletileri yeniden başlatmaktadır. Pilot öncesinde bu durum bir kez
> gözlenmiştir.

**Sınırlılıklar.**
1. Sözcük seçimi ölçüme dayanmamaktadır; alternatifi (yüksek sürtünmeli anahtar sözcük)
   karşılaştırmalı olarak denenmemiştir.
2. **Kazara etkinleştirme gerçekleşmiştir** (2026-12-10, öğrenci 2572).
3. **PİLOT ÖLÇÜM KALEMİ:** kaç yeniden etkinleştirmenin kazara olduğu ölçülebilir — öğrenci
   "merhaba" yazdıktan sonra akışa devam etti mi, yoksa bir daha hiç yanıt vermedi mi.
   `oturum_mesaji` ve sessizlik olay tablosu bunun için yeterli veriyi taşıyor.

---

## Y1. `SORMA_MIN_BIRIM` = 10 *(yeni sabit)*

| | |
|---|---|
| **Yer** | Henüz yok — `mesaj_zamanlamasi_hibrit.py`'ye eklenecek |
| **Karar** | **10**, yalnızca `normal_hafta`; sınav fazlarında sorma kapalı |
| **Tarih** | 2026-12-29 |
| **Kategori** | **C** (işletim noktası ölçülmüş) |

**Ne yapar.** Beyanı olan bir öğrencide gözlenen dilim beyandan farklıysa, öğrenciye *"zamanınızı
güncellemek ister misiniz?"* diye **bir kez** sorulur. Bu eşik, sorunun sorulabilmesi için
gözlemin ne kadar güvenilir olması gerektiğini belirler.

**Ölçüm** (`python/kalibrasyon/dilim_esigi.py`, 2024/2, 14 günlük sınav penceresi, sınav günleri
hariç): n birimlik alt-örneklemden çıkan modun, tam veriden çıkan modu tutturma oranı.

| n | normal_hafta | sınav fazları |
|---|---|---|
| 1 | %45,6 | %37 |
| 5 | %54,4 | %43 |
| **10** | **%61,4** | %48,6 |
| 20 | %68,6 | %55 |
| taban (popülasyon) | %36,5 | ~%35 |

**Seçim gerekçesi.** Eğri monotondur, dirsek yoktur — veri bir eşik dayatmaz. Bu nedenle
**beyan edilmiş bir isabet hedefi** kullanıldı: **%60**. `normal_hafta`'da n = 10'da aşılıyor.
Sınav fazlarında %60'a **hiçbir n'de** ulaşılmıyor (maks %55) — bu yüzden o fazlarda hiç
sorulmaz. Kararın istatistikten bağımsız bir desteği de var: öğrenciye sınavdan iki hafta önce
ayar sorusu sormak zaten kötü zamanlamadır.

**Sınırlılık.** Hedef (%60) beyan edilmiş bir ölçüttür, veriden çıkmaz. Ölçüm tek gerçek
dönemden gelir.

---

## Y2. `GECMIS_BIRAKMA_ESIGI` = 4 *(yeni sabit)*

| | |
|---|---|
| **Yer** | Henüz yok — `mesaj_zamanlamasi_hibrit.py`'ye eklenecek |
| **Karar** | **4** (3–5 aralığı), ve **koşullu**: yalnızca geçen yıl kaydı varsa uygulanır |
| **Tarih** | 2026-12-30 |
| **Kategori** | **C** |

**Ne yapar.** Beyanı olmayan öğrencide, bu dönemin verisi geçen yılın kestirimini **bırakacak**
kadar birikti mi? Birikmişse bu dönemin dilimi, birikmemişse geçen yılın dilimi kullanılır.
`Q_ORANI`'nın yerine geçer: harman (varyans oranı) yerine zincir (tek tam sayı).

**Ölçüm** (`python/kalibrasyon/dilim_kayma.py`). İki gerçek ardışık aynı-mevsim dönemi olmadığı
için **dönem-içi** kayma vekil olarak kullanıldı: öğrencinin `normal_hafta` birimleri ikiye
bölünüp birinci yarının dilimi ("geçen yıl" vekili) ile ikinci yarıdan çekilen n birimlik
örneklem ("bu dönem" vekili) aynı gerçeğe karşı yarıştırıldı.

| | MIN_YARI = 10 (4.238 öğr.) | MIN_YARI = 5 (7.686 öğr.) |
|---|---|---|
| ESKİ (birinci yarının dilimi) | %55,1 | %53,7 |
| POPÜLASYON | %37,3 | %36,7 |
| Şans düzeyi | %25,9 | %25,9 |
| **Eşik** | **5** | **3** |

**Üç yanlılık belirlendi:** (a) iki yarının arası ~2 ay, gerçekte ~12 ay → eşiği **büyük**
gösterir; (b) YENİ(n) kendi kaynağından örnekleniyor → **küçük** gösterir; (c) ölçüme yalnızca
en aktif %8 giriyor → **büyük** gösterir. Net yön belirsiz; değer **3–5 aralığında duyarsız**,
ortası (**4**) seçildi.

**Koşullu olması zorunlu.** Geçen yıl kaydı **yoksa** eşik uygulanmaz: tek gözlem bile
popülasyonu yener (%46,0 > %37,3). Koşulsuz bir eşik, geçmişi olmayan öğrenciyi 1–3 birimle
gereksiz yere popülasyona iterdi.

**Tutarlılık notu.** `Q_ORANI = 1/3`'ün ima ettiği `n₀_max = w/Q_ORANI ≈ 5` bu aralığın üst
ucundadır — yani o sabit bu ölçümle **tutarlıdır**, yalnızca biraz temkinli tarafta. Bu,
`Q_ORANI`'na hiç sahip olmadığı geriye dönük bir destek verir.

**Sınırlılıklar.** (i) Vekil ölçümdür, gerçek değer ancak Şubat–Haziran 2026 verisiyle
hesaplanabilir; (ii) eşik yalnızca geçen yıl kaydı olan öğrencilerde iş görür ve o kayıt veri
talebinin 1 numaralı kalemine bağlıdır — veri gelmezse parametre **işlevsiz** kalır.

---

## Y3. Faz bazlı kestirim kademesi — **korunuyor** *(yapısal karar, sabit değil)*

| | |
|---|---|
| **Yer** | `reports/zamanlama-dilim-plani.md` §2.3 zinciri, 1. kademe; üretimde `student_profile.observed_time_window_{normal,ara_sinav_oncesi,final_oncesi}` |
| **Karar** | **Türetildi.** Faz bazlı 1. kademe korunuyor; dönem geneli dilim 2. kademe olarak yedek. |
| **Tarih** | 2026-12-30 |
| **Kategori** | **H → C** (kademenin **varlığı**; `GECMIS_BIRAKMA_ESIGI`'nin **değeri** değil) |
| **Üretici** | `python/kalibrasyon/dilim_kayma.py` → TABLO 4, TABLO 5 |

**Soru.** Zincirin 1. kademesi (öğrencinin **bu fazdaki** dilimi) gerçekten 2. kademeden
(öğrencinin **bu dönemdeki** dilimi, diğer fazlardan) iyi mi? §2.3'te bu sıralama muhakemeye
dayanıyordu.

**Niçin ölçmek kolay değildi.** "Gerçek"i fazın tüm verisinden hesaplarsan 1. kademe tanım gereği
%100 çıkar. Bu yüzden faz ikiye bölünür, ölçüt **ayrık** tutulur: GERÇEK = mod(P2), [A1] = mod(P1),
[A2] = mod(dönem − P2), [POP] = popülasyon modu.

**İlk sonuç yanıltıcıydı (TABLO 4, hacim serbest):**

| Faz | Öğrenci | [A1] faz | [A2] dönem | [POP] |
|---|---|---|---|---|
| normal_hafta | 4.238 | %54,9 | **%59,5** | %36,8 |
| ara_sinav_oncesi | 2.363 | %36,4 | **%41,0** | %33,3 |
| final_oncesi | 2.453 | %38,6 | **%42,5** | %34,5 |

Üç fazda da dönem geneli önde — ama `[A2] ⊃ [A1]`, yani A2 hem başka fazdan veri **ekliyor** hem
de daha **çok** veri kullanıyor. Faz kimliği ile örneklem hacmi **ayrışmıyor**.

**Ayrıştırma (TABLO 5, hacim eşlenmiş).** Üçüncü kol: [A2′] = hedef fazın **dışındaki** fazlardan,
`|P1|` ile **eşit sayıda** birim. Tek değişen faz kimliği. 200 yinelemeli alt örnekleme; eşlenmiş
karşılaştırma olduğu için **McNemar** (süreklilik düzeltmeli):

| Faz | Öğrenci | [A1] faz | [A2′] eşit n | Fark | *b* | *c* | McNemar *p* |
|---|---|---|---|---|---|---|---|
| normal_hafta | 3.260 | **%54,8** | %51,2 | **+3,7** | 722,9 | 603,5 | **0,001** |
| ara_sinav_oncesi | 2.270 | %36,5 | %37,8 | −1,3 | 412,1 | 441,3 | 0,333 |
| final_oncesi | 2.394 | %38,6 | %37,8 | +0,7 | 462,2 | 445,0 | 0,591 |

**Bulgu yön değiştiriyor.** Hacim sabitlendiğinde normal haftada kendi fazından gelen veri, eşit
sayıda dış faz verisini anlamlı biçimde geçiyor. TABLO 4'teki üstünlük faz özgüllüğünün
değersizliğine değil, **örneklem hacminin etkisine** işaret ediyor.

**İki etki birden var.** Eşit hacimde kendi fazın üstün (TABLO 5); hacim büyüdüğünde özgüllük tek
başına yetmiyor (TABLO 4). Bu, zincirin **"faz önce, dönem geneli yedek"** şeklini doğruluyor.
Kaba mertebe okuması (temkinli, iki ölçüm farklı kurgular): birim sayısını ikiye katlamak ~3 puan
getiriyor; özgüllük ~3,7 puan ediyor → **özgüllük ≈ hacmi bir kez ikiye katlamak**.

**F8'in düzeltilmesi.** F8 ilk hâlinde "**tek dilim**" kararı veriyordu: faz başına hesapta bir
fazda öğrencilerin %36–49'u popülasyona düşerken, dönem boyunca tek dilimde yalnızca %7,5 düşüyor.
Ölçüm doğru, çıkarım yanlıştı — o karar faz bazlının ne **kaybettirdiğini** (kapsam) ölçüp ne
**kazandırdığını** ölçmeden verilmişti. %7,5 aslında "tek dilim"in değil, zincirin **2. kademesinin
kapsamıdır**; iki kademe alternatif değil **sıralı**dır. Plan §4/F8 bu doğrultuda düzeltildi.

### Tezde yazılması önerilen

> **Yönteme.** Zamanlama kestiriminde faz bazlı kademenin gerekliliği, tutulmuş veri üzerinde
> sınanmıştır. Her öğrencinin ilgili fazdaki etkinlik birimleri olay sırasına göre ikiye bölünmüş;
> **ölçüt**, ikinci yarının kip dilimi olarak alınmıştır. Birinci kademe kestirimi (**[A1]**) aynı
> fazın birinci yarısından, ikinci kademe kestirimi (**[A2]**) ölçüt kümesi dışarıda bırakılarak
> dönemin tümünden hesaplanmıştır. Bu karşılaştırmada [A2] kümesi [A1] kümesini kapsamaktadır;
> dolayısıyla faz kimliği ile örneklem hacmi birlikte değişmektedir. İki etkiyi ayrıştırmak için
> **hacim eşlenmiş** bir üçüncü kol (**[A2′]**) kurulmuştur: hedef fazın birinci yarısındaki birim
> sayısıyla **eşit sayıda** birim, hedef faz **dışındaki** fazlardan yerine koymadan çekilmiştir.
> Böylece iki kol arasındaki tek fark verinin hangi fazdan geldiğidir. Alt örnekleme 200 kez
> yinelenmiş, isabet oranları çekimler üzerinden ortalanmıştır. Aynı öğrenci her iki kolda da yer
> aldığından karşılaştırma eşlenmiştir ve anlamlılık, bağımsız oran testi yerine **McNemar testiyle**
> değerlendirilmiştir (süreklilik düzeltmeli). Taban çizgisi olarak popülasyon kip dilimi (**[POP]**)
> raporlanmıştır. Ölçüm `python/kalibrasyon/dilim_kayma.py` betiğiyle, 2024–2025 bahar dönemi verisi
> üzerinde yürütülmüştür (3.778.335 materyal erişimi, 362.667 sınav kaydı).
>
> **Bulgulara.** *(Tablo X ve Tablo X+1 — yukarıdaki TABLO 4 ve TABLO 5)* Hacim serbest
> bırakıldığında dönem geneli kestirim üç fazın tümünde faz bazlı kestirimi 4,0–4,6 puan
> geçmektedir. Ancak bu karşılaştırma faz kimliğini örneklem hacminden ayırmamaktadır. Hacim
> sabitlendiğinde bulgu yön değiştirmektedir: normal haftada öğrencinin **kendi fazından** gelen
> veri, eşit sayıda dış faz verisini anlamlı biçimde geçmektedir (+3,7 puan; uyumsuz çiftler
> *b* = 723, *c* = 604; *p* = 0,001). Sınav öncesi fazlarda iki kol arasında anlamlı fark
> bulunmamıştır (*p* = 0,333 ve *p* = 0,591). İki tablo birlikte okunduğunda ortaya iki ayrı etki
> çıkmaktadır: **örneklem hacmi de kestirim bilgisi taşımaktadır, faz kimliği de.** Eşit hacimde
> öğrencinin kendi fazından gelen veri üstündür; buna karşılık yeterince geniş bir dış veri kümesi
> kaybedilen faz özgüllüğünü telafi edebilmektedir. Dolayısıyla Tablo X'te gözlenen üstünlük faz
> özgüllüğünün değersizliğine değil, **örneklem hacminin etkisine** işaret etmektedir.
>
> **Sınırlılıklara.** Hacim eşlenmiş sınamanın dört sınırlılığı vardır. **Birincisi**, eşleme hedef
> faz dışında en az *n* birim bulunmasını gerektirdiğinden örneklem daralmıştır; normal haftada 978
> öğrenci (%23,1) kapsam dışında kalmıştır ve bunlar etkinliği ağırlıklı olarak normal haftada
> toplanan öğrencilerdir. Seçim etkisi, [A1] isabetinin tam örneklemde %54,9, daralmış örneklemde
> %54,8 olmasıyla sınanmış ve kayda değer bir sapma gözlenmemiştir. **İkincisi**, dış faz havuzu
> fazlar arasında asimetriktir: normal hafta için dış havuz sınav öncesi fazlardan, sınav öncesi
> fazlar için ise ağırlıklı olarak normal haftadan oluşmaktadır; fazlar arası sonuç farkı bu
> asimetriden de kaynaklanıyor olabilir. **Üçüncüsü**, sınav öncesi fazlarda hiçbir kol taban
> çizgisinden belirgin biçimde ayrışmamaktadır (%36–38'e karşı %33–35); bu fazlarda dilim
> kestiriminin kendisi zayıftır. **Dördüncüsü**, [A1] kolu belirlenimli, [A2′] kolu 200 çekimin
> ortalaması olduğundan uyumsuz çift sayıları çekimler üzerinden ortalanmıştır; rapor edilen değer
> kesin eşlenmiş testin kendisi değil, yinelenen testlerin ortalamasıdır.
>
> **Tasarım gerekçesine.** Bu bulgu, zamanlama kestiriminde kullanılan kademeli yedekleme zincirinin
> **sırasını** doğrulamaktadır. Zincir, öğrencinin kendi fazındaki verisini birinci kademede
> kullanmakta; bu veri belirlenen hacim eşiğinin altında kaldığında ince bir faz içi kestirimde
> ısrar etmek yerine daha geniş veri kümesine geçmektedir. Ölçüm her iki yarıyı da desteklemektedir:
> eşit hacimde faz özgüllüğü üstündür, buna karşılık hacim yeterince büyüdüğünde özgüllük tek başına
> yeterli değildir. Eşik mantığının varlığı bu nedenle muhakeme değil, **ölçüm temellidir**; eşiğin
> sayısal değeri ise ayrıca türetilmiştir *(bkz. `GECMIS_BIRAKMA_ESIGI`)*. Sınav öncesi fazlarda faz
> bazlı kademenin anlamlı üstünlük göstermemesi, bu fazlarda kademenin kaldırılmasını
> gerektirmemektedir: kaldırılması isabeti artırmamakta, yalnızca kestirim yapısını fazlar arasında
> tutarsız hale getirmektedir.

**Kategori yükseltme uyarısı.** Bu ölçüm kademenin **varlığını** H'den C'ye taşır. Zincirdeki
sayısal eşikler (`GECMIS_BIRAKMA_ESIGI` = 4, `SORMA_MIN_BIRIM` = 10) kendi türetmelerini korur;
yanlarında bir ölçüm durması onların o ölçümden geldiği anlamına gelmez (`method.md` §10 kural 1).

---

## Y4. Gönderim saatinin güncelleme sıklığı = **haftalık (pazartesi)** *(yeni karar)*

| | |
|---|---|
| **Yer** | `python/mesaj_zamanlamasi_hibrit.py` → `student_profile.observed_time_window_*` yazımı; cron `docker/python/crontab:21` (01:40) |
| **Karar** | **Muhakeme + ölçüm.** Hesap her gün, **yazım yalnızca pazartesi**. |
| **Tarih** | 2026-12-30 |
| **Kategori** | **H** (işletim kararı), ölçümle desteklenmiş |
| **Kaynak** | `reports/zamanlama-uygulama-listesi.md` T8 |

**Tuzak.** Dilim her gece yeniden hesaplanıp yazılırsa, beyanı olmayan öğrencinin gönderim saati
haftadan haftaya 5 saat zıplayabilir.

**Beş gerekçe.** (1) Dönem içi görünür kaymanın üçte ikisi **komşu** dilime, yalnızca %10,9'u karşı
dilimedir (TABLO 3) — gecelik yazım büyük ölçüde kestirim gürültüsünü öğrencinin telefonuna
taşırdı. (2) Modal dilim **kümülatif** birim sayımından çıktığı için oynaklık dönemin başına
yığılmıştır (2→3 birim dilimi çevirir, 40→41 çevirmez) ve F9 gereği o pencere uzundur: 8. haftada
bile öğrencilerin %52,4'ünün hiç erişimi yoktur. (3) 14 haftalık dönemde gönderim saati gecelik
yazımda en fazla ~98 kez, haftalık yazımda en fazla 14 kez değişebilir; "senin saatinde yazıyoruz"
vaadini haftada birden sık değişen bir saat taşımaz. (4) Haftalık tetikleyici tavanı sabit 1'dir ve
`observed_days` zaten haftalık mantıktadır — saat de pazartesi yazılırsa üç eksen aynı takvim
biriminde değişir. (5) Popülasyon diliminin liderliği 51 kesitte hiç değişmedi (md. 10), yani risk
popülasyon tarafında değil **bireysel** kestirimdedir; haftalık yazım tam onu keser.

**Reddedilenler.** Histerezis — ek parametre getirir ve "ne zaman değişti" takvimden okunamaz olur.
Dondurma — dönem içinde gerçekten değişen deseni kaçırır.

**Bedeli (beyan edilir).** Gerçekten değişen desen gönderime en fazla **6 gün** gecikmeli yansır.
TABLO 3'e göre gerçek desen değişikliği %10,9 oranında görüldüğünden ve 6 gün 14 haftalık dönemde
ihmal edilebilir olduğundan beklenen maliyet küçüktür.

### Tezde yazılması önerilen

> Gözlemden türetilen gönderim saati **haftada bir kez**, pazartesi günleri güncellenmektedir;
> kestirim her gece yeniden hesaplanmakta, ancak öğrenciye uygulanan değer hafta boyunca sabit
> tutulmaktadır. Gerekçe iki yönlüdür. Birincisi ölçümdür: dönem içinde öğrencinin kip diliminde
> gözlenen değişimin üçte ikisi komşu dilime, yalnızca %10,9'u karşı dilime doğrudur; dilim
> sınırları süreklilik taşıyan bir davranış üzerine konmuş kesme noktaları olduğundan, günlük
> güncelleme bu değişimin büyük kısmını gerçek desen değişikliği olarak değil kestirim
> dalgalanması olarak taşıyacaktı. İkincisi tutarlılıktır: yönlendirme mesajlarının haftalık
> sıklık sınırı ve gün seçimi de haftalık ölçekte çalıştığından, saatin aynı ölçekte
> güncellenmesi öğrencinin karşılaştığı kadansı tek bir takvim birimine bağlamaktadır.
> **Sınırlılık:** öğrencinin çalışma deseninde gerçekleşen bir değişim gönderim saatine en fazla
> altı gün gecikmeyle yansımaktadır.

---

## Açık maddeler

> **GERÇEKTEN AÇIK OLANLAR (a), (b) ve (c)'dir.** (d) ve (e) 2026-12-30/31'de kapandı ve kayıtları
> aşağıda üstü çizili olarak duruyor. Bu tablo bir kez bayat kaldı: kapanmış iki madde, açık
> sanılarak bir açık-madde listesine alıntılandı. Kural (`CLAUDE.md`): bir madde kapanınca hem
> burası hem `method.md` §7 aynı turda işaretlenir.

| # | Konu | Niçin bekliyor |
|---|---|---|
| (a) | T4 kohort medyanı **erişim kaydı olmayan öğrencileri içersin mi** | Eşiği belirliyor (8,0 ya da 10,0) ve T4'ün T1 ile örtüşmesini etkiliyor. Sıfır erişimliler zaten T1'in kümesi; medyana katılmaları T4'ün eşiğini gevşetiyor. |
| (b) | Kayıtlı 0 / 1 / 19 serisi **0 / 0 / 16** olarak mı düzeltilsin | (a)'ya bağlı. |
| (c) | T4'ün yakaladığı kümenin **T1/T2 ile örtüşme oranı** | Ölçülmedi. Yüksekse T4 pratikte yalnızca artık kümeye mesaj gönderiyor demektir; "dört ayrı tetikleyici" çerçevesini etkiler. |
| ~~(e)~~ | ~~**Zamanlama dilim tasarımı**~~ | ✅ **KAPANDI (2026-12-30/31) — UYGULANDI VE ÜRETİMDE.** `FARK_ESIGI_SAAT` ve `DENEME_PENCERESI_GUN` **koddan kaldırıldı** (md. 7 ve 8), `VARSAYILAN_SAAT` 12:00 oldu (md. 10), gece yarısı gönderimi dilim başlangıçlarıyla yapısal olarak imkânsız, beyan hiçbir koşulda sessizce ezilmiyor. Faz özgüllüğü (Y3) ve haftalık güncelleme (Y4) 2026-12-30'da karara bağlandı; akışın tamamı `reports/zamanlama-akisi.md`. |
| ~~(d)~~ | ~~**Saat ezilmesi sessiz ve verilmiş sözün üstüne**~~ | ✅ **KAPANDI (2026-12-30) — KUSUR ORTADAN KALKTI.** Ezme mekanizmasının iki kapısı da silindi; `MessageTimePriorityResolver` tek cümleye indi (*"beyan varsa beyanın dilim başı, yoksa gözlenen dilimin başı"*). Yerine **bir kez ÖNERİ** geldi (`SORMA_MIN_BIRIM` = 10, yalnızca `normal_hafta`): öğrenci kabul eder, reddeder ya da dilimi değişince yeniden sorulur. Şeffaflık iddiasıyla (Hansen ve Jespersen, 2013) çelişki giderildi. Şablon sürümü gerekmedi (reaktif gönderim). |
