# WhatsApp Yönlendirme Mesajı Sistemi — Mesaj Akışı ve Sessizlik Kuralları

> Bu belge `python/mesaj_akisi_raporu_docx.py` tarafından `mesaj-akisi-ve-sessizlik.md`
> kaynağından üretilir — elle düzenlenmez. Kaynak Markdown dosyası commit edilir; bir iddia
> değiştiğinde önce o dosya düzeltilir, sonra belge yeniden üretilir.
> Bütün iddialar KODDAN doğrulanmıştır; dosya ve satır numaraları doğrulama tarihindeki hâli
> gösterir. Çelişkide KOD ESASTIR.
>
> **2026-12-28 güncellemesi:** tetikleyici susturması KALDIRILDI ve yerine küresel sessizlik
> kuralı geldi; gelen mesajlar artık `oturum_mesaji.yanit_tipi` ile sınıflandırılıyor ve bayat
> buton basışları karşılıksız kalmıyor. Tasarımın gerekçesi ve henüz uygulanmamış maddeleri:
> `sessizlik-tasarimi-taslak.md`.

Belge dört soruyu cevaplar: öğrenciye hangi mesajlar ne zaman gönderilir, hangi koşullarda
ara verilir, hangi koşullarda kalıcı olarak durdurulur, ve bu üçü jüri oturumu 01'in soru-
cevaplarını nasıl değiştirir.

## 1. Kanallar — hangi mesaj, ne zaman

Sistemde beş proaktif kanal var. Karar her gece 02:30'da veriliyor, gerçek gönderimi 15
dakikada bir koşan dispatcher yapıyor.

| Kanal | Tetikleyen koşul | Zamanlama | Haftalık tavana dahil |
|---|---|---|---|
| Tanıtım (T0) | Elle, `app:send-tanitim` | Dönem başında bir kez | hayır |
| Tetikleyici (T1–T4) | Gece 02:30 değerlendirmesi | Haftada **en fazla 1** | **evet (tavan 1)** |
| Günlük Kontrol | `observed_days` listesindeki günler | Beyana göre haftada 1–7 | hayır |
| 72 saat hatırlatması | Tetikleyici 72 saat yanıtsız kaldıysa | Tetikleyici başına bir kez | hayır |
| Sınav günü | Faz `Sinav_Gunu` | Vize 2027-04-10/11, final 2027-05-29/30 | hayır |

Günlük Kontrol kanalının iki yüzü var ve ayrım o günün verisinden çıkıyor: son gönderilen
mesajdan sonra en az bir erişim görülmüşse **övgü** (`gunluk_kontrol_ovgu_v4_*`), görülmemişse
**düz** (`gunluk_kontrol_duz_v3_*`) metin gider. Övgü metni 2026-12-28'de `_v4`'e çıkarıldı:
eski gövde "son zamanlarda güzel bir tempo yakaladınız" diyerek bir eğilim iddia ediyordu, oysa
kural tek bir olaya bakıyor — metin artık yalnızca o olayı söylüyor (`KARARLAR.md` 2026-12-28).

Tanıtım mesajının bir ön koşulu var: öğrencinin anket beyanı (`weekly_hours_available`)
yoksa komut mesajı **göndermez** ve hata döner. Gerekçe şablonun `{{2}}` parametresinin
sıklık ifadesi olması — tutulamayacak bir sıklık sözü verilmemesi için gönderim bilinçli
olarak engellenmiştir.

## 1.1. Tetikleyici eşikleri

Öğrenci başına her gece **tek** bir tetikleyici seçilir; öncelik sırası T1 > T2 > T3 > T4 ve
seçim bir `match` zinciridir, yani ilk uyan kol kazanır ve alttakilere hiç bakılmaz.

| Kod | Koşul | Not |
|---|---|---|
| T1 | Dönem başından ≥7 gün geçmiş **ve** hiç materyal erişimi yok | "Hiç giriş yapmadı" değil, **hiç materyal açmadı**; kaynak `ogrenci_erisim_ozeti` |
| T2 | Son erişimden ≥7 gün | Normal ve Sınav Öncesi eşikleri **aynı**; sıfır erişimli öğrencide tanımsız |
| T3 | İki ardışık haftalık yarılanma | Tek haftalık dalgalanma tetiklemez |
| T4 | Hafta 4/8/12 **ve** kümülatif erişim < kohort medyanı × 0,50 | Ön koşul: kohort eşiği > 1 erişim |

Sınav Günü fazında T1–T4'ün tamamı devre dışıdır; o gün yalnızca tek yönlü, seçeneksiz bir
mesaj gider. T1'in sınav öncesi faza özel bir varyantı **yoktur** — faz ne olursa olsun Normal
faz metni gönderilir.

## 1.2. Gönderim anı

Gün ve saat iki ayrı karardır. Tetikleyici, hatırlatma, M1 ve sınav günü mesajlarında **gün
her zaman bugündür**; yalnızca saat kişiselleştirilir. Günlük Kontrol kanalında gün
`observed_days` listesinden seçilir.

Saat kararında öğrencinin beyanı ilk 14 gün **her zaman** kazanır. Pencere geçtikten sonra,
gözlenen saat yalnızca o öğrencinin kendi etkileşiminden türemişse ve beyandan 4 saatten
fazla sapıyorsa beyanın önüne geçebilir. Popülasyon ortalamasından gelen gözlem hiçbir zaman
beyanı geçersiz kılmaz.

> Kuyruktaki satır **gönderim saati filtresi olmadan** işleniyor: hedef zamanı geçmiş bir
> satır ilk dispatcher koşusunda gider. Gece saatine hedeflenmiş bir mesaj bu yüzden fiilen
> sabaha karşı 02:30–02:45 civarında gönderilebilir.

## 2. Ara verme — geçici sessizlik

Geçici sessizlik `student_profile.silence_until` alanına ileri bir tarih yazılarak kurulur.
Alanı dolduran **bütün yollar öğrencinin kendi eylemidir**; araştırmacı kararıyla yazan bir
komut yoktur.

| Yol | Buton | Süre |
|---|---|---|
| M1 "Zamanım yok" → "Ara vermek istiyorum" | "1 hafta sonra" | +7 gün |
| M1 "Zamanım yok" → "Ara vermek istiyorum" | "2 hafta sonra" | +14 gün |
| 72 saat hatırlatması | "1 hafta sonra" | +7 gün |

Etkisi: tetikleyici kanalı da Günlük Kontrol kanalı da durur. Değerlendirme, `silence_until`
bugünden **ileri** olduğunda öğrenciyi tamamen atlar ve hiçbir tetikleyici hesaplamaz.
Karşılaştırma kesin büyüktür; alan bugüne eşitse sessizlik bitmiş sayılır.

Sınav günü mesajı bu sessizliği **tanımaz** — o dal `silence_until` kontrol etmez. Yani iki
hafta ara veren bir öğrenci sınav günü yine mesaj alır.

## 3. Sürekli durdurma — iki mekanizma, bir de bayat basış katmanı

Kalıcı sessizlik tek bir şey değil: biri öğrencinin istediği, öteki sistemin kapattığı.
Üçüncü alt bölüm bir sessizlik türü değil, eski butonların nasıl ele alındığıdır.

### 3.1. Süresiz sessizlik (akış içi)

`silence_until` alanına +36500 gün yazılır, yani fiilen süresiz. İki yerden tetiklenir: M1
zaman dalının dönüş süresi sorusunda ya da 72 saat hatırlatmasında **"Mesaj göndermeyin"**
butonuna basılması.

Bu dal `mesaj_cikisi_at` alanını **yazmaz** ve bu bilinçli bir karardır: öğrenci "ne zaman
dönelim?" sorusuna cevap vermektedir, yani sürmekte olan bir ilişkinin içinde "şimdilik dur"
demektedir. Sonucu: sınav günü mesajı yine gider, ve öğrenci "Merhaba" yazarak geri dönebilir.

### 3.2. Mutlak çıkış

Öğrenci, hiçbir soru beklenmezken serbest metin olarak `mesaj göndermeyi durdur` yazar;
sistem bir onay sorar; onaylanırsa `mesaj_cikisi_at` damgalanır. Bu alan dolu olduğu an
öğrenciye **hiçbir mesaj** gönderilmez — kuyrukta zamanı gelmiş satırlar da atlanır.

> Çıkış ifadesi **tam dizgi eşitliği** ile aranır; eşanlamlı listesi yoktur.
> "mesaj göndermeyi durdurun", "mesaj göndermeyi durdur lütfen", "beni çıkar" gibi varyantlar
> çıkış **sayılmaz** ve öğrenci bir hata mesajı da almaz. Onay adımında tanınmayan bir metin
> gelirse onay sessizce düşer.

İfade yalnızca tanıtım (T0) mesajının gövdesinde, dönem başında bir kez duyurulur. 99
şablonun 9'unda çıkış butonu bulunur; bunların altısı artık kullanılmayan eski T0
sürümlerine aittir, yani fiilen etkin olan üçtür. T1–T4'ün 60 şablonunun hiçbirinde çıkış
butonu yoktur.

### 3.3. Küresel sessizlik — yayın kapanması

Üçüncü mekanizma bir alan değil, her gece yeniden hesaplanan bir yüklemdir: son **dinleyen**
gelen mesajdan **7 gün** geçtiyse o öğrenci için TÜM proaktif kanallar durur.

"Dinleyen" tanımı `oturum_mesaji.yanit_tipi` üzerinden: `gecerli_secenek`, `serbest_metin`,
`doz_rakami`. Bayat buton basışları ve çıkış ifadesi sayacı **sıfırlamaz** — ilki açık soruya
cevap değil, diğerleri katılım değil durdurma sinyali.

Taban çizgisi üç değerin EN YENİSİ:

```
taban = MAX(son dinleyen gelen mesaj, silence_until, ilk proaktif temas)
```

`silence_until` tabanda olmak zorunda: öğrencinin istediği ara boyunca mesaj gönderilmediği
için yeni gelen mesaj da olamıyor, yani ara bittiği gün sayaç eşiğe varmış oluyordu — "1 hafta
sonra" diyen öğrencinin arası kalıcı sessizliğe dönüşürdü. Üçüncü değer T0 değil **ilk proaktif
temas**: T0, anket beyanı yoksa hiç gönderilmiyor, oysa o öğrenciye Günlük Kontrol gidiyor.

Sonuç `EngagementTriggerResult::$yayinKapali` ile taşınıyor — öğrencinin kendi istediği
sessizlikten (`$susturuldu`) **bilerek ayrı** bir alan, çünkü dönüş kuralları farklı ve 4.4
ikisini ayrı raporlamak zorunda.

> **KALDIRILAN MEKANİZMA (2026-12-27):** bu kuraldan önce tetikleyiciye özel bir susturma vardı
> — hatırlatmadan sonra 72 saat daha yanıt gelmezse o (öğrenci, tetikleyici) çifti atlanıyordu.
> Kaldırıldı: küresel kural onu kapsıyordu (6. güne karşı 7. gün), girdisi senaryo betiklerince
> temizlenen bir tabloydu, hiç testi yoktu, ve en önemlisi YALNIZCA tetikleyici kanalını
> kapatıp Günlük Kontrol'ü açık bırakarak aşağıdaki asimetriyi üretiyordu.
> `reminder_sent_at` korundu — hatırlatmanın tetikleyici başına bir kez gönderilmesini o sağlar.

### 3.4. Bayat buton basışları

WhatsApp eski mesajların butonlarını geri çekmeye izin vermediği için her eski buton süresiz
basılabilir. Bir buton, ait olduğu akış adımı `pending_flow_step` olduğu sürece geçerlidir;
adım kapandığında ya da üzerine yazıldığında **bayatlar**.

Bayat basış **eylemi çalıştırmaz** (akış otoritedir) ama karşılıksız da kalmaz:

| Basılan | Karşılık | Hız sınırı |
|---|---|---|
| Durdurma niyeti taşıyan buton | Yol gösteren metin (çıkış ifadesi + ara verme) | **sınırsız** |
| Diğer bilinen butonlar | "Bu seçenek önceki bir mesaja ait" (akış açık/kapalı iki metin) | oturumda bir kez |

Çıkış niyetinin sınırsız olması bilinçli: bir rıza talebini "bu oturumda zaten cevap verdim"
diye yutmak, jüri oturumu 01'in S1'inde bulunan arızanın aynısı olurdu.

Bayat basış bir **BASIŞTIR**: bir buton metnini elle YAZAN öğrenci geçmiş bir mesaja
dokunmuyor, o serbest metindir. Ayrım webhook'un `type` alanıyla yapılıyor.

## 4. Sessizlik durumları bir arada

| Durum | Tetikleyici | Günlük Kontrol | Sınav günü | Geri dönüş | Nerede kayıtlı |
|---|---|---|---|---|---|
| Geçici ara (7/14 gün) | durur | durur | **gider** | süre dolunca kendiliğinden | `silence_until` + olay tablosu |
| Süresiz sessizlik (akış içi buton) | durur | durur | **gider** | "Merhaba" ile | `silence_until` + olay tablosu |
| Mutlak çıkış (serbest metin + onay) | durur | durur | durur | "Merhaba" ile (T0 bağlamındaki çıkış hariç) | `mesaj_cikisi_at` + kaynak |
| **Yayın kapandı (sistem)** | durur | **durur** | gider | öğrenci yazarsa / faz sınırında | `$yayinKapali` — her gece türetilir |

Son satır 2026-12-27'de eklendi ve bir önceki sürümdeki **asimetriyi kapattı**: o sürümde
tetikleyici susturulduğunda Günlük Kontrol kanalı susmuyordu (iki kanal ayrı döngülerde
değerlendirildiği için). Artık her iki döngü de aynı bayrağa bakıyor.

Yayın kapanması **türetilmiş** bir durumdur, hiçbir yere yazılmaz — her gece taban çizgisinden
yeniden hesaplanır ve öğrenci dinleyen bir mesaj yazdığı an kendiliğinden kalkar.

> **AÇIK:** yayın şu an **haber vermeden** kapanıyor. Kapanış mesajı (`yayin_kapanis_v1`) Meta
> şablonu gerektirdiği için henüz yok — yani öğrenci sessizliği arızadan ayırt edemiyor.
> Bkz. `sessizlik-tasarimi-taslak.md` §6 karar #3.

## 5. Örnek akış: hiç materyal açmayan, hiç yanıt vermeyen öğrenci

| Zaman | Olay |
|---|---|
| Hafta 1 | Tetikleyici yok — T1 dönem başından ≥7 gün şartını bekler |
| Hafta 2, gün 0 | T1 mesajı (Normal faz metni) |
| gün 1-7 | Günlük Kontrol, gözlem günlerinde |
| gün 3 | 72 saat hatırlatması (tetikleyici başına bir kez) |
| **gün 7** | **Küresel sessizlik: tüm proaktif kanallar durur** |
| gün 8 – dönem sonu | Sessiz — öğrenci yazana kadar (ya da faz sınırı denemesine kadar) |
| 2027-04-10/11 | Sınav günü mesajı (vize) — sessizliği tanımaz |
| 2027-05-29/30 | Sınav günü mesajı (final) |

Önceki sürümde gün 6'da yalnızca tetikleyici susuyor, Günlük Kontrol dönem sonuna kadar devam
ediyordu; beyan yoksa bu haftada yedi mesaj demekti. Artık yedinci günde her şey birlikte
duruyor.

> Günlük Kontrol kanalının sıklığı hâlâ beyana bağlı ve beyan **yoksa kırpma uygulanmıyor**:
> `observed_days` her zaman yedi gün uzunluğunda üretildiği için beyansız öğrenci, yayın
> kapanana kadar haftanın yedi günü mesaj alır. Anket şu an fiilen boş olduğundan bu
> varsayılan davranıştır — küresel sessizlik bunu **sınırlıyor** (en fazla bir hafta) ama
> çözmüyor.

> Liste cold-start öğrenciler için de üretilir: bireysel veri yetmediğinde günler popülasyon
> taban çizgisinden tamamlanır. Yani hiç erişimi olmayan öğrencinin "gözlem günleri", onun
> kendi davranışıyla ilgili değildir.

## 6. Jüri oturumu 01'in cevaplarına etkisi

| Soru | Oturumdaki cevap | Bugünkü durum | Sonuç |
|---|---|---|---|
| S1 Özerklik | "Çıkış oranı neyi ölçüyor belirsiz" | Sessizlik dört ayrı duruma ayrıldı ve dördü de kayıtlı; bayat çıkış niyeti artık **ölçülebiliyor** (`yanit_tipi`) ve karşılıksız kalmıyor | Cevap **güçlendi**; 4.4 tek oran yerine dört kategorili tablo olarak yazılmalı |
| S2 Zarar | Önerilen eşik: "ardışık yanıtsız tetikleyici ≥3 → kanalı durdur" | Oturumda "sistem bunu zaten yapıyor" denmişti — o mekanizma 2026-12-27'de **kaldırıldı** ve yerini küresel sessizlik aldı | Eşik hâlâ gereksiz, ama sebebi değişti: artık **tek** bir sessizlik kuralı var ve o 7. günde ateşliyor |
| S2 Zarar (yeni yön) | "En az etkileşen öğrenci en çok mesajı alıyor" | Tetikleyici tarafında tersi doğru; ama Günlük Kontrol artık 7. günde duruyor | Yeni sınırlılık yumuşadı: müdahale bir mesajlık değil, **bir haftalık** |
| S3 Körleşme | "Tavan dışı kanallarla gerçek yük haftada 8'e çıkabilir, tetikleyici sussa bile Günlük Kontrol devam ediyor" | **Asimetri kapandı** — iki kanal aynı bayrağa bakıyor, yük en fazla bir hafta sürüyor | Cevap **güçlendi**; `null` varsayılanı hâlâ açık ama etkisi sınırlandı |
| S5 Zamanlama | "Gece hedefli satır sabaha karşı gidiyor" | Değişmedi — kuyrukta saat filtresi yok | Aynı kaldı |

## 7. Açık kalan ve kapanan açıklar

**Kapananlar (2026-12-27/28):**

| Açık | Nasıl kapandı |
|---|---|
| Geçmiş akışın butonuna basmak sessizce düşüyordu | Bayat basış sınıflandırılıyor (`yanit_tipi`), üç ayrı metinle karşılık veriliyor, çıkış niyeti hız sınırından muaf |
| Tetikleyici susuyor ama Günlük Kontrol susmuyordu | Küresel sessizlik; iki kanal da `$yayinKapali`'ya bakıyor |
| "Öğrencinin çıkış denemesi sistemi uyanık tutuyor" | Bayat çıkış niyeti ve çıkış ifadesi sessizlik sayacını **sıfırlamıyor** |
| Yanıt oranı göstergesi çıkış denemelerini yanıt sayıyordu | `yanit_tipi` ölçümü ayırıyor (operasyonel `replied_at` davranışına dokunulmadan) |

**Açık kalanlar:**

| Açık | Niçin önemli |
|---|---|
| **Yayın haber vermeden kapanıyor** | Kapanış mesajı Meta şablonu gerektiriyor; öğrenci sessizliği arızadan ayırt edemiyor |
| Beyan yoksa T0 gönderilmiyor ama Günlük Kontrol gönderiliyor | Tanıtılmamış bir sistemden günlük mesaj — küresel sessizlik süreyi bir haftaya indirdi, sorunu kaldırmadı. Anket hücresi enum'a uymazsa alan boş kalıyor ve import yalnızca uyarı sayacı artırıyor |
| Sıfır doz ulaşılamaz | `weekly_hours_available` enum'unda "hiç" değeri yok: asgari haftada 1, beyanın yokluğu azami 7 |
| Operatör susturma komutu yok | Etik kurula verilen "o öğrenci için gönderimi durdururuz" sözünün teknik karşılığı elle SQL |
| Sınav günü mesajı bayat kuyruk satırıyla bloke olabiliyor | Kodun kendi yorumu bunu "bilinçli bir tasarım kararı değil" diye kaydetmiş |
| T1'in akışı iki butonluk çıkmaz sokak | Engel teşhisi, destek butonu, doz merdiveni ve faz duyarlılığı yok — Bölüm 7'nin karşılıklılık iddiası T1'i kapsamıyor |
| `make senaryolar` dönem içinde veri siler | `DELETE FROM scheduled_message WHERE sent_at IS NULL` ve `UPDATE student_profile SET silence_until='2028-12-31' WHERE student_id<>2572` tüm öğrencileri etkiliyor |
