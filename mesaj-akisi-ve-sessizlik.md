# WhatsApp Yönlendirme Mesajı Sistemi — Mesaj Akışı ve Sessizlik Kuralları

> Bu belge `python/mesaj_akisi_raporu_docx.py` tarafından `mesaj-akisi-ve-sessizlik.md`
> kaynağından üretilir — elle düzenlenmez. Kaynak Markdown dosyası commit edilir; bir iddia
> değiştiğinde önce o dosya düzeltilir, sonra belge yeniden üretilir.
> Bütün iddialar 2026-12-26/27 tarihli oturumda KODDAN doğrulanmıştır; dosya ve satır
> numaraları o tarihteki hâli gösterir. Çelişkide KOD ESASTIR.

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
| T4 | Hafta 4/8/12 **ve** kümülatif erişim < kohort medyanı × 0,70 | Ön koşul: kohort eşiği > 1 erişim |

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

## 3. Sürekli durdurma — üç ayrı mekanizma

Kalıcı sessizlik tek bir şey değil; üç farklı mekanizma farklı sonuçlar üretir.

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

### 3.3. Tetikleyici susturması

Üçüncü mekanizma bir alan değil, **her gece yeniden türetilen** bir durumdur. Bir tetikleyici
gönderilip 72 saat yanıtsız kalırsa bir hatırlatma gider; hatırlatmadan sonra da 72 saat
yanıt gelmezse o (öğrenci, tetikleyici) çifti susturulur.

Hiçbir yere yazılmadığı için öğrenci herhangi bir mesaj yazdığında kendiliğinden kalkar:
gelen mesaj yanıtsız kayıtların tamamını "yanıtlandı" işaretler.

> Politika dar olmak üzere tasarlanmıştır — docblock'u açıkça "global bir susturma değil"
> der. Ancak **T1 öğrencisi için fiilen globaldir**: sıfır erişimli öğrencide öncelik sırasını
> her zaman T1 kazanır, susturma kontrolü kazanan üzerinde yapılır ve sonuç `continue`
> olduğu için alt öncelikli tetikleyicilere düşülmez. T4'ün koşulları sağlansa bile
> değerlendirme oraya hiç ulaşmaz.

## 4. Dört sessizlik durumu bir arada

| Durum | Tetikleyici | Günlük Kontrol | Sınav günü | Geri dönüş | Nerede kayıtlı |
|---|---|---|---|---|---|
| Geçici ara (7/14 gün) | durur | durur | **gider** | süre dolunca kendiliğinden | `silence_until` + olay tablosu |
| Süresiz sessizlik (akış içi buton) | durur | durur | **gider** | "Merhaba" ile | `silence_until` + olay tablosu |
| Mutlak çıkış (serbest metin + onay) | durur | durur | durur | "Merhaba" ile (T0 bağlamındaki çıkış hariç) | `mesaj_cikisi_at` + kaynak |
| Tetikleyici susturması | durur | **devam eder** | gider | herhangi bir yanıtla | hiçbir yerde — türetilir |

Son satır bu belgenin en kritik bilgisidir: tetikleyici susturulduğunda **hatırlatıcı kanalı
susmaz**. İki kanal ayrı döngülerde değerlendirilir ve tetikleyici döngüsünün `continue`'u
Günlük Kontrol kararına dokunmaz.

## 5. Örnek akış: hiç materyal açmayan, hiç yanıt vermeyen öğrenci

| Zaman | Olay |
|---|---|
| Hafta 1 | Tetikleyici yok — T1 dönem başından ≥7 gün şartını bekler |
| Hafta 2 | T1 mesajı (Normal faz metni) |
| Hafta 2 + 3 gün | 72 saat hatırlatması |
| Hafta 2 + 6 gün | Tetikleyici susturulur |
| Hafta 3 – 14 | Tetikleyici yok; **Günlük Kontrol devam eder** |
| 2027-04-10/11 | Sınav günü mesajı (vize) |
| 2027-05-29/30 | Sınav günü mesajı (final) |

Günlük Kontrol kanalının sıklığı beyana bağlıdır ve beyan **yoksa kırpma uygulanmaz**:
`observed_days` listesi her zaman yedi gün uzunluğunda üretildiği için beyansız öğrenci
haftanın **yedi günü** mesaj alır. Anket şu an fiilen boş olduğundan bu, varsayılan
davranıştır.

> Liste cold-start öğrenciler için de üretilir: bireysel veri yetmediğinde günler popülasyon
> taban çizgisinden tamamlanır. Yani hiç erişimi olmayan öğrencinin "gözlem günleri", onun
> kendi davranışıyla ilgili değildir.

## 6. Jüri oturumu 01'in cevaplarına etkisi

| Soru | Oturumdaki cevap | Bu oturumda koddan doğrulanan | Sonuç |
|---|---|---|---|
| S1 Özerklik | "Çıkış oranı neyi ölçüyor belirsiz" | Sessizlik **dört ayrı duruma** ayrılıyor; üçü farklı alan, biri hiç kaydedilmiyor | Cevap **güçlendi**: 4.4 tek oran yerine dört kategorili tablo olmalı; olay tablosu bunu mümkün kıldı |
| S2 Zarar | Önerilen eşik: "ardışık yanıtsız tetikleyici ≥3 → kanalı durdur" | Sistem bunu **zaten** ve daha sıkı yapıyor: tek yanıtsız turdan sonra | Eşik **gereksiz**, protokolden çıkarılmalı |
| S2 Zarar (yeni yön) | "En az etkileşen öğrenci en çok mesajı alıyor" | Tetikleyici tarafında **tersi** doğru: dönem boyunca tek mesaj | Yeni sınırlılık: müdahale en kırılgan grupta **bir mesajlık** |
| S3 Körleşme | "Tavan dışı kanallarla gerçek yük haftada 8'e çıkabilir" | **Doğrulandı ve ağırlaştı**: beyan yoksa Günlük Kontrol haftada 7, tavanı yok, tetikleyici sussa bile devam ediyor | Cevap **zayıfladı**; `null` varsayılanı dönem başlamadan kapatılmalı |
| S5 Zamanlama | "Gece hedefli satır sabaha karşı gidiyor" | Değişmedi — kuyrukta saat filtresi yok | Aynı kaldı |

## 7. Bu oturumda ortaya çıkan yeni açıklar

| Açık | Niçin önemli |
|---|---|
| Beyan yoksa T0 gönderilmiyor ama Günlük Kontrol gönderiliyor | Tanıtılmamış bir sistemden günde bir mesaj. Anket hücresi enum'a uymazsa alan boş kalıyor ve import yalnızca uyarı sayacı artırıyor — dönem başlamadan sıfır olduğu doğrulanmalı |
| Sıfır doz ulaşılamaz | `weekly_hours_available` enum'unda "hiç" değeri yok: asgari haftada 1, beyanın yokluğu ise azami 7. Kanalı kapatmak ancak tüm mesajları kesen alanlarla mümkün |
| Geçmiş akışın butonuna basmak sessizce düşüyor | Webhook buton basışının **kimliğini** atıp yalnızca etiketini okuyor; bağlam olarak bugünkü akış adımı kullanılıyor. Eski bir "Mesaj göndermeyin" basışı tanınmıyor ve öğrenci hiçbir karşılık almıyor |
| Operatör susturma komutu yok | Etik kurula verilen "o öğrenci için gönderimi durdururuz" sözünün teknik karşılığı elle SQL |
| Sınav günü mesajı bayat kuyruk satırıyla bloke olabiliyor | Kodun kendi yorumu bunu "bilinçli bir tasarım kararı değil" diye kaydetmiş |
