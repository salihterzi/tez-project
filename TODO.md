# TODO

## 🕐 Zamanlama dilim tasarımı — 2026-12-30

| # | İş | Durum |
|---|---|---|
| ~~Z1~~ | ✅ **TAMAM (2026-12-30)** — imaj kuruldu, konteyner recreate edildi, cron doğrulandı. ~~`docker compose build python` GEREKLİ~~ — `docker/python/crontab` güncellendi ama imaja gömülü (`Dockerfile:105-109`). Yapılmadan konteynerdeki cron hâlâ **emekli** `mesaj_zamanlamasi_hibrit.py`'yi çağırır ve `observed_time_window_*`'a dakika hassasiyetli değerler yazar. Doğrulandı: `docker compose exec python grep -c dilim /etc/crontabs/root` → eşleşme yok. | **acil** |
| ~~Z2~~ | ✅ **TAMAM (2026-12-30)** — `--zorla` koşuldu, 53.431 satır güncellendi, bekçi sorgusu temiz; pencere dışı öğrenci 5.257 → **0**. ~~Yöntem geçişi elle tetiklenmeli~~ — üretim kolonlarında hâlâ eski yöntemin değerleri var (15:47, 13:49 …). Haftalık kapı "kolon boş mu" diye bakıyor, "hangi yöntemle üretilmiş" diye değil. Bir kez: `docker compose exec python python mesaj_zamanlamasi_dilim.py --zorla`. Sonra bekçi sorgusu temiz çıkmalı. | **acil** |
| Z3 | **Commit edilmeli — kullanıcı kararı (2026-12-31): gün ve dilim belirlenip MESAJ GÖNDERİM SÜRECİ OTURDUKTAN sonra tek seferde commit edilecek, ardından değişken kararlarına (`reports/yeni-oturum-promptu.md`, kalan 8 madde) dönülecek.** O ana kadar aşağıdakiler izlenmiyor ve KAYBOLMA RİSKİ taşıyor (bu oturumda iki betik tam da bu yüzden kayboldu) — `python/kalibrasyon/` ve `python/gerekce/` (ikisinin OKUBENI.md'si dâhil), `python/dilim.py`, `python/mesaj_zamanlamasi_dilim.py`, `src/Enum/{DilimKaynagi,ZamanGuncellemeDurumu}.php`, üç test dosyası, beş migration. Ayrıca: `python/gerekce/` (3 betik + OKUBENI), `python/dilim.py`, `python/mesaj_zamanlamasi_dilim.py`, `python/kalibrasyon/OKUBENI.md`, `src/Enum/{DilimKaynagi,ZamanGuncellemeDurumu}.php`, **7 test dosyası** (`KohortMedyani`, `MessageDispatchScheduler`, `MessageTimePriorityResolver`, `SessizlikTabani`, `T1Rotasyon`, `SaatSelfServis`, `SapmaOnerisi`), `migrations/Version2026123112000.php` ve `...140000.php`, üç `arsiv/` künyesi, `CLAUDE.md`. | **acil** |
| ~~Z13~~ | ✅ **TAMAM (2026-12-31)** — kolon, entity, `vetoluMu()`, süzgeç (önce çıkar sonra kırp), tetikleyici kapısı, anket ayrıştırma + üç uyarı sayacı, 7 yeni test. ~~İP-D2 — gün vetosu kodu yazılmadı.~~ Form hazır (Soru 6). Gereken: `calisilamayan_gunler` JSON kolonu + migration, entity (boş dizi ↔ null ayrımı), `kisisellestirilmisGunListesi()`'nde **önce çıkar sonra kırp**, `bugunGozlemGunuMu()` vetoyu görsün, anket import ayrıştırma + iki uyarı sayacı, testler. Ayrıntı: `zamanlama-uygulama-listesi.md` §9b | yapılacak |
| ~~Z14~~ | ✅ **KARARA BAĞLANDI (2026-12-31)** — kanal tablosu: `GunlukKontrol` + `M1`/`Variant` veto UYGULANIR; `Reminder` (72s çapası) ve `SinavGunu` (sınava uğurlama) DIŞINDA. Tetikleyici ötelenmez, ATLANIR — her gece yeniden değerlendirildiği ve haftalık sayacı tüketmediği için o haftanın ilk uygun gününde düşer. Form cümlesi daraltıldı: *"ders çalışma hatırlatması gönderilmez"*. ~~AÇIK KARAR — veto neyi susturuyor?~~ Form *"İşaretlediğiniz günlerde mesaj gönderilmez"* diyor; gün filtresi bugün yalnızca Günlük Kontrol kanalına uygulanıyor, T1–T4/M1 her zaman bugünü hedefliyor. (a) formdaki cümleyi daralt, ya da (b) vetoyu tüm proaktif kanallara genişlet (T1 vetolu güne denk gelirse ötelenmeli). **Tutulamayacak söz riski.** | karar bekliyor |
| ~~Z15~~ | ✅ **TAMAM (2026-12-31)** — uygulandı, koşuldu, üretime alındı. Ara sınav öncesinde ilk hedef gün Cumartesi'den (38.508 öğrenci) Cuma'ya (41.030) geçti; Cumartesi 7. sıraya düştü. Bedeli: bireysel satır payı %16,9 → %14,4. `hesap_surumu` ile T1 tuzağı da kapatıldı; yedek `yedek_gun_20261231`. ~~İP-F gün modeline uygulanmadı.~~ Dört sınav gününün hepsi Cumartesi/Pazar; sınav fazlarında etkinliğin %26,6 ve %27,7'si o günlerde. Hariç tutulunca en yoğun gün Cumartesi'den Cuma'ya geçiyor (Cumartesi %24,6 → %8,1) ve ilk dört sıra baştan değişiyor. Tek satır: `oznitelik_olustur(..., sinav_gunlerini_haric_tut=True)`. **O günlerde zaten hiç proaktif mesaj gitmiyor.** | **acil** |
| ~~Z16~~ | ✅ **TAMAM (2026-12-31)** — `python/gerekce/gun_ekseni.py`: dört numaralı tablo (hafta günü yoğunlaşması · sınav günü kirliliği · popülasyon gün sıralaması · sıra bazında bireysel/popülasyon payı), `--yil/--donem` parametreli, CSV çıktılı. **İki düzeltme çıktı:** (a) TABLO 3 sıralamayı ham birimlerden yeniden hesaplayıp "üretim çıktısı" diyordu — artık `gun_tahmini_gecmisi`'nin kendi satırlarını okuyor; (b) sınav günü payı — o AN için **%27,2/%28,6** (gün modeli yalnızca materyal kullanıyordu, betik onu takip etti). **AYNI GÜN (c) ile geçersizleşti:** model `mat_sin_birlestir()`'e geçince üretim-sadık pay **%26,6/%27,7** oldu. İkisi de doğru, farklı kümelerin sayısı; tezde geçecek olan %26,6/%27,7. Betik ikisini de basıyor. **(c) Gün modeli sınav OLAYLARINI atlıyordu** — `mat_sin_birlestir()` eklendi, `hesap_surumu` **3**; bireysel pay %14,4 → %14,8. Beklenmeyen yan etki: sürüm 3 `normal_hafta` sıralamasında Çarşamba↔Cuma yer değiştirdi (3. sıra, yani kişiselleştirilen sıralardan biri). | ✅ |
| **Z17** | **Hedefleme kalitesi moderatör analizi** — `gun_tahmini_gecmisi.yontem` × `sent_message_log` eşleştirerek "kendi günü ↔ popülasyon günü" 24 saatlik tepki karşılaştırması. Veri ZATEN var, yeni kolon gerekmiyor. İki karıştırıcı baştan beyan edilmeli: bireysel gün aktiflikle karışık (≥10 gözlem şartı), haftanın günü kendisi karıştırıcı. **Temiz karşılaştırma yalnızca doz 4–6'da mümkün** (bkz. Z6b) | yapılacak |
| ~~Z4~~ | ✅ **TAMAM (2026-12-31)** — İP-E yazıldı: durum makinesi (`ZamanGuncellemeDurumu` + üç kolon + migration), Günlük Kontrol'ün üçüncü varyantı + **bayatlık doğrulaması**, gönderim BAŞARILI olunca durum geçişi, `"kalsın"` dalı, Python'da iki geçişli yazma kuralı (`soruldu`'ya asla dokunmaz), 3 şablon JSON'a, +7 test. **Mesafe kapısı kaldırıldı** (Sabah↔Gece mesafe 1, vardiyalıyı susturuyordu), **tavan 2** (etik tavan, İP-H sayesinde güvenli). **Bayrak düzeltildi: 10.615 → 3 öğrenci** — beyanla karşılaştırma eksikti, 10.615 aday havuzuydu. | ✅ |
| ~~Z5~~ | ✅ **KOD TAMAM (2026-12-30)** — self-servis dalı, ayrı oturum bayrağı, kaynak ayrımı, `YanitTipi::DilimAdi`, 9 uçtan uca test. **AMA ŞABLONLAR META'YA GÖNDERİLMEDİ.** | kısmi |
| **Z18** | **Sapma şablonları Meta'ya yüklenmeli** — `gunluk_kontrol_sapma_v1_{gy,yy,iy}`, `templates.json`'a eklendi (111 kayıt). **Z5b'nin onayı beklenecek** (kullanıcı kararı): altısı PENDING'ken üç tane daha göndermek sıraya yığar. ÜÇ parametreli (`{{1}}` ad, `{{2}}` gözlenen, `{{3}}` beyan) — düz/övgüde tek parametre var, Meta onayı üçüne de örnek istiyor. Yüklenmeden sapma varyantı gönderilemez; kod `null` şablonla düşmez ama dispatcher hata loglar. | bekliyor |
| **Z5b** | ⏳ **YÜKLENDİ, ONAY BEKLİYOR (2026-12-31).** Altı şablon PENDING: `gunluk_kontrol_duz_v4_{gy,yy,iy}` (1532225569976224 / 1908783566820408 / 1759442915782080) ve `gunluk_kontrol_ovgu_v5_{gy,yy,iy}` (1474053124415744 / 1963967524967974 / 1192446556523646). Metada 107 → **113 / 250**. **AÇIK PENCERE:** kod `_v4`/`_v5` kullanıyor, Meta APPROVED değil — bu arada Günlük Kontrol gönderimi olursa dispatcher hata loglar (risk düşük: telefonlu 10 öğrenci, kuyruk boş). Eski `duz_v3_*` / `ovgu_v4_*` APPROVED duruyor, **silinmemeli** (ad 4 hafta kilitli). | ⏳ |
| **Z5c** | **Zorluk notu çakışması izleniyor** — `logger->warning` kondu: not adımı açıkken tam metin dilim adı gelirse düşer. Pilotta düşerse yönlendirme kuralı yazılacak, düşmezse hiç yazılmayacak. | izlenecek |
| ~~Z6~~ | ✅ **TAMAM (2026-12-30/31)** — form güncellendi: Soru 6 (çalışılamayan günler) eklendi, Soru 5 tek seçim + **zorunlu**, saat etiketleri tasarımla hizalandı (`Sabah (09:00–12:00)`, `Gece ve erken sabah (22:00–09:00)`), numaralar ve "8 soru" → 9 düzeltildi, randomizasyon çelişkisi kaldırıldı. **UYARI:** etiket değişikliği `fromAnketEtiketi()`'ni kırmıştı (T4 gerçekleşti) — aynı gün düzeltildi, bekçi testi artık beş etiketin tamamını sayıyor. | ✅ |
| ~~Z6b~~ | ✅ **TAMAM (2026-12-31)** — varsayılan EKLENMEDİ: doz boşsa Günlük Kontrol **bekler** (T0'ın emsali: *"beyan yoksa dürüst bir söz kurulamaz"*), `doz_yok_atlandi` sayacıyla görünür, Soru 5 zorunlu işaretlendi. T1–T4 dozdan bağımsız olduğu için öğrenci tedavisiz kalmıyor. ~~Doz boşken 7 gün bir KARAR DEĞİL, yan ürün~~ — `kisisellestirilmisGunListesi()` kırpma yapmıyor ve gün modeli herkese 7 günü yazıyor, yani anketi doldurmamış öğrenci Günlük Kontrol'ü HER GÜN alıyor. Haftalık tetikleyici tavanı sabit 1 iken orantısız. Varsayılan beyan edilsin (3 gün gibi) ya da bilinçli olarak 7'de bırakılsın — ama karar olarak kayda geçsin. | karar bekliyor |
| ~~Z7~~ | ✅ **CEVAPLANDI ve DÜZELTİLDİ (2026-12-31, Z15)** — etkileniyordu ve saat modelinden **daha kötü**: dört sınav gününün hepsi Cumartesi/Pazar, sınav fazlarının %26,6/%27,7'si o günlerde. Hariç tutulunca sıralama tersine döndü (Cumartesi 1.→7.). | ✅ |
| Z8 | **İP-F'in yan etkisi tezde raporlanmalı** — sınav günleri elenince dönemde hiç birimi olmayan öğrenci 3.991'den **6.393'e** çıktı (%7,5 → %12,0). Yalnızca sınav günlerinde etkinliği olan ~2.400 öğrenci kişiselleştirmeyi tamamen kaybediyor. Alternatif (sınav günü verisini son çare olarak kullanmak) değerlendirilmedi. | yazılacak |
| ~~Z9~~ | ✅ **ARŞİVLENDİ (2026-12-31)** — tablo `arsiv_saat_tahmini_gecmisi_20261231` olarak yeniden adlandırıldı (veri silinmedi, 316.162 satır / 112 MB), künyesi `arsiv/saat_tahmini_gecmisi-kunye-20261231.md`'de: niçin arşivlendiği, içeriği, şeması ve **`(2027,1)` satırlarının sentetik olduğu uyarısı**. CSV dökümü alınmadı (30 MB'lık dosyayı depoya koymak orantısızdı). Okuyan/yazan kod yok — kalan atıfların tamamı yorum. | ✅ |
| Z10 | **`GECMIS_BIRAKMA_ESIGI` pilotta işlevsiz kalabilir** — yalnızca geçen yıl kaydı olan öğrencilerde iş görür; koşumda **0 öğrenci** devralınabilir kayıt taşıyordu ((2023,2) verisi yok). Şubat–Haziran 2026 verisi (veri talebi kalem 1) gelmezse zincir fiilen dört kademeye iner. | izlenecek |
| Z12 | **İki yedek tablo** — `yedek_saat_20261230` (saat geçişi öncesi `observed_time_window_*`) ve `yedek_gun_20261231` (gün geçişi öncesi `observed_days`). İkisi de Doctrine'in bilmediği, geçiş için oluşturulmuş tablolar; doğrulama bitti. Bırakılacak mı düşürülecek mi? | karar bekliyor |
| Z19 | **`gun_tahmini_gecmisi` tek sürüme indirildi** (2026-12-31, tamam) — sentetik `(2027,1)` dönemi + `hesap_surumu` 1-2 silindi (2.831.843 satır), kalan 1.122.051 satır; `.ibd` 850 MB → 176 MB. **Kural:** tablo artık yalnızca sürüm 3 (sınav günleri hariç, materyal + sınav olayı) ve yalnızca `(2024,2)` içerir. Sürüm karşılaştırması silinmeden önce donduruldu (`arsiv/gun_tahmini_gecmisi-surum-karsilastirmasi-20261231.md`) ve **tablodan yeniden üretilemez**; `gerekce/gun_ekseni.py`'nin TABLO 3/4'ü tek sürüm gösterir, boş karşılaştırma sütunu hata değildir (betikte ve çıktısında not var). | kural |
| ~~Z20~~ | ✅ **TAMAM (2026-12-31)** — **T4 kohortu bölüm bazına geçti** (kullanıcı kararı). `kohortMedyanlariniHesapla()` + `findBolumKoduByOgrenciNo()`, bölümü boş olanlar ayrı kova (`__bolum_yok__`; 53.431 satırın 53.331'i), 11 yeni test, salt okunur duman testinde yedi kova doğrulandı. **Açık kalan:** `T4_KOHORT_ORANI` = 0,50 taraması havuz medyanıyla koşulmuştu; bölüm bilgisi dolu dönem verisi gelince bölüm bazında YENİDEN koşulmalı. Pilotta bölüm n'i küçük kalırsa karar uyuşmazlığı (n=20'de %6,6; `gerekce/kohort_n_esik.py`) tezde raporlanmalı. | ✅ |
| ~~Z21~~ | ✅ **KARARA BAĞLANDI (2026-12-31)** — **sınav günleri `ogrenci_erisim_ozeti`'nde ELENMEYECEK.** Eleme T1/T2'yi bozardı (2.402 öğrencinin `son_erisim`'i NULL, 11.086'sı geriye kayar, 2.702'si tek başına T2 eşiğini geçer). Kabul edilen bedel: T3 tetiklenmelerinin **%14,2'si** sınav haftası şişmesinin yapaylığı — ilk sohbet ölçümü %5,2 demişti, üretim semantiğiyle yeniden kurulunca 2,7 katı çıktı. Ölçüm: `gerekce/sinav_gunu_tetikleyici.py` TABLO 1-3. İP-F'in "beyan edilmemiş tutarsızlık" maddesi de böylece kapandı. **Tezde raporlanacak cümle** `method.md` §7.3b'de. | ✅ |
| ~~Z22~~ | ✅ **TAMAM (2026-12-31)** — **İP-F gerekçe betiği yazıldı**: `gerekce/ipf_sinav_gunu_elemesi.py`, beş tablo, her birinde NASIL HESAPLANDI bloğu. Üç iddia doğrulandı (%13,9 · Gece→Öğleden sonra · 10 saat), iki sayı düzeldi: "beş katı" → **5,8 katı**, ve **modelin gördüğü pay %13,9 değil %11,4** (ham olay ↔ birim). Tezde birim düzeyi pay kullanılmalı. | ✅ |
| **Z23** | **Üç betik hiç dosya yazmıyor** — `gerekce/kohort_n_esik.py`, `kalibrasyon/gun_esik.py`, `kalibrasyon/t2_esik.py` yalnızca ekrana basıyor. Tabloları tezde geçecekse `/olcum` kuralı gereği kalıcı bir dosyaya (kendi `raporlar/` dizinine) yazmaları gerekir. Diğer beş betikte desen hazır: `_ortak.rapor_dizini(__file__)`. | karar bekliyor |
| ~~Z24~~ | ✅ **BAĞLANDI ve ÜRETİME ALINDI (2027-01-01)** — sürüm: gün 4, dilim 2; yedek `yedek_z24_20270101`; bireysel pay %14,8→%16,4 ve %57,7→%58,8; `normal_hafta` 4. sırası artık bireysel (10.688), ama 3. sırası 17.419→13.309 (sınav fazları 14 gün uzayınca normal haftadan gün ALINDI). Popülasyon sıralamasında Perşembe↔Cuma yer değiştirdi (3. sıra). ~~İki sabit karara bağlanmalı~~ — (a) sınav öncesi pencere **7 → 14** (`gerekce/sinav_oncesi_pencere.py`: son hafta 1,85×/1,84×; ikinci hafta ara sınavda sürüklenmenin 2,61 katı, finalde ayırt edilemiyor; üretimin `term_phases` değeri zaten 14). (b) `KISISEL_GUN_SAYISI` **3/4 → tek değer 4** (`gerekce/kisisel_gun_sayisi.py`: n=10'da N*=4, üç fazda da; normal_hafta fazla temkinli). **Bedeli:** ikisi de üretimde yeniden koşum + yeni `hesap_surumu` gerektiriyor; pencere değişikliği tüm kalibrasyonu (gun_esik, dilim_esigi, t2_esik) ve gerekçe tablolarını (gun_ekseni TABLO 2, ipf TABLO 3) da etkiler. **Ayrıca:** (N, n) bağımsız değil — N=5 için gereken gözlem faza göre 12 (sınav fazları) ↔ 20 (normal hafta); yani faz ayrımı üretim eşiğinde değil BİR BASAMAK YUKARIDA gerekçeli, yönü de üretimdekiyle aynı. | karar bekliyor |
| **Z25** | **Kalibrasyon 14 günlük pencerede yeniden koşulmalı** (Z24'ün sonucu) — `gun_esik.py` (`GUN_MIN_FAZ_GOZLEM_ESIGI` = 10 hâlâ geçerli mi), `dilim_esigi.py`, `t2_esik.py`. **Ayrıca `gun_esik.py` üretimden geri kalmış:** yalnız `materyal_erisim_log` kullanıyor ve sınav günü filtresi YOK; üretim `mat_sin_birlestir()` + filtre kullanıyor. Yeniden koşmadan ÖNCE bu düzeltilmeli, yoksa eşik başka bir olay kümesinden türetilmiş olur. | yapılacak |
| **Z26** | **Kazara yeniden etkinleştirme oranı — pilot ölçüm kalemi** (2027-01-01, md. 18). Susturulmuş öğrenci "merhaba" yazınca sessizlik kalkıyor; sözcük gündelik olduğu için kazara tetiklenebiliyor ve **bir kez gerçekleşti** (2026-12-10, öğrenci 2572). Ölçüm: "merhaba" sonrası öğrenci akışa DEVAM etti mi, yoksa bir daha hiç yanıt vermedi mi. Veri hazır (`oturum_mesaji` + sessizlik olay tablosu), yeni kolon gerekmiyor. Pilot verisi bekliyor. | yapılacak |
| Z11 | **Kalibrasyon ↔ gerekçelendirme ayrımı dizin yapısında** (2026-12-31): `python/kalibrasyon/` bir SABİT üretir ve koda elle taşınır (5 betik, sistemi değiştirir); `python/gerekce/` yalnızca TABLO üretir ve koda hiçbir şey taşımaz (bozamaz). İkisinde de `OKUBENI.md` var. **Kural:** sabit değişirken betiği koş → kodu güncelle → `KARARLAR.md`'ye yaz → bekçi testini güncelle. Elle taşınan değer bu projede üç kez sapmıştı. | kural |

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
