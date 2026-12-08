# TODO

## ⏳ Takip bekleyen — 2026-11-10

| # | İş | Durum |
|---|---|---|
| 0 | **`tanitim_t0_v3_{gy,yy,iy}` — kod TAMAM, Meta'ya YÜKLENDİ (2026-12-08), onay bekliyor.** Adım 4-5 yapıldı: `WhatsAppTemplate::TanitimT0` → `tanitim_t0_v3`, `butonlar()` tek butona indi (`Tamam`), `GECIS_CIKIS_IFADESI` + `isGecisCikisMessage()` + iki "GEÇİCİ" dal silindi; çıkış tek koşulsuz dala indi. Üç şablon yeni WABA'da oluşturuldu, durum `PENDING`. **Onay gelmeden `app:send-tanitim` çalışmaz.** `_v1`/`_v2` yeni WABA'da hiç oluşturulmadı — yalnızca `templates.json`'da tarihsel kayıt. | onay bekliyor |
| 1 | **`tanitim_t0_v2_{gy,yy,iy}` onayı** — Meta'da PENDING. Onaylanmadan `app:send-tanitim` çalışmaz. `tanitim_t0_v1` silindiği için geri dönüş seçeneği YOK; beklemek gerekiyor. | bekliyor |
| 2 | **Meta jetonu KALICI hâle getirilmeli — pilot tarihi yüzünden sert kısıt.** Mevcut jeton 2027-02-06'da doluyor, dönem 2027-02-23'te başlıyor: 14 haftalık pilot bu jetonla başlatılamaz bile. Kalıcı çözüm: Business Settings → System Users → yeni system user → bu WABA'ya (`1711564713880136`) ve app'e (`1089961696864700`) varlık izni → Generate New Token → **Expiration: Never** + `whatsapp_business_messaging` ve `whatsapp_business_management` izinleri. API'den yapılamıyor: mevcut jetonda `business_management` izni yok. | acil |
| 3 | **Jeton bitişini haber veren kontrol yok** — dispatcher hatayı loglayıp geçiyor. Basit bir sağlık kontrolü gerekiyor. | yapılacak |
| 4 | ~~`gunSayisiGuncellendi()` metni~~ → **TAMAM (2026-11-10)**: "çalışma günü sayısı" oldu; `templates.docx` Bölüm 6 da hizalandı. Kalan: aynı terim tutarsızlığı `gunluk_kontrol_duz/ovgu_v3` şablonlarında var ama onlar PROAKTİF — düzeltmek için `_v4` sürümü + 6 yeni şablon gerekiyor (149 slot boş, karşılanabilir). | ✅ / kısmi |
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
| 15 | ~~**WABA değişti — 93 şablon yeni hesapta yeniden oluşturulacak**~~ → **YÜKLEME TAMAM (2026-12-08)**. `.env.local`'da `WHATSAPP_WABA_ID` = `1711564713880136`. 93 şablon tek koşumda oluşturuldu, 0 hata; Meta'da 98/250 (93 PENDING + Meta'nın 5 örneği). Kodun ihtiyaç duyduğu 93 proaktif şablonun tamamı Meta'da doğrulandı, eksik yok. Kodda değişiklik gerekmedi (adlar aynı). **Kalan: Meta onayı.** Yükleme listeleri: `var/sablon-yukleme-20261208.json` (93), `-kalan.json` (92). | ✅ / onay bekliyor |
| 16 | **Webhook aboneliği yeni WABA'da BİZİM app'e geçmeli** — şu an Meta'nın kendi `WA DevX Webhook Events 1P App`'i abone, yani gelen mesajlar webhook'umuza HİÇ ulaşmıyor ve tepkisel akışın tamamı sessiz. App SEVİYESİNDEKİ abonelik sağlam ve aktif (`messages` dahil 10 alan), tek eksik: `POST /1711564713880136/subscribed_apps`. | acil |
| 17 | **App'in callback URL'i hâlâ ngrok dev tüneli** (`unreined-amorally-idella.ngrok-free.dev/webhook/whatsapp`), prod alanı (`kym.anadolu.edu.tr`) değil. Tünel kapalıysa gelen mesaj hiçbir yere düşmez; pilot öncesi prod URL'e çevrilmeli. | yapılacak |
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
