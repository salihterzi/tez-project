# Mesaj Gönderim Sürecinin Kuramsal Çözümlemesi

**Dört çerçeve:** dürtme (nudge) kuramı · Münscher, Vetter ve Scheuerle (2016) seçim mimarisi
taksonomisi · Tam Zamanında Uyarlanabilir Müdahale (JITAI) · ARCS motivasyon modeli

Tarih: 2026-12-28 · Kaynak: çalışan kod · Dönem başlangıcı: 2027-02-23 (`DailyTriggerEvaluator::TERM_START_DATE`)

---

## 0. Bu raporun kuralı

**Kod esastır.** Aşağıdaki her kuramsal eşleştirme, sistemin gerçekte ne yaptığına
`dosya:satır` düzeyinde bağlanmıştır. Bir teknik "kısmen var" ya da "yok" diye işaretlendiyse
bunun dayanağı da koddadır — niyet değil, davranış raporlanır.

Rapor üç şey yapar:

1. Sistemin mesaj gönderim sürecini dört kuramsal çerçevede **konumlandırır**.
2. Her çerçevede **ne yapılmadığını** açıkça işaretler (savunmada sorulacak olan budur).
3. Her iddianın hangi ölçümle **sınanabileceğini** gösterir — tezde geçecek her sayı
   `python/` altındaki bir betikten üretilmelidir, sohbette hesaplanan sayı savunulamaz.

Terminoloji notu: çalışma boyunca öğrenciye giden iletiler **"yönlendirme mesajı"** olarak
anılır. "Dürtme/nudge" terimi yalnızca bu rapordaki gibi **kuramsal çerçeveye atıf yapılırken**
kullanılır, sistemin kendi diline girmez.

---

## 1. Sistemin olgusal özeti

Kuramsal tartışmanın zemini. Bu bölümdeki her satır koddan okunmuştur.

### 1.1. Proaktif kanallar

Karar her gece **02:30**'da verilir (`app:degerlendir-gunluk-tetikleyiciler`), gerçek gönderimi
**15 dakikada bir** koşan dispatcher yapar (`app:zamanlanmis-mesajlari-gonder`). Yani "karar
anı" ile "temas anı" bilerek ayrılmıştır.

| Kanal | Tetikleyen koşul | Sıklık | Haftalık tetikleyici tavanına dahil |
|---|---|---|---|
| Tanıtım (T0) | Elle, `app:send-tanitim` | Dönem başında bir kez | hayır |
| Tetikleyici (T1–T4) | Gece 02:30 değerlendirmesi | Haftada **en fazla 1** | **evet (tavan 1)** |
| Günlük Kontrol | `observed_days` listesindeki günler | Beyana göre haftada 1–7 | hayır |
| 72 saat hatırlatması | Tetikleyici 72 saat yanıtsız kaldıysa | Tetikleyici başına bir kez | hayır |
| Sınav Günü | Faz `Sinav_Gunu` | Vize 2027-04-10/11, final 2027-05-29/30 | hayır |

Haftalık tetikleyici tavanı **sabit 1**'dir (`MessageFrequencyPolicy.php:37`), öğrencinin
beyan ettiği sıklıktan bağımsızdır. Beyan (`weekly_hours_available`) yalnızca **Günlük
Kontrol** kanalının kaç gün çalışacağını belirler.

### 1.2. Tetikleyici eşikleri

Öğrenci başına her gece **tek** tetikleyici seçilir; öncelik T1 > T2 > T3 > T4 ve seçim bir
`match` zinciridir — ilk uyan kol kazanır, alttakilere hiç bakılmaz.

| Tetikleyici | Koşul | Sabit |
|---|---|---|
| T1 | Dönem başından ≥ 7 gün **ve hiç erişim yok** | `DailyTriggerEvaluator.php:56` |
| T2 | Son erişimden ≥ 7 gün (Normal = Sınav Öncesi) | `:78` |
| T3 | **İki ardışık** haftalık yarılanma (`buHafta < geçen/2` **ve** `geçen < önceki/2`) | `:121` |
| T4 | Hafta 4/8/12 + kümülatif erişim < kohort medyanı × 0,70 | `:124`, `:127` |
| T4 ön koşulu | `kohortMedyanı × 0,70 > 1` — kohort referansı bilgi taşımalı | `:163` |

Sınav Günü fazında T1–T4'ün **tamamı** devre dışıdır; o gün tek yönlü, **seçeneksiz** bir mesaj
gider (`TriggerMessageCatalog::SINAV_GUNU_MESAJLARI`).

### 1.3. Kişiselleştirme eksenleri

Fiilen **üç** eksen vardır, ve hiçbiri eşik mantığını değiştirmez — yalnızca metni ve zamanı
belirler:

- **Persona** (GY / YY / İY) — yalnızca yaştan (`PersonaResolver`), yaş **dönem başına** göre
  sabitlenir ki hitap kademesi dönem ortasında kaymasın. Cinsiyet 2026-11-03'te
  kişiselleştirme ekseni olmaktan **çıkarıldı** (Leaper ve Ayres, 2007'deki d = 0,12'lik grup
  eğilimi bireysel atama kuralına dönüştürülemezdi).
- **Üslup (register)** — sabit "Yakınlık" ev üslubu. Kişiselleştirme ekseni **değil**, yazım
  standardıdır (Brown ve Levinson, 1987 olumlu yüz stratejileri).
- **Zaman** — gün ve saat. Günlük Kontrol'de gün + saat (`MessageDispatchScheduler::hedefZaman()`),
  T1–T4/M1/hatırlatma/Sınav Günü'nde **gün her zaman bugündür**, yalnızca saat kişiselleştirilir
  (`hedefZamanBugun()`). Saat yoksa varsayılan 10:00 (`:43`).

### 1.4. Sessizlik ve çıkış

| Mekanizma | Nasıl tetiklenir | Etkisi | Geri dönüş |
|---|---|---|---|
| Açık çıkış | "mesaj göndermeyi durdur" + **iki adımlı onay** (`CikisOnayi`) | `silence_until` = 36.500 gün (fiilen süresiz) | Yalnızca öğrenci yazarsa |
| İstenen ara | "1 hafta sonra" / "2 hafta sonra" butonu | O süre boyunca tüm kanallar susar | Süre bitince otomatik |
| Küresel sessizlik | **Son dinleyen mesajdan 7 gün** geçmesi | Tetikleyici **ve** Günlük Kontrol durur | Faz sınırında tek deneme |

Küresel sessizlik eşiği (`DailyTriggerEvaluator.php:72`) **muhakemeye dayanır, kalibre
edilmemiştir** ve kodda böyle etiketlenmiştir. Taban çizgisi üç değerin en yenisidir: son
dinleyen gelen mesaj, `silence_until`, ilk giden mesaj. `silence_until`'ın tabanda olması
zorunludur — yoksa öğrencinin **istediği** ara, ara boyunca mesaj gitmediği için sayacı
ilerletir ve kalıcı sessizliğe dönüşürdü.

---

## 2. Dürtme (nudge) çerçevesi

### 2.1. Tanım ölçütleri

Thaler ve Sunstein (2008, s. 6) bir müdahalenin dürtme sayılması için üç ölçüt koyar: (a)
davranışı öngörülebilir biçimde değiştiren bir **seçim mimarisi** öğesi olacak, (b) **hiçbir
seçeneği yasaklamayacak**, (c) **ekonomik teşvikleri anlamlı biçimde değiştirmeyecek**. Dördüncü
bir ölçüt yaygın olarak eklenir: kaçınmak **ucuz ve kolay** olmalıdır.

| Ölçüt | Bu sistemde karşılığı | Dayanak |
|---|---|---|
| Seçim mimarisi öğesi | Mesajın kendisi + buton kümesi + zamanlama | `TriggerMessageCatalog`, `MessageDispatchScheduler` |
| Seçenek yasaklanmıyor | Öğrenci e-kampüse her zaman doğrudan girebilir; sistem hiçbir kapıyı tutmuyor | Sistem e-kampüs erişimini **okur**, yazmaz (`ogrenci_erisim_ozeti`) |
| Ekonomik teşvik yok | Not, ödül, ceza, puan yok | Metinlerde hiçbir teşvik ifadesi geçmiyor |
| Kaçınmak ucuz | Tek ifade ("mesaj göndermeyi durdur") ya da tek buton ("1 hafta sonra") | `CikisOnayi`, `YanitTipiSiniflandirici::DURDURMA_NIYETI` |

Dördüncü ölçüt bu projede özellikle güçlüdür: çıkış maliyeti **bir mesajdır** ve sistem çıkışı
kendi metninde ilan eder. T0'ın gövdesi: *"Dilediğiniz an 'mesaj göndermeyi durdur' yazmanız
yeterli; onayınızı alıp hemen keseriz."* Bu, Thaler'in (2018) "sludge" karşıtlığına denk gelen
bir tasarımdır — ayrılma, katılmadan daha zor değildir.

Çıkışın **iki adımlı** olması (ifade → onay → uygulama) ilk bakışta sürtünme eklemek gibi
görünür. Gerekçe koddadır (`CikisOnayi` docblock'u): çıkışın sonucu mutlak sessizlik ve tanıtım
bağlamında geri dönüşsüz olduğu için, yanlışlıkla yazılmış tek bir mesaj öğrenciyi dönem boyunca
dışarıda bırakabiliyordu. Onay adımı sürtünmeyi **çıkışa değil, yanlış çıkışa** koyar; üstelik
onay butonları tepkisel gönderildiği için (24 saat penceresi, Meta şablonu gerekmez) öğrenci
tarafında ek bekleme yoktur.

### 2.2. Şeffaflık: hangi tür dürtme?

Hansen ve Jespersen (2013) dürtmeleri iki eksende ayırır: düşünmeyi mi yoksa otomatik tepkiyi
mi hedeflediği (Tip 1 / Tip 2) ve şeffaf mı olduğu. Bu sistem **Tip 2 + şeffaf** kadrandadır:

- **Tip 2 (düşünsel/refleksif):** mesaj bir soru sorar ve yanıt bekler ("Şu anki durumunuzu
  paylaşmak ister misiniz?"), otomatik bir tepkiyi devreye sokmaz.
- **Şeffaf:** T0, mekanizmanın kendisini açıklar — hatırlatmaların **beyan edilen çalışma
  günlerine göre** geleceğini, arada bir durum sorusu gelebileceğini ve çıkışın nasıl yapılacağını
  baştan söyler.

Şeffaflık iddiasının sınırı da işaretlenmelidir: T0 **eşikleri** (7 gün, iki ardışık yarılanma,
kohort medyanının %70'i) açıklamaz. Yani öğrenci "ne zaman mesaj alacağım" sorusunun kaba
cevabını bilir, kesin cevabını bilmez. Bu, etik başvurusunda bilgilendirilmiş onamın kapsamı
olarak ele alınmalıdır.

### 2.3. Özerklik

Dürtme eleştirisinin ana ekseni özerkliktir (Deci ve Ryan, 2000 anlamında). Sistemde özerkliği
koruyan üç somut tasarım kararı vardır:

1. **Doz öğrencinin elinde.** Öğrenci **1–7 arası bir sayı yazarak** haftalık çalışma günü
   sayısını istediği zaman değiştirebilir; her mesajın sonunda bu hatırlatılır.
2. **Norm karşılaştırması izinle.** T4'ün kohort karşılaştırması içeren varyantı yalnızca
   `social_comparison_optin = Evet` olan öğrencilere gider (`TriggerMessageSelector.php:123`);
   aksi hâlde nötr varyant seçilir. 2026-11-10'da "zorunlu ders" çıkarımına dayalı eski kapı
   **kaldırıldı** — uygunluk artık yalnızca öğrencinin açık beyanına dayanır.
3. **Sistem kendi kendini kapatır.** Dinleyen yoksa yayın durur (§1.4). Bu, öğrenciden bir
   eylem beklemeyen tek koruma mekanizmasıdır ve kasıtlıdır: "bir hatırlatıcıyız, asistan
   değiliz" çerçevesinin kodla karşılığıdır.

**Açık kalan nokta.** Kalıcı çıkış dönem içinde geri dönüşsüzdür (yalnızca öğrencinin kendisi
yazarsa açılır). Bu bilinçli bir karardır ama savunmada "öğrenci fikrini değiştirirse ne olur"
sorusu gelecektir; cevap, öğrencinin tek mesajla geri dönebildiğidir.

---

## 3. Münscher, Vetter ve Scheuerle (2016) taksonomisi

Taksonomi, seçim mimarisi tekniklerini müdahalenin **nereye** dokunduğuna göre üç kategoride,
toplam dokuz teknikte toplar: karar bilgisi (decision information), karar yapısı (decision
structure) ve karar desteği (decision assistance).

### 3.1. Eşleştirme tablosu

| Kategori | Teknik | Durum | Sistemdeki karşılığı |
|---|---|---|---|
| **Karar bilgisi** | Bilgiyi çevirme (translate information) | **kısmen** | Erişim verisi sayı olarak değil, dille aktarılıyor ("kaldığınız yer hazır duruyor"); somut rakam hiç verilmiyor |
| | Bilgiyi görünür kılma (make information visible) | **zayıf** | Öğrenciye kendi erişim durumu geri bildirilmiyor; sistem veriyi görüyor, öğrenci görmüyor |
| | Sosyal referans noktası (social reference point) | **var, izne bağlı** | T4 norm varyantı, yalnızca `social_comparison_optin = Evet` |
| **Karar yapısı** | Varsayılanları değiştirme (change choice defaults) | **yok** | Hiçbir kayıt/seçim varsayılanı değiştirilmiyor; sistem e-kampüse yazmıyor |
| | Seçenek çabasını değiştirme (change option-related effort) | **kısmen** | Günlük Kontrol'de tek dokunuşluk URL butonu; T1–T4'te yalnızca kapanış metnindeki düz bağlantı |
| | Seçenek kümesini değiştirme (range or composition) | **var** | Her mesaj 2–3 butonla kapalı bir küme sunuyor; serbest metin ikincil |
| | Seçenek sonuçlarını değiştirme (option consequences) | **yok** | Teşvik, ceza, puan, görünürlük sonucu yok — dürtme tanımı gereği |
| **Karar desteği** | Hatırlatma (provide reminders) | **ana mekanizma** | Beş proaktif kanalın tamamı bu tekniğin uygulaması |
| | Taahhüdü kolaylaştırma (facilitate commitment) | **kısmen** | Zaman dalında gün/saat seçimi var; ama taahhüt kaydedilip geri okunmuyor |

### 3.2. Karar bilgisi

**Bilgiyi çevirme.** Taksonomide bu teknik, karmaşık/soyut bilgiyi karar anında anlaşılır bir
forma dönüştürmeyi tanımlar. Sistem ham erişim verisini (`ogrenci_erisim_ozeti`) bir eşik
kararına ve oradan bir cümleye çevirir. Ama çeviri **tek yönlüdür**: öğrenci kendisine dair
hiçbir sayı görmez. Bu bilinçli bir tercihtir — T4 deneyimi, kohort medyanı bilgi taşımadığında
karşılaştırma cümlesinin **olgusal olarak yanlış** olabileceğini gösterdi (`T4_MIN_ANLAMLI_ESIK`
docblock'u) ve çözüm, yanlış sayıyı söylememek oldu.

**Bilgiyi görünür kılma.** Taksonomideki en zayıf noktamız budur ve zayıflığı sahicidir:
öğrenci "bu hafta üç gün girdim" türünden bir geri bildirim almaz. Övgü metninin `_v4`
sürümünde yapılan düzeltme tam olarak bu sınırın kabulüdür — eski metin "son zamanlarda güzel
bir tempo yakaladınız" diyerek **ölçülmeyen bir eğilim** iddia ediyordu; yeni metin yalnızca
ölçülen tek olayı söyler: "son mesajımızdan sonra göz atmışsınız." Bilgi görünür kılınmadı, ama
görünür kılındığı iddiası da geri çekildi.

**Sosyal referans noktası.** Taksonomideki en güçlü etki büyüklüklerine sahip tekniklerden
biridir (Schultz ve ark., 2007). Sistemde vardır ama **çifte kapı** ardındadır: (a) öğrencinin
açık izni, (b) kohort medyanının bilgi taşıması. İkinci kapı ampirik olarak serttir — 2024-2025
bahar verisinde kohort medyanı 4. haftada 0, 8. haftada 1, 12. haftada 19'dur; yani ön koşul
**yalnızca 12. haftada** sağlanıyordu. Bu, T4'ü dört tetikleyici arasında ampirik olarak en
zayıfı yapar ve çalışmanın bilinen bir sınırlılığı olarak raporlanır.

Ayrıca norm mesajının **bumerang riski** (Schultz ve ark., 2007) burada yapısal olarak
sınırlıdır: karşılaştırma yalnızca **medyanın altındaki** öğrenciye gider, yani "senden kötüsü
var" biçimindeki ters etki doğmaz. Buna karşılık ARCS'in Güven boyutuyla gerilim yaratır (§5.3).

### 3.3. Karar yapısı

**Varsayılanları değiştirme.** Taksonomideki en etkili teknik (Johnson ve Goldstein, 2003) bu
sistemde **hiç kullanılmaz** ve kullanılamaz: sistem e-kampüse hiçbir şey yazmaz, ders
kaydı/seçim varsayılanı değiştiremez, yalnızca erişim logunu okur. Mimari sınır, kuramsal bir
tercih değil. Savunmada "neden varsayılan kullanmadınız" sorusuna cevap budur ve dürüst cevap
"yetkimiz yok"tur.

**Seçenek çabasını değiştirme.** Günlük Kontrol kanalındaki **e-kampüs URL butonu** bu tekniğin
doğrudan uygulamasıdır: öğrencinin tarayıcı açma, adres yazma, menüde gezinme adımları tek
dokunuşa iner. Taksonomi bunu "fiziksel/psikolojik çabayı azaltma" altında sayar.

**Kapsam sınırı işaretlenmelidir:** URL butonu **yalnızca** Günlük Kontrol şablonlarındadır
(`gunluk_kontrol_duz_v3_*`, `gunluk_kontrol_ovgu_v4_*`). T1–T4 tetikleyicilerinin butonları
tamamen **hızlı yanıt** (quick-reply) butonlarıdır; e-kampüs yolu orada bir adım sonra, akışın
**kapanış mesajında düz bağlantı** olarak verilir (`EngagementFlowMessages.php:94-96`, 417-419,
514-516). Yani çaba azaltma T1–T4'te de vardır ama **bir adım geç ve bir kademe zayıf**: tek
dokunuşluk buton yerine metin içi bağlantı.

Bu ayrımın kendisi bir tasarım bulgusundan doğmuştur: T1'in "Şimdi başla" kapanışı bir tarihe
kadar **linksizdi** — Fogg'un (2009) davranış denklemi açısından motivasyonun beyan edildiği an
yakalanıyor ama "yapabilme" bileşeni verilmiyordu, yani modelin öngördüğü başarısızlık biçimi.
Link o nedenle eklendi. Geriye kalan boşluk, bağlantının hâlâ **buton değil metin** olmasıdır.

**Seçenek kümesini değiştirme.** Her tetikleyici mesajı kapalı ve küçük bir küme sunar:

| Mesaj | Buton kümesi |
|---|---|
| T1 varyant 1 | Şimdi başla · Daha sonra |
| T1 varyant 3 / M1 | Zamanım yok · İçerik zor · Motivasyonum düşük |
| T2 / T3 varyant 1 | İyi, devam ediyorum · Yoğunum · Destek lazım |
| T4 varyant 1 | Evet · Şimdi değil |
| 72 saat hatırlatması | Evet · 1 hafta sonra · Mesaj göndermeyin |
| Çıkış onayı | Evet, durdur · Hayır, devam |

İki tasarım kararı dikkat çeker. Birincisi, **her kümede bir "hayır" vardır** — ve 72 saat
hatırlatmasında bu "hayır" iki kademelidir (erteleme ve kalıcı durdurma). İkincisi, buton
metinleri **kasıtlı olarak ayrıktır**: düz "Evet"/"Hayır" çıkış onayında kullanılmaz, çünkü aynı
dizginin iki anlama gelmesi bu projede defalarca hataya yol açtı. Bu, seçim mimarisi değil kod
hijyeni gibi görünür ama sonucu doğrudan öğrenciye yansır: yanlış sınıflandırılan bir buton,
öğrenciyi istemediği bir dala sokar.

**Seçenek sonuçlarını değiştirme.** Yok, ve **olmaması** dürtme tanımının üçüncü ölçütünü
karşılar (§2.1). Teşvik eklemek etkiyi artırabilirdi ama müdahaleyi dürtme olmaktan çıkarırdı.

### 3.4. Karar desteği

**Hatırlatma.** Sistemin bütünü bu tekniktir. Taksonominin "hatırlatma" tanımı, niyet ile eylem
arasındaki boşluğu kapatmak için **zamanında** bir uyaran vermektir; tasarımın ayırt edici
yanı, hatırlatmanın dozunun ve susmasının açıkça kurala bağlanmış olmasıdır:

- tetikleyici tavanı haftada 1, **sabit**;
- Günlük Kontrol sıklığı öğrencinin beyanına bağlı (1–7);
- 72 saat yanıtsızlıkta **tetikleyici başına yalnızca bir** hatırlatma;
- dinleyen yoksa 7 günde yayın kapanır.

Bu dört kural birlikte, hatırlatma literatüründeki klasik "doygunluk/körleşme" eleştirisine
(habituation) verilmiş yapısal bir cevaptır.

**Taahhüdü kolaylaştırma.** Kısmen vardır: Zaman dalında öğrenci gün/saat belirtebilir
(`ZamanGunSaatiBekleniyor`) ve dönüş süresi seçebilir (`ZamanDonusSuresiBekleniyor`). Ama
belirtilen taahhüt **öğrenciye geri okunmaz** — "pazartesi 20:00 demiştiniz" biçiminde bir
hatırlatma yoktur. Uygulama niyeti (implementation intention; Gollwitzer, 1999) literatürünün
önerdiği "ne zaman-nerede-nasıl" bağlaması bu yüzden yarım kalır. Taksonomi açısından en somut
**kapatılabilir** boşluk budur.

---

## 4. JITAI (Nahum-Shani ve ark., 2018)

JITAI çerçevesi bir müdahaleyi altı bileşenle tanımlar. Sistem bu altı bileşenin tamamına sahip
olduğu için JITAI olarak **adlandırılabilir**, ama "uyarlanabilirlik" (adaptivity) tarafı
eksiktir ve bu ayrım savunmada kritik olacaktır.

### 4.1. Altı bileşen

| JITAI bileşeni | Sistemdeki karşılığı | Dayanak |
|---|---|---|
| **Uzak çıktı** (distal outcome) | Dönem boyunca materyal etkileşiminin sürmesi / akademik devamlılık | `Degerlendirme_Tasarimi.docx` |
| **Yakın çıktılar** (proximal) | Mesajı izleyen **24 saat** içinde (a) e-kampüs erişimi — tezin birincil sonucu, (b) öğrencinin yanıt vermesi | (a) `Degerlendirme_Tasarimi` 4.1, betiği pilot sonrası; (b) `python/haftalik_yanit_orani.py` |
| **Karar noktaları** (decision points) | Her gece 02:30 (öğrenci × gün) + 15 dakikalık dispatcher turu | `EvaluateDailyTriggersCommand`, `DispatchScheduledMessagesCommand` |
| **Müdahale seçenekleri** (intervention options) | 5 kanal × T1–T4 × varyant rotasyonu × 3 persona + **hiçbir şey göndermeme** | `TriggerMessageCatalog`, `TriggerMessageSelector` |
| **Uyarlama değişkenleri** (tailoring variables) | Erişim özeti, faz, persona, `observed_days`, tercih saati, `social_comparison_optin`, `weekly_hours_available`, `last_barrier_type`, sessizlik durumu | `DailyTriggerEvaluator::evaluateAll()` |
| **Karar kuralları** (decision rules) | T1 > T2 > T3 > T4 `match` zinciri + haftalık tavan + sessizlik kapıları | `DailyTriggerEvaluator.php:273` civarı |

"Hiçbir şey göndermeme"nin bir **müdahale seçeneği** olarak sayılması JITAI çerçevesinin kendi
şartıdır ve bu sistemde fiilen en sık seçilen seçenektir (tavan 1 + sessizlik kuralları
nedeniyle).

### 4.2. Alıcılık ve kırılganlık durumları

Nahum-Shani ve ark. (2018) iki durum tipini ayırır: **kırılganlık** (vulnerability — müdahalenin
gerekli olduğu an) ve **alıcılık** (receptivity — müdahalenin alınabileceği an). Bu ayrım
sistemde doğrudan iki ayrı katmana karşılık gelir:

- **Kırılganlık = T1–T4.** Hangi öğrencinin bugün desteğe ihtiyacı olduğunu belirler. Veriye
  dayanır, kalibrasyonu ölçülmüştür (T3 için: eski tek-yarılanma kuralı günlerin %51,9'unda ve
  öğrencilerin %65,1'inde tetikleniyordu, kaldıraç 1,44×; iki-ardışık kuralı %13,0 ve %41,0'e
  düşerken kaldıracı 1,60×'e çıkardı — `kalibrasyon/t3_dusus_orani.py`, 2027-01-01'de
  düzeltildi, bkz. `method.md` §2.1).
- **Alıcılık = zamanlama katmanı.** `observed_days` + tercih/gözlem saati, mesajın öğrencinin
  gerçekten baktığı ana denk gelmesini amaçlar (`MessageTimePriorityResolver`).

**Eksik:** alıcılık **ölçülmez, yalnızca tahmin edilir.** Sistem "öğrenci şu an telefonuna
bakıyor mu" sorusuna dair hiçbir anlık sinyal kullanmaz (bildirim açılma, cihaz durumu vb.);
yalnızca geçmiş erişim saatlerinden türetilmiş bir tahmin kullanır. JITAI literatürünün "tam
zamanında" vurgusu bu yüzden sistemde **"uygun saatte"** düzeyinde karşılanır. Bu, raporlanması
gereken bir sınırlılıktır.

### 4.3. Uyarlanabilirlik: nerede var, nerede yok

| Uyarlama düzeyi | Durum |
|---|---|
| Kime (hangi öğrenci) | **var** — T1–T4 eşikleri |
| Ne (hangi mesaj) | **var** — tetikleyici + faz + varyant + persona |
| Ne zaman (gün/saat) | **var** — `observed_days` + tercih/gözlem saati |
| Ne kadar (doz) | **var, öğrenci kontrolünde** — 1–7 arası sayı |
| **Kural parametrelerinin kendisi** | **yok** — eşikler dönem boyunca sabit, veriye göre güncellenmez |

Son satır JITAI'nin dar anlamıyla "uyarlanabilir" olmaktan uzaklaştığımız noktadır: eşikler
**dönem öncesi** kalibre edilir, dönem içinde öğrenmez. Mikro-randomize deneme (MRT) yoktur,
araştırma deseni **eşlenmiş fark-içinde-fark** ve **randomizasyonsuz**dur. Yani çalışma bir
JITAI'yi *tasarlar ve uygular*, ama bileşenlerinin etkisini *ayrıştırmaz*. Savunmada bu, "bir
sonraki çalışmanın işi" olarak çerçevelenmelidir.

### 4.4. Yük (burden) yönetimi

JITAI literatürünün en çok uyardığı başarısızlık biçimi, müdahalenin kendisinin yük hâline
gelmesidir. Sistemde buna karşı dört kural vardır (§3.4) ve bunların en yenisi — 7 günlük
küresel sessizlik — doğrudan bir jüri bulgusundan doğmuştur: tetikleyici kanalı kendini
susturuyor, Günlük Kontrol kanalı susmuyordu. Yani "en az etkileşen öğrenci en çok mesajı
alıyor" eleştirisi sistemde bir dönem boyunca **geçerliydi** ve kapatılması kod değişikliği
gerektirdi.

---

## 5. ARCS motivasyon modeli (Keller, 1987, 2010)

ARCS, öğretim tasarımında motivasyonu dört boyutta ele alır: Dikkat (Attention), İlgi/Uygunluk
(Relevance), Güven (Confidence), Doyum (Satisfaction). Mesaj metinleri bu dört boyutun kasıtlı
uygulamalarını içerir.

### 5.1. Dikkat (Attention)

Keller dikkati üç alt stratejiyle açar: algısal uyarılma, sorgulayıcı uyarılma, **değişkenlik**.

- **Sorgulayıcı uyarılma:** tetikleyici metinlerinin neredeyse tamamı **soru** cümlesidir
  ("Şu anki durumunuzu paylaşmak ister misiniz?", "Bu hafta nasıl gidiyor?"). Bildirim değil,
  davet.
- **Değişkenlik:** her tetikleyicinin birden çok varyantı vardır ve `TriggerMessageSelector`
  bunları **rotasyonla** seçer — aynı metnin tekrarı doygunluk üretmesin diye.
- **Algısal uyarılma:** Genç Yakınlık personasında emoji (🙂💪), diğer personalarda daha sakin
  biçim.

**İlginç istisna:** T1'de rotasyon son varyantta **durur** (`YAPISKAN_SON_VARYANT`,
`TriggerMessageSelector.php:55`). Yani hiç başlamamış öğrencide sistem, dönüp dolaşıp "niçin
başlayamadın?" engel sorusunda kalır. Bu, Dikkat'i (değişkenlik) bilinçli olarak İlgi'ye
(doğru soruyu sormak) feda eden bir karardır.

### 5.2. İlgi / Uygunluk (Relevance)

- **Amaç yönelimi (goal orientation):** `enrollment_motivation` alanı motivasyon dalı
  metinlerini besler (`EngagementFlowMessages::motivasyonTakip()`).
- **Güdü eşleme (motive matching):** M1 engel teşhisi, öğrenciye **kendi** engelini seçtirir
  (Zaman / Zorluk / Motivasyon) ve takip mesajı o dala göre değişir. ARCS açısından bu, ilgiyi
  tasarımcının varsaymasını değil öğrencinin beyan etmesini sağlar.
- **Aşinalık (familiarity):** persona kademeleri Türkçenin yaşa bağlı nezaket normuna dayanır;
  İleri Yaş kademesinde tempo ve baskısızlık vurgusu Knowles (1980) andragoji ilkelerine, anlam
  odaklı çerçeveleme Carstensen ve ark. (1999) sosyoemosyonel seçiciliğe dayandırılır.
  "Kaldığınız yer hazır duruyor" gibi ifadeler bağlamı öğrencinin kendi geçmişine bağlar.

**Eksik:** mesajlar **hangi dersten** söz etmez. İçerik düzeyinde uygunluk (hangi ünite, hangi
ödev) yoktur — bu, erişim özetinin ders kırılımı taşımamasının doğrudan sonucudur.

### 5.3. Güven (Confidence)

Keller: öğrenme gerekliliklerini netleştir, başarı fırsatı ver, **kişisel kontrol** sağla.

- **Başarı beklentisi:** T1 metni "kendi hızınızda **başlamanız yeterli**" der — eşiği kasıtlı
  olarak düşük tutar.
- **Normalleştirme:** engel sorusu "bu gayet normal olabilir, herkesin yoğun dönemleri olur"
  ile çerçevelenir; İleri Yaş kademesinde "bu gayet olağan" eklenir. Başarısızlık atfını
  yeteneğe değil duruma bağlar (Weiner, 1985 anlamında).
- **Kişisel kontrol:** doz öğrencinin elinde (1–7), ara verme butonla, çıkış tek ifadeyle.

**Gerilim.** Münscher taksonomisinin en güçlü tekniği olan sosyal referans noktası (§3.2), ARCS'in
Güven boyutuyla doğrudan çelişir: "diğer öğrencilere kıyasla daha az etkileşimdesiniz" cümlesi
tanım gereği aşağı yönlü bir karşılaştırmadır ve zaten zorlanan öğrencide öz-yeterlik algısını
(Bandura, 1977) düşürebilir. Sistem bu gerilimi **izin kapısıyla** çözer — teknik olarak zayıf
ama etik olarak savunulabilir bir çözüm: karşılaştırmayı isteyip istemediğine öğrenci karar
verir.

### 5.4. Doyum (Satisfaction)

ARCS'in en zayıf karşılandığı boyut buydu ve `_v4` düzeltmesinin asıl konusu da budur.

- **İçsel pekiştirme (intrinsic reinforcement):** Günlük Kontrol'ün **övgü** kolu, son
  gönderilen mesajdan sonra erişim görüldüğünde gider: *"son mesajımızdan sonra göz atmışsınız
  — güzel."* Dışsal ödül yoktur, yalnızca tanıma vardır.
- **Hakkaniyet (equity):** `_v4` değişikliğinin kuramsal gerekçesi buradadır. Eski metin
  ("son zamanlarda güzel bir tempo yakaladınız") **ölçülenden fazlasını** iddia ediyordu; ARCS'in
  hakkaniyet ilkesi, verilen geri bildirimin gerçek performansla tutarlı olmasını ister.
  Tutarsız övgü, doyum değil güvensizlik üretir.
- **Derecelendirme neden yapılmadı:** erişim sayısına göre kademeli övgü ("yüksek/orta tempo")
  üç kalibre edilmemiş eşik getirirdi, övgüyü takdirden **nota** çevirirdi (ARCS'in dışsal ödül
  uyarısı) ve izin kapısının ardına konmuş karşılaştırmayı dolaylı yoldan geri getirirdi.

**Eksik:** olumlu geri bildirim **tek biçimlidir** ve birikimli bir kazanım duygusu kurmaz
("bu dönem 12 gün girdiniz" gibi). Bilgiyi görünür kılma boşluğu (§3.2) ile aynı kökten gelir.

---

## 6. Dört çerçevenin kesişimi: üç yapısal gerilim

Raporun asıl katkısı, tekil eşleştirmeler değil çerçevelerin **çeliştiği** yerlerdir. Üç gerilim
sistemin tasarım kararlarını açıklar.

**1. Etki ↔ güven.** Münscher taksonomisinde en güçlü iki teknik varsayılan değiştirme ve sosyal
referans noktasıdır. Birincisi mimari olarak elimizde yok; ikincisi ARCS'in Güven boyutuna zarar
verebilir. Sistem güçlü tekniği **izne** bağlayarak etkiden ödün verir. Bedeli ölçülebilir: norm
varyantı alan öğrenci oranı, `social_comparison_optin = Evet` oranıyla sınırlıdır.

**2. Tam zamanındalık ↔ şeffaflık.** JITAI "doğru anı yakala" der; dürtme etiği "ne yaptığını
söyle" der. Sistem ikincisini seçip birincisini kırpar: T0 mekanizmayı ilan eder ama eşikleri
açıklamaz, yani öğrenci mesajın **neden** geldiğini kabaca bilir, **tam olarak** bilmez.

**3. Hatırlatma ↔ doygunluk.** Karar desteği tekniği tekrarla çalışır, ARCS Dikkat boyutu
tekrarla bozulur. Sistem bunu üç katmanda yönetir: varyant rotasyonu (metin tekrarı),
haftalık tavan 1 (sıklık), 7 günlük küresel sessizlik (toplam süre). Üçüncüsü en geç eklenen ve
en kalibre edilmemiş olanıdır — ve kodda böyle etiketlenmiştir.

---

## 7. Hangi iddia hangi ölçümle sınanır

`python/` altındaki ölçüm hattı (`make olcum`) bu raporun iddialarını sınanabilir kılar.

| Kuramsal iddia | Gösterge | Betik |
|---|---|---|
| Hatırlatma yük üretmiyor (Münscher / JITAI burden) | Öğrenci başına haftalık mesaj yükü, kanal kırılımıyla | `python/ogrenci_haftalik_yuk.py` |
| Mesaj yakın çıktı üretiyor (JITAI proximal) | Mesajı izleyen 24 saatte **yanıt** oranı ve gecikmesi, hafta hafta | `python/haftalik_yanit_orani.py` |
| Doz öğrencinin kontrolünde (özerklik) | Doz değişikliği sayısı ve yönü | `python/doz_degisikligi_raporu.py` |
| Engel teşhisi işe yarıyor (ARCS güdü eşleme) | "Destek lazım" / engel dalı seçim oranı | `python/destek_talebi_orani.py` |
| Övgü kolu çalışıyor (ARCS doyum) | Övgü/düz mesaj oranı | **henüz yok** — `ogrenci_haftalik_yuk.py`'a şablon adı kırılımı eklenecek |

**İki ölçüm borcu işaretlenmelidir:**

1. Övgü/düz kırılımı henüz üretilmiyor (yukarıdaki son satır).
2. T3 kaldıraç sayıları (%55,4 → %12,1, 1,37× → 1,71×) ve T4 kohort medyanları (4/8/12.
   haftada 0/1/19) kod docblock'larında kayıtlıdır ama bunları üreten betik şu an `python/`
   altında **tanımlanabilir değildir**. Tezde bu sayılar geçecekse üreten betik yeniden
   yazılmalı ve numaralı tablo olarak raporlanmalıdır — aksi hâlde "sohbette hesaplanmış sayı"
   kuralına takılır.

---

## 8. Sınırlılıklar

1. **Randomizasyon yok.** Desen eşlenmiş fark-içinde-fark; bileşenlerin ayrı etkileri
   (hangi teknik ne kadar işe yaradı) ayrıştırılamaz. JITAI literatürünün önerdiği MRT bir
   sonraki çalışmanın konusudur.
2. **Alıcılık ölçülmüyor**, tahmin ediliyor (§4.2).
3. **Varsayılan değiştirme tekniği kullanılamıyor** — mimari yetki sınırı (§3.3).
4. **T4 ampirik olarak zayıf**; referans veride ön koşul yalnızca 12. haftada sağlanıyordu.
5. **Küresel sessizlik eşiği (7 gün) kalibre edilmemiştir**, muhakemeye dayanır.
6. **İçerik düzeyinde uygunluk yok** — mesajlar ders/ünite bilmiyor (§5.2).
7. **Eşik şeffaflığı kısmi** — T0 mekanizmayı ilan eder, eşikleri etmez (§2.2).
8. **Çaba azaltma kanallar arasında eşit değil** — Günlük Kontrol'de URL butonu var, T1–T4'te
   e-kampüs yalnızca kapanış metnindeki düz bağlantı (§3.3).
9. **Yanıt oranı aşınmanın kanıtı değildir** — `haftalik_yanit_orani.py` betimleyici bir seri
   üretir; `mesaj_günü × hafta` etkileşimi analiz planına önceden yazılmadıkça aşınma iddiası
   kurulamaz (betiğin kendi uyarısı).

---

## 9. Kaynakça

Bandura, A. (1977). Self-efficacy: Toward a unifying theory of behavioral change.
*Psychological Review, 84*(2), 191–215.

Baltes, P. B. ve Baltes, M. M. (1990). Psychological perspectives on successful aging: The model
of selective optimization with compensation. *Successful aging: Perspectives from the behavioral
sciences* içinde (s. 1–34). Cambridge University Press.

Brown, P. ve Levinson, S. C. (1987). *Politeness: Some universals in language usage*. Cambridge
University Press.

Carstensen, L. L., Isaacowitz, D. M. ve Charles, S. T. (1999). Taking time seriously: A theory of
socioemotional selectivity. *American Psychologist, 54*(3), 165–181.

Deci, E. L. ve Ryan, R. M. (2000). The "what" and "why" of goal pursuits: Human needs and the
self-determination of behavior. *Psychological Inquiry, 11*(4), 227–268.

Gollwitzer, P. M. (1999). Implementation intentions: Strong effects of simple plans.
*American Psychologist, 54*(7), 493–503.

Hansen, P. G. ve Jespersen, A. M. (2013). Nudge and the manipulation of choice: A framework for
the responsible use of the nudge approach to behaviour change in public policy.
*European Journal of Risk Regulation, 4*(1), 3–28.

Johnson, E. J. ve Goldstein, D. (2003). Do defaults save lives? *Science, 302*(5649), 1338–1339.

Keller, J. M. (1987). Development and use of the ARCS model of instructional design.
*Journal of Instructional Development, 10*(3), 2–10.

Keller, J. M. (2010). *Motivational design for learning and performance: The ARCS model
approach*. Springer.

Knowles, M. S. (1980). *The modern practice of adult education: From pedagogy to andragogy*.
Cambridge Books.

Leaper, C. ve Ayres, M. M. (2007). A meta-analytic review of gender variations in adults'
language use. *Personality and Social Psychology Review, 11*(4), 328–363.

Münscher, R., Vetter, M. ve Scheuerle, T. (2016). A review and taxonomy of choice architecture
techniques. *Journal of Behavioral Decision Making, 29*(5), 511–524.

Nahum-Shani, I., Smith, S. N., Spring, B. J., Collins, L. M., Witkiewitz, K., Tewari, A. ve
Murphy, S. A. (2018). Just-in-time adaptive interventions (JITAIs) in mobile health: Key
components and design principles for ongoing health behavior support.
*Annals of Behavioral Medicine, 52*(6), 446–462.

Schultz, P. W., Nolan, J. M., Cialdini, R. B., Goldstein, N. J. ve Griskevicius, V. (2007). The
constructive, destructive, and reconstructive power of social norms.
*Psychological Science, 18*(5), 429–434.

Thaler, R. H. (2018). Nudge, not sludge. *Science, 361*(6401), 431.

Thaler, R. H. ve Sunstein, C. R. (2008). *Nudge: Improving decisions about health, wealth, and
happiness*. Yale University Press.

Weiner, B. (1985). An attributional theory of achievement motivation and emotion.
*Psychological Review, 92*(4), 548–573.
