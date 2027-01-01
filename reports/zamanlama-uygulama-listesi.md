# Zamanlama Tasarımı — Uygulama Listesi

Tarih: 2026-12-30 · Tasarım ve gerekçeler: `reports/zamanlama-dilim-plani.md` ·
Değişken kararları: `reports/degisken_kararlari.md`

Bu belge **ne yapılacağını** sayar; **niçin** sorusunun cevabı plandadır. Her kalem
dosya düzeyindedir ve bağımlılık sırasına dizilmiştir.

## Durum (2026-12-30 sonu)

| İP | Durum | Not |
|---|---|---|
| **İP-F** sınav günleri hariç | ✅ **Uygulandı** | `oznitelik_olustur(..., sinav_gunlerini_haric_tut=True)`; ölçüldü: 577.274 olay (%13,9) düşüyor — plan F4'le birebir |
| **İP-C** serbest yazma + Gece | ✅ **Uygulandı** | `fromButonMetni()` normalize + varyantlar; soru metnine "Gece yazmanız yeterli" eklendi (reaktif, şablon sürümü gerekmedi) |
| **İP-A** Python modal dilim | ✅ **Uygulandı** | YENİ dosya `python/mesaj_zamanlamasi_dilim.py`; eski `..._hibrit.py` cron'dan çıktı ama silinmedi |
| **İP-B** PHP resolver | ✅ **Uygulandı** | `FARK_ESIGI_SAAT` + `DENEME_PENCERESI_GUN` silindi; `preferred_message_time` kolonu düşürüldü |
| **İP-G** haftalık yazım | ✅ **Uygulandı** | Yazım kapısı betiğin içinde (pazartesi); `--zorla` yalnızca yöntem geçişi için |
| **İP-D** anket formu | ✅ **Form güncellendi** | Soru 6 (veto) eklendi, Soru 5/7 tek seçim, saat etiketleri hizalandı, numaralar düzeltildi. Randomizasyon cümlesi kullanıcı tarafından kaldırıldı |
| **İP-D2** gün vetosu (kod) | ⬜ Yazılmadı | Form hazır; kolon + süzgeç + doğrulama kuralları bekliyor (§9b) |
| **İP-H** saat self-servis | ✅ **Kod tamam**, şablonlar bekliyor | Self-servis dalı + `!$butonBasisiMi` kapısı + ayrı oturum bayrağı + `DilimKaynagi` + `YanitTipi::DilimAdi` + 9 uçtan uca test. Kalıcı not `_v4`/`_v5`'e yazıldı ama **Meta'ya yüklenmedi** |
| **İP-E** sapma varyantı | ✅ **Kod tamam**, şablonlar bekliyor | Durum makinesi + üç kolon + üçüncü varyant + bayatlık doğrulaması + "kalsın" dalı + 7 test yazıldı. Üç şablon `templates.json`'da ama **Meta'ya yüklenmedi** (Z5b'nin onayı bekleniyor). Sıralama bilinçli olarak tersine çevrilmişti: İP-H önce yapıldı, çünkü tavanı güvenli kılan şey kalıcı ilandır |

~~**AÇIK TEHLİKE — cron imaja gömülü.**~~ ✅ **ÇÖZÜLDÜ (2026-12-30):** imaj yeniden kuruldu, konteyner recreate edildi, cron doğrulandı.

*(Aşağısı geçmiş kayıt olarak duruyor.)* `docker/python/crontab` güncellendi ama
`Dockerfile:105-109` onu imaja kopyalayıp `crontab` ile yüklüyor. **`docker compose build python`
yapılmadan** konteynerdeki cron hâlâ emekli `mesaj_zamanlamasi_hibrit.py`'yi çağırır ve
`observed_time_window_*`'a dakika hassasiyetli değerler yazar. Doğrulandı:
`docker compose exec python grep -c dilim /etc/crontabs/root` → eşleşme yok.

**YÖNTEM GEÇİŞİ YAPILDI (2026-12-30).** `--zorla` ile bir kez koşuldu, 53.431 satır
güncellendi, bekçi sorgusu temiz. Pencere dışı öğrenci **5.257 → 0**, en geç gönderim
**23:59 → 22:00**, farklı saat değeri **1.404 → 4**. Geçiş öncesi yedek:
`yedek_saat_20261230` tablosu.

**ŞABLONLAR YÜKLENDİ, ONAY BEKLİYOR (2026-12-31).** Altı şablon Meta'ya gönderildi, hepsi
**PENDING**; Metada toplam 107 → **113 / 250**. Gönderim öncesi jeton, ad çakışması, tavan ve
altı gövde tek tek denetlendi. Eski `duz_v3_*` / `ovgu_v4_*` APPROVED olarak duruyor ve
silinmiyor (ad 4 hafta kilitli, yetim şablonun maliyeti yok).

**Kalan pencere:** kod `_v4`/`_v5` adlarını kullanıyor ama onay gelmedi — bu arada Günlük
Kontrol gönderimi olursa dispatcher hata loglar. Risk düşük (telefonlu 10 öğrenci, kuyruk boş).

---

## 0. Uygulanacak kararların özeti

| Karar | Kaynak |
|---|---|
| Dilimler: Sabah 09–12 · Öğle 12–17 · Akşam 17–22 · Gece 22–09 | plan §2.1 |
| Gönderim saati = dilimin başı → 09:00 / 12:00 / 17:00 / 22:00 | plan §2.1 |
| Beyan esas; sessizce asla ezilmez; uyuşmazlıkta **bir kez** sorulur | plan §2.2 |
| Dilim **faz başına**; dönem geneli dilim 2. kademe yedek (üç faz kolonu kalır) | plan §3.5 / F8, karar Y3 |
| Zincir: beyan → bu dönem → geçen yıl → popülasyon → 12:00 (koşullu eşikle) | plan §2.3 |
| `SORMA_MIN_BIRIM` = 10 (yalnızca normal_hafta) | karar Y1 |
| Gönderim saati **haftada bir** (pazartesi) güncellenir | karar Y4 / T8 |
| Gün ekseninde beyan = **çalışılamayan günler** (veto), seçim değil | §9b |
| Veto öncelikli; **tüm günler vetoluysa doz kazanır** (+ uyarı) | §9b |
| Veto **yalnızca Günlük Kontrol** kanalını süzer (açık karar) | §9b |
| `GECMIS_BIRAKMA_ESIGI` = 4 (koşullu) | karar Y2 |
| `VARSAYILAN_SAAT` 10:00 → **12:00** | karar 10 |
| **Silinecek:** `FARK_ESIGI_SAAT`, `DENEME_PENCERESI_GUN` | kararlar 7, 8 |
| Anket formu **tek seçim**; etiketler yeni sınırlarla hizalı | plan İP-D |
| "Değişken" = beyan edilmiş kategori, eksik veri değil | plan §2.3 |
| Saat **self-servis** olsun (doz mekanizmasının aynısı) | plan İP-H |

---

## 1. Sıra ve bağımlılık

```
İP-F ──┐  (bağımsız, bugün yapılabilir)
İP-C ──┤
       ├──► İP-D  (C'ye bağlı)
       ├──► İP-H  (C'ye bağlı)
İP-A ──┴──► İP-B ──► İP-E   (zincirleme)
            İP-G  (A'ya bağlı, açık karar)
```

**İP-F ve İP-C bugün yapılabilir** — tasarımın geri kalanı onaylanmasa bile tek başlarına
iyileştirme. **İP-B sonrası sistem güvenli hâle gelir** (sessiz ezme kalkar); İP-E opsiyonel.

---

## 2. İP-F · Sınav günleri hesaptan çıkarılsın

**Niçin:** 4 sınav günü dönemin etkinliğinin %13,9'unu taşıyor ve sınav öncesi fazın dilim
kestirimini tek başına Gece'ye çekiyor. Üretimde o günlerde **hiç proaktif mesaj gitmiyor**
(`Phase::SinavGunu`), dolayısıyla o günler gönderim saatini bilgilendirmemeli. Bugünkü
`observed_time_window_*_oncesi` değerleri bu kirlilikle hesaplanmış. (plan F4)

| Dosya | Değişiklik |
|---|---|
| `python/mesaj_zamanlamasi_pipeline-v2.py` | `oznitelik_olustur()` sonrası sınav günü olaylarını düşür ya da `faz_ata()`'ya `sinav_gunu` dalı ekle |
| `python/mesaj_zamanlamasi_hibrit.py` | Aynı filtre — ya da ortak yardımcıdan çağır |
| `python/mesaj_zamanlamasi_gun_hibrit.py` | ✅ **UYGULANDI (2026-12-31).** Etkileniyordu ve saat modelinden **daha kötü**: dört sınav gününün hepsi Cumartesi/Pazar, sınav fazlarının **%26,6/%27,7'si** o günlerde (`gun_ekseni.py` TABLO 2, materyal + sınav olayı = üretimin gördüğü küme; yalnız materyalde %27,2/%28,6). Hariç tutulunca sıralama tersine döndü (Cumartesi 1.→7.), ilk hedef gün 38.508 öğrencide Cumartesi'den Cuma'ya geçti. `gun_tahmini_gecmisi.hesap_surumu` eklendi (sürüm 2) |

**Doğrulama:** çalıştırmadan önce/sonra `observed_time_window_ara_sinav_oncesi` dağılımı
karşılaştırılmalı; değişim beklenen yönde (Gece payı düşer) olmalı.

**Risk:** düşük. Ama `gun_tahmini_gecmisi`/`saat_tahmini_gecmisi`'nin geçmiş dönem satırları
**dondurulmuş** olduğundan kendiliğinden düzelmez — **T1'deki sürüm kolonu çözümüyle**
birlikte yapılmalı.

---

## 3. İP-C · Serbest yazma + "Gece" seçeneği

**Niçin:** `fromButonMetni()` bugün yalnızca `self::tryFrom($metin)` — birebir ve
büyük/küçük harfe duyarlı. "Gece" çalışır, "gece" çalışmaz, "akşamları" çalışmaz. WhatsApp
3 buton sınırı yüzünden Gece buton olarak sunulamıyor; yazılarak sunulmalı. (plan İP-C)

| Dosya | Değişiklik |
|---|---|
| `src/Enum/PreferredStudyTime.php` | `fromButonMetni()` artık `anketNormalize()` + varyant eşlemesi kullanacak: `akşamları`, `geceleri`, `sabahları`, `öğlen`, `gece yarısı`… |
| `src/Service/EngagementFlowMessages.php:124-126` | Soru gövdesine *"…ya da yazabilirsiniz: Gece"* (üç persona için ayrı ayrı) |
| `tests/Enum/PreferredStudyTimeTest.php` | Varyant vakaları + **Türkçe küçük harf tuzağı** (İ/I) + kırılmaz boşluk/en-dash |

**Şablon sürümü GEREKMEZ** — mesaj reaktif gönderiliyor (`whatsAppClient`, 24 saat penceresi,
`WhatsAppWebhookController:589-600`).

**Risk — kontrol edilmeli:** serbest metin, çıkış niyetiyle (`YanitTipiSiniflandirici::DURDURMA_NIYETI`)
çakışmamalı. Router'da çıkış dalının önce çalıştığı doğrulanmalı.

**Butonlar KALDIRILMAZ** — üç buton, Münscher taksonomisindeki "seçenek çabasını azaltma"
tekniğinin uygulaması (kuramsal rapor §3.3).

---

## 4. İP-D · Anket formu hizalaması

**Niçin:** form etiketleri yeni dilim sınırlarıyla çelişiyor (`Sabah (06:00–12:00)` ↔ iç dilim
09:00–12:00; `Gece (22:00 sonrası)` ↔ 22:00–09:00). Beyan esas olduğu için öğrencinin beyan
ettiği şeyin ne anlama geldiğini doğru bilmesi gerekir. Ayrıca form çoklu seçime izin veriyor
ama model tek değer tutuyor. (plan İP-D)

| Dosya | Değişiklik |
|---|---|
| `Arastirma_Kayit_Formu_duzenlenmis_v12.docx` | Etiketler: `Sabah (09:00–12:00)` · `Öğleden sonra (12:00–17:00)` · `Akşam (17:00–22:00)` · `Gece (22:00–09:00)` · `Değişken`. **Tek seçim** |
| `src/Enum/PreferredStudyTime.php::fromAnketEtiketi()` | Yeni etiket dizgileri. **DİKKAT:** formda kırılmaz boşluk (U+00A0) ve en dash (U+2013) var; düz boşluk/tire ile karşılaştırma sessizce başarısız olur (kodda kayıtlı, bir kez yaşanmış) |
| `src/Command/ImportYbsAnketiCommand.php` | Çoklu seçim artık **veri hatası** olarak raporlansın; `parsePreferredStudyTime()`'ın çoklu dalı eski kayıtların içe aktarımı için korunur |
| `tests/Enum/PreferredStudyTimeTest.php` | Yeni etiketler + eski etiketlerin hâlâ çözülmesi (geriye dönük içe aktarım) |

**Zamanlama kısıtı:** form **etik kurul dosyası kapanmadan** düzeltilmeli.

---

## 5. İP-H · Saat self-servis

**Niçin:** doz self-servis (öğrenci "3" yazınca `weekly_hours_available` güncelleniyor,
`WhatsAppWebhookController:472-474`), saat değil. Tekrar sorma kuralı yerine öğrenciye kontrolü
vermek, hem gürültüyü kovalamayı engelliyor hem mevcut ve sınanmış bir deseni kullanıyor.
(plan İP-H)

| Dosya | Değişiklik |
|---|---|
| `src/Controller/WhatsAppWebhookController.php` | `zamanDilimiTalebiMi($text)` + `zamanDilimiGuncelle(...)` — `gunSayisiTalebiMi()`/`gunSayisiniGuncelle()` deseninin birebir kopyası, aynı `pendingFlowStep === null` guard'ı ve aynı "önce gönder sonra kaydet" sırası |
| `src/Service/EngagementFlowMessages.php` | `zamanDilimiGuncellendi($dilim, $persona)` onay mesajı (üç persona) |
| `src/Entity/StudentProfile.php` | Oturumda tekrar engeli (`oturumdaSayiYazildiMi()` muadili) gerekiyor mu — karara bağlanmalı |
| `tests/Webhook/` | Yeni test: öğrenci "akşam" yazar → dilim güncellenir → onay mesajı gider |

**Şablon sürümü gerekmez** (reaktif). **Ama yeteneğin ilanı** proaktif Günlük Kontrol
şablonunun gövdesinde olursa **altı şablonda sürüm yükseltmesi** gerekir — açık karar
(plan §7).

---

## 6. İP-A · Python: modal dilim hesabı

**Niçin:** sürekli dairesel kestirim iki tepeli öğrencilerde tahmini tepelerin arasına
düşürüyor (plan K6); dilim kategorik olduğu için sayımla bulunur ve sapmaya bağışıktır.
(plan §2.3, F7)

| Dosya | Değişiklik |
|---|---|
| `python/mesaj_zamanlamasi_hibrit.py` | **mixedlm yerine sayım.** Öğrenci başına (gün, dilim) birimleri sayılır, modal dilim bulunur, **dilimin başlangıç saati** `observed_time_window_*`'a yazılır |
| aynı dosya | Sabitler: `SORMA_MIN_BIRIM = 10`, `GECMIS_BIRAKMA_ESIGI = 4`, `VARSAYILAN_DILIM = 'Öğleden sonra'` (12:00) |
| aynı dosya | Zincir mantığı (plan §2.3): geçen yıl kaydı var mı → koşullu eşik → kademe seçimi |
| aynı dosya | Sorma bayrağı: beyan var + dilim farklı + bu dönem ≥ 10 birim + normal_hafta → `zaman_guncelleme_durumu = 'onerilecek'` |
| `python/_ortak.py` *(betikler)* | Dilim sabitleri burada duruyor; **üretim koduna taşınmalı ya da üretim buradan okumalı** — iki kopya sapar |
| **Şema** | Yeni tablo `dilim_tahmini_gecmisi` + `hesap_surumu` kolonu — **çözüm T1'de**, migration gerekir |
| `python/mesaj_zamanlamasi_hibrit.py::gecmis_donem_var_mi()` | **TUZAK:** bir kez hesaplanan dönem yeniden hesaplanmaz. Dilim yöntemine geçilince kayıtlı geçmiş eski yöntemle kalır → **geçmiş tablosu temizlenmeli ya da sürümlenmeli** |

**Silinen/emekliye ayrılan:** `Q_ORANI` zamanlama katmanından çıkar (plan §2.3.2);
hassasiyet harmanı yerine zincir gelir.

**Doğrulama:** `observed_time_window_*` değerleri artık **yalnızca dört değer** almalı
(09:00/12:00/17:00/22:00). Dağılım sorgusuyla kontrol edilir.

---

## 7. İP-B · PHP: resolver dilim okusun

| Dosya | Değişiklik |
|---|---|
| `src/Enum/PreferredStudyTime.php` | `baslangicSaati(): \DateTimeImmutable` → 09:00 / 12:00 / 17:00 / 22:00; `Değişken` → `null` |
| `src/Service/MessageTimePriorityResolver.php` | **`FARK_ESIGI_SAAT` ve `DENEME_PENCERESI_GUN` SİLİNİR.** Yeni kural: beyan varsa beyanın dilim başı; yoksa yazılı dilim başı. `etkinSaatHesapla()` imzası sadeleşir — `tercihSetAt` ve `simdi` gereksizleşir |
| aynı dosya | **PHP dilim sınırlarını BİLMEZ** — yalnızca iki saati karşılaştırır (beyanın dilim başı ↔ yazılı dilim başı). Sapma yüzeyi dört aralık değil dört saat |
| `src/Service/MessageDispatchScheduler.php:43` | `VARSAYILAN_SAAT` 10:00 → **12:00** + docblock'a türetme |
| `src/Repository/StudentProfileRepository.php` | `findMessageTimeInfoFor()` toplu sorgusuna `preferred_study_time` eklenir |
| `src/Enum/GozlemYontemi.php` | `_yontem` değerleri hangi kademeyi gösteriyor → docblock güncellenir; **anlam kayması yüksek sesle kaydedilmeli** (eski: n ≥ 4, λ formülünden; yeni: zincir kademesi) |
| `tests/Service/MessageTimePriorityResolverTest.php` | **SIFIRDAN YAZILACAK** — bugün resolver'ın hiçbir testi yok. Vakalar: beyan yok → yazılı dilim · beyan var, aynı dilim · beyan var, farklı dilim → beyan korunur · Değişken → yazılı dilim |

**Risk: orta-yüksek.** Mevcut davranışın testi yok, yani "eskisi neydi" ancak koddan okunur.
`etkinSaat()` imza değişimi çağıranları etkiler (`MessageDispatchScheduler`,
`EvaluateDailyTriggersCommand`).

---

## 8. İP-E · Sapma bildirimi *(2026-12-31: YAZILDI)*

**Durum:** ✅ kod tamam · ⬜ üç şablon Meta'ya yüklenmedi (Z5b'nin onayı bekleniyor)

**Niçin:** gözlem beyanı sessizce ezmiyordu ama yerine konan ÖNERİ de yoktu — ölçüm
hesaplanıyor, kolona yazılıyor ve beyanı olan herkes için yok sayılıyordu. Tasarımın
"ezmiyoruz, bir kez soruyoruz" vaadinin ikinci yarısı eksikti.

### Mesaj: Günlük Kontrol'ün ÜÇÜNCÜ varyantı

Ayrı bir gönderim **değil** — o gün zaten gidecek mesajın yerine geçiyor: aynı gün, aynı saat,
aynı URL butonu. **Ek mesaj yok, haftalık yük değişmiyor.** Seçimde sapma önceliklidir (övgü/düz
her gözlem gününde tekrarlanıyor, sapma dönem başına en fazla iki kez).

Buton yok: e-kampüs butonu `URL` tipinde ve WhatsApp bir şablonda URL ile hızlı-yanıt butonunu
karıştırmaya izin vermiyor — "Kalsın" butonu koymak günlük mesajın asıl işini feda etmek olurdu.
Yanıt yolları doz desenine birebir benzer: **dilim adı = evet · `"kalsın"` = hayır · yanıt
vermemek = geçerli cevap.**

### Durum makinesi

```
yok ──(Python: sapma + >=10 birim + tavan dolmamış)──► onerilecek
                                                            │
                                             (PHP: gönderim BAŞARILI)
                                                            ▼
                                                        soruldu ─── yanıt yok ──► KALIR
                                                            │
                                    ┌───────────────────────┴──────────────┐
                               dilim adı yazdı                      "kalsın" yazdı
                                    │                                      │
                                    ▼                                      ▼
                                   yok                               reddedildi
                                    │                                      │
                                    └──────────► yok ◄───(Python: dilim DEĞİŞTİ)
```

Tüm gerekçeler `App\Enum\ZamanGuncellemeDurumu` docblock'unda.

### Üç karar, gerekçeleriyle

**1. Asimetri bilinçli.** Kabul eden ve açıkça reddeden öğrenciye tekrar sorulabilir, hiç yanıt
vermeyene ASLA. İkisi de katılım sinyali: reddeden okudu, düşündü, cevap verdi. Sessiz kalanı
tekrar dürtmek bu yeniden tasarımı doğuran şeyin ta kendisi olurdu.

**2. Mesafe kapısı KALDIRILDI.** Önce "ret yalnızca KARŞI dilime geçince yeniden kurulsun"
(çevrimsel mesafe 2) önerilmişti — dönem içi kaymanın %34,0'ının komşu dilime olduğu ölçümüne
dayanıyordu (§3.4). **Vardiya senaryosunda çürüdü: Sabah ↔ Gece mesafesi 1'dir** (Gece
22:00–09:00, saat ekseninde komşu); kapı gündüz/gece vardiyası arasında dönen öğrenciyi — en çok
ihtiyacı olanı — hiç sormamaya mahkûm ederdi.

**3. Tavan: dönem başına 2 soru**, sonuçtan bağımsız. Kalibre edilmiş eşik DEĞİL, beyan edilmiş
etik tavan (kategori H). **Tavanı güvenli kılan şey İP-H'dir:** iki kez kabul edip üçüncü kez
sapan öğrenciye sorulmaz, ama yetenek her mesajda ilan edildiği için dilimini kendi yazabilir.
Sıralamayı bu yüzden tersine çevirip İP-H'yi önce yaptık.

### İş bölümü ve iki koruma

**Python aday işaretler, PHP gönderim anında DOĞRULAR.** Python birim sayısını bilir (eşik), PHP
beyanı bilir (karşılaştırma). Öğrenci bayrak yazıldıktan sonra M1'den yeniden beyan etmiş
olabilir; bayatsa durum sessizce kapatılır ve **tavan sayacı harcanmaz**
(`sapma_bayati_kapatildi`).

**"Önce gönder sonra kaydet":** durum `soruldu`'ya ve sayaç 1'e, mesaj GERÇEKTEN gittikten sonra
geçer. Zamanlama anında yapılsaydı gönderilemeyen bir mesaj öğrencinin iki sorusundan birini
harcardı.

**Python'un yazma kuralı dar:** yalnızca `yok → onerilecek` ve `reddedildi → yok`. `soruldu`'ya
**asla** dokunmaz — dokunsaydı, her gece sıfırdan koştuğu için "bir kez sorulur" kuralı her gece
sıfırlanırdı.

### Dosya düzeyinde (yapıldı)

| Dosya | Değişiklik |
|---|---|
| `src/Enum/ZamanGuncellemeDurumu.php` | Dört durum + tüm gerekçeler |
| `migrations/Version20261231140000.php` | `zaman_guncelleme_durumu` ENUM · `zaman_onerisi_dilim` · `zaman_onerisi_sayisi` |
| `src/Entity/StudentProfile.php` | Üç alan + `columnDefinition` + üç geçiş metodu |
| `src/Enum/PreferredStudyTime.php` | `fromBaslangicSaati()` — kolonda saat duruyor, mesaj ADI söylüyor |
| `src/Enum/WhatsAppTemplate.php` | `gunluk_kontrol_sapma_v1` + buton listesi |
| `src/Service/EngagementFlowMessages.php` | `gunlukHatirlatmaSapma()` (3 parametre) + `zamanDilimiKalsin()` |
| `src/Command/EvaluateDailyTriggersCommand.php` | Üçüncü varyant + bayatlık doğrulaması + iki sayaç |
| `src/Command/DispatchScheduledMessagesCommand.php` | Gönderim sonrası `sapmaSorusuSoruldu()` |
| `src/Controller/WhatsAppWebhookController.php` | `"kalsın"` dalı; self-servis durumu da kapatıyor |
| `python/mesaj_zamanlamasi_dilim.py` | `sapma_durumlarini_yaz()` + `SAPMA_SORUSU_TAVANI` |
| `config/whatsapp/templates.json` | 3 yeni şablon (111 kayıt) |
| `tests/Webhook/SapmaOnerisiTest.php` | 7 test (ret, bağlamsız "kalsın", kabul, başka dilim, sayaç, buton, cümle içi) |

### Bayrak düzeltmesi — aynı iş paketinde çıktı

`sorma_onerisi` **beyanla karşılaştırma yapmıyordu**: yalnızca "≥ `SORMA_MIN_BIRIM` birim +
bireysel kademe" diyordu, yani anlamı *"sorulmaya DEĞECEK kadar verisi var"* idi. Raporlanan
**10.615** bu yüzden aday havuzuydu. Dört koşula çıkarıldı (+ beyan VAR + farklı dilim):
**10.615 → 3 öğrenci.**

Yanında sessiz bir tuzak kapandı: PHP enum'u `Öğle`, `dilim.py` ise `Öğleden sonra` diyor.
Eşleme olmasaydı **"Öğle" beyan eden her öğrenci sürekli sapma sanılır** ve her hafta gereksiz
soru üretilirdi.

## 9. İP-G · Dilim kararlılığı

**KARARLAŞTI — haftalık (pazartesi) güncelleme.** Gerekçe ve uygulama: T8; karar kaydı: `degisken_kararlari.md` md. Y4.

---

## 9b. İP-D2 · Gün ekseni: çalışılamayan günler (veto)

**Karar tarihi:** 2026-12-30 · **Durum:** ⬜ yazılmadı, form güncellendi

**Niçin:** gün ekseninde öğrencinin **hiç beyanı yoktu**. Anket yalnızca KAÇ gün sorduğu için
(*hangi* günler değil) gün seçimi %100 sistemin kararıydı — ve ölçüldü ki satırların yalnızca
**%16,9'u bireysel**, 4.–7. sıralar **hiç** bireysel değil, öğrencilerin **%57,3'ü** için liste
baştan sona popülasyon. Buna karşılık Günlük Kontrol mesajı *"bugün çalışma günlerinden biri"*
diye bir **iddia kuruyor** ve çoğu öğrenci için o iddianın dayanağı yok.

**Niçin "çalışabilirsin" değil "çalışamıyorum":** "hangi gün çalışabilirsin" bir NİYET sorusudur
ve iyimser cevap alır; "hangi gün çalışamıyorum" bir KISIT sorusudur (iş, vardiya, canlı ders) ve
öğrenci engellendiği günü müsait olduğu günden çok daha yüksek güvenle bilir. Ayrıca olumlu seçim
gözlem katmanını tamamen öldürürdü (beyan günleri belirler, gözlem süse döner) ve hedefleme
kalitesi analizini imkânsızlaştırırdı — veto ise **iş bölümü** kuruyor: öğrenci neyin imkânsız
olduğunu söyler, sistem kalanlar arasından seçer.

### Kurallar

| Durum | Sonuç |
|---|---|
| Veto 0–6 gün, uygun küme ≥ doz | Doz kadar gün, **uygun kümeden** seçilir |
| Veto 0–6 gün, **uygun küme < doz** | **Doz kapanır:** `etkin_doz = min(doz, 7 − veto)` — öğrenci kendi bıraktığı kadarını alır |
| **Veto = 7 gün** | **Doz kazanır,** veto yok sayılır **+ uyarı sayacı** |

Son satırın gerekçesi: doz zorunlu (en az 1 gün), veto isteğe bağlı — çelişkide zorunlu olan
kazanır. Mesaj istemeyenin kendi mekanizması var (`mesaj göndermeyi durdur`); anketten sessizce
susturulmamalı. **Ama bu bir beyanın üstüne gitmektir**, bu yüzden asıl koruma FORMDADIR:
*"En fazla 6 gün işaretleyebilirsiniz"* — çelişki hiç doğmaz. Koddaki kural savunma derinliğidir
ve sessiz kalmaz.

### Dosya düzeyinde

| Dosya | Değişiklik |
|---|---|
| `migrations/VersionXXXX.php` | `student_profile.calisilamayan_gunler JSON DEFAULT NULL` — `observed_days` ile aynı desen |
| `src/Entity/StudentProfile.php` | Alan + getter/setter. **Boş dizi ile `null` AYNI ŞEY DEĞİL:** `[]` = "kısıtım yok" (beyan edilmiş), `null` = soru yanıtlanmadı. Tezde ayrı raporlanır |
| `src/Service/MessageDispatchScheduler.php` | `kisisellestirilmisGunListesi()`: **önce vetolu günleri çıkar, SONRA doza göre kırp** — sıra önemli, tersi vetolu günü sayıya dahil eder |
| aynı dosya | `bugunGozlemGunuMu()` vetolu günde `false` dönmeli — Günlük Kontrol kanalının "bugün gidilsin mi" kararı |
| `src/Command/ImportYbsAnketiCommand.php` | Yeni sütun ayrıştırma (7 gün adı + "Kısıtım yok"); kural 2 ve 3 için uyarı sayaçları (`calisilamayanGunlerTumu`, `calisilamayanGunlerCelisik`) |
| `src/Service/ProfilDegisiklikGecmisi.php` | Gerekmez — veto dönem içinde değişmiyor (self-servisi yok, bkz. aşağıda) |
| Python gün modeli | **DEĞİŞMEZ.** Veto PHP tarafında bir gönderim süzgeci, kestirim değil; sıralamayı Python üretmeye devam eder |
| `tests/Service/MessageDispatchSchedulerTest.php` | Veto × doz çarpışması, yedi veto, boş dizi ↔ null ayrımı, sıra testi (önce çıkar sonra kırp) |

### Kapsam kararı — veto NEYİ susturuyor

Gün filtresi bugün **yalnızca Günlük Kontrol kanalına** uygulanıyor
(`MessageDispatchScheduler::hedefZaman()`); T1–T4, M1, hatırlatma ve Sınav Günü her zaman
bugünü hedefliyor (`hedefZamanBugun()`). Veto da **aynı kapsamda** kalır.

Bu formda SÖYLENENLE tutarlı olmalı: *"İşaretlediğiniz günlerde mesaj gönderilmez"* cümlesi
bugünkü hâliyle tetikleyicileri de kapsıyormuş gibi okunuyor. İki seçenek — **açık karar:**
(a) cümleyi daraltmak (*"günlük hatırlatma mesajı gönderilmez"*), ya da (b) vetoyu tüm
proaktif kanallara genişletmek. (b) daha dürüst ama T1'in (dönem başından ≥7 gün + hiç erişim
yok) vetolu güne denk gelmesi hâlinde tetikleyiciyi bir gün ötelemek gerekir.

### Self-servis YOK — bilinçli

Doz (1–7) ve dilim (Sabah/…) WhatsApp'tan değiştirilebiliyor; veto **değiştirilemiyor**. Gerekçe:
yedi gün buton olarak sunulamaz ve *"pazartesi, çarşamba"* gibi çoklu serbest metni ayrıştırmak,
tek kelimelik eşleşmenin güvenliğini kaybettirir. Kısıtlar da dönem içinde nadiren değişir.
**Sınırlılık olarak beyan edilir;** vardiyası dönem ortasında değişen öğrenci bunu güncelleyemez
(ama dilimini güncelleyebilir).

### Ölçüm tasarımına etkisi

Veto, gün hedefleme analizine **üçüncü bir kategori** ekliyor ve etki tahminindeki aşağı
yanlılığı azaltıyor:

| Mesajın düştüğü gün | Yorum |
|---|---|
| Öğrencinin kendi yüksek frekanslı günü (sıra 1–3) | en iyi hedefleme |
| Popülasyondan doldurulmuş gün (sıra 4–7) | zayıf hedefleme |
| **Vetolu gün — hiç mesaj gitmez** | hedefleme hatasının **yapısal olarak sıfırlandığı** küme |

**DİKKAT — doz dağılımı bu analizi belirliyor:** kırpma listenin BAŞINDAN yapıldığı için doz 1–3
iken mesajlar yalnızca bireysel günlere düşer (karşılaştırma yok), doz 7/boş iken öğrencinin
mesajsız hiçbir günü kalmaz (öğrenci içi kontrol yok). Temiz karşılaştırma yalnızca **doz 4–6**
aralığında mümkün. Bugün 53.420 öğrencinin dozu boş → üçüncü durumdayız (bkz. `TODO.md` Z6b).

### Formda yapılanlar (2026-12-30, TAMAM)

`Arastirma_Kayit_Formu_duzenlenmis_v12.docx`:

| # | Değişiklik |
|---|---|
| 1 | **Yeni Soru 6** — çalışılamayan günler; "Kısıtım yok" ayrı seçenek, en fazla 6 gün, ne yaptığını söyleyen ok satırı |
| 2 | Soru 5 → **(Tek seçim)** + ok satırı (*"Bu sayı, haftada kaç gün mesaj alacağınızı belirler"*) |
| 3 | Saat sorusu → **7**, **(Tek seçim)** *(çoklu seçim ifadesi kaldırıldı — model tek değer tutuyor)*, etiketler tasarımla hizalandı: `Sabah (09:00–12:00)`, `Gece ve erken sabah (22:00–09:00)` |
| 4 | Bölüm C/D numaraları 7→8, 8→9; girişte "8 kısa soru" → **9** |
| 5 | Girişteki *"belirledikleri gün ve saatlere uygun"* → *"belirttikleri zaman tercihlerine uygun"* — veto tasarımında öğrenci günleri SEÇMİYOR, imkânsızları işaretliyor; eski ifade karşılanamayan bir iddiaydı |

Randomizasyon cümlesi aynı gün **kullanıcı tarafından kaldırıldı** (form `KARARLAR.md`'nin
2026-11 kararıyla çelişiyordu: müdahale atamasında randomizasyon uygulanmıyor).

---

## 10. Tuzaklar ve çözümleri

Aşağıdakiler iş paketlerinin içinde işaretlendi; çözümleri burada.

**Durum (2026-12-31, koda karşı denetlendi):**

| # | Tuzak | Durum | Kanıt |
|---|---|---|---|
| T1 | Dondurulmuş geçmiş tablosu | ✅ | `dilim_tahmini_gecmisi.hesap_surumu` **ve** `gun_tahmini_gecmisi.hesap_surumu` var; varlık kontrolü, DELETE ve önsel sorgusu üçü de sürüme bağlı |
| T2 | `_yontem` anlam kayması | ✅ | ENUM dört kademeye genişledi, `columnDefinition` + migration birlikte; enum docblock'unda **tarihli** anlam kaydı |
| T3 | Dilim sınırları iki dilde | ✅ | Tek sahip `python/dilim.py`; PHP yalnızca dört saati biliyor. İki bekçi: `testBaslangicSaatleriPythonIleAyni()` + `kolon_bekcisi()` |
| **T4** | **Form etiketlerindeki görünmez karakterler** | ✅ **2026-12-31'de GERÇEKTEN YAŞANDI** — aşağıda |
| T5 | Serbest metin ↔ çıkış niyeti | ✅ | Sıra: çıkış `:437` → bayat çıkış `:456` → doz `:477` → **dilim `:503`**. Ayrıca `!$butonBasisiMi` kapısı ve "çıkış niyeti → null" testi |
| T6 | `etkinSaatHesapla()` imza değişimi | ✅ | İmza sadeleşti; iki çağıran güncellendi, `MessageDispatchSchedulerTest` runtime duman testi olarak yazıldı |
| T7 | Webhook'ta yeni dalın öncelik çakışması | ✅ | Dilim dalı dozun hemen ardında (`:503`), günlük sayaçtan (`:517`) ÖNCE — doz ile simetrik |
| T8 | Dilim kararsızlığı / flip-flop | ✅ | Haftalık yazım kapısı (`YAZIM_GUNU`), `--zorla` yalnızca yöntem geçişi için |

### T4 GERÇEKLEŞTİ — ve nasıl kaçtığı öğreticidir

2026-12-31'de form etiketleri tasarımla hizalanırken (`Sabah (06:00–12:00)` → `(09:00–12:00)`,
`Gece (22:00 sonrası)` → `Gece ve erken sabah (22:00–09:00)`) `fromAnketEtiketi()`'nin `match`
bloğu **güncellenmedi**. Sonuç: formun beş etiketinden **ikisi çözülemez** hâle geldi. İçe
aktarımda `tryFrom()` null döner, uyarı sayacı artar ve **öğrencinin beyanı sessizce kaybolur** —
2026-12-08'de bir kez yaşanmış hatanın birebir aynısı.

**Bekçi testi vardı ama kaçırdı.** Test o sırada yalnızca ESKİ etiketleri sayıyordu, dolayısıyla
form değişince de **yeşil kaldı**. Örnek bir etiketi çivilemek yetmiyormuş.

**Düzeltme:** (a) güncel etiketler `match` bloğuna eklendi, eskiler geriye dönük içe aktarım için
korundu; (b) test artık **formun beş etiketinin TAMAMINI** sayıyor + enum sayısıyla karşılaştırıyor
(`assertCount`), yani yeni bir dilim eklenip etiket tablosu unutulursa da düşüyor.

**Ders, T4'ün özgün çözümünden daha dar:** bekçi testi örnekleme yapmamalı, **kümenin tamamını**
saymalı. Aynı ders T3'ün iki bekçisi için de geçerli — onlar dört değerin tamamını sayıyor, bu
yüzden kaçmadılar.

### T1 · Dondurulmuş geçmiş tablosu (İP-A)

**Tuzak.** `gecmis_donem_var_mi(conn, yil, donem)` o dönem için **herhangi bir satır** varsa
`true` döner ve hesabı atlar (*"tarihte kalmış bir dönem bir daha değişmez"*). Dilim yöntemine
geçilince kayıtlı satırlar **eski yöntemle** (sürekli saat) üretilmiş kalır, kendiliğinden
düzelmez, ve harman/zincir eski ile yeniyi karıştırır.

**Çözüm — ayrı tablo + sürüm kolonu.** İkisi birlikte:

1. **Ayrı tablo:** `dilim_tahmini_gecmisi`. Emsal zaten var — gün modeli kendi tablosunu
   kullanıyor (`gun_tahmini_gecmisi`), veri şekli farklı olduğu için. Böylece
   `saat_tahmini_gecmisi`'ne hiç dokunulmaz; geçiş dönemi boyunca ikisi yan yana durabilir.

   ```
   dilim_tahmini_gecmisi
     PK (ogrenci_no, yil, donem, faz, hesap_surumu)
        n_birim             int
        tahmini_dilim       varchar(16)
        yontem              varchar(32)
        hesaplanma_tarihi   datetime
   ```

2. **Sürüm kolonu:** `hesap_surumu`. Varlık kontrolü artık
   `WHERE yil=? AND donem=? AND hesap_surumu=<güncel>` sorar. Yöntem değişince sürüm artırılır,
   eski satırlar **silinmeden** yok sayılır, yeni satırlar hesaplanır. Bir dahaki yöntem
   değişikliği de aynı mekanizmayla çözülür.

**Niçin `TRUNCATE` değil:** silme, eski yöntemin ne ürettiğinin kaydını yok eder; ayrıca
yeniden hesap yarıda kalırsa elde hiçbir şey kalmaz. Sürüm kolonu ikisini de önler.

---

### T2 · `_yontem` anlam kayması (İP-A, İP-B)

**Tuzak.** `observed_time_window_*_yontem` bugün *"n ≥ `MIN_FAZ_GOZLEM_ESIGI` (4), λ
formülünden"* demek. Dilim tasarımında anlamı *"zincirin hangi kademesi ürettiyse"* olacak.
**Aynı kolon, aynı iki değer, farklı anlam** — altı ay sonra kimse çözemez.

**Çözüm — aşırı yüklemek yerine kümeyi genişletmek.**

1. `GozlemYontemi` enum'una kademeler **açıkça** eklenir; mevcut iki değer yeniden
   tanımlanmaz:

   | Değer | Zincir kademesi |
   |---|---|
   | `secenek_b_bireysel` | [A] bu dönem, **bu fazdaki** dilim |
   | `secenek_b_donem` *(yeni)* | [A] bu dönem, **diğer fazlardan** dilim |
   | `secenek_b_onceki` *(yeni)* | [B] geçen yılın aynı dönemi |
   | `secenek_a_fallback` | [C] popülasyon dilimi / varsayılan |

2. Enum kolonu olduğu için **migration + `columnDefinition` dizgisi** birlikte güncellenir
   (CLAUDE.md kuralı; bu projede üç kez sessizce sapmış).

3. Enum docblock'una **tarihli** not: *"2026-12-30'a kadar bu alan 'n ≥ 4 (λ formülü)' anlamına
   geliyordu; o tarihten sonra zincir kademesini gösterir."* Eski veriyi okuyan biri hangi
   anlamla karşı karşıya olduğunu bilsin.

4. `student_profile`'daki değerler **her gece üzerine yazıldığı** için eski anlamlı satırlar bir
   gecede temizlenir. Geçmiş tablosundakileri T1'in sürüm kolonu ayırır.

---

### T3 · Dilim sınırlarının iki dilde durması (İP-A, İP-B)

**Tuzak.** Sınırlar hem Python'da (hesaplamak için) hem PHP'de (karşılaştırmak için) durursa
saparlar. CLAUDE.md: *"elle yazılmış dizgiler sessizce kaynağından sapıyor — üç sapma bulundu,
biri veri kaybı riskiydi."*

**Çözüm — üç katman.**

1. **PHP sınırları hiç bilmez.** Yalnızca dört **başlangıç saatini** bilir
   (`PreferredStudyTime::baslangicSaati()`) ve iki saati doğrudan karşılaştırır. "13:30 hangi
   dilime düşer" sorusunu hiç sormaz. Ortak sözleşme dört *aralık* değil dört *saat* olur.

2. **Python içinde tek sahip: üretim modülü.** Sınırlar `mesaj_zamanlamasi_pipeline-v2.py`'ye
   (ya da ortak bir üretim modülüne) taşınır; `python/kalibrasyon/_ortak.py` **oradan import
   eder**. Yön önemli: kalibrasyon, üretimin ne yaptığını ölçer — tersi değil.

3. **İki ucuz bekçi testi**, her biri kendi dilinde, dört değere **harfiyen** çivilenmiş:
   - PHP: `baslangicSaati()` tam olarak 09:00 / 12:00 / 17:00 / 22:00 döndürüyor mu
   - Python/SQL: `observed_time_window_*` kolonlarında bu dört değerden başkası var mı
     (gecelik koşumdan sonra bir sağlama sorgusu)

   İkisi birlikte, hangi taraf saparsa sapsın yakalar.

---

### T4 · Form etiketlerindeki görünmez karakterler (İP-D)

**Tuzak.** Form etiketlerinde **kırılmaz boşluk (U+00A0)** ve **en dash (U+2013)** var. Düz
boşluk/tire ile karşılaştırma **sessizce** başarısız olur — kodda kayıtlı, bir kez yaşanmış
(*"tercih sessizce HİÇ kaydedilmiyordu, yalnızca bir uyarı sayacı artıyordu"*).

**Çözüm.**

1. `anketNormalize()` ikisini de düzleştiriyor — **`fromButonMetni()` de onu kullanacak**
   (zaten İP-C'nin işi).
2. Test verisi **elle yazılmayacak**: ya kaçış dizileriyle (`"Sabah (09:00\u{2013}12:00)"`) ya
   da docx'ten programatik okunarak. Elle yazılan bir tire testi yanlış yere geçirir.
3. Ek test: docx'teki **her seçenek** `fromAnketEtiketi()` ile çözülüyor mu — biri `null`
   dönerse test kırmızı.

---

### T5 · Serbest metin ile çıkış niyetinin çakışması (İP-C, İP-H)

**Tuzak.** Öğrenci serbest metin yazabildiğinde, bir dilim adı başka bir anlama gelen bir
dizgiyle çakışabilir. Bu projede aynı dizginin iki anlama gelmesi **defalarca** hataya yol açtı
(`CikisOnayi::BUTONLAR`'ın düz "Evet"/"Hayır" kullanmama gerekçesi).

**Çözüm.**

1. **Sıra doğrulanır:** webhook'ta çıkış niyeti dalı, akış adımı yönlendirmesinden **önce**
   çalışıyor. Bu kodda zaten böyle — test ile **çivilenir**.
2. **Kesişim testi:** `DURDURMA_NIYETI` dizgileri ile dilim varyant listesi arasında kesişim
   olmadığını doğrulayan bir test. Proje bu deseni zaten kullanıyor — `DURDURMA_NIYETI` keyfî
   bir liste değil, `FlowStep::cases()` üzerinden buton kümelerinden **türetiliyor**. Aynı
   türetme dilim varyantları için de yapılır.
3. Negatif test: `"mesaj göndermeyi durdur"` bir dilime **çözülmemeli**.

---

### T6 · `etkinSaatHesapla()` imza değişimi (İP-B)

**Tuzak.** İmza değişince çağıranlar kırılır; `php -l` bunu yakalamaz.

**Çözüm — kan kaybını daraltmak.**

1. **Genel `etkinSaat(StudentProfile, Phase, $simdi)` imzası KORUNUR.** Yalnızca ham değerlerle
   çalışan çekirdek (`etkinSaatHesapla()`) değişir. Böylece çağıranların çoğu hiç dokunulmaz.
2. Çekirdeğin tek çağıranı var — değiştirip `grep -rn "etkinSaatHesapla" src/ tests/` ile
   doğrulanır.
3. `lint:container` + `phpunit` + **runtime duman testi** (CLAUDE.md: `php -l` yetersiz).

---

### T7 · Webhook'ta yeni dalın öncelik çakışması (İP-E)

**Tuzak.** Gelen mesaj yoluna yeni bir dal eklemek, öğrenciyi bir akışın ortasındayken araya
giren bir soruyla karşılaştırabilir.

**Çözüm — soru EN SONA konur, üç guard ile.**

```
gelen mesaj
  1. çıkış niyeti mi?            → evet: çıkış dalı, BİTER
  2. pendingFlowStep var mı?     → evet: akış yönlendirmesi, BİTER
  3. gün sayısı (doz) talebi mi? → evet: doz güncelleme, BİTER
  4. dilim talebi mi? (İP-H)     → evet: dilim güncelleme, BİTER
  5. zaman_guncelleme_durumu = 'onerilecek' ve yukarıdakilerin hiçbiri değilse
                                 → SORUYU GÖNDER
```

Yani soru *"başka hiçbir şey eşleşmedi ve bayrak kurulu"* durumunda gider. Doz
güncellemesindeki `pendingFlowStep === null` guard'ının aynısı kullanılır.

**Test:** akışın ortasındaki öğrenci (ör. `ZamanGunSaatiBekleniyor`) bayrak kurulu olsa bile
soruyu **almamalı**.

---

### T8 · Dilim kararsızlığı / flip-flop (İP-G)

**Tuzak.** Dilim her gece yeniden hesaplanırsa, beyanı olmayan öğrencinin saati haftadan haftaya
5 saat zıplayabilir. Bugünkü kod riski biliyor ama ertelemiş.

**KARAR (2026-12-30): haftalık güncelleme.** `observed_time_window_*` yalnızca **pazartesi**
yazılır. Reddedilen seçenekler: histerezis (b) — ek parametre getirir ve "ne zaman değişti"
sorusunu takvimden okunamaz hâle getirir; dondurma (c) — dönem içinde gerçekten değişen deseni
kaçırır.

#### Gerekçe

**1. Değişimin üçte ikisi gürültü, gerçek değişim değil** (planın §3.4, TABLO 3). Dönem içinde
öğrencinin modal dilimi %55,1 aynı kalıyor, %34,0 **komşu** dilime, yalnızca %10,9 **karşı**
dilime kayıyor. Dilim sınırları keyfî kesme noktaları olduğu ve modal dilim etkinliğin yalnızca
%48'ini kapsadığı için (F1), komşu kaymaların büyük kısmı kestirim gürültüsüdür. Gecelik yazım
bu gürültüyü **doğrudan öğrencinin telefonuna** taşır; haftalık yazım onu bir hafta boyunca
biriken veriyle bastırır.

**2. Oynaklık dönemin başına yığılmıştır ve orada zaten düzeltilemez.** Modal dilim, faz
boyunca **kümülatif** birim sayımından çıkar (F2b): 2 birimden 3'e geçmek dilimi çevirebilir,
40'tan 41'e geçmek çeviremez. Yani flip-flop riski tam olarak verinin en ince olduğu pencerede
yoğunlaşır — ve F9 gereği o pencere kısa değildir: ilk üç hafta öğrencilerin %99'unun hiç
erişimi yoktur, 8. haftada bile %52,4'ünün yoktur. Haftalık yazım, en çok oynadığı dönemde
değişim sayısını yedide bire indirir.

**3. Ölçülebilir tavan.** 14 haftalık dönemde bir öğrencinin gönderim saati gecelik yazımda
**en fazla ~98 kez**, haftalık yazımda **en fazla 14 kez** değişebilir. Tasarımın vaadi
"senin saatinde yazıyoruz"dur; haftada birden sık değişen bir saat o vaadi taşımaz.

**4. Kadans hizası.** Haftalık tetikleyici tavanı **sabit 1**'dir ve pazartesi kadansıyla
çalışır; `observed_days` da zaten haftalık mantıktadır. Saat de pazartesi yazılırsa üç eksen
(hangi gün · kaç mesaj · hangi saat) **aynı takvim biriminde** değişir ve "bu hafta şöyle"
denebilir hâle gelir. Gecelik yazımda saat, mesajın kendisinden daha sık değişirdi.

**5. Popülasyon tarafında zaten sorun yok — risk bireysel tarafta.** Popülasyon diliminin
liderliği 51 kesitte **hiç değişmedi** — 20 haftalık kümülatif + 3 faz toplamı + 28
faz-içi günlük kesit (planın §2.4; `degisken_kararlari.md` md. 10). Dolayısıyla haftalık yazım popülasyon
yedeğinde hiçbir şeyi kaçırmaz; yalnızca bireysel kestirimin oynaklığını keser — ki tuzak da
oradadır.

**Bedeli (beyan edilir).** Gerçekten değişen bir desen gönderime **en fazla 6 gün** gecikmeli
yansır. Beklenen maliyet küçüktür: TABLO 3'e göre gerçek desen değişikliği (karşı dilime geçiş)
dönem içinde yalnızca %10,9 oranında görülmektedir, ve 6 günlük gecikme dönem ölçeğinde
(14 hafta) ihmal edilebilirdir.

#### Uygulaması

Gecelik iş **hesaplamaya her gün devam eder** (hesap taze kalsın; `ogrenci_erisim_ozeti`
zincirinin sırası bozulmasın), ama `student_profile.observed_time_window_*`'a **yalnızca
pazartesi** yazar. İki seçenek var, ikincisi tercih edilir:

| | Nasıl | Değerlendirme |
|---|---|---|
| (i) Cron'u haftalığa çekmek | `docker/python/crontab:21` → `40 1 * * 1` | Basit, ama hesap da haftalık olur — ara günlerde tablo bayatlar ve denetlenemez |
| **(ii) Betiğin içinde yazım kapısı** | `mesaj_zamanlamasi_hibrit.py` her gün koşar, yazımı pazartesi dışında atlar | **Tercih.** Hesap her gün üretilir ve loglanabilir; yalnızca `UPDATE` pazartesiye bağlıdır |

**Sıralama tuzağı yok:** `mesaj_zamanlamasi_hibrit.py` **01:40**'ta, tetikleyici değerlendirici
**02:30**'da koşar (`docker/python/crontab:21`, `docker/php/crontab`). Pazartesi yazılan değer
aynı sabah 50 dakika sonra okunur; bir hafta gecikmez.

**Dönem başı istisnası:** ilk yazımın pazartesiye kadar beklememesi gerekir, yoksa dönemin ilk
günlerinde kolon boş kalır ve `VARSAYILAN_SAAT` devreye girer. Kapı, **kolon boşken** (ilk
yazım) gün gözetmeksizin yazmalı; kısıt yalnızca **değişikliklere** uygulanır.

**Doğrulama:** dönem simülasyonunda aynı öğrencinin `observed_time_window_normal` değerinin
dönem boyunca kaç kez değiştiği sayılmalı — tavan 14 olmalı, ve pazartesi dışında **sıfır**
değişim görülmeli.

---

## 11. Her değişiklikten sonra — zorunlu doğrulama

CLAUDE.md'nin kuralları, bu iş için somutlaştırılmış hâliyle:

1. `php -l` + `php bin/console lint:container`
2. **Runtime duman testi — `php -l` YETERSİZ.** Boş `match` ve eksik dizi anahtarı sözdizimsel
   olarak geçerlidir, ancak çağrıldığında patlar
3. **Enum değiştiyse** `StudentProfile`'ın `columnDefinition` dizgisi de güncellenmeli
4. `vendor/bin/phpunit` (şu an 103 test)
5. **Senaryo betikleri** — S3 (persona/yaş) ve zaman önceliği için **yeni bir senaryo
   gerekiyor**; `senaryo-test-plani.md`'de zaman önceliği senaryosu **yok**
6. `/tutarlilik` — doküman iddiası etkilendiyse

**Şablon sürümü:** bu işin hiçbir parçası proaktif şablon gövdesini değiştirmiyor (hepsi
reaktif mesaj). **Tek istisna:** saat self-servisinin Günlük Kontrol gövdesinde ilan edilmesi
seçilirse altı şablonda sürüm yükseltmesi gerekir.

---

## 12. Kod dışı — aynı anda güncellenecekler

| Hedef | Ne |
|---|---|
| `KARARLAR.md` | Tek bir 2026-12-29/30 günlük girdisi: on iki değişken kararı |
| `reports/method.md` | §1.3 (kişiselleştirme eksenleri) · §1.4 (sabit envanteri) · §5.2 · §7.1–7.3 · §7.6–7.8 (kapandı) · §8 (kategori dağılımı: I 9 → 3) · §9 (yeniden üretilebilirlik haritası) |
| `Zamanlama_Kisisellestirme_Karar_Mantigi.docx` | **Baştan yazılacak** — bu mantığın ana belgesi |
| `CLAUDE.md` | Karar tablosuna dilim satırı |
| `senaryo-test-plani.md` | Zaman önceliği senaryosu eklenecek (bugün yok) |
| `TODO.md` | Aşağıdaki açık maddeler |

---

## 13. Bu işin dışındaki açık maddeler *(oturumda çıktı, kayıt için)*

1. `python/kalibrasyon/` **commit edilmeli** — bu oturumda iki betik zaten kayboldu
2. ~~`_sim_q_esik.py:89` → `AKTIF_DONEM = None`~~ → ✅ **KAPANDI (2026-12-31):** betik silindi; `Q_ORANI` zaten tasarımdan çıkmıştı (zincir harmanı kaldırdı)
3. ~~`_sim_n_esik.py` kalıcı statüye alınmalı~~ → ✅ **KAPANDI (2026-12-31):** betik **silindi**,
   çünkü ürettiği sabiti yalnızca emekli saat modeli kullanıyordu. Aynı ilke hâlâ yürürlükte ve
   `kalibrasyon/gun_esik.py`'ye uygulandı: o da "geçici deneme" diyordu, bozuktu, onarıldı ve
   kalıcı statüye alındı
4. λ = 0,70'in **konvansiyon** olduğu `method.md` §4.1'de beyan edilmeli
5. `saptanabilir_etki.py`: `HAVUZ` argüman olsun + `n1+n2 > HAVUZ` satırları "uygulanamaz"
   işaretlensin
6. Dönem etiketleri temizliği: pilot `(2026, 2)` olmalı; orada 40 satırlık duman testi var,
   sentetik veri `(2027, 1)`'de
7. **Pilot öncesi DB temizliği:** 53.430 öğrenci `silence_until='2028-12-31'`,
   `ogrenci_erisim_ozeti` baştan sona 20 — bu hâlde dönem başında kimseye mesaj gitmez
8. ISO hafta sayacı + tavan dışı hatırlatma → günler arası birikme; `ogrenci_haftalik_yuk.py`
   ile ölçülsün
9. WhatsApp günlük gönderim kademesi 1000+ öğrencide doğrulanmalı
10. `TriggerMessageCatalog` docblock'u hâlâ "6 persona" diyor, dizilerde üç kademe var
11. T3/T4 üretici betikleri **kayıp** — `method.md` §7.9 borcu açık kaldı
