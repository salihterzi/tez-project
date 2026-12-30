# TODO

## 🕐 Zamanlama dilim tasarımı — 2026-12-30

| # | İş | Durum |
|---|---|---|
| ~~Z1~~ | ✅ **TAMAM (2026-12-30)** — imaj kuruldu, konteyner recreate edildi, cron doğrulandı. ~~`docker compose build python` GEREKLİ~~ — `docker/python/crontab` güncellendi ama imaja gömülü (`Dockerfile:105-109`). Yapılmadan konteynerdeki cron hâlâ **emekli** `mesaj_zamanlamasi_hibrit.py`'yi çağırır ve `observed_time_window_*`'a dakika hassasiyetli değerler yazar. Doğrulandı: `docker compose exec python grep -c dilim /etc/crontabs/root` → eşleşme yok. | **acil** |
| ~~Z2~~ | ✅ **TAMAM (2026-12-30)** — `--zorla` koşuldu, 53.431 satır güncellendi, bekçi sorgusu temiz; pencere dışı öğrenci 5.257 → **0**. ~~Yöntem geçişi elle tetiklenmeli~~ — üretim kolonlarında hâlâ eski yöntemin değerleri var (15:47, 13:49 …). Haftalık kapı "kolon boş mu" diye bakıyor, "hangi yöntemle üretilmiş" diye değil. Bir kez: `docker compose exec python python mesaj_zamanlamasi_dilim.py --zorla`. Sonra bekçi sorgusu temiz çıkmalı. | **acil** |
| Z3 | **`python/betikler/` + `python/dilim.py` + `python/mesaj_zamanlamasi_dilim.py` commit edilmeli** — bu oturumda iki betik zaten untracked oldukları için kayboldu. | **acil** |
| Z4 | **İP-E (sapma varyantı) yazılmadı** — SIRALAMA TERSİNE ÇEVRİLDİ (2026-12-30): kalıcı not (Z5) hem daha geniş kapsamlı hem çok daha ucuz olduğu için önce o yapıldı. Tasarımı karara bağlandı: soru dönemde en fazla 2 kez, kabul ederse yeniden kurulur, reddederse dilimi değişince yeniden kurulur, yanıt vermezse bir daha sorulmaz; üç yeni kolon + üç yeni şablon gerekiyor. — `zaman_guncelleme_durumu` kolonu yok. Öneri bayrağı hesaplanıyor ama yalnızca ekrana yazılıyor: koşumda **10.615 öğrenci** eşiği geçti (n ≥ 10, normal_hafta). Bu akış olmadan "ezme yerine öneri" tasarımının ÖNERİ yarısı eksik. | yapılacak |
| ~~Z5~~ | ✅ **KOD TAMAM (2026-12-30)** — self-servis dalı, ayrı oturum bayrağı, kaynak ayrımı, `YanitTipi::DilimAdi`, 9 uçtan uca test. **AMA ŞABLONLAR META'YA GÖNDERİLMEDİ.** | kısmi |
| **Z5b** | **Altı şablon Meta'ya yüklenmeli** — `gunluk_kontrol_duz_v4_{gy,yy,iy}` ve `gunluk_kontrol_ovgu_v5_{gy,yy,iy}`. `templates.json`'a eklendi (108 kayıt) ama `app:create-templates` ÇALIŞTIRILMADI: Meta'da kalıcı değişiklik. Onay PENDING bekleyecek; onaylanmadan Günlük Kontrol kanalı **gönderemez** (kod `_v4`/`_v5` adını kullanıyor, Meta'da henüz yok). Eski `_v3`/`ovgu_v4` SİLİNMEMELİ (ad 4 hafta kilitli). | **acil** |
| **Z5c** | **Zorluk notu çakışması izleniyor** — `logger->warning` kondu: not adımı açıkken tam metin dilim adı gelirse düşer. Pilotta düşerse yönlendirme kuralı yazılacak, düşmezse hiç yazılmayacak. | izlenecek |
| Z6 | **İP-D (anket formu hizalaması)** — form "Sabah (06:00–12:00)" diyor, tasarım 09:00–12:00. Beyan esas olduğu için öğrencinin ne beyan ettiğini doğru bilmesi gerekiyor. Etik kurul dosyası kapanmadan. | yapılacak |
| Z6b | **Doz boşken 7 gün bir KARAR DEĞİL, yan ürün** — `kisisellestirilmisGunListesi()` kırpma yapmıyor ve gün modeli herkese 7 günü yazıyor, yani anketi doldurmamış öğrenci Günlük Kontrol'ü HER GÜN alıyor. Haftalık tetikleyici tavanı sabit 1 iken orantısız. Varsayılan beyan edilsin (3 gün gibi) ya da bilinçli olarak 7'de bırakılsın — ama karar olarak kayda geçsin. | karar bekliyor |
| Z7 | **Gün modeli sınav günlerinden etkileniyor mu** — `mesaj_zamanlamasi_gun_hibrit.py` aynı `oznitelik_olustur()`'u kullanıyor ama `sinav_gunlerini_haric_tut` geçmiyor (varsayılan `False`, davranış değişmedi). Sınav günü yoğunluğu gün dağılımını da kaydırıyor olabilir; ölçülmeli. | karar bekliyor |
| Z8 | **İP-F'in yan etkisi tezde raporlanmalı** — sınav günleri elenince dönemde hiç birimi olmayan öğrenci 3.991'den **6.393'e** çıktı (%7,5 → %12,0). Yalnızca sınav günlerinde etkinliği olan ~2.400 öğrenci kişiselleştirmeyi tamamen kaybediyor. Alternatif (sınav günü verisini son çare olarak kullanmak) değerlendirilmedi. | yazılacak |
| Z9 | **`saat_tahmini_gecmisi` artık yazılmıyor** — tek yazıcısı emekli betikti. Tablo duruyor ve (2027,1) için kaynağı silinmiş 160.293 satır taşıyor. Yeni tablo `dilim_tahmini_gecmisi` `hesap_surumu` ile sürümlü. Eski tablo arşivlenecek mi, bırakılacak mı? | karar bekliyor |
| Z10 | **`GECMIS_BIRAKMA_ESIGI` pilotta işlevsiz kalabilir** — yalnızca geçen yıl kaydı olan öğrencilerde iş görür; koşumda **0 öğrenci** devralınabilir kayıt taşıyordu ((2023,2) verisi yok). Şubat–Haziran 2026 verisi (veri talebi kalem 1) gelmezse zincir fiilen dört kademeye iner. | izlenecek |
| Z12 | **`yedek_saat_20261230` tablosu** — geçiş öncesi değerlerin yedeği; Doctrine'in bilmediği bir tablo. Doğrulama bitti, bırakılacak mı düşürülecek mi? | karar bekliyor |
| Z11 | **`dilim_esigi.py` / `dilim_kayma.py` kalibrasyon statüsünde** — cron'a girmez, üç kez koşar (şimdi, 2026 verisi gelince, pilot bitince). `SORMA_MIN_BIRIM` ve `GECMIS_BIRAKMA_ESIGI` elle taşınır; iki yerde elle tutulan değer = sapma riski. | kural |

---

## ⏳ Takip bekleyen — 2026-11-10

| # | İş | Durum |
|---|---|---|
| 0 | ~~**`tanitim_t0_v3_{gy,yy,iy}`**~~ → **TAMAMLANDI (2026-12-10).** Üç şablon Meta'da **APPROVED**. Kod zaten `_v3`'ü kullanıyor, buton tek (`Tamam`), çıkış ifadesi `mesaj göndermeyi durdur`, geçici dallar silinmişti. `app:send-tanitim` artık şablon tarafından engellenmiyor — **ama #16 (webhook aboneliği) çözülmeden T0 gönderilmemeli.** | ✅ |
| 1 | **`tanitim_t0_v2_{gy,yy,iy}` onayı** — Meta'da PENDING. Onaylanmadan `app:send-tanitim` çalışmaz. `tanitim_t0_v1` silindiği için geri dönüş seçeneği YOK; beklemek gerekiyor. | bekliyor |
| 2 | **Meta jetonu KALICI hâle getirilmeli — pilot tarihi yüzünden sert kısıt.** Mevcut jeton 2027-02-06'da doluyor, dönem 2027-02-23'te başlıyor: 14 haftalık pilot bu jetonla başlatılamaz bile. Kalıcı çözüm: Business Settings → System Users → yeni system user → bu WABA'ya (`1711564713880136`) ve app'e (`1089961696864700`) varlık izni → Generate New Token → **Expiration: Never** + `whatsapp_business_messaging` ve `whatsapp_business_management` izinleri. API'den yapılamıyor: mevcut jetonda `business_management` izni yok. | acil |
| 3 | **Jeton bitişini haber veren kontrol yok** — dispatcher hatayı loglayıp geçiyor. Basit bir sağlık kontrolü gerekiyor. | yapılacak |
| 4 | ~~`gunSayisiGuncellendi()` metni~~ → **TAMAM (2026-11-10)**: "çalışma günü sayısı" oldu; `templates.docx` Bölüm 6 da hizalandı. Kalan kısım da **KAPANDI (2026-12-28)**: `gunluk_kontrol_duz_v3_*` zaten "çalışma günlerinden biri" diyor; `ovgu` ise `_v4`'e çıkarıldı (metin, ölçtüğü tek olaya indirildi — bkz. `KARARLAR.md` 2026-12-28), 3 yeni şablon Meta'da PENDING. | ✅ |
| 5 | **Öğrenci 2572'nin profili kirli** — 2026-11-10 12:45'te beklemiş T2 mesajı gönderildi; `pending_flow_step = TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR`, haftalık sayaç 1/1. Senaryo testlerinden önce sıfırlanmalı (bkz. `senaryo-test-plani-20261107.md` temizlik adımları). | yapılacak |
| 6 | **Kuyruk temizliği, jeton yenilemeden ÖNCE yapılmalı** — `crond` konteynerde çalıştığı için jeton geçerli olduğu anda birikmiş ne varsa gider. Bu kez 5 gün gecikmiş bir mesaj kullanıcının telefonuna gitti. | kural |
| 7 | **Nahum-Shani (2018) ve Venkatesh (2003)** — `Degerlendirme_Tasarimi.docx` kaynakçasında anılmıyorlar; atıf verilecek mi, çıkarılacak mı? | karar bekliyor |
| 8 | **`ogrenci.cinsiyet`** — toplanıyor ama persona hesabında kullanılmıyor. Etik başvurusunda veri minimizasyonu gereği gerekçelendirilecek mi, toplanması bırakılacak mı? | karar bekliyor |
| 9 | **`Tez.docx` yer tutucuları** — tez adı, program (Yüksek Lisans / Doktora), danışman adı, ay-yıl; ayrıca Üretken Yapay Zekâ Beyanı'ndaki "yararlanılmayan alanlar" satırı gözden geçirilmeli. | yapılacak |
| 10 | **Anket formu yeniden gözden geçirilmeli** — Soru 8 2026-11-11'de kayıt motivasyonuna çevrildi. Form hâlâ taslak (kendi notu: "soru ifadeleri, seçenek sırası ve dipnot kaynakları araştırmacı tarafından gözden geçirilecek"). Ayrıca Bölüm D'nin eski adı "Hedef ve Motivasyon"du, artık "Kayıt Motivasyonu" — formdaki `personal_goal_text` (serbest metin, opsiyonel) alanı duruyor, hâlâ gerekli mi? | karar bekliyor |
| 11 | **`columnDefinition` ↔ DB enum denetimi periyodik olmalı** — 2026-11-11'de üç sapma bulundu, biri veri kaybı riskiydi (`preferred_study_time` entity'de 'Gece' diyordu, DB'de 'Öğle' ve 3 kayıt kullanıyordu). Enum değeri değiştiren her kararda `StudentProfile`'ın dizgisi de güncellenmeli. | kural |
| 12 | ~~Kayıp dosyalar~~ → **KISMEN TAMAM (2026-11-11)**: senaryo test planı `senaryo-test-plani.md` olarak yeniden yazıldı (6 süit, 35 senaryo, 9 ortam tuzağı) ve koşum betikleri `test-senaryolari/` altına kalıcı hâle getirildi. Hâlâ kayıp: `persona-sadelestirme-plani.md`, `t0-tanitim-senaryosu.md`, `6-ekim-changelog.md` ve iki `arsiv/` yedeği — bunların içeriği KARARLAR.md'de özetli, yeniden yazılmaları gerekmiyor. **Ders: untracked dosyalar kayboluyor; yeni .md'ler commit edilmeli.** | ✅ / kısmi |
| 13 | **Jeton bir günde öldü** — 2026-11-10'da yenilenen jeton 2026-11-11 12:00'de yine `code 190` verdi. Kısa ömürlü bir jeton kullanılıyor. #2 (System User token) artık ACİL: bu gidişle her gün yenilemek gerekiyor ve her yenilemede birikmiş kuyruk gidiyor. | acil |
| 14 | **Gece cron'u boşa mesaj üretiyordu** — `ogrenci_erisim_ozeti` 2025 verisinden üretildiği için `son_erisim_tarihi` yüzlerce gün eski → T2 herkes için tetikleniyor; 02:30 job'ı her gece telefonlu 10 öğrenci için mesaj kuyruğa atıyordu. **Mitigasyon uygulandı:** tüm profillere `silence_until='2027-02-22'` yazıldı (dönem başında kendiliğinden kalkar), evaluator artık sıfır satır üretiyor. Pilot öncesi gerçek öğrenci verisi geldiğinde bu susturma kaldırılmalı. | ✅ mitige |
| 15 | ~~**WABA değişti — 93 şablon yeniden oluşturulacak**~~ → **TAMAMLANDI (2026-12-10).** 93 şablon 2026-12-08'de yüklendi, 2026-12-10 itibarıyla Meta'da **98/98 APPROVED** (93 bizim + Meta'nın 5 örneği). Kodun ihtiyaç duyduğu 93 proaktif şablonun tamamı onaylı. `WHATSAPP_WABA_ID` = `1711564713880136`. | ✅ |
| 16 | ~~**Webhook aboneliği**~~ → **TAMAMLANDI (2026-12-10).** `POST /1711564713880136/subscribed_apps` → `{"success": true}`. WABA artık iki uygulamaya abone: bizim app (`1089961696864700`) + Meta'nın `WA DevX Webhook Events 1P App`'i (zararsız, panelin test aracı). Doğrulama zinciri uçtan uca test edildi: doğru verify token ile challenge geri döndü (`DUMAN-TESTI-42`), yanlış token `Forbidden` aldı. | ✅ |
| 17 | **Callback URL hâlâ ngrok dev tüneli** (`unreined-amorally-idella.ngrok-free.dev/webhook/whatsapp`). 2026-12-10: tünel ayakta ve doğrulama çalışıyor, yani kısa vadede engel değil. Prod alanı (`kym.anadolu.edu.tr/webhook/whatsapp`) da yanıt veriyor (403 = denetleyici ayakta), yani geçiş artık panelde tek ayar: Webhooks → callback URL + prod'un `WHATSAPP_VERIFY_TOKEN`'ı. Pilot öncesi yapılmalı — ngrok tüneli kapanırsa gelen mesajlar sessizce kaybolur. | yapılacak |
| 18 | **Jeton uzun ömürlüye çevrildi (2026-12-08)** — `fb_exchange_token` ile kısa ömürlü kullanıcı jetonu ~60 günlüğe çevrildi: yeni bitiş **2027-02-06 12:31** (izinler korundu, WABA erişimi doğrulandı). **AMA dönem 2027-02-23'te başlıyor** (`term_phases`), yani bu jeton pilottan **17 gün ÖNCE** ölür. #2 (System User / süresiz jeton) hâlâ zorunlu; 60 gün yalnızca nefes payı. | ✅ geçici |
| 19 | **Test numarası pilotu taşımaz** — `+1 555-174-6983` yalnızca 5 doğrulanmış alıcıya gönderebiliyor. 14 haftalık pilot için gerçek işletme numarası bağlanacak; o numara hangi WABA'ya girerse şablonlar da orada olmalı (iki kez yükleme yapmamak için karar önceden verilmeli). | karar bekliyor |
| 20 | **Soru 6 çoklu seçim kararı açık** — `v12` formu "birden fazla işaretleyebilirsiniz" diyor; model tek bir temsilci saat tutuyor. Şu an ilk tanınan dilim kullanılıyor ve import ayrı bir uyarı satırı yazıyor (sessiz değil). Kalıcı çözüm iki seçenek: (a) formu TEK seçime çevir (önerilen, modelle uyumlu), (b) dilim listesini ayrı bir kolonda sakla + temsilci saati bir kuralla seç (kolon + migration + resolver değişikliği). | karar bekliyor |
| 22 | **Form randomizasyon vaat ediyor, karar defteri etmiyor** — `v12` girişi "öğrenciler rastgele iki gruba ayrılacaktır… karşılaştırma grubu mesaj almayacaktır" diyor; `CLAUDE.md` ve `KARARLAR.md` ise "müdahale atamasında randomizasyon YOK, eşlenmiş fark-içinde-fark" diyor. Çelişkinin bir tarafı ONAM METNİ, yani katılımcıya verilen söz. Form doğruysa: `Degerlendirme_Tasarimi.docx` + güç hesabı yeniden yazılmalı VE `student_profile`'a kol/atama kolonu eklenip her gönderim yolu (app:send-tanitim dahil) bunu kontrol etmeli — şu an şemada böyle bir kolon YOK. Karar defteri doğruysa: formdaki paragraf düzeltilmeli. | karar bekliyor |
| 23 | **Örneklem tanımı yarıyıl diliyle güncellenmeli** — `student_term` artık yarıyıl (1-8). "Birincil örneklem 3. sınıf" = 5./6. yarıyıl. Ayrıca `v12` sekiz yarıyılın tamamını kabul ediyor, yani form örneklemi daraltmıyor. `CLAUDE.md` kararlar tablosu ve değerlendirme dokümanı buna göre gözden geçirilmeli. | yapılacak |
| 21 | **Onam formunda gece gönderimi açıkça yazılmalı** — "Gece" seçeneğini işaretleyen öğrenciye proaktif mesaj 23:00-23:15 arasında gidiyor. Etik kurul başvurusunda ve onam metninde belirtilmezse öğrenciye söylenmemiş bir şey yapılmış olur. Alternatif, saati 21:30'a çekmekti; kullanıcı 23:00'ı seçti (bkz. KARARLAR.md 2026-12-08). | acil |


## ✅ Saat dilimi: UTC → Europe/Istanbul

**Durum:** TAMAMLANDI (2026-10-27) · Doğrulandı: dört katman da `+03` gösteriyor

### Yapılan değişiklikler

| Dosya | Değişiklik |
|---|---|
| `docker/php/conf.d/app.ini` | `date.timezone = UTC` → `Europe/Istanbul` |
| `compose.yaml` | `php`, `python`, `database` servislerine `TZ: ${TZ:-Europe/Istanbul}` |
| `compose.yaml` | `database`'e `command: --default-time-zone=+03:00` |
| `Dockerfile` | `apk add` listesine `tzdata` |

### Doğrulama (2026-10-27 12:49)

```
php konteyner    Tue Oct 27 12:49:39 +03 2026
PHP timezone     Europe/Istanbul → 2026-10-27 12:49 +03
python           Tue Oct 27 12:49:39 +03 2026
MySQL            2026-10-27 12:49:39   @@global.time_zone = +03:00
host (referans)  Tue Oct 27 12:49:39 +03 2026
```

### Yol boyunca çıkan iki tuzak

1. **`app.ini` bind-mount değil, imaja gömülü** (`Dockerfile`: `COPY ... 00-app.ini`).
   Dosyayı değiştirip `--force-recreate` yapmak YETMEZ; `docker compose build php` gerekir.
   `compose.override.yaml` yalnızca `app.dev.ini`'yi mount ediyor.
2. **Alpine'da `tzdata` paketi yoktu.** `TZ=Europe/Istanbul` ayarlı olsa bile konteynerin
   `date` komutu UTC döndürüyordu, çünkü zaman dilimi veritabanı imajda yok.

`app.prod.ini`'ye dokunulmadı: `app.ini` `00-` önekiyle hem dev hem prod'da yükleniyor,
`app.prod.ini` yalnızca opcache ayarı taşıyor. Tek kaynakta tutuldu.

### ⚠️ Kalan iş: mevcut veri karışık

Değişiklikten ÖNCE yazılmış `DATETIME` değerleri UTC, sonrakiler TRT. Karışık veriyle test
yapılmamalı:

- [ ] `scheduled_message` ve `sent_message_log` tablolarındaki eski satırlar silinmeli
      (test turu başlangıç temizliği bunu zaten kapsıyor — bkz.
      `donem-senaryo-test-plani-ogrenci-1.md`)
- `ogrenci_erisim_ozeti` her gün toptan yenilendiği için kendiliğinden düzelir
- `saat_tahmini_gecmisi` / `gun_tahmini_gecmisi` saat TERCİHİ tutuyor (zaman damgası değil)
  — etkilenmez

---

## Açık düzeltmeler

- [x] ~~**T0'ın "Mesaj göndermeyin" butonu webhook'a BAĞLI DEĞİL**~~ (bulundu 2026-11-04) —
      **TAMAMLANDI (2026-11-26 + 2026-12-08).** T0 yanıtının her dalı artık bağlı:
  - [x] `Mesaj göndermeyin` → iki adımlı çıkış: onay sorusu → onaylanırsa `mesaj_cikisi_at` +
        `silence_until` (100 yıl) + mutlak sessizlik. Tanıtım bağlamındaki çıkış GERİ
        DÖNÜŞSÜZ, onay metni bunu söylüyor. Bkz. `KARARLAR.md` 2026-11-26.
  - [x] `Tamam` (ve T0'dan sonraki her serbest metin) → **sessiz onay DEĞİL**, kendi metni:
        `EngagementFlowMessages::tanitimYanitiAlindi()` (2026-12-08). Önceki plandan sapma
        bilinçli: sessizlik, ilk temasta sistemi "bozuk" gösteriyordu. Eski hâlinde öğrenci
        *"Bu konuşmayı tamamlamıştık"* cümlesini alıyordu; bayat oturum bayrağı yüzünden
        bazen hiçbir karşılık almıyordu. Bkz. `KARARLAR.md` 2026-12-08.
  - [x] `zamanDonusSuresiYanitiIsle()`'nin "Mesaj göndermeyin" dalı artık AYRI metin
        (`cikisKapanis()`) — "belirttiğiniz zamanda tekrar yazarız" sözü yalnızca 1/2 hafta
        dallarında kalıyor.
  - [x] 72 saat hatırlatmasının aynı dalı (`hatirlatma72SaatSonraErtelendi`) doğrulandı ve
        aynı şekilde ayrıldı. Her ikisinde `mesaj_cikisi_at` YAZILMAZ: bu sıradan susturma,
        öğrenci "Merhaba" ile dönebilir.
  - [x] "Süresiz sessizlik" kapanış metni **3 persona** için yazıldı (6 değil — üretimde
        yalnızca Yakınlık tarafı kullanılıyor, bkz. `Persona` docblock'u).
      **Not:** T0'ın sıklık sözü 2026-11-04'te (`_v2`, `{{2}}` parametresi), çıkış sözü
      2026-11-26'da düzeltildi. Kalan tek iş şablon sürümü: `_v3` onayı (bkz. #0).

- [x] ~~**`akisTamamlandiBildir()` oturum sayacını artırmamalı**~~ — TAMAMLANDI (2026-10-29).
      `gunlukMesajiKaydet()` çağrısı kaldırıldı, gerekçe yorum olarak yazıldı, artık kullanılmayan
      `$simdi` parametresi imzadan düştü. Bkz. `KARARLAR.md` 2026-10-28.
- [ ] **12 `gunluk_kontrol_*_v3` şablonu Meta'da PENDING** — onaylanana kadar bu kanal gerçek
      gönderim yapamaz (`#132001`). Enum zaten `_v3`'e bakıyor. Test turunda 2572'nin gözlem
      günlerine (Normal: Pazar/Cuma/Pazartesi) denk gelen bir hafta gelirse bloke olur.
- [ ] **4 bayat `scheduled_message` kaydı** (id 111-114) — BAŞKA öğrencilere ait, 2027 hedefli,
      geçersiz `gunluk_kontrol_duz_v2_*` adı taşıyor. 2572'yi etkilemiyor; test turu
      temizliğinde silinecek. (2572'nin kendi kuyruğu temiz — iki satırı da gönderilmiş.)
- [ ] **46 yetim Meta şablonu** silinecek — onay bekliyor (aşağıda dökümü).
      12 `gunluk_kontrol_*_v2` ise `_v3` APPROVED olduktan sonra. Kota **244/250**, tavan sert.
- [ ] **2026-10-30 değişiklikleri senaryolarla test edilecek** — kod yazıldı, lint/migration ve
      test turu Docker ayağa kalkınca yapılacak. Adımlar:
      `donem-senaryo-test-plani-ogrenci-1.md` → "Yeni: Günlük Kontrol kanalı senaryosu".
      Migration: `Version20261030090000` (henüz UYGULANMADI).
- [ ] **Akademik senaryo belgesinde üç bildirim eksik** (`Mesaj_Senaryolari_Akademik.docx`):
      28 Ekim'in iki metni (`secenekHatirlatmasi`, `akisTamamlandiBilgilendirmesi`) hiç yazılmamış,
      30 Ekim'in iki yeni metni de eklenecek. Plan: kanala özgü olan 3.7'ye (günlük kontrol
      kanalı), jenerik olanlar 3.8'e. Test turu bittikten sonra yazılacak.
- [ ] **`MessageFrequencyPolicy::gunlukSiklikUygunMu()` ölü kod** — tek çağıranı 28 Ekim'de
      kaldırılan dispatcher kontrolüydü. Silinmeli ya da webhook onu çağırmalı (şu an webhook
      sabiti doğrudan okuyor). Karar verilmedi.
- [ ] **İsimlendirme: birim "oturum", isimler "günlük"** — `GUNLUK_UST_SINIR`,
      `dailyMessageCount`, `gunlukMesajiKaydet()`, `gunluk_sinir_bildirildi_at`. Kodda bilinçli
      olduğu not edilmiş ama yeniden adlandırma kararı verilmedi.
- [ ] **`isReactivationMessage()`'ta Türkçe `İ` hatası** — `mb_strtolower('İ')` birleşen
      nokta üretiyor; buton eşleştirmesinde aynı hata düzeltildi, burada duruyor.

---

## Sonraya bırakılanlar

Aşağıdakiler bilinçli olarak erteledi; prod'a taşıma sırasında ele alınacak
(bkz. `prod-tasima-plani.md`).

- [ ] **Prod ortam değişkenleri** — `APP_ENV=prod`, gerçek `APP_SECRET`, güçlü MySQL
      şifreleri, build hedeflerinin `php_prod`/`nginx_prod`'a çevrilmesi
- [ ] **Meta access token türü** — geçici kullanıcı token'ı 60 günde sona erer; kalıcı
      System User token'ına geçilecek
- [ ] **Alan adı** — webhook için kalıcı HTTPS adresi belirlenecek
- [ ] **WhatsApp değişkenlerinin konteynere geçirilmesi** — `compose.yaml`'ın `php`
      servisi `WHATSAPP_ACCESS_TOKEN` ve diğerlerini geçirmiyor; prod'da bind mount
      olmadığı için `env_file` eklenmesi gerekecek

---

## Dönem öncesi diğer açık maddeler

Ayrıntı: `donem-sureci-taslak.md` Bölüm 8.

- [ ] Öğrenci ad + telefon verisi (şu an yalnızca 1 öğrencide kayıtlı)
- [ ] Python pipeline'larının cron'a bağlanması (`ogrenci_erisim_ozeti.py` en son
      2026-10-20'de çalışmış; PHP karar motoru bayat veri okuyor)
- [ ] `(yil, donem)` ↔ `TERM_ID` eşlemesi
- [ ] Çıkış (opt-out) kablolaması — tanıtım mesajında "Mesaj göndermeyin" işlenmiyor
- [ ] Başlangıç yönlendirmesi (T1) yanıt adımı
- [ ] Zorluk dalı güçlük türü bildiriminin enum'a çevrilmesi
- [ ] KVKK / gönüllü onam kaydı
