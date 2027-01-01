<?php

namespace App\Service;

use App\Enum\EngagementTrigger;
use App\Enum\Phase;
use App\Repository\OgrenciErisimOzetiRepository;
use App\Repository\OgrenciRepository;
use App\Repository\StudentProfileRepository;
use App\Repository\TermPhaseRepository;

/**
 * Öğrenci başına günlük etkileşim tetikleyicilerini (T1-T4) hesaplar ve öncelik sırasına
 * (T1 > T2 > T3 > T4) göre en yüksek öncelikli tetikleyiciyi belirler:
 *
 * - T1: dönem başlangıcından bu yana >= 7 gün geçmiş VE `ogrenci_erisim_ozeti`'nde bu
 *   öğrenci için hiç erişim kaydı yok.
 * - T2: son erişimden bu yana >= 7 gün geçmiş (faz ayrımı korunuyor ama iki sabit şu an
 *   AYNI değerde — bkz. {@see self::T2_THRESHOLD_DAYS_SINAV_ONCESI}).
 * - T3: **İKİ ARDIŞIK** haftalık yarılanma — `buHafta < gecenHafta/2` VE
 *   `gecenHafta < oncekiHafta/2` (2026-11-06, ölçüm gerekçesiyle; bkz.
 *   {@see self::T3_DUSUS_ORANI}).
 * - T4: yalnızca 4./8./12. hafta kontrol noktalarında ve yalnızca kohort referansı bilgi
 *   taşıyorsa ({@see self::T4_MIN_ANLAMLI_ESIK}), kümülatif erişim (dönem başından bugüne)
 *   kohort medyanının **yarısının** altındaysa ({@see self::T4_KOHORT_ORANI} = 0,50,
 *   2026-12-29'da 0,70'ten düşürüldü). **Kohort = öğrencinin KENDİ BÖLÜMÜ** (2026-12-31,
 *   kullanıcı kararı; öncesinde havuzun tamamıydı) — bkz.
 *   {@see self::kohortMedyanlariniHesapla()}.
 *
 * Veri kaynağı: `ogrenci_erisim_ozeti` — `materyal_erisim_log`/`sinav_sonucu`'ndan Python
 * tarafında TÜRETİLMİŞ hafif bir özet tablosu (bkz. {@see \App\Entity\OgrenciErisimOzeti}'nin
 * docblock'u). Bu sınıf ham logları TARAMAZ; yalnızca o özeti okur ve eşik/öncelik iş
 * kurallarını (T1-T4'ün kendisi) uygular — sorumluluk ayrımı proje kararıdır.
 *
 * Sınav Günü fazında (bkz. `term_phases`) T1-T4'ün TAMAMI devre dışı kalır — Donem_Mesaj_
 * Takvimi_ve_Sablonlari.docx: "Sınav günlerinde T1–T4 tetikleyicileri ve engel teşhisi akışı
 * tamamen devre dışı kalır." O gün yerine tek yönlü, seçeneksiz bir "iyi şanslar" mesajı
 * gider (bkz. {@see \App\Service\TriggerMessageCatalog::SINAV_GUNU_MESAJLARI}).
 *
 * `student_profile.silence_until` bugünden ileri bir tarihse öğrenci tam olarak susturulur:
 * hiçbir tetikleyici hesaplanmaz.
 *
 * Not: Öğrenci bazlı bir kayıt tarihi/dönem alanı henüz şemada yok, bu yüzden dönem
 * başlangıcı ve dönem kimliği kod içinde sabit tutuluyor (bkz. proje kararı) — yeni bir
 * dönem başladığında {@see self::TERM_START_DATE} ve {@see self::TERM_ID} güncellenmeli.
 */
class DailyTriggerEvaluator
{
    /**
     * 2026-11-03 (kullanıcı kararı): `private` → `public`. {@see \App\Service\PersonaResolver}
     * yaşı "şimdi"ye göre değil DÖNEM BAŞLANGICINA göre hesaplıyor (dönem içinde 25/65 yaşına
     * giren öğrencinin hitap kademesi — dolayısıyla tonu — ortasında kaymasın diye). Tek
     * kaynakta tutulsun diye orada kopyalanmıyor, buradan okunuyor.
     */
    public const string TERM_START_DATE = '2027-02-23';
    public const int TERM_ID = 1;

    /** T1: dönem başlangıcından bu yana en az bu kadar gün geçmiş olmalı. */
    private const int T1_MIN_DAYS_SINCE_TERM_START = 7;

    /**
     * KÜRESEL SESSİZLİK eşiği (gün) — son DİNLEYEN mesajdan bu kadar gün geçtiyse bu öğrenci
     * için tüm proaktif kanallar durur (2026-12-27, kullanıcı kararı;
     * `sessizlik-tasarimi-taslak.md` §1.2).
     *
     * Muhakemeye dayanandır, kalibre edilmemiştir — ve öyle etiketlenmelidir (2026-12-29'da
     * yeniden onaylandı; kategori H).
     *
     * GEREKÇE 2026-12-29'DA YENİDEN YAZILDI. Eski hâli şuydu: "7 seçildi çünkü tetikleyici
     * tarafındaki mevcut ufuk da 72+72 ≈ 6 gün." O cümle ARTIK VAR OLMAYAN bir ufka atıf
     * yapıyordu: 72+72'lik iki aşamalı döngü, tam da bu kuralın YERİNE GEÇTİĞİ mekanizmadır ve
     * aynı gün (2026-12-27) kaldırılmıştır. Zincir —
     *     7 gün ← ~6 gün ← 72+72 ← 144 ≤ 168 ← iki aşamalı döngü (KALDIRILDI)
     * — kökünde geçersizdir. Süreklilik argümanı olarak savunulabilir, ARİTMETİK GEREKÇE
     * olarak sunulamaz (bkz. {@see \App\Service\ResponseFollowUpPolicy::YANITSIZLIK_ESIGI_SAAT},
     * aynı tuzağın kaynağı).
     *
     * YÜRÜRLÜKTEKİ GEREKÇE: 7 = TAKVİM HAFTASI, yani haftalık sıklık sınırının penceresiyle
     * aynı birim ({@see \App\Service\MessageFrequencyPolicy}, sayaç ISO hafta tabanlı); ayrıca
     * kaldırılan iki aşamalı döngünün ~6 günlük ufkuyla SÜREKLİLİK sağlar.
     *
     * AYNI ZAMANDA BİR DOZ PARAMETRESİDİR: yanıt vermeyen öğrenci için müdahalenin toplam
     * süresini ve en kötü durumda alınacak mesaj sayısının üst sınırını belirler. Kalibrasyonu,
     * sessizliğe giren öğrencilerin yeniden etkileşime geçme olasılığının gün bazında
     * dağılımını gerektirir; bu veri pilot öncesinde MEVCUT DEĞİLDİR.
     *
     * NİYE VAR: sistem bir HATIRLATICIDIR, asistan değil — "bazen açılıp kapanan bir yayın"
     * (kullanıcı çerçevesi). Yayının dinleyeni olmadığında durması doğru davranıştır. Bugüne
     * kadar bu ilkenin yalnızca YARISI uygulanıyordu: tetikleyici kanalı kendini susturuyor,
     * Günlük Kontrol kanalı susmuyordu (jüri oturumu 01, S3).
     */
    private const int SESSIZLIK_ESIGI_GUN = 7;

    /** T2: normal fazda, son erişimden bu yana eşik (gün). 2026-10-22 kullanıcı kararı:
     * "bir hafta" — 2024/2 geçmiş dönem verisiyle yapılan F1-optimum kalibrasyonu (bkz.
     * python/kalibrasyon/t2_esik.py) 30 gün civarını işaret etmişti, ama bu, daha
     * kademeli/temkinli bir ilk adım olarak tercih edildi. */
    private const int T2_THRESHOLD_DAYS_NORMAL = 7;

    /**
     * T2: sınav öncesi fazda eşik. 2026-10-22 kullanıcı kararı: ŞİMDİLİK Normal ile AYNI
     * değer kullanılıyor — kalibrasyon betiği bu fazlarda recall'un veri setinin takvim
     * yapısı yüzünden doyuma uğradığını gösterdi (bkz. python/kalibrasyon/t2_esik.py modül
     * docstring'i), yani ayrı bir sınav-öncesi değerini şu an için ayrıca gerekçelendirecek
     * veri yok. Faz ayrımının kendisi (sinavOncesiMi() kontrolü) BİLEREK kaldırılmadı — iki
     * sabit birbirinden bağımsız kalmaya devam ediyor, ileride ayrışabilir.
     */
    private const int T2_THRESHOLD_DAYS_SINAV_ONCESI = 7;

    /**
     * T3: haftalık erişimin bir önceki haftaya göre düşüş oranı. Tetiklenmek için
     * İKİ ARDIŞIK hafta bu oranın altına inmiş olmalı (2026-11-06, kullanıcı kararı):
     * `buHafta < gecenHafta * 0,5` VE `gecenHafta < oncekiHafta * 0,5` — yani iki haftada
     * çeyreğe inme.
     *
     * NİYE İKİ ARDIŞIK: tek bir karşılaştırma geçici dalgalanmayı kalıcı düşüşten ayırt
     * edemiyor. Salınan ama sağlıklı bir öğrenci (haftalık 10·4·11·5·12·4) eski kuralda ÜÇ
     * kez yanlış alarm üretiyordu; gerçekten düşen bir öğrenci (12·5·2·1) de iki kez. İki
     * ardışık yarılanma şartı salınımı filtreler, çünkü salınımda ikinci hafta YÜKSELİR.
     *
     * ÖLÇÜM (2024-2025 bahar, 2025-03-03 → 2025-05-25 penceresi — dönem başı + 21 gün,
     * çünkü T3 üç haftalık geçmiş ister — 49.440 öğrenci):
     *
     *                            tetiklenen gün | en az bir kez tetiklenen öğrenci | kaldıraç
     *   eski (tek yarılanma)            %51,9   |            %65,1                 |  1,44×
     *   yeni (iki ardışık)              %13,0   |            %41,0                 |  1,60×
     *
     * ÜRETİCİ VE TAM ÇAĞRI (2027-01-01'de doğrulandı):
     *
     *   python kalibrasyon/t3_dusus_orani.py --yil 2024 --donem 2 \
     *       --pencere-basi 2025-03-03 --pencere-sonu 2025-05-25
     *
     * PENCERE BAYRAKLARI OLMADAN SAYILAR TUTMAZ: betik öntanımlı olarak ham veri aralığının
     * tamamını (2025-02-03 → 2025-06-28, 146 gün) kullanır ve %15,2 / %53,5 / 1,50× verir.
     *
     * SAYILAR 2027-01-01'DE DÜZELTİLDİ. Önceki hâli %55,4 / %95,1 / 1,37× ve
     * %12,1 / %41,7 / 1,71× idi ve üretici betik geri geldiğinde YENİDEN ÜRETİLEMEDİ — betiğin
     * kendi doğrulama kontrolü düştü. Pencere kırpması farkın çoğunu kapattı (iki ardışık
     * öğrenci payı %41,0 ↔ beyan edilen %41,7) ama tek yarılanmanın öğrenci payı hâlâ 30 puan
     * uzak; öğrenci sayısı da 654 fazla (49.440 ↔ 48.786), yani popülasyonda belgelenmemiş bir
     * süzgeç farkı var. Koşulabilir bir üretici varken yeniden üretilemeyen sayıları korumak
     * `/olcum` kuralına aykırı olduğu için betiğin çıktısı esas alındı.
     *
     * İDDİA DEĞİŞMEDİ: iki ardışık kural hâlâ tek kuralın dörtte biri kadar tetikleniyor
     * (%13,0 ↔ %51,9) ve kaldıracı daha yüksek (1,60× ↔ 1,44×).
     *
     * Kaldıraç = tetiklenme sonrası 7 gün sessiz kalma olasılığının taban orana bölümü.
     *
     * REDDEDİLEN İKİ ALTERNATİFİN ÜRETİCİSİ YOK (açık borç, `method.md` §7.9): "kendi haftalık
     * ortalamasının altı" tetiklenmeyi %68'e çıkarıp kaldıracı 1,22'ye düşürmüş, "koşul 7 gün
     * üst üste" öğrenci oranını %89,8'de bırakmıştı. `t3_dusus_orani.py`'nin `YAPILAR` listesi
     * yalnızca `tek` ve `iki_ardisik` içeriyor; bu iki sayı HİÇBİR betikten üretilemiyor ve
     * tezde kullanılacaksa önce üretici yazılmalı.
     *
     * KAPSAM BOŞLUĞU YOK: tamamen duran öğrenci T3'ün değil T2'nin işi (ve T2 daha yüksek
     * öncelikli). Bir hafta düşüp toparlanan öğrenci ise zaten mesaj gerekmeyen gruptur —
     * ölçüm onların sonraki hafta sessizliğe gitme olasılığının düşük olduğunu gösteriyor.
     *
     * BEDELİ: iki karşılaştırma üç haftalık geçmiş gerektirdiği için T3, dönemin ilk ~3
     * haftasında hiç tetiklenemez. T3 bir EĞİLİM tetikleyicisi olduğundan bu kabul edildi.
     *
     * İKİNCİ BEDEL — SINAV GÜNÜ ŞİŞMESİ, KABUL EDİLMİŞ (2026-12-31, kullanıcı kararı).
     * Haftalık sayımlar `ogrenci_erisim_ozeti`'nden geliyor ve orada sınav günleri HARİÇ
     * TUTULMUYOR (zamanlama modellerinde tutuluyor — İP-F/Z15). Sınav günleri dönemin
     * %13,9'u ama İÇİNDE BULUNDUKLARI 7 günlük pencerenin **%30,4 ve %31,2'si**; bu şişme
     * komşu pencerelerde yapay yarılanma üretiyor. Ölçüldü (`gerekce/sinav_gunu_tetikleyici.py`,
     * üretim semantiğiyle — her gün değerlendirme, kayan pencereler):
     *
     *   T3 tetiklenmesi          | sınav günleri DÂHİL | HARİÇ   | fark
     *   öğrenci-GÜN              |       116.824       | 103.766 | %-11,2
     *   ayrı öğrenci-HAFTA       |        53.333       |  45.782 | %-14,2
     *
     * Kaybolan tetiklenmelerin **%100'ü** `gecen_hafta` (%49,0) ya da `onceki_hafta`
     * (%51,0) penceresinde sınav günü taşıyordu — yani kayıp dönem geneline yayılmıyor,
     * tam olarak sınav günlerinin düştüğü yerde yoğunlaşıyor.
     *
     * NİÇİN YİNE DE ELENMEDİ: eleme `ogrenci_erisim_ozeti`'nde yapılırdı ve o tablo T1/T2
     * tarafından da okunuyor. Elenseydi 2.402 öğrencinin `son_erisim`'i NULL olur (T1'in
     * "hiç erişim yok" kümesine girerlerdi) ve 11.086 öğrencininki geriye kayardı
     * (2.702'sinde kayma >= 7 gün, yani tek başına T2 eşiğini geçirirdi). Sınav günü sisteme
     * GİREN öğrenciye "hiç giriş yapmamışsınız" demek olgusal olarak yanlış olurdu. Yalnızca
     * T3 için ayrı üç sütun açmak da reddedildi: aynı tabloda iki semantik taşımanın
     * karmaşıklığı, %14,2'lik kazancı karşılamıyor (kullanıcı kararı).
     *
     * TEZDE RAPORLANACAK: "T3 tetiklenmelerinin yaklaşık %14'ü sınav haftası sıçramasının
     * komşuluğunda oluşan yapay yarılanmalardır."
     */
    private const float T3_DUSUS_ORANI = 0.5;

    /** T4: yalnızca bu hafta kontrol noktalarında değerlendirilir (dönem başından itibaren, 1-indeksli). */
    private const array T4_KONTROL_NOKTALARI_HAFTA = [4, 8, 12];

    /**
     * T4: kümülatif erişim, kohort medyanının bu oranının altında kalırsa tetiklenir.
     *
     * 2026-12-29 (kullanıcı kararı): **0,70 → 0,50.** Oran artık taranmış bir eğri
     * üzerinde BEYAN EDİLMİŞ bir işletim noktasıdır (kategori I → C); öncesinde izi
     * sürülemiyordu (`Donem_Mesaj_Takvimi_ve_Sablonlari.docx`'ten devralınmış görünüyor).
     * Üretici betik: `python/kalibrasyon/t4_kohort_orani.py`.
     *
     * ÖLÇÜM (2024/2 = Şubat-Haziran 2025, 53.431 öğrenci, 12. hafta kontrol noktası —
     * 4. ve 8. hafta ön koşulu sağlamadığı için SESSİZ, bkz. {@see self::T4_MIN_ANLAMLI_ESIK}).
     * Sonuç, kontrol noktasından SONRAKİ ayrık pencerede tanımlı (tahmin edici sonucun
     * parçası olmasın diye):
     *
     *   oran | tetiklenen pay | kaldıraç | duyarlılık
     *   0,20 |     %29,7      |  1,68×   |   %49,7     <- kaldıraç tepesi
     *   0,30 |     %32,8      |  1,67×   |   %54,7
     *   0,50 |     %38,9      |  1,63×   |   %63,2     <- SEÇİLEN
     *   0,70 |     %44,4      |  1,57×   |   %69,8     <- eski değer
     *   1,00 |     %49,5      |  1,52×   |   %75,1     <- düpedüz "medyanın altında"
     *
     * NİÇİN 0,50 — veri bir optimum DAYATMIYOR, eğri düz (kaldıraç uçtan uca
     * 1,52×-1,68×, yani %10). Seçim bu yüzden beyan edilmiş bir ölçütle yapıldı ve o
     * ölçüt duyarlılık DEĞİL: kopacak öğrenciyi yakalamak T1'in (hiç erişim yok) ve
     * T2'nin (7 gün sessiz) işidir, ikisi de T4'ten yüksek önceliklidir. T4'ün kendine
     * ait işi NORM KARŞILAŞTIRMASI tekniğini denemektir (Münscher, Vetter ve Scheuerle,
     * 2016 — sosyal referans noktası) ve o teknik ancak karşılaştırma GERÇEKTEN
     * anlamlıyken çalışır.
     *
     * 0,70'in sorunu eğrinin en kötü yerinde durmasıydı: hacmi ödüyor ama isabet satın
     * almıyordu. Düpedüz "medyanın altında" kuralından (ki o, medyanın TANIMI gereği
     * kohortun yarısını yakalar) yalnızca 0,05× daha isabetliyken yine kohortun
     * neredeyse yarısına dokunuyordu. 12. haftada medyan 16 iken eşik 11,2 demekti;
     * 11 erişimi olan öğrenciye "diğerlerine kıyasla daha az etkileşimdesiniz" demek
     * olgusal olarak doğru ama RETORİK olarak savunulamaz.
     *
     * 0,50'de eşik 8 olur — "medyanın yarısı kadar bile erişimi yok". Projenin kendi
     * sözlüğüyle de tutarlı: {@see self::T3_DUSUS_ORANI}'nda "yarılanma" tanımsal birim
     * olarak ilan edildi (2026-12-29).
     *
     * NİÇİN DAHA AŞAĞI DEĞİL: 0,20'de eşik 3,2 olur ve yakalanan küme T1'in kümesine
     * yakınsar — 0,10'da kaldıraç zaten DÜŞÜYOR (1,64×), grup o kadar daralıyor ki
     * sinyal kayboluyor. Alt sınır ampirik değil TAKSONOMİKTİR.
     *
     * SINIRLILIKLAR (tezde raporlanmalı):
     * - Tek dönemin TEK kontrol noktasından ölçüldü; 4. ve 8. hafta sessizdi.
     * - Kohort medyanı popülasyonu: sıfır erişimliler DÂHİL ({@see self::kohortMedyanlariniHesapla()},
     *   `?? 0`) — bu tanımla havuz medyanı 12. haftada 16, yalnızca >= 1 erişimlilerde 20
     *   olurdu (eşik 8,0'a karşı 10,0). Tanım DEĞİŞMEDİ; dâhil etme kararı sürüyor.
     * - **ÖLÇÜM HAVUZ MEDYANIYLA YAPILDI, KOHORT ARTIK BÖLÜM** (2026-12-31): yukarıdaki
     *   tarama tek bir 53.431 kişilik medyan üzerinden koşuldu; üretim artık bölüm başına
     *   medyan hesaplıyor. Oranın kendisi (0,50) ölçeksiz olduğu için taşınıyor, ama
     *   "tetiklenen pay / kaldıraç" sütunları bölüm kohortunda birebir geçerli DEĞİL —
     *   bölüm medyanları havuz medyanından farklı çıkabilir. Bölüm bilgisi dolu bir dönem
     *   verisi gelince tarama bölüm bazında YENİDEN koşulmalı.
     * - Şubat-Haziran 2026 verisi gelince aynı betikle YENİDEN koşulmalı.
     */
    private const float T4_KOHORT_ORANI = 0.5;

    /**
     * T4 ÖN KOŞULU (2026-11-07, kullanıcı kararı): kontrol noktasında olmak yetmez, kohort
     * referansının BİLGİ TAŞIMASI da gerekir — `kohortMedyani * T4_KOHORT_ORANI` bu değerden
     * büyük olmalı. Yani T4 eşiği, EN AZ BİR erişimi olan bir öğrenciyi yakalayabilmelidir.
     *
     * NEREDEN TÜRETİLDİ (veriye uydurulmuş bir sayı DEĞİL): eşik 1'in altına inerse T4'ün
     * yakaladığı küme yalnızca "hiç erişimi olmayan" öğrencilerden oluşur — ki onlar zaten
     * T1'in kümesidir ve T1 öncelik sırasında T4'ün üstündedir. O durumda T4 ayrı bir
     * tetikleyici olmaktan çıkar, T1'in alt kümesine dönüşür. Ön koşul bu taksonomik
     * ayrımdan çıkıyor, ölçümden değil.
     *
     * GEÇERLİLİK GEREKÇESİ: T4 metinleri kohort karşılaştırması içerir ("diğer öğrencilere
     * kıyasla daha az etkileşimde olduğunuz fark edildi", bkz. {@see TriggerMessageCatalog}).
     * Medyan öğrencinin de 0 erişimi varken bu cümle OLGUSAL OLARAK YANLIŞTIR — kohort henüz
     * başlamamıştır. Ön koşul, yanlış bir karşılaştırma iddiasını engeller.
     *
     * ÖLÇÜM / SINIRLILIK (2024-2025 bahar, dönemde en az bir erişimi olan 49.384 öğrenci,
     * resmî ders başlangıcı 2025-02-10'a göre kohort medyanı):
     *
     *   4. hafta: 0   |   8. hafta: 1   |   12. hafta: 19
     *
     * Yani referans veride ön koşul YALNIZCA 12. haftada sağlanıyordu. Bu popülasyonda ilk
     * erişim çift modlu ve takvim olaylarına kilitli (%23,2'si canlı derslerin başladığı 4.
     * haftada, %25,0'ı ara sınav haftası olan 10. haftada), bu yüzden kümülatif bir kohort
     * medyanı ara sınav sıçramasından önce ayırt edici değil. T4, dört tetikleyici arasında
     * ampirik olarak EN ZAYIF olanıdır; bu, çalışmanın bilinen bir sınırlılığı olarak
     * raporlanıyor (bkz. Kisisellestirilmis_Mesaj_Modeli.docx Bölüm 9).
     *
     * NİÇİN KONTROL NOKTALARI OYNATILMADI: 4. haftanın hiç tetiklenmediği görülünce ilk akla
     * gelen çözüm "4'ü 6 yap" oldu, ama ölçüm bunu çürüttü — resmî başlangıca göre 6. haftada
     * medyan HÂLÂ 0. Ayrıca tek dönemin takvimine uydurulmuş bir hafta sayısı savunulamazdı;
     * [4, 8, 12] ise bir ilke (14 haftalık dönemde 4 hafta arayla üç eşit nokta). Kusur
     * haftalarda değil, beyan edilmemiş ön koşulda olduğu için düzeltme buraya yapıldı.
     */
    private const float T4_MIN_ANLAMLI_ESIK = 1.0;

    /**
     * `bolum_kodu` boş olan öğrencilerin kohort anahtarı. Boş dizgi DEĞİL: gerçek bir bölüm
     * kodu asla bu değere eşit olmamalı, yoksa iki kova sessizce birleşir.
     */
    private const string BOLUMU_BILINMEYEN = '__bolum_yok__';

    public function __construct(
        private readonly OgrenciRepository $ogrenciRepository,
        private readonly StudentProfileRepository $studentProfileRepository,
        private readonly TermPhaseRepository $termPhaseRepository,
        private readonly OgrenciErisimOzetiRepository $erisimOzetiRepository,
    ) {
    }

    /**
     * @return list<EngagementTriggerResult>
     */
    public function evaluateAll(?\DateTimeImmutable $today = null): array
    {
        $today = ($today ?? new \DateTimeImmutable())->setTime(0, 0);
        $termBaslangici = (new \DateTimeImmutable(self::TERM_START_DATE))->setTime(0, 0);

        $ogrenciNolar = $this->ogrenciRepository->findAllOgrenciNolar();
        $silenceUntilByStudent = $this->studentProfileRepository->findSilenceUntilByStudent();
        // Küresel sessizlik girdileri (2026-12-27). İkisi de toplu okunuyor — bu metot 53 bin
        // öğrenciyle çağrılıyor, öğrenci başına sorgu OOM'a giden yoldur (2026-10-20'de bir kez
        // yaşandı, bkz. EvaluateDailyTriggersCommand'in Günlük Kontrol döngüsündeki not).
        $sonDinleyenByStudent = $this->studentProfileRepository->findSonDinleyenMesajByStudent($ogrenciNolar);
        $ilkGidenByStudent = $this->studentProfileRepository->findIlkGidenMesajByStudent($ogrenciNolar);
        $erisimOzetleri = $this->erisimOzetiRepository->findByStudentIds($ogrenciNolar);
        $bolumKoduByOgrenci = $this->ogrenciRepository->findBolumKoduByOgrenciNo();

        $termGunSayisi = $today < $termBaslangici ? 0 : $termBaslangici->diff($today)->days;
        $mevcutHafta = intdiv($termGunSayisi, 7) + 1;
        $kontrolNoktasindaMi = in_array($mevcutHafta, self::T4_KONTROL_NOKTALARI_HAFTA, true);

        // KOHORT BÖLÜM BAZINDA (2026-12-31, kullanıcı kararı) — bkz.
        // {@see self::kohortMedyanlariniHesapla()}. Kontrol noktasında değilsek hiç
        // hesaplanmıyor: 53 bin değerin gruplanması boşa iş olurdu.
        $kohortMedyaniByBolum = $kontrolNoktasindaMi
            ? $this->kohortMedyanlariniHesapla($ogrenciNolar, $erisimOzetleri, $bolumKoduByOgrenci)
            : [];

        $aktifFaz = $this->termPhaseRepository->findActivePhase(self::TERM_ID, $today);
        $sinavGunuMu = Phase::SinavGunu === $aktifFaz;
        $t2Esigi = ($aktifFaz?->sinavOncesiMi() ?? false) ? self::T2_THRESHOLD_DAYS_SINAV_ONCESI : self::T2_THRESHOLD_DAYS_NORMAL;
        $termYeterinceEski = $termGunSayisi >= self::T1_MIN_DAYS_SINCE_TERM_START;

        $sonuclar = [];
        foreach ($ogrenciNolar as $ogrenciNo) {
            $ozet = $erisimOzetleri[$ogrenciNo] ?? null;
            $kumulatif = $ozet['donemKumulatifErisimSayisi'] ?? 0;

            $silenceUntil = $silenceUntilByStudent[$ogrenciNo] ?? null;
            if (null !== $silenceUntil && $silenceUntil > $today) {
                $sonuclar[] = new EngagementTriggerResult($ogrenciNo, null, true, null, $kumulatif);
                continue;
            }

            // KÜRESEL SESSİZLİK (2026-12-27): dinleyen yoksa yayın kapanır.
            //
            // TABAN ÇİZGİSİ ÜÇ DEĞERİN EN YENİSİ ve `silence_until`'ın orada olması ŞART
            // (kullanıcı kararı — taslağın ilk hâlindeki hatanın düzeltmesi): öğrenci "1 hafta
            // sonra" dediğinde o basış sayacı sıfırlıyor ama ara boyunca mesaj gönderilmediği
            // için yeni gelen mesaj da olamıyordu; ara bittiği gün sayaç çoktan eşiğe varmış
            // oluyor ve öğrencinin İSTEDİĞİ ara kalıcı sessizliğe dönüşüyordu — üstelik kapanış
            // metni ona "belirlediğin zamanda tekrar yazarım" diye söz vermişken.
            //
            // `ilkGiden` tabanı, hiç yazmamış öğrenci için gerekli; yoksa sayaç hiç başlamaz.
            // Hiç proaktif temas da olmamışsa (henüz hiçbir şey gönderilmemiş) yayın KAPANMAZ.
            $taban = $this->sessizlikTabani(
                $sonDinleyenByStudent[$ogrenciNo] ?? null,
                $silenceUntil,
                $ilkGidenByStudent[$ogrenciNo] ?? null,
            );
            // GÜN BAZINDA karşılaştırma (2026-12-28 düzeltmesi, S7/C1 senaryosundan): `diff()->days`
            // tam 24 saatlik blok sayıyor, yani taban 10:00'daysa ve `$today` gece yarısıysa
            // 7 takvim günü 6 olarak hesaplanıyordu — eşik, son mesajın SAATİNE göre kayıyordu.
            // Kural günle ifade edildiği için taban da güne normalize ediliyor.
            $tabanGunu = $taban?->setTime(0, 0);
            $yayinKapali = null !== $tabanGunu
                && $tabanGunu < $today
                && $tabanGunu->diff($today)->days >= self::SESSIZLIK_ESIGI_GUN;

            // YAYIN KAPALIYKEN DE TETİKLEYİCİ HESAPLANIR, erken çıkılmaz (2026-12-28 düzeltmesi,
            // S7/E1 senaryosundan). Eskiden burada `trigger: null` ile `continue` ediliyordu;
            // sonucu şuydu: faz sınırı yeniden denemesi hakkı verilse bile GÖNDERİLECEK
            // tetikleyici olmuyordu ve deneme sessizce boşa gidiyordu.
            //
            // Sorumluluk ayrımı: bu sınıf OLGU üretir ("tetikleyici şu, yayın kapalı"), gönderip
            // göndermeme POLİTİKASI {@see \App\Command\EvaluateDailyTriggersCommand}'a aittir —
            // `silence_until` dalı bunun istisnası, orada tetikleyici hiç hesaplanmaz çünkü
            // öğrencinin açık talebi var ve hiçbir koşulda gönderilmeyecek.

            $sonErisim = $ozet['sonErisimTarihi'] ?? null;
            $gecenGun = null !== $sonErisim ? $today->diff($sonErisim)->days : null;
            $buHafta = $ozet['buHaftaErisimSayisi'] ?? 0;
            $gecenHafta = $ozet['gecenHaftaErisimSayisi'] ?? 0;
            $oncekiHafta = $ozet['oncekiHaftaErisimSayisi'] ?? 0;

            // T4'ün kohort referansı ÖĞRENCİ BAŞINA değişir (kohort = kendi bölümü).
            // Kontrol noktasında olmak yetmez, referans BİLGİ TAŞIMALI; bkz.
            // {@see self::T4_MIN_ANLAMLI_ESIK} docblock'u. Bölümü haritada yoksa medyan 0
            // kalır ve ön koşul zaten sağlanmaz — T4 o öğrenci için sessizdir.
            $kohortMedyani = $kohortMedyaniByBolum[$bolumKoduByOgrenci[$ogrenciNo] ?? self::BOLUMU_BILINMEYEN] ?? 0.0;
            $kohortReferansiAnlamliMi = $kohortMedyani * self::T4_KOHORT_ORANI > self::T4_MIN_ANLAMLI_ESIK;

            $trigger = $sinavGunuMu ? null : match (true) {
                $termYeterinceEski && null === $sonErisim => EngagementTrigger::T1,
                null !== $gecenGun && $gecenGun >= $t2Esigi => EngagementTrigger::T2,
                $gecenHafta > 0
                    && $oncekiHafta > 0
                    && $buHafta < $gecenHafta * self::T3_DUSUS_ORANI
                    && $gecenHafta < $oncekiHafta * self::T3_DUSUS_ORANI => EngagementTrigger::T3,
                $kontrolNoktasindaMi
                    && $kohortReferansiAnlamliMi
                    && $kumulatif < $kohortMedyani * self::T4_KOHORT_ORANI => EngagementTrigger::T4,
                default => null,
            };

            $sonuclar[] = new EngagementTriggerResult($ogrenciNo, $trigger, false, $gecenGun, $kumulatif, yayinKapali: $yayinKapali);
        }

        return $sonuclar;
    }

    /**
     * Verilen tarihte {@see self::TERM_ID} için tanımlı faz (Normal/Sınav Öncesi/Sınav Günü),
     * `term_phases` içinde eşleşen bir aralık yoksa `null` (Normal gibi davranılmalı).
     * M1 gönderim kararı gibi dış tüketiciler için (bkz. {@see EngagementFlowService}).
     */
    public function aktifFaz(?\DateTimeImmutable $today = null): ?Phase
    {
        $today = ($today ?? new \DateTimeImmutable())->setTime(0, 0);

        return $this->termPhaseRepository->findActivePhase(self::TERM_ID, $today);
    }

    /**
     * @param int[] $degerler
     */
    /**
     * Bölüm kodu → kohort medyanı. T4'ün karşılaştırma kohortu, öğrencinin KENDİ BÖLÜMÜDÜR
     * (2026-12-31, kullanıcı kararı); öncesinde havuzun tamamı tek kohort sayılıyordu
     * (`SELECT ogrenci_no FROM ogrenci`, süzgeçsiz).
     *
     * NİÇİN BÖLÜM: T4'ün işi norm karşılaştırmasıdır (Münscher, Vetter ve Scheuerle, 2016 —
     * sosyal referans noktası) ve "diğer öğrenciler" ifadesinin öğrenci için ANLAMLI olması
     * gerekir. Program yükü, materyal hacmi ve sınav takvimi bölümden bölüme değişirken
     * havuz medyanı farklı programları aynı çizgide ölçüyordu.
     *
     * BEDELİ — ÖRNEKLEM HACMİ, BEYAN EDİLMİŞ RİSK. Bölüm kohortu küçüldükçe medyan örneklem
     * gürültüsünden savrulur: `python/gerekce/kohort_n_esik.py` TABLO 1 (gerçek dağılımdan, yerine
     * koymadan, 4000 tekrar) n = 20'de medyanın %95 aralığını 8-73, tam popülasyon eşiğine
     * göre KARAR UYUŞMAZLIĞINI ortalama %6,6 (en kötü %16,6) ölçtü; n = 200'de %2,3, n = 1000'de
     * %1,0. Üretim bölüm listesi dolduğunda n'in binler mertebesinde olması bekleniyor —
     * kullanıcı kararı bu beklentiye dayanır. **Pilotta n küçük kalırsa uyuşmazlık tezde
     * raporlanmalıdır**; T4 metni ("diğer öğrencilere kıyasla daha az etkileşimde") kohortun
     * hangi küme olduğunu söylemediği için metin iki tasarımda da olgusal olarak doğrudur.
     *
     * BÖLÜMÜ BOŞ OLANLAR AYRI BİR KOHORTTUR ({@see self::BOLUMU_BILINMEYEN}), süzülmez:
     * tarihsel erişim havuzu anonim geldi ve 53.431 satırın 53.331'inde `bolum_kodu` boş.
     * Süzülseydi T4 o öğrenciler için sessizce kapanırdı — yani bugünkü üretim davranışı
     * tamamen yok olurdu. Gruplanmaları, bölüm bilgisi gelene kadar eski (havuz) davranışını
     * korur. Bölüm kolonu dolduğunda bu kova kendiliğinden boşalır.
     *
     * @param int[]                                           $ogrenciNolar
     * @param array<int, array{donemKumulatifErisimSayisi?: int}> $erisimOzetleri
     * @param array<int, string|null>                         $bolumKoduByOgrenci
     *
     * @return array<string, float>
     */
    private function kohortMedyanlariniHesapla(
        array $ogrenciNolar,
        array $erisimOzetleri,
        array $bolumKoduByOgrenci,
    ): array {
        $degerlerByBolum = [];
        foreach ($ogrenciNolar as $ogrenciNo) {
            $bolum = $bolumKoduByOgrenci[$ogrenciNo] ?? self::BOLUMU_BILINMEYEN;
            // SIFIR ERİŞİMLİLER DÂHİL (`?? 0`): `T4_KOHORT_ORANI` ölçümü bu tanımla yapıldı,
            // tanım değişirse eşik de kayar. Bkz. o sabitin SINIRLILIKLAR notu.
            $degerlerByBolum[$bolum][] = $erisimOzetleri[$ogrenciNo]['donemKumulatifErisimSayisi'] ?? 0;
        }

        return array_map($this->medyanHesapla(...), $degerlerByBolum);
    }

    private function medyanHesapla(array $degerler): float
    {
        if ([] === $degerler) {
            return 0.0;
        }

        sort($degerler);
        $n = count($degerler);
        $orta = intdiv($n, 2);

        return 0 === $n % 2
            ? ($degerler[$orta - 1] + $degerler[$orta]) / 2
            : (float) $degerler[$orta];
    }

    /**
     * Küresel sessizlik sayacının taban çizgisi: üç değerin EN YENİSİ (2026-12-27).
     *
     * - son dinleyen gelen mesaj → öğrenci konuştuysa sayaç oradan başlar
     * - `silence_until` → öğrencinin İSTEDİĞİ ara, bittiği an sayacı sıfırlar
     * - ilk proaktif temas → hiç konuşmamış öğrencide sayacın başlangıcı
     *
     * Üçü de yoksa `null` döner ve yayın kapanmaz: henüz hiçbir şey gönderilmemiş bir öğrenciyi
     * "sessiz" saymak anlamsız olurdu.
     */
    private function sessizlikTabani(?string $sonDinleyen, ?\DateTimeImmutable $silenceUntil, ?string $ilkGiden): ?\DateTimeImmutable
    {
        $adaylar = array_filter([
            null !== $sonDinleyen ? new \DateTimeImmutable($sonDinleyen) : null,
            $silenceUntil,
            null !== $ilkGiden ? new \DateTimeImmutable($ilkGiden) : null,
        ]);

        if ([] === $adaylar) {
            return null;
        }

        return max($adaylar);
    }
}
