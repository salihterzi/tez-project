# Kararlar

Projede verilmiş tasarım kararlarının tek dizini. **Tersten sıralı** (en yeni üstte).

Bu dosya kod yorumlarının yerini **almaz**: kodda 120 adet `(tarih, kullanıcı kararı)` notu
var ve onlar bağlamla birlikte okunduğu için daha değerli. Burası onların indeksi — "ne karar
verdik" sorusunu tek dosyadan cevaplamak için.

**Biçim:** karar · gerekçe · bedeli (varsa) · nerede uygulandığı.

---

## 2027-01-02

### Gerekçe/kalibrasyon CSV çıktıları repodan çıkarıldı — CRLF uyarısının kökeni de buydu

Kullanıcı sorusu: *"csv'leri yüklemeye gerek var mı, betik çalıştırınca tekrar
oluşturamaz mıyız?"*

**CRLF UYARISININ KAYNAĞI BULUNDU.** Depoda CR taşıyan tek dosya grubu `raporlar/*.csv`'lerdi;
sebebi Python'ın `csv` modülünün RFC 4180 gereği `\r\n` yazması (on betiğin hepsi
`csv.writer(f)` kullanıyor). `.php`, `.py`, `.md` — hepsi temiz LF. Bu depoda `core.autocrlf`
ayarlı değil ve `.gitattributes` yok, o yüzden uyarı yalnızca kullanıcının ortamında çıkıyordu.

**KARAR: CSV'ler izlenmiyor.** `/python/gerekce/raporlar/*.csv` ve
`/python/kalibrasyon/raporlar/*.csv` gitignore'a alındı, indeksten çıkarıldı.

**DÜNKÜ GEREKÇEM BUGÜN GEÇERSİZ — açıkça söylüyorum.** 2026-12-31'de bu dosyaları *"izlemeye
alın"* diye savunmuştum; o gün haklıydı, çünkü `t4_*.csv` üreticisi kayıp bir ölçümün tek
kalıntısıydı. Bugün üreticiler geri geldi **ve tam çağrıları yazılı** (`--ogrenci-sayisi 53431`,
`--pencere-basi/--pencere-sonu`) — korunması gereken şey artık çıktı değil, **üretici + çağrı**.
Üstelik commit edilen her türetilmiş dosya kaynağıyla sessizce çelişme riski taşıyor; bu oturumda
üç kez yaşandı (sınav günü payı, T3 sayıları, sürüm etiketi).

**SİLMEDEN ÖNCE DOĞRULADIM VE BİR İDDİAM ÇÜRÜDÜ.** `kurtarilan/` altındaki üç dosyanın artık
yeniden üretilebilir olduğunu söylemiştim. Restore edilen betikler aynı TABLO **yapısını**
üretiyor ama aynı **değerleri** üretmiyor:

| | `kurtarilan/` | Restore betik (bugün) |
|---|---|---|
| t4 TABLO 1, hafta 4 medyan | 1,0 / 1,0 / 4,0 | 0,0 / 0,0 / 0,0 |
| t3 TABLO 1, tetiklenen öğrenci-günü | **4.641** | **254.958** |

t4 farkı açıklanabilir (`--ogrenci-sayisi` olmadan koşulmuş, medyan 1). t3'teki **iki mertebelik**
fark açıklanamadı — o koşumun parametreleri bilinmiyor. **Dosyalar silinmedi**; `kurtarilan/`
gitignore kapsamı dışında bırakıldı ve künyesi bu bulguyla güncellendi.

**İZLENMEYE DEVAM EDENLER:** `*.md` tez metinleri (teze girecek düzyazı — diff'te değişmesini
görmek bir denetim sinyali), `OKUBENI.md`'ler (elle yazılmış), `kurtarilan/*`.

`csv.writer`'ları LF'e çevirmeye **gerek kalmadı**: izlenmeyen dosyaya git bakmıyor, CSV'ler de
standarda uygun kalıyor.

---

## 2027-01-01

### Madde 18 karara bağlandı — gündemin son maddesi kapandı

`YENIDEN_ETKINLESTIRME_KELIMESI` = "merhaba", kategori **H**. Tam kayıt:
`degisken_kararlari.md` madde 18; `method.md` §7.13 kapandı.

**NİÇİN TEK SÖZCÜK — yapısal.** Susturulmuş öğrenciye aktif şablon gitmediği için **basılacak
buton yok**; geri dönüşün tek yolu serbest metin. Platform kısıtı; sözcüğün SEÇİMİ ise muhakeme.

**SÖZCÜK ÖĞRENCİYE AÇIKÇA SÖYLENİYOR** — bu, riski de gerekçeyi de belirliyor:
*"Fikriniz değişirse 'Merhaba' yazmanız yeterli; mesajlar yeniden başlar."*

İki şey birlikte beyan edilecek: **(i)** düşük sürtünmeli sözcük bilinçli bir **geri
alınabilirlik** tercihidir (çıkış ucuzsa dönüş de ucuz olmalı — dürtmenin ucuz kaçınma ölçütünün
simetriği); **(ii)** bedeli **kazara etkinleştirmedir ve bir kez gerçekleşmiştir** (2026-12-10,
öğrenci 2572).

**"KALİBRE EDİLMEMİŞTİR" DEMEDİK** — madde 17'de yapılan hatayı tekrarlamamak için: ortada ölçek
yok, doğru ifade *"sözcük seçimi ölçüme dayanmamaktadır"*.

**Kodun iyi yaptığı şey kayda geçti:** `silence_until` ancak onay mesajı BAŞARIYLA gittikten
sonra temizleniyor (`wamid` kontrolü) ve mutlak sessizlik bayrakları da birlikte kalkıyor —
yoksa öğrenci onaydan sonra bir daha hiçbir yanıt alamazdı. Kapılar riski de sınırlıyor: yeniden
etkinleştirme yalnızca açık akış yokken ve sessizlik gerçekten aktifken çalışıyor.

**YENİ PİLOT ÖLÇÜM KALEMİ (TODO Z26):** kaç yeniden etkinleştirmenin kazara olduğu — öğrenci
"merhaba" yazdıktan sonra akışa devam etti mi, yoksa bir daha hiç yanıt vermedi mi. Veri hazır
(`oturum_mesaji` + sessizlik olay tablosu), yeni kolon gerekmiyor.

**§8 KATEGORİ SATIRI DÜZELTİLDİ:** `YAPISKAN_SON_VARYANT` madde 17'de E'ye taşınmıştı ama H
satırından çıkarılmamıştı — çıkarıldı, yerine `YENIDEN_ETKINLESTIRME_KELIMESI` eklendi. H = 8.

### Değişken gündemi TAMAMLANDI (18/18)

`reports/yeni-oturum-promptu.md`'deki 18 maddenin tamamı karara bağlandı. Kategori dağılımı
oturum başına göre:

| Kategori | Önce | Sonra |
|---|---|---|
| **I** (izi sürülemedi — savunulamaz) | **9** | **1** (`VARSAYILAN_SAAT`) |
| **E** (taksonomik) | 4 | 5 |
| **H** (muhakeme, etiketli) | 5 | 8 |
| **B** (formülden) | 2 | 1 *(ikizi üretimden çıktı)* |

Bu oturumda kapatılan maddeler: 9 (`KISISEL_GUN_SAYISI`) · 11 (`GUNLUK_UST_SINIR`) ·
12 (`PASIF_ESIGI_GUN`) · 13 (`MIN_GOZLEM_ESIGI`) · 15 (`r`) · 16 (`T1_MIN_DAYS`) ·
17 (`YAPISKAN_SON_VARYANT`) · 18 (`YENIDEN_ETKINLESTIRME_KELIMESI`).

### Madde 16 ve 17 karara bağlandı — T1'in ayırt etme işlevi eşikte değil MERDİVENDE

**MADDE 16 · `T1_MIN_DAYS_SINCE_TERM_START` = 7 — değer, kategori ve kod DEĞİŞMEDİ.** Yalnızca
`method.md` §5.4'teki yanlış iddia düzeltildi. Orada *"dönem başında herkese T1 gitmesin diye bir
bekleme"* yazıyordu; ölçüm çürüttü: 2024/2'de **7. günde öğrencilerin %99,3'ünün** hiç erişimi yok
(gün 14: %98,9 · gün 21: %98,8 · gün 28: **%77,2**). Eşik kitlesel gönderimi engellemiyor, bir
hafta erteliyor. Kategori **D** kaldı — T2 ufkuyla hizalama gerçek bir yapısal karar.

**DOĞRU ÇERÇEVE: eşik ayırt etmiyor, MERDİVEN ayırt ediyor.** T1 tek seferlik uyarı değil, haftalık
tavan 1 altında işleyen üç basamaklı tırmanma: 2. hafta davet → 3. hafta davet → **4. hafta engel
sorusu** ve orada yapışkan. 2. haftada herkese gitmesi kusur değil işlev — o noktada "henüz
başlamadın" herkes için doğru ve ileti bir **davet**.

**MATERYAL ERİŞİLEBİLİRLİĞİ DE ÖLÇÜLDÜ — önceki endişem dayanaksızmış.** "Dersleriniz erişime
açık" cümlesinin yanlış olabileceğini söylemiştim; değilmiş: **22 materyal tipi dönemin 8. gününde**
açılıyor, Canlı Ders Kayıtları / Sorularla Öğrenelim dönem başından **önce** (gün −7), Kitap gün −3.
Canlı Ders (canlı oturum) ise gün 21. Ayrıca dönemin en çok kullanılan materyali **çıkmış sınav
soruları** (742.950 olay, 31.859 öğrenci) — canlı ders kayıtlarının üstünde.

**MADDE 17 · `YAPISKAN_SON_VARYANT` — kategori H DEĞİL, E.** Kullanıcının *"bu bir parametre mi,
bir değer mi alıyor?"* sorusu çerçeveyi düzeltti: **bir eşik değil küme üyeliği**
(`[T1 => true]`), kalibre edilecek ölçek yok.

T1'in üçüncü iletisi *"**birkaç kez yazdık** ama henüz başlamamışsınız"* diyerek **geçmişe atıf
yapıyor**. Başa dönmek, geçmişi hatırladığını söyleyen sistemin ertesi hafta hatırlamamış gibi
davranması demek — **metnin kendi iddiasıyla çelişir**. Yapışkanlık seçilmiş bir ayar değil,
varyant 3'ün ne olduğundan çıkan sonuç. Küme üyeliği de türetilmiş: T2/T3/T4'ün varyantları
tırmanma değil farklı ÇERÇEVELER, onlarda başa dönmek tutarsızlık yaratmıyor.

**§7.13'ün "alternatifi denenmedi" çerçevesi GEÇERSİZ:** alternatif denenmemiş değil, **denenebilir
değil.** Madde §7.13'ten **§5.6**'ya taşındı; §8'de **E sayımı 4 → 5**.

**Yanıt vermeyen öğrenciyi etkilemiyor:** yapışkanlık yalnızca yanıt verende bağlıyor; hiç yanıt
vermeyende küresel sessizlik (7 gün) yayını kapatıyor.

### `r` = 0,65 karara bağlandı — tezde NOKTA değil BANT; betik taşındı ve kaybolan çıktısı düzeltildi

Değişken gündeminin 15. maddesi. Kullanıcı sorusu *"bu değer olmazsa müdahale kısmında bir şey
olur mu?"* belirleyici oldu. Tam kayıt: `degisken_kararlari.md` madde 15.

**MÜDAHALEYE ETKİSİ YOK — doğrulandı.** `r` ve `did_etkisi()` yalnızca `saptanabilir_etki.py`
içinde geçiyor; hiçbir üretim kodu okumuyor (PHP, cron betikleri, kuyruk, tetikleyiciler). Kime,
ne zaman, hangi metnin gideceği bu değerden bağımsız. Bu madde **değerlendirme** bölümünün
sınırlılığıdır.

**KARAR: BANT RAPORLANACAK.** 60 gönüllü + 1:3 eşleşmede MDE, r ∈ {0,50; 0,65; 0,80} için
**0,42 / 0,35 / 0,26**. Nokta tahmine bağlanmak, varsayımı sonucun kendisi gibi göstermek olurdu.

**İKİ İDDİA AYRILDI** — maddenin asıl kazanımı bu:
- **Tasarım sıralaması r'den BAĞIMSIZ** (eşlenmiş kohort her r değerinde randomize koldan daha
  küçük etkileri saptıyor) → "niçin randomizasyon değil" savunması sağlam.
- **Mutlak MDE tamamen r'ye bağlı** → "60 gönüllüyle 0,35 saptanır" cümlesi bant olmadan
  savunulamaz.
- **r güce etki eder, YANLILIĞA etmez:** yanlış r sonucu yanlış yapmaz, çalışmayı gereğinden
  küçük yapar. Somut risk: gerçek r 0,50 ise 0,35'lik bir etki kaçırılır ve "etki yok" denir.

**BETİK TAŞINDI: `python/` kökü → `python/gerekce/`.** Z11 kuralı: tezde geçecek numaralı tablo
üretiyor, koda hiçbir sabit taşımıyor.

**VE KAYBOLAN BİR ÇIKTI DAHA BULUNDU.** `PROJE_KOKU = Path(__file__).resolve().parent.parent`
satırı, betik `python/` kökündeyken bir üst dizine FAZLA çıkıyordu: CSV konteynerin
`/var/saptanabilir_etki.csv` yoluna, yani **mount'un DIŞINA** yazılıyordu ve konteyner yeniden
oluşturulunca kayboluyordu. Diskte doğrulandı (`/var/` altında vardı, `/app/var/` altında yoktu).
Bu, oturum boyunca kovaladığımız "kaybolan çıktı" deseninin aynısı; çıktı artık
`gerekce/raporlar/` altına gidiyor.

**Tez metni üretimi eklendi** (dört paragraf, ölçülen değişkenlerden): bandı, tasarım
bağımsızlığını, güç↔yanlılık ayrımını ve dönem etiketleme tuzağını taşıyor. `ESLESME_ORANI = 3`
sabiti eklendi — ilk yazımda var olmayan bir sabite (`ORAN_1_N`) atıf yapmıştım, koşumda yakalandı.

### `MIN_GOZLEM_ESIGI` = 4 karara bağlandı; ölü ikizi her yerden işaretlendi

Değişken gündeminin 13. maddesi. Kullanıcı kararı: önce ölçüm, sonra *"hiç kullanılmıyor ise her
yerden silelim, kavram karmaşası yaşamayalım."* Tam kayıt: `degisken_kararlari.md` madde 13.

**ÖNCE BİR DÜZELTME: koşul bu sabit için SAĞLANMIYOR.** `MIN_GOZLEM_ESIGI` **kullanılıyor** —
gün modelinin popülasyon yedek havuzunu o kuruyor (`gun_hibrit.py:293`). Ölçülen şey *değerinin*
çıktıyı değiştirmediğiydi, sabitin ölü olduğu değil. Silinseydi havuz tanımı fiilen "≥ 1 olay"a
(47.038 öğrenci) dönerdi — bu veride çıktı değişmezdi ama bir **davranış değişikliği** olurdu ve
pilot popülasyonunda sonucu bilinmiyor. **Silinmedi**, kategori **I → H** yapıldı.

**ÇIKTIYA DUYARSIZ — ÖLÇÜLDÜ.** Eşik 1'den 10'a tarandı: havuz **47.038 → 33.192** (eşik başına
%3–4) ama **popülasyon top-7 gün sıralaması üç fazda da, sekiz eşik değerinin hepsinde birebir
aynı.** Yani eşik kestirimi değil yalnızca havuzun tanımını etkiliyor.

§7.12'nin gerekçesi yanlıştı, sonucu doğruydu: *"eşik 3 ya da 5 olsaydı havuz büyüklüğü pratikte
aynı kalırdı"* diyordu — havuz büyüklüğü aynı kalmıyor; değişmeyen şey sıralama.

**ASIL İŞ: ÖLÜ İKİZ `MIN_FAZ_GOZLEM_ESIGI` HER YERDE İŞARETLENDİ.** Kavram karmaşasının kaynağı
buydu: sabit 2026-12-30'da üretimden çıkmış (sürekli saat kestirimi bırakıldı) ve **çalışan hiçbir
kodda geçmiyor**, ama `method.md` onu hâlâ **canlı bir sabit gibi** sunuyordu:

- §1 envanterinde satırı vardı (`:242`, kategori **B**) → üstü çizildi, "üretimde değil" kondu
- §8'in kategori **B sayımı 2 → 1** (yalnızca MDE kaldı)
- §4.1 başlığı + §3 taşınabilirlik satırı "tarihsel kayıt" olarak işaretlendi
- Kod yorumları: `gun_hibrit.py` (×2), `kalibrasyon/dilim_esigi.py`, `src/Enum/GozlemYontemi.php`
  → "EMEKLİ" ibaresi ve §4.1 atfı eklendi

**§4.1'İN TÜRETMESİ SİLİNMEDİ** — hâlâ yük taşıyor: `gun_esik.py` ve `dilim_esigi.py`, λ = n/(n+w)
formülünü **bilerek ödünç almadıklarını** o bölüme atıfla beyan ediyor (§4.3, 2. uyarı) ve emekli
saat modeli tezde yöntem karşılaştırması için duruyor. Gerekçe silinseydi o iki beyan dayanaksız
kalırdı. §4.1 artık "üretimde değil ama gerekçe olarak canlı" diye açıkça etiketli.

**Kategori dağılımı: I sınıfı 2 → 1.** Geriye yalnızca `VARSAYILAN_SAAT` kaldı. Oturum başında
dokuzdu.

### `PASIF_ESIGI_GUN` = 14 karara bağlandı — kategori I → H, "muhakeme yeter"

Değişken gündeminin 12. maddesi. Tam kayıt: `degisken_kararlari.md` madde 12, tartışma
`method.md` §7.4.

**§7.4'ÜN SORUSU CEVAPLANDI.** Madde *"`current_state` analizde kullanılacak mı — kullanılmayacaksa
eşik tezde hiç geçmez"* diye soruyordu. Kullanılmıyor: `make olcum` ve `olcum_raporu.py`
`current_state`'e hiç bakmıyor, `PASİF` hiçbir raporda geçmiyor.

**DAHA FAZLASI — eşiğin BUGÜN HİÇBİR DAVRANIŞA ETKİSİ YOK.** `current_state`'i okuyan tek
davranışsal yer M1'in yeniden sorulma kapısı (`StudentProfileRepository:58`) ve o kapı yalnızca
`!= 'AKTİF'` diye bakıyor. `gecenGun >= 14` olan her öğrencide T2 (eşik 7) zaten tetiklenmiş
olduğundan, bu eşik olmasaydı etiket `Yavaslayan` olurdu — **ikisi de `!= AKTİF`**. Yani sabit
bir etiketi değiştiriyor, kararı değil.

**Kategori tercihi:** J (teknik, sonuca etkisiz) önerildi, kullanıcı **H**'yi seçti. Gerekçe
kayda yazıldı: kalibre edilmemiş bir sabiti beyan etmek atlamaktan güvenlidir; ayrıca tezde
`PASİF` kademesinden söz edilirse "bu durumu nasıl tanımladınız" sorusu gelir.

**KOŞULLU YENİDEN AÇMA KAYDA GEÇTİ** (madde 12, sınırlılık 2 + kod yorumu): `current_state`
analizde **sonuç değişkeni** olarak kullanılırsa ("pasifleşme oranı düştü mü") 14 bir müdahale
parametresi değil **ölçüm tanımı** hâline gelir. Bu, sessizce gerekçesiz bir ölçüm tanımına
dönüşmesini engellemek için yazıldı.

**YAN BULGU — `gecenGun` takvim gününe normalize EDİLMİYOR.** `$today->diff($sonErisim)->days`
tam 24 saatlik blok sayıyor, yani hem T2 hem bu eşik son erişimin SAATİNE göre yarım gün
kayabiliyor. Sessizlik tabanında 2026-12-28'de düzeltilen tuzağın aynısı; burada **düzeltilmedi**
çünkü bu sabitin etkisi yok — ama T2 için de geçerli olduğu kod yorumuna ve madde 12'nin 3.
sınırlılığına yazıldı.

**Kategori dağılımı:** I sınıfı **3 → 2** (`VARSAYILAN_SAAT`, `MIN_GOZLEM_ESIGI`), H sınıfı 6 → 7.

### `GUNLUK_UST_SINIR` = 10 karara bağlandı — kategori I → H, "muhakeme yeter"

Değişken gündeminin 11. maddesi. Kullanıcı önce *"ölç sonra bakalım"*, ölçümden sonra
**"muhakeme yeter"** dedi. Tam kayıt: `degisken_kararlari.md` madde 11, tartışma
`method.md` §7.5.

**ÖLÇÜM ÖNCEKİ TEŞHİSİ ÇÜRÜTTÜ.** §7.5 *"haftalık tavan 1 + Günlük Kontrol 7/hafta → günde 10'a
erişmek pratikte imkânsız, muhtemelen güvenlik valfi"* diyordu. Akıl yürütme sayacın PROAKTİF
mesajları saydığını varsayıyordu; oysa sayaç oturum içindeki **iki yönlü diyaloğu** sayıyor.

`oturum_mesaji`'nden ölçüldü (23 oturum-gün, tek öğrenci, test verisi): **en uzun oturum-gün tam
10**, aşan yok (uygulama çalışıyor). Sınıra değen oturum **kesilmedi, kendi kapanışıyla bitti**;
ayrıştırması temiz akış **7** mesaj + öğrencinin hatalı adımları **3**. Yani 10 bir güvenlik valfi
değil, en uzun meşru akışın üstüne **üç hatalı adım** payı bırakan DAR bir tavan. Bir hatalı adım
daha olsaydı akış kapanış iletisini göremeden kesilecekti.

**BİRİM NETLEŞTİRİLDİ — belgelerin hiçbirinde tam yazılı değildi.** Sayaç İKİ sınırla birden
sıfırlanıyor: `gunlukMesajSayisi()` gün değişince 0 döndürüyor (tarih karşılaştırması), ve
`oturumuBaslat()` her proaktif gönderimde 1'e çekiyor. Etkin sınır **oturum-gün başına 10**.
Docblock yalnızca GÜNÜ, `KARARLAR.md`'nin 2026-10-28 kaydı yalnızca OTURUMU söylüyordu —
**ikisi de yarım doğruydu.** Tablodaki 14 mesajlık "oturum" da bundan kaynaklanıyor: yedi güne
yayılmış, hiçbir gün 10'u geçmemiş.

**DOCBLOCK'TA AYNI GÜN GERİ ALINMIŞ BİR DURUM ANLATILIYORDU.** Sabitin notu *"sabit buraya taşındı
ki iki taraf aynı kaynağı kullansın"* diyordu; oysa `KARARLAR.md` aynı gün *"Proaktif mesaj günlük
sınırdan muaf — aynı gün eklenen dispatcher kontrolü kaldırıldı"* kaydını da tutmuş. Kodda
doğrulandı: `DispatchScheduledMessagesCommand` `gunlukSiklikUygunMu()`'yu **çağırmıyor**, sınırı
yalnızca webhook uyguluyor. Docblock buna göre düzeltildi.

**DÜZELTTİĞİM KENDİ AŞIRI İDDİAM:** önce *"adı yanlış, 28 Ekim'den beri günlük değil oturumluk"*
demiştim. Fazla keskindi — gün sıfırlaması da gerçek. Doğrusu: ikisi birden, hangisi önce gelirse.

**YAPILMADI, BEYAN EDİLDİ:** alan adı (`daily_message_count`) ve sabit adı (`GUNLUK_UST_SINIR`)
oturum sıfırlamasını söylemiyor. Yeniden adlandırma migration gerektirdiği için yapılmadı;
docblock'lara ve madde 11'in 3. sınırlılığına yazıldı.

**Kategori dağılımı:** I sınıfı **4 → 3** (`PASIF_ESIGI_GUN`, `VARSAYILAN_SAAT`,
`MIN_GOZLEM_ESIGI`), H sınıfı 5 → 6.

### Kayıp iki üretici betik geri geldi — T4 birebir üretti, T3'ün sayıları DÜZELTİLDİ

Kullanıcı `t3_dusus_orani.py` ve `t4_kohort_orani.py`'yi geri getirdi. İkisi de 2026-12-29'da
yazılmış, commit edilmedikleri için kaybolmuş ve iki gün `method.md` §7.2/§7.9'da "üretici yok"
borcu olarak taşınmıştı. Kullanıcı kararı: *"özgün betik kalibrasyon olarak kalsın, yeni
oluşturduğunu silebilirsin."*

**YAPILANLAR**
- İkisi de `python/betikler/` → **`python/kalibrasyon/`** altına alındı (o dizin 2026-12-31'de
  emekliye ayrılmıştı); `python/betikler/` kaldırıldı. Dizin tahminim doğru çıktı — kayıtlar
  `python/kalibrasyon/` diyordu ama o dizin betikler kaybolduğunda var bile değildi.
- Çıktılar `python/var/` (gitignore) yerine **`kalibrasyon/raporlar/`** altına yönlendirildi.
  Kaybın zemini tam olarak buydu.
- **Benim 2027-01-01'de yazdığım `gerekce/t4_kohort_orani.py` ve çıktıları SİLİNDİ.** Tek sabit
  için iki üretici, bu projede üç kez sapma üretmiş desen; üstelik benimkinin sonuç penceresi
  yanlıştı (7 gün ↔ özgününde dönem sonu).

**HER İKİSİ DE TAM ÇAĞRI GEREKTİRİYOR — öntanımlı koşum beyan edilen sayıları ÜRETMEZ.** Bu,
kayda geçmesi gereken asıl bulgu:

| Betik | Zorunlu bayrak | Olmadan |
|---|---|---|
| `t4_kohort_orani.py` | `--ogrenci-sayisi 53431` | medyan 20, 0,50'de %37,0 / 1,56× / %57,9 |
| `t3_dusus_orani.py` | `--pencere-basi 2025-03-03 --pencere-sonu 2025-05-25` | 146 günlük aralık, %15,2 / %53,5 / 1,50× |

**T4 BİREBİR ÜRETTİ.** `degisken_kararlari.md` md. 2'deki beş satırın tamamı: %29,7/1,68× ·
%32,8/1,67× · %38,9/1,63× · %44,4/1,57× · %49,5/1,52×. Borç kapandı.

**T3 ÜRETEMEDİ VE SAYILARI DEĞİŞTİRİLDİ (kullanıcı kararı).** Betiğin kendi doğrulama kontrolü
düştü. Pencere bayrakları eklendikten sonra (kırpma MATRİS üzerinde yapılıyor, yoksa 21 günlük
geçmiş şartı pencerenin dışından beslenir) iki ardışık kuralın öğrenci payı %41,0 ↔ beyan edilen
%41,7 düzeyine geldi, ama tek yarılanmanın öğrenci payı 30 puan uzak kaldı (%65,1 ↔ %95,1) ve
öğrenci sayısı 654 fazla (49.440 ↔ 48.786) — popülasyonda belgelenmemiş bir süzgeç farkı var.

| Kural | Eski (beyan) | **Yeni (betikten)** |
|---|---|---|
| Tek yarılanma | %55,4 · %95,1 · 1,37× | **%51,9 · %65,1 · 1,44×** |
| İki ardışık | %12,1 · %41,7 · 1,71× | **%13,0 · %41,0 · 1,60×** |

**İDDİA DEĞİŞMEDİ:** iki ardışık kural hâlâ tek kuralın dörtte biri kadar tetikleniyor ve
kaldıracı daha yüksek. Güncellenen yerler: `DailyTriggerEvaluator` T3 docblock'u,
`method.md` §2.1 ve §7.9, kuramsal çözümleme §4.2.

**YENİ AÇIK BORÇ — reddedilen iki alternatifin üreticisi YOK.** `t3_dusus_orani.py`'nin
`YAPILAR` listesi yalnızca `tek` ve `iki_ardisik` içeriyor; "kendi haftalık ortalamasının altı"
(%68, kaldıraç 1,22) ve "koşul 7 gün üst üste" (%89,8) hiçbir betikten üretilemiyor. §2.1 bu iki
satırı *"türetmeyi savunulabilir kılan asıl ayrıntı"* diye sunuyor — yani eksikliği hafif değil.
Düzeltmesi ucuz: `YAPILAR`'a iki yapı eklemek, yeni analiz gerekmiyor.

**DÜZELTTİĞİM KENDİ HATAM:** bu oturumda *"`t3_dusus_orani.py` hiçbir şey taşımıyor,
arşivlenebilir"* demiştim. Yanlıştı — madde 1'in "oran taraması tezde raporlanmayacak" kararına
bakıp yalnızca ORANI görmüşüm; aynı betiğin §2.1'in YAPI tablosunu da ürettiğini atlamıştım.
Oran gerçekten kaldırılabilir (kategori D, tanımsal), yapı kaldırılamaz.

### Z24 BAĞLANDI: pencere 14, kişisel gün sayısı her fazda 4 — üretime alındı

Kullanıcı kararı: *"z24'ü bağla."* İki sabit birlikte değişti, ikisi de FAZ atamasını ya da
liste bileşimini etkilediği için sürüm kolonları yükseltildi.

**KOD**
- `DonemTakvimi.sinav_oncesi_pencere_gun`: **varsayılanı KALDIRILDI** (`int = 7` → `int`).
  Kusurun kaynağı sessiz mirastı; artık vermeyen kod `TypeError` ile düşer (doğrulandı).
- `BAHAR_2024_TAKVIMI`: artık açıkça `sinav_oncesi_pencere_gun=14`. Sınav öncesi faz
  başlangıcı 2025-04-12 → **2025-04-05**.
- `KISISEL_GUN_SAYISI`: `{3, 4, 4}` → `{4, 4, 4}`. **Sözlük skaler yapılmadı**, faz anahtarları
  duruyor: N = 5 basamağında ayrım yeniden gerekçeli hale gelir.
- `HESAP_SURUMU`: gün modeli 3 → **4**, dilim modeli 1 → **2**.

**YEDEK:** `yedek_z24_20270101` (53.431 satır; `observed_days` + üç `observed_time_window_*`
+ üç `_yontem` kolonu).

**KOŞUM (üretim)**

| Tablo | Önce | Sonra |
|---|---|---|
| `gun_tahmini_gecmisi` bireysel pay | %14,8 (s3) | **%16,4** (s4) |
| `dilim_tahmini_gecmisi` bireysel pay | %57,7 (s1) | **%58,8** (s2) |
| `student_profile` güncellenen | — | 53.431 + 53.431 satır |

Dilim modeli `--zorla` ile koşuldu (yöntem geçişi; cron'da ASLA kullanılmaz). Bekçi sorgusu
temiz: kolonlarda yalnızca dört dilim başlangıcı var.

**BEKLENEN ETKİ GERÇEKLEŞTİ — ve bir TAKAS içeriyor.** `normal_hafta`'nın 4. sırası artık
bireysel (10.688 öğrenci; önceden tasarım gereği **0**). Sınav fazlarında 3. sıra bireysel
sayısı 12.484 → **15.399** (ara sınav), çünkü pencere iki katına çıkınca daha çok öğrenci
`GUN_MIN_FAZ_GOZLEM_ESIGI` eşiğini geçiyor. **Ama `normal_hafta`'nın 3. sırası 17.419 →
13.309'a düştü:** sınav öncesi fazları 14 gün daha uzayınca o günler `normal_hafta`'dan
ALINDI, dolayısıyla normal haftada öğrenci başına gözlem azaldı. Net pay yine de yükseldi
(%14,8 → %16,4).

**POPÜLASYON SIRALAMASI DEĞİŞTİ (`normal_hafta`):** Perşembe ile Cuma yer değiştirdi —
s3: Pazartesi · Salı · **Cuma** · Çarşamba · **Perşembe** → s4: Pazartesi · Salı · **Perşembe**
· Çarşamba · **Cuma**. Değişiklik 3. sırada, yani `KISISEL_GUN_SAYISI = 4`'ün İÇİNDE. Sınav
fazlarının sıralaması değişmedi.

**SINAV GÜNÜ PAYLARI ÜÇÜNCÜ KEZ DEĞİŞTİ — sebebi PAYDA.** `gun_ekseni.py` TABLO 2 artık
%20,2 / %21,3 basıyor (önce %26,6 / %27,7). Sınav günü olay sayısı AYNI (288.004 / 289.270);
değişen, fazın kendisinin iki katına çıkması. Üç rakam da doğru, farklı pencere tanımlarının
rakamı: **7 günlük pencerede %26,6 / %27,7 · 14 günlük pencerede %20,2 / %21,3.** Tezde
geçecek olan, üretimin pencere tanımıyla ölçülendir.

**İP-F'İN SONUCU DEĞİŞMEDİ** (`ipf_sinav_gunu_elemesi.py` TABLO 3 yeniden koşuldu): sınav
günleri dâhil edilince popülasyon dilimi her iki sınav fazında da hâlâ **Gece**, hariç
tutulunca **Öğleden sonra** — on saatlik fark. Yani İP-F pencere değişikliğine **dayanıklı**.

**BETİKTEKİ SABİT SÜRÜM NUMARASI DÜZELTİLDİ:** `gun_ekseni.py`'nin çıktısı "gün modeli
(sürüm 3)" diye SABİT yazıyordu ve Z24 ile saptı. Artık üretim modülünden okunuyor
(`_gm.HESAP_SURUMU`); sürüm etiketlerine 4 eklendi.

**HENÜZ YENİDEN KOŞULMADI:** `kalibrasyon/gun_esik.py` (`GUN_MIN_FAZ_GOZLEM_ESIGI` = 10 yeni
pencerede doğrulanmalı — ayrıca o betik hâlâ yalnız materyal kullanıyor ve sınav günü filtresi
YOK, yani üretimden geri kalmış durumda), `dilim_esigi.py`, `t2_esik.py`. `TODO.md` Z25.

### Betikler koşunca teze yazılacak metni de üretiyor

Kullanıcı isteği: *"betik çalıştığında sonucu cümleye de dökebilir miyiz?"*

`_ortak.tez_metni_yaz()` eklendi: betiğin ÖLÇTÜĞÜ değişkenlerden kurulmuş tez paragraflarını
hem ekrana basıyor hem `raporlar/<ad>.md` olarak yazıyor. Dosyanın başına "bu dosya elle
yazılmadı, düzeltme betikteki şablona yapılır" uyarısı konuyor.

**Niçin betik üretiyor, elle yazılmıyor:** bu projede elle taşınan sayı dört kez kaynağından
saptı; 2026-12-31'de sınav günü payı iki farklı kümeden iki farklı sayı olarak dolaşıma girdi
ve iki kayıt birbiriyle çelişti. Cümle, ölçümün YANINDA değil ölçümDEN üretilirse sapamaz —
betik yeniden koşulduğunda cümle de kendiliğinden güncellenir. Paragraflar f-string ile
kuruluyor; sabit sayı gömülürse yardımcının bütün anlamı kalkar (docblock'ta yazılı).

**Üslup:** TDK + APA-7 — ondalık virgül, binlik nokta (`vir(..., binlik=True)`, yeni seçenek),
edilgen kuruluş, **"dürtme/nudge" asla**.

**İki betikte uygulandı:** `sinav_oncesi_pencere.py` (4 paragraf) ve `kisisel_gun_sayisi.py`
(4 paragraf). Diğer dört gerekçe betiği ile dört kalibrasyon betiği henüz üretmiyor.

**METİN ÜRETİLİRKEN BİR HATA YAKALANDI VE KAYITLAR DÜZELTİLDİ.** Paragrafı kurarken N = 5'in
hangi n'de tabanı geçtiğini faz kırılımında yazmam gerekti ve ilk sürüm fazların en büyüğünü
alıp tek sayıya indirgiyordu. Gerçek dağılım: `ara_sinav_oncesi` **12**, `final_oncesi` **12**,
`normal_hafta` **20**. Önceki kayıt *"n = 12'de geçiyor"* diyordu — `normal_hafta` için
YANLIŞTI. Düzeltildi (bu dosya, `method.md` §7.14, `TODO.md` Z24).

**Bu düzeltme sonucu da NİTELEDİ:** faz ayrımı üretim eşiğinde (n = 10) desteklenmiyor ama
**bir basamak yukarıda beliriyor** — N = 5 sınav fazlarında 12, normal haftada 20 gözlem
istiyor. Yani üretimdeki 3/4 ayrımı **yanlış yönde değil, yanlış eşikte** tanımlanmış ve özgün
gerekçesi ("sınav öncesinde etkinlik daha dar bir gün kümesine toplanır") N = 5 basamağında
kısmen doğrulanıyor. Betiğin karar çıktısı artık bunu da basıyor.

**Çalışma anı hatası:** `ust_n_faz`, kullanıldığı karar satırından SONRA tanımlanmıştı;
`ast.parse` geçti, betik koşumda `UnboundLocalError` ile düştü. CLAUDE.md'nin "runtime duman
testi — lint YETERSİZ" kuralının bir örneği daha; hesap karar satırından önceye alındı.

### Sınav öncesi pencere ve `KISISEL_GUN_SAYISI` için iki gerekçe betiği yazıldı

Kullanıcı isteği: *"gerekçelendirme için yöntemini belirterek bir betik oluştur… ardından
şimdilik 14 günmüş gibi davranıp 3 ve 4 ayrımı mantıklı mı onu gerekçelendirecek betik."*

**1. `gerekce/sinav_oncesi_pencere.py` — pencere 14 olmalı.**
Yöntem: **olaya hizalanmış blok karşılaştırması**; günler sınav tarihine göre hizalanıp 7'şer
günlük bloklara toplanıyor, ardışık bloklar oranlanıyor. Birim ayrı (öğrenci, gün), sınav
günleri bloklardan çıkarılmış.

| Geçiş | ara sınav | final |
|---|---|---|
| son hafta (−14 → −7 bloğu) | **1,85×** | **1,84×** |
| ikinci hafta (−21 → −14 bloğu) | 2,28× | 1,36× |
| arka plan sürüklenmesi (uzak blokların medyanı) | 0,87× | 1,29× |

**ÖLÇÜT SABİT SAYI DEĞİL, SINAVIN KENDİ SÜRÜKLENMESİ.** İlk sürüm ikinci haftayı sabit 1,15×
eşiğiyle kıyaslıyordu ve finali haksız yere geçiriyordu; düzeltildi. Ara sınavda ikinci hafta
sürüklenmenin **2,61 katı**, finalde **1,05 katı** — yani finalde ayırt edilemiyor.
**14'ün kanıtı esas olarak ara sınavdan geliyor; asimetri tezde beyan edilmeli.**

**METODOLOJİK TUZAK, BETİĞE GÖMÜLDÜ (TABLO 3).** Ölçüm önce GÜNLÜK seriyle yapıldı ve −12 ile
−5'te belirgin sıçramalar göründü; ikisi de **pazartesiye** denk geliyordu (sınavlar cumartesi
başlıyor, dolayısıyla −12 ve −5 zorunlu olarak pazartesi). Hafta sonu bu veride hafta içinin
~%58'i olduğu için o sıçramalar sınav yakınlığı değil hafta günü etkisiydi. Blok yöntemi
bunu yapısal olarak eliyor (her blokta her gün tam bir kez). TABLO 3 tuzağı gösteriyor ve
**kaldırılmamalı** — ölçümün kendi kontrolü.

**2. `gerekce/kisisel_gun_sayisi.py` — 3/4 ayrımı DESTEKLENMİYOR, tek değer 4.**
Yöntem: **iki boyutlu ampirik alt-örnekleme**, ölçüt **N'e özgü popülasyon taban çizgisi**.
Takvim 14 ile yeniden kuruluyor (kullanıcı kararı), üretim semantiği birebir
(`mat_sin_birlestir` + sınav günleri hariç, sürüm 3).

Üretim eşiğinde (n = 10) tabanı geçen en büyük N:

| Faz | üretimdeki | N* | sonuç |
|---|---|---|---|
| `normal_hafta` | 3 | **4** | üretim TEMKİNLİ — bir sıra daha kişiselleştirilebilir |
| `ara_sinav_oncesi` | 4 | **4** | doğrulandı |
| `final_oncesi` | 4 | **4** | doğrulandı |

**SABİT τ ÖLÇÜTÜ BİLEREK KULLANILMADI** — `gun_esik.py`'den tek farkı bu ve metodolojik
zorunluluk: taban N ile yükseliyor (%38,8 → %68,7), dolayısıyla τ = 0,70'i N = 2 ile N = 6'da
aynı eşik saymak farklı zorluktaki iki sınavı aynı notla değerlendirmek olurdu. "top_n = 7
başarısız" bulgusunun gerçek anlamı da buydu: bireysel örtüşme düşük olduğu için değil, taban
da yükseldiği için açık kapanmıştı.

**(N, n) ÇİFTİ BAĞIMSIZ SEÇİLEMEZ:** N = 5, n = 10'da üç fazda da tabanı geçemiyor. Geçtiği
en küçük n **faza göre değişiyor**: `ara_sinav_oncesi` ve `final_oncesi` için **12**,
`normal_hafta` için **20**. Betik bu yüzden n'i sabitleyip N aramıyor, ikisini birlikte tarıyor.

**BU, FAZ AYRIMI HAKKINDAKİ SONUCU NİTELİYOR** (2027-01-01, tez metni üretilirken fark edildi;
ilk kayıt "n = 12'de geçiyor" diyordu ve `normal_hafta` için YANLIŞTI). Üretim eşiğinde
(n = 10) faz ayrımı desteklenmiyor — ama **bir basamak yukarıda beliriyor**: N = 5'e çıkmak
sınav fazlarında 12, normal haftada 20 gözlem gerektiriyor. Yani üretimdeki 3/4 ayrımı
**yanlış yönde değil, yanlış eşikte** tanımlanmış; yönü (sınav fazları daha yüksek) N = 5
basamağında gerekçeli hale geliyor ve özgün gerekçeyi ("sınav öncesinde etkinlik daha dar bir
gün kümesine toplanır") kısmen doğruluyor.

**ÜRETİM YÜKLEMİ KOPYALANMADI, EŞDEĞERLİĞİ DOĞRULANDI.** Tarama milyonlarca top-N çağırdığı
için `_top_n_gun`'un hızlı bincount eşdeğeri yazıldı; eşdeğerlik **varsayılmıyor**, açılışta
300 rastgele girdiyle sınanıyor ve saparsa betik düşüyor.

**HENÜZ HİÇBİR SABİT DEĞİŞTİRİLMEDİ** — ikisi de karar bekliyor (pencere 7 → 14 ve
`KISISEL_GUN_SAYISI` tek değer 4). İkisi de üretimde 53 bin satırlık yeniden koşum gerektiriyor.


## 2026-12-31

### Kalibrasyon ve gerekçe raporları kendi klasörlerine taşındı — ve İZLEMEYE ALINDI

Kullanıcı kararı: *"kalibrasyon ve gerekçe raporları da kendi klasörlerinde olmalı."*

**Önce:** on üç CSV `python/var/` altına yığılıydı; orası aynı zamanda cron loglarını
(`var/log/`), dönem içi ölçüm hattı çıktılarını (`var/olcum/`) ve simülasyon JSON'unu tutuyor —
yani hangi dosyanın hangi betikten çıktığı dizinden okunamıyordu.

**Sonra:** `python/kalibrasyon/raporlar/` (10 dosya) ve `python/gerekce/raporlar/` (3 dosya),
ikisinde de içerik dökümlü `OKUBENI.md`.

**YOL SABİT YAZILMADI:** `_ortak.rapor_dizini(__file__)` betiğin kendi konumundan türetiyor ve
dizini yoksa oluşturuyor. Gerekçe: betikler bu projede klasör değiştiriyor (`kohort_n_esik.py`
aynı gün kalibrasyon → gerekçe taşındı); elle yazılmış yol o taşımada saparak çıktıyı yanlış
klasöre yazardı.

**ASIL KARAR — BU DİZİNLER GITIGNORE'DA DEĞİL.** `python/var/` ignore edilmiş durumda, yeni
dizinler değil. Üç gerekçe: (i) dosyalar küçük, on üçü toplam ~43 KB; (ii) tezde geçecek
tabloları taşıyorlar; (iii) **`t4_kohort_orani.csv`, `t4_genis.csv` ve `t4_medyan.csv`, üreticisi
KAYBOLMUŞ bir betiğin tek kalan çıktısıdır** (`method.md` §7.2 — betik commit edilmediği için
diskten gitti). Aynı kayıp bir kez daha yaşanmasın diye bu dosyalar artık izleniyor; uyarı
`kalibrasyon/raporlar/OKUBENI.md`'ye ⚠ başlığıyla yazıldı.

**Koşumla doğrulandı:** üç gerekçe betiği yeniden koştu ve `/app/gerekce/raporlar/` altına yazdı;
kalibrasyon tarafında yol çözümlemesi `rapor_dizini()` doğrudan çağrılarak sınandı (iki betiğin
tam koşumu 200 tekrar × 53 bin öğrenci olduğu için yol testi tercih edildi).

**Yan bulgu — beyan edildi, düzeltilmedi:** `kohort_n_esik.py`, `gun_esik.py` ve `t2_esik.py`
**hiç dosya yazmıyor**, yalnızca ekrana basıyor. `/olcum` kuralı açısından boşluk: tabloları
tezde geçecekse kalıcı dosyaya yazmaları gerekir. İki `raporlar/OKUBENI.md`'ye ve `TODO.md`'ye
not düşüldü; kullanıcı kararı beklemeden değiştirilmedi.

### Sekiz betiğin istatistiksel yöntemi adlandırıldı ve formüllendirildi

Kullanıcı isteği: *"kalibrasyon ve gerekçelerde hangi istatistik yönteminin kullanıldığını ismini
ve basitçe formülünü de belirtmem gerekiyor ki tezde bahsedebilelim."*

Her betiğin docblock'una **YÖNTEMİN ADI (tezde böyle anılacak)** bloğu eklendi: yöntemin Türkçe
ve İngilizce adı, çekirdek formül, seçim ölçütü ve **NE DEĞİL** satırı. Toplu döküm
`reports/method.md` **§4.3**'te (tezden doğrudan alınabilecek iki tablo + "kullanılmayan
yöntemler ve niçin" tablosu); her satır betiğin kendi bloğuyla birebir, tek kaynak kod.

| Betik | Yöntem | Seçim ölçütü |
|---|---|---|
| `dilim_esigi.py` | Kip sınıfı tutarlılığı (alt-örnekleme) | popülasyon tabanını geçme noktası |
| `dilim_kayma.py` | Yarı-bölme vekil karşılaştırması | iki kestiricinin kesişimi |
| `gun_esik.py` | Top-N küme örtüşmesi (alt-örnekleme) | hedef oran τ = 0,70 |
| `t2_esik.py` | Tanı doğruluğu eşik taraması, sağ-sansür düzeltmeli | F1 tepesi |
| `gun_ekseni.py` | Betimsel oran, şans düzeyine göre | — |
| `kohort_n_esik.py` | Monte Carlo yeniden örnekleme | — (kısıt konmadı) |
| `sinav_gunu_tetikleyici.py` | Karşı-olgusal yeniden koşum | — |
| `ipf_sinav_gunu_elemesi.py` | Karşı-olgusal yeniden koşum + betimsel oran | — |

**BEYAN EDİLEN ORTAK ÖZELLİK: sekizinin hiçbiri hipotez testi kurmuyor, p-değeri üretmiyor.**
Hepsi yeniden örneklemeye ya da karşı-olgusal yeniden koşuma dayanıyor. Bu bilinçli: sorular
*"fark anlamlı mı"* değil, *"karar kuralı hangi noktada değişiyor"* biçiminde kurulmuş. Savunmada
"niye test yok" sorusu gelirse cevap budur ve §4.3'te yazılıdır.

**Kullanılmayan yöntemler de gerekçeleriyle yazıldı** (hipotez testi · ROC/AUC · sağkalım modeli ·
entropi/Gini · bootstrap güven aralığı) — bir yöntemin yokluğu, savunmada varlığı kadar sorulur.

**Dört uyarı §4.3'e kondu:** (i) alt-örnekleme **yerine koymadan** yapılır, bootstrap değil;
(ii) λ = n/(n+w) BLUP formülü yalnızca `MIN_FAZ_GOZLEM_ESIGI` içindir ve kategorik hedeflere
**bilerek ödünç verilmedi**; (iii) yüzde farkları **puan** olarak verilir, yüzde değişimi değil;
(iv) dairesel ölçüler düz çıkarmayla hesaplanmaz (22:00 ↔ 12:00 = **10 saat**, 14 değil).

**Doğrulama:** sekiz betiğin tamamı docblock düzenlemesinden sonra çalıştırılabilirliği
sınandı (import + `--help`); `php -l` karşılığı yetersiz olurdu.

### İP-F'in gerekçesi betiğe taşındı — üç iddia doğrulandı, iki sayı düzeldi

`python/gerekce/ipf_sinav_gunu_elemesi.py` (beş numaralı tablo). İP-F'in dayandığı sayılar
kod yorumlarında ve sohbette duruyordu; `/olcum` kuralı gereği taşındı. **Kapsam dilim
ekseni** — gün ekseninin karşılığı `gun_ekseni.py` TABLO 2-3'te, tekrarlanmadı.

**DOĞRULANAN ÜÇ İDDİA**

| İddia | Ölçüm |
|---|---|
| Sınav günleri dönemin %13,9'u (577.274 olay) | ✅ birebir |
| Popülasyon dilimi **Gece → Öğleden sonra**'ya geçiyor | ✅ her iki sınav öncesi fazında da |
| Fark **on saat** | ✅ `DILIM_BASLANGIC` üzerinden 22:00 ↔ 12:00 = 10 saat |

`normal_hafta`'da dilim **değişmiyor** — etki tam olarak sınav öncesi fazlarında.

**DÜZELEN İKİ SAYI**

1. *"günlük ortalamanın **beş katı**"* → ölçülen **5,8 katı** (sınav günü 144.318 olay/gün,
   diğer günler 25.097).
2. **MODELİN GÖRDÜĞÜ PAY %13,9 DEĞİL %11,4.** %13,9 ham olay payıdır; dilim modelinin kendi
   biriminde (ayrı öğrenci-faz-gün-dilim) düşen pay 91.718 / 801.771 = **%11,4**. Fark, sınav
   gününde aynı dilimde arka arkaya yenilenen sayfaların tek birime inmesinden. **Tezde birim
   düzeyi pay kullanılmalı** — karar birimler üzerinden veriliyor, olay satırları üzerinden değil.

**F5 (sınav OLAYI kirletici değil) birim düzeyinde yeniden koşuldu:** materyal
%16,1/%26,4/%27,7/%29,8, sınav olayı %17,6/%25,6/%25,3/%31,6 — en büyük fark **2,5 puan**.
Plandaki dörtlüler (%13,4/%30,4/%26,8/%29,3 ↔ %13,0/%28,4/%28,3/%30,3) ham olay payıydı;
mutlak sayılar birim tanımıyla değişiyor, **sonuç değişmiyor**. Filtrenin GÜNÜ eliyor olması
(olayı değil) doğru tasarım.

**Kirliliğin yönü ölçüldü:** sınav günü birimlerinin **%41,6'sı Gece** diliminde, diğer günlerde
%24,7 (**+16,9 puan**); Öğleden sonra %30,8 → %18,0 (−12,8 puan). Yani "geceye kayık" iddiası
niteliksel değil, nicel.

**Betik üretimden İTHAL EDİYOR, kopyalamıyor:** birim tanımı `mesaj_zamanlamasi_dilim.birimleri_cikar()`,
kip kuralı `_mod()`, dilim sınırları `dilim.py`. Üçü de elle yazılsaydı sapardı (CLAUDE.md:
üç sapma, biri veri kaybı riskiydi). Her tabloda **NASIL HESAPLANDI** bloğu var (kullanıcı
isteği): birim tanımı, payda, filtre semantiği.

**Nerede:** `pipeline-v2.py`'nin `oznitelik_olustur()` docblock'u düzeltilmiş sayılarla ve
betiğe atıfla güncellendi; `method.md` §9; `gerekce/OKUBENI.md`.

### Sınav günü payı: iki sayı da doğruydu, kayıtlar hangisinin hangisi olduğunu karıştırdı

**Çelişki:** `KARARLAR.md` ve `zamanlama-uygulama-listesi.md` sınav fazlarının payını
**%27,2/%28,6** diye veriyor ve kaynak olarak `gerekce/gun_ekseni.py` TABLO 2'yi gösteriyordu;
betik ise **%26,6/%27,7** basıyordu. `TODO.md` Z15/Z7 de %26,6/%27,7 diyordu.

**Ölçüldü — ikisi de doğru, farklı kümelerin payı:**

| Olay kümesi | ara_sinav_oncesi | final_oncesi |
|---|---|---|
| yalnız materyal | %27,2 | %28,6 |
| materyal + sınav olayı ← **üretim (sürüm 3)** | **%26,6** | **%27,7** |

**Nasıl oldu:** sayılar aynı gün sırayla üretildi. Z16(b) ölçüldüğünde gün modeli yalnızca
materyal kullanıyordu ve betik onu takip ediyordu → %27,2/%28,6. Birkaç saat sonra Z16(c) ile
model `mat_sin_birlestir()`'e geçti (`hesap_surumu` 3), betik yine onu takip etti → %26,6/%27,7.
Yani kayıt yazıldığı an doğruydu, **aynı gün geçersizleşti.** Z16(b)'nin düzeltme anlatısı da bu
yüzden ters okunuyordu ("birleştirmek %27,2 verir" sanılıyordu; birleştirmek %26,6 veriyor).

**Düzeltme — geçmiş kayıt SİLİNMEDİ:** `KARARLAR.md`'deki parantezin altına "sonradan
geçersizleşti, aynı gün" notu kondu (o günün gerçeğini anlatıyor, yeniden yazılmaz);
`zamanlama-uygulama-listesi.md` bir durum belgesi olduğu için doğrudan güncellendi; `TODO.md`
Z16(b)'ye ters anlatı uyarısı eklendi.

**ASIL ÖNLEM BETİKTE.** TABLO 2 artık **iki payı da** basıyor — "pay (ÜRETİM: mat+sınav)" ve
"pay (yalnız mat)" — ve hangisinin tezde geçeceğini çıktının içinde söylüyor. Docblock'a
**NASIL HESAPLANDI** bloğu eklendi: `pay(faz) = sınav GÜNLERİNE düşen olay / o fazın tüm olayı`,
birim tek olay satırı (öğrenci-gün değil), faz ataması `oznitelik_olustur()`'dan ve sınav gününün
KENDİSİ "sınav öncesi" penceresinin içinde, pencere 2024/2'de 7 gün, filtre sınav GÜNÜNÜ eliyor
sınav OLAYINI değil. CSV'ye de iki sütun birden yazılıyor.

**Niçin betik düzeltildi, sadece kayıt değil:** tek sayı basan bir betiğe atıfla iki farklı sayı
dolaşıma girmişti. İkisini yan yana basan betikte bu hata bir daha kurulamaz.

### Sınav günleri `ogrenci_erisim_ozeti`'nde ELENMEYECEK — T3'teki bozulma kabul edildi

Kullanıcı sorusu: *"sınav günlerindeki etkileşimi buradan da çıkarmak gerekiyor mu?"* Karar:
**hayır** (iki seçenek sunuldu, 1. seçildi: değiştirme, sınırlılık olarak yaz).

**Asimetri bir gözden kaçma değil, ilkesel.** Zamanlama modelleri *"mesajı NE ZAMAN
göndereyim"* diye sorar — sınav günü verisi orada kullanılamaz, çünkü o günlerde hiçbir
proaktif mesaj gitmiyor (`Phase::SinavGunu`), yani model üzerine asla hareket edilemeyecek bir
deseni öğreniyordu. Tetikleyiciler *"öğrenci KOPUYOR MU"* diye sorar — sınav günü girişi
**gerçek bir etkileşim kanıtıdır**; silmek, olmuş bir şeyi olmamış saymaktır. Bu, İP-F
tartışmasında *"beyan edilmemiş tutarsızlık"* diye işaretlenen maddenin cevabıdır; o açık madde
kapandı.

**Elenseydi ne olurdu (TABLO 3):** 2.402 öğrencinin (%4,5) `son_erisim`'i NULL olur ve T1'in
"hiç erişim yok" kümesine girerdi — sınav günü sisteme GİREN öğrenciye *"dönem başladı, hiç
giriş yapmamışsınız"* denirdi. 11.086 öğrencinin (%20,7) `son_erisim`'i geriye kayardı (medyan
2 gün, en çok 94); **2.702'sinde kayma ≥ 7 gün**, yani tek başına T2 eşiğini geçirirdi. İkisi de
olgusal olarak yanlış mesaj.

**KABUL EDİLEN BEDEL — ve ilk tahminden BÜYÜK çıktı.** Sohbette blok yaklaşımıyla yapılan ilk
ölçüm T3 bozulmasını %5,2 bulmuştu. Betik üretim semantiğiyle (her gün değerlendirme, kayan
pencereler) yeniden kurunca gerçek rakam **%11,2 öğrenci-gün / %14,2 ayrı öğrenci-hafta** çıktı
— yaklaşık 2,7 katı. Sabit haftalık bloklar üretimi temsil etmiyor; **karar bu düzeltilmiş
rakamla da korundu** (kullanıcıya bildirildi).

| T3 tetiklenmesi | sınav günleri DÂHİL | HARİÇ | fark |
|---|---|---|---|
| öğrenci-gün | 116.824 | 103.766 | %−11,2 |
| ayrı öğrenci-hafta | 53.333 | 45.782 | **%−14,2** |

**Mekanizma ölçüldü, varsayılmadı.** Sınav günleri dönemin %13,9'u ama içinde bulundukları
7 günlük pencerenin **%30,4 / %31,2'si**. Kaybolan tetiklenmelerin **%100'ü** `gecen_hafta`
(%49,0) ya da `onceki_hafta` (%51,0) penceresinde sınav günü taşıyordu — yani kayıp dönem
geneline yayılmıyor, tam olarak sınav günlerinin düştüğü yerde yoğunlaşıyor. Şişmenin yönü
a priori belli DEĞİLDİ: `onceki_hafta`'daki şişme ikinci koşulu (gecen < onceki×0,50)
kolaylaştırırken, `gecen_hafta`'daki şişme birinci koşulu kolaylaştırıp ikinciyi zorlaştırıyor.

**Reddedilen ara çözüm:** yalnızca T3 için sınavsız üç ayrı sütun (`bu_hafta_sinavsiz` vb.).
Aynı tabloda iki semantik taşımanın karmaşıklığı %14,2'lik kazancı karşılamıyor; üstelik "aynı
tabloda iki sayım" bu projede sapma üretmiş bir desen.

**Nerede:** ölçüm `python/gerekce/sinav_gunu_tetikleyici.py` (TABLO 1-3, CSV dönem adlı).
Karar iki üreticiye de yazıldı: `DailyTriggerEvaluator::T3_DUSUS_ORANI` docblock'una "İKİNCİ
BEDEL" bölümü, `ogrenci_erisim_ozeti.py`'nin `mat_sin_birlestir()` çağrısının başına
**"BURAYA SÜZGEÇ EKLEMEYİN: T3'ü düzeltirken T1/T2'yi bozar"** uyarısı. `method.md` §7.3b.

**Tezde raporlanacak:** *"T3 tetiklenmelerinin yaklaşık %14'ü sınav haftası sıçramasının
komşuluğunda oluşan yapay yarılanmalardır."*

### Gerekçe dosyaları arasına senkron kuralı kondu (`CLAUDE.md`)

Kullanıcı tespiti: *"bazı değişkenleri değişken kararları dosyasında değerlendiriyoruz zaten."*

**Teşhis:** `method.md` §7 bir **gelen kutusu** (teşhis: "bu sayının izini bulamadım"),
`degisken_kararlari.md` bir **giden kutusu** (karar + kategori değişimi + tez metni). Madde
birinden diğerine taşınmalı, ama §7'de geriye dönük işaret YOKTU — karara bağlanan madde
`degisken_kararlari`'ya yazılıyor, §7'deki kaydı açıkmış gibi duruyordu.

**Bedeli gerçekleşti:** §7.1 (`T3_DUSUS_ORANI`) ve §7.3 (`YANITSIZLIK_ESIGI_SAAT`) 2026-12-29'da
karara bağlanmıştı; §7 iki gün boyunca ikisini de açık gösterdi ve **o hâlleriyle bir açık-madde
listesine alıntılandılar** (§7.1 "kategori kararı bekliyor", §7.3 "gerekçe yazılmalı" diye —
ikisi de yanlıştı). Simetrik hata: `degisken_kararlari`'nın (d) ve (e) maddeleri de kapandıkları
hâlde "bekliyor" diyordu — (e) *"uygulama kararı bekliyor"* derken tasarım çoktan üretimdeydi ve
adı geçen üç sabitin ikisi koddan silinmişti.

**Kural (`CLAUDE.md`, yeni bölüm):** bir §7 maddesi ancak `degisken_kararlari.md`'ye bir madde
yazılarak kapanır ve **iki dosya AYNI TURDA** işaretlenir — §7'de üstü çizilir, yerine tek
satırlık `→ madde N` işareti kalır; "Açık maddeler" tablosu da aynı turda güncellenir.

**Bu turda kapatılanlar:** §7.1 (→ madde 1, I → **D** tanımsal) · §7.3 (→ madde 3, D → **H**,
gerekçe kadans tutarlılığı olarak yeniden yazılmış) · (d) kusur ortadan kalktı · (e) uygulandı
ve üretimde.

**Kategori dağılımı (§8) ikinci kez düzeltildi: I sınıfı 9 → 4.** Kalanlar `PASIF_ESIGI_GUN`,
`GUNLUK_UST_SINIR`, `VARSAYILAN_SAAT`, `MIN_GOZLEM_ESIGI` — **hiçbiri tetikleyici eşiği değil.**
§8'in "izi sürülemeyen dokuz maddenin ikisi doğrudan tetikleyici eşiği" cümlesi de düzeltildi;
o cümle savunmada söylenseydi yanlış olurdu.

### `method.md` borç listesi kodla hizalandı — dört madde bayattı

Açık maddeler gözden geçirilirken `method.md` §7'nin dört maddesinin **koddaki gerçeği
anlatmadığı** görüldü. KOD ESASTIR kuralı gereği doküman koda uyduruldu.

| Madde | Dokümanda | Kodda | İşlem |
|---|---|---|---|
| §7.6 `DENEME_PENCERESI_GUN` / `FARK_ESIGI_SAAT` | açık borç, *"en kolay yükseltilebilir madde, veri zaten var"* | **sabitler SİLİNDİ** (2026-12-30) | borç **geçersiz** — konusu ortadan kalktı, önerdiği dairesel fark ölçümü gereksiz |
| §7.7 `VARSAYILAN_SAAT` | 10:00, *"gün içi makul bir an"* | **12:00** (`MessageDispatchScheduler.php:62`) | değer düzeltildi; maddenin önerdiği çözüm (popülasyon kademesi) ZATEN uygulanmış, soru daraltıldı |
| §7.8 `GENC_UST_SINIR` | 24, kategori **I**, *"keyfî kesme noktası"* | **25**, Arnett (2000, s. 469) atfıyla (`YasGrubu.php:63`) | **kapandı**, kategori **I → F** |
| §7.14 `KISISEL_GUN_SAYISI` | "= 4" | **{normal 3 · vize 4 · final 4}** | başlık düzeltildi, **borç açık kaldı** (7 günlük pencerede türetildi, 14 günlük fazda kullanılıyor) |

**Kategori dağılımı değişti:** izi sürülemeyen (I) sabit sayısı **9 → 5**. Üçü bu oturumda
yükseldi ya da düştü (T4 oranı → C, `GENC_UST_SINIR` → F, iki sabit silindi), biri zaten
bayattı. §8 tablosu ve §9 haritası da güncellendi.

**Niçin kaydediliyor:** §8'in kategori dağılımı tezde doğrudan alıntılanacak bir tablo. "9 sabitin
izi sürülemedi" cümlesi savunmada söylenseydi, dördü için yanlış olurdu.

### `kohort_n_esik.py` `kalibrasyon/`'dan `gerekce/`'ye taşındı

Kullanıcı kararı (üç seçenek sunuldu, 2. seçildi).

**Niçin:** Z11 kuralı *"`kalibrasyon/` bir SABİT üretir ve koda elle taşınır; `gerekce/`
yalnızca TABLO üretir ve koda hiçbir şey taşımaz"* diyor. Bu betik koda taşınan bir sabit
üretmiyor — bir **n → karar uyuşmazlığı eğrisi** üretiyor ve ondan `KOHORT_MIN_N` çıkarılmadı
(kısıt bilerek konmadı, bkz. `method.md` §7.10). Yani klasörü baştan beri yanlıştı; bugün
kohort tanımı bölüm bazına geçerken fark edildi.

**BİR YANLIŞ İDDİA DÜZELTİLDİ.** `kalibrasyon/OKUBENI.md`'nin tablosu bu betiği *"Ürettiği şey:
T4 kohort eşiği · Nerede kullanılıyor: `DailyTriggerEvaluator` (PHP)"* diye yazıyordu. **İkisi
de yanlıştı:** betik eşik üretmiyor ve PHP'ye hiçbir şey taşımıyor. T4 eşiğini belirleyen
`T4_KOHORT_ORANI` = 0,50, **kayıp** `t4_kohort_orani.py`'den gelir (`method.md` §7.2). Satır
kaldırıldı ve niçin kaldırıldığı OKUBENI'ye yazıldı — bu, projenin üç kez yaşadığı "elle
yazılmış dizgi kaynağından sapıyor" sınıfının dördüncü örneğiydi.

**Niçin silinmedi (silme seçeneği de masadaydı):** betiğin ürettiği sayılar
(n = 20'de uyuşmazlık %6,6, en kötü %16,6; n = 200'de %2,3) **dört yerde alıntılanıyor** —
`DailyTriggerEvaluator::kohortMedyanlariniHesapla()` docblock'u, bu dosya, `method.md` §7.10,
`degisken_kararlari.md` madde 6 — ve bölüm kohortu kararının beyan edilmiş bedelini taşıyan tek
kanıt o. `/olcum` kuralı gereği silinseydi bu dört alıntının da silinmesi gerekirdi. Doğrudan
emsal: `t4_kohort_orani.py` da *"sonuçlar CSV'de duruyor"* diye commit edilmemişti, kayboldu ve
borcu `method.md` §7.2'de HÂLÂ açık.

**Taşımanın bedeli yok:** betik cron'da, `Makefile`'da, `olcum/` hattında ve hiçbir testte
geçmiyor; `parent.parent` ile `python/` kökünü bulduğu ve derinlik değişmediği için yol kurulumu
da değişmedi. Koşuldu, aynı sayıları üretti.

**Ek olarak:** `gerekce/` sözleşmesi "numaralı tablo" olduğu için çıktıya `TABLO 1 — Kohort
büyüklüğü ile T4 eşiğinin ölçüm hatası` başlığı eklendi; `gerekce/OKUBENI.md`'ye betiğin satırı,
**ne zaman koşulması gerektiği** (yeni dönem verisi · `bolum_kodu` dolu veri — kohort artık bölüm
olduğu için örnekleme bölüm İÇİ dağılımdan yapılmalı · minimum n kısıtı kararı) ve CSV
yazmadığı notu girdi. Yol referansları dokuz yerde güncellendi.

### T4 karşılaştırma kohortu BÖLÜM BAZINA geçti

Kullanıcı kararı: *"kohort bölüm bazında olacak."*

**Öncesi:** kohort havuzun tamamıydı — `DailyTriggerEvaluator` `findAllOgrenciNolar()` ile
53.431 öğrenciyi alıp **tek bir medyan** hesaplıyordu (`SELECT ogrenci_no FROM ogrenci`,
süzgeçsiz). **Sonrası:** medyan `bolum_kodu` başına hesaplanıyor
(`kohortMedyanlariniHesapla()`), öğrenci kendi bölümünün medyanıyla karşılaştırılıyor.

**Niçin:** T4'ün işi norm karşılaştırmasıdır (Münscher, Vetter ve Scheuerle, 2016 — sosyal
referans noktası) ve "diğer öğrenciler" ifadesinin öğrenci için anlamlı olması gerekir. Program
yükü, materyal hacmi ve sınav takvimi bölümden bölüme değişirken havuz medyanı farklı
programları aynı çizgide ölçüyordu.

**Bedeli — örneklem hacmi, BEYAN EDİLMİŞ risk.** `gerekce/kohort_n_esik.py` bölüm kohortu
küçüldükçe medyanın savrulduğunu ölçüyor: n = 20'de medyanın %95 aralığı 8-73, tam popülasyon
eşiğine göre **karar uyuşmazlığı** ortalama %6,6 (en kötü %16,6); n = 200'de %2,3, n = 1000'de
%1,0. Kullanıcı itirazı değerlendirdi ve **üretimde bölüm listesi dolduğunda n'in binler
mertebesinde olacağı** beklentisiyle kararı verdi. Bugünkü veritabanındaki bölüm kırılımı
(YBS 25, diğerleri 12-17 kişi) 100 satırlık test verisinden geliyor, üretim hacmi değil.
**Pilotta n küçük kalırsa uyuşmazlık tezde raporlanmalıdır.**

**Mesaj metni değişmedi ve değişmesi de gerekmiyor:** T4 metni *"öğrenme materyalleriyle diğer
öğrencilere kıyasla daha az etkileşimde bulunduğunuz fark edildi"* diyor
(`TriggerMessageCatalog.php:296`) — kohortun hangi küme olduğunu söylemediği için cümle iki
tasarımda da olgusal olarak doğru. "Bölümündeki" denseydi şablon sürümü yükseltilmek
zorundaydı (Meta'da saklanan gövde kuralı).

**BÖLÜMÜ BOŞ OLANLAR AYRI KOVA, SÜZÜLMÜYOR** (`BOLUMU_BILINMEYEN = '__bolum_yok__'`). 53.431
satırın **53.331'inde `bolum_kodu` boş** — tarihsel erişim havuzu anonim geldi. Süzülseydi o
öğrencilerin medyanı hesaplanamaz, ön koşul sağlanmaz ve T4 **sessizce kapanırdı**; yani
bugünkü üretim davranışının tamamı kaybolurdu. Ayrı kova, bölüm bilgisi gelene kadar eski
(havuz) davranışını korur ve kolon dolunca kendiliğinden boşalır. Anahtar boş dizgi DEĞİL:
`bolum_kodu = ''` olan bir satır o kovaya sessizce karışmasın diye.

**Koşum (salt okunur duman testi, 2026-12-31):** yedi kova oluştu ve her biri kendi medyanını
aldı — `__bolum_yok__` n=53.331 medyan 29,0 (eşik 14,50) · YBS n=25 medyan 1177,0 (eşik 588,50)
· SOS 1390,0 · BIL 1364,0 · HUK 1143,0 · IKT 1140,0 · TAR 1071,0. **Davranış değişikliği
görünür:** test öğrencileri havuz eşiğinin (14,5) çok üstündeydi, kendi bölüm eşiklerinin
(570-695) altına düşenler artık T4 alabilir.

**Ölçümün geçerliliği daraldı (sınırlılık).** `T4_KOHORT_ORANI` = 0,50 taraması tek bir 53.431
kişilik medyan üzerinden koşulmuştu. Oranın kendisi ölçeksiz olduğu için taşınıyor, ama o
tablonun "tetiklenen pay / kaldıraç" sütunları bölüm kohortunda **birebir geçerli değil**.
Bölüm bilgisi dolu bir dönem verisi gelince tarama bölüm bazında yeniden koşulmalı — not
sabitin docblock'una ve `degisken_kararlari.md`'ye yazıldı.

**Nerede:** `DailyTriggerEvaluator::kohortMedyanlariniHesapla()` + `BOLUMU_BILINMEYEN`,
`OgrenciRepository::findBolumKoduByOgrenciNo()`, `tests/Service/KohortMedyaniTest.php`
(11 test — ikisi tam da sessiz kırılma noktalarını koruyor: boş bölümlülerin süzülmemesi ve
kovaların birleşmemesi).

### `gun_tahmini_gecmisi` tek sürüme indirildi — sentetik dönem ve eski sürümler silindi

Kullanıcı kararı: *"sentetik dönem satırlarını temizle, sadece sürüm 3 üzerinden gideceğiz."*

**Silinen:** `(2027, 1)` sentetik dönemin 587.741 satırı + `hesap_surumu` 1 ve 2'nin
2.244.102 satırı = **2.831.843 satır**. Kalan: **1.122.051** satır (sürüm 3, yalnızca
`(2024, 2)`). `OPTIMIZE TABLE` sonrası `.ibd` **850 MB → 176 MB**.

**Niçin sentetik dönem:** `(2027, 1)` satırları 750 gün kaydırılmış, sonradan üzerine yazılmış
bir veri kümesinden üretildi (`method.md` §3.5) ve **gerçek bir dönem geçişi olarak
kullanılamaz**. Tezde yalnızca `(2024, 2)` geçerliydi; tabloda durması "iki dönemlik veri var"
izlenimi doğuruyordu.

**Niçin eski sürümler:** sürüm 1 (sınav günleri dâhil) ve 2 (hariç, yalnız materyal) yöntem
olarak **emekli**; üretim yalnızca sürüm 3'ü (sınav günleri hariç, materyal + sınav olayı)
okuyor. Üç kuşağın yan yana durması, hangi satırın yürürlükte olduğunu
`WHERE hesap_surumu = 3` yazmayı unutan her sorguda belirsizleştiriyordu.

**ÖNCE DONDURULDU, SONRA SİLİNDİ.** `arsiv/gun_tahmini_gecmisi-surum-karsilastirmasi-20261231.md`:
üç sürümün faz bazında tam gün sıralaması (1→2'de Cumartesi 1.→7.; 2→3'te Çarşamba↔Cuma),
bireysel satır payı (%16,9 → %14,4 → %14,8) ve sıra bazında ham özet (74 satır).

**Bedeli — geri alınamaz:** sürüm karşılaştırması artık tablodan **yeniden üretilemez**. Eski
sürümleri geri getirmenin tek yolu `mesaj_zamanlamasi_gun_hibrit.py`'yi eski parametrelerle
yeniden koşmaktır; `sinav_gunlerini_haric_tut` parametresi duruyor ama `mat_sin_birlestir()`
artık koşulsuz çağrılıyor, yani sürüm 2 kodda mevcut değil.

**`gerekce/gun_ekseni.py` buna göre notlandı** (kullanıcı kararı: *"2'yi yap"*): TABLO 3 ve 4
sürümleri yan yana göstermek üzere yazılmıştı; artık tek sürüm gösteriyorlar. Betik
**sadeleştirilmedi** — sürüm 4 geldiğinde karşılaştırma kendiliğinden geri gelsin diye kod
olduğu gibi bırakıldı; yerine modül başlığına + iki docblock'a arşiv künyesine yönlendiren
not kondu ve tek sürüm saptandığında **çıktıya da** aynı not basılıyor. Niçin not: altı ay
sonra betiği koşturan biri boş karşılaştırma sütununu bir hata sanardı.

### `saat_tahmini_gecmisi` tablosu arşivlendi

`arsiv_saat_tahmini_gecmisi_20261231` olarak yeniden adlandırıldı — **veri silinmedi**
(316.162 satır, 112 MB), yalnızca etkin şema adlarının dışına çıkarıldı.

**Niçin:** tek yazıcısı emekli saat modeliydi; o model arşivlendi ve `pipeline-v2`'nin
kullandığı modelleme yarısı da silindi, yani tablo artık **yazılamaz**. Canlı şemada
`dilim_tahmini_gecmisi`'nin yanında durması hangisinin yürürlükte olduğunu belirsizleştiriyordu.

**Niçin silinmedi:** üretimdeki `observed_time_window_*` değerlerini besleyen modelin
çıktısı burada; tezde **yöntem karşılaştırmasının tek sayısal kanıtı** bu tablo. Eski yöntemin
her öğrenci-faz için ne öngördüğü başka hiçbir yerde yok.

**CSV dökümü alınmadı:** 30 MB'lık bir dosyayı izlenen `arsiv/` dizinine koymak orantısızdı.
Yerine künye dosyası yazıldı (`arsiv/saat_tahmini_gecmisi-kunye-20261231.md`): niçin
arşivlendiği, içerik tablosu (2024/2 ve 2027/1 için 160.293'er satır), yöntem dağılımı, şema,
geri alma komutu — ve en önemlisi **`(2027, 1)` satırlarının sentetik olduğu uyarısı**
(`method.md` §3.5): o satırlar 750 gün kaydırılmış, sonradan üzerine yazılmış bir veri
kümesinden üretildi ve **gerçek bir dönem geçişi olarak kullanılamaz**. Tezde yalnızca
`(2024, 2)` satırları geçerlidir.

### Emekli saat modeli arşivlendi, `pipeline-v2`'nin modelleme yarısı silindi

Kullanıcı kararı: *"emekli olanları kaldırmalıyız, kafa karıştırıyor."*

**`mesaj_zamanlamasi_hibrit.py` → `arsiv/mesaj_zamanlamasi_hibrit-emekli-20261231.py`.**
Silinmedi, arşivlendi: üretimdeki `observed_time_window_*` değerlerini 2026-12-31'e kadar o
üretti ve tezde yöntem karşılaştırması için ne yaptığının okunabilir olması gerekiyor. Ama
`python/` altında, üretimdeki `mesaj_zamanlamasi_dilim.py` ile **yan yana** durması okuyanın
hangisinin canlı olduğunu ayırt etmesini engelliyordu. Ürettiği değerler ayrıca
`saat_tahmini_gecmisi` tablosunda ve `yedek_saat_20261230` yedeğinde duruyor.

**`pipeline-v2.py` 616 → 257 satır.** Modül hem VERİ (yükleme + öznitelik) hem MODEL
(mixedlm/BLUP, cold start, Seçenek A/B) taşıyordu; modelleme yarısının **tek kullanıcısı**
emekli modeldi. Denetim, üretimdeki dilim ve gün modellerinin buradan yalnızca şunları
okuduğunu gösterdi:

```
TAKVIM_KAYITLARI · BAHAR_* · FAZLAR · MIN_GOZLEM_ESIGI
veriyi_yukle() · mat_sin_birlestir() · oznitelik_olustur() · demografik_hazirla()
tum_donem_kombinasyonlarini_bul()
```

Silinenler: `MIN_FAZ_GOZLEM_ESIGI` · `COLD_START_ALPHA` · `PRIOR_AGIRLIK_MANUEL` ·
`icc_hesapla()` · `devamlilik_raporu()` · `rastgele_egim_icin_veri_yeterli_mi()` ·
`model_kur_ve_tahmin_et_secenek_b()` · `_sabit_etki_terimlerini_sec()` ·
`model_kur_ve_tahmin_et()` · `cold_start_tahmin()` · `ondalik_saat_to_hhmm()` · `main()`.
`statsmodels` import'u da düştü — modülü import eden her betik biraz daha hızlı açılıyor.

**`MIN_FAZ_GOZLEM_ESIGI`'nin üretimde olmadığı ayrıca doğrulandı:** cron'daki üç betiğin
hiçbiri onu okumuyordu; kalan 8 atfın tamamı YORUMDU ve çoğu aslında `GUN_MIN_FAZ_GOZLEM_ESIGI`
(= 10, **canlı**, gün modeli, üreticisi `kalibrasyon/gun_esik.py`) adlı **başka** bir sabite
aitti. İki sabitin adı benzediği için karıştırılmaya müsait; gün modelinin docblock'u ikisinin
"KASITLI olarak ayrı" olduğunu zaten kaydediyor (λ formülü sürekli/dairesel kestirim içindi,
gün ise kategorik).

**Doğrulama:** altı canlı betik + beş kalibrasyon + bir gerekçelendirme betiği import edildi,
üretim betiği uçtan uca kuru koşuldu (577.274 olay elendi, 710.053 birim, 3 sapma adayı —
temizlik öncesiyle birebir aynı), 163 PHP testi geçti.

### Kalibrasyon betikleri `python/kalibrasyon/` altında toplandı

`python/betikler/` klasörü ve kökteki üç kalibrasyon betiği tek yere taşındı. Eski→yeni eşleme
(geçmiş kayıtlardaki eski adlar YERİNDE bırakıldı — onlar o günün gerçeği):

| Eski | Yeni |
|---|---|
| `python/betikler/_ortak.py` | `python/kalibrasyon/_ortak.py` |
| `python/betikler/dilim_esigi.py` | `python/kalibrasyon/dilim_esigi.py` |
| `python/betikler/dilim_kayma.py` | `python/kalibrasyon/dilim_kayma.py` |
| `python/betikler/gun_ekseni.py` | `python/gerekce/gun_ekseni.py` ← **ayrı klasör** |
| `python/_sim_gun_esik.py` | `python/kalibrasyon/gun_esik.py` |
| `python/_sim_kohort_n_esik.py` | `python/kalibrasyon/kohort_n_esik.py` ← *aynı gün ikinci kez taşındı, bkz. yukarıdaki kayıt* |
| `python/t2_esik_kalibrasyonu.py` | `python/kalibrasyon/t2_esik.py` |

**`_sim_` öneki kaldırıldı, çünkü yanıltıcıydı.** O önek *"geçici deneme"* demekti (betiklerin
kendi ilk satırları böyle diyor) ve bu dosyaları geçici gösteriyordu — oysa **kategori B'deki
canlı sabitlerin TEK ÜRETİCİSİ** onlar. TODO madde 3 bunu zaten *"kalıcı statüye alınmalı"*
diye kaydetmişti.

**Beş betik ise TAŞINMADI, SİLİNDİ** (aynı gün, kullanıcı kararı: *"kullanılmayanları kaldır"*):

| Silinen | Niçin kullanılmıyordu |
|---|---|
| `_sim_n_esik.py` | `MIN_FAZ_GOZLEM_ESIGI`'yi üretiyordu — yalnızca **emekli** saat modeli okuyor |
| `_sim_q_esik.py` | `Q_ORANI`'nı üretiyordu — sabit **tasarımdan çıktı** (harman yerine zincir) |
| `_sim_faz_esik.py` | Sentetik öğrenci (999999001) senaryosu; hiçbir yerde atfı yok, çıktı da üretmiyordu |
| `_sim_2572_gun.py` | Tek öğrenci (2572) teşhisi, eski hata ayıklama oturumundan |
| `_sim_2572_gun_secenekc.py` | Aynısı, Seçenek C dalı için |

**Bedeli beyan edilir:** `MIN_FAZ_GOZLEM_ESIGI`'nin λ türetmesi bir daha **koşulamaz**. Formül
ve sonuç `method.md` §4.1'de korundu ve o bölüme "sabit artık üretimde değil, yalnızca yöntem
karşılaştırmasında anılmalı" notu eklendi. `method.md` §7.15 (Q'nun bayat varsayımı) bu silmeyle
**kapandı**; §3.5'teki bulgu ise korundu, çünkü Q'dan bağımsız olarak `(2027, 1)` döneminin
sentetik olduğunu kanıtlıyor.

**Klasöre `OKUBENI.md` kondu:** hangi betik hangi sabiti üretir, nerede kullanılır, hangi dört
anda koşulur, ve "elle taşınan değer = sapma riski" prosedürü.

**İKİ TÜR, İKİ KLASÖR** (kullanıcı kararı): ayrım belgede değil **dizin yapısında** duruyor.

| Klasör | Ne üretir | Çıktısı nereye | Riski |
|---|---|---|---|
| `python/kalibrasyon/` | bir **sabit** (beş betik) | koda **elle taşınır** | sistemi **değiştirir** |
| `python/gerekce/` | numaralı **tablo** (`gun_ekseni.py`) | tez metnine | koda hiçbir şey, **bozamaz** |

Niçin dizinde: bir gerekçelendirme betiğini koşturmak hiçbir şeyi bozamaz; bir kalibrasyon
betiğinin çıktısını koda taşımak **davranış değiştirir**. İkisinin aynı klasörde durması bu
asimetriyi gizliyordu. Her iki klasöre birer `OKUBENI.md` kondu.

**BAĞIMLILIK YÖNÜ `gerekce → kalibrasyon`:** `_ortak.py` kalibrasyon tarafında kaldı ve
`gun_ekseni.py` onu oradan import ediyor. Kopyalanmadı (iki kopya bu projede üç kez sapmıştır)
ve köke taşınmadı (kök üretim betikleriyle dolu; kalibrasyon yardımcısını oraya koymak onları
karıştırırdı).

### `kalibrasyon/gun_esik.py` ÖLÜYDÜ — onarıldı, sabit yeniden üretildi

Betik `AttributeError: module 'mesaj_zamanlamasi_gun_hibrit' has no attribute 'FAZ_TOP_N'` ile
düşüyordu: gün modelinde `FAZ_TOP_N` → `KISISEL_GUN_SAYISI` olarak yeniden adlandırılmıştı (o
modülün docblock'u *"eski FAZ_TOP_N"* diyerek kaydediyor) ama kalibrasyon betiği
güncellenmemişti.

**Niçin önemli:** bu betik `GUN_MIN_FAZ_GOZLEM_ESIGI = 10`'un **tek üreticisi**. Yani canlı bir
sabit, üreticisi koşmaz hâldeyken savunuluyordu — `method.md` §7.9'daki kayıp betik borcuyla
aynı sınıf. (Düzeltme sırasında kendi hatamı da buldum: bu betiğin `KISISEL_GUN_SAYISI`'nı
ürettiğini söylemiştim; tersine, onu GİRDİ olarak okuyor.)

Onarım tek satırdı. Koşuldu ve **sabiti yeniden üretti**: üç fazda da hedef örtüşme %70 için
`n_eşik = 10`. Ayrıca popülasyon taban çizgisini ilk geçen n: normal_hafta 3, ara sınav 6,
final 5 — yani bireysel veri az gözlemde bile popülasyonu geçiyor ama %70 güvene ancak 10'da
ulaşıyor.

`gun_ekseni.py`'de bir kusur daha kapandı: CSV dosya adı dönem içermiyordu, ikinci bir dönem
koşumu ilkinin üstüne yazacaktı. Artık `gun_ekseni_2024_2.csv`.

### Gün modeli de sınav OLAYLARINI dâhil ediyor (sürüm 3) — tutarsızlık bendendi

`mesaj_zamanlamasi_gun_hibrit.py` yalnızca `materyal_erisim_log` kullanıyordu
(`veriyi_yukle`'nin `sin` çıktısını atıyordu). Artık `mat_sin_birlestir()` ile materyal + sınav
olaylarını birleştiriyor; `gun_tahmini_gecmisi.hesap_surumu` **3**'e çıktı.

**Bu bir gözden kaçmaydı, karar değil — ve kaçıran bendim.** Tablo:

| Betik | Birleştiriyor mu | Ne zamandır |
|---|---|---|
| `ogrenci_erisim_ozeti.py` → T1–T4 | ✅ | öteden beri |
| `mesaj_zamanlamasi_hibrit.py` (eski saat, emekli) | ❌ | öteden beri |
| `mesaj_zamanlamasi_dilim.py` (yeni dilim) | ✅ | **2026-12-30'da kayıtsız eklendi** |
| `mesaj_zamanlamasi_gun_hibrit.py` (gün) | ❌ → ✅ | 2026-12-31'de düzeltildi |

Eski saat modeli de birleştirmiyordu; dilim modelini yazarken birleştirmeyi getirdim ama ne
kaydettim ne gün modeline taşıdım. Üç gerekçe düzeltme yönünü gösteriyor: (i)
`mat_sin_birlestir()`'in KENDİ docblock'u onun *"zamanlama modeli için"* yazıldığını söylüyor;
(ii) tetikleyicileri besleyen `ogrenci_erisim_ozeti.py` öteden beri birleştiriyor; (iii) iki
eksen aynı mesajı besliyor, farklı olay kümesi kullanmaları savunulamazdı. `KARARLAR.md`'de
aksine bir karar yok.

**Etkisi önce ölçüldü — isabet için değil TUTARLILIK için yapıldı.** Sınav olaylarının hafta
günü dağılımı materyal erişiminkiyle neredeyse aynı:

| Gün | Materyal | Sınav | Fark |
|---|---|---|---|
| Pazartesi | %15,5 | %13,9 | −1,6 |
| Cuma | %20,2 | %19,7 | −0,5 |
| Cumartesi | %7,9 | %9,2 | +1,3 |
| Pazar | %8,0 | %9,5 | +1,5 |

En büyük fark **1,6 puan**, sınav olayları birleşik kümenin **%9,2'si**. Dilim ekseninde F5'in
bulduğunun aynısı — "sınav olayları kirletici değil" hipotezi gün ekseninde de doğrulandı.

**Üç kuşak yan yana duruyor** (2024/2, 1.122.051 satır × 3):

| Sürüm | Tanım | Bireysel satır payı |
|---|---|---|
| 1 | sınav günleri DÂHİL, yalnızca materyal | %16,9 |
| 2 | sınav günleri hariç, yalnızca materyal | **%14,4** |
| 3 | sınav günleri hariç, **materyal + sınav** | **%14,8** |

1 → 2 bireyselliği düşürdü (daha az öğrenci eşiği geçiyor), 2 → 3 **bir miktar geri kazandırdı**
(+0,4 puan, 161.702 → 165.559 satır) — İP-F'in bedelinin tersi, beklenen yönde.

**BEKLEMEDİĞİM SONUÇ: sürüm 3, `normal_hafta`'yı da değiştirdi.**

```
sürüm 1-2 : Pazartesi · Salı · Çarşamba · Cuma  · Perşembe · Cumartesi · Pazar
sürüm 3   : Pazartesi · Salı · Cuma     · Çarşamba · Perşembe · Cumartesi · Pazar
```

Çarşamba ile Cuma yer değiştirdi ve bu **3. sırada**, yani `KISISEL_GUN_SAYISI = 3`'ün içinde —
kişiselleştirilen sıralardan biri. Sınav GÜNLERİNİN çıkarılması normal haftayı etkilemiyordu
(o günler tanım gereği sınav fazlarında), ama sınav OLAYLARININ eklenmesi etkiliyor: sınavlar
dönem boyunca, normal haftalar dâhil çözülüyor. Daha önce *"normal_hafta değişmez"* derken
yalnızca sınav günü filtresini kastediyordum; olay birleştirmesi için geçerli değil.

**Üretim çıktısı** (ara sınav öncesi ilk hedef gün): Cumartesi 38.508 → Cuma **40.656**.
Sıralama sürüm 2'deki gibi `Cuma · Perşembe · Çarşamba · Salı · …`; olay birleştirmesi sınav
fazlarının sırasını değiştirmedi, yalnızca normal haftanınkini.

**Ölçüm betiği de hizalandı:** `python/gerekce/gun_ekseni.py` artık birleştiriyor (ölçüm,
üretimin gerçekte ne gördüğünü ölçmeli) ve TABLO 4'te **1→2** ile **2→3** farkları ayrı ayrı
raporlanıyor, böylece hangi değişikliğin ne getirdiği karışmıyor.

### Sapma bildirimi yazıldı (İP-E) — "ezme yerine öneri"nin ikinci yarısı tamamlandı

Gözlem beyanı sessizce ezmiyordu ama yerine konan ÖNERİ de yoktu: ölçüm hesaplanıyor, kolona
yazılıyor ve beyanı olan herkes için yok sayılıyordu. Artık sistem **bir kez soruyor**.

**Mesaj, Günlük Kontrol'ün ÜÇÜNCÜ VARYANTI.** Ayrı bir gönderim değil — o gün zaten gidecek
mesajın yerine geçiyor: aynı gün, aynı saat, aynı URL butonu. **Ek mesaj yok, haftalık yük
değişmiyor.** Seçimde sapma önceliklidir: övgü/düz her gözlem gününde tekrarlanıyor, sapma
dönem başına en fazla iki kez gidiyor ve zamana duyarlı.

**Yanıt yolları doz desenine birebir benzer:** dilim adı yazmak = evet, `"kalsın"` = hayır,
yanıt vermemek = geçerli bir cevap. Buton yok — e-kampüs butonu `URL` tipinde ve WhatsApp bir
şablonda URL ile hızlı-yanıt butonunu karıştırmaya izin vermiyor; "Kalsın" butonu koymak günlük
mesajın asıl işini feda etmek olurdu.

**Durum makinesi** (`zaman_guncelleme_durumu`): `yok → onerilecek → soruldu → {yok | reddedildi}`.
Tüm gerekçeler `App\Enum\ZamanGuncellemeDurumu`'nde. Üç kolon: durum · reddedilen öneri
(`zaman_onerisi_dilim`) · tavan sayacı (`zaman_onerisi_sayisi`).

**Bilerek kurulan asimetri:** kabul eden ve açıkça reddeden öğrenciye tekrar sorulabilir, hiç
yanıt vermeyene ASLA. İkisi de katılım sinyali — reddeden okudu, düşündü, cevap verdi; sessiz
kalanı tekrar dürtmek bu yeniden tasarımı doğuran şeyin ta kendisi olurdu.

**Mesafe kapısı KALDIRILDI.** Önce "ret yalnızca KARŞI dilime geçince yeniden kurulsun"
(çevrimsel mesafe 2) önerilmişti; dönem içi kaymanın %34,0'ının komşu dilime olduğu ve büyük
kısmının kestirim gürültüsü sayıldığı ölçümüne dayanıyordu (plan §3.4). **Vardiya senaryosunda
çürüdü: Sabah ↔ Gece mesafesi 1'dir** (Gece 22:00–09:00 olduğu için saat ekseninde komşu), yani
kapı gündüz/gece vardiyası arasında dönen öğrenciyi — en çok ihtiyacı olanı — hiç sormamaya
mahkûm ederdi. Sınırı artık yalnızca tavan koyuyor.

**Tavan: dönem başına 2 soru**, sonuçtan bağımsız, her soruda artar. Kalibre edilmiş eşik
DEĞİL, beyan edilmiş etik tavan (kategori H): eşik isabet için ayarlanır, tavan en kötü durumu
sınırlar. Tezde *"hiçbir öğrenciye dönemde ikiden fazla sorulmamıştır"* diye raporlanır.
**Tavanı güvenli kılan şey İP-H'dir** — iki kez kabul edip üçüncü kez sapan öğrenciye sorulmaz
ama yetenek her Günlük Kontrol mesajında ilan edildiği için dilimini kendi yazabilir. Kalıcı
ilan olmasaydı tavan sessiz bir yoksunluk üretirdi; sıralamayı bu yüzden tersine çevirip İP-H'yi
önce yaptık.

**İş bölümü:** Python birim sayısını bilir (eşik), PHP beyanı bilir (karşılaştırma). Python ADAY
işaretler, **PHP gönderim anında YENİDEN DOĞRULAR** — öğrenci bayrak yazıldıktan sonra M1'den
yeniden beyan etmiş olabilir. Bayatsa durum sessizce kapatılır ve **tavan sayacı harcanmaz**
(`sapma_bayati_kapatildi` sayacı).

**"Önce gönder sonra kaydet":** durum `soruldu`'ya ve sayaç 1'e, mesaj GERÇEKTEN gittikten sonra
geçer (`DispatchScheduledMessagesCommand`). Zamanlama anında yapılsaydı gönderilemeyen bir mesaj
öğrencinin iki sorusundan birini harcardı.

**Python'un yazma kuralı dar:** yalnızca iki geçiş yapar — `yok → onerilecek` ve
`reddedildi → yok`. **`soruldu`'ya ASLA dokunmaz.** Dokunsaydı, her gece sıfırdan koştuğu için
"bir kez sorulur" kuralı her gece sıfırlanır ve sistem aynı soruyu her hafta sorardı.

### Sapma bayrağı beyanla karşılaştırmıyordu — düzeltildi

`mesaj_zamanlamasi_dilim.py`'deki `sorma_onerisi` bayrağı yalnızca *"≥ SORMA_MIN_BIRIM birim +
bireysel kademe"* diyordu; anlamı **"sorulmaya DEĞECEK kadar verisi var"** idi, "sorulması
GEREKİYOR" değil. Raporlanan 10.615 sayısı bu yüzden **aday havuzuydu**, sorulacak öğrenci
sayısı değil.

Dört koşula çıkarıldı (+ beyan VAR + gözlenen dilimden FARKLI): **10.615 → 3 öğrenci**, daha
önce elle SQL ile bulunan sayıyla birebir. `Değişken` beyanı sapma üretmez — öğrenci "beni bir
dilime sabitleme" demiştir, çelişecek bir dilim yoktur.

**Yanında sessiz bir tuzak kapandı:** PHP enum'u `Öğle`, `dilim.py` ise `Öğleden sonra` diyor
(enum değerini değiştirmek migration + mevcut satırların dönüşümü demekti, bkz. o enum'un
docblock'u). Karşılaştırma dizgi üzerinden yapıldığı için eşleme olmasaydı **"Öğle" beyan eden
her öğrenci sürekli sapma sanılır** ve her hafta gereksiz soru üretilirdi.

### Günlük Kontrol şablonları `_v4`/`_v5` Meta'ya yüklendi — onay bekliyor

Self-servis notunun iki ekseni birden duyurması için gövdeler değişmişti; proaktif şablon metni
yalnızca kodda değiştirilemediğinden (gönderilen gövde Meta'da saklanır) sürüm yükseltmesi
gerekiyordu. Altı şablon gönderildi, hepsi **PENDING**:

| Şablon | Meta id |
|---|---|
| `gunluk_kontrol_duz_v4_gy` | 1532225569976224 |
| `gunluk_kontrol_duz_v4_yy` | 1908783566820408 |
| `gunluk_kontrol_duz_v4_iy` | 1759442915782080 |
| `gunluk_kontrol_ovgu_v5_gy` | 1474053124415744 |
| `gunluk_kontrol_ovgu_v5_yy` | 1963967524967974 |
| `gunluk_kontrol_ovgu_v5_iy` | 1192446556523646 |

**Gönderim öncesi dört denetim yapıldı** (silinen ad 4 hafta kilitli, geri dönüşü pahalı):
jeton salt-okunur bir GET ile sınandı (HTTP 200) · altı adın **hiçbiri** Metada yoktu, yani
çakışma ve kilit riski yok · tavan 107 + 6 = **113 / 250** · altı gövde tek tek okundu
(`{{1}}` parametresi, `Ahmet` örneği, `URL:E-kampüs'e git` butonu).

Şablonlar `--name` ile **tek tek** gönderildi; toplu koşum JSON'daki 108 şablonun tamamını
deneyip mevcut olanlardan hata yığını üretirdi.

**AÇIK PENCERE:** kod artık `_v4`/`_v5` adlarını kullanıyor ama Meta onayı gelmedi. Bu arada
Günlük Kontrol kanalı gönderim yaparsa Meta şablonu tanımaz ve dispatcher hata loglar. Risk
düşük (telefonu olan 10 öğrenci, kuyruk boş) ama pencere onay gelene kadar açık.

**Eski sürümler SİLİNMEDİ:** `gunluk_kontrol_duz_v3_*` ve `gunluk_kontrol_ovgu_v4_*` APPROVED
olarak duruyor. Silmek adı 4 hafta kilitler ve yetim şablonun maliyeti yok — bırakılıyorlar.

### Form etiketi ↔ ayrıştırıcı sapması GERÇEKLEŞTİ (T4), aynı gün yakalandı

Form etiketleri tasarımla hizalanırken (`Sabah (06:00–12:00)` → `(09:00–12:00)`,
`Gece (22:00 sonrası)` → `Gece ve erken sabah (22:00–09:00)`)
`PreferredStudyTime::fromAnketEtiketi()`'nin `match` bloğu **güncellenmedi**: formun beş
etiketinden **ikisi çözülemez** hâle geldi. İçe aktarımda alan `NULL` kalır, yalnızca bir uyarı
sayacı artar — **öğrencinin beyanı sessizce kaybolur.** 2026-12-08'de bir kez yaşanmış hatanın
birebir aynısı; `zamanlama-uygulama-listesi.md` T4 tam bunu öngörüyordu.

**Bekçi testi vardı ve KAÇIRDI.** Test yalnızca ESKİ etiketleri sayıyordu, bu yüzden form
değişince de yeşil kaldı. Örnek bir etiketi çivilemek yetmiyor.

**Düzeltme:** güncel etiketler eklendi (eskiler geriye dönük içe aktarım için korundu) ve test
artık formun **beş etiketinin tamamını** sayıp `assertCount` ile enum sayısına bağlıyor — yeni
bir dilim eklenip etiket tablosu unutulursa da düşüyor.

**Ders:** bekçi testi **örnekleme yapmamalı, kümenin tamamını saymalı.** T3'ün iki bekçisi
(PHP'de dört başlangıç saati, Python'da kolon sağlaması) dört değerin tamamını saydığı için
kaçmadı; T4'ünki saymadığı için kaçtı.

### Doz beyanı yoksa Günlük Kontrol BEKLER — varsayılana düşülmez (Z6b kapandı)

`weekly_hours_available` boşken `kisisellestirilmisGunListesi()`'ndeki `array_slice` hiç
çalışmıyor ve liste yedi gün kalıyordu: beyanı olmayan öğrenci Günlük Kontrol mesajını **her
gün** alıyordu. Bu **kimsenin verdiği bir karar değildi** — "kırpma yoksa kırpma" davranışının
yan ürünüydü. Artık doz boşsa gün listesi **boş** dönüyor, kanal bekliyor.

**Niçin varsayılan bir sayı DEĞİL.** Aynı soru T0'da zaten sorulmuş ve cevaplanmış
(`SendTanitimCommand`): *"beyan yoksa dürüst bir söz kurulamaz (kod `null`'ı fiilen 7 gün
sayıyor, bkz. MessageDispatchScheduler) … bu yüzden gönderim engellenir, varsayılana
düşülmez."* O yorumu yazan kişi yedi günlük yan ürünü **bilerek devralmamış**; Günlük Kontrol
kanalı o ilkeyle tutarsızdı. Üstelik `bugunGozlemGunuMu()`'nun kendi gerekçesi de aynı şeyi
söylüyordu: *"liste boşsa/yoksa `false` döner … burada 'her gün' varsayımı yanlış bir sıklığa
yol açardı."* Boş doz tam olarak o varsayımı üretiyordu.

Z6b bu yüzden **yeni bir sabit eklemeden** kapandı: varsayılan yoktur, `NULL` bir tercih değil
**boru hattı durumudur** ("anket henüz içe aktarılmadı ya da çözülemedi") ve sıklık beyanı
geldiğinde kendi kendine düzelir. Anket Soru 5 **zorunlu** işaretlendi; formda ayrıca
*"Yanıtlanmadan günlük hatırlatma mesajları başlamaz"* yazıyor.

**Öğrenci tedavisiz kalmaz, doğrulandı:** T1–T4 dozdan **bağımsızdır** (`hedefZamanBugun()` gün
listesine hiç bakmaz — testle çivilendi), yani yönlendirme mesajları gitmeye devam eder; duran
yalnızca günlük hatırlatma kanalıdır. T0 kapısı da zaten yukarıdadır: beyanı olmayan öğrenciye
tanıtım mesajı bile gönderilmez, yani pilot o öğrenci için başlamaz.

**Sessiz kalmaz:** `doz_yok_atlandi` sayacı + `logger->warning`. Ayrı sayaç şart, çünkü
`bugunGozlemGunuMu()`'nun `false`'u ile bu `false` AYNI ŞEY DEĞİL — biri "bugün onun günü
değil", diğeri "cevabı elimizde yok". İkincisi takılı kalırsa öğrenci dönem boyunca hiç günlük
mesaj almaz ve ayrı sayaç olmadan bu, gündelik gürültünün içinde kaybolurdu.

**Kolon `NOT NULL` YAPILMADI:** `NULL` anlam taşıyor. Nöbetçi değer koymak ayrımı yok ederdi —
bu oturumda dördüncü kez aynı karar (`null` ≠ `[]` veto, `yanit_tipi = NULL` ≠
`serbest_metin`, `preference_set_at`).

**Bugün sıfır öğrenciye dokunuyor:** dozu boş olan 53.420 öğrencinin hiçbirinin telefonu yok ve
kanal telefonsuzu zaten atlıyor; telefonu olan 10 öğrencinin tamamının beyanı var. Gizli bir
varsayılandı, pilotta patlayacaktı.

### Veto kapsamı karara bağlandı: hangi kanal süzülür, hangisi süzülmez

Çalışılamayan günler (anket Soru 6) **tüm proaktif kanalları** değil, yalnızca ikisini süzüyor:

| Kanal | Veto | Gerekçe |
|---|---|---|
| `GunlukKontrol` | ✅ | *"bugün çalışma günlerinden biri"* — doğrudan o günü hedefliyor |
| `M1` / `Variant` (T1–T4) | ✅ | Yönlendirme mesajı, çalışma gününü hedefliyor |
| `Reminder` (72 saat) | ❌ | Zaten gönderilmiş bir mesajın takibi; **72 saatlik çapası** var, kaydırmak kadansı ve tek-seferlik mantığı bozar |
| `SinavGunu` | ❌ | Sınav o gün — öğrenci çalışmaya değil **sınava** uğurlanıyor |

Son iki satır olmadan "veto = tüm proaktif kanallar" demek, sınav günü *"iyi şanslar"*
mesajını da öldürürdü. Formdaki söz buna göre **daraltıldı**: *"İşaretlediğiniz günlerde ders
çalışma hatırlatması gönderilmez."*

### Tetikleyici ötelenmez, ATLANIR — ve ikisi aynı sonucu verir

Vetolu güne denk gelen T1–T4 o gün **zamanlanmaz**; ileri tarihli kuyruk satırı YAZILMAZ.

**Niçin öteleme değil:** kuyrukta `target_at <= NOW()` olan satır sorgusuz gönderiliyor,
bayatlık muhafızı yok — jeton yenilendiğinde **5 gün gecikmiş bir mesaj** bu yüzden gitmişti.
Pazartesi *"bir süredir görünmüyorsun"* diye hesaplanan bir mesajı çarşambaya ertelemek,
aradaki erişimi hiç görmeden eski gerekçeyle göndermek olurdu.

**Atlamak zaten "ilk uygun gün" demek.** Tetikleyiciler her gece sıfırdan hesaplanıyor, atlanan
tetikleyici haftalık sayacı TÜKETMİYOR ve `sent_message_log`'a satır yazmıyor; koşul hâlâ
geçerliyse o haftanın ilk uygun gününde kendiliğinden düşüyor.

**Doğrulandı — tetikleyici kaçmıyor:** (i) tetikleyiciler pazartesiye bağlı değil, haftalık
tavan yalnızca SAYI sınırı (`< 1`); (ii) T4'ün kontrol penceresi tek gün değil **tam bir hafta**
(`intdiv(gün,7)+1`, hafta 4/8/12); (iii) form en fazla 6 gün veto verdiği için **her haftada en
az bir uygun gün garanti**. Üçü birlikte kontrol noktasının kaçmasını yapısal olarak imkânsız
kılıyor — formun "en fazla 6 gün" doğrulaması bu yüzden dekoratif değil (testle çivilendi).

**Kabul edilen sonuç:** öğrenci bu arada erişirse koşul ortadan kalkar ve mesaj HİÇ gitmez.
Doğru davranış budur, ama ölçümde *"koşul hiç sağlanmadı"* vakasından ayırt edilemez — bu
yüzden `vetolu_gun_atlandi` sayacı tutuluyor.

### Gün vetosu uygulandı (İP-D2)

`student_profile.calisilamayan_gunler` JSON. **`null` ile `[]` aynı şey değil:** `null` = Soru 6
yanıtlanmadı, `[]` = "Kısıtım yok" işaretlendi (**beyan edilmiş kategori**).

**Süzgeçte sıra önemli:** önce veto çıkarılır, SONRA doza göre kırpılır. Ters sıra sessiz bir
hata üretirdi — doz 3 + listenin ilk günü vetoluysa öğrenci 3 gün beyan edip 2 gün mesaj
alırdı. Veto önceliklidir; uygun küme dozdan küçükse **doz kapanır** (`min(doz, 7 − veto)`).
Yedi günün tamamı vetoluysa **veto yok sayılır** (doz zorunlu, veto isteğe bağlı) + uyarı.

Anket içe aktarımı üç doğrulama kuralı uyguluyor, üçü de **sayaç + uyarı** üretiyor: "Kısıtım
yok" + gün çelişkisi · yedi günün tamamı · tanınmayan gün adı. Gün adları
`MessageDispatchScheduler::GUN_ADLARI` ile birebir aynı olmak zorunda — süzme `array_diff` ile
yapıldığı için tek harf sapması vetoyu **sessizce** etkisiz kılardı.

**Self-servisi yok, bilinçli:** yedi gün buton olamaz ve çoklu serbest metin ayrıştırmak tek
kelimelik eşleşmenin güvenliğini kaybettirir. Sınırlılık olarak beyan edilir.

### Sınav günleri gün modelinden de çıkarıldı — ve sıralama TERSİNE döndü (uygulandı)

Ölçüm yapıldı, koşuldu, üretime alındı. Sınav öncesi fazlarının gün sıralaması:

| Faz | Öncesi (sıra 1–4) | Sonrası (sıra 1–4) |
|---|---|---|
| ara_sinav_oncesi | **Cumartesi** · Cuma · Pazar · Perşembe | **Cuma** · Perşembe · Çarşamba · Salı |
| final_oncesi | **Cumartesi** · Cuma · Pazar · Perşembe | **Cuma** · Perşembe · Çarşamba · Salı |
| normal_hafta | değişmedi | sınav günleri tanım gereği o fazda değil |

**Cumartesi 1. sıradan 7. sıraya düştü.** `KISISEL_GUN_SAYISI['ara_sinav_oncesi'] = 4` olduğu
için kişiselleştirilen ilk dört sıranın TAMAMI değişti. Üretimde ölçülen etki:

| Ara sınav öncesi, **ilk hedef gün** | Eski | Yeni |
|---|---|---|
| Cumartesi | **38.508 öğrenci** | 1.220 |
| Cuma | 4.139 | **41.030** |

Dikkat: `Phase::SinavGunu` yalnızca o dört TARİHTE mesajı engelliyor, tüm cumartesilerde değil.
Yani eski sıralama, fazın DİĞER cumartesilerini hedefliyordu — ve o günler yalnızca iki sınav
cumartesisinin ortalamayı şişirmesi yüzünden yoğun görünüyordu. Düzeltme bu yüzden gerçek.

**Bedeli (ölçüldü, kabul edildi):** olayların %14,4'ü elenince daha az öğrenci
`GUN_MIN_FAZ_GOZLEM_ESIGI = 10` eşiğini geçiyor — bireysel satır payı **%16,9 → %14,4**,
popülasyon payı %60,1 → %64,8. Yani sıralama temizlendi ama kişiselleştirme kapsamı biraz
daraldı. Daha doğru bir sıralamanın daha az öğrenciye ulaşması, yanlış bir sıralamanın daha
çoğuna ulaşmasına yeğdir.

**T1 tuzağı da kapatıldı:** `gun_tahmini_gecmisi`'ye `hesap_surumu` kolonu eklendi (birincil
anahtara dâhil, mevcut satırlar geriye dönük `1` işaretlendi). Varlık kontrolü, `DELETE` ve
Seçenek C önsel sorgusunun üçü de sürüme bağlandı — süzülmeseydi eski yöntemle hesaplanmış
önseller yeni döneme taşınırdı. **Sürüm 1 = sınav günleri dâhil, sürüm 2 = hariç**, ikisi yan
yana duruyor: tezde doğrudan karşılaştırılabilir (2024/2 için 1.122.051 satır × 2 kuşak).

## 2026-12-30

### Gün ekseninde beyan kuruldu: "çalışabileceğin günler" değil, "çalışamadığın günler"

Anket formuna yeni bir soru eklendi: *"Haftanın hangi günlerinde ders çalışmanız mümkün
olmuyor?"* — yedi gün çoklu seçim, "Kısıtım yok" ayrı seçenek, en fazla altı gün.

**Niçin gerekti.** Gün ekseninde öğrencinin **hiç beyanı yoktu**: anket yalnızca KAÇ gün
soruyordu (`weekly_hours_available`), *hangi* günler sorusunu tamamen sistem yanıtlıyordu.
Ölçüldü (`gun_tahmini_gecmisi`, 2024/2): satırların yalnızca **%16,9'u bireysel**, listenin
**4.–7. sıraları hiç bireysel değil** (`KISISEL_GUN_SAYISI = 3`, kalanı her zaman popülasyondan
tamamlanıyor), ve öğrencilerin **%57,3'ü** için liste baştan sona popülasyon. Buna karşılık
Günlük Kontrol mesajı *"bugün çalışma günlerinden biri"* diye bir **iddia kuruyor** ve çoğu
öğrenci için o iddianın hiçbir dayanağı yok.

**Niçin olumsuz çerçeveleme.** "Hangi gün çalışabilirsin" bir NİYET sorusudur, iyimser cevap
alır. "Hangi gün çalışamıyorum" bir KISIT sorusudur — iş, vardiya, canlı ders — ve öğrenci
engellendiği günü, müsait olduğu günden çok daha yüksek güvenle bilir. Ayrıca olumlu seçim
gözlem katmanını tamamen öldürürdü (beyan günleri belirler, gözlem süse döner); veto ise
**iş bölümü** kuruyor: öğrenci neyin imkânsız olduğunu söyler, sistem kalanlar arasından seçer.

**Kurallar.** Veto önceliklidir: uygun küme dozdan küçükse **doz kapanır**
(`etkin_doz = min(doz, 7 − veto)`). Tek istisna, tüm günlerin vetolanması: o zaman **doz kazanır**
ve veto yok sayılır — doz zorunlu (en az 1 gün), veto isteğe bağlı; çelişkide zorunlu olan
kazanır, ve mesaj istemeyenin kendi mekanizması var (`mesaj göndermeyi durdur`), anketten
sessizce susturulmamalı. **Ama bu bir beyanın üstüne gitmektir**, bu yüzden asıl koruma FORMDA:
*"En fazla 6 gün işaretleyebilirsiniz"* — çelişki hiç doğmaz; koddaki kural savunma derinliği.

**Ölçüm tasarımına etkisi.** Veto, gün hedefleme analizine üçüncü bir kategori ekliyor
(kendi günü / popülasyon günü / **vetolu gün — mesaj gitmez**) ve etki tahminindeki aşağı
yanlılığı azaltıyor: çalışılamayacak güne mesaj düşmesi artık yapısal olarak engelleniyor.
DİKKAT: temiz öğrenci içi karşılaştırma yalnızca **doz 4–6** aralığında mümkün — doz 1–3'te
popülasyon gününe hiç mesaj gitmez, doz 7/boşta mesajsız kontrol günü kalmaz.

**Self-servisi YOK, bilinçli.** Doz ve dilim WhatsApp'tan değiştirilebiliyor; veto
değiştirilemiyor — yedi gün buton olarak sunulamaz ve çoklu serbest metin ayrıştırmak tek
kelimelik eşleşmenin güvenliğini kaybettirir. Sınırlılık olarak beyan edilir.

**Açık kalan karar:** form *"İşaretlediğiniz günlerde mesaj gönderilmez"* diyor, ama gün
filtresi bugün yalnızca Günlük Kontrol kanalına uygulanıyor — T1–T4 ve M1 her zaman bugünü
hedefliyor. Ya cümle daraltılmalı ya veto tüm proaktif kanallara genişletilmeli
(`TODO.md` Z14). Tutulamayacak söz riski.

### Anket formunda beş düzeltme

`Arastirma_Kayit_Formu_duzenlenmis_v12.docx`: yeni Soru 6 (yukarıda) · Soru 5 **tek seçim** ·
saat sorusu 7'ye kaydı, **tek seçim** oldu (eski *"birden fazla işaretleyebilirsiniz"* ifadesi
modelle çelişiyordu — `preferred_study_time` TEK değer tutuyor ve kod çoklu seçimde ilk tanınanı
alıp sessizce bir uyarı sayacı artırıyordu) · saat etiketleri tasarımla hizalandı
(`Sabah (09:00–12:00)`, `Gece ve erken sabah (22:00–09:00)` — eskisi 06:00–12:00 ve "22:00
sonrası" diyordu) · Bölüm C/D numaraları ve "8 kısa soru" → 9.

Girişteki *"belirledikleri gün ve saatlere uygun"* ifadesi *"belirttikleri zaman tercihlerine
uygun"* oldu: veto tasarımında öğrenci günleri SEÇMİYOR, imkânsızları işaretliyor — eski ifade
karşılanamayan bir iddiaydı.

**Randomizasyon cümlesi kullanıcı tarafından kaldırıldı.** Form *"rastgele iki gruba
ayrılacaktır… diğer grup karşılaştırma grubu olarak mesaj almayacaktır"* diyordu; bu,
2026-11'de verilmiş *"müdahale atamasında randomizasyon uygulanmayacak"* kararıyla doğrudan
çelişiyordu. Çelişki formun 2026-12-08 tarihli yeniden yazımıyla girmişti — eski
`YBS_Arastirma_Kayit_Formu` randomizasyondan hiç söz etmiyor.

### Sınav günü kirliliği gün ekseninde de ölçüldü — ve sistematik

Dört sınav gününün **hepsi Cumartesi/Pazar** (2025-04-19/20, 2025-05-24/25). Sınav öncesi
fazlarında etkinliğin **%27,2** ve **%28,6'sı** bu günlerde. Hariç tutulunca en yoğun gün
**Cumartesi'den Cuma'ya** geçiyor: Cumartesi %24,7 → %8,0 (−16,7 puan), Cuma %18,0 → %24,7.

*(Sayılar 2026-12-31'de `python/gerekce/gun_ekseni.py` TABLO 2'den yeniden üretildi. Sohbette
önce %26,6/%27,7 ölçülmüştü; fark, o koşumun `mat_sin_birlestir()` ile materyal + sınav
olaylarını birleştirmesinden geliyordu. Betik gün modelini TAKİP EDİYOR ve yalnızca
`materyal_erisim_log` kullanıyor — ölçüm, üretimin gerçekte ne gördüğünü ölçmeli. Tezde
betiğin sayıları geçerlidir.)*

> **SONRADAN GEÇERSİZLEŞTİ — AYNI GÜN.** Yukarıdaki parantez yazıldığında doğruydu: gün modeli
> o an yalnızca materyal kullanıyordu ve betik onu takip ediyordu. Birkaç saat sonra gün modeli
> `mat_sin_birlestir()`'e geçirildi (`hesap_surumu` 3) ve betik yine onu takip etti. Üretim-sadık
> paylar bu yüzden artık **%26,6 ve %27,7**; %27,2/%28,6 **yalnız materyal** kümesinin payıdır.
> Her iki sayı da doğru, farklı kümelerin sayısı — **tezde geçmesi gereken, üretimin gördüğü
> küme olduğu için %26,6/%27,7'dir.** Betik ikisini de basıyor (`gerekce/gun_ekseni.py` TABLO 2
> docblock'u). Kayıt silinmedi: o günün gerçeğini anlatıyor. Bugünkü popülasyon sıralaması (Cumartesi · Cuma · Pazar · Perşembe) bir
**artefakt** ve `KISISEL_GUN_SAYISI = 4` olduğu için ilk dört sıranın tamamını etkiliyor.

`Phase::SinavGunu` gereği o günlerde **hiçbir proaktif mesaj gitmiyor** — yani sıralama, asla
gönderim yapılmayacak günlerden besleniyor. İP-F'i saat için haklı çıkaran argümanın aynısı,
ama burada etki rastgele değil **haftanın gününde sistematik**. Düzeltme tek satır, henüz
yapılmadı (`TODO.md` Z15).

### Saat self-servisi: öğrenci dilimini yazarak değiştirebiliyor, ve bu HER mesajda ilan ediliyor

Günlük Kontrol mesajının self-servis notu artık iki ekseni birden duyuruyor: *"haftada kaç gün
mesaj istediğini (1-7 arası) ya da hangi vakti tercih ettiğini (Sabah, Öğleden sonra, Akşam,
Gece) yazman yeterli."* Öğrenci tek başına bir dilim adı yazınca beyanı güncelleniyor, onay
mesajı gidiyor, değişiklik ertesi değerlendirmeden itibaren geçerli oluyor.

**Niçin gerekliydi.** Dilim self-servisi kodda vardı ama **hiçbir yerde ilan edilmiyordu**.
Doz her mesajda ilan edildiği için herkeste çalışıyor; dilim ise yalnızca kendiliğinden
deneyende çalışıyordu. Üç grup bu boşluktan doğrudan etkileniyordu:

1. **Beyanı olmayan öğrenci** — saatini sistem seçiyor, haftalık değiştiriyor ve ona sapma
   sorusu hiç gitmiyor (çelişecek beyan yok). Elinde hiçbir kol yoktu.
2. **Vardiyalı çalışan** — deseni iki haftada bir dönüyor. Modal dilim faz boyunca
   KÜMÜLATİF olduğu için (plan F2b) bu öğrencide berabereye yakın takılıyor ve ayırt edici
   olmuyor; hiçbir kestirim onu takip edemez. Tek çözüm kendi yazması.
3. **Keşfedilebilirlik** — bir kez sorulup reddeden öğrenci yeteneği öğreniyor, hiç
   sorulmayan öğrenemiyordu.

**Bedeli (kabul edildi):** altı şablon sürüm yükseltmesi —
`gunluk_kontrol_duz_v3 → _v4`, `gunluk_kontrol_ovgu_v4 → _v5`, üçer persona. Eski adlar
SİLİNMEYECEK (silinen ad 4 hafta kilitli), yetim bırakılıyor. Meta'da 101 → 107 şablon.

**Dozun koşulları birebir taşındı:** tam metin eşleşmesi · açık akış yokken · oturumda bir kez ·
günlük sayaçtan muaf · önce gönder sonra kaydet · ize geçer.

**Dozda OLMAYAN bir kapı eklendi — `!$butonBasisiMi`.** Dilim adları aynı zamanda M1 saat
sorusunun buton metinleridir (Sabah/Öğle/Akşam); geçmiş bir mesajın butonuna BASAN öğrenci bir
şey yazmıyor, eski bir mesaja dokunuyor. O, bayat basış dalına ait ve kendi açıklamasını orada
buluyor. Doz rakamları hiçbir butonun metni olmadığı için orada bu ayrım gerekmiyordu.

**Oturum hakkı AYRI bayrak** (`oturumda_dilim_yazildi`): dozunu değiştiren öğrencinin aynı
oturumda saatini değiştirememesi için gerekçe yok. İkisi ayrı → oturum başına en fazla iki muaf
onay mesajı; sınırlı ve kabul edilmiş. Bayrağın varlık sebebi dozdakiyle aynı: onay sayaçtan
muaf olduğu için `Sabah → Akşam → Gece` yazan öğrenci sınırsız giden mesaj üretebilirdi.

**"Değişken" kabul edilir ama ilan edilmez.** Yazanın niyeti açık ("beni bir dilime sabitleme")
ve bu meşru bir beyandır — zinciri devreye sokar. Nota beşinci seçenek olarak eklenmedi; ne
anlama geldiğini anlatmak mesajı gereksiz uzatırdı.

**Kaynak ayrımı kuruldu.** `profil_degisiklik_gecmisi`'ne dilim olayları da yazılıyor ve
`DilimKaynagi` (anket / buton / yazarak) ile ayrılıyor — dozdaki `WeeklyHoursKaynagi`'nin eşi.
Olmadan, öğrencinin kendi hamlesi 53 binlik anket içe aktarımıyla aynı torbaya düşerdi ve
tezin "öğrenci zamanını kendi ayarladı mı" sorusu yanıtlanamazdı.

**Ölçüm:** `YanitTipi::DilimAdi` eklendi. `DozRakami` ile birebir aynı gerekçe — kabul edilip
edilmediğine bakılmaz; reddedilen deneme başka hiçbir yerde kayıtlı olmaz ve "kaç öğrenci
zamanını kendi ayarlamaya çalıştı" sorusu yalnızca buradan yanıtlanır.

**Bilinen bir çakışma ÖLÇÜLÜYOR, düzeltilmiyor.** `ZorlukNotBekleniyor`, router'ın serbest
metin yutan tek adımı. Not adımı açıkken "Akşam" yazan öğrencinin metni saat değiştirmez,
zorluk notu olur — öğrenci değiştirdiğini sanır. Yönlendirme kuralı eklenmedi: veri yokken
konan özel durum çürür. Bunun yerine `logger->warning` kondu; pilotta hiç düşmezse kural hiç
yazılmaz.

**Sapma varyantı (İP-E) BU KARARIN DIŞINDA.** Sistemin "erişimin başka bir zamanı işaret
ediyor" diye bir kez sorması ayrı bir iş; sıralama tersine çevrildi çünkü kalıcı not hem daha
geniş kapsamlı (herkese ulaşıyor) hem çok daha ucuz (kolon, akış adımı ve durum makinesi
gerektirmiyor).

### Zamanlama kişiselleştirmesi: sürekli saat kestiriminden MODAL DİLİME geçildi

Gönderim saati artık dakika hassasiyetli bir tahmin değil, dört dilimden birinin **başlangıç
saati**: Sabah 09:00 · Öğleden sonra 12:00 · Akşam 17:00 · Gece 22:00.

**Gerekçe iki ölçüme dayanıyor.** (1) Sürekli dairesel (sin/cos) ortalama, iki tepeli
öğrencide tahmini tepelerin ARASINA düşürüyordu — 204206244 için tahmin 06:13, oysa kütlesi
00–06 ve 12–17'de (plan K6). (2) Öğrencilerin baskın bir zaman dilimi yok: modal dilim,
öğrencinin etkinliğinin yalnızca **%48'ini** (sınav fazlarında %42) kapsıyor ve öğrencilerin
yalnızca %18,1'i yoğunlaşmış (plan F1). Dakika hassasiyetli bir saat, taşımadığı bir kesinlik
iddia ediyordu. Dilim kategoriktir, sayımla bulunur, dairesel ortalama sapmasına bağışıktır.

**Nerede:** YENİ `python/mesaj_zamanlamasi_dilim.py` · sınırların tek sahibi YENİ
`python/dilim.py` · `src/Enum/PreferredStudyTime::baslangicSaati()`.
Eski `python/mesaj_zamanlamasi_hibrit.py` **silinmedi** (üretimdeki mevcut değerleri o üretti,
tezde yöntem karşılaştırması için gerekli) ama cron'dan çıkarıldı ve başına uyarı kondu.

### Beyan artık SESSİZCE EZİLMİYOR — ezme yerine öneri

`MessageTimePriorityResolver`'ın iki kapısı (`DENEME_PENCERESI_GUN` = 14 ve
`FARK_ESIGI_SAAT` = 4,0) **silindi**. Kural tek cümleye indi: beyan varsa beyanın dilim başı,
yoksa gözlenen dilimin başı.

**Gerekçe.** `EngagementFlowMessages::zamanSaatKapanis()` öğrenciye *"seni bu saate göre
hatırlatacağım"* diyordu; 14 gün sonra sistem hiçbir bildirim göndermeden başka saate
geçebiliyordu — tezin şeffaflık iddiasıyla (Hansen ve Jespersen, 2013; Tip 2 + şeffaf) açıkça
çelişiyordu. Ayrıca `FARK_ESIGI_SAAT`'in özgün türetmesine dair hiçbir iz yoktu
(`method.md` §10 kural 1). Yerine geçen mekanizma **öneri**: gözlem başka bir dilimi
işaret ediyor ve bu dönem ≥ `SORMA_MIN_BIRIM` (10) birim birikmişse sistem **bir kez** sorar,
kararı öğrenci verir. Akış (İP-E) henüz yazılmadı; bayrak şimdilik yalnızca raporlanıyor.

**Bedeli:** isabet. Gözlem beyandan sapsa bile mesaj beyanın saatinde gider. Kabul edildi —
verilmiş sözün üstüne gitmemek isabetten önce gelir.

### `preferred_message_time` kolonu silindi

Kolon, `preferred_study_time`'ın `temsilciSaat()` ile saate çevrilmiş **kopyasıydı**: aynı
bilgiyi taşıyan ikinci kaynak, yani bu projede üç kez yaşanmış "elle tutulan kopya
kaynağından sapar" hatasının aynı sınıfı. Tek yetkili kaynak artık `preferred_study_time`.
`temsilciSaat()` metodu da silindi (09:00/13:00/19:00/23:00 eşlemesi
`degisken_kararlari.md` md. 7'de kayıtlı). `preference_set_at` **korundu** — artık hiçbir
mantık ona bağlı değil, yalnızca beyanın ne zaman verildiği kaydı.

**Veri kaybı yok, doğrulandı:** `preferred_message_time IS NOT NULL AND preferred_study_time
IS NULL` koşulunu sağlayan satır yoktu (9 satırın hepsinde ikisi de doluydu).
Migration: `Version20261230120000`.

### Gönderim saati haftada bir (pazartesi) güncellenir

Dilim her gece HESAPLANIR, `student_profile`'a yalnızca pazartesi YAZILIR.

**Gerekçe (beş ölçüm/argüman, `zamanlama-uygulama-listesi.md` T8).** Dönem içi görünür
kaymanın üçte ikisi **komşu** dilime, yalnızca %10,9'u karşı dilimedir — gecelik yazım bu
gürültüyü doğrudan öğrencinin telefonuna taşırdı. Modal dilim kümülatif sayımdan çıktığı için
oynaklık dönemin başına yığılı. 14 haftalık dönemde saat, gecelik yazımda ~98 kez, haftalık
yazımda en fazla 14 kez değişir. Haftalık tetikleyici tavanı (sabit 1) ve `observed_days`
zaten haftalık ölçekte. Popülasyon dilimi 51 kesitte hiç değişmedi, yani risk bireysel
kestirimdeydi.

**Bedeli:** gerçekten değişen desen gönderime en fazla **6 gün** gecikmeli yansır. Tezde
sınırlılık olarak raporlanacak.

### Faz bazlı kestirim kademesi korundu — ölçümle

Hacim eşlenmiş sınamada (plan §3.5, TABLO 5) öğrencinin **kendi fazından** gelen veri, eşit
sayıda dış-faz verisini normal haftada **3,7 puan** geçiyor (McNemar *p* = 0,001); sınav
fazlarında fark yok. Hacim serbestken (TABLO 4) dönem geneli kestirim öndeydi, ama o
karşılaştırmada `[A2] ⊃ [A1]` olduğu için faz kimliği örneklem hacminden ayrışmıyordu. İki
etki birden var — bu yüzden zincir **faz önce, dönem geneli yedek** sırasını koruyor.

Bu, F8'in ilk hâlindeki **"tek dilim"** kararını değiştirir: o karar faz bazlının ne
kaybettirdiğini (kapsam: %36–49 popülasyona düşüyor) ölçüp ne kazandırdığını ölçmeden
verilmişti. %7,5 rakamı "tek dilim"in değil, zincirin **2. kademesinin** kapsamıdır.
Kategori: kademenin **varlığı** H → C (değeri değil).

### `VARSAYILAN_SAAT` 10:00 → 12:00

Eski değerin gerekçesi *"gün içi, makul bir an"*dı — gerekçe değildi (kategori I). Yeni değer
2025 Bahar havuzunun modal diliminin başlangıcı; liderliği 51 kesitte hiç değişmedi.
Kategori I → A. Pratikte ~0 öğrenciye ulaşır (Python her öğrenciye en azından popülasyon
dilimini yazıyor).

### Sınav günleri dilim hesabından çıkarıldı

Dört sınav günü dönemin tüm etkinliğinin **%13,9'unu** taşıyor (koşumda doğrulandı: 577.274
olay) ve dâhil edildiklerinde sınav öncesi fazının popülasyon dilimini tek başlarına Gece'ye
çekiyorlar; hariç tutulunca Öğleden sonra oluyor — **on saatlik fark**. O günlerde zaten hiç
proaktif mesaj gitmiyor (`Phase::SinavGunu`), dolayısıyla gönderim saatini bilgilendirmemeli.

**Yan etki (ölçüldü):** yalnızca sınav günlerinde etkinliği olan öğrenciler artık popülasyon
yedeğine düşüyor — dönemde hiç birimi olmayan öğrenci 3.991'den **6.393'e** çıktı (%7,5 → %12,0).
Kabul edildi; tezde sınırlılık olarak yazılacak.

### Saat beyanı serbest metinle de verilebiliyor

`PreferredStudyTime::fromButonMetni()` yalnızca `tryFrom()` idi: birebir ve büyük/küçük harfe
duyarlı. "Gece" çalışıyordu, "gece" çalışmıyordu. WhatsApp'ın şablon başına **3 buton** sınırı
yüzünden dördüncü dilim buton olarak sunulamıyor — öğrencinin yazması gerekiyor. Artık
normalize ediliyor (kırılmaz boşluk, en dash, Türkçe İ/I) ve çekimli biçimler tanınıyor
("geceleri", "akşamları", "gece yarısı"). Soru metnine *"Gece yazmanız yeterli"* eklendi.
**Şablon sürümü gerekmedi** — mesaj 24 saatlik pencerede reaktif gönderiliyor.

Çıkış niyetinin dilim sanılmaması denetleyicinin SIRASIYLA korunuyor (çıkış dalı önce
çalışır); varyant listesi de kasıtlı olarak dar tutuldu ve testle çivilendi.

---

## 2026-12-28

### Günlük Kontrol övgü metni ölçtüğü şeye indirildi (`gunluk_kontrol_ovgu_v4_*`)

Övgü metni "son zamanlarda güzel bir tempo yakaladınız" diyordu. Seçim kuralı ise tek bir
olaya bakıyor: **son gönderilen mesajdan sonra en az bir erişim var mı**
(`EvaluateDailyTriggersCommand`'ın `$erisimVarMi` hesabı). Yani metin bir eğilim iddia
ediyordu, veri ise tek bir olayı gösteriyordu; mesaj kaydını okuyan jüri üyesi bunu görürdü.
Yeni metin: "son mesajımızdan sonra göz atmışsınız — güzel."

**Derecelendirme (erişim sayısına göre kademeli övgü) tercih EDİLMEDİ:** üç yeni kalibre
edilmemiş eşik getirirdi, övgüyü takdirden nota çevirirdi, ve `social_comparison_optin`
kapısının arkasına bilinçle konmuş karşılaştırmayı izinsiz geri getirirdi. Ayrıca mevcut kural
tezin birincil sonucuyla (mesajı izleyen 24 saatte erişim) hizalı; kümülatif sayıya bağlanması
mesaj başına etkiyle dönem eğilimini tek mesajda harmanlardı.

**Bedeli:** üç yeni şablon (Meta'ya 2026-12-28'de gönderildi, PENDING). `_v3` adları yerinde
bırakıldı — silinirse ad 4 hafta kilitlenir ve geri dönüş kalmaz. Yerel tanım 102.

**Nerede:** `EngagementFlowMessages::gunlukHatirlatmaOvgu()` (gerekçe docblock'ta),
`WhatsAppTemplate::GunlukHatirlatmaOvgu`, `config/whatsapp/templates.json`.

## 2026-12-11

### Simülasyon pencereleri üretimle hizalandı — T3'ün "sınanmadı" görünmesinin asıl sebebi

`DonemSimulasyonuTest::erisimOzetiniGuncelle()` haftalık pencereleri `BETWEEN gun-6 AND gun`
biçiminde kuruyordu; üretimdeki `python/ogrenci_erisim_ozeti.py` ise **yarı açık ve bugünü
dışlayan** pencereler kullanıyor:

```
kumulatif    = islem_zamani <  bugun
bu_hafta     = [bugun-7,  bugun)
gecen_hafta  = [bugun-14, bugun-7)
onceki_hafta = [bugun-21, bugun-14)
```

Benim tanımım bir gün kayıktı ve **bugünü içeriyordu** — yani 02:30'daki değerlendirmede
henüz gerçekleşmemiş erişimleri sayıyordu. Geleceği sızdıran bir hata; `bu_hafta`'yı şişirdiği
için de T3'ün (iki ardışık yarılanma) koşulunu bastırıyordu. Karar: **harness üretim tanımını
birebir kopyalar**, kendi makul görünen tanımını kurmaz.

### T3 arketip ölçütü: takvim haftası kovaları DEĞİL, kayan pencere + öncelik muafiyeti

Pencereler düzeltildikten sonra bile T3 tetiklenmedi. Sebep seçim ölçütündeydi:
`simulasyon_arketip_secimi.py` T3 desenini **takvim haftası kovalarıyla** arıyordu, oysa
`DailyTriggerEvaluator` kayan pencerelere bakıyor. Ayrıca öncelik sırası **T1 > T2 > T3**
olduğu için son 7 günde hiç erişim yoksa T2 öne geçer ve T3 hiç değerlendirilmez — seçim
ölçütü bunu hiç hesaba katmıyordu.

Ölçüm (2024/2 havuzu, 53.455 öğrenci):

| Ölçüt | Öğrenci | Havuzun %'si |
|---|---|---|
| Haftalık kova deseni (eski, yanlış ölçüt) | 7.611 | %14,2 |
| + hiç ≥7 gün boşluk yok | 566 | %1,1 |
| **Kayan pencere + o gün T2 kazanmıyor** (üretim semantiği) | **4.605** | **%8,6** |

Karar: ölçüt kayan pencereye çevrildi (`_t3_kayan_pencere()`). Seçilen öğrenci değişti
(123418218 → test 990002) ve T3 simülasyonda tetiklendi: 2027-05-23'te
`bu 1 / geçen 15 / önceki 37` — koşulu birebir sağlıyor.

**Tez için anlamı:** T3 kâğıt üstünde %14'lük bir desen, uygulamada %8,6. Fark öncelik
sırasından geliyor; T3'e uyan öğrencilerin yarısında T2 önce tetiklendiği için T3 hiç
görülmez. Tetikleyici yaygınlığı bildirilirken **öncelik sırası sonrası** oran verilmeli.

### Simülasyon idempotensi: anket kolonları tohumdan geri okunuyor

Hizalama sonrası ikinci koşu birinciden farklı çıktı: **320 → 241 gönderim**, tercih saatleri
13:00/19:00 → 09:00. Sebep: M1 Zaman dalı ve "saat tercihi güncelleme" kanalı
`preferred_study_time` / `preferred_message_time` / `weekly_hours_available`'ı **koşu içinde
değiştiriyor**, `simulasyonuSifirla()` ise bu kolonlara dokunmuyordu (sabit bir değere çekmek
de olmazdı — anketi silerdi).

Karar: `simulasyon_veri_kaydirma.py` yazdığı profil satırının anlık görüntüsünü
**`simulasyon_tohum_profil`** tablosunda bırakıyor; sıfırlama anket kolonlarını buradan geri
alıyor. Tablo Doctrine'in bilmediği Python-yönetimli bir tablo (`gun_tahmini_gecmisi` deseni)
ve şema sapmasın diye her koşuda `LIKE student_profile` ile yeniden yaratılıyor.

Doğrulandı: üç ardışık solo koşu birebir aynı; takım içi koşu da solo koşuyla aynı (yalnızca
üretim damgası farklı). 51 test, 413 doğrulama geçiyor.

### Yanıt politikası sınav öncesi varyantlarını kapsıyor

T3 ilk tetiklendiğinde `tetikleyici_t3_sinav_oncesi_v1_v3` gitti ama politikada karşılığı
yoktu; mesaj yanıtsız kaldı ve **kapanış yönlendirmesi (K3) o dalda hiç yürümedi**. Politikaya
T2/T3/T4'ün sınav öncesi varyantları ve T4 Normal eklendi. Buton metinleri
`WhatsAppTemplate::butonlar()`'dan birebir alınır — webhook gelen metni butonla eşleştirerek
yönlendiriyor, yaklaşık metin sessizce düşer.

Sonuç: **15 kanalın 15'i sınandı** (önceki durum 14/15, T3 eksikti).

## 2026-12-10

- **DÖNEM SİMÜLASYONU ÇALIŞIYOR — dönem başından sonuna, gün gün, tek öğrenciyle.**
  *Parçalar:* `test-senaryolari/simulasyon-tohum.sh` (tohumu TEST şemasına atar) +
  `tests/Simulasyon/DonemSimulasyonuTest.php` (97 günü yürütür) → çıktı
  `test-senaryolari/donem-simulasyonu-998851.md`.
  *Döngü:* her gün için (1) `ogrenci_erisim_ozeti` O GÜNE KADARKİ erişimlerden yeniden
  hesaplanır — yoksa tetikleyiciler dönem sonu fotoğrafına bakar ve T2/T3 anlamsızlaşır;
  (2) saat 02:30'a kurulup `--tarih=D` ile gece kararı koşar; (3) kuyruğa satır düştüyse saat o
  satırın `target_at`'ine **15 dakikalık cron tikine yuvarlanarak** kurulur ve `--simdi` ile
  dispatcher koşar (dispatcher'ı her saat koşturmaktan hem hızlı hem gerçeğe uygun);
  (4) giden mesaja arketip politikasıyla GERÇEK `POST /webhook/whatsapp` üzerinden yanıt
  verilir, reaktif zincir butonsuz kapanışa kadar oynanır; (5) öğrenci durumu ve her mesaj
  nota yazılır.
  *Gerçek gönderim YOK — üç katman:* test şeması, casus istemciler, `services_test.yaml`
  içindeki `MockHttpClient` + sahte kimlikler.
  *TEK ÖĞRENCİ bilinçli (kullanıcı kararı):* 40 kişi örneklem düşüncesiydi, oysa simülasyonun
  işi kod yollarını koşturmak. Bir kişi kronolojik yürüyüşü ve A1 iddiasını kanıtlar; karşılıklı
  dışlayan yollar (hiç yanıtlamayan / çıkan / M1'in diğer iki dalı) tek kişide test EDİLEMEZ —
  onlar için arketip başına BİRER öğrenci, sonraki aşama.
  *Sınanan (20 proaktif gönderim):* günlük kontrol 14 (övgü/düz seçimi erişime göre), sınav günü
  4 (vize+final, iki gün), M1 açılışı (T2'den) 1 ve ardından TAM ağaç — "Zamanım yok" →
  zamanTakip → "Haftada 1 oturum" → saat sorusu → "Sabah" → kapanış, T2 Sınav Öncesi varyantı 1.
  **Saat önceliği baştan sona görünür hâlde çalıştı:** 09:00 (tercih) → 14 günlük pencere
  2027-03-09'da kapanınca **22:00** (gözlenen 21:48, `secenek_b_bireysel`, dairesel fark 11,2
  saat > 4) → M1'de "Sabah" seçilince pencere yeniden açıldı ve 09:00'a döndü → Final Öncesi
  fazında **18:30** (o fazın gözlemi 18:21). Saat enjeksiyonu olmadan bu dalların hiçbiri
  görünmezdi.
  *SINANMAYANLAR ve nedenleri nota yazıldı:* T1 (öğrencinin 1. haftada erişimi var), T3 (bu
  desende iki ARDIŞIK yarılanma yok), T4 (kohort medyanı tek öğrenciden hesaplanıyor; kimse
  kendi medyanının %70'inin altına düşemez), 72 saat hatırlatması (yanıtsız kalan tetikleyicinin
  72. saati dönem sonundaki Sınav Günü satırına denk geldi, o gün kuyrukta bekleyen satır olduğu
  için atlanıyor), çıkış/oturum sınırı (yanıt politikası işbirlikçi).
  *BULUNAN KUSUR — idempotens:* ilk iki koşum FARKLI çizelge üretti (28 vs 20 mesaj, birinde M1
  var birinde yok). Sebep: ilk koşumun bıraktığı `last_barrier_type` M1'i bastırıyor, ayrıca
  önceki testlerden kalan `scheduled_message` satırları günlük kontrolün övgü/düz seçimini
  çeviriyordu. Harness artık her koşumda öğrencinin DEĞİŞKEN durumunu ve mesaj geçmişini
  sıfırlıyor (davranış verisine dokunmadan); iki ardışık koşumun çıktısı artık **birebir aynı**
  (üretim tarihi satırı hariç, diff ile doğrulandı). İlk raporladığım 28 sayısı kirli koşumdandı;
  yeniden üretilebilir sayı **20**.

- **Dönem simülasyonu — "şimdi" tek bir servise taşındı (saat enjeksiyonu).**
  *Sorun:* kod zamanı doğrudan işletim sisteminden alıyordu (`new \DateTimeImmutable()`,
  src'de 28 yer). Zaman dışarıdan verilemediği için dönem simülasyonu mümkün değildi.
  *Çözüm:* `App\Service\Saat` (psr/clock'un `ClockInterface`'ini uygular) ve test ikizi
  `tests/Webhook/SahteSaat`. Desen yeni değil — `WhatsAppClient`/`CasusWhatsAppClient`
  ikilisinin ZAMAN için aynısı. **Yeni bağımlılık YOK:** `symfony/clock` kurmak yerine
  `psr/clock` arayüzü (zaten kurulu) uygulandı; ihtiyacımız tek bir metot.
  *Kapsam — yalnızca MANTIK taşıyan okumalar (10 yer):* denetleyicide ana `$simdi`, tekrar
  koruması ve üç `gidenKaydet` damgası; `app:zamanlanmis-mesajlari-gonder` (`--simdi`'nin
  varsayılanı), `app:simule-webhook-yaniti`, `app:send-tanitim`,
  `app:degerlendir-gunluk-tetikleyiciler` (`--tarih`'in varsayılanı + `ScheduledMessage.createdAt`)
  ve `preference_set_at` zinciri. DIŞARIDA: entity'lerdeki `touch()`/`updated_at` (denetim
  damgası) ve Meta'nın kendi `timestamp` alanından üretilen anlar — simülasyonun davranışını
  etkilemiyorlar.
  *`preference_set_at` için imza değişti:* `StudentProfile::setPreferredMessageTime()` artık
  anı parametre alıyor; `EngagementFlowService::zamanSaatYanitiIsle()` ve `WebhookYanitRouter`
  elindeki `$simdi`'yi geçiriyor. Gerekçe: o damga `MessageTimePriorityResolver`'ın **14 günlük
  deneme penceresini** hesapladığı değer, yani mantık taşıyor — gerçek saate bağlı kalsa pencere
  sıkıştırılmış koşumda hiç kapanmaz ve "gözlenen saat tercihi ezer" dalı hiç çalışmazdı.
  *Üretimde davranış DEĞİŞMEDİ:* gerçek saat aynı değeri döndürüyor; 50 testlik süit yeşil.
  *Testle kanıtlandı (`tests/Webhook/SaatEnjeksiyonuTest.php`, 4 test):* sahte saat konulduğunda
  `preference_set_at` ve `oturum_mesaji.olusturulan_at` SİMÜLE zamana yazılıyor, "1 hafta sonra"
  yanıtı `silence_until`'ı simüle zamandan +7 gün kuruyor, saat koşum içinde ilerletilebiliyor.
  Bu test şart: çağrıları servise taşımak testler geçtiği sürece "çalışıyor" gibi görünür, asıl
  soru veritabanına hangi zamanın yazıldığıdır.
  *Kurulumda iki tuzak (ikisi de çalıştırılarak bulundu):* (1) `Saat` `final` OLAMAZ — test
  ikizi ondan türüyor. (2) Test konteynerinde `ClockInterface` kimliğine `set()` YAPILAMAZ:
  takma ad derleme sırasında çözülüp kaldırılıyor ("service or alias has been removed or
  inlined"), deneme istisna fırlatıp çekirdeği ayakta bırakıyor ve sonraki testler "kernel
  already booted" ile zincirleme düşüyor. Değiştirme `App\Service\Saat` kimliğiyle yapılmalı.

- **Dönem simülasyonu — Adım A: dispatcher'a `--simdi` (zaman yolculuğu) eklendi.**
  *Niye gerekliydi:* `app:degerlendir-gunluk-tetikleyiciler` zaten `--tarih` alıyordu, ama
  dispatcher'ın hiç `configure()`'u yoktu; `findDue()` `target_at <= NOW()` sorduğu için 2027
  tarihli kuyruk satırları hiçbir zaman "zamanı gelmiş" sayılmıyordu. Dönem simülasyonu bu
  yüzden mümkün değildi.
  *Değişiklik küçük tutuldu:* komut `$simdi`'yi zaten baştan sona taşıyordu (findDue, markSent,
  günlük/haftalık sayaçlar, oturum açılışı, `oturum_mesaji`); tek değişiklik onun nereden
  geldiği.
  *PROD'DA REDDEDİLİR, kozmetik değil:* bu komut GERÇEK gönderim yapıyor ve geçmiş bir `--simdi`
  ileri tarihli satırları bir anda gönderilebilir hâle getirir — 2026-11-10'daki "jeton
  yenilenince birikmiş ne varsa gider" kazasının elle tetiklenmiş hâli. Muhafız testle
  doğrulandı.
  *KATI BİÇİM (çalıştırılarak bulunan iki sebep):* `new \DateTimeImmutable($deger)` yerine
  `createFromFormat('!Y-m-d[ H:i[:s]]')`. (1) `DateMalformedStringException`'ın mesajı hatalı
  baytı HAM taşıyor; Türkçe bir girdide (`"dün olabilir"`) geçersiz UTF-8 üretiyor ve Symfony'nin
  blok biçimlendiricisi mesajı YUTUYOR — operatör boş bir `[ERROR]` görüyordu. `php -l` bunu
  yakalamaz, testi yazınca çıktı. (2) Serbest `strtotime` sözdizimi (`"+1 day"`, `"yesterday"`)
  sessizce çalışıp zaman yolculuğunu kazaya çevirirdi. `!` öneki belirtilmeyen alanları
  sıfırlıyor, yoksa `--simdi=2027-03-15` gerçek saatle karışık bir an üretirdi.
  *Testler:* `tests/Command/DispatchZamanYolculuguTest.php` (11 test) — prod muhafızı, altı
  geçersiz girdi, üç kabul biçimi + sıfırlama, ve ASIL doğrulama: kuyruğa 2027-03-15 09:00
  hedefli satır konup eşiğin iki yanında koşuluyor (08:59 → gönderilmiyor, 09:00 → gönderiliyor).
  *Yeni test aracı:* `tests/Webhook/CasusWhatsAppTemplateSender.php` — `CasusWhatsAppClient`'ın
  PROAKTİF karşılığı. Dönem simülasyonu harness'ının ön koşulu: 14 haftalık koşum aksi halde
  yüzlerce gerçek WhatsApp mesajı atardı.

- **BULGU: Meta, MARKETING şablonlarını kabul edip sonra düşürüyor (hata 131049).** İlk gerçek
  T0 gönderimi API tarafından kabul edildi (wamid döndü), **9 saniye sonra** `failed` bildirimi
  geldi: *"In order to maintain a healthy ecosystem engagement, the message failed to be
  delivered."* İkinci deneme de aynı şekilde düştü (11:23:51 ve 11:32:24).
  *Kapsam:* 131049 **yalnızca MARKETING** kategorisine uygulanan, alıcı başına bir tavan;
  UTILITY ve AUTHENTICATION dışında. Projedeki 93 şablonun TAMAMI MARKETING
  (2026-10-25 kararı), yani her proaktif kanal (T0, T1-T4, M1, günlük kontrol, 72 saat,
  sınav günü) bu riske açık. Meta'nın onayladığı kategoriler incelendi: 98 şablonun 96'sı
  MARKETING, UTILITY olan 2 tanesi Meta'nın kendi örnekleri — yani sınıflandırıcı bizim
  içeriğe UTILITY der mi, HENÜZ BİLİNMİYOR.
  *Tez açısından:* düşen mesajlar rastgele düşmüyor, Meta düşük etkileşimli alıcıları eliyor —
  eksik veri **yanlı** olur. Değerlendirme tasarımı §4.1'in "teslim edilmemiş mesajlar
  analizden çıkarılır" kuralı ancak teslim kaydı varsa uygulanabilir.
  *Gözlenen kurtarıcı:* öğrenci iş numarasına bir mesaj yazdıktan (11:34:46 "Merhaba") sonra
  gönderilen T0 denemesi için **başarısızlık bildirimi gelmedi** — yani etkileşim geçmişi
  açılınca MARKETING şablonu geçmiş görünüyor. **T0 için bu çözüm değil:** T0 tanımı gereği
  ilk temas, yani her katılımcı "soğuk" alıcı. UTILITY'ye geçiş kararı ERTELENDİ (kullanıcı
  kararı); tek şablonla test edilecek.

- **T0 gönderimi artık teslim muhasebesine giriyor + damga teslim durumuna bağlandı.**
  *Bulunan delik:* `app:send-tanitim` hiçbir tabloya satır yazmıyordu, bu yüzden
  `teslimDurumuGuncelle()` eşleşecek satır bulamadı ve 131049 düşmesi **yalnızca 2,4 GB'lık
  dev.log'da** kaldı (`UPDATE … WHERE wamid = …` 0 satır etkiledi). Diğer tüm proaktif
  kanallar dispatcher üzerinden bu satırı zaten yazıyordu; T0 tek istisnaydı.
  *Yapılan:* (1) gönderim sonrası `oturum_mesaji`'ye satır (`oturumId` NULL — T0 bilerek oturum
  açmıyor; metin olarak gövde değil ŞABLON ADI, gövde Meta'da saklandığı için), (2) `wamid`
  artık ZORUNLU — gelmezse damga da kayıt da yazılmaz ve komut `FAILURE` döner,
  (3) `failed` bildirimi gelince `tanitim_yaniti_bekleniyor_at` **geri alınıyor**
  ({@see \App\Controller\WhatsAppWebhookController::tanitimDamgasiniGeriAl()}).
  *Niye (3) kritik:* damga duruyorken mesaj ulaşmadıysa öğrenci "hiç görmediği bir mesajın
  bağlamında" sayılıyordu; yazacağı ilk metin çıkış ifadesi olsa kaynak `tanitim` olacak ve
  çıkış **GERİ DÖNÜŞSÜZ** uygulanacaktı. Hayalet bir mesaj yüzünden telafisi olmayan sonuç.
  2026-12-10'da bu durum canlıydı (öğrenci 2572), damga elle temizlendi.
  *Ayırt etme:* `oturum_mesaji.metin` şablon adını taşıdığı için `WhatsAppTemplate::TanitimT0`
  değerini içerip içermediğine bakılıyor — persona soneki ve sürüm numarası aranmıyor, tek
  kaynak enum. Testler: `tests/Webhook/TeslimDurumuTest.php` (4 test).

- **`/isletim` haftalık kontrolüne iki yeni adım eklendi (7 ve 8).**
  *7 — teslim edilemeyen mesajlar:* hata kodu bazında 7 günlük sayım + etkilenen öğrenciler.
  Gerekçe: bugünkü düşme ancak log elle tarandığı için görüldü; 14 hafta boyunca sistematik bir
  düşme dönem sonu analizine kadar fark edilmezdi.
  *8 — şablon kategorisi ve durumu:* Meta onaylı bir şablonun kategorisini KENDİ BAŞINA
  değiştirebiliyor ve app `message_template_category_update` alanına **abone değil** (abone
  alanlar: `messages`, `message_template_status_update`, `message_template_quality_update` ve
  hesap/numara alanları). Yani UTILITY'ye geçilse bile MARKETING'e geri çevrilme sessiz olur.
  Haftalık tarama bunu bir haftalık kayıpla sınırlar; kalıcı çözüm o alana abone olmak.
  *Müdahale eşikleri tablosuna iki satır:* 131049 tek vakada DUR (tekrar denemek çözmez),
  kategori değişimi tek şablonda o noktanın gönderimini durdur.

- **YAN ETKİ, dikkat: öğrenci 2572'nin `silence_until`'ı temizlendi.** "Merhaba" yazması
  yeniden etkinleştirme dalını tetikledi ve o dal `silence_until`'ı `NULL`'a çekti — yani
  `TODO.md` #14'teki toplu susturma mitigasyonu bu öğrenci için artık geçerli DEĞİL.
  `ogrenci_erisim_ozeti`'ndeki son erişim 2025-05-27 (562 gün) olduğu için gece 02:30 işi
  **T2'yi tetikler**, barrier boş + bekleyen akış yok olduğundan **M1 kuyruğa girer** ve
  dispatcher ertesi sabah ~09:00'da (tercih edilen saat: Sabah) gerçek bir mesaj gönderir.
  Bilinçli bırakılırsa ücretsiz bir deney: etkileşim geçmişi açılmış bir numarada MARKETING
  şablonu geçiyor mu sorusunu cevaplar.

- **Yeni WABA canlıya hazır: 98/98 şablon APPROVED + webhook aboneliği bağlandı.**
  *Şablonlar:* 2026-12-08'de yüklenen 93 şablonun tamamı Meta'da onaylandı (toplam 98 = 93 +
  Meta'nın 5 örnek şablonu). `tanitim_t0_v3_{gy,yy,iy}` dahil hiç red yok. Böylece `TODO.md`
  #0 ve #15 kapandı: T0 artık `_v3` ile, tek butonla (`Tamam`) ve `mesaj göndermeyi durdur`
  ifadesiyle gönderilebilir durumda.
  *Webhook aboneliği:* `POST /{WABA}/subscribed_apps` → `{"success": true}`. Yeni WABA
  kurulduğunda yalnızca Meta'nın kendi `WA DevX Webhook Events 1P App`'ine abone geliyordu;
  bizim app (`1089961696864700`) elle abone edildi. İkisi birlikte abone kalıyor — Meta'nın
  uygulaması panelin test aracı, zararsız.
  *Niye kritikti:* abonelik olmadan gelen hiçbir mesaj webhook'a ULAŞMIYOR. Şablonlar
  onaylandığı an T0 teknik olarak gönderilebilir hâle geldiği için risk büyümüştü: öğrencinin
  `Tamam`'ı da `mesaj göndermeyi durdur` talebi de sessizce kaybolacak, T0'ın "onayını alıp
  hemen keseriz" sözü tutulmayacaktı.
  *Uçtan uca doğrulandı:* doğru `WHATSAPP_VERIFY_TOKEN` ile gönderilen challenge geri döndü,
  yanlış jeton `Forbidden` aldı — Meta'nın doğrulama akışı çalışıyor.
  *Kalan tek açık nokta (bkz. #17):* callback URL hâlâ ngrok dev tüneli. Tünel şu an ayakta
  ve prod alanı da yanıt veriyor, yani geçiş panelde tek ayar; pilot öncesi yapılmalı.

---

## 2026-12-08

- **Anket formu `v12` ile kod arasındaki Soru 6 uçurumu kapatıldı: import tarafına eşleme
  katmanı** (`PreferredStudyTime::fromAnketEtiketi()`).
  *Bulunan arıza:* `v12` seçenekleri ARALIKLI etiketlerle sunuyor (`Sabah (06:00–12:00)`,
  `Öğleden sonra (12:00–17:00)`, `Akşam (17:00–22:00)`, `Gece (22:00 sonrası)`,
  `Belirli bir saat yok`) ve hiçbiri enum değerleriyle eşleşmiyordu. `tryFrom()` her satırda
  `null` dönüyor, saat tercihi **hiç kaydedilmiyordu** — yalnızca bir uyarı sayacı artıyordu,
  yani sessiz veri kaybı.
  *Niye form değil kod değişti:* aralıklı etiketler öğrenciye daha anlaşılır; enum değerlerini
  uzun etiketlere çevirmek ise `columnDefinition` + migration + mevcut 11 satırın dönüşümü
  demekti. Ayrıca M1 butonları 20 karakter sınırına takılıyor, yani kısa değerler zorunlu.
  Eşleme katmanı üç kaynağı birden kabul ediyor: `v12` etiketleri, çıplak enum değerleri (eski
  form) ve M1 buton metinleri.
  *İKİ GERÇEK TUZAK, ikisi de docx okunarak bulundu:* (1) etiketlerdeki boşluklar **kırılmaz
  boşluk** (U+00A0), aralık çizgisi **en dash** (U+2013) — düz boşluk/tire ile yazılmış bir
  eşleme sessizce başarısız olurdu; normalleştirme ikisini de düzleştiriyor. (2) Türkçe
  küçültme: `mb_strtolower('SONRASI')` → `sonrasi`, hedef `sonrası`. Bu metotta `I → ı`
  eşlenmek ZORUNDA — denetleyicideki `normalizeEslesmeMetni()`'nin `I → i` kuralının TERSİ, ve
  orada o kural doğru (tek bir ASCII anahtar ifade). İki normalleştirici bilinçli olarak ayrı.
  *ÇOKLU SEÇİM:* form "birden fazla işaretleyebilirsiniz" diyor ama `preferred_study_time` tek
  bir değer ve `temsilciSaat()` tek bir saat dönüyor. Karar: **ilk tanınan dilim kullanılır** ve
  komut bunu AYRI bir uyarı satırı olarak yazar — seçim sessizce yutulmuyor. Kalıcı çözüm
  (formu tek seçime çevirmek ya da listeyi ayrı kolonda saklamak) açık madde.
  *Uçtan uca doğrulandı:* test şemasında gerçek bir `.xlsx` ile `app:import-ybs-anketi`
  koşuldu — `Gece (22:00 sonrası)` → Gece/23:00, çoklu hücre → Sabah/09:00 + uyarı,
  `Belirli bir saat yok` → Değişken/saat yok.

- **`student_term` artık YARIYIL olarak kabul ediliyor (1-8).** `v12` formu "Kaçıncı
  yarıyıldasınız?" diye soruyor ve 1.-8. yarıyıl sunuyor; eski form "2. dönem / 3. dönem"
  diyordu.
  *Eklenen doğrulama:* aralık 1-8 dışındaki değer reddedilir (uyarı sayacına yazılır).
  Önceden metindeki her sayı kabul ediliyordu — `"2020"` yazan bir hücre sessizce
  `student_term = 2020` oluyordu (duman testiyle doğrulandı).
  *ANLAM KAYDI, dokümanları etkiliyor:* yarıyıl ≠ sınıf. `CLAUDE.md`'deki "birincil örneklem
  3. sınıf" ifadesi bu alanın diliyle **5./6. yarıyıl** demektir; `student_term = 3` diye
  filtrelemek 2. sınıfı seçer. Alan şu an kodda hiçbir kararda OKUNMUYOR (yalnızca anketten
  yazılıyor), yani tuzak henüz bir sorguya dönüşmedi — örneklem filtresi yazılırken buraya
  bakılmalı. Ayrıca `v12` sekiz yarıyılın tamamını kabul ediyor, yani form artık örneklemi
  daraltmıyor; "birincil örneklem 3. sınıf" kararıyla birlikte gözden geçirilmeli.

- **Anket Soru 6'ya "Gece" seçeneği eklendi, 23:00'a eşlendi.**
  *Yalnızca ANKET seçeneği:* M1 akışının saat sorusu Sabah/Öğle/Akşam olarak KALIYOR — sebebi
  WhatsApp'ın mesaj başına **3 buton** sınırı, ki "Gece" 2026-10-12'de tam bu yüzden
  kaldırılmıştı. Ankette böyle bir sınır yok. Asimetri bilinçli ve yeni değil: "Değişken" de
  ankette var, butonlarda yok.
  *Saat eşlemesi:* Sabah 09:00 · Öğle 13:00 · Akşam 19:00 · **Gece 23:00** · Değişken `null`.
  *KABUL EDİLEN BEDEL:* bu tercihi işaretleyen öğrenciye proaktif mesaj gerçekten **23:00-23:15**
  arasında gider (dispatcher 15 dakikada bir koşuyor). İki sonucu var ve ikisi de kayda geçti:
  (1) **onam formunda gece gönderimi açıkça belirtilmelidir**, aksi halde öğrenciye
  söylenmemiş bir şey yapılır; (2) T0 şu an yalnızca GÜN sözü veriyor, saat sözü hiç vermiyor —
  bu haliyle çelişki yok, ama T0'a saat bilgisi eklenirse `_v4` gerekir.
  *Kalıcı kilit DEĞİL:* 14 günlük deneme penceresinden sonra öğrencinin kendi etkileşiminden
  türeyen bir gözlem ({@see GozlemYontemi::SecenekBBireysel}) 23:00'dan 4 saatten fazla saparsa
  tercihin önüne geçer.
  *Nerede:* `PreferredStudyTime::Gece` + `temsilciSaat()`, `StudentProfile`'ın
  `columnDefinition`'ı ve `migrations/Version20261208120000.php` (değer enum listesinin SONUNA
  eklendi — araya sokmak mevcut satırların dönüşümünü riske atardı; sona ekleme MySQL 8'de
  tabloyu yeniden yazmıyor). Dev ve test şemalarına uygulandı.
  *Yan etki:* `fromButonMetni()` aslında `tryFrom()` olduğu için saat sorusu adımında "Gece"
  YAZAN öğrenci de artık kabul edilir (önceden seçenek hatırlatması alıyordu) — senaryo
  tablosunda 21b.
  *Testler:* `tests/Enum/PreferredStudyTimeTest.php` — beş dilimin saat eşlemesi ve dizgi
  eşleşmesi. Eşleme tablosu `cases()` sayısıyla karşılaştırıldığı için yeni bir dilim eklenip
  saati yazılmazsa test düşer (`php -l` bunu yakalamaz, `UnhandledMatchError` ancak gece 02:30
  işi koşarken ortaya çıkardı).

- **Tanıtım (T0) mesajına verilen ilk yanıt artık kendi metnini alıyor** — yeni
  `EngagementFlowMessages::tanitimYanitiAlindi()`, oturum bildirim dalının DÖRDÜNCÜ varyantı.
  *Gerekçe:* T0'a "Tamam" diyen öğrenci `akisTamamlandiBilgilendirmesi()`'ne düşüyor ve ilk
  temasta **"Bu konuşmayı tamamlamıştık, o yüzden burada bekleyen bir soru yok"** cümlesini
  görüyordu — tamamlanmış bir konuşma yoktu, T0 öğrencinin gördüğü İLK mesajdı. Aynı sınıf
  hata günlük kontrol kanalı için 2026-10-30'da düzeltilmişti; T0 o düzeltmeyi almamıştı.
  *İçerik:* T0 gövdesinin kendi iki sözünü tekrarlıyor ("ankette belirttiğin çalışma
  günlerinde gelecek", "arada bir kısa bir durum sorusu") + öğrencinin gerçekten
  yapabileceği tek ayarı söylüyor (1-7 arası bir sayı). **Çıkıştan bilerek bahsetmiyor:**
  T0 gövdesi nasıl durdurulacağını zaten söylüyor, ikinci kez hatırlatmak ilk temasta çıkışa
  davet olurdu.

- **Tanıtım bağlamı, "oturumda bir kez" bildirim hakkının DIŞINDA.**
  *Gerekçe (asıl arıza):* T0 bir oturum AÇMIYOR — `app:send-tanitim`, ScheduledMessage
  kuyruğundan geçmediği için `oturumuBaslat()` çağırmaz. Dolayısıyla
  `akis_tamamlandi_bildirildi` bayrağı haftalar önceki bir oturumdan kalma `true` olabiliyor
  ve o öğrencinin ilk temasa verdiği yanıt **hiç karşılık almıyordu** (28 Ekim'de "sistem
  bozuk görünüyor" diye kapatılan deliğin aynısı, en kritik anda).
  *Sınırsız mesaj riski yok:* bağlam kendi başına tek seferlik — `tanitim_yaniti_bekleniyor_at`
  öğrencinin ilk mesajında temizlenip hemen flush ediliyor, yani muafiyet T0 gönderimi başına
  en fazla bir kez devreye girer. Bayrak yine yazılıyor: ikinci mesaj normal kurala tabi,
  sessiz kalınır.
  *Alternatif REDDEDİLDİ:* "T0 da oturum açsın" çözümü `ScheduledMessageKind`'e kuyruğa hiç
  girmeyen bir değer eklemeyi, `oturum_kaynagi`'nın `columnDefinition`'ını ve bir migration'ı
  gerektiriyordu; ayrıca aynı gün gitmiş proaktif bir mesajın canlı oturumunu eziyordu.
  Bağlam işaretçisi zaten elimizdeydi.
  *Sıra:* sayı dalı T0 bağlamından ÖNCE (öğrenci "3" yazdıysa niyeti gün sayısını
  ayarlamaktır), T0 bağlamı günlük kontrol varyantından ÖNCE (bayat `oturum_kaynagi` "yukarıdaki
  butonu kullanabilirsin" diyor, T0'ın öyle bir butonu yok).
  *Nerede:* `WhatsAppWebhookController::handleKararAgaciYaniti()` + `oturumBildirimiGonder()`;
  kalıcı koşum `tests/Webhook/TanitimYanitiTest.php` (6 test).

- **Senaryo → mesaj tablosu artık KODDAN türetiliyor** (`tests/Webhook/SenaryoTablosuTest.php`
  → `test-senaryolari/senaryo-mesaj-tablosu.md`).
  *Gerekçe:* "hangi durumda hangi mesaj gidiyor" sorusunun cevabı elle tutulan bir listede
  duruyordu ve doğrulanamıyordu. Tablo artık her `make test` koşumunda yeniden üretiliyor;
  bayatlaması imkânsız.
  *İki bölüm, iki doğrulama biçimi:* (1) **tepkisel** mesajlarda metin kodda olduğu için
  48 senaryo gerçek `POST /webhook/whatsapp` yüküyle sürülüp giden metin BİREBİR
  karşılaştırılıyor — sessizlik beklenen senaryolarda "hiç mesaj gitmedi" de iddia ediliyor;
  (2) **proaktif** mesajlarda gövde Meta'da olduğu için metin DEĞİL, 33 mantıksal noktanın
  `templates.json`'da gerçekten tanımlı bir persona-sonekli şablona çözülmesi doğrulanıyor —
  bir sürüm yükseltmesi JSON'a eklenmeden koda yazılırsa test düşer.
  *Gerçek gönderim YOK:* `CasusWhatsAppClient` devrede, `WhatsAppClient` hiç çağrılmıyor.

- **WABA DEĞİŞTİ: yeni test numarası + yeni WhatsApp Business Account** (`1711564713880136`).
  *Sebep:* eski telefon numarası ve jeton kaybedildi, Meta yeni bir test numarası verdi
  (`+1 555-174-6983`, "Test Number"). **App DEĞİŞMEDİ** — `1089961696864700` ("new") baştan beri
  bu projenin app'i; `appsecret_proof` denemesiyle doğrulandı (`.env.local`'daki
  `META_APP_SECRET` jetonun app'iyle eşleşiyor, yani sır da güncel). Değişen, test numarası ve
  onunla gelen test WABA'sı. Eski WABA (`1035700795897614`) artık erişilemiyor (hata 100/33) —
  büyük olasılıkla eski test numarasıyla birlikte kaldırıldı; hata kodu "yok" ile "yetki yok"u
  ayırt etmediği için kesin söylenemez. Sonuç aynı: oradaki 93 onaylı şablon kullanılamaz.
  *Karar:* yeni WABA ile devam. Teşhisin dayanağı: şablonlar WABA'ya ait ve bir telefon
  numarası yalnızca KENDİ WABA'sındaki şablonları gönderebilir — gönderim yeni numaradan
  yapılacağına göre şablonlar da orada olmak zorunda.
  *Maliyet:* `templates.json`'daki 93 tanım yeniden oluşturulup Meta onayından geçmeli.
  **Kodda değişiklik gerekmedi** — şablon adları birebir aynı (JSON'un kodun ihtiyacını tam
  karşıladığı doğrulandı: 31 proaktif nokta × 3 persona = 93, eksik yok).
  *Yükleme listesi:* `var/sablon-yukleme-20261208.json` — `tanitim_t0_v1_*` ve `_v2_*`
  BİLEREK dışarıda bırakıldı (aşağıdaki karar).
  *UYGULANDI (aynı gün):* 93 şablon tek koşumda oluşturuldu, **0 hata**, hepsi `PENDING`.
  Meta'da 98/250 (93 + Meta'nın 5 örnek şablonu). Kodun ihtiyaç duyduğu 93 proaktif şablonun
  tamamının Meta'da var olduğu doğrulandı. `_v1`/`_v2` yüklenmedi.
  *İki yeni bağımlılık doğdu:* (1) yeni WABA, Meta'nın kendi `WA DevX Webhook Events 1P App`'ine
  abone — bizim app WABA seviyesinde abone edilmedikçe gelen hiçbir mesaj webhook'a ULAŞMAZ,
  yani tepkisel akışın tamamı sessiz kalır. App SEVİYESİNDEKİ abonelik sağlam ve aktif
  (`messages` dahil 10 alan), yani tek eksik `POST /{WABA}/subscribed_apps`. (2) test numarası
  yalnızca 5 doğrulanmış alıcıya mesaj gönderebilir — 14 haftalık pilot bu numarayla yürümez.
  *Ayrıca kayda değer:* app'in callback URL'i hâlâ ngrok dev tüneli
  (`unreined-amorally-idella.ngrok-free.dev`), prod alanı (`kym.anadolu.edu.tr`) değil — tünel
  kapalıysa gelen mesaj hiçbir yere düşmez.

- **T0 `_v2` → `_v3`: çıkış BUTONU kaldırıldı, öğrenciden ifadeyi YAZMASI isteniyor.**
  *Gerekçe:* tanıtım bağlamındaki çıkış GERİ DÖNÜŞSÜZ ({@see MesajCikisiKaynagi::Tanitim}) ve
  tek dokunuşluk bir buton bunun için fazla kolaydı; ifadeyi yazmak kasıt gerektiriyor. Karar
  2026-11-26'da alınmıştı, uygulanması Meta onayına bağlıydı.
  *Geçiş maliyeti SIFIRA indi:* WABA değiştiği için yeni hesapta `_v2` hiç oluşturulmadı,
  doğrudan `_v3` yüklendi — "onay beklerken iki sürümü birlikte taşıma" derdi ortadan kalktı.
  *Silinenler (TODO #0 adım 4-5 tamamlandı):* `GECIS_CIKIS_IFADESI`, `isGecisCikisMessage()`
  ve "GEÇİCİ" etiketli iki dal. Çıkış artık TEK koşulsuz dal.
  *KABUL EDİLEN BEDEL:* eski ifadeyi ("mesaj göndermeyin") ezberinden yazan öğrenci artık
  çıkış talebi üretmez; tanıtım/akış-kapandı karşılığını alır. Geçiş dalını bırakmak
  seçenek değildi — o metin akış İÇİNDEKİ iki butonun (`ZamanDonusSorusu`, `Hatirlatma72Saat`)
  metniyle aynı ve onların sonucu sıradan susturma; dal, onların tıklamasını mutlak sessizliğe
  çevirme riskini taşıyordu. Regresyon testi: `CikisAkisiTest::testEskiIfadeArtikCikisTalebiSayilmaz`.

## 2026-11-26

- **Çıkış akışı için KALICI test koşumu kuruldu** (`tests/Webhook/CikisAkisiTest.php`, 19 test
  / 102 iddia). Projenin ilk gerçek testi; öncesinde `tests/` yalnızca `bootstrap.php`
  içeriyordu.
  *Gerekçe:* CLAUDE.md runtime duman testini şart koşuyor ama kalıcı bir koşum yoktu, bu
  yüzden her değişiklikte atılabilir betik yazılıp siliniyordu — 2026-11-26'da dört tane.
  Türkçe `İ` tuzağı da (`mb_strtolower('İ')` tek bir `i` üretmiyor) ancak çalıştırılan bir
  testle bulundu; `php -l` ve `lint:container` ikisini de yakalamadı.
  *`app:simule-webhook-yaniti` bu işi GÖREMEZ:* o komut `WebhookYanitRouter`'ı doğrudan
  çağırıyor, `WhatsAppWebhookController`'dan geçmiyor — çıkış dalları, onay adımı, mutlak
  sessizlik muhafızı ve tanıtım bağlamı yalnızca denetleyicide yaşıyor. Test gerçek
  `POST /webhook/whatsapp` yükü gönderiyor; `WhatsAppClient` casus bir alt sınıfla
  değiştirildiği için hiçbir gerçek gönderim olmuyor.
  *Ayrı şema:* `whatsapp_messenger_test` (Doctrine `when@test` → `dbname_suffix`), dev verisi
  etkilenmiyor. Tek seferlik kurulum `make test-sema`, koşum `make test`. **Yeni migration
  eklendiğinde `make test-sema` tekrar çalıştırılmalı.**
  *Kurulumda bulunan iki tuzak:* (1) `KernelBrowser` varsayılan olarak her istekte çekirdeği
  yeniden başlatıyor ve casusu siliyor → `disableReboot()` ZORUNLU (kaldırılınca 4 test
  düşüyor, ölçüldü). (2) wamid'ler küresel olarak tekil olmalı — `WebhookMesajTekrarKorumasi`
  aynı wamid'i sessizce yok sayıyor, test başına sıfırlanan sayaç yüzünden testler tek tek
  geçip toplu koşumda düşüyordu. Servisleri `when@test` ile public yapmak DENENDİ ve
  GEREKSİZ çıktı (ölçüldü, eklenmedi).

- **Çıkış İKİ ADIMLI: ifade yazılır, "emin misiniz?" sorulur, ancak onaylanırsa uygulanır.**
  *Gerekçe:* çıkışın sonucu ağır — mutlak sessizlik, tanıtım bağlamında geri dönüşsüz. Tek
  adımlı hâlinde yanlışlıkla yazılmış bir mesaj öğrenciyi dönem boyunca dışarıda
  bırakabiliyordu; bu risk 2026-11-26'da "telafisi yok" diye kabul edilmişti, onay adımı onu
  büyük ölçüde kapatıyor.
  *Onay sorusu İKİ VARYANT:* geri dönüşü olan dalda "Merhaba ile dönebilirsiniz", tanıtım
  dalında **"bu işlem geri alınamaz"**. Bilgilendirilmiş onamın gereği — öğrenci neye onay
  verdiğini onay anında bilmek zorunda.
  *Butonlar `Evet, durdur` / `Hayır, devam`* — düz "Evet"/"Hayır" KULLANILMADI, o metinler
  başka buton setlerinde geçiyor. Soru tepkisel ve interaktif butonlu, **Meta şablonu
  gerekmiyor**, yani onay beklemeden canlıya girer.
  *Yeni alan `cikis_onayi_bekleniyor_at`* (yine `pending_flow_step` DEĞİL — aynı dışlama
  tuzağı: onayı yanıtsız bırakan öğrenci gece kararından düşerdi). Dolu olduğu sürece çıkış
  UYGULANMAMIŞTIR: mutlak sessizlik devrede değil, `/isletim` sorgusu da getirmiyor.
  *Bağlam nasıl taşınıyor:* onay beklenirken `mesaj_cikisi_kaynagi` yazılıyor,
  `mesaj_cikisi_at` yazılmıyor — çünkü `tanitim_yaniti_bekleniyor_at` tam da ifadenin
  yazıldığı mesajda temizleniyor ve "bu T0 bağlamıydı" bilgisi onay adımına taşınmak zorunda.
  *Tanınmayan yanıt = iptal:* onay düşer ve mesaj NORMAL yoluna devam eder (iptal mesajı
  gönderilmez — öğrenci soruya cevap vermedi, başka bir şey yazdı). Bekleyen onayı süresiz
  tutmak, haftalar sonra başka bağlamda yazılmış bir "Evet"i çıkış onayı sayma riski doğurur.
  *Bekleyen akış korunuyor:* "Hayır, devam" diyen öğrenci yarım kalan senaryosuna dönebilsin
  diye `pending_flow_step` onay adımında temizlenmiyor; yalnızca çıkış onaylanırsa kapanıyor.
  *Akış İÇİNDEKİ butonlar onay İSTEMİYOR* — onların sonucu sıradan susturma, mutlak sessizlik
  değil.

- **T0'dan çıkış butonu kaldırılıyor, öğrenciden ifadeyi YAZMASI isteniyor** (2026-11-26,
  kullanıcı kararı). `tanitim_t0_v3_{gy,yy,iy}` `templates.json`'a taslak olarak eklendi:
  gövdenin son cümlesi ifadeyi yazmaya davet ediyor ve onay adımını da haber veriyor,
  BUTTONS'ta yalnızca `Tamam` kaldı.
  *Gerekçe:* buton tek dokunuşla ağır bir sonuç üretiyordu; ifadeyi yazmak kasıt gerektiriyor
  ve onay adımıyla birlikte yanlışlıkla çıkma pratikte ortadan kalkıyor.
  *Henüz CANLI DEĞİL:* buton metni Meta'da onaylı şablonun içinde. Kod `_v2`'yi kullanmaya
  devam ediyor (T0 gönderimi kesilmiyor), ama öğrencinin gördüğü buton onaya kadar eski
  kalıyor. Gövde metni **taslak, gözden geçirilmeli**. Adımlar `TODO.md` #0'da.

- **Küresel çıkış ifadesi `mesaj göndermeyi durdur` oldu** (eskisi: `mesaj göndermeyin`).
  *Gerekçe:* eski ifade AYNI ZAMANDA iki akışın buton metniydi (`ZamanDonusSorusu`,
  `Hatirlatma72Saat`). Aynı dizginin bağlama göre iki farklı anlam taşıması, çıkış dalının
  `pending_flow_step === null` ile korunmasını ve akış içinde ayrı bir yan yol açılmasını
  gerektiriyordu — bu maddelerin üçü de o çakışmanın ürünüydü. Yeni ifade hiçbir butonun
  metni olmadığı için çakışma kavramı ortadan kalkıyor: **koşulsuz, en başta** denetleniyor.
  *Değerlendirildi ve reddedildi:* `mesaj gönderimini süresiz sonlandır` — daha da ayrık, ama
  uzun ve tam eşleşme arandığı için yanlış yönde hata üretir (öğrenci yazamazsa mesaj almaya
  DEVAM eder) ve ev üslubu Yakınlık'a aykırı, form alanı gibi okunuyor.
  *Neyi sadeleştirmiyor:* `tanitim_yaniti_bekleniyor_at` ve `mesaj_cikisi_kaynagi` kalıyor —
  geri dönüşsüzlük "ne yazdığı" değil "nerede olduğu" sorusu. `İ` normalleştirmesi de kalıyor
  ("GÖNDERMEYİ" büyük harfte `İ` taşıyor).
  *GEÇİŞ (kullanıcı kararı):* T0'ın buton metni Meta'da onaylı şablonun içinde, yani
  değiştirmek `_v3` + yeniden onay demek. Onay beklenirken T0 gönderimi kesilmesin diye kod
  ŞİMDİ sadeleşti ama eski ifade GEÇİCİ olarak kabul edilmeye devam ediyor — ve eski ifade
  akış içi butonlarla çakıştığı için onun muhafazası korunuyor. **Yani sadeleşme henüz TAM
  DEĞİL; `_v3` onaylandığında `GECIS_CIKIS_IFADESI`, `isGecisCikisMessage()` ve "GEÇİCİ"
  etiketli iki dal silinince tek koşulsuz dala iner.** Adımlar `TODO.md` #0'da.

- **Çıkış talebi AKIŞ İÇİNDEYKEN de tanınıyor.** Çıkış dalı `pending_flow_step === null` ile
  korunduğu için akış açıkken hiç çalışmıyordu — ve bu, tek başına bırakıldığında ciddi bir
  kusur: her T1-T4/M1 gönderimi bir bekleyen adım yazıyor (dispatcher, T2 için
  `TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR`) ve öğrenci yanıtlamadıkça o adım kalıyor. Yani
  dönem içinde "mesaj göndermeyin" yazan öğrenci **büyük olasılıkla akışın içinde** oluyordu
  ve talebi hiç tanınmıyordu; karşılığında "seçeneklerden birini seçin" alıyordu. Öğrenci
  ayrılmak istediğini söylerken ona menü sunmak.
  *Kusur, kullanıcının "dönem içinde yazdığımda bunu nasıl anlayacaksın?" sorusu üzerine
  yazılan bir duman testinin yanlış varsayımı kovalanırken bulundu.*
  *Çözüm:* akışın KENDİ eşleştiricisi çalıştıktan SONRA, sonuç `null` ise (yani akış metni
  tanımadıysa) çıkış kontrolü yapılıyor; ancak o da olmazsa seçenek hatırlatmasına düşülüyor.
  *Çakışma yok, sıra garanti ediyor:* `ZamanDonusSorusu`/`Hatirlatma72Saat`'te
  "Mesaj göndermeyin" geçerli bir buton yanıtı olduğu için router dolu sonuç döner ve bu yeni
  dala HİÇ düşmez — o iki noktanın sıradan susturma davranışı korunur (regresyon testiyle
  doğrulandı). Buraya yalnızca akışın tanımadığı metin geliyor.
  *Kaynak zorunlu olarak `serbest`:* `pending_flow_step` dolu olduğu için T0 bağlamı olamaz,
  yani öğrenci "Merhaba" ile dönebilir.
  *Ayrıca:* çıkış artık bekleyen akışı kapatıyor — yoksa `serbest` bir çıkıştan dönen öğrenci
  haftalar önce açılmış bayat bir adımla devam ederdi.

- **Tanıtım bağlamı, başka bir mesaj gönderildiğinde sona eriyor.** `tanitim_yaniti_bekleniyor_at`
  başta YALNIZCA öğrencinin ilk mesajında temizleniyordu ve bu bir delikti: T0'a hiç yanıt
  vermeyen öğrencide işaretçi süresiz kalıyordu, oysa dispatcher ona T1-T4/M1/Günlük Kontrol
  göndermeye devam ediyordu. Hafta 8'de "mesaj göndermeyin" yazan öğrencinin talebi iki aylık
  mesaj akışına tepkiydi, ama kod bunu "ilk temasta reddetti" sayıp **geri dönüşsüz** çıkış
  uyguluyordu — en ağır sonucun yanlış öğrenciye uygulanması.
  *Doğru kural:* "öğrenciye gönderdiğimiz SON mesaj T0'dı". Dispatcher başarılı her
  gönderimde işaretçiyi temizliyor.
  *Süre sınırı BİLİNÇLİ olarak yok* (kullanıcı kararı): yukarıdaki kural tek başına yeterli
  görüldü. Hiç tetiklenmemiş bir öğrencide T0 bağlamı haftalar sonra da geçerli kalır; bu
  eksiklik değil, kabul edilmiş davranış. Geliştirme araçları (`SendMessageCommand`,
  `SendTemplateCommand`, `OutboundController`) kasıtlı olarak kapsam dışı bırakıldı.

- **Çıkış talebi BAĞLAMIYLA kaydediliyor; T0 bağlamındaki çıkış GERİ DÖNÜŞSÜZ.** Aynı ifade
  iki farklı anlam taşıyor: tanıtım (T0) mesajına yanıt olarak gelirse öğrenci sistemi hiç
  görmeden, ilk temasta istemediğini söylüyor; dönem ortasında kendiliğinden yazarsa
  sürmekte olan bir ilişkiden çıkıyor. İlkinde "Merhaba" dalı REDDEDİYOR ve kod başka bir
  geri alma yolu da SUNMUYOR (operatör komutu bilinçli olarak eklenmedi).
  *Bedeli, karar alınırken açıkça kabul edildi:* T0 iki butonlu ve öğrencinin gördüğü ilk
  mesaj; yanlışlıkla basan öğrenci dönem boyunca dışarıda kalır ve bunu kendisi düzeltemez.
  Telafi mekanizması istenmedi.
  *Bağlam `pending_flow_step` ile TUTULAMADI* — sebebi bir sonraki madde. Yerine
  `tanitim_yaniti_bekleniyor_at`: `app:send-tanitim` başarılı gönderimden sonra yazıyor,
  öğrencinin İLK mesajında (içeriği ne olursa olsun) temizleniyor. O sorguya hiç girmediği
  için hiçbir şeyi dışlamıyor.
  *Metin ayrı olmak ZORUNDA:* `cikisKapanis` "Merhaba yazmanız yeterli" diye söz veriyor ve
  bunu geri dönüşsüz dalda göndermek yalan olurdu →
  `EngagementFlowMessages::tanitimCikisKapanis()` (dönüş sözü yok, konu kapanıyor).
  *Nerede:* `src/Enum/MesajCikisiKaynagi.php` (yeni) ·
  `StudentProfile::$mesajCikisiKaynagi` + `$tanitimYanitiBekleniyorAt` ·
  `migrations/Version20261126140000.php` · `WhatsAppWebhookController` (bağlam okuma +
  yeniden etkinleştirme koşulu) · `SendTanitimCommand`.
  *Tez için:* ilk temasta çıkanların sayısı ile dönem ortasında çıkanların sayısı farklı
  şeyler anlatıyor, kaynak kolonu bunu ayrı raporlanabilir kılıyor.

- **"Mesaj göndermeyin" artık her an geçerli bir çıkış anahtar kelimesi.** Eskiden bu ifade
  yalnızca ÜÇ şablonun butonu olarak vardı ve ikisi bağlıydı; tanıtım (T0) şablonundaki
  buton hiçbir yere bağlı DEĞİLDİ (öğrenci basınca `silence_until` yazılmıyor, genel "akış
  tamamlandı" bilgilendirmesi gidiyor, mesajlar sürüyordu). Serbest metin olarak yazıldığında
  ise hiçbir yerde tanınmıyordu.
  *Gerekçe:* belirgin bir asimetri vardı — dönmek (`merhaba`) esnek eşleşiyordu, çıkmak için
  doğru şablonun doğru anında doğru butona basmak gerekiyordu. Sisteme girmek kolay, çıkmak
  zordu; etik açıdan tersi olmalı. Artık öğrenci her an yazabiliyor ve T0 butonu da aynı
  dala düşüyor (buton metni normalleştirilince aynı dizgiye geliyor).
  *Nerede:* `WhatsAppWebhookController::isCikisMessage()` + `mesajCikisiniKaydet()`,
  `CIKIS_IFADESI` sabiti. Eş anlamlılar ("mesaj istemiyorum") BİLEREK kapsanmadı —
  yanlış pozitif riski, karşılığı ağır bir sonuç.

- **T0'a `pending_flow_step` VERİLMEDİ — tasarım bu yüzden değişti.** İlk kurgu T0 için ayrı
  bir `FlowStep` ekliyordu; o yol REDDEDİLDİ.
  *Gerekçe:* öğrencilerin çoğu hiçbir butona basmayacak ve adım süresiz askıda kalacaktı.
  `EvaluateDailyTriggersCommand:435` (`findStudentIdsWithPendingFlow()`) bekleyen akışı olan
  öğrencileri gece kararından DIŞLIYOR, `shouldSendM1()` de `false` dönüyor — yani T0'a yanıt
  vermeyen her öğrenci dönemin tamamı boyunca T1-T4 ve M1 almayacaktı. Müdahale, en kalabalık
  grup için sessizce iptal olurdu. Çıkış dalı bunun yerine `pending_flow_step === null`
  bölgesinde karşılanıyor.

- **Mutlak sessizlik: `mesaj_cikisi_at` kolonu.** Bayrak ve tarih TEK kolonda (dolu = çıkış
  istendi); ayrı boolean eklenmedi çünkü bu projede elle tutulan ikili alanlar birbirinden
  sapıyor. `silence_until`'dan AYRI: o alan "ne zamana kadar" tutuyor, üç çıkış noktasının
  hepsinde yazılıyor ve süresizliği `şimdi + 36500 gün` diye uydurma bir tarihle kodluyor —
  "kim kalıcı çıktı" sorusu ancak eşikle cevaplanabiliyordu. Yeni alan talebin ANI'nı tutuyor
  ve eşiksiz sorgulanabiliyor (kullanıcı isteği).
  *Kapsam:* dolu olduğu an öğrenciye HİÇBİR mesaj gönderilmiyor — "akış tamamlandı"
  bilgilendirmesi, seçenek hatırlatması ve günlük sınır duyurusu dahil — ve kuyrukta zamanı
  gelmiş proaktif satırlar atlanıyor. İkincisi şart: susturma yalnızca KARAR anında
  denetlendiği için, çıkıştan ÖNCE kuyruğa girmiş bir mesaj çıkıştan SONRA gidebiliyordu
  (`findDue()` yalnızca `sentAt IS NULL AND targetAt <= NOW()` sorar).
  *"Merhaba" istisnası YALNIZCA `serbest` kaynak için geçerli* — aşağıdaki bağlam maddesi
  bu kuralı aynı gün daralttı.
  *Nerede:* `StudentProfile::$mesajCikisiAt` · `migrations/Version20261126100000.php` ·
  `WhatsAppWebhookController` muhafızı · `DispatchScheduledMessagesCommand` +
  `ScheduledMessage::markSkipped()` (satır park edilir, `wamid` null kalır ki gerçek
  gönderimden ayrılabilsin) · `/isletim` kontrol 5.

- **Akış İÇİNDEKİ "Mesaj göndermeyin" butonları mutlak sessizliğe TABİ DEĞİL.** Zaman dalının
  dönüş süresi sorusunda ve 72 saat hatırlatmasında aynı metin sıradan susturma üretiyor.
  *Gerekçe:* orada öğrenci "ne zaman dönelim?" sorusuna cevap veriyor — sürmekte olan bir
  ilişkinin içinde "şimdilik dur". Boştayken kendiliğinden yazan öğrenci ise hiçbir şey
  sorulmamışken ayrılmak istiyor. Aynı metin, farklı bağlam, farklı sonuç. Çakışmayı önleyen
  şey `pending_flow_step === null` muhafızı: o olmasa bu dal akış içi buton tıklamalarını
  kaçırıp öğrenciye yanlış muameleyi uygulardı.

- **Çıkış talebinde "önce gönder sonra kaydet" kuralından BİLİNÇLİ sapma.** Bu dalda önce
  kaydedilip flush ediliyor, sonra onay gönderiliyor.
  *Gerekçe:* başarısızlığın iki yönü eşit değil. Önce gönderilse ve gönderim patlasa çıkış
  KAYDEDİLMEZDİ — öğrenci "göndermeyin" demesine rağmen mesaj almaya devam ederdi. Şimdiki
  sırada gönderim patlarsa talep yine UYGULANIR, öğrenci yalnızca onayı görmez. Bir talebi
  kaybetmek yerine bir onayı kaybetmeyi seçiyoruz.

- **Süresiz çıkış dalı kendi kapanış metnini aldı.** `zamanDonusKapanis` *"belirttiğiniz
  zamanda tekrar sizinle iletişime geçeceğiz"* diyor ve üç dalın hepsinde kullanılıyordu.
  7/14 gün için doğru, ama süresizde dönüş otomatik değil — sistem tutmayacağı bir söz
  veriyordu. Yeni metin sözü kaldırıyor, "Merhaba" ile dönüş yolunu koruyor (bu, öğrenciye
  gidecek SON mesaj olduğu için dönüş yolu burada söylenmek zorunda).
  *Nerede:* `EngagementFlowMessages::cikisKapanis()`. Loglama şablonu mevcut iki noktada
  `ZamanDonusKapanis` olarak korundu. Meta'da sürüm gerekmedi: reaktif, serbest metin.

- **Türkçe "İ" tuzağı — testle bulundu, `php -l` ve `lint:container` yakalamadı.**
  `mb_strtolower('İ')` tek bir `i` değil, `i` + U+0307 (birleşen nokta) üretiyor. Bu yüzden
  büyük harfle yazılmış "MESAJ GÖNDERMEYİN" normalize edilince hedef dizgiye eşit çıkmıyor ve
  öğrencinin açık çıkış talebi SESSİZCE yok sayılıyordu. (CLAUDE.md'deki "Python'ın `upper()`
  Türkçe `i → İ` yapmaz" notunun aynadaki hali.)
  *Çözüm:* `normalizeEslesmeMetni()` — `İ` ve `I`, küçültmeden ÖNCE `i`'ye eşlenir. `I → i`
  Türkçe'nin kendi kuralına (`I → ı`) aykırı; kasıtlı, çünkü karşılaştırma tek bir sabit
  ifadeyle yapılıyor. Genel amaçlı küçültme olarak kullanılmamalı. `merhaba` için sonucun
  değişmediği testle doğrulandı.

---

## 2026-11-23

- **Prod alan adı `kym.anadolu.edu.tr` olarak belirlendi.** `prod-tasima-plani.md`'de açık
  bırakılan üç maddeden biri kapandı.
  *Gerekçe:* Meta webhook'u kalıcı bir HTTPS adresi şart koşuyor; adres değişince Meta'da
  yeniden doğrulama gerekiyor ve bu, dönem ortasında mesaj kaybı demek. Kişisel veri
  işlendiği için KVKK kapsamında kurumsal alan adı tercih edildi.
  *Reddedilen alternatifler:* **ngrok** — ücretsiz planda URL her yeniden başlatmada
  değişiyor, yukarıdaki yeniden doğrulama sorununu doğuruyor. **Cloudflare Tunnel + kendi
  makine** — sabit hostname veriyor ama makine uyur/kapanırsa webhook'lar ve 02:30 cron'u
  kaçar; bir dönemlik, tekrarlanamaz araştırma verisi için alınmayacak risk.
  *Bedeli:* **üniversite altyapısına bağımlılık.** Let's Encrypt HTTP-01 doğrulaması, 80
  portunun dışarıdan erişilebilir olmasını ve DNS'in sunucuya yönlenmesini gerektiriyor;
  ikisi de BT biriminin iznine bağlı. Kurumsal güvenlik duvarı 80'i kapatıyorsa bu yöntem
  çalışmaz ve DNS-01 doğrulamasına geçmek gerekir.
  *Nerede:* `docker/nginx/prod-tls.conf` — iki `server_name` ve iki `ssl_certificate*`
  yolu (dördü birlikte güncellenmeli) · `prod-tasima-plani.md` Bölüm 3 ve açık maddeler.
  *Doğrulama:* `ALAN_ADI` yer tutucusu dosyada kalmadı (grep boş) ve üç compose
  kombinasyonu geçerli. **Gerçek doğrulama yapılmadı:** nginx yapılandırması ve sertifika
  ancak sunucuda, DNS yayıldıktan sonra sınanabilir.

---

## 2026-11-12

- **Örneklem havuzu AÇIK BIRAKILDI: iki seçenek yazıldı, karar kullanıcıda** (No 20).
  Önce "önce YBS, yetersiz kalırsa kurum geneli" diye kaydedilmişti; kullanıcı gerekçesini
  *"kurumsal bir neden değil, gönüllü sayısı az olursa diye seçtim"* diye açıklayınca
  **gerekçenin kararın tersini gerektirdiği** ortaya çıktı: az gönüllü endişesi varsa dar
  havuzla başlamak yanlış yöndür. Karar yeniden açıldı ve iki seçenek 3.1'e yazıldı.
  *Havuzlar:* YBS 3. sınıf ~5.000 · kurum geneli 3. sınıf 7.288 → genişleme **%46**.
  *Seçenek A — iki aşamalı davet.* Üstünlük: örneklem türdeş KALABİLİR. Bedel: eşik ve dal
  karar tarihi veri görülmeden sabitlenmeli; **ikinci bir onam penceresi** gerekir ve dönem
  başlamadan kapanmalı → takvimde ~4 hafta ek pay; genişleme gerçekleşirse örneklem zaten
  karışır ve türdeşlik üstünlüğü kaybolur.
  *Seçenek B — tek davet, kurum geneli.* Üstünlük: %46 havuza ilk günden, tek pencere, eşik
  ve dal karar tarihi gerekmez, ikinci tur riski yok. Bedel: evren "kurumun uzaktan eğitim
  3. sınıf öğrencileri" olur, YBS ile sınırlı ifade kurulamaz.
  *Her iki seçenekte sabit iki kural:* karşılaştırma kohortu DAİMA müdahale grubuyla aynı
  havuzdan çekilir; örneklem karışıksa program eşleştirme ölçütlerine girer (No 14) ve
  program dağılımı raporlanır.
  *Kontrol edildi — şablon engeli YOK:* bölüm adı yalnızca 6 T0 şablonunda geçiyor
  (`tanitim_t0_v1/v2` × 3 persona) ve cümle alıcının değil GÖNDERENİN kimliğini söylüyor
  ("Biz Yönetim Bilişim Sistemleri Bölümü'nden yazıyoruz"); üstelik T0 onam formundan
  SONRA gidiyor. Seçenek B'de bile şablon değişikliği gerekmiyor — gerekseydi `_v3`'e
  çıkıp Meta onayını yeniden beklemek gerekirdi (v2 hâlâ PENDING).
  *No 11 bu karara bağlandı:* seçenek B'de tek tarih yeter, seçenek A'da ikinci pencere
  için ~4 haftalık pay gerekir.
  *Ölçüm — yeni TABLO 5 (`python/saptanabilir_etki.py`):* gönüllü sayısına göre MDE.
  20 → 0,61 (tabanın %80'i) · 40 → 0,43 (%57) · 60 → 0,35 (%46) · 100 → 0,27 (%36) ·
  **200 → 0,19 (%25)** · 300 → 0,16 (%21).
  *Ters tablo (ayıltıcı, sınırlılığa yazılmalı):* literatürde hafif dokunuşlu mesaj
  müdahalelerinin tipik etkisi d = 0,10–0,15; bunu görmek **326–733 gönüllü** ister, yani
  havuzun %7–15'i. Ulaşılamaz. Bu çalışma yalnızca görece büyük etkileri görebilir —
  müdahale 14 haftalık iki yönlü bir sistem olduğu için beklenti tipik nudge'dan büyük
  olabilir, ama iddia buna göre kurulmalı.
  *Eşleşme oranı doygunluğu (No 14'ün cevabı):* n=60'ta 1:1 → 0,43 · **1:3 → 0,35** ·
  **1:5 → 0,33** · 1:10 → 0,32 · 1:20 → 0,31. Doygunluk 1:5'te; kohort 7.288 kişilik
  olduğu için 1:5 bedavadır, 1:10 ve ötesi hiçbir şey kazandırmaz.

- **Örneklem yalnızca 3. SINIF; 1. ve 2. sınıf davet edilmiyor** (kullanıcı kararı).
  *Gerekçe:* A5'in "artırmıştır" kipi paralel eğilim testine bağlı, test ise iki geçmiş
  aynı mevsim dönemi istiyor. 2. sınıfın tek geçmiş baharı var (test kurulamaz), 1.
  sınıfın hiç yok. Eski tasarım bu iki sınıfı müdahaleye alıp A5 dışında bırakıyordu;
  tek örneklem hem analiz planını hem onam ve eşleştirme sürecini sadeleştiriyor.
  *Zincirleme kapanma:* No 6 (1. sınıf katılımcıların ANCOVA'da ele alınma biçimi)
  **konusuz kaldı** — 1. sınıf katılımcı olmayacak. Tek kararla iki madde kapandı.
  *Güncellenen yerler:* 3.1'deki "İkincil: 2. sınıf" ve "1. sınıf: müdahaleye dahil, A5
  analizine değil" paragrafları (ikincisi silindi) · dışlama kuralı (ilk dönemini okuyan
  artık davet edilmiyor; yine de ders tekrarı/dondurma nedeniyle eksik çıkanlar için
  kural korundu) · 5.2'deki ön-eğilim alt örneklemi (artık ayrı alt örneklem gerekmiyor,
  test tüm katılımcılarda kurulabiliyor) · 11.2 · 9.1.
  *11.2'de çerçeve değişti — ve bedeli büyüdü:* kısıt artık "verinin dayattığı bir sonuç"
  değil **bilinçli tasarım tercihi**. Bedeli de açıkça yazıldı: bulgular 1. ve 2. sınıfa
  genellenemez, üstelik *"bu öğrenciler müdahaleye en çok ihtiyaç duyan grup olabilir —
  kurumsal veride ilk sınıflarda hareketsizlik oranı daha yüksektir — dolayısıyla çalışma,
  etkinin muhtemelen en düşük olduğu grupta kestirim yapmaktadır."* Bu cümle savunmada
  sorulacak; önceden yazılmış olması gerekiyordu.
  *9.1'e davet kapsamı eklendi:* niçin yalnızca 3. sınıf davet edildiği ve davet
  edilmeyenler bakımından hak kaybı doğmadığı (çalışma mevcut hizmetlere EK bir kanal,
  kimsenin erişimini kısıtlamıyor) — etik kurulun soracağı bir nokta.

- **Değerlendirme tasarımının açık kararlarından yedisi kapatıldı (19 maddenin 7'si).**
  *Kullanıcı onayı (B grubu):* No 4 teslim edilmemiş mesajlar analizden çıkarılır ·
  No 9 birincil pencere 24 saat (48 ikincil) · No 10 birincil sonuç materyal erişimi
  (giriş ikincil).
  *Bugünkü işle fiilen kapananlar:* No 15 karşılaştırma dönemi = **aynı mevsim**
  (bahar↔bahar; tüm tasarım buna dayanıyordu — 3. sınıf seçimi, iki geçmiş bahar, veri
  talebi — ama tabloda hâlâ "açık" duruyordu) · No 18 sınıf düzeyi **öğrenci bilgi
  sisteminden** (veri talebinin 3. kalemi) · No 17 etik beyanı (9.1'de hazır).
  No 16'nın birinci yarısı kapandı (iki geçmiş dönem), eşiği açık kaldı.
  *No 5 İKİYE BÖLÜNDÜ — zamanlama hatası yakalandı.* Kullanıcı "dönem sonunda çeviri
  yapılacak" dedi; ölçek dönem sonunda UYGULANIYOR ama **çeviri–geri çeviri + uzman paneli
  etik başvurudan önce bitmeli**, çünkü uygulanacak anket metni başvuru dosyasına girer —
  arada ~6 ay var. Yalnızca iç tutarlılık (Cronbach α) gerçekten uygulama sonrasıdır.
  İş yükü küçük: 8 madde (AIM 4 + IAM 4); TAM'ın Türkçe uyarlamaları zaten mevcut.
  Bölüm 4.3'teki KARAR 5 metni bu ayrımı yapacak şekilde yeniden yazıldı.
  *Yan bulgu:* Bölüm 9'daki hazır etik metni **ölçek uygulamasından hiç söz etmiyordu**.
  Anket beyanı paragrafı eklendi (hangi ölçekler, kaç madde, uyarlamanın yapıldığı,
  kimlik bilgisi sorulmadığı, doldurmanın gönüllü olduğu).
  *Listede olmayan ama olması gereken karar:* çalışma **YBS ile mi sınırlı, kurum geneli
  mi**. Kayıtlı bir karar değil ama No 14'ü ve MDE'yi belirliyor — veri kurum geneli
  (280 ders), T0 metni ise "Yönetim Bilişim Sistemleri Bölümü" diyor.
  *Araç:* `hucre_degistir()` eklendi — durum metinleri benzersiz olmadığı için
  (on paragraf "Açık" ile başlıyordu) satırı etiketinden bulup hücreyi değiştiriyor.

- **Kurumsal veri talebi ayrı bir belgeye çıkarıldı:**
  `Kisisellestirilmis_Mesaj_Veri_Talebi.docx`, üreteci `python/veri_talebi_olustur.py`.
  *Kapsam ölçütü — yalnızca ŞART olanlar.* Altı aday kalemden dördü girdi:
  (1) Şubat–Haziran 2026 etkileşim kayıtları, (2) program/bölüm kodu, (3) resmî sınıf
  düzeyi, (4) üç döneme ait akademik takvim. Her kalemin yanında "çalışmanın hangi adımı
  buna bağlı" yazılı — gerekçesiz veri talebi kurumda karşılık bulmaz.
  *DIŞARIDA BIRAKILAN — ders kayıt listesi.* Önce "şart" diye önerdim, kullanıcı
  *"gerçekten gerekli mi, materyal erişim logu yetmez mi"* diye sordu ve **haklı çıktı**.
  İki iddiam da veriyle çürüdü: (a) "eşleştirme ölçütü sonuç değişkeniyle kirlenmiş"
  YANLIŞ — eşleştirme GEÇMİŞ dönem verisiyle yapılıyor, sonuç ise müdahale döneminin
  değişimi; belge zaten bilerek geçmiş aktif gün oranıyla eşleştiriyor. (b) "aynı şeyi iki
  kez ölçüyorsun" YANLIŞ — eriştiği ders sayısı ile aktif gün oranı arasındaki korelasyon
  Pearson **0,403**, Spearman 0,561 (n=49.384); ders sayısı bağımsız bilgi taşıyor.
  Geriye yalnızca "8 derse kayıtlı olup 2'sine erişen" ile "2 derse kayıtlı olup 2'sine
  erişen" ayrımı kalıyor; gruplar arası bileşim farkı gösterilemediği için gerekçe zayıf.
  Kayıt dondurma kayıtları da aynı nedenle dışarıda (etkisi iki grupta benzer).
  *Üç zorunlu koşul belgede ayrı bölüm:* (1) öğrenci kimliği ÜÇ dönemde de aynı takma
  kimlik olmalı — her dönem bağımsız anonimleştirilirse veri bu çalışma için tümüyle
  kullanılamaz; (2) `yil` akademik yıl BAŞLANGICI olarak kodlanmalı; (3) biçim hacmi
  karşılamalı — **xlsx sayfa sınırı 1.048.576 satır, beklenen hacim ~3,8 milyon**, bu
  yüzden CSV öneriliyor. Üçüncüsü bu oturumda keşfedildi ve kodda henüz çözülmedi
  (`app:import-ornek-veri` yalnızca .xlsx okuyor).
  *Bulgu — hedef bölüm belirsizliği:* veri kurum geneli (280 ders; SOS, TAR, HUK, BIL,
  YBS, IKT...), oysa T0 metni "Yönetim Bilişim Sistemleri Bölümü'nden yazıyoruz" diyor.
  Bölüm 3.1'deki **7.288 kişilik 3. sınıf havuzu kurum geneli** — YBS değil. Çalışma YBS
  ile sınırlıysa havuz küçülür ve **MDE hesabı değişir**. Karar kullanıcıya bırakıldı,
  talep belgesine program kodu kalemi olarak girdi.
  *CLAUDE.md tuzağına düştüm:* `upper()` "TALEBIN", "BIÇIMI", "KIŞISEL VERI" üretti.
  `tr_buyut()` eklendi (aynı yardımcı `tez_iskeleti_olustur.py`'de zaten vardı).

- **İki geçmiş bahar dönemi verisi alınacak (kullanıcı kararı); eksik olan TEK dönem
  belirlendi: Şubat–Haziran 2026.** A5'in "artırmıştır" kipi paralel eğilim testine, o da
  iki ön-döneme bağlıydı ve veri yokluğu açık bir risk olarak duruyordu.
  *Bulgu — birinci dönem ZATEN elde:* `materyal_erisim_log`'daki `yil=2024, donem=2`
  satırları 2025-02-03 – 2025-06-28 aralığını taşıyor, yani **Şubat–Haziran 2025**.
  `yil` akademik yılın BAŞLANGIÇ yılı. Dolayısıyla 2027 baharında yapılacak çalışma için:
  ön-dönem 1 = 2025 baharı ✅ elde · ön-dönem 2 = 2026 baharı ❌ istenecek ·
  müdahale dönemi = 2027 baharı (çalışma sırasında toplanacak).
  *Şartname Bölüm 8'e yazıldı:* mevcut çıkarımla aynı yapıda — anonimleştirilmiş ama
  **iki dönem arasında EŞLEŞTİRİLEBİLİR** öğrenci kimliği (aynı öğrenciye iki dönemde aynı
  takma kimlik; bu olmadan r ve DiD kurulamaz), ders kodu, materyal tipi, ünite no, işlem
  zamanı; ayrıca dönem başlangıç/bitiş tarihleri (aktif gün oranının paydası).
  *Sıralama kısıtı (kritik yol değişti):* örneklem gerekçesi (MDE, Ek A) etik kurul
  dosyasına girer → r'ye dayanır → bu veriye dayanır. Veri talebi **etik başvurudan önce**
  sonuçlanmalı. Takvime iki yeni adım eklendi (1: veri talebi, 2: tablo yazımı) ve
  numaralandırma düzeltildi — eski tabloda 8 atlanmıştı. Gecikirse başvuru r = 0,65 ile
  yapılabilir ama tablonun yeniden üretileceği beyan edilmeli.
  *Etiketleme tuzağı belgelendi:* yeni dönem `(2025, 2)` olarak kodlanmalı; başka türlü
  "aynı mevsim" eşleştirmesi sessizce yanlış çalışır.
  *Araç hatası düzeltildi:* docx yardımcısındaki `<w:t[^>]*>` deseni `<w:tc>`/`<w:tr>`
  etiketlerini de yakalıyordu — paragraf düzeyinde zararsızdı, tablo hücresi düzeyinde
  metni bozuyordu. `<w:t(\s[^>]*)?>` ile daraltıldı. Ayrıca takvim satırını yanlışlıkla
  sildim (yeni adımı eski adımın ÜZERİNE yazdım) ve bir tablo hücresine paragraf sızdırdım;
  ikisi de geri alındı, satır klonlama yardımcısı eklendi.

- **Kol düzeyinin gerekçesi Bölüm 3.1'e yazıldı; birincil büyüklük GÜÇ DEĞİL, SAPTANABİLİR
  EN KÜÇÜK ETKİ (MDE) olarak kuruldu** (`python/saptanabilir_etki.py`, TABLO 1–4).
  Belge randomize bir kol kurulmadığını söylüyor ama NİÇİN kurulmadığını söylemiyordu.
  *Niçin MDE birincil (kullanıcı kararı: "mde olsun tezimde bu daha önemli"):* güç hesabı
  beklenen etkiyi (d) BİLMEYİ gerektirir, oysa Ek A'nın kendisi d'yi "literatürden değil,
  varsayım" diye tanımlıyor — yani tablo bir tahminin üstünde duruyordu ve "d = 0,50
  nereden geldi?" sorusuna cevabı yoktu. MDE aynı denklemi ters çözer (gücü %80'de sabitler,
  d'yi çözer) ve varsayımı ortadan kaldırır: tasarımın NE GÖREBİLDİĞİNİ söyler.
  *Ölçüm (n=60, r=0,65, alfa=0,05, DiD değişim skoru):*

  | tasarım | MDE (d) | oran puanı | ≈ gün/98 | taban üstü |
  |---|---|---|---|---|
  | Randomize iki kol (30/30) | 0,61 | 0,055 | 5,4 | %80 |
  | Eşlenmiş kohort 1:1 | 0,43 | 0,039 | 3,8 | %57 |
  | **Eşlenmiş kohort 1:3** | **0,35** | **0,032** | **3,1** | **%46** |
  | Eşlenmiş kohort 1:5 | 0,33 | 0,030 | 2,9 | %44 |

  *Okunuşu:* randomize kol gücü küçük gönüllü havuzunu İKİYE BÖLEREK arar; eşlenmiş kohort
  kesinliği kurumsal veride zaten var olan büyük havuzdan çeker ve 60 gönüllünün tamamı
  müdahale grubunda kalır. Randomize kol bir tercih değil, yalnızca ÇOK büyük etkileri
  görebilen bir seçenek.
  *Asıl kazanç — sonucun okunuşu önceden sabitlendi:* seçilen tasarım ancak ~3 günlük
  (tabanın %46'sı) bir farkı görebiliyor. Eğitimde kısa mesaj müdahaleleri tipik olarak
  bunun altında etki üretir. Dolayısıyla anlamsız bir sonuç çıkarsa kurulacak cümle "etki
  yoktur" DEĞİL, "bu eşiğin altındaki etkiler bu tasarımla görünmez"dir — ve bu cümle
  çalışma BAŞLAMADAN yazıldığı için savunma değil, sınırlılık olur. Bölüm 11.2'ye eklendi.
  *Dağılım verisi (2024 bahar, n=49.384):* aktif gün oranı ort. 0,0687, std 0,0908 — std
  ortalamadan BÜYÜK, dağılım ağır çarpık. Normal varsayımına dayanan d bu veride kaba;
  betik ve belge bunu açıkça uyarıyor, rakam büyüklük mertebesi olarak okunmalı.
  *Duyarlılık:* r 0,50–0,80 aralığında ayrıca basılıyor; tasarımların SIRALAMASI r'nin her
  değerinde aynı — sonuç r varsayımına bağlı değil.
  *Dürüstlük kaydı:* hesap saptama gücü sorusunu yanıtlar, İÇ GEÇERLİK sorusunu değil.
  Randomize kol daha büyük eşikle ama daha az YANLI çalışırdı; gönüllülerin sonuçla ilişkili
  bir özellikte (katılma isteği) ayrılması eşleştirmeyle kapatılamaz. Feda edilen kesinlik
  değil iç geçerlik. 3.1'e yazıldı, 11.2'ye bağlandı.
  *VERİ BULGUSU — Ek A'nın bir iddiası yanlıştı:* Ek A "r'yi tahmin etmeyin, elinizdeki
  geçmiş dönem verisiyle BUGÜN hesaplayabilirsiniz" diyordu. Veritabanında **tek geçmiş
  dönem var** (2024 bahar; `materyal_erisim_log`, `login_log`, `sinav_sonucu` üçünde de).
  İki ardışık aynı mevsim dönemi olmadan r hesaplanamaz. Ek A düzeltildi ve başlığı
  "Saptanabilir Etki ve Güç Hesabı Varsayımları" oldu; kararlar tablosunda No 1 `Açık` →
  `Kısmen`.
  *Gerekçe kategorisi:* MDE **türetilmiş** (formülden + gerçek dağılımdan), ama r hâlâ
  **muhakemeye dayanan** — kategori yükseltilmemeli.

- **Randomizasyonun kapsamı ayrıldı: örneklem/kohort oluşturmada OLABİLİR, müdahale
  eksenlerinde YOK.** Kullanıcı kararı: *"randomizasyon örneklem oluştururken olabilir. ama
  eksenlerde randomizasyon yapılmayacak bu kararlarda olması gerek"*.
  *Niçin gerekti:* belge mutlak konuşuyordu — *"Randomizasyon hiçbir düzeyde
  uygulanmamaktadır"* — ve bu kendi içinde ÇELİŞİYORDU. Bölüm 3.4 karşılaştırma kohortu için
  *"hangi tohumla"* seçildiğinin saklanmasını zorunlu tutuyor, yani rastgele seçim
  varsayıyor; buna karşılık kararlar tablosunun 12. satırı *"Rastgele sayı tohumu — ✅
  Gerekmiyor, randomizasyon uygulanmıyor"* diyordu. İkisi aynı anda doğru olamaz.
  *Ayrım:* rastgele seçim ile randomize atama farklı şeylerdir. Kohort seçimindeki
  rastgelelik seçimi yansız ve yeniden üretilebilir kılar; **karşı-olgusal üretmez**.
  Nedensel iddia yalnızca atamanın randomize olmasından doğar, o da yok.
  *Yapılan:* Bölüm 1'in üçüncü ilkesi ve 3.1 daraltıldı; 3.3'ün başlığı *"Müdahale
  eksenlerinde neden randomizasyon yok"* oldu; kararlar tablosunun 3. satırı *"Müdahale
  atamasında ve kişiselleştirme eksenlerinde randomizasyon → uygulanmayacak; örneklem/kohort
  oluşturmadaki rastgele seçim bu kararın dışındadır"*; 12. satır `✅ Gerekmiyor` →
  **`⚠ GEREKLİ`** (tohum sabitlenip kohort bileşimiyle saklanmalı); 2. satırın gerekçesi
  düzeltildi (denge tabakalamayla değil eşleştirmeyle sağlanıyor).
  *Üç bayat kalıntı daha bulundu ve temizlendi* — terk edilmiş mikro-randomizasyon ve
  stepped wedge tasarımlarından kalmışlar: takvimde *"Kol atama kaydının şemaya eklenmesi"*
  ve *"Randomizasyonun uygulanması ve kaydı"* adımları, *"Müdahalenin başlaması (erken kol)"*
  ifadesindeki **erken kol** (kol diye bir şey yok), ve veri hazırlığındaki *"Randomizasyon
  kolonları eklenmeden önce dönem başlamamalıdır; atama kaydı olmayan mesajlar analize
  giremez"* maddesi. Yerlerine kohort tohumu/bileşimi kaydı geçti.

- **Bölüm 3.3'ün eksik gerekçesi yazıldı: bileşen düzeyinde randomizasyon niçin yok.**
  Başlık "Neden randomizasyon yok" diyordu ama metin yalnızca neyin feda edildiğini
  anlatıyordu; gerekçe ne belgede ne burada kayıtlıydı.
  *Önce kapsam ayrıldı:* kol düzeyi ile bileşen düzeyi farklı gerekçelere dayanır.
  Kol düzeyini **aritmetik** kapatıyor — 60 gönüllü 30/30 bölündüğünde d=0,30'da güç %21;
  %80 için 350 gönüllü, yani havuzun %4,8'i gerekirdi (beklenen katılım %0,8). Eşlenmiş
  kohort 1:3 ile güç %52. Bileşen düzeyinde ise bu gerekçe İŞLEMEZ: mikro-randomize
  denemelerde güç katılımcı değil MESAJ sayısından gelir, 60 katılımcıda da çalışırdı.
  Kullanıcı gerekçenin bileşen düzeyine ilişkin olmasını istedi; yazılan da budur.
  *Gerekçe — kazanç dar:* dört eksenden (zamanlama, ton, içerik dalı, sıklık) yalnızca
  gönderim zamanı tasarımı bozmadan rastgeleleştirilebilir. İçerik dalı YAPISAL olarak
  atanamaz (dalı öğrencinin kendi yanıtı seçer). Ton ve sıklık teknik olarak atanabilirdi
  ama yalnızca hizmeti kasten bozarak: ton rastgeleleştirilirse ileri yaştaki öğrenciye
  tekil hitap edilir — tasarımın hipotez değil toplumsal sözleşme saydığı tek öğe; sıklık
  rastgeleleştirilirse hak edilmiş bir mesaj bilerek gönderilmez.
  *Gerekçe — maliyet yüksek:* MRT kendi güç hesabını, kestirim çerçevesini ve raporlama
  standardını getirir; tasarım bilimi çerçevesinde katkının ağırlığını artefakttan yönteme
  kaydırır.
  *Reddedilen gerekçe:* "mesajların yarısı sabit 10:00'a gider, bu hizmeti bozar" —
  10:00 zararlı değil, yalnızca kişiselleştirilmemiş bir saat; etik argüman kurmaz.
  *Düzeltme:* ilk taslakta "ton ve sıklık araştırmacı tarafından atanabilir DEĞİLDİR"
  yazmıştım; yanlıştı, teknik olarak atanabilirler. Doğrusu yazıldı.
  *AÇIK KALAN:* kol düzeyinin gerekçesi (güç aritmetiği) Bölüm 3.1'de hâlâ açıkça yazılı
  değil — orada yalnızca eşleştirmenin kesinliği artırdığı söyleniyor. Güç tablosu teze
  girecekse `/olcum` gereği `python/` altında bir betiğe dönüşmeli.

- **`Degerlendirme_Tasarimi.docx` karar günlüğü olmaktan çıkarıldı; yürürlükteki tasarımı
  anlatıyor.** Kullanıcı kuralı: *"verilen kararlar uygulandıysa karar tarihi vb silinmeli.
  ne yapılacağı net olmalı"*. Karar tarihleri ve değişiklik geçmişi bu dosyanın (KARARLAR.md)
  işi; değerlendirme tasarımı ne yapılacağını anlatır.
  *Silinen:* sekiz yerdeki `(2026-11-03 kararı)` / `Karar (2026-11-03):` damgaları;
  *"Ton 2026-11-03'te … indirildi"* → *"Ton bir kişiselleştirme ekseni değil, yazım
  standardıdır"*; 3.3'teki *"Bir ara tasarımda … rastgeleleştiriliyordu … kaldırıldı"*
  anlatısı → *"rastgeleleştirilmemektedir"* + neyin feda edildiği; 5.3'teki *"Bileşen
  randomizasyonu kaldırıldığı için"* → *"bulunmadığı için"*; başlıktaki *"2. sürüm —
  gözden geçirilecek taslak"* damgası.
  *Korunan iki tarih:* 2026-10-27 (zaman damgalarının UTC→Europe/Istanbul geçişi) ve
  2026-10-30 (teslim/okundu kaydının başlangıcı). Bunlar karar değil **veri özelliği** —
  analiz yapan kişinin bilmesi gerekir.
  *Kararlar tablosu netleştirildi:* `✅ Uygulanmayacak (2026-11-03)` → `✅ Karar verildi:
  uygulanmayacak`; 19. satır kapalı ve açık kısmı karıştırıyordu (`✅ 3. birincil
  (2026-11-03); davet kapsamı açık`) → `✅ Karar verildi: birincil örneklem 3. sınıf ·
  ⚠ Açık: hangi sınıflar davet edilecek`.
  *Yan bulgu — belgenin kendi ilkesiyle çelişmesi:* Bölüm 1'in üçüncü ilkesi *"Bu belgede
  nedensel cümle kuran her analizin arkasında bir randomizasyon vardır"* diyordu. Belgede
  hiçbir düzeyde randomizasyon yok ve A5 nedensel kiple yazılı. İlke korundu ama sonucu
  eklendi: hiçbir analiz randomizasyona dayanan nedensel cümle kuramaz; A5 yarı-deneyseldir
  ve paralel eğilim varsayımı desteklenmezse kipi "ilişkilidir"e iner.
  *AÇIK KALAN:* Bölüm 3.3'ün başlığı "Neden randomizasyon yok" ama metin **niçin**
  olmadığını hiçbir yerde söylemiyor — yalnızca neyin feda edildiğini ve bedelini anlatıyor.
  Gerekçe ne bu dosyada ne `KARARLAR.md`'de kayıtlı; uydurulmadı, kullanıcıya bırakıldı.

- **Kademe tablosu da tezden çıkarıldı: ölçüm yerine gerekçeli tasarım beyanı (B seçeneği).**
  Aynı günün ikinci kararı; birincisi regex yarısını kaldırmıştı, bu ikincisi kalan yarıyı
  da tez tablosu olmaktan çıkarıyor. Kullanıcının sorusu: *"bu bilgiyi kanıta dayalı vermek
  yerine gerekçeli şekilde bazı personalar için aynı mesaj oluşturulabileceğini söylesek
  yeterli olmaz mı?"*
  *Asıl kusur ölçümde değil çerçevelemedeydi:* Bölüm 2.5 YY=İY özdeşliğini (%48) *"ikinci
  adım yarım"*, *"bilinen bir sınırlılık"* diye raporluyordu. Oysa tasarımın kendi kuralına
  göre bu bir eksiklik DEĞİL, kuralın sonucu: hitap normu İKİ değerlidir (Genç "sen",
  Yetişkin ve İleri Yaş "siz"), dolayısıyla güvence dilinin gerekmediği noktada iki
  kademenin ayrışması için bir neden yok. Yani ölçüm, kusur olmayan bir şeyi kusura
  çeviriyordu — ölçmemek burada yalnızca gereksiz değil, DAHA DOĞRU.
  *Beyan yazarken bir çelişki ortaya çıktı ve kapatıldı:* Bölüm 2.3 yaşın YALNIZCA hitap
  normu için kullanıldığını söylüyordu (*"'bu yaştaki öğrenci şöyle davranır' denmiyor"*),
  oysa 2.1 yaştan içerik türetiyordu (Knowles 1980; Baltes ve Baltes 1990 SOC; Carstensen
  ve ark. 1999 SST) ve İleri Yaş metinlerinde bunun karşılığı vardı: 27 noktada "kendi
  hızınızda", "kendi önceliklerinizi belirlemek sizin elinizde", "hiç merak etmeyin".
  Bu ikinci yansıma gerçekten de yaştan bir iletişimsel ihtiyaç türetir — cinsiyet için
  reddedilen çıkarım türünün aynısı.
  *Karar:* kademenin İKİ ayrı iş gördüğü açıkça yazıldı. (1) Hitap normu — kaynak
  kuralından türer, iki değerli, her noktada zorunlu. (2) İleri Yaş'taki güvence/
  öncelikleme dili — kuramsal dayanağı var ama kaynak kuralından türemiyor, Bölüm 9'un
  **"muhakemeye dayanan"** kategorisine yazıldı. Cinsiyet örneğinden ayrıldığı nokta
  dayanağın niteliği (gelişim kuramları yönlü öngörü verir; iletişim tarzının cinsiyete
  bağlı farkı meta-analitik olarak sıfıra yakındır) ve etkisinin sınırlılığı (eklenen dil
  hiçbir noktada seçenekleri ya da bilgiyi değiştirmiyor, yalnızca çerçeveyi yumuşatıyor).
  *Niçin üç kademe korundu (A seçeneği reddedildi):* İleri Yaş'ı Yetişkin'e katmak Meta'da
  `_iy` sonekli şablonların silinmesini gerektirirdi — "sil + yeniden oluştur = 4 hafta
  kilit". Operasyonel bedel, kazanılacak sadelikten büyük.
  *Betiğin yeni statüsü:* tez tablosu üretmiyor, **regresyon kontrolü**. Yalnızca
  ihlal EDİLEBİLİR kuralı denetliyor — Genç metni diğer ikisinden her noktada farklı
  olmalı; ihlalde çıkış kodu **2**. YY=İY özdeşliği artık "beklenen" diye etiketli.
  Duman testi: bir GY metni kasten YY ile özdeş yapıldı → `GY=YY (1 nokta)` yakalandı,
  çıkış kodu 2 döndü.
  *Nerede:* `Kisisellestirilmis_Mesaj_Modeli.docx` (2.3 uzlaştırıldı, 2.5 yeniden yazıldı —
  başlık "Kademenin metne yansıması", TABLO D tablosu ve iki bulgu silindi; Bölüm 9
  "muhakemeye dayanan" kategorisi genişletildi), `python/metin_kodlama.py` (başlık + kural
  kontrolü), `src/Enum/Persona.php`, `Tez.docx`, `python/tez_iskeleti_olustur.py`,
  `.claude/skills/olcum/SKILL.md`.


- **Metin kodlamasının yorumlayıcı yarısı (eski TABLO A ve C) tezden ve betikten
  ÇIKARILDI; betik canlı koda yöneltildi.** Karar kullanıcıya ait; gerekçesini de o kurdu:
  *"mesajın hangi parametrelere göre kişiselleştirildiğini belirtmek yeterli değil mi?
  çünkü buradaki betiğin güvenirliği de tartışmaya açılmaz mı sonra"*.
  *Çıkarılanın niteliği:* `metin_kodlama.py` iki ayrı yöntem barındırıyordu. TABLO A
  (register işaretleri) ve TABLO C (uzunluk/tereddüt) **elle yazılmış regex sözlüğüne**
  dayanıyordu; TABLO B ve D ise **birebir dize karşılaştırmasına** (`==`,
  `difflib.SequenceMatcher`).
  *Niçin regex yarısı savunulamaz:* tek kodlayıcı, ikinci kodlayıcı yok, Krippendorff α
  yok, doğrulama kümesi yok — içerik analizi literatüründe standart beklenti budur. Üstüne
  operasyonelleştirmeler kırılgandı: `davetkar_kapanis = metin.endswith("?")` ("davetkâr
  kapanış" yorumlayıcı etiketi, önemsiz bir sözdizim özelliğine yapıştırılmış); `TEREDDUT`
  listesinde `\bgibi\b` ve `\bbiraz\b` vardı — Türkçede "gibi" ezici çoğunlukla düz
  benzetme edatı, çitleme değil; `NORMALLESTIRME` bütün bir yapı için iki desendi.
  Ek'te yayımlandığında bunlar doğrudan hedef olurdu ve savunulabilir cevabı yoktu.
  *Niçin ölçmeye zaten gerek yoktu:* register 2026-11-03'ten beri **sabit bir ev üslubu**,
  kişiselleştirme ekseni değil. Sabit bir şeyi ölçmenin kişiselleştirme iddiasına katkısı
  yok. Mekanizmayı kod kanıtlıyor (`Persona::fromBirthDate` → varyant seçimi, determinist).
  Tonun ALGILANIŞI için doğru araç anket (AIM/IAM), kendi regex'i değil.
  *Niçin diğer yarı KALIYOR:* bildirim niyeti söyler, niyetin nerede uygulanmadığını
  söyleyemez. TABLO 1 tam bunu buluyor: **YY = İY, 25/52 (%48)** — mesaj noktalarının
  yarısında İleri Yaş öğrencisi Yetişkin metninin birebir aynısını alıyor, yani üçüncü
  kademe o noktalarda fiilen YOK. Bu bulgu dize eşitliği olduğu için güvenirlik sorusu
  doğurmaz; hakem iki metni yan yana koyup gözüyle doğrular.
  *Kaynak değişikliği (gizli bir hata düzeltildi):* betik donmuş korpusu okuyordu ve canlı
  kod ondan **çoktan sapmıştı** (`EngagementFlowMessages` canlı 98 / korpus 99 arm;
  `TriggerMessageCatalog` canlı 61 / korpus 60). Yani tezdeki rakam 2026-11-10 anlık
  görüntüsünü anlatıyordu, güncel kodu değil. Artık `src/Service/` okunuyor; `--korpus`
  bayrağı tarihsel yeniden üretim için duruyor.
  *Ölçüm (canlı kod, 52 blok):* TABLO 1 — GY=YY %0, **YY=İY %48**, GY=İY %0.
  TABLO 2 — GY-YY benzerlik 0,740 (50 blokta içerik farkı); **YY-İY benzerlik 0,941**
  (25 özdeş, 27 içerik farkı, 0 "yalnız hitap"); GY-İY 0,699.
  *Okunuşu:* Genç kademesi sağlam, **İleri Yaş kademesi zayıf** — kişiselleştirme ekseni
  fiilen iki kademeli (Genç / Yetişkin+), üç değil. Tezde ya kusur olarak raporlanmalı ya
  metinler düzeltilmeli.
  *Bedeli:* Bölüm 2.2'nin "ev üslubu iki EŞDEĞER GEÇERLİ register arasından ölçülerek
  seçildi" iddiası dayanağını kaybetti; yerine Brown & Levinson'a dayanan **tasarım
  bildirimi** geçiyor. Bölüm 2.5'ten üç bulgu çıkıyor (üslup işaretlerinin ayrışması,
  Genç/Bilgi davetkâr-kapanış anomalisi, uzunluk/tereddüt farkı).
  *Yan sonuç:* `arsiv/metin_korpusu_6persona/` artık bir tez bulgusu taşımıyor — ölçüm
  tabanı değil, tarihsel kayıt. Bkz. o dizinin README'si.
  *Nerede:* `python/metin_kodlama.py` (549 → 370 satır; regex sözlüğü ve `metni_kodla()`
  silindi, CSV artık blok başına bir satır), `src/Enum/Persona.php` docblock'u,
  `arsiv/metin_korpusu_6persona/README.md`, `.claude/skills/olcum/SKILL.md`,
  `python/tez_iskeleti_olustur.py`.

## 2026-11-11

- **Saat dilimi kararı TAMAMLANDI (2026-10-27'de yarım uygulanmıştı) ve python veri hattı
  cron'a bağlandı.** İkisi birlikte yapıldı çünkü ikincisi birincisine bağımlıydı.
  *Bulgu:* `KARARLAR.md`'nin 2026-10-27 girişi saat diliminin dört yere uygulandığını
  söylüyordu (`app.ini`, `compose.yaml` TZ + MySQL `--default-time-zone`, `Dockerfile`
  `tzdata`). Gerçekte **yalnızca `app.ini`** vardı; diğer üçü yoktu. Sonuç: PHP uygulaması
  Europe/Istanbul, OS/MySQL/Python UTC → **3 saatlik kayma.**
  *Uygulamada hata YOKTU:* `src/` içinde hiç `NOW()` kullanımı yok; tüm zaman
  karşılaştırmaları PHP `DateTimeImmutable` ile yapılıyor (dispatcher `$simdi` üretip
  repository'ye veriyor), `target_at`'i de PHP yazıyor. İki taraf da aynı saatti.
  *Ama üç sonucu vardı:* (1) cron OS saatini kullandığı için "02:30" diye belgelenen job
  fiilen **05:30'da** çalışıyordu; (2) izleme sorgularım `NOW()` kullandığı için 3 saat
  kaymıştı; (3) **planlanan python cron'u sessizce yanlış çalışacaktı** —
  `ogrenci_erisim_ozeti.py` "bugün"ü `pd.Timestamp.now()` ile alıyor, 01:30 Istanbul =
  önceki günün 22:30'u UTC olduğu için özet bir gün geriden hesaplanırdı.
  *Yapılan:* `compose.yaml`'a dört servise `TZ: ${TZ:-Europe/Istanbul}`, database'e
  `command: --default-time-zone=+03:00`; `Dockerfile`'da `php_base`'e `tzdata` (Alpine),
  `python_base`'e `tzdata` (Debian slim'de yok); `.env`'e `TZ` varsayılanı.
  *Niçin sabit ofset:* Türkiye 2016'dan beri kalıcı UTC+3, yaz saati yok — MySQL'e tz
  tablosu yüklemeye gerek kalmıyor.
  *Veri güvenliği doğrulandı:* 36 zaman kolonunun tamamı `DATETIME` (duvar saati,
  dönüşümsüz), `TIMESTAMP` kolonu YOK → mevcut veri etkilenmedi.
  *Doğrulama (dört katman aynı anı gösteriyor):* OS 23:32:36 +03 · PHP 23:32:36 +03 ·
  MySQL 23:32:36 (tz=+03:00) · Python 23:32:36 +03.
  *Kalıcılık (kullanıcı şartı: "her başlattığımda elle düzenlemem gerekmesin"):* ayar imaja
  ve compose'a gömülü, konteyner yeniden başlatmada elle iş yok. `TZ` değişikliği
  `docker compose build` gerektirir (app.ini ve tzdata imaja giriyor).

- **Python veri hattı crond'a bağlandı — üç betik, 02:30'dan önce, sıra zorunlu.**
  *Bulgu:* `ogrenci_erisim_ozeti.py` (→ `ogrenci_erisim_ozeti`),
  `mesaj_zamanlamasi_hibrit.py` (→ `observed_time_window_*`) ve
  `mesaj_zamanlamasi_gun_hibrit.py` (→ `observed_days`) DB'ye yazan üç üretim betiği;
  crontab'da **hiçbiri yoktu**, elle çalıştırılıyorlardı. Yol haritası da yalnızca erişim
  özetinden bahsediyordu, zamanlama tahminlerinin ikisini atlamıştı.
  *Niçin kritik:* çalışmazlarsa sistem SESSİZCE bayat tahminle devam eder. 2026-11-11'de tam
  bu yaşandı — bayat `son_erisim_tarihi` yüzünden T2 tüm öğrenciler için tetikleniyordu.
  `Genel_Bakis` Bölüm 2.2 gerekliliği zaten yazmış ama otomasyonu yoktu.
  *Kurulum:* `docker/python/crontab` (01:30 / 01:40 / 01:50) +
  `docker/python/docker-entrypoint.sh`; `python_base`'e `cron` paketi, `crontab` ile yükleme,
  `ENTRYPOINT`/`CMD ["cron"]`.
  *Çözülen tuzak:* **cron ortam değişkenlerini MİRAS ALMAZ.** Entrypoint konteynerin env'ini
  `/app/cron.env`'e döküyor (tek tırnak kaçışıyla), her crontab satırı onu `source` ediyor.
  Aksi halde betikler DB'ye bağlanamazdı.
  *Elle çalıştırma korundu:* `docker compose exec python python <betik>.py` hâlâ çalışıyor
  (`exec` entrypoint'i atlar, env compose'dan gelir).
  *Doğrulama:* PID 1 = `cron -f -L 2`; crontab yüklü (3 satır); `/app/cron.env` 7 değişken
  içeriyor; cron satırı aynen çalıştırıldı → TZ=Europe/Istanbul, DB NOW() hizalı.
  *Belgelendi:* yol haritası §4.1 (üç betik + zincir şeması + dönem içinde
  çalıştırılmayacaklar listesi) ve §4.2.1 (saat dilimi katmanları + doğrulama komutları);
  `/isletim` becerisine saat dilimi kontrolü; `CLAUDE.md`'ye kural.

- **`Mesaj_Gonderim_Sureci_Genel_Bakis.docx` güncellendi — "TEMİZ" raporu yanıltıcıydı.**
  Denetim bu dosyayı temiz göstermişti; tam okuma beş gerçek sapma buldu. Ders: **denetim
  betiğinin "TEMİZ"i yalnızca "tanımlı 15 kuralın hiçbirine takılmadı" demektir**, "güncel"
  demez. Yeni bir karar alındığında eski hâlini arayan desen eklenmezse o karar hiç
  kontrol edilmez.
  *Düzeltilenler:*
  1. **p59 — tonun kaynağı tamamen bayattı.** "yaş grubu ve İLETİŞİM TARZI TERCİHİNE göre
     6 farklı şekilde" diyordu. İki hata: öğrencinin "iletişim tarzı tercihi" diye bir alanı
     HİÇ OLMADI (ton cinsiyetten türetiliyordu, o da kaldırıldı) ve 6 → 3. Yeniden yazıldı:
     ton yalnızca yaş kademesinden, üslup öğrenciye göre değişmez, cinsiyet içeriği
     belirlemez.
  2. **p65 — haftalık sınır.** "öğrencinin kendi tercihine göre ayarlanabilir" diyordu;
     2026-10-19'dan beri SABİT 1. Beyanın gerçek işlevi (hatırlatma kanalının gün sayısı)
     yazıldı.
  3. **p55** — engel akışında "sıklık tercihi sorulur" → "haftada kaç gün ayırabileceği
     sorulur".
  4. **p35 ↔ p39 iç çelişkisi** — biri "dört ayrı otomatik süreç", diğeri "bu beş süreç"
     diyordu; tablo 5 satır. p35 düzeltildi.
  5. **p50** — "sınıf ORTALAMASININ altında" → "sınıfın ORTANCA (medyan) düzeyinin
     altında". Kod medyan kullanıyor; ortalama demek yöntemsel bir hata.
  *Eklenen:* **Bölüm 7.1 — tetikleyici dışı iki kanal.** Belge "uçtan uca" olduğu hâlde T0
  tanıtım mesajı ve Günlük Kontrol kanalı hiç geçmiyordu (Takvim dosyasındaki aynı boşluk
  9 Kasım'da kapatılmıştı). İkisinin de haftalık sınırın dışında olduğu, T0'ın elle
  gönderildiği ve Günlük Kontrol'ün gün sayısının beyandan geldiği yazıldı.
  *Kalıcı önlem:* denetim kuralı genişletildi — `(6|altı)\s+(persona|ton|farklı)` ve
  "iletişim tarzı tercihi" artık yakalanıyor. Regresyon kontrolü yapıldı: kural eski p59'u
  yakalıyor, yeni p59'u ve tarihsel "öncesi 6 persona" notunu geçiyor.
  *Yedek:* `arsiv/Genel_Bakis-yedek-20261111.docx`

- **Terminoloji: "register" → "üslup"; ve üslubun "eksen" nitelemesi kaldırıldı**
  (kullanıcı kararı, iki değişiklik birlikte).
  *Tespit:* aynı kavram için İKİ terim dolaşımdaydı — dokümanlarda `register` 28,
  `üslup` 17 kez. Üstelik terim hiçbir yerde TANIMLI değildi: ilk geçtiği yer
  (Model p27) okuyucunun bildiğini varsayıyordu. Proje zaten "ev üslubu" ifadesini
  kullandığı için Türkçe karşılık fiilen dolaşımdaydı ama tutarsız.
  *Karar 1 — terim:* ana terim **üslup**. Dilbilim literatürüne bağ, Model Bölüm 2.2'de
  **tek bir kez** kuruluyor: "Metinler iki ayrı ÜSLUPTA yazılmıştır — dilbilimde bu ayrım
  register olarak adlandırılır: dilin belirli bir toplumsal bağlamda aldığı biçim
  (resmî/samimi, mesafeli/yakın)… Bundan sonra metinde 'üslup' terimi kullanılır."
  Gerekçe: tez TDK Yazım Kılavuzu'nu esas alıyor ve "ev üslubu" ifadesi artık tutarlı.
  *Karar 2 — "eksen" nitelemesi:* üslup öğrenciye göre DEĞİŞMEDİĞİ için eksen değil.
  Bölüm 2.2 başlığı bunu söylüyordu ama gövdede birkaç yerde hâlâ "register ekseni" diye
  geçiyordu — Teknik Detay'da dün düzelttiğim sorunun aynısı. Başlıklar yeniden yazıldı:
  Model 2.2 "Register — kişiselleştirme ekseni değil, yazım standardı" → **"Üslup — tüm
  öğrencilere uygulanan yazım standardı"**; Model 2.4 "Register'ın dört somut dilsel
  işareti" → **"Üslup ayrımının dört somut dilsel işareti"**; Teknik Detay 9.2 "Register
  ekseni (…)" → **"Üslup — sabit ev üslubu, öğrenciye göre değişmez"**.
  *Kapsam:* 6 dokümanda 24 yer (Model 13, Teknik Detay 4, templates 4, Değerlendirme
  Tasarımı 1, Takvim 1, Bilgilendirme 1) + 2 tablo hücresi.
  *KODA DOKUNULMADI:* `src/`'te 9 `register` atfı (değişken/docblock) ve
  `var/metin_kodlama.csv`'nin `register` SÜTUN ADI korundu — sütun adını değiştirmek
  ölçüm çıktısını ve TABLO A/C'yi kırardı. Teknik okuyucu için literatür terimi uygun.
  *Doğrulama:* dokümanlarda `register` 3 kez kaldı, üçü de "dilbilimde register" tanıtımı;
  tanıtım dışı kullanım **sıfır**. `üslup` 47 kez.
  *Kalıcı önlem:* `python/dokuman_denetimi.py`'ye iki kural eklendi — tanıtım dışı
  "register" kullanımı ve üslubun "eksen" diye anılması artık mekanik olarak yakalanıyor.
  *Yedekler:* `arsiv/*-yedek-uslup-20261111.docx` (3 dosya)

- **Süreç yapısı kuruldu: `CLAUDE.md` + 5 beceri + make kısayolları** (kullanıcı isteği:
  "tezimi uygulayıp savunmam için yardıma ihtiyacım var… bir yapı kurabilirsin").
  *Tasarım ilkesi:* her beceri bu projede GERÇEKTEN tekrarlayan bir hata türüne karşılık
  geliyor. Varsayımsal iyi pratik eklenmedi; beş hata türünün hepsi bu oturumda yaşandı.
  *`CLAUDE.md` (proje kökü, 71 satır):* her oturumun baştan türetmek zorunda kalmaması için
  kazanılmış kurallar — "kod esastır" ve geçmiş kayıt istisnası; proaktif mesaj metninin
  koddan değiştirilemeyeceği; `php -l`'in yetersizliği ve runtime duman testi gerekliliği;
  `columnDefinition` sapması; "tezdeki her sayı bir betikten"; dışa dokunan komutların
  listesi; jeton/kuyruk sırası; MySQL charset ve memory_limit tuzakları; yürürlükteki
  10 tasarım kararının özet tablosu; terminoloji ("dürtme" ASLA).
  *Beceriler:*
  | `/tutarlilik` | 5 katman: doküman↔kod, entity↔DB enum, metin↔templates.json↔Meta,
  runtime duman testi, lint. Yanlış pozitiflerin üç tipik sebebini de anlatıyor ki her
  denetim aynı şeyleri tekrar işaretlemesin. |
  | `/olcum` | sayının betikten çıkmasını, numaralı tablo olmasını, gerekçe kategorisine
  (türetilmiş / işletim noktası ölçülmüş / muhakemeye dayanan) doğru yerleşmesini ve
  REDDEDİLEN ALTERNATİFLERİN saklanmasını zorunlu kılıyor. "Ölçmek türetilmiş yapmaz"
  uyarısı dahil. |
  | `/karar` | ev formatı (karar · gerekçe · reddedilen · bedeli · nerede · doğrulama) +
  **yayılma tablosu**: bir eşik/enum/metin/persona/alan adı değiştiğinde hangi yerlerin
  bakılacağı. Bu tablo bu oturumda yaşanan yayılma hatalarından türetildi. |
  | `/isletim` | dönem içi haftalık kontrol: jeton, kuyruk yaşı, tetikleyici dağılımı
  (> %60 → dur), yanıt oranı, çıkış talepleri, log boyutu + müdahale eşikleri + dönem
  ortasında değiştirilmeyecekler. |
  | `/savunma` | hakem gibi okur: iddianın en zayıf hâlini alır, cevabın VARLIĞINI ve
  GÜCÜNÜ (hangi gerekçe kategorisi) kaynak göstererek kontrol eder, cevabı olmayanları ayrı
  listeler. 11 satırlık "bilinen zayıf noktalar" tablosu içeriyor: nedensellik,
  gönüllü yanlılığı, kişiselleştirme iddiası, register seçimi, eşikler, T4'ün zayıflığı,
  AIM/IAM (AÇIK), kaygı boyutu, etik/opt-out (AÇIK), veri minimizasyonu (AÇIK),
  sayıların kaynağı. |
  *Make kısayolları:* `make denetim` · `lint-all` · `senaryolar` · `olcum-metin`.
  *Doğrulama:* beş becerinin frontmatter'ı ve ad/dizin eşleşmesi kontrol edildi;
  `make denetim` çalışıyor.

- **`calistirma-ve-mudahale-yol-haritasi-TASLAK.md` yazıldı** (kullanıcı isteği; taslak
  olduğu dosya adında). Mevcut `roadmap-faz.md` GELİŞTİRME fazlarını (A–F) anlatıyordu;
  bu belge **dönem içi işletimi** anlatıyor. İkisine karşılıklı kapsam notu düşüldü.
  *Yapı:* Faz 0 (dönem öncesi engeller) → Faz 1 (etik + katılımcı) → Faz 2 (veri hazırlığı +
  T0 açılışı) → Faz 3 (14 haftalık işletim) → Faz 4 (veri kilitleme) → Faz 5 (analiz sırası)
  + risk kaydı + açık kararlar. 9 bölüm, 31 kontrol maddesi, 248 satır.
  *Belgenin iki özgün katkısı:*
  1. **Susturma mekanizmasının müdahale grubunun teknik tanımı olduğu yazıldı.** Şu anda tüm
     53.431 profil `silence_until='2027-02-22'` ile susturulmuş durumda; dönem başında bu
     YALNIZCA onam veren + anketi yüklenen öğrenciler için kaldırılacak. Yani
     `silence_until IS NULL` = müdahale grubu, dolu = karşılaştırma kohortu. Toplu kaldırma
     yapılmayacak.
  2. **"Operatör müdahalesi" tablosu** — hangi durumda ne yapılacağı eşikle birlikte:
     jeton ölümü, 1 günden eski kuyruk satırı (gecikmiş mesaj GÖNDERİLMEZ, park edilir),
     çıkış talebi (süresiz, otomatik geri dönüş yok), tetikleyici patlaması (bir tetikleyici
     tek haftada > %60 öğrenci → dur ve `ogrenci_erisim_ozeti` kaynağını kontrol et),
     şablon reddi. Ayrıca **dönem ortasında değiştirilmemesi gerekenler** listesi: eşikler,
     tavanlar, persona kuralı, mesaj metinleri — değiştirilen bir parametre analizde
     "müdahale" tanımını bozar; zorunlu düzeltme olursa tarihi KARARLAR.md'ye yazılıp
     analizde kesme noktası olarak raporlanır.
  *Risk kaydı bölümü tamamen YAŞANMIŞ olaylardan türetildi* (7 satır): jetonun sessiz ölümü,
  jeton yenilenince birikmiş kuyruğun gitmesi, bayat erişim verisinin tetikleyici patlatması,
  dokümanların koddan sapması, elle yazılmış enum dizgisinin veri kaybı riski, toplu metin
  silmenin sessiz hata üretmesi, untracked dosyaların kaybolması.
  *Dönem öncesi SERT engeller (0.1–0.3):* etik kurul onayı, System User token,
  `tanitim_t0_v2_*` onayı. Bunlar kapanmadan hiçbir gerçek gönderim yapılmaz.
  *Takvimden çıkan iki operasyonel not:* T3 dönemin ilk 3 haftasında tetiklenemez (üç
  haftalık geçmiş gerekiyor); T4 kontrol noktaları 16 Mart, 13 Nisan, 11 Mayıs. Sınav günleri
  hafta 7 (10–11 Nis) ve hafta 14 (29–30 May) içinde — o günlerde T1–T4 tamamen kapalı.

- **Tüm dokümanlar koda karşı sistematik olarak denetlendi: 6 gerçek çelişki bulundu ve
  düzeltildi.** 11 docx, 13 kurallı tarama (eski alan adı, eski motivasyon seçenekleri,
  6 persona, Bilgi persona kodları, T2 eski eşik, T3 tek yarılanma, T4 ön koşulsuz, cinsiyete
  bağlı ton, Tannen, "mesaj sıklığı", haftalık tavan, eski şablon sayıları, tanitim_t0_v1).
  Tarayıcı tarihsel/düzeltme notlarını ("KALDIRILDI", "2026-11-xx", "bayat" vb.) masum
  sayarak ayıklıyor.
  *TEMİZ çıkanlar:* `Degerlendirme_Tasarimi`, `Mesaj_Gonderim_Sureci_Genel_Bakis`,
  `Donem_Mesaj_Takvimi`, `Mesaj_Gonderim_Sistemi_Bilgilendirme`, `YBS_Arastirma_Kayit_Formu`,
  `Tez.docx`.
  *Düzeltilen 6 çelişki:*
  1. **`Kisisellestirilmis_Mesaj_Modeli` p96 — iki sayı da uydurmaydı** ve aynı dokümanın
     2.5'iyle çelişiyordu ("64 mesaj noktası × 3 persona = 192 metin"; 2.5 ise 54 nokta
     diyor). Koddan sayıldı: **57 nokta · 171 yuva · 142 farklı metin · YY=İY olan 29 nokta.**
     Yeni metin sayıları veriyor ve 54 ile 57 arasındaki farkı açıklıyor (ölçüm betiği metot
     gövdelerini ayrıştırıyor; Sınav Günü sabit dizi ve T0 şablon dosyasından geldiği için
     o kapsamda değil).
  2. **`Kisisellestirilmis_Mesaj_Modeli` t12r1c3** — onay mesajı örneği eski metni
     alıntılıyordu ("haftalık mesaj sıklığınız 3 gün olarak güncellendi") ve üstelik Bilgi
     register'ındaydı. Koddaki YY metnine hizalandı.
  3. **`templates.docx` motivasyon blokları** — `motivasyonTakip` örnekleri ESKİ öğrenme
     hedeflerini alıntılıyordu ("İyi bir not almak", "Kariyerime katkı sağlamak", "Zorunlu
     olduğu için alıyorum"). Dördü yeni `EnrollmentMotivation` değerlerine hizalandı ve
     **hiç bulunmayan "Kendimi gerçekleştirmek" bloğu eklendi**. Ayrıca Dal 3'ün ana
     örneğine hedefin bir PARAMETRE olduğu yazıldı.
  4. **`templates.docx` p3** — 10 Kasım'da düzelttiğim `gunSayisiGuncellendi` kusurunun
     notu hâlâ "bir kusur işaretlidir" diyordu; artık düzeltilmiş bir kusurun kaydı olarak
     yazıldı.
  5. **`Engel_Teshisi_Mesaj_Sablonu`** (bu oturuma kadar hiç açılmamıştı) — "Mesaj sıklığı
     haftada 1'e düşürülür" ve "Güncellenen haftalık mesaj sıklığı" ifadeleri çalışma günü
     sayısına çevrildi; tetikleyici tavanının bundan bağımsız sabit 1 olduğu eklendi.
  6. **`Zamanlama_Kisisellestirme_Karar_Mantigi` t12** — kalibrasyon testi tablosundaki
     "Sıklık testi: Haftada 1 vs. haftada 2 mesaj" ARTIK UYGULANAMAZ: tetikleyici tavanı
     sabit 1 olduğu için "haftada 2" diye bir yapılandırma yok. Not düşüldü ve sıklık
     karşılaştırmasının Günlük Kontrol kanalı üzerinden kurulması gerektiği yazıldı.
  *Yanlış pozitifler ayıklandı:* `Tannen` kaynakçada DURMALI (gövdede p44/p47'de kaldırılmış
  dayanak olarak anılıyor); p45'teki "cinsiyete bağlı farklar" kaldırmanın akademik
  gerekçesi (d = 0,12 meta-analizi); Flake (2015) ve "49.384 öğrenci" içindeki "384" sayfa/
  sayı rakamları; p210'daki "ilk halinde tek karşılaştırma" tarihsel anlatım.
  *Doğrulama:* `templates.docx`'teki **207 `[XX]` satırının 207'si** kodla birebir eşleşiyor.
  *Yedekler:* `arsiv/Model-yedek-20261111.docx`, `arsiv/templates-yedek-20261111.docx`

- **Senaryo test planı yeniden yazıldı: `senaryo-test-plani.md`** (6 süit, 35 senaryo) ve
  koşum betikleri `test-senaryolari/` altına kalıcı hâle getirildi. 7 Kasım'daki ilk sürüm
  kaybolmuştu (untracked dosya).
  *Bu kez farklı yapılan:* komutlar plana GÖMÜLDÜ, böylece betikler silinse de plan kendi
  kendine yeterli. Betikler plandan üretilebilir, tersi değil.
  *En değerli bölüm §2 — ortam tuzakları (9 madde).* Bunların tamamı koşumlarda GERÇEKTEN
  yanıltıcı sonuç üretti: MySQL istemcisinde `--default-character-set=utf8mb4` zorunluluğu
  (olmadan Türkçe enum değerleri sessizce yazılmıyor, "Data truncated"); evaluator'ın
  `-d memory_limit=1024M` gereksinimi; her senaryo öncesi `sent_message_log` temizliği (eski
  yanıtsız çift 72 saat kuralını tetikleyip kuyruğa hatırlatma düşürüyor); iddianın
  TETİKLEYİCİ düzeyinde kurulması (`kind` M1/variant ayrımı `last_barrier_type`'a bağlı,
  ayrı bir boyut); sonuç sorgusunun `sent_at IS NULL` filtresi (yoksa gönderilmiş eski satır
  okunuyor); 2027 tarihlerinin gönderimi güvenli kılması.
  *Koşum sonucu:* S1 5/5 · S2 15/15 · S3 6/6 · S4 6/6 · S5 7/7 · **S6 6/6** → **35/35**.

- **S6 yeni süit: T4 norm varyant seçimi uçtan uca.** `enrollment_motivation`'ın norm
  uygunluğundan çıkarılması reflection ile değil, evaluator'ın kuyruğa yazdığı GERÇEK şablon
  adıyla sınandı. 6 kombinasyon: `optin=Evet` üç farklı motivasyon değeriyle (biri NULL) →
  hep `tetikleyici_t4_normal_v1_v3_yy` (norm); `Hayır`/`Fark etmez`/NULL → hep
  `..._v2_v2_yy` (nötr). Motivasyon değeri hiçbir kombinasyonda sonucu değiştirmiyor.

- **İKİ ORTAM SORUNU BULUNDU.**
  1. **Jeton bir günde öldü.** 2026-11-10'da yenilenen jeton 11 Kasım 12:00'de yine
     `Authentication Error, code 190` verdi — kısa ömürlü bir jeton kullanılıyor. System User
     token (süresiz) artık ACİL: pilot 14 hafta ve her yenilemede birikmiş kuyruk gidiyor.
  2. **Gece cron'u boşa mesaj üretiyordu.** Testlere başlarken kuyrukta 10 bekleyen M1 satırı
     bulundu, dördü zamanı gelmiş. Sebep: `ogrenci_erisim_ozeti` gerçek 2024/2 bahar
     verisinden üretiliyor, yani `son_erisim_tarihi` 2025'ten — bugüne göre yüzlerce gün, T2
     herkes için tetikleniyor. Yani 02:30 job'ı HER GECE telefonlu 10 öğrenci için mesaj
     kuyruğa atıyordu ve yalnızca jeton ölü olduğu için gitmiyorlardı. Jeton yenilenseydi
     10 mesaj birden çıkacaktı — 10 Kasım'da satır 142'de yaşananın on katı.
     *Mitigasyon:* tüm 53.431 profile `silence_until = '2027-02-22'` yazıldı (dönem
     başlangıcının bir gün öncesi). Doğrulandı: evaluator artık SIFIR satır üretiyor.
     Dönem gerçekten başladığında susturma kendiliğinden kalkar. Pilot öncesi gerçek öğrenci
     verisi geldiğinde kaldırılmalı — bu artık planın "temel durumu" (§2.8).

- **`learning_goal` → `enrollment_motivation` olarak yeniden adlandırıldı** (kullanıcı kararı).
  Alan adı anlamından sapmıştı: Soru 8 aynı gün "ders beklentisi"nden KAYIT MOTİVASYONUNA
  çevrilmişti ama kolon hâlâ "öğrenme hedefi" diyordu.
  *Niçin `personal_goal_text` DEĞİL:* kullanıcı başlangıçta formdaki (yanlış) etiketin adını
  önerdi; `_text` eki serbest metin ima ediyor, oysa alan 4 değerli bir enum. Yeni ad anket
  alanı grubunun geri kalanıyla dil olarak da tutarlı (`participation_consent`,
  `student_term`, `weekly_hours_available`, `preferred_study_time`,
  `social_comparison_optin`).
  *Niçin ŞİMDİ:* tez yöntem bölümü ve ekleri bu alan adlarına atıf verecek; "learning_goal"
  adıyla kayıt motivasyonu ölçtüğünü yazmak komisyonun görebileceği bir tutarsızlıktı. Ayrıca
  tamamen mekanik bir iş ve bekledikçe atıf birikiyor.
  *Kapsam:* `App\Enum\LearningGoal` → `App\Enum\EnrollmentMotivation` (sınıf + dosya adı);
  9 dosyada 47 atıf; `getLearningGoal`/`setLearningGoal` →
  `getEnrollmentMotivation`/`setEnrollmentMotivation`;
  `findLearningGoalAndSocialOptInFor` → `findEnrollmentMotivationAndSocialOptInFor`;
  `StudentProfileRepository`'deki ham SQL; migration `Version20261111100000` (yalnızca kolon
  ADI, tip ve değerler değişmedi). Doküman tarafı: 3 docx'te 8 yer.
  *Excel sözleşmesi DEĞİŞTİ:* `app:import-ybs-anketi` artık `enrollmentMotivation` başlıklı
  sütun bekliyor (eski: `learningGoal`). Gerçek anket verisi henüz toplanmadığı için uyumluluk
  sorunu yok, ama `roadmap-faz.md`'deki başlık listesine güncelleme notu düşüldü.
  *Geçmiş kayıtlara DOKUNULMADI:* `KARARLAR.md`'nin eski girişleri ve
  `donem-senaryo-test-plani-ogrenci-1.md`'deki 2026-10-09 koşum kaydı eski adı kullanmaya
  devam ediyor — o tarihlerde gerçekten o addı, yeniden yazmak kaydı bozardı.
  *Doğrulama:* DB kolonu + 3 kayıt korundu; `php -l` tüm `src/` temiz; `lint:container` geçti;
  runtime duman testi **225/225**; entity ↔ DB enum birebir; norm filtresi 3 kombinasyonda
  doğru (`Evet` → norm varyantı, `Hayır`/boş → nötr).

- **Formdaki yanlış alan etiketi düzeltildi (`personal_goal_text`).** Soru 8'in altındaki
  "Toplanacak veri alanı" satırı `personal_goal_text (serbest metin, opsiyonel)` diyordu.
  Böyle bir alan **hiç var olmadı**: DB'de kolon, entity'de alan, hiçbir migration'da ve
  kodda atıf yok — tek geçtiği yer bu etiketti. Formun kendi özet tablosu zaten doğru
  biçimde `learning_goal / S8` listeliyordu, yani doküman kendi içinde çelişiyordu.
  Muhtemelen Soru 8'e bir serbest metin takip sorusu düşünülmüş, soru düşmüş, etiket kalmış.
  *Karar:* serbest metin alanı EKLENMEDİ (A seçeneği). Gerekçe: M1 mesajı değeri birebir
  alıntılıyor ("hedefin «{X}» idi") — öngörülemez uzunluk/imla orada mesajı bozar, Meta
  şablon parametresinin de kısıtları var. Betimsel bir kullanımı olabilirdi (dört seçeneğin
  kapsayıcılığını sınamak) ama toplanan her alanın bir kullanımı olmalı; "belki işe yarar"
  diye alan eklemek etik başvurusunda savunulamaz.

- **YBS anketi Soru 8: "ders beklentisi" → "KAYIT MOTİVASYONU"** (kullanıcı kararı; Soru 8'in
  YERİNE geçti, yanına eklenmedi).
  *Eski soru:* "Bu dersten/eğitimden beklentiniz nedir?" — seçenekler `İyi bir not almak /
  Alanımla ilgili bilgi edinmek / Kariyerime katkı sağlamak / Zorunlu olduğu için alıyorum`.
  *Yeni soru:* "Bu programa kayıt olurken sizi en çok motive eden neydi?" — seçenekler
  `Maaşımı yükseltmek / Unvanımı değiştirmek / Kendimi gerçekleştirmek / Alanımla ilgili
  bilgi edinmek`.
  *Gerekçe 1 — cümle uyumu:* engel teşhisi akışının motivasyon dalı zaten "Kayıt olurken
  hedefin «{hedef}» idi, hâlâ geçerli mi?" diyor, yani KAYIT anına atıf yapıyor. Ders
  düzeyinde sorulmuş bir beklentiyi kayıt anına atfetmek uyumsuzdu.
  *Gerekçe 2 — taksonomi:* "Zorunlu olduğu için alıyorum" bir motivasyon değil
  motivasyonSUZluk beyanıydı, diğer üçüyle aynı eksende durmuyordu. Yeni dördü içsel–dışsal
  süreklilik üzerinde tutarlı dağılıyor (Maaş/Unvan = dışsal-araçsal; Bilgi = içsel-öğrenme;
  Kendini gerçekleştirme = içsel-özerk). Dayanaklar projede zaten var: Ryan ve Deci (2000),
  Knowles (1980); yetişkin eğitiminde Houle (1961) tipolojisiyle de örtüşüyor.
  *Biçim kuralı:* değerler MASTAR-iyelik biçiminde ("Maaşımı yükseltmek"), çünkü doğrudan
  "hedefin «{hedef}» idi" kalıbına giriyorlar — ad biçimi ("Maaş yükselme") cümleyi bozuyordu.
  Mevcut `Alanımla ilgili bilgi edinmek` değeri aynı iyelik kalıbını kullandığı için zaten
  tutarlıydı ve AYNEN korundu (anlam karşılığı var + 3 kayıt bozulmasın diye).
  *Yazım:* TDK'ya göre **unvan** (ünvan DEĞİL) — tez kılavuzu akademik yazımda TDK'yı esas
  alıyor.
  *BİR KURAL DÜŞTÜ:* yeni listede "zorunlu" karşılığı olmadığı için T4 norm uygunluk
  filtresinin `learning_goal ≠ "zorunlu"` kapısı KALDIRILDI. Norm uygunluğu artık yalnızca
  `social_comparison_optin` (Soru 7) AÇIK beyanına dayanıyor — bir çıkarımı izinle
  değiştirdiği için daha savunulabilir. Doğrulandı: `optin=Evet` → norm varyantı;
  `Hayır`/`Fark etmez`/boş → nötr varyant; `learning_goal` artık etkisiz.
  *Migration `Version20261110140000`:* karşılığı olmayan 3 eski değer NULL'a çekildi (7 satır
  — gerçek anket verisi değil, `app:import-ybs-anketi` ile yüklenmiş sentetik test verisi;
  yeni listeye eşlemek veri uydurmak olurdu), sonra kolon ALTER edildi. `Alanımla ilgili
  bilgi edinmek` kullanan 3 satır korundu.
  *Nerede:* `LearningGoal` (4 yeni case + gerekçe docblock'u); `TriggerMessageSelector`
  (norm filtresi + niçin kaldırıldığı); `StudentProfile` (`columnDefinition`);
  `ImportYbsAnketiCommand` (Excel hücrelerinin yeni seçeneklerle birebir olması uyarısı);
  `YBS_Arastirma_Kayit_Formu (2).docx` (Bölüm D başlığı, soru metni, seçenekler, özet
  tablosunun S8 satırı, düzenleme notu); `Zamanlama_Kisisellestirme_Karar_Mantigi.docx`
  (4 hücre); `Kisisellestirilmis_Mesaj_Modeli.docx` 3.4 (norm kuralı netleştirildi).
  *Doğrulama:* runtime duman testi 225/225; `php -l` tüm `src/` temiz; `lint:container`
  geçti; M1 motivasyon metni dört değerle de doğal akıyor.
  *Yedek:* `arsiv/YBS_Formu-yedek-20261110.docx`

- **ÜÇ GİZLİ VERİ KAYBI RİSKİ BULUNDU — entity'deki `columnDefinition` dizgileri kaynağından
  sapmış.** `learning_goal`'ı güncellerken `doctrine:schema:validate`'in kolonu ESKİ değerlere
  geri almak istediği görüldü; sebep entity'de enum değerlerinin ELLE yazılı olmasıydı. Bu
  kalıbın başka yerlerde de bozulduğu ortaya çıktı:
  1. **`preferred_study_time`** — entity `'Gece'` diyordu; bu değer HİÇBİR YERDE yok.
     `PreferredStudyTime` enum'u, YBS formu Soru 6 ve DB kolonu üçü de **`'Öğle'`** diyor ve
     3 kayıt bu değeri kullanıyor. `schema:update --force` kolonu 'Gece'ye çevirip o 3 kaydı
     SİLECEKTİ.
  2. **`pending_flow_step`** — entity'de `HATIRLATMA_72_SAAT_YANITI_BEKLENIYOR` EKSİKTİ.
     `FlowStep` onu 10. case olarak taşıyor, DB'de de var. `--force` o adımı düşürürdü;
     şu an 0 satır kullanıyor ama dönem içinde 72 saat hatırlatma akışında kullanılacak.
  3. **`motivation_barrier_choice`** — entity'de `hedef_degisti` FAZLAYDI. "Değişti" seçeneği
     2026-10-03'te kaldırılmıştı (`MotivasyonResponse` iki case taşıyor, DB iki değerli).
  *Niçin görünmezdi:* `columnDefinition` yalnızca şema ÜRETİMİNİ etkiliyor, okuma/yazmayı
  etkilemiyor. Yani hiçbir test patlamıyor, hiçbir mesaj bozulmuyor — hata ancak
  `doctrine:schema:update --force` çalıştırıldığı an ortaya çıkıyor ve o anda veri gidiyor.
  *Düzeltildi:* 10 enum alanının tamamı DB ile birebir doğrulandı (10/10).
  *Kalan şema diff'i gürültü:* Doctrine `columnDefinition` dizgilerini DB tipiyle
  karşılaştıramadığı için hepsini her zaman yeniden yazar; 4 Python-yönetimli tablo için de
  DROP önerir. Yani `schema:validate` bu projede HER ZAMAN "not in sync" diyecek — ama
  dizgiler artık eşleştiği için `--force` bu kolonlarda yıkıcı değil, işlemsiz.
  *Ders:* elle yazılmış enum dizgileri sessizce kaynağından sapıyor. Enum değeri değiştiren
  her kararda `StudentProfile`'ın `columnDefinition`'ı da güncellenmeli; periyodik olarak
  entity ↔ DB enum karşılaştırması çalıştırılmalı.

---

## 2026-11-10

- **`templates.docx` 3 personaya indirildi; bu sırada Bilgi-temizleme betiğinin açtığı İKİ
  GİZLİ HATA bulundu ve onarıldı.**
  *Belge:* 408 `[XX]` satırının 204'ü Bilgi'ydi ve bugünkü daraltmadan sonra ölüydü — Bölüm 0
  "üç persona" diyorken bloklar altı satır gösteriyordu. 204 satır silindi (21'i gün sayısı
  bölümünde, 183'ü genel geçişte). Kalan 204 satır **kodla birebir doğrulandı (204/204)**.
  Belge 391 paragrafa indi. Yedek: `arsiv/templates-yedek-20261110.docx`.
  *HATA 1 — `motivasyonHedefMetni()` boş `match` kaldı.* Orijinalde GRUPLANMIŞ kol vardı
  (`Persona::GencYakinlik, Persona::GencBilgi => 'belirttiğin hedef'`); betiğim satırda Bilgi
  gördüğü için Yakınlık kolunu da sildi. Sonuç: `UnhandledMatchError`. İki kola yeniden
  yazıldı.
  *HATA 2 — `sinavGunuMesaji()` artık metin döndürmüyordu.* Silinen satır
  `'metin' => $metinler[$persona?->value] ?? $metinler[Persona::YetiskinBilgi->value]` idi;
  yani fonksiyonel bir satır, metin kolu değil. Dönüş dizisinde yalnızca `'sablon'` kalmıştı
  — Sınav Günü mesajları metinsiz gidecekti. Geri dönüş personası `YetiskinYakinlik` yapılıp
  onarıldı.
  *NİÇİN LINT YAKALAMADI:* ikisi de sözdizimsel olarak GEÇERLİ. `php -l` ve `lint:container`
  temiz raporladı; boş `match` ancak çalıştırıldığında patlıyor, eksik dizi anahtarı ise hiç
  patlamıyor (sessizce kayboluyor). Dünkü doğrulamam 20 varyant + 18 akış metnini kapsıyordu,
  `motivasyonTakip` ve `sinavGunuMesaji` kapsam dışındaydı.
  *ALINAN ÖNLEM:* her public statik metodu her persona ile çağıran bir **runtime duman testi**
  yazıldı (dönüş değerinin boş olmadığını da kontrol ediyor) ve donmuş korpus ile canlı kod
  arasında **yapısal diff** çalıştırıldı — "silinen satır tek bir persona metin kolu mu, başka
  bir şey mi?" sorusunu mekanik olarak yanıtlıyor. İkinci hata bu diff ile bulundu.
  *Son durum:* duman testi **225/225, sıfır hata**; `php -l` tüm `src/` temiz;
  `lint:container` geçti; kod↔templates.json tetikleyici eşitliği 60/60.
  *Ders:* toplu metin silme işlemlerinde `php -l` YETERSİZ. Gruplanmış `match` kolları ve
  fonksiyonel satırlar aynı deseni içerebilir; silmeden sonra mutlaka runtime çağrısı ve
  orijinalle yapısal diff gerekiyor.

- **`gunSayisiGuncellendi()` metni düzeltildi — öğrenciye tutulmayan söz veriyordu.**
  Eski metin: *"Tamam, haftalık MESAJ SIKLIĞINI 3 gün olarak güncelledim"*. Oysa
  2026-10-19'dan beri haftalık tetikleyici tavanı herkes için SABİT 1
  (`MessageFrequencyPolicy::HAFTALIK_UST_SINIR`) ve öğrencinin yazdığı sayı tetikleyici
  sıklığını hiç değiştirmiyor — yalnızca Günlük Kontrol kanalının gün sayısını ve T0
  metnindeki sıklık ifadesini belirliyor.
  *Yeni metin:* "Tamam, çalışma günü sayını 3 gün olarak güncelledim 🙂 Hatırlatmalar bundan
  sonra bu sıklıkta gelecek." Fiilen değişen şeyi adıyla söylüyor ve aynı akıştaki diğer iki
  metinle (`gunlukKontrolSerbestMetin`, `sayiHakkiKullanildi` — ikisi de zaten "çalışma günü
  sayısı" diyordu) terim olarak hizalandı.
  *Maliyeti sıfır:* reaktif mesaj (24 saatlik pencere), Meta şablonu gerektirmiyor, slot
  tüketmiyor. Kusur T0 v1'de yakalanıp şablon sürümü yükseltilerek düzeltilen kusurun
  aynısıydı: karar verilmiş, kodun bir yolu kararın dışında kalmış.
  *Nerede:* `EngagementFlowMessages::gunSayisiGuncellendi()` (3 metin + gerekçe docblock'u);
  `templates.docx` Bölüm 6 (21 metin + bölüm başlığına uyarı notu).

- **KAPSAM GENİŞLETMEM GERİ ALINDI — proaktif şablon metni koddan değiştirilemez.**
  Aynı terim tutarsızlığı `gunlukHatirlatmaDuz`/`Ovgu` metinlerinde de vardı ("sıklığı
  değiştirmek istersen") ve onları da düzeltmiştim. Ama bu iki metin PROAKTİF Meta şablonu
  (`gunluk_kontrol_duz_v3_*`, `gunluk_kontrol_ovgu_v3_*`): `ScheduledMessage` kuyruğundan
  `sendTemplateMessage()` ile gidiyorlar, yani **öğrenciye giden gövde Meta'da saklanıyor,
  koddaki metin yalnızca log/`message_text` için.** Değişiklik öğrenciye yansımıyor, sadece
  bugün kurduğumuz 96/96 kod↔Meta eşitliğini bozuyordu (6 sapma ölçüldü).
  *Karar:* geri alındı, 60/60 eşitlik geri geldi. Metnin yerine kodda bir TERİM NOTU
  bırakıldı: düzeltmek için `_v4` sürümü açıp 6 yeni şablon gerekiyor; bu kanalda "sıklık"
  ifadesi YANLIŞ değil (sayı gerçekten o kanalın sıklığını belirliyor), yalnızca belirsiz —
  bu yüzden ertelendi.
  *Genel kural:* **proaktif bir mesajın metni yalnızca kodda değiştirilemez.** Şablon sürümü
  yükseltilmeli, yoksa kod bir şey sanıp Meta başka şey gönderir.

- **Meta şablon envanteri çıkarıldı ve 146 ölü şablon silindi; yerel ↔ Meta ilk kez birebir.**
  Jeton yenilenince envanter ilk kez gerçek veriyle çekildi (`var/meta_sablon_envanteri.json`,
  tam tanımlar `var/meta_tam_tanimlar.json`).
  *Başlangıç durumu:* **244 / 250 sert tavan — yalnızca 6 slot boş.** Hepsi APPROVED.
  Sınıflandırma: 90 kullanılıyor (Yakınlık), 90 Bilgi (dün üretimden çıktı), 51 eski sürüm
  (enum artık başka sürümü gösteriyor), 5 persona öncesi eski şablon, 5 Meta örneği.
  *Silinen 146:* 90 Bilgi + 51 eski sürüm + 5 persona öncesi. Eski sürümler arasında
  `gunluk_kontrol_duz_v2` (enum `_v3`), `gunluk_kontrol_ovgu_v2` (`_v3`),
  `hatirlatma_72_saat_v2` (`hatirlatma_72_saat_aksiyon_v1`), `tanitim_t0_v1` (`_v2`),
  `tetikleyici_t2_sinav_oncesi_v1/v2/v4_v2` (`_v3`), `tetikleyici_t3_normal_v1_v2` (`_v3`),
  `tetikleyici_t3_sinav_oncesi_v3_v2` (`_v3`) vardı.
  *Korunan 101:* canlı `templates.json`'daki 96 + Meta'nın kendi örnekleri 5
  (`hello_world`, `jaspers_market_*` — bağlantı testinde işe yarıyor).
  *Güvenlik:* silme listesi dört kontrolle kuruldu (canlı JSON'da olan, enum'un Yakınlık
  tarafında kullandığı, yeni T0 v2 ve sınıflandırılamayan hiçbir şablon listeye girmedi);
  146 şablonun TAM TANIMI önce arşivlendi →
  `arsiv/metin_korpusu_6persona/meta_silinen_sablonlar.json`.
  *Sonuç:* **247 → 101, boşluk 3 → 149.** Doğrulama: silinmesi gereken 146'dan Meta'da
  kalan 0; canlı 96 kaydın 96'sı Meta'da; canlıda olup Meta'da olmayan 0. Son ek dağılımı
  tam simetrik (gy 32 · yy 32 · iy 32 = 32 nokta × 3 persona).
  *Not:* silinen adlar Meta'da **4 hafta** yeniden kullanılamaz. Hiçbirine dönmek
  istenmiyor; ama bu `tanitim_t0_v1`'i de kapsadığı için T0 kanalının v2 onaylanana kadar
  geri dönüş seçeneği YOK.
  *Komut, otomatik mod sınıflandırıcısı tarafından engellendiği için kullanıcı tarafından
  çalıştırıldı* (146 kalıcı dış silme).

- **AÇIK SORU KAPANDI: `tanitim_t0_v2` Meta'da hiç oluşturulmamıştı.** Envanterde yalnızca
  `tanitim_t0_v1_*` (6 persona, APPROVED) vardı. Yani 2026-11-04'teki ~7,5 saatlik geçerli
  jeton penceresinde şablonlar gönderilmemiş — ve `app:send-tanitim` o tarihten beri
  çalışmaz durumdaydı (kod `_v2` istiyor, Meta'da yok). Dün "doğrulanamadı" denen sorunun
  cevabı: hiç gönderilmemiş.
  *Yapılan:* `tanitim_t0_v2_{gy,yy,iy}` oluşturuldu (3 persona — enum artık 3 case).
  Durum **PENDING**; onay gelene kadar T0 gönderimi Meta tarafından reddedilir.
  *İkinci bulgu:* enum'un beklediği 60 Yakınlık şablonundan 57'si Meta'da yok ve bu DOĞRU —
  hepsi reaktif (17 M1 + 2 T1 kapanışı), 24 saat penceresinde serbest metin gidiyor.
  Gerçekten eksik olan yalnızca 3 T0 şablonuydu; onlar da oluşturuldu. Artık şablon
  gerektiren eksik yok.

- **Persona 6 case'ten 3'e indirildi; Bilgi korpusu donduruldu** (kullanıcı kararı,
  "B seçeneği"). Kullanıcının tespiti: register bir kişiselleştirme ekseni olmaktan çıktıysa
  persona sayısı kademe sayısı kadar olmalı. Doğru — 6'lı yapı cinsiyetin eksen olduğu
  dönemden kalmıştı.
  *Niçin metinler SİLİNMEDİ, DONDURULDU (akademik gerekçe):*
  `Kisisellestirilmis_Mesaj_Modeli.docx` Bölüm 2.5'teki beş bulgunun **üçü** Yakınlık/Bilgi
  KARŞILAŞTIRMASINA dayanıyor (register işaretlerinin ayrışması, Genç/Bilgi davetkâr-kapanış
  anomalisi, uzunluk/tereddüt farkı). Bu bulgular Bölüm 2.2'nin temel iddiasını destekliyor:
  ev üslubu, nezaket kuramının **iki eşdeğer geçerli** register'ı arasından bilinçli olarak
  seçildi (Brown ve Levinson, 1987). Karşılaştırma korpusu olmasa "seçim" iddiası dayanaksız
  kalırdı. `metin_kodlama.py` metinleri doğrudan PHP kaynağından ayrıştırdığı için silme,
  tezden üç bulgu düşürürdü.
  *Adımlar:* (1) korpus donduruldu → `arsiv/metin_korpusu_6persona/` (iki PHP dosyasının
  `.php.txt` kopyası + README + çıkarılan 96 şablon JSON'u); `metin_kodlama.py`'nin
  `KAYNAK_DOSYALAR`'ı oraya yönlendirildi. **Doğrulama kapısı: 314 metin, 156 Yakınlık /
  158 Bilgi — değişmedi;** TABLO A/B/C/D dördü de üretiliyor. (2) Kuyruktaki 5 bekleyen
  Bilgi personalı satır silindi (gönderilmiş 12 satır korundu). (3) Enum 3 case'e indirildi —
  **GY/YY/IY DEĞERLERİ korundu**, bu yüzden şablon adları, `scheduled_message.persona`
  sütunu ve `metinVaryantlari` anahtarları hiç etkilenmedi. (4) 160 ölü dal kaldırıldı
  (`EngagementFlowMessages` 99, `TriggerMessageCatalog` 61). (5) `templates.json`
  192 → 96 kayıt. (6) Beş doküman güncellendi.
  *Risk neden düşüktü:* kodda hiç `Persona::from()`/`tryFrom()` çağrısı yok ve
  `ScheduledMessage::$persona` alanı `?string` olarak eşlenmiş — eski `YB`/`GB` satırları
  enum'a hidratlanmıyor, case silmek geçmiş veriyi kırmıyor.
  *Doğrulama:* `php -l` tüm `src/` temiz, `lint:container` geçti; 20 tetikleyici varyantı ×
  3 persona = **60 metin, templates.json ile 60/60 birebir**; M1 açılışı 9/9, örnek akış
  metinleri 18/18.

- **BEDAVA KAZANÇ — canlı bir kusur zorunlu olarak düzeltildi.**
  `OutboundController::DEFAULT_PERSONA` = `Persona::YetiskinBilgi` idi: öğrenci telefon
  numarasından eşlenemediğinde **hiç gönderilmemesi gereken Bilgi register'ına** düşülüyordu
  (2026-11-03 ev üslubu kararının dışına çıkan bir yol). Enum 3'e indirilince derleme hatası
  olarak ortaya çıktı ve `YetiskinYakinlik` yapıldı. Bu kusur, dün bulunan
  `gunSayisiGuncellendi` kusuruyla aynı sınıfta — karar verildi ama kodun bir yolu kararın
  dışında kaldı.

- **Meta jetonu yenilendi — ve kuyrukta beklemiş mesaj GERÇEKTEN GİTTİ.**
  Jeton 12:39'da güncellendi; 15 dakikalık dispatcher 12:45:01'de satır 142'yi gönderdi
  (`tetikleyici_t2_normal_v2_v3_yy` → 905455743041, wamid döndü). Mesaj 5 gün gecikmişti
  (`target_at` 2026-11-05). Park komutum 12:46'da, yani bir dakika geç kaldı.
  *Yan etkiler:* `sent_message_log` id=32 oluştu (T2 varyant 2); öğrenci 2572'nin profili
  `pending_flow_step = TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR`, haftalık sayaç 1/1 —
  yani bu hafta 2572'ye başka tetikleyici mesajı gitmeyecek ve senaryo testleri için
  profil kirli durumda.
  *Ders:* jeton yenilemeden ÖNCE kuyruk temizlenmeli. `crond` konteynerde çalıştığı için
  jeton geçerli hâle geldiği anda birikmiş ne varsa gider.
  *Açık:* jeton muhtemelen 60 günlük kullanıcı jetonu; pilot 14 hafta sürecek. Kalıcı çözüm
  System User token (süresiz). Ayrıca jeton bitişini haber veren bir kontrol yok — bu kez
  5 gün boyunca aynı hata loglandı ve kimse görmedi.

---

## 2026-11-09

- **`Tez.docx` oluşturuldu — `tez-yazim-kilavuzu.pdf`'e göre biçimlendirilmiş iskelet.**
  Kılavuz Anadolu Üniversitesi Lisansüstü Eğitim Enstitüsü'nün 35 sayfalık belgesi; APA-7
  ve TDK Yazım Kılavuzu esas alıyor.
  *Uygulanan biçim kuralları:* A4; üst 3 / alt 2,5 / sol 3,5 / sağ 2,5 cm; Times New Roman
  12 punto; 1,5 satır aralığı; iki yana yaslı; paragraf öncesi/sonrası 6 nk; beş düzeyli
  başlık sistemi (1: kalın+TAMAMI BÜYÜK, 2: kalın+Her Sözcük, 3: kalın+ilk sözcük,
  4: kalın+italik, 5: italik); sayfa numarası altta ortada TNR 11 punto; tablolar 10 punto
  tek aralık.
  *Sayfa numaralandırma 4 Word bölümüyle kuruldu:* ön kısım `lowerRoman` ama Başlık ve Jüri
  sayfalarında numara GÖRÜNMEZ (kılavuz 1.5: i ve ii sayılır, yazılmaz) → Özet'ten itibaren
  görünür `iii` → ana metin `decimal` 1'den → Ekler/Öz Geçmiş numarasız.
  *Yapı:* BİÇİM-1 seçildi (Giriş / Alan Yazın / Yöntem / Bulgular / Sonuç-Tartışma-Öneriler)
  — mevcut `Degerlendirme_Tasarimi.docx` zaten bu şemaya göre yazılmış (Bölüm 10 "tez
  yöntem bölümü için hazır metin", Bölüm 11 "sınırlılıklar"). Ön kısmın 13 sayfası
  kılavuzdaki sırayla kuruldu.
  *İçerik:* metin yazılmadı; her başlığın altına o bölümü besleyen mevcut dokümanın adı ve
  bölüm numarası italik not olarak düşüldü (ör. 1.5 Sınırlılıklar → Degerlendirme_Tasarimi
  Bölüm 11; 3.4 Veri Analizi → Bölüm 5). Bulgular bölümüne "her sayı python/ altındaki bir
  betikten üretilmiş numaralı tabloya dayanmalı" notu konuldu.
  *Üretken Yapay Zekâ Kullanım Beyanı (kılavuz 2.2.8, Şablon 1) taslak olarak dolduruldu* —
  kılavuz bunu ZORUNLU tutuyor: kullanılan program ve yararlanılan destekler belirtilmeli.
  Dört kalem yazıldı (yazılım geliştirme, analiz betikleri, doküman tutarlılık denetimi,
  metin düzenleme) ve "yararlanılmayan alanlar" satırı kullanıcının gözden geçirmesi için
  işaretlendi.
  *Ayrıca kılavuzdan çıkan bir ZORUNLULUK kaydedildi:* çalışma insan katılımcı içerdiği için
  "Etik Kurul Onay" belgesi EK olarak verilmek zorunda (kılavuz 2.2.7 / EK-7c).
  *Yeniden üretilebilir:* `python/tez_iskeleti_olustur.py` (kılavuz kuralları ve kılavuzdaki
  yerleri docstring'te kayıtlı). DİKKAT: betik Tez.docx'i sıfırdan yazar, içerik
  girildikten sonra yalnızca biçim referansı olarak kullanılmalı.
  *Bulunan tuzak:* Python'ın `upper()` fonksiyonu Türkçe i → İ dönüşümü yapmıyor; birinci
  düzey başlıklar "GIRIŞ" ve "ÖNERILER" olarak üretildi. `tr_buyut()` yardımcısı eklendi.

- **`Mesaj_Senaryolari_Akademik.docx` kaldırıldı, `templates.docx` koda göre hizalandı**
  (kullanıcı kararı — benim önerimin TERSİ; ben Senaryolar'ı tutup templates'i devretmeyi
  önermiştim). Senaryolar `arsiv/`'e taşındı, silinmedi.
  *Yapılan:* Koddaki TÜM mesaj metinleri çıkarıldı (`var/tum_mesaj_metinleri.json`,
  `var/ek_metinler.json`) — kaynaklar: `TriggerMessageCatalog` (20 tetikleyici varyantı +
  Sınav Günü), `EngagementFlowMessages` (27 akış metni + 5 motivasyon + 7 gün sayısı onayı),
  `templates.json` (T0 v2). 6 persona × 67 blok.
  *Eşleştirme:* Belgedeki 60 blok (hepsi tam 6 satır) dizi benzerliğiyle kod bloklarına
  eşlendi. **45 blok zaten kodla birebir aynıydı**; 15 blokta 86 metin güncellendi; kodda
  olup belgede bulunmayan 8 blok BÖLÜM 7 olarak eklendi (hepsi reaktif, şablon gerektirmez).
  *Güncellenen bloklar:* T0 (v1→v2), T1 "Şimdi başla" kapanışı (e-kampüs linki), kapanisK4
  (YY/İY), t2SinavOncesi #1, t3SinavOncesi #3, gunlukHatirlatmaDuz/Ovgu (buton kararı),
  gunlukMesajSiniriKapanis, 7 adet gün sayısı onayı.
  *BÖLÜM 0 yeniden yazıldı:* "2) İletişim tarzı ekseni — Tannen (1990) Genderlect" →
  "2) Register ekseni — Brown ve Levinson (1987)"; "Cinsiyet = K → Yakınlık / E → Bilgi"
  satırları kaldırıldı; "3) Altı persona" paragrafı kendi içinde çelişiyordu (hem "cinsiyet
  alanından türetilir" hem "cinsiyet hesaba girmez") — düzeltildi. Kaldırılan dayanak
  silinmedi, tarihli kayıt paragrafı olarak bırakıldı. Belge sonundaki "Tannen eşlemesi tez
  metninde sınırlılık olarak belirtilmeli" maddesi de güncellendi (artık sınırlılık değil,
  kaldırılmış tasarım).
  *Doğrulama:* belgedeki 408 `[XX]` satırının **408'i** kodla birebir eşleşiyor. (İlk
  doğrulamam 30 sapma bildirdi; sebep kendi kusurumdu — belge `{ad}` ve `Ahmet` biçimlerini
  karışık kullanıyor, ben yalnızca kod tarafını normalize etmiştim.)
  *Yedek:* `arsiv/templates-yedek-20261109.docx`

- **CANLI KUSUR İŞARETLENDİ (düzeltilmedi): `gunSayisiGuncellendi()` öğrenciye tutulmayan söz
  veriyor.** Öğrenci "3" yazdığında sistem *"haftalık mesaj sıklığını 3 gün olarak
  güncelledim"* diyor. Ama 2026-10-19'dan beri haftalık tetikleyici tavanı herkes için SABİT
  1'dir (`MessageFrequencyPolicy::HAFTALIK_UST_SINIR`) ve bu sayı yalnızca Günlük Kontrol
  kanalının gün sayısını belirler. Metot adı doğru ("gün sayısı"), metni yanlış ("mesaj
  sıklığı"). **T0 v1'de yakalanıp şablon sürümü yükseltilerek düzeltilen kusurun birebir
  aynısı** — 6 personada da var.
  *Niçin düzeltilmedi:* kullanıcı talimatı "templates.docx koda göre düzenlenmeli" idi;
  metinler koddaki HÂLİYLE yazıldı (belge gerçeği yansıtsın diye) ve belgenin başına kusur
  notu eklendi. Düzeltme `EngagementFlowMessages::gunSayisiGuncellendi()` içinde yapılmalı,
  sonra belgenin Bölüm 6'sına yansıtılmalı. Önerilen ifade: "mesaj sıklığı" yerine
  "çalışma günü sayısı". Reaktif mesaj olduğu için şablon onayı gerekmez.

- **Dokümanlar arası tutarlılık denetimi: 4 dosya birbiriyle çelişiyordu, 2'si düzeltildi.**
  Önceki taramalar her dokümanı KODA karşı kontrol ediyordu; bu kez aynı olgunun farklı
  dosyalarda ne dediği yan yana konuldu (T2 eşiği, persona dayanağı, T3/T4 kuralı, haftalık
  sıklık, T0 sürümü).
  *Çelişen dosyalar:* `templates.docx`, `Mesaj_Senaryolari_Akademik.docx`,
  `Mesaj_Gonderim_Sistemi_Bilgilendirme.docx`, `Mesaj_Gonderim_Sureci_Teknik_Detay.docx`.
  Hepsi aynı iki konuda: **cinsiyet-ton eşlemesi** (2026-11-03'te kaldırıldı) ve
  **mesaj sıklığı güncelleme özelliği** (2026-10-19'da kaldırıldı).
  *Tutarlı çıkanlar:* T3 kuralı (bahseden 5 dokümanın tamamı "iki ardışık" diyor), T4 ön
  koşulu, haftalık tavan. `YBS_Arastirma_Kayit_Formu` temiz.
  *Yanlış alarmlar ayıklandı:* `Teknik_Detay`'daki "12 gün" tarihsel notun içinde (doğru);
  `templates`/`Senaryolar`'daki "5 gün" T2 değil mesaj sıklığı değeri; `Genel_Bakis` ve
  `Teknik_Detay` p24'teki "cinsiyet" zamanlama modeli bağlamında (persona ile ilgisiz);
  `YBS form`/`templates`'taki "ön koşul" WhatsApp katılım koşulu.

- **`Mesaj_Gonderim_Sureci_Teknik_Detay.docx` §9.2 yeniden yazıldı.** Bölüm register'ı
  CİNSİYETE bağlıyor ve dayanak olarak Tannen (1990) Genderlect kuramını gösteriyordu.
  Yerine nezaket kuramı (Brown ve Levinson, 1987) ve sabit ev üslubu (Yakınlık) çerçevesi
  yazıldı — model dokümanı Bölüm 2.2 ile aynı dil. Başlık "9.2. İletişim tarzı ekseni" →
  "9.2. Register ekseni (sabit ev üslubu — kişiselleştirme ekseni DEĞİL)". §9 girişindeki
  "6 persona iki bağımsız kurama dayanıyor" ifadesi de düzeltildi (iki eksen artık FARKLI
  statüde: yaş değişken, register sabit). Kaldırılan dayanağın kaydı için ayrı bir paragraf
  eklendi — silmek yerine tarihlendirildi.
  *Bağımlı düzeltme:* p68 (§5.6) Genderlect'i yürürlükteki çerçeve olarak anıyordu; §9.2
  düzeltilince dosya kendi kendisiyle çelişti, atıf Brown ve Levinson'a çevrildi. **Bu
  dosyada daha önce (aynı gün) p77 ve p95 düzeltilmişti — p68 ve p87 anahtar kelime
  taramasında görülüp rapor edilmiş ama DÜZELTİLMEMİŞTİ.**
  *Yedek:* `arsiv/Teknik_Detay-yedek-20261109.docx`

- **`Mesaj_Gonderim_Sistemi_Bilgilendirme.docx` tetikleyici eşik tablosu düzeltildi.** Üç
  satırı da bayattı: T2 "Normal/Sınav Günü fazında 5 gün, Sınav Öncesi fazda 12 güne gevşer"
  (ikisi de 7, gevşetme yok); T3 "bu_hafta < gecen_hafta × 0,5" (tek yarılanma — eski kural);
  T4 "kümülatif < medyan × 0,7" (ön koşul eksik). Kullanıcı yalnızca T2 satırını istemişti;
  komşu iki hücreyi yanlış bırakmak tabloyu kendi içinde tutarsız yapacağı için üçü birlikte
  düzeltildi.
  *Yedek:* `arsiv/Bilgilendirme-yedek-20261109.docx`
  *HÂLÂ AÇIK (aynı dosyada):* p23 persona'yı "yaş grubu ile **cinsiyete** bağlı 6 persona"
  diye tanımlıyor; p60 T0'ın tutulmayan "haftada en fazla 1" sözünü ve kaldırılmış sıklık
  üst sınırı mantığını anlatıyor. İkisi de eşik tablosundan ayrı konu olduğu için
  dokunulmadı.

- **`Donem_Mesaj_Takvimi_ve_Sablonlari.docx` ve `Zamanlama_Kisisellestirme_Karar_Mantigi.docx`
  koda uyduruldu (6 düzeltme).** Faz takvimi denetlendi ve `term_phases` ile BİREBİR doğru
  çıktı; sorunlar başka yerlerdeydi.
  *Takvim dosyası:*
  1. **Dosya kendi kendisiyle çelişiyordu:** T3 bölümünün not kutusu "T2 eşiği gevşetilir"
     diyordu, T2 bölümünün notu ise "Normal ve Sınav Öncesi aynı (7 gün)". İkincisi doğru
     (2026-10-22); ilki düzeltildi.
  2. **T1 açıklaması TERSTİ:** "T1 yalnızca kayıttan sonraki ilk 7 gün içinde çalışır."
     Kod tam tersi: dönem başından ≥7 gün geçmiş VE hiç erişim yoksa tetikleniyor, yani
     hiç başlamamış öğrenci 8. haftada da T1 alabilir. Tekrarı sınırlayan şey eşik değil
     haftalık tavan (1) + 72 saat yanıtsızlık kuralı. Yeniden yazıldı.
  3. "persona (6 ton)" → enum 6 taşır ama üretimde 3 (2026-11-03).
  4. Yanlış çapraz atıf: kalibrasyon notu "Karar Mantığı Bölüm 11"e işaret ediyordu,
     doğrusu Bölüm 10.
  5. **Kapsam notu eklendi:** belge T1–T4 + Sınav Günü'nü kapsıyor ama T0 tanıtım mesajı ve
     Günlük Kontrol kanalı hiç yoktu; ikisinin de tavan dışı çalıştığı ve nereden izleneceği
     yazıldı.
  *Karar Mantığı dosyası:*
  6. **Profil alanları tablosu:** `mesaj_sıklığı — "Güncel sıklık tercihi"` satırı duruyordu;
     o tercih 2026-10-19'da kaldırıldı ve haftalık tavan sabit 1 oldu. Satır
     `weekly_hours_available` olarak düzeltildi, alanın bugünkü rolü (Günlük Kontrol gün
     sayısı + T0 metnindeki sıklık ifadesi) yazıldı. Gözlem penceresi iki faz için
     listelenmişti, şemada ÜÇ var — `ara_sinav_oncesi` adı düzeltildi, `final_oncesi`
     satırı eklendi.

- **Bölüm 11 (T2 eşiğinin beyana göre kişiselleştirilmesi) "ÖNERİ — UYGULANMADI" olarak
  işaretlendi.** Bölüm `T2_esigi(N,faz) = max(T2_BASE, round(1,5 × ceil(7/N)))` formülünü
  yürürlükteymiş gibi anlatıyordu; kodda T2 eşiği **koşulsuz 7 gün** ve `tolerans_tur`,
  `bir_tur`, `T2_BASE` adlı hiçbir değişken kaynak kodda geçmiyor.
  *Niçin uygulamak yerine işaretlendi (kullanıcı: "kod ile çelişiyorsa düzelt"):* (1) 2026-10-19
  kararı `weekly_hours_available`'ı tetikleyici davranışından ayırdı — eşiği aynı alana geri
  bağlamak o kararla ters yönde olurdu; (2) T2 eşiği 2026-11-06'da ölçülmüş işletim noktası
  olarak gerekçelendirildi, kişiselleştirme o gerekçeyi geçersiz kılardı; (3) model dokümanı
  Bölüm 9 bu fikri açıkça "kapsam dışı, doğal iyileştirme yönü" diye kaydediyor.
  *Silinmedi* — gerekçe kaydı değerli; başına DURUM, "Niçin uygulanmadı" ve "Uygulanmamasının
  bedeli" blokları eklendi. **Bedeli:** "haftada 1 gün" beyan eden öğrenci (N=1) kendi 7
  günlük döngüsünü tamamlamadan T2 alabiliyor; öneri uygulanırsa eşiği 11 gün olurdu. N≥2'de
  taban baskın olduğu için hiçbir fark olmayacaktı — yani etki tek bir beyan değeriyle
  sınırlı.

- **Takvim dosyası §3 (Tetikleyici Mesaj Şablonları) baştan yazıldı** (kullanıcı kararı:
  "s3 baştan yaz"). Eski §3 bütünüyle geçersiz kalmış bir metin nesliydi ve varyant
  sayıları da kodla uyuşmuyordu (T3 Sınav Öncesi 4 vs 3, T4 Normal 3 vs 2, T4 Sınav Öncesi
  4 vs 2).
  *Nasıl üretildi:* 7 set `TriggerMessageCatalog`'dan çekildi (20 varyant,
  `var/tetikleyici_metinleri.json`) ve 7 tablo programatik olarak yeniden yazıldı.
  *Önemli tasarım kararı:* ilk refleks nötr taban metnini (`$metin`) yazmaktı, ama o metin
  **YB personasının** metni ve YB 2026-11-03'ten beri HİÇ GÖNDERİLMİYOR — gönderilmeyen
  metni referans dokümana yazmak yeni bir hata olurdu. Bunun yerine her varyant için
  üretimdeki ÜÇ persona (GY/YY/İY) ayrı satır olarak yazıldı: 20 varyant × 3 = 60 metin.
  *Ek olarak yazılanlar:* varyant başına Meta TABAN şablon adı (gerçek ad = taban + persona
  son eki, örn. `..._v1_v3` → `..._v1_v3_yy`); `_vN` ekinin varyant numarası DEĞİL şablon
  SÜRÜMÜ olduğu; `{sınav}` parametresi gerektiren 4 varyant ve norm içerikli 1 varyant
  işaretlendi.
  *Yan düzeltmeler:* "Kullanım Kuralı"ndaki "her tetikleyici için 3 / sınav öncesi 4"
  kuralı yanlıştı — sayı sete göre değişiyor, gerçek liste yazıldı ve T1'in sınav öncesi
  seti olmadığı belirtildi. T1 başlığı "İlk hafta hiç erişim yok" → "Hiç başlamamış (dönem
  başından 7 gün geçti, erişim yok)". Alan listesi düzeltildi: metinlerde yalnızca `{ad}`
  (60 kez) ve `{sınav}` (12 kez) geçiyor; `{ders}`, `{başlangıç materyali}`,
  `{materyal A/B}` hiçbir metinde YOK. "Varyant seçimi uygulama katmanında karara
  bağlanmalıdır" maddesi kapandı — `TriggerMessageSelector` rotasyon yapıyor, varsayılan
  strateji sıralı ve rotasyon yalnızca gerçekten gönderildiğinde ilerliyor.
  *Yedek:* `arsiv/Donem_Mesaj_Takvimi-yedek-20261109.docx`

- **`Degerlendirme_Tasarimi.docx` kaldırılmış tasarımların kalıntılarından temizlendi.**
  Dosya "son hali mi?" sorusu üzerine denetlendi; mikro-randomizasyon (2026-11-03'te
  kaldırıldı) ve bekleme listesi/stepped wedge (kullanıcı "sil" dedi) izleri altı yerde
  duruyordu.
  *Yapılanlar:*
  1. **Ek A'dan** bayat madde silindi: "Mikro-randomizasyon için güç hesabı ayrıdır ve Liao
     ve ark. (2016) … katılımcı sayısı belirgin biçimde düşüktür." Ek A'nın geri kalanı
     (DiD güç hesabı, r'yi hesaplama uyarısı, d=0,30 vs 0,50) güncel, korundu.
  2. **Bölüm 3.1'deki çerçeve düzeltildi:** "Randomizasyon … opsiyonel bir güçlendirme
     olarak tanımlanmıştır" → "hiçbir düzeyde uygulanmamaktadır — ne kol ne de bileşen
     düzeyinde". Eski ifade kararlar tablosunun 'Uygulanmayacak' kaydıyla çelişiyordu ve
     "yani hâlâ bir ihtimal mi?" sorusunu açık bırakıyordu.
  3. **Kaynakçadan 4 askıda kaynak çıkarıldı** — gövdede (tablolar dahil) hiç anılmıyorlardı:
     Boruvka (2018), Klasnja (2015), Liao (2016) mikro-randomizasyon kaynakları;
     Hussey & Hughes (2007) stepped wedge (= bekleme listesi) kaynağı. Liao yalnızca
     silinen Ek A maddesinde anılıyordu.
  4. **Kararlar tablosu düzeltildi:** No 2 (randomizasyonda tabakalama değişkenleri) ve
     No 12 (rastgele sayı tohumu) "✅ Gerekmiyor — randomizasyon uygulanmıyor" olarak
     kapatıldı — No 3 gibi silinmeyip tarihsel kayıt olarak bırakıldı. No 1 ile No 14 aynı
     kararı (etki büyüklüğü / güç varsayımları) iki kez soruyordu, No 1'de birleştirildi.
  5. **Numaralandırma onarıldı:** tablo 16'dan 18'e atlıyordu (No 17 yoktu — muhtemelen
     silinen bekleme listesi kararının yeri). 20 satır → 19, 1'den 19'a kesintisiz.
     Metin içi 9 `[KARAR n]` atıfı da güncellendi (15→14, 16→15, 18→16, 20→18, 14→1);
     hepsinin tabloda karşılığı olduğu doğrulandı. Dosya dışından atıf olmadığı
     (diğer docx'ler + .md dosyaları tarandı) önceden teyit edildi.
  *Yedek:* `arsiv/Degerlendirme_Tasarimi-yedek-20261109.docx`
  *Kullanıcıya bırakılan:* Nahum-Shani (2018, JITAI) ve Venkatesh (2003, UTAUT) de gövdede
  anılmıyor ama kaldırılmış bir tasarımın kalıntısı DEĞİL — ya atıf verilmeli ya
  çıkarılmalı; bu bir içerik kararı olduğu için dokunulmadı.

- **Hitap kademesi farklılaşması ölçüldü ve Bölüm 2.5'e işlendi.** Register 2026-11-03'te
  sabit ev üslubuna (Yakınlık) dönüştüğü için, metinleri fiilen farklılaştıran tek değişken
  hitap kademesi kaldı — ama dokümanda ölçülen yalnızca register işaretleriydi. Yani
  *değişmeyen* şey ölçülüyor, *değişen* şey ölçülmüyordu.
  *Ölçüm:* `python/metin_kodlama.py` betiğine **TABLO D** eklendi (yeniden üretilebilir).
  52 blokta üretimdeki üç persona ikili karşılaştırıldı:

      çift                 farklı     benzerlik   yalnız hitap   içerik farkı
      Genç–Yetişkin        52/52      0,74        2              50
      Yetişkin–İleri Yaş   27/52      0,94        0              27
      Genç–İleri Yaş       52/52      0,70        2              50

  "Yalnız hitap" = ikinci tekil biçimler ikinci çoğula indirgendiğinde kapanan fark sayısı.
  Genç–Yetişkin farkının 50/52'si zamirin ÖTESİNDE (açılış sözcüğü, emoji, normalleştirme
  cümlesi, soru kalıbı) — yani cinsiyet ekseni kaldırılınca ayrım yüzeysel bir sen/siz
  değişimine inmedi.
  *İleri Yaş sınırlılığı yazıldı:* kademe noktaların yalnızca %51,9'unda ayrışıyor ve
  benzerlik 0,94. Ayrıştığı 27 noktada belirteç özerklik vurgusu (İY'de 17/27, Y'de 3/27),
  bu yüzden kademe korunuyor; ama ayrım gücünün Genç–Yetişkin'den zayıf olduğu artık
  sınırlılık olarak raporlanıyor.
  *Nerede:* `Kisisellestirilmis_Mesaj_Modeli.docx` Bölüm 2.5 (bulgu 3 ve 4 yeniden yazıldı,
  ölçüm tablosu + iki paragraf eklendi); `python/metin_kodlama.py` (TABLO D,
  `_hitabi_indirge()`).

- **Terminoloji hizalandı: "ton kişiselleştirmesi" ifadesi kullanılmıyor.** Her iki doküman
  tonu bilinçli olarak *kişiselleştirme ekseni değil* diye konumlandırıyor
  (`Degerlendirme_Tasarimi.docx` p165/p168: ton bir yazım standardı, hitap kademesi ise
  Türkçenin nezaket normu; model dokümanının eksen tablosunda girdi türü "Dil normu").
  *Gerekçe:* bu ihtiyatlı çerçeve, ölçülmemiş bir ton etkisi iddia etmemek için kurulmuş —
  ton hakkındaki iddia manipülasyon geçerliliğiyle sınırlı. Bölüm 2.5'e ilk yazdığım metin
  "tek ton kişiselleştirmesi ekseni" diyerek bu çerçeveyi bozuyordu ve iki doküman arasında
  çelişki üretiyordu; düzeltildi. Bölüm 2.6'daki "Ton kişiselleştirmesi seçenek kümesini
  daraltırsa" ifadesi de "Hitap kademesi …" olarak hizalandı.
  *Kural:* ton/hitap kademesi bir ETKİ iddiası taşımaz; ölçümü yalnızca tasarımın metinlerde
  uygulandığını gösterir.

---

## 2026-11-07

- **T4'e kohort referansı ön koşulu eklendi; kontrol noktaları [4, 8, 12] DEĞİŞMEDİ.**
  Artık kontrol noktasında olmak yetmiyor: `kohortMedyanı × 0,70 > 1` de olmalı — yani T4
  eşiği en az bir erişimi olan bir öğrenciyi yakalayabilmeli.
  *Gerekçe (türetilmiş, veriye uydurulmuş değil):* Eşik 1'in altına inerse T4'ün yakaladığı
  küme yalnızca "hiç erişimi olmayan" öğrencilerden oluşur — onlar zaten **T1'in kümesi** ve
  T1 öncelik sırasında üstte. O durumda T4 ayrı bir tetikleyici olmaktan çıkıp T1'in alt
  kümesine dönüşüyor. Ön koşul bu taksonomik ayrımdan çıkıyor.
  *Geçerlilik gerekçesi:* T4 metinleri kohort karşılaştırması içeriyor ("diğer öğrencilere
  kıyasla daha az etkileşimde olduğunuz fark edildi"). Medyan öğrencinin de 0 erişimi varken
  bu cümle **olgusal olarak yanlış** — kohort henüz başlamamış. Ön koşul yanlış bir
  karşılaştırma iddiasını engelliyor.
  *Niçin hafta oynatılmadı:* 4. haftanın hiç tetiklenmediği görülünce önce "4'ü 6 yap"
  önerildi; **ölçüm bunu çürüttü.** Resmî ders başlangıcına göre (kodun kullandığı
  referans) 6. haftada kohort medyanı HÂLÂ 0:

      hafta           |  4  |  6  |  8  | 12
      resmî başlangıç |  0  |  0  |  1  | 19
      canlı ders başı |  0  |  3  | 18  | 31

  Ayrıca tek dönemin takvimine uydurulmuş bir hafta sayısı savunulamazdı; [4, 8, 12] ise bir
  ilke (14 haftalık dönemde 4 hafta arayla üç eşit nokta). Kusur haftalarda değil, beyan
  edilmemiş ön koşuldaydı — düzeltme oraya yapıldı. Kod zaten örtük olarak böyle davranıyordu
  (medyan 0 ise koşul hiç doğru olmuyordu); sessiz davranış beyan edilmiş kurala çevrildi.
  *Niçin böyle bir popülasyon:* ilk erişim çift modlu ve takvim olaylarına kilitli —
  %23,2'si canlı derslerin başladığı 4. haftada, %25,0'ı ara sınav haftası olan 10. haftada.
  Kümülatif bir kohort medyanı ara sınav sıçramasından önce ayırt edici değil.
  *Bedeli / sınırlılık:* Referans veride ön koşul **yalnızca 12. haftada** sağlanıyordu. T4,
  dört tetikleyici arasında ampirik olarak en zayıf olanı; bu bir sınırlılık olarak
  raporlanıyor. Haftalar 1-7 arasını T1/T2/T3 karşılıyor.
  *Nerede:* `DailyTriggerEvaluator::T4_MIN_ANLAMLI_ESIK` (+ sınıf docblock'u, match koşulu);
  `EngagementTrigger::T4` yorumu; `Kisisellestirilmis_Mesaj_Modeli.docx` Bölüm 9.
  *Doğrulama:* 5 senaryo gerçek evaluator üzerinden geçti — medyan 0 (eşik 0,00) → yok;
  medyan 1 (eşik 0,70, yalnızca sıfırı yakalar = T1 kümesi) → yok; medyan 2 (eşik 1,40,
  1 erişimli öğrenciyi yakalar, T1'den ayrı) → T4; medyan 20 / hedef 5 → T4; medyan 20 /
  hedef 18 → yok.

- **`EngagementTrigger` enum yorumları güncellendi.** T2'nin yorumu "5-7 gün" diyordu (iki
  sabit de 7), T3'ün yorumu tek yarılanmayı anlatıyordu. İkisi de koda uyduruldu.

---

## 2026-11-06

- **T3 artık İKİ ARDIŞIK haftalık yarılanma istiyor** (`buHafta < gecenHafta/2` **VE**
  `gecenHafta < oncekiHafta/2`). Eskiden tek bir karşılaştırma yetiyordu.
  *Gerekçe:* Tek karşılaştırma geçici dalgalanmayı kalıcı düşüşten ayırt edemiyor.
  2024-2025 bahar verisinde (48.786 öğrenci, 2025-03-03 → 2025-05-25) eski kural
  öğrenci-günlerin **%55,4'ünde**, öğrencilerin **%95,1'inde** tetikleniyordu — yani
  "haftalık erişimin yarıya inmesi" bu popülasyonda anomali değil, **olağan hafta içi
  salınım**. Salınan ama sağlıklı bir öğrenci (haftalık 10·4·11·5·12·4) eski kuralda üç
  kez yanlış alarm üretiyordu. İkinci yarılanma şartı salınımı filtreler, çünkü salınımda
  ikinci hafta **yükselir**.
  *Ölçüm:* tetiklenme %55,4 gün / %95,1 öğrenci → **%12,1 gün / %41,7 öğrenci**; ileri
  yönlü isabet (tetiklenme sonrası 7 gün sessiz kalma / taban oran %46,8) kaldıracı
  **1,37× → 1,71×**. Yani 4,5 kat az tetikleniyor ve daha isabetli.
  *Reddedilen alternatifler:* (a) "kendi haftalık ortalamasının altı" — tetiklenmeyi %67,9
  güne çıkarıp kaldıracı 1,22'ye düşürdü (ortalamanın altında kalmak tanım gereği
  haftaların yarısında olur); (b) "koşul 7 gün üst üste sürsün" — gün oranını %10,4'e
  indirdi ama öğrenci oranını %89,8'de bıraktı, yani filtrelemiyor.
  *Bedeli:* iki karşılaştırma **üç** haftalık geçmiş gerektirdiği için T3 dönemin ilk ~3
  haftasında hiç tetiklenemez. T3 bir **eğilim** tetikleyicisi olduğundan kabul edildi; o
  dönemde T1 (hiç başlamamış) ve T2 (7 gün sessiz) zaten devrede.
  *Kapsam boşluğu yok:* tamamen duran öğrenci T3'ün değil T2'nin işi — ve T2 daha yüksek
  öncelikli. `gecenHafta`/`oncekiHafta` sıfırsa T3 hiç değerlendirilmiyor (sıfıra bölme
  yerine açık guard).
  *Nerede:* `DailyTriggerEvaluator::T3_DUSUS_ORANI` docblock'u + match koşulu;
  `migrations/Version20261106120000.php` (`ogrenci_erisim_ozeti.onceki_hafta_erisim_sayisi`);
  `OgrenciErisimOzeti` + `OgrenciErisimOzetiRepository`; `python/ogrenci_erisim_ozeti.py`
  (üçüncü pencere `[bugün-21, bugün-14)`).
  *Doğrulama:* Python pencere sayımları elle sayımla birebir eşleşti; evaluator 4 senaryoyla
  sınandı (salınım 4·11·10 → tetiklenmiyor; gerçek düşüş 1·5·12 → T3; durmuş 0·0·12 →
  tetiklenmiyor; hafif düşüş 6·10·12 → tetiklenmiyor).

- **T2 eşiği 7 günde KALIYOR; kalibrasyon yapılmayacak.** Yerine eşiğin **işletim noktası**
  ölçülüp raporlandı.
  *Gerekçe:* `t2_esik_kalibrasyonu.py` şu soruyu optimize ediyor — "hangi boşluk uzunluğu,
  öğrencinin bir daha hiç dönmeyeceğini en iyi öngörür?" Ama T2'nin işlevi terk tahmini
  değil, **sessizlik sonrası yoklama** (yanıt geldiğinde M1 engel teşhisini açıyor). Veride
  bir daha dönülmeyen boşluklar toplamın yalnızca %3,5'i; eşik bu seyrek sınıfı öngörmek için
  optimize edilseydi belirgin biçimde yukarı çıkar ve T2 neredeyse hiç tetiklenmezdi.
  Kalibrasyonun hedef değişkeni ile tetikleyicinin işlevi örtüşmüyor — betik düzeltilse bile
  yanlış soruyu cevaplar. (T1'de de aynı kategori hatasını yapmıştım: onu risk bayrağı sanıp
  eleştirmişken proje onu "ilk adımı kolaylaştırma" olarak tanımlıyordu.)
  *Ölçülen işletim noktası* (2024-2025 bahar, 2025-03-03 → 2025-05-25 penceresi, 39.228 öğrenci):
  boşlukların **%14,6'sı** 7 günü aşıyor (%58,8'i ardışık gün) · öğrencilerin **%85,5'i**
  dönem boyunca en az bir kez aşıyor · aşanlarda ortalama **1,9 kez** · ortalama en uzun
  boşluk 22,9 gün.
  *Okunuşu:* 7 gün boşluk düzeyinde seçici (en uzun ~%15), öğrenci başına dönemde ~2 epizot —
  haftalık tetikleyici tavanıyla uyumlu. T1'in "%75'e ateşleniyor" problemi T2'de YOK.
  *Bilinen sınırlılık:* öğrencilerin **%22,7'si normalde zaten 7 günden seyrek** giriyor
  (ritim dağılımı: %12 neredeyse her gün, %32 2–4 gün, %33 4–7 gün, %23 ≥7 gün). Onlar için
  7 günlük boşluk sessizlik değil olağan ritim; sabit eşik yanlış okuyor. Eşiğin öğrencinin
  kendi taban ritmine göre belirlenmesi (ör. kendi ortalamasının iki katı) doğal iyileştirme
  yönü — yeni bir kişiselleştirme ekseni olduğu için **gelecek çalışmaya** bırakıldı.
  *Uygulama:* `Kisisellestirilmis_Mesaj_Modeli.docx` Bölüm 9 — eşik tablosuna T2 satırı,
  altına işletim noktası tablosu ve üç açıklama paragrafı.

- **Model belgesi Bölüm 9'daki aşırı iddia düzeltildi.** Giriş cümlesi "Modeldeki sayıların
  **hiçbiri** varsayılan olarak seçilmedi" diyordu — bu yalnızca saat eşiği için doğruydu.
  Yerine gerekçe türleri üç kategoriye ayrıldı: **türetilmiş** (yalnızca bireysel saat
  tahminine geçiş eşiği, λ formülünden), **işletim noktası ölçülmüş** (T2), **muhakemeye
  dayanan** (sıklık tavanları, T1/T3/T4 eşikleri, deneme penceresi, fark eşiği — ampirik
  kalibre edilmemiş olmaları bilinen sınırlılık olarak yazıldı).
  *Niye önemli:* "optimize edilmemiştir" diyen yeni T2 notu ile "hiçbiri varsayılan değil"
  diyen eski giriş aynı bölümde çelişiyordu.

- **T1'in "Şimdi başla" kapanışına e-kampüs linki eklendi** (6 persona).
  *Gerekçe:* bu, sistemdeki en yüksek niyet anı — öğrenci az önce "başlıyorum" dedi. T1'in
  kuramsal gerekçesi Fogg'un (2009) denklemi (davranış = motivasyon + yapabilme + uyaran);
  "Şimdi başla" motivasyonun beyan edildiği an, yapabilme bileşeni ise burada tek bir şeye
  bağlı: e-kampüs'e ulaşmak. Metin bu tarihe kadar **linksizdi** — yani motivasyon yakalanıp
  yapabilme verilmiyordu, tam olarak o modelin öngördüğü başarısızlık biçimi.
  *Tutarsızlık da buydu:* `zorlukMateryalKapanis` ("içerik zor" dalı) ve `kapanisK1` linki
  veriyor; günlük kontrol kanalının tek butonu 2026-10-29'dan beri URL (tıklama ölçümü bile
  "öğrenci tek dokunuşla hedefe gitsin" diye feda edilmişti). İçeriği zor bulana kapı
  gösteriliyor, başlamaya karar verene gösterilmiyordu.
  *Maliyeti:* yok — reaktif mesaj, şablon onayı gerekmez (24 saatlik pencere).
  *Uygulama:* `EngagementFlowMessages::t1SimdiBaslaKapanis()`.

- **Tetikleyicilerin "Pazartesi ritmi" belgelendi — tasarlanmış kural DEĞİL, yan ürün.**
  Haftalık sayaç ISO hafta bazında sıfırlandığı (`format('o-W')`) ve karar motoru her gece
  çalıştığı için, haftalık tavana tabi tetikleyiciler fiilen her haftanın ilk uygun gününde
  gönderiliyor. Örnek: dönem başlangıcı 2027-02-23 Salı → T1 ilk kez 2 Mart Salı, sonra
  8 Mart / 15 Mart / 22 Mart Pazartesi.
  *Niye önemli:* "Pazar gönderimi + Pazartesi tekrarı" gibi 1 günlük aralıkların oluşabileceği
  endişesi bu yüzden pratikte geçersiz — ve bu nedenle T1'in "Daha sonra" yanıtına
  `silence_until` eklemek (tartışılan A seçeneği) davranışı değiştirmeyeceği için
  UYGULANMADI. Ama davranış sayacın ISO-hafta tabanlı olmasına bağlı; kayan 7 güne
  çevrilirse kadans bozulur.
  *Uygulama:* `StudentProfile::recordMessageSent()` docblock'u.

- **T1 düğmelerinde doküman–kod ayrışması kodun lehine kapatıldı** (kullanıcı kararı:
  "kod esas olan").
  *Ayrışma neydi:* `Mesaj_Senaryolari_Akademik.docx` 3.2'de T1 Seçenek 1 düğmeleri "Bugün /
  Bu hafta içinde / **Yardım lazım**", Seçenek 3 "Evet / **Yardım lazım**" olarak yazılıydı.
  Kodda (`WhatsAppTemplate::butonlar()`) üç seçeneğin de düğmeleri "Şimdi başla / Daha sonra"
  ve `T1Response` enum'ında yalnızca iki değer var — **"Yardım lazım" hiç uygulanmamıştı.**
  *Yapılan:* dokümandaki iki satır koda uyduruldu; "Yardım lazım" ifadesi dokümandan tamamen
  kalktı (kalan geçiş sayısı: 0). Yedek: `arsiv/Mesaj_Senaryolari_Akademik-yedek-20261106.docx`.
  *Sistematik kontrol:* dokümandaki 67 düğme satırının tamamı kodla karşılaştırıldı — yalnızca
  bu ikisi ayrışıyordu. M1 dalları, T2/T3/T4 varyantları, yanıtsızlık hatırlatması ve günlük
  kontrol kanalı birebir uyuşuyor.
  *Bedeli iki kalem:*
  (1) **T1'in tek yardım çıkışı kayda geçmeden kayboldu.** T1'de engel teşhisi akışının
  olmaması bilinçli (üç engel seçeneğinden biri — "içerik zor" — hiç başlamamış öğrenci için
  cevaplanamaz), ama "Yardım lazım" o boşluğu dolduracak tek seçenekti. Artık T1'de hiçbir
  yardım yolu yok ve doküman da bunu bir tasarım tercihi olarak göstermiyor.
  (2) **Soru–düğme uyumu zayıfladı.** Üç T1 varyantı farklı sorular soruyor ("Ne zaman göz
  atmak istersiniz?", "ne zaman uygun olursa", "Küçük bir adımla başlamak ister misiniz?")
  ama tek bir düğme seti paylaşıyor. Doküman başlangıçta varyant başına düğme öngörüyordu;
  kod bunu düzleştirdi, doküman artık düzleştirmeyi kaydediyor.

## 2026-11-04

- **T0'ın sıklık sözü artık öğrencinin KENDİ beyanından üretiliyor** — şablon ikinci bir
  parametre (`{{2}}`) aldı, `tanitim_t0_v1` → `tanitim_t0_v2`.
  *Gerekçe:* `_v1` metni "haftada birden fazla değil" / "sıklık haftada en fazla 1" diyordu.
  Ama {@see ScheduledMessageKind::GunlukKontrol} kanalının sıklığı `weekly_hours_available`'a
  bağlı (1-7 gün) ve haftalık TETİKLEYİCİ tavanına KASITLI olarak dahil değil — yani "Her gün"
  diyen öğrenci haftada 7 günlük kontrol + 1 tetikleyici alabiliyordu. Dahası `null` hâlâ
  "üst sınır yok → 7 gün" anlamına geliyor, yani anket dolmamışken VARSAYILAN davranış haftada
  7 mesaj. İlk mesajda güven kurmak için verilen sıklık sözü tutulmuyordu.
  *Neden kanalı tavana almak yerine metni değiştirdik:* günlük kontrol kanalının işlevi
  alışkanlık ipucu sağlamak (Lally ve ark., 2010; Gollwitzer, 1999; Wood ve Neal, 2007) ve
  JITAI'nin "fırsat durumu" karar kuralı — haftada 1'e indirmek kanalın varlık sebebini
  ortadan kaldırırdı.
  *Bedeli:* 6 yeni Meta şablonu onaya gidecek (onay süresi dönem başı takvimine girmeli).
  `_v1` şablonları SİLİNMEDİ (sil + yeniden oluştur = 4 hafta kilit), atıl bırakıldı.
  Ayrıca komut artık anket beyanı yoksa **mesajı hiç göndermiyor** — varsayılana düşmek
  aynı sözü yeniden bozacağı için.
  *Uygulama:* `WeeklyHoursAvailable::siklikIfadesi()`, `WhatsAppTemplate::TanitimT0`
  (değer bump), `SendTanitimCommand` (beyan kontrolü + iki parametre),
  `config/whatsapp/templates.json` (6 yeni kayıt).

- **Günlük kontrol kanalının kuramsal dayanağı kayda geçti.** Kanal, hiçbir davranış sinyali
  olmadan alışkanlık gününde mesaj gönderdiği için JITAI'nin "gereksizse gönderme" ilkesiyle
  çeliştiği düşünülmüştü; bu değerlendirme HATALIYDI. JITAI iki durum tanımlıyor —
  kırılganlık ve **fırsat**; alışkanlık günü/saati bir fırsat durumu ve kanal çerçevenin
  ikinci karar kuralını uyguluyor. Ek dayanaklar: alışkanlık oluşumunun tutarlı bağlamsal
  ipucu gerektirmesi (Lally ve ark., 2010; Wood ve Neal, 2007), uygulama niyetlerinin
  planlanan anda bir ipucuyla işlemesi (Gollwitzer, 1999) ve uyaranın yeteneğin yüksek
  olduğu anda etkili olması (Fogg, 2009).
  *Uygulama:* 2026-11-06'da `Kisisellestirilmis_Mesaj_Modeli.docx` Bölüm 8.4'e işlendi —
  fırsat/kırılganlık ayrımı, alışkanlık ipucu işlevi ve "yalnızca başarısızlık sonrası temas
  eden kanal izleme bildirimi gibi okunur" gerekçesiyle birlikte.

- **Gerekçelendirilmiş dört madde model belgesine işlendi** (2026-11-06). Taranan
  "akademik olarak desteklenemeyen kararlar" listesinden dördü, kontrol sonucunda
  **desteklenebilir** çıktı ve belgeye yazıldı:
  1. **Üç engel taksonomisi** → Beklenti-Değer-Maliyet modeli (Flake ve ark., 2015) tam olarak
     bu üç bileşeni tanımlıyor; zaman=maliyet, zorluk=beklenti, motivasyon=değer. Bölüm 3.2.
     *Yeni bulunan boşluk:* Flake ve ark. maliyeti dört boyutlu tanımlıyor ve dördüncüsü
     (**duygusal yük / kaygı**) hiçbir dalda temsil edilmiyor — sınırlılık olarak yazıldı.
  2. **Sıklık tavanları** → mesaj yorgunluğu kavramı (So, Kim ve Cohen, 2017) ve yorgunluğun
     reaktans/dikkatsizlik üzerinden ters etki ürettiğine dair meta-analitik kanıt (Keating ve
     Skurka, 2024). Bölüm 7.4. Tavanların VARLIĞI artık atıflı; sayısal düzeyi hâlâ kalibre
     edilmemiş.
  3. **Varyant rotasyonu** → tekrarın ikna üzerindeki ters-U etkisi (Cacioppo ve Petty, 1979).
     Bölüm 4. Rotasyonun etkiyi artırdığı sınanmadı; bir risk azaltımı olarak çerçevelendi.
  4. **Övgü metinleri** → kişiye değil sürece/çabaya yönelik övgü ayrımı (Mueller ve Dweck,
     1998). Bölüm 4. Tasarım zaten doğru taraftaydı (davranışa atıfla yazım); önceki
     "Hattie ve Timperley uyarısı" değerlendirmesi fazla genelleyiciydi.
  *Kaynakçaya 8 künye eklendi.* Model belgesi 5. sürüm.
  *Hâlâ desteklenmeyen/açık maddeler:* T1-T3-T4 eşikleri (türetilebilir, kalibrasyon şablonu
  `t2_esik_kalibrasyonu.py`), T2'nin çerçevelenmesi (kalibrasyon 30 dedi, 7 kullanılıyor),
  14 günlük deneme penceresi ve 4 saatlik fark eşiği (türetilebilir), 24 yaş sınırı
  (türetilemez), engel öz-bildiriminin geçerliliği.

- **AÇIK BULGU (düzeltilmedi): T0'ın "Mesaj göndermeyin" butonu webhook'a bağlı değil.**
  `TanitimT0` kodda yalnızca enum değeri, buton listesi ve `SendTanitimCommand`'da geçiyor;
  T0 yanıtını işleyen hiçbir dal yok. T0 bekleyen adım bırakmadığı için yanıt
  `pending_flow_step = null` dalına düşüyor, `silence_until` SET EDİLMİYOR ve öğrenci
  alakasız bir "mesajınız alındı" bildirimi alıp mesaj almaya devam ediyor. Yani ilk
  mesajdaki çıkış güvencesi de tutulmuyor (sıklık sözüyle birlikte T0'ın ikinci tutulmayan
  garantisi). Düzeltme: T0 yanıtı için webhook'ta bir dal + 6 persona için ayrı bir kapanış
  metni. Ayrıca `zamanDonusSuresiYanitiIsle()` üç seçenek için de AYNI kapanışı döndürüyor,
  yani "Mesaj göndermeyin" diyene "belirttiğiniz zamanda tekrar iletişime geçeceğiz"
  deniyor — olgusal olarak yanlış.

## 2026-11-03

- **Cinsiyet, persona atamasından TAMAMEN çıkarıldı.** Register (Yakınlık/Bilgi) bir
  kişiselleştirme ekseni olmaktan çıkıp **yazım standardına** indirildi; ev üslubu
  **Yakınlık**. Persona artık yalnızca yaştan türeyen 3 kademe: Genç / Yetişkin / İleri Yaş.
  *Gerekçe:* iletişim tarzı ekseninin dayanağı Genderlect Kuramı'ydı (Tannen, 1990), ama
  yetişkinlerin dil kullanımındaki cinsiyete bağlı farklar meta-analitik olarak sıfıra yakın
  (yakınlık odaklı konuşma d = 0,12; Leaper ve Ayres, 2007 — ayrıca Hyde, 2005). d = 0,12 ile
  bireysel atamanın isabeti ~%52, yani şans düzeyinin iki puan üstü; grup düzeyindeki bu zayıf
  eğilimi bireysel bir atama kuralına çevirmek hem ampirik hem etik olarak savunulamıyor.
  Register ayrımının KENDİSİ korunuyor çünkü asıl dayanağı Tannen değil, nezaket kuramının
  olumlu/olumsuz yüz stratejileri ayrımı (Brown ve Levinson, 1987) — Tannen'in katkısı bu
  ayrımı tanımlamak değil, cinsiyetle ilişkilendirmek olmuştu.
  *Bedeli:* ton artık bir kişiselleştirme boyutu değil (dört eksen → üç eksen + sabit üslup);
  kısa/klinik anlatım tercih eden öğrenci de onarılmış sürümü alıyor. Tezde ton "bulgular"
  değil "tasarım" bölümüne ait oluyor; genderlect uyum analizi gündemden çıkıyor.
  *Uygulama:* `PersonaResolver` (yeniden yazıldı), `EvaluateDailyTriggersCommand::personaHesapla()`.
  `Persona` enum'ına ve Meta şablon adlarına DOKUNULMADI — Bilgi tarafındaki 3 persona ve
  şablonları atıl bırakıldı, SİLİNMEDİ ("sil + yeniden oluştur = 4 hafta kilit").
  Karar süreci ve ölçümler: `persona-sadelestirme-plani.md`.

- **Persona için yaş, "şimdi"ye göre değil DÖNEM BAŞLANGICINA göre hesaplanıyor.**
  *Gerekçe:* `resolveFromAlanlar()` her çağrıda `new DateTimeImmutable()` ile yaş hesaplıyordu;
  dönem içinde 25 ya da 65 yaşına giren öğrencinin kademesi — dolayısıyla hitap biçimi —
  ortasında sessizce kayıyordu. Sabit referans tarih personayı dönem boyunca değişmez ve
  analiz için yeniden üretilebilir kılıyor.
  *Bedeli:* `DailyTriggerEvaluator::TERM_START_DATE` `private`'tan `public`'e çıkarıldı
  (servisler arası sabit referansı; alternatifi sabiti kopyalamaktı, o daha kötü).
  *Not:* ilk plan bunu `student_profile.persona` "anlık görüntü" kolonuyla çözüyordu;
  sabit referans tarih aynı sonucu migration, ek sorgu ve yeni servis bağımlılığı olmadan
  veriyor — **migration gerekmedi.**
  *Uygulama:* `PersonaResolver::yasGrubu()`, `DailyTriggerEvaluator::TERM_START_DATE`.

- **Metin kodlaması bir ölçüm aracı olarak eklendi** (`python/metin_kodlama.py`).
  Kaynak koddaki persona bazlı metinleri çıkarıp dilsel işaretlere göre kodlar; üç çıktı:
  manipülasyon geçerliliği (işaretlerin persona bazlı dağılımı), kademe dejenerasyonu
  (metinlerin birebir aynı olduğu noktalar) ve istenmeyen boyut kontrolü (register'lar
  amaçlanan işaretler dışında da farklılaşıyor mu).
  *İlk koşu (314 metin, 54 blok):* tarz ekseni üç işarette temiz ayrışıyor (emoji GY'de %100 /
  diğerlerinde %0; bağ kurma Bilgi'de %0; "yeterli" kalıbı Bilgi'de ~%55) ama **davetkâr
  kapanış GB'de %51** — Bilgi register'ının "doğrudan ifade" işareti genç kademede
  uygulanmamış. Yaş ekseninin sen/siz adımı 52 noktanın TAMAMINDA uygulanmış (GY≠YY, GB≠YB);
  Yetişkin→İleri Yaş adımı noktaların %48'inde yok (YY=İY 25/52).
  *Karar:* İleri Yaş kademesi **korunuyor** — %52'sinde gerçekten ayrışıyor ve ayrışan
  noktalarda özerklik işareti 17/27'ye karşı 3/27; metinler ve şablonlar zaten mevcut olduğu
  için atmak hiçbir şey kazandırmıyor. Örtüşen noktalarda İleri Yaş öğrencisi Yetişkin
  metnini alır — işlevsel olarak zararsız, tezde oran olarak raporlanır.
  *Kapsama boşluğu:* T0 tanıtım metinleri bu iki PHP dosyasında değil,
  `config/whatsapp/templates.json`'da.

## 2026-10-30

- **Karar ağacının gelen/giden mesaj geçmişi `oturum_mesaji` adlı AYRI bir tabloya loglanacak**
  (ORM entity değil, ham DBAL — `islenen_webhook_mesaji` ile aynı desen), `conversation_message`
  DEĞİL.
  *Gerekçe:* `conversation_message` yalnızca eski AI-sohbet dalı (`PILOT_KARAR_AGACI_AKTIF=0`)
  için yazılıyor; karar ağacının 11 gönderim noktası o tabloya hiç dokunmuyor — bu yüzden
  `recordDeliveryStatus()` karar ağacı mesajları için her zaman "bulunamadı" dönüyordu (canlı
  testte keşfedildi: 30 Ekim testinde 6 mesaj gitti ama hiçbirinin delivered/read/failed durumu
  görünmedi). `conversation_message.session` ZORUNLU (nullable değil) ve `ConversationSession`'ın
  `turnCount`/`maxTurns` alanları tamamen AI-sohbet turu mantığına özgü — karar ağacını o şemaya
  zorlamak kavramsal uyumsuzluk yaratırdı.
  *Gruplama:* ayrı bir "oturum" tablosu YOK — oturumun kendisi hâlâ `student_profile`'ın anlık
  durumu. Yeni `student_profile.oturum_id` alanı, `StudentProfile::oturumuBaslat()` içinde
  üretilen bir korelasyon anahtarı; bir oturuma ait tüm mesajlar (proaktif açılış +
  sonraki gelen/giden) bu değerle damgalanır, `WHERE oturum_id = ?` ile birlikte çekilebilir.
  *Uygulama:* `Version20261030120000` (migration), `OturumMesajLoglayici` (servis),
  `StudentProfile::$oturumId`/`getOturumId()`, `WhatsAppWebhookController` (1 gelen + 6 giden
  nokta + `handleStatusUpdate()`), `DispatchScheduledMessagesCommand` (proaktif açılış, 2 nokta).
  Canlı duman testiyle doğrulandı (öğrenci 2572): gelen+giden aynı `oturum_id`, delivered/read
  durumu gerçek zamanlı güncellendi.

- **Günlük kontrol mesajına gelen serbest metne kanala özgü bildirim gönderilecek** —
  "akış tamamlandı" değil.
  *Gerekçe:* bu kanal bilerek `pending_flow_step` set etmediği için (2026-10-19) webhook
  "gerçekten tamamlanmış akış" ile "günlük kontrol mesajı" arasını ayırt edemiyordu; hiç konuşma
  başlamamış öğrenciye "bu konuşma tamamlanmıştı" diyordu. `secenekHatirlatmasi` de uymuyordu:
  mesajın tek butonu URL, yani gösterilecek bir seçenek yok.
  *Bedeli:* 29 Ekim'de kaldırılan `oturum_kaynagi` geri getirildi (`Version20261030090000`).
  O karar butonun URL olmasına dayanıyordu ama gövdenin serbest metin davetini
  ("1-7 arası bir sayı yazman yeterli") atlıyordu.
  *Uygulama:* `EngagementFlowMessages::gunlukKontrolSerbestMetin()` (6 persona),
  `WhatsAppWebhookController::oturumBildirimiGonder()`.

- **Metinlerde "bekleyen bir soru yok" gibi ifadeler kullanılmayacak.**
  *Gerekçe:* `pending_flow_step`'in öğrenciye sızmış hali; öğrenci kendisine soru sorulduğunu
  düşünmüyor ki yokluğu anlamlı olsun. Mesaj ne yapabileceğini söylesin.
  *Not:* mevcut `akisTamamlandiBilgilendirmesi` metinlerinde bu ifade duruyor — orada gerçekten
  tamamlanmış bir konuşma olduğu için şimdilik bırakıldı, sadeleştirilmesi ayrı bir karar.

- **Haftalık gün sayısı tercihi OTURUMDA BİR KEZ güncellenebilir.** İkinci sayı ayarı
  değiştirmez, mesaj üretmez; bildirim dalına düşer.
  *Gerekçe:* onay mesajı sayaçtan muaf (2026-10-18) ve hiçbir üst sınırı yoktu — öğrenci
  `3 → 5 → 2 → 7` yazarak sınırsız giden mesaj üretebiliyordu. 28 Ekim'de günlük sınır
  duyurusunda bulunan arızanın aynısı. ("Merhaba" dalında bu risk yok: `silence_until`
  temizlendiği için ikinci "Merhaba" o dala hiç girmiyor.)
  *Bedeli:* **yanlış sayı yazan öğrenci aynı oturumda düzeltemez** — ayar bir sonraki proaktif
  mesaja kadar yanlış kalır. Bildirim metni en azından ne zaman düzeltebileceğini söylüyor.
  *Uygulama:* `oturumda_sayi_yazildi`, `EngagementFlowMessages::sayiHakkiKullanildi()`.

- **İkinci sayıya sessiz kalınmayacak**, kendi metnini alacak ("her mesajda bir kez
  güncelleyebiliyoruz, bir sonraki mesajımızda yeniden").
  *Gerekçe:* öğrenci muhtemelen yanlışını düzeltiyor; sessizlik hem sistemi bozuk gösterir
  (28 Ekim'de tam bunun için bildirim eklenmişti) hem ayarın değişmediğini öğretmez.
  *Not:* "oturum" kelimesi öğrenciye görünmediği için metinde "her mesajımızda bir kez" denir —
  bir oturum tam olarak bir proaktif mesajla açıldığı için doğru karşılık.

- **Üç bildirim metni oturumdaki TEK hakkı paylaşıyor** (`akis_tamamlandi_bildirildi`):
  kanal bildirimi / sayı hakkı kullanıldı / akış tamamlandı. Hangisi önce çıkarsa diğerleri o
  oturumda çıkmaz.
  *Gerekçe:* öğrenci serbest metnine zaten bir kez karşılık alıyor; ikinci bir "şunu
  yapabilirsin" mesajı gürültü. Oturum tavanı: en fazla 1 onay + 1 bildirim.
  *Sıra kuralı:* "sayı hakkı kullanıldı" kontrolü kanal bildiriminden ÖNCE — kaynak günlük
  kontrol olsa bile tercih kullanılmışsa kanal bildiriminin "1-7 arası sayı yazabilirsin"
  cümlesi artık doğru olmaz.

- **Sınır kapanışı, akış kapalıyken hiç gönderilmeyecek.**
  *Gerekçe:* kapatacak akış yok ve o noktada öğrencinin mesajlarına zaten karşılık vermiyoruz
  (bildirim hakkı harcanmış, sonrası sessizlik) — "mesajlaşma sınırına ulaştık" demek gerçek
  değil ve "oturumda bir kez, sonra sessiz" sözünü bozuyor. Bu mesajın işi AKTİF bir konuşmayı
  nazikçe bitirmek.

- **Sınır kapanışından "yarın devam edebiliriz" taahhüdü kaldırıldı.**
  *Gerekçe:* sınırın birimi 28 Ekim'de günden oturuma geçti; aynı gün ikinci bir proaktif mesaj
  giderse sayaç sıfırlanıyor ve öğrenci "yarın" denildikten kısa süre sonra yeniden
  mesajlaşabiliyor. Gün belirtmeyen ifade iki birimle de doğru kalıyor.

- **Onay metninden "İstediğiniz zaman tekrar değiştirebilirsiniz" kuyruğu atıldı** (6 persona) —
  oturumda tek hak kuralıyla çeliştiği için.

## 2026-10-29

- **Günlük kontrol kanalının butonu `QUICK_REPLY` → `URL`.** Hedef `ekampus.anadolu.edu.tr`.
  *Gerekçe:* öğrenci tek dokunuşla gidiyor; yanıt beklenmediği için akış zaten kapalı sayılıyor,
  "seçeneklerden birini seçin" uyarısı anlamsız kalıyor.
  *Bedeli:* URL butonu webhook'a sinyal göndermiyor → tıklama ölçümü feda edildi.
  *Uygulama:* `WhatsAppTemplate` `_v2`→`_v3`, 12 yeni şablon (Meta: PENDING),
  `EngagementFlowMessages`'ta 12 metin yeniden yazıldı (artık soru sormuyor, butona işaret ediyor).
  *Sonucu:* bir gün önce eklenen `oturum_kaynagi` kullanılmadan kaldırıldı
  (`Version20261029090000`) — "yanıt beklenmiyor" sayıldığı için. 30 Ekim'de geri getirildi:
  bu gerekçe buton için doğruydu ama gövdenin "1-7 arası bir sayı yaz" davetini atlıyordu.

- **Tıklama takibi şimdilik yapılmayacak**, başka yolla ölçülecek.
  *Sonucu:* aynı gün eklenen `YonlendirmeController` ve `gunluk_kontrol_tiklama` tablosu kaldırıldı
  (`Version20261029100000`). Karar değişirse tabloyu `Version20261029100000`'in `down()`'u geri
  getirir (`090000`'in `down()`'u tam tersini yapar — onu düşürür).

- **Yetim şablonlar silinecek.** 6 `gunluk_kontrol_ovgu_v1_*` Meta'dan silindi.
  6 `m1_kapanis_k4_*` kaydı `templates.json`'dan çıkarıldı — reaktif oldukları için şablon
  gerekmiyordu ve Meta'ya hiç gönderilmemişlerdi.
  *Bekleyen:* 46 yetim daha var; 12 `gunluk_kontrol_*_v2` ise `_v3` onaylanınca silinecek.

## 2026-10-28

- **Oturum tanımı: 1 proaktif mesajla başlayan sohbet akışı.** Sınır **oturumda 10 mesaj**,
  her iki yön sayılır.
  *Gerekçe:* gün bazlı sayaç "aşırı diyaloğa sürüklenme"yi ölçmek için doğru birim değildi.
  Günde birden fazla oturum hedeflenmiyor — değerlendirici zaten tek oturum kuruyor
  (günlük kontrol, o gün tetikleyici gitmediyse devreye giriyor).
  *Uygulama:* `StudentProfile::oturumuBaslat()` — proaktif gönderimde sayaç 1'e sıfırlanır.

- **Proaktif mesaj günlük sınırdan muaf.** Oturumu *başlatan* mesaj, önceki oturumun sayacıyla
  engellenmemeli.
  *Uygulama:* aynı gün eklenen dispatcher kontrolü kaldırıldı.
  `MessageFrequencyPolicy::GUNLUK_UST_SINIR` tek kaynak olarak kaldı (webhook kullanıyor).

- **Akış kapandıktan sonra öğrenci yazarsa "akış tamamlandı + AÖS Destek" mesajı gider** —
  akış/oturum başına **bir kez**, sonra sessiz.
  *Gerekçe:* önceden tamamen sessizdi; öğrenci hiçbir karşılık almadığı için sistem "bozuk"
  izlenimi veriyordu.
  *Uygulama:* `akis_tamamlandi_bildirildi` (`Version20261028130500`).

- **Tanınmayan metne "butonlardan biriyle cevap verebilirsiniz" uyarısı** — oturumda bir kez,
  sonra sessiz. Akış KAPANMAZ, öğrenci sonra butona basabilir.
  *Uygulama:* `secenek_hatirlatmasi_gonderildi` (`Version20261028150000`).

- **Oturumun kaynağı kaydedilecek** (`oturum_kaynagi`, `Version20261028160000`) — günlük kontrol
  kanalı `pending_flow_step` set etmediği için webhook o kanalın mesajını "tamamlanmış akış"tan
  ayırt edemiyordu.
  *Sonu:* 29 Ekim'de kullanılmadan kaldırıldı, 30 Ekim'de geri getirildi (bkz. o tarihler).

- **Günlük sınır duyurusu gün içinde bir kez** ve **sayacı artırmaz**.
  *Düzeltme (2026-10-30):* aynı gün alınan oturum kararı bunu fiilen **oturumda bir kez** yaptı —
  bayrak `oturumuBaslat()` içinde de sıfırlanıyor. Kod ve metin buna göre düzeltildi.
  *Gerekçe:* sınır aşıldıktan sonra gelen her mesajda tekrar gönderiliyordu — mesajlaşmayı
  kesmesi gereken mekanizma sınırsız mesaj üretiyordu. Ayrıca sayacı artırdığı için eşiği fiilen
  bir mesaj yukarı kaydırıyordu.
  *Uygulama:* `gunluk_sinir_bildirildi_at` (`Version20261028140000`).

- **Gelen webhook mesajları wamid ile tekrar korumasına alındı.**
  *Gerekçe:* mevcut koruma `conversation_message`'a bakıyordu ama karar ağacı dalı o tabloya
  hiç yazmıyor — koruma o akışta fiilen ölüydü. Canlı doğrulandı: aynı mesaj 9 ms arayla iki
  kez işlenip iki gönderim üretti. Okuyup-sonra-davran kontrolü yarışa da açıktı.
  *Uygulama:* `islenen_webhook_mesaji` tablosu, `wamid` PRIMARY KEY ile atomik
  (`Version20261028121500`).

- **Saat dilimi UTC → Europe/Istanbul.**
  *Gerekçe:* gönderim saatleri 3 saat kayıyordu — öğrencinin "Akşam" tercihi (19:00) Türkiye
  saatiyle 22:00'de gidiyordu. Dev'de fark edilmemişti çünkü yalnızca test numarasına
  gönderiliyordu.
  *Uygulama:* `app.ini`, `compose.yaml` (`TZ` + MySQL `--default-time-zone`), `Dockerfile` (`tzdata`).
  *Tuzak:* `app.ini` imaja gömülü, `docker compose build php` gerekiyor; Alpine'da `tzdata` yoktu.

## 2026-10-27

- **Test öznesi öğrenci 2572.** Plandaki seed'ler `id=1`'i (telefonsuz) hedefliyordu — o yolda
  varyant mesajları yalnızca loglanıyor, rotasyon ve cap mekanizmaları test edilemiyor.
  Veritabanında iki ayrı "Salih Terzi" kaydı var.
  *Uygulama:* `donem-senaryo-test-plani-ogrenci-1.md`'de 9 atıf 2572'ye taşındı.

- **Test zemini tam sıfırlanacak** (53.431 öğrenci).
  *Gerekçe:* 26.991 öğrenci `pending_flow_step = ENGEL_BEKLENIYOR`'da takılı kalmıştı — telefonu
  olmayan öğrencide M1 anında uygulandığı için adım hiç temizlenmiyor. Kirli zeminle global
  sayımlar anlamsız.

- **Test protokolü:** her hafta öğrenci durumu + mesaj içeriği raporu → onay → gerçek gönderim →
  yanıt dinleme.

## 2026-10-26

- **Prod'da nginx + certbot** kullanılacak (Caddy değil).
- **Prod ortam değişkenleri, Meta token türü ve alan adı sonraya bırakıldı.**
  *Not:* `compose.yaml`'ın php servisi WhatsApp değişkenlerini geçirmiyor; prod'da bind mount
  olmadığı için `env_file` eklenmesi gerekecek.

- **Gereksiz belgeler `arsiv/`'e taşınacak, silinmeyecek.** 8 dosya + açıklamalı `OKU.md`.
  *Bulgu:* `TEZ PROJESİ.docx` adına rağmen tez değil, mesaj senaryosunun eski kopyasıydı —
  giriş/literatür/yöntem/bulgular bölümleri projede hiçbir dosyada yok.

- **Tez eki yeni belge olarak yazılacak:** `Mesaj_Senaryolari_Akademik.docx`, makale bölümü
  biçiminde, numaralı başlıklar. Mesaj metinleri koddan taşınır, prose elle akademik yazılır.

- **Sınav günü mesajları 24 şablon olarak kalacak** (8'e indirme önerisi reddedildi).
  *Bilinen sınırlılık:* 24 metnin 16'sı farklı; etkileşimsiz gruplarda YY/YB/İY/İB aynı metni
  alıyor, İY dört grupta da YY'nin kopyası. Tez ekinde sınırlılık olarak yazıldı.

- **"Sınav günü kişiselleştirilmedi" ifadesi düzeltilecek** (3 dosyada) — 10 Ekim'de
  kişiselleştirilmişti ama çerçeve metni güncellenmemişti.

- **Değişiklik günlükleri belgelerden kaldırılacak**, yapılacaklar kalacak.
  *Sonucu:* mesaj kararlarını toplayan tek yer kayboldu → bu dosya o yüzden açıldı.

## 2026-10-25

- **T0 tanıtım mesajı eklenecek.** Öğrencinin aldığı ilk mesaj; kaynak kimliği + gönderim
  gerekçesi + sıklık taahhüdü + çıkış güvencesi tek gövdede.
  *Gerekçe:* kimliksiz ilk mesaj atfedilemez bir kaynaktır (Hovland & Weiss, 1951; Dolan ve ark.,
  2010; Li & Shi, 2025).
- **Gönderen kimliği "Yönetim Bilişim Sistemleri Bölümü"** — kısaltma yok, üniversite adı yok.
- **Anketin mesajlardaki adı "kişisel iletişim formu."**
- **Kategori MARKETING** (UTILITY değil) — mevcut şablonlarla tutarlılık ve öngörülebilirlik.
- **T0 dönem başına öğrenci başına 1 kez** (ömür boyu 1 kez değil).
- **T0 elle tetiklenen basit komut olacak** — cron, kuyruk, scheduler, faz bağımlılığı yok.
  *Uygulama:* `app:send-tanitim`, `WhatsAppTemplate::TanitimT0`.
- **Terminoloji: "yönlendirme mesajı"** — "dürtme"/"nudge" kullanılmayacak.
- **Mesajlar bölüm adına ve samimi tonda** gönderilecek.
  *Gerekçe:* sosyal yakınlığı olan kaynaklar uzman otoritesini geçiyor; kontrol edici dil direnç
  üretiyor (Li & Shi, 2025; Miller ve ark., 2007).

## 2026-10-19

- **Tetikleyici haftalık sınırı SABİT 1** — `weekly_hours_available`'dan bağımsız.
- **`weekly_hours_available` artık günlük kontrol kanalının sıklığını belirliyor**; seçenekler
  1-6 gün + "Her gün" olarak genişletildi (eski "4 günden fazla" kaldırıldı — sınırsız seçenek
  kanalı fiilen her gün tetikliyordu).
- **Günlük kontrol kanalı açıldı:** T1-T4'ten ayrı bütçe, `observed_days` günlerinde ve o gün
  tetikleyici kaynaklı mesaj gitmediyse devreye giriyor. İki varyant: düz hatırlatma / övgü.
- **Günlük kontrol `pending_flow_step` SET ETMEZ.** *Gerekçe:* cevap vermeyen öğrencide adım
  sonsuza kadar dolu kalıp M1'i sessizce bir daha hiç tetiklenemez hale getiriyordu.
- **Gün seçimi yalnızca günlük kontrol kanalına uygulanır**; tetikleyici/M1/hatırlatma her zaman
  aynı gün kuyruğa girer, sadece saat tercihi uygulanır.

## 2026-10-18

- **Günlük mesaj sayacı eklendi** (sınır 10). Aynı gün genişletildi: önce sadece reaktif akış
  yanıtlarını kapsıyordu, sonra gelen mesajlar ve proaktif gönderim de dahil edildi.
  *İstisnalar:* sınav günü, 72 saat hatırlatması, "Merhaba" ile susturma kaldırma.
- **T2 Normal'in buton seti değişti:** M1'le birebir aynı engel butonları yerine nötr durum
  sorusu (`İyi, devam ediyorum / Yoğunum / Destek lazım`).
  *Gerekçe:* Bölüm 3'ün amacı M1'i tekrarlamak değil.
- **"Merhaba" ile susturmayı kaldırma alışverişi günlük sayaçtan tamamen muaf.**
- **Gün/saat tahmini çıktısı her zaman 7 gün** üretiyor; kişisel gün sayısı (normal 3, sınav
  öncesi 4) ayrıştırıldı. *Gerekçe:* bireysel veri haftanın 4-7. günlerini ayırt edecek kadar
  güçlü sinyal değil (hiçbir test edilen n'de popülasyon taban çizgisini geçemedi).

## 2026-10-16

- **"Mesaj göndermeyin" artık otomatik geri dönüş üretmiyor** (eskiden 180 gün sonra dönüyordu).
  Öğrenci "Merhaba" yazarak kendi isteğiyle listeye dönebiliyor.

## 2026-10-12

- **M1 zaman dalının saat seçenekleri:** "Gece" kaldırıldı, "Öğle" eklendi
  (Sabah/Öğle/Akşam → 09:00/13:00/19:00).
- **K4 kapanışı eklendi:** T3 Normal'in "Destek lazım" butonu → e-kampüs + AÖS Destek, tek mesaj.
- **T3 Normal metinlerine `{ad}` eklendi** (hiçbir personada yoktu).
- **YBS anketi tek komutla içeri alınacak:** `app:import-ybs-anketi`, 5 alan.

## 2026-10-10

- **Sınav günü mesajları kişiselleştirildi.** İki eksen: öğrencinin dönem boyunca hiç etkileşimi
  olup olmadığı + persona. *Gerekçe:* "emeğin değerli" demek hiç çalışmamış birine ironik gelir.

## 2026-10-09

- **72 saat hatırlatması pasif metinden eylem çağrılı sürüme çevrildi**, 3 buton eklendi
  (`Evet / 1 hafta sonra / Mesaj göndermeyin`).
- **`replied_at` artık gerçekten işaretleniyor:** öğrenci herhangi bir şey yazdığında o öğrencinin
  bekleyen tüm kayıtları "yanıtlandı" sayılıyor — hangi soruya cevap verdiği önemsiz.

## 2026-10-08

- **Reaktif takip mesajları şablon kullanmıyor.** Hepsi öğrencinin kendi yanıtına karşılık, yani
  24 saatlik pencere içinde gönderiliyor; şablon gerekmiyor.
  *Sonucu:* 254 şablonun 108'i hiç gerekmiyordu.

## 2026-10-06

- **`message_frequency_preference` tamamen kaldırıldı**, haftalık sıklık Soru 3'ten
  (`weekly_hours_available`) geliyor.
- **`TERM_START_DATE` gerçek faz takvimiyle hizalandı** (`2027-02-23`).
- **T1 butonları birleştirildi** (`Şimdi başla` / `Daha sonra`) ve ilk kez akışa bağlandı.

## 2026-10-05

- **02:30 kararı ile gerçek gönderim ayrıştırıldı:** karar motoru `ScheduledMessage` kuyruğuna
  yazıyor, 15 dakikalık dispatcher hedef saatte gönderiyor.

## 2026-10-04

- **Persona başına AYRI Meta şablonu** kullanılacak ("tonlama benim için önemli").
  Butonlar persona'dan bağımsız sabit kalır, yalnızca gövde metni değişir.
- **Karar ağacı bayrağı:** `PILOT_KARAR_AGACI_AKTIF=1` açıkken gelen yanıtlar OpenAI sohbeti
  yerine karar ağacına yönleniyor.
- **"Önce gönder, sonra kaydet":** profil mutasyonu gönderim başarılı olduktan sonra flush edilir.

## 2026-10-03

- **Yaş ekseni 3 gruba çıkarıldı** (Genç ≤24 / Yetişkin 25-64 / İleri Yaş ≥65), persona seti
  6'ya genişledi.
  *Bilinen sınırlılık:* İY/İB metinleri danışman yorum turundan geçmedi; mesaj noktalarının
  yalnızca %29'unda İleri Yaş gerçekten Yetişkin'den ayrışıyor.
- **M1 motivasyon dalından "Değişti" seçeneği kaldırıldı.**

## 2026-09-05/06

- **Kalıcı WhatsApp access token'ı kullanılacak** (kısa ömürlü token pilotu kesiyordu).
- **WABA `subscribed_apps` aboneliği zorunlu** — webhook bu olmadan hiç tetiklenmiyor.
- **Oturumlar yalnızca komutla açılır**, webhook kendi başına oturum açmaz.

---

## Kayıt tutma kuralı

Yeni bir karar alındığında buraya **tek satır + gerekçe** eklenir; ayrıntı kodda, kararın
etkilediği yerin yanında durur. Bu dosya özet tutar, kod yorumları bağlam tutar.

İlgili dosyalar: `TODO.md` (açık maddeler), `roadmap-faz.md` (pilot yol haritası),
`donem-sureci-taslak.md` (dönem işleyişi), `donem-senaryo-test-plani-ogrenci-1.md` (test planı).
Eski oturum günlükleri `DONE.md` ve `6-ekim-changelog.md`'de ayrıntılı haliyle duruyor.
