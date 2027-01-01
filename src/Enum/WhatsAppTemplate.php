<?php

namespace App\Enum;

/**
 * Her mantıksal mesaj noktasını (`templates.docx`'in son hali, 41 nokta) bir Meta WhatsApp
 * şablon adına bağlar — "hangi durumda hangi template" yönlendirmesinin TEK kaynağı.
 *
 * Tasarım kararı (2026-10-04 güncellemesi, kullanıcı kararı — "tonlama benim için önemli"):
 * persona (GY/GB/YY/YB/İY/İB) başına AYRI Meta şablonu VAR — {@see self::metaAdiPersonaIcin()}
 * her (nokta, persona) çifti için ayrı bir isim üretir (örn. `m1_acilis_t2_gy`,
 * `m1_acilis_t2_gb`, ...). Enum'ın KENDİ backing değeri hâlâ "mantıksal nokta" kimliği/önekidir
 * (ton eklenmemiş hal) — `config/whatsapp/templates.json`'daki gerçek `name` alanları
 * `metaAdiPersonaIcin()`'in ürettiği (önek + persona soneki) değerlerle eşleşir, enum'ın çıplak
 * `->value`'suyla değil. (Sınav Günü mesajları da 2026-10-10'dan sonra bu kurala dahil —
 * eskiden docx'in "ASLA kişiselleştirilmez" kararıyla istisnaydı, kullanıcı kararıyla kaldırıldı.)
 *
 * Butonlar ({@see self::butonlar()}) hâlâ persona'dan bağımsız SABİTTİR (docx:
 * "SEÇENEKLER/BUTONLAR her öğrenci için AYNI kalır") — yalnızca body METNİ persona'ya göre
 * değişir, bu yüzden her persona şablonu kendi (farklı) body'sini taşır ama AYNI buton setini.
 *
 * `null` dönen {@see self::butonlar()} değil, BOŞ DİZİ döner — kapanış/tek-yönlü mesajların
 * hiç butonu yoktur (akış orada biter ya da zorunlu bilgilendirmedir).
 */
enum WhatsAppTemplate: string
{
    // --- Bölüm T0: Tanıtım / ilk temas (elle tetiklenir, otomatik akışa bağlı DEĞİL) ---
    // 2026-10-25: öğrenciye kendimizi tanıtan ilk mesaj (bkz. templates.docx BÖLÜM T0).
    // `app:send-tanitim` komutuyla gönderilir; cron/tetikleyici zinciri bu şablona hiç
    // dokunmaz. "Her dönem öğrenci başına 1 kez" kuralı operatör sorumluluğundadır.
    // `_v1` → `_v2` (2026-11-04, kullanıcı kararı): metne İKİNCİ bir parametre (`{{2}}`)
    // eklendi — öğrenciye söylenen sıklık, artık onun kendi beyanından üretiliyor
    // ({@see \App\Enum\WeeklyHoursAvailable::siklikIfadesi()}). `_v1` metni "sıklık haftada
    // en fazla 1" diyordu ama {@see \App\Enum\ScheduledMessageKind::GunlukKontrol} kanalı
    // haftalık tetikleyici tavanına dahil olmadığı için haftada 7 mesaja kadar çıkabiliyordu;
    // ilk mesajda verilen söz tutulmuyordu. `_v1` şablonları Meta'da SİLİNMEDİ (sil + yeniden
    // oluştur = 4 hafta kilit), atıl bırakıldı.
    // `_v2` → `_v3` (2026-12-08, kullanıcı kararı): çıkış BUTONU kaldırıldı, öğrenciden
    // ifadeyi YAZMASI isteniyor ("mesaj göndermeyi durdur") ve gövde onay adımını da haber
    // veriyor. Gerekçe: tek dokunuşla erişilen, tanıtım bağlamında GERİ DÖNÜŞSÜZ bir sonuç
    // (bkz. {@see \App\Enum\MesajCikisiKaynagi::Tanitim}) için buton fazla kolaydı; ifadeyi
    // yazmak kasıt gerektiriyor. Geçiş maliyeti sıfıra indi çünkü aynı gün WABA değişti
    // (eski numara+jeton kaybedildi, Meta yeni test numarası verdi): yeni WABA'da `_v2` hiç
    // oluşturulmadı, doğrudan `_v3` yüklendi. `_v1`/`_v2` artık yalnızca `templates.json`'da
    // tarihsel kayıt olarak duruyor.
    case TanitimT0 = 'tanitim_t0_v3';

    // --- Bölüm 1: T1 (yalnızca Normal faz) ---
    // `_v2` soneki (2026-10-08): bu PROAKTİF şablonların eski isimleri, 254 şablonun kazara
    // toplu silinmesi yüzünden Meta'da ~4 hafta kilitlendi (bkz. proje notları/[[reactive-messages-no-template-needed]])
    // — yeni isimle hemen yeniden gönderilebilmesi için TÜM proaktif case'lerin değeri
    // değişti. REAKTİF case'ler (aşağıda, hiç şablon olmadıkları için) buna dahil değil.
    case T1Secenek1 = 'tetikleyici_t1_normal_v1_v2';
    case T1Secenek2 = 'tetikleyici_t1_normal_v2_v2';
    /**
     * 2026-12-27 (kullanıcı kararı): bu varyant artık "başlamak ister misin?"in üçüncü ifadesi
     * DEĞİL, bir TIRMANMA — engel sorusu. T1 iki kez sorulduktan sonra üçüncüde "niçin
     * başlayamadın?" diye sorar ve M1'in buton setini kullanır.
     *
     * Meta APPROVED bir şablonun buton seti yerinde değiştirilemediği için isim `_v2`→`_v3`
     * oldu; eski ad silinmiyor (silinseydi 4 hafta kilitlenirdi), Meta'da yetim kalıyor.
     *
     * Bu hamle T1'in iki eksiğini birden kapatıyor: engel teşhisi hiç sorulmuyordu, ve doz
     * merdivenine (M1 Zaman dalı → "haftada 1 oturum"/"ara vermek istiyorum") T1 öğrencisi
     * hiç ulaşamıyordu. Ayrı bir `M1AcilisT1` ailesi GEREKMEZ — bu şablon o işi görür.
     */
    case T1Secenek3 = 'tetikleyici_t1_normal_v3_v3';

    // --- Bölüm 1.1/1.2: T1 yanıtı kapanışları (REAKTİF — şablon GEREKMEZ, isim değişmedi) ---
    case T1SimdiBaslaKapanis = 't1_simdi_basla_kapanis';
    case T1DahaSonraKapanis = 't1_daha_sonra_kapanis';

    // --- Bölüm 2: M1 açılışı (tetikleyiciye göre 3 versiyon) ---
    // `_v3` (2026-10-17, "daha insancıl mesajlaşma" kriterleri): YB/İB metinlerindeki
    // "tespit edildi/edilmedi" → "fark edildi/edilmedi" (klinik/gözetim hissi veren pasif
    // kalıp düzeltmesi) — Meta APPROVED şablonun içeriği yerinde değiştirilemediği için
    // isim değişti, eski `..._v2_*` Meta'da yetim kaldı (zararsız, silindi).
    case M1AcilisT2 = 'm1_acilis_t2_v3';
    case M1AcilisT3 = 'm1_acilis_t3_v3';
    case M1AcilisT4 = 'm1_acilis_t4_v3';

    // --- Bölüm 2 / DAL 1: Zaman ---
    case ZamanTakip = 'm1_zaman_takip';
    case ZamanSaatSorusu = 'm1_zaman_saat_sorusu';
    case ZamanSaatKapanis = 'm1_zaman_saat_kapanis';
    case ZamanTempoKapanis = 'm1_zaman_tempo_kapanis';
    case ZamanDonusSorusu = 'm1_zaman_donus_sorusu';
    case ZamanDonusKapanis = 'm1_zaman_donus_kapanis';

    // --- Bölüm 2 / DAL 2: Zorluk ---
    case ZorlukTakip = 'm1_zorluk_takip';
    case ZorlukMateryalKapanis = 'm1_zorluk_materyal_kapanis';
    case ZorlukNotSorusu = 'm1_zorluk_not_sorusu';
    case ZorlukNotKapanis = 'm1_zorluk_not_kapanis';

    // --- Bölüm 2 / DAL 3: Motivasyon ---
    case MotivasyonTakip = 'm1_motivasyon_takip';
    case MotivasyonGecerliTakip = 'm1_motivasyon_gecerli_takip';
    case MotivasyonEminDegilKapanis = 'm1_motivasyon_emin_degil_kapanis';

    // --- Bölüm 3: ortak kapanışlar (M1 uygun değilken kullanılan T2-T4 seçenek mesajlarının kapanışı) ---
    case KapanisK1 = 'm1_kapanis_k1';
    case KapanisK2 = 'm1_kapanis_k2';
    case KapanisK3 = 'm1_kapanis_k3';
    // K4 (2026-10-12, kullanıcı kararı): T3 Normal'in "Destek lazım" butonu — içerik yardımı
    // için e-kampüs, genel yardım için AÖS Destek'e yönlendiren tek mesaj.
    case KapanisK4 = 'm1_kapanis_k4';

    // --- Bölüm 3: T2 ---
    // `_v3`/`_v4` (2026-10-18, kullanıcı kararı): M1'le birebir aynı barrier butonlarını
    // (Zamanım yok/İçerik zor/Motivasyonum düşük) soran içerik, T3Normal'deki nötr durum-sorma
    // desenine (İyi devam ediyorum/Yoğunum/Destek lazım) çevrildi — bkz. TriggerMessageCatalog::t2Normal()
    // docblock'u. Meta APPROVED şablonun buton seti yerinde değiştirilemediği için isim değişti.
    case T2NormalV1 = 'tetikleyici_t2_normal_v1_v3';
    case T2NormalV2 = 'tetikleyici_t2_normal_v2_v3';
    case T2NormalV3 = 'tetikleyici_t2_normal_v3_v4';
    // `_v3` (2026-10-10): V1/V2/V4'ün metninde literal "{sınav}" harfiyen gönderiliyordu (gerçek
    // bir Meta parametresi DEĞİLDİ) — düzeltme gerçek bir {{2}} parametresi ekliyor, Meta APPROVED
    // şablonun içeriği/parametre sayısı yerinde değiştirilemediği için isim değişti (bkz. proje
    // notları). V3 bu hatayı hiç taşımıyordu (sabit "sınav dönemi" metni), değişmedi.
    case T2SinavOncesiV1 = 'tetikleyici_t2_sinav_oncesi_v1_v3';
    case T2SinavOncesiV2 = 'tetikleyici_t2_sinav_oncesi_v2_v3';
    case T2SinavOncesiV3 = 'tetikleyici_t2_sinav_oncesi_v3_v2';
    case T2SinavOncesiV4 = 'tetikleyici_t2_sinav_oncesi_v4_v3';

    // --- Bölüm 3: T3 ---
    // `_v3` (2026-10-12, kullanıcı kararı): metne {ad} eklendi (önceden hiçbir persona
    // metninde yoktu, bkz. proje notları — T3NormalV1 {ad} param bug'ı) — Meta APPROVED
    // şablonun içeriği/parametre sayısı yerinde değiştirilemediği için isim değişti, eski
    // `tetikleyici_t3_normal_v1_v2_*` Meta'da yetim kaldı (zararsız).
    case T3NormalV1 = 'tetikleyici_t3_normal_v1_v3';
    // `_v3` (2026-10-17): "tespit edildi"/"gözlendi" → "fark edildi" düzeltmesi (bkz. M1AcilisT2 notu).
    case T3NormalV2 = 'tetikleyici_t3_normal_v2_v3';
    case T3NormalV3 = 'tetikleyici_t3_normal_v3_v3';
    case T3SinavOncesiV1 = 'tetikleyici_t3_sinav_oncesi_v1_v3';
    case T3SinavOncesiV2 = 'tetikleyici_t3_sinav_oncesi_v2_v2';
    // `_v3` (2026-10-10): aynı literal-"{sınav}" hatası, bkz. T2SinavOncesiV1/V2/V4 notu.
    case T3SinavOncesiV3 = 'tetikleyici_t3_sinav_oncesi_v3_v3';

    // --- Bölüm 3: T4 (eski seçenekler docx'te kaldırıldı — bkz. proje kararı 2026-09-29/30) ---
    // `_v3` (2026-10-17): "tespit edildi" → "fark edildi" düzeltmesi (bkz. M1AcilisT2 notu).
    case T4NormalV1Norm = 'tetikleyici_t4_normal_v1_v3';
    case T4NormalV2Notr = 'tetikleyici_t4_normal_v2_v2';
    case T4SinavOncesiV1 = 'tetikleyici_t4_sinav_oncesi_v1_v2';
    case T4SinavOncesiV2 = 'tetikleyici_t4_sinav_oncesi_v2_v2';

    // --- Bölüm 4: Sınav Günü (zorunlu bilgilendirme) ---
    // 2026-10-10 (kullanıcı kararı): eskiden TAMAMEN kişiselleştirilmiyordu (docx'in "ASLA"
    // kararı — tek bir metin, herkese). Şimdi İKİ eksen eklendi: (1) öğrencinin dönem boyunca
    // HİÇ etkileşimi olup olmadığı (`donem_kumulatif_erisim_sayisi=0` mı — "emeğin değerli"
    // demek, hiç çalışmamış birine ironik gelir), (2) persona/tonlama (kullanıcının "tonlama
    // benim için önemli" kararıyla tutarlı olsun diye, artık bu mesaj da diğerleri gibi persona
    // başına ayrı). Eski `SinavGunuVize`/`SinavGunuFinal` (tek, kişiselleştirilmemiş) kaldırıldı
    // — `metaAdiPersonaIcin()`'deki özel muafiyetleri de kaldırıldı, artık normal persona-sonekli
    // yoldan geçiyorlar. Eski Meta şablonları (`..._v1_v2`) yetim kaldı, zararsız.
    //
    // 2026-10-26 (kullanıcı kararı): 24 şablonu 8'e indirme önerisi DEĞERLENDİRİLDİ ve
    // REDDEDİLDİ — persona başına ayrı şablon korunuyor. Bilinen durum: 24 şablon 16 eşsiz
    // metin taşıyor ("etkileşim yok" gruplarında YY/YB/İY/İB bayt bayt aynı, İY dört grupta da
    // YY'nin kopyası). Tez ekinde sınırlılık olarak belirtilmesi gerekiyor.
    case SinavGunuVizeEtkilesimVar = 'tetikleyici_sinav_gunu_vize_var_v1';
    case SinavGunuVizeEtkilesimYok = 'tetikleyici_sinav_gunu_vize_yok_v1';
    case SinavGunuFinalEtkilesimVar = 'tetikleyici_sinav_gunu_final_var_v1';
    case SinavGunuFinalEtkilesimYok = 'tetikleyici_sinav_gunu_final_yok_v1';

    // --- Bölüm 5: 72 saat yanıtsızlık hatırlatması (tek seferlik, haftalık sınırın dışında) ---
    // `_aksiyon_v1` (2026-10-09, kullanıcı kararı): eski `hatirlatma_72_saat_v2` pasif ("cevap
    // bekliyoruz, uygun olduğunuzda dönüş yapmanız yeterli") butonsuz bir metindi — bir bekleyen
    // flow'a hiç bağlı değildi, öğrenci gerçekten cevap yazsa da tek yaptığı az önce eklenen
    // `markUnansweredRepliesIfAny()` ile sessizce kapanmaktı. Yeni hal aksiyon alınabilir bir
    // soruya ("Görüşmeyeli uzun zaman oldu, e-kampüste ders çalışmak ister misiniz?") dönüştürüldü
    // ve {@see \App\Enum\Hatirlatma72SaatResponse} ile gerçek bir flow'a bağlandı — Meta zaten
    // APPROVED bir şablonun içeriğini/buton setini değiştirtmediği için (bkz. proje notları, 4
    // haftalık kilit) isim değişti, eski `hatirlatma_72_saat_v2_*` Meta'da yetim kaldı (zararsız).
    /**
     * `_v2` (2026-12-28, kullanıcı kararı): gövdeden "görüşmeyeli uzun zaman oldu" ifadesi
     * kaldırıldı — Günlük Kontrol kanalı aktifken o yokluk iddiası olgusal olarak yanlıştı
     * (bkz. {@see \App\Service\EngagementFlowMessages::hatirlatma72Saat()}). Butonlar ve
     * yönlendirme değişmedi. Eski `_v1` adı Meta'da SİLİNMEDEN bırakılıyor (silinirse 4 hafta
     * kilitlenir), yalnızca kullanılmaz kalıyor.
     */
    case Hatirlatma72Saat = 'hatirlatma_72_saat_aksiyon_v2';

    // --- Bölüm 6: Günlük kontrol (hatırlatma/övgü, T1-T4'ten AYRI kanal) ---
    // 2026-10-19 (kullanıcı kararı): öğrencinin observed_days'teki gözlem günlerinde, o gün
    // hiçbir trigger-kaynaklı mesaj gitmediyse devreye giren iki şablon. Metinde, öğrencinin
    // haftalık sıklığını (`weekly_hours_available`) istediği an serbestçe güncelleyebileceği
    // bilgisi veriliyor ("1"/"2"/"3" yazması yeterli) — bkz. {@see
    // \App\Controller\WhatsAppWebhookController::gunlukSayiGuncellemeIstegi()}.
    // `_v2` (2026-10-19): ipucu metni "1, 2 ya da 3" → "1-7 arası" (WeeklyHoursAvailable'ın
    // genişlemesiyle senkron, bkz. proje notları) — Meta APPROVED/PENDING bir şablonun
    // içeriği yerinde değiştirilemediği için isim değişti, eski `_v1_*` Meta'da yetim kaldı.
    // `_v3` (2026-10-29, kullanıcı kararı): buton QUICK_REPLY -> URL. Öğrenci tek
    // dokunuşla e-kampüs'e gidiyor; yanıt beklenmediği için akış zaten kapalı sayılıyor.
    // URL butonu webhook'a sinyal GÖNDERMEZ — tıklama ölçümü bilinçli olarak feda edildi
    // (takip başka yolla yapılacak). Meta içerik güncellemesine izin vermediği için isim
    // değişti; eski `_v2_*` silinecek.
    //
    // `_v4` (2026-12-30, İP-H): gövdedeki self-servis notu TEK CÜMLEDE İKİ EKSENİ birden
    // duyuruyor — gün sayısı (1-7) VE zaman dilimi (Sabah/Öğleden sonra/Akşam/Gece). Dilim
    // self-servisi kodda vardı ama hiçbir yerde ilan edilmiyordu; beyanı olmayan öğrenci ve
    // vardiyalı çalışan için tek çözüm bu ilan. Buton değişmedi (URL, e-kampüs).
    // ESKİ `_v3_*` SİLİNMEYECEK: silinen ad 4 hafta yeniden kullanılamıyor, yetim bırakılıyor.
    case GunlukHatirlatmaDuz = 'gunluk_kontrol_duz_v4';
    /**
     * `_v4` (2026-12-28): gövdeden "son zamanlarda güzel bir tempo yakaladınız" eğilim iddiası
     * kaldırıldı — seçim kuralı tek bir olayı ölçüyor, eğilimi değil (gerekçe
     * {@see \App\Service\EngagementFlowMessages::gunlukHatirlatmaOvgu()}). Buton değişmedi.
     *
     * `_v5` (2026-12-30, İP-H): düz varyantla AYNI self-servis notu — iki eksen tek cümlede.
     * İkisi birlikte yükseltildi: not ikisinde de aynı olmak zorunda, yoksa öğrencinin yeteneği
     * öğrenip öğrenmemesi o gün hangi varyantın seçildiğine bağlı kalırdı.
     */
    case GunlukHatirlatmaOvgu = 'gunluk_kontrol_ovgu_v5';

    /**
     * Günlük Kontrol kanalının ÜÇÜNCÜ varyantı: sapma bildirimi (2026-12-31, İP-E).
     *
     * `_v1` — yeni şablon, sürüm yükseltmesi değil. Düz/övgü ile AYNI slotu kullanır (aynı
     * gün, aynı saat, aynı URL butonu); ek mesaj değildir.
     *
     * ÜÇ PARAMETRE: `{{1}}` ad · `{{2}}` gözlenen dilim · `{{3}}` beyan edilen dilim. Düz ve
     * övgü varyantlarında tek parametre var; Meta onayında üçüne de örnek değer verildi.
     */
    case GunlukHatirlatmaSapma = 'gunluk_kontrol_sapma_v1';

    /**
     * Bu şablonun Meta'da sabit tanımlı QUICK_REPLY buton metinleri — `templates.docx`'ten
     * birebir, persona'dan bağımsız. Boş dizi = buton yok (kapanış ya da zorunlu bilgilendirme).
     *
     * Yalnızca REAKTİF gönderimde okunur ({@see \App\Controller\WhatsAppWebhookController}):
     * şablon gönderiminde butonlar zaten Meta'daki onaylı tanımdan gelir.
     *
     * @return string[]
     */
    public function butonlar(): array
    {
        return match ($this) {
            self::T1Secenek1 => ['Şimdi başla', 'Daha sonra'],
            self::T1Secenek2 => ['Şimdi başla', 'Daha sonra'],
            // 2026-12-27: üçüncü varyant bir TIRMANMA — M1'in buton setiyle BİREBİR aynı, yani
            // {@see \App\Enum\BarrierType::fromButonMetni()} değişmeden çalışır.
            self::T1Secenek3 => ['Zamanım yok', 'İçerik zor', 'Motivasyonum düşük'],
            self::T1SimdiBaslaKapanis, self::T1DahaSonraKapanis => [],

            self::M1AcilisT2, self::M1AcilisT3, self::M1AcilisT4 => ['Zamanım yok', 'İçerik zor', 'Motivasyonum düşük'],

            self::ZamanTakip, self::MotivasyonGecerliTakip => ['Haftada 1 oturum', 'Tempo aynı kalsın', 'Ara vermek istiyorum'],
            // 2026-10-12 (kullanıcı kararı): "Gece" "Öğle" ile değiştirildi (Sabah/Öğle/Akşam).
            self::ZamanSaatSorusu => ['Sabah', 'Öğle', 'Akşam'],
            self::ZamanSaatKapanis, self::ZamanTempoKapanis, self::ZamanDonusKapanis => [],
            self::ZamanDonusSorusu => ['1 hafta sonra', '2 hafta sonra', 'Mesaj göndermeyin'],

            self::ZorlukTakip => ['Materyale geri dön', 'Notumu bırakayım'],
            self::ZorlukMateryalKapanis => [],
            self::ZorlukNotSorusu => ['Konuyu anlamadım', 'Örnekler yetersizdi', 'Çok karmaşık geldi'],
            self::ZorlukNotKapanis => [],

            self::MotivasyonTakip => ['Evet, geçerli', 'Emin değilim'],
            self::MotivasyonEminDegilKapanis => [],

            self::KapanisK1, self::KapanisK2, self::KapanisK3, self::KapanisK4 => [],

            // 2026-10-29 (kullanıcı kararı): bu ikisinin butonu QUICK_REPLY DEĞİL, URL. Metin
            // yalnızca kayıt amaçlı duruyor -- bu şablonlar hiç reaktif gönderilmiyor, yani
            // buradan okunup interaktif buton olarak kurulmuyor.
            self::GunlukHatirlatmaDuz, self::GunlukHatirlatmaOvgu,
            self::GunlukHatirlatmaSapma => ["E-kampüs'e git"],

            self::T2SinavOncesiV1 => ['Göz atacağım', 'Zaten çalışıyorum', 'Şu an uygun değil'],
            self::T2SinavOncesiV2 => ['İyi gidiyor', 'Biraz zorlanıyorum', 'Henüz başlamadım'],
            self::T2SinavOncesiV3 => ['Göz atacağım', 'Şu an gerek yok'],
            self::T2SinavOncesiV4 => ['Göz atacağım', 'Gerek yok'],

            self::T2NormalV1, self::T2NormalV2, self::T2NormalV3,
            self::T3NormalV1, self::T3NormalV2, self::T3NormalV3 => ['İyi, devam ediyorum', 'Yoğunum', 'Destek lazım'],
            self::T3SinavOncesiV1 => ['Evet', 'Şimdilik gerek yok'],
            self::T3SinavOncesiV2 => ['Konu tekrarı', 'Şu an gerek yok'],
            self::T3SinavOncesiV3 => ['Planlı gidiyor', 'Biraz dağınık', 'Henüz oturmadı'],

            self::T4NormalV1Norm => ['Evet', 'Şimdi değil'],
            self::T4NormalV2Notr => ['Olur', 'Şimdilik geç'],
            self::T4SinavOncesiV1 => ['Evet', 'Hayır'],
            self::T4SinavOncesiV2 => ['Evet, netleştirdim', 'Henüz değil'],

            self::SinavGunuVizeEtkilesimVar, self::SinavGunuVizeEtkilesimYok,
            self::SinavGunuFinalEtkilesimVar, self::SinavGunuFinalEtkilesimYok => [],

            self::Hatirlatma72Saat => ['Evet', '1 hafta sonra', 'Mesaj göndermeyin'],

            // 2026-12-08: `_v3` ile çıkış butonu kaldırıldı — tek buton kaldı. Çıkış artık
            // yalnızca ifadeyi yazarak ({@see \App\Controller\WhatsAppWebhookController}'daki
            // koşulsuz dal) isteniyor.
            self::TanitimT0 => ['Tamam'],
        };
    }

    /**
     * Bu mantıksal noktanın, verilen persona için GERÇEK Meta şablon adı — `config/whatsapp/templates.json`'daki
     * `name` alanıyla birebir eşleşir. `$persona` ZORUNLUDUR (Sınav Günü dahil — 2026-10-10'dan
     * sonra o da kişiselleştirildi), `null` geçilirse `\InvalidArgumentException` fırlatılır.
     */
    public function metaAdiPersonaIcin(?Persona $persona): string
    {
        if (null === $persona) {
            throw new \InvalidArgumentException(sprintf('%s kişiselleştirilmiş bir nokta — persona zorunlu.', $this->value));
        }

        return $this->value.'_'.strtolower($persona->value);
    }
}
