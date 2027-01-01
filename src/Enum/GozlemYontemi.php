<?php

namespace App\Enum;

/**
 * Bir (öğrenci, faz) kombinasyonu için `student_profile.observed_time_window_*` saatini
 * ZİNCİRİN HANGİ KADEMESİNİN ürettiği — Python `mesaj_zamanlamasi_dilim.py`'nin yazdığı
 * `yontem` etiketiyle birebir eşleşir.
 *
 * ANLAM KAYMASI — TARİHLİ KAYIT (2026-12-30). Bu alan **2026-12-30'a kadar** şunu
 * gösteriyordu: *"öğrencinin o fazda >= `MIN_FAZ_GOZLEM_ESIGI` (4) gözlemi var mı"* — o sabit
 * 2026-12-30'da üretimden ÇIKTI (emekli saat modelinin eşiğiydi; bkz. `reports/method.md` §4.1) — ve o
 * 4, karma etkiler modelinin λ formülünden geliyordu (`mesaj_zamanlamasi_hibrit.py`).
 * O tarihten sonra alan **zincirin kademesini** gösterir ve eşik değişmiştir. Aynı kolon,
 * farklı anlam, farklı türetme: eski veriyi okuyan biri hangi anlamla karşı karşıya
 * olduğunu bilmelidir. `student_profile`'daki değerler haftalık üzerine yazıldığı için eski
 * anlamlı satırlar bir hafta içinde temizlenir; `dilim_tahmini_gecmisi`'ndekileri
 * `hesap_surumu` kolonu ayırır (`reports/zamanlama-uygulama-listesi.md` T1, T2).
 *
 * MEVCUT İKİ DEĞER YENİDEN TANIMLANMADI, küme genişletildi — aşırı yüklemek yerine
 * kademeleri açıkça saymak tercih edildi.
 *
 * | Değer | Zincir kademesi (bkz. `reports/zamanlama-dilim-plani.md` §2.3) |
 * |---|---|
 * | {@see self::SecenekBBireysel} | [A] bu dönem, **bu fazdaki** dilim |
 * | {@see self::SecenekBDonem}    | [A] bu dönem, **diğer fazlardan** dilim |
 * | {@see self::SecenekBOnceki}   | [B] **geçen yılın** aynı dönemi, aynı fazı |
 * | {@see self::SecenekAFallback} | [C] popülasyon dilimi / varsayılan |
 */
enum GozlemYontemi: string
{
    /** [C] Popülasyon dilimi ya da varsayılan — öğrenciye özgü DEĞİL. */
    case SecenekAFallback = 'secenek_a_fallback';

    /** [A] Öğrencinin bu dönemde, BU FAZDAKİ kendi modal dilimi. */
    case SecenekBBireysel = 'secenek_b_bireysel';

    /**
     * [A] Öğrencinin bu dönemdeki kendi modal dilimi, ama bu fazda verisi olmadığı için
     * DİĞER FAZLARDAN hesaplanmış (2026-12-30).
     *
     * Niçin ayrı bir değer: hacim eşlenmiş sınamada faz bazlı kestirim normal haftada
     * dış-faz verisini 3,7 puan geçiyor (plan §3.5, TABLO 5; McNemar p = 0,001). Yani bu
     * kademe bireyseldir ama faz bazlı olanı kadar isabetli değildir; ikisini aynı etiket
     * altında toplamak o farkı görünmez kılardı.
     */
    case SecenekBDonem = 'secenek_b_donem';

    /**
     * [B] Geçen yılın aynı dönemindeki, aynı fazdaki kendi dilimi (2026-12-30) — bu dönem
     * `GECMIS_BIRAKMA_ESIGI` (4) birime ulaşmadığı için devralındı.
     *
     * Bireyseldir ama BU DÖNEME ait değildir: beyan bu döneme, kanıt geçen yıla aittir.
     * Bu yüzden {@see self::beyanaOneriYapabilirMi()} `false` döner.
     */
    case SecenekBOnceki = 'secenek_b_onceki';

    /**
     * Bu kademenin ürettiği gözlem, öğrencinin kendi BEYANINI gözden geçirme ÖNERİSİ
     * doğurabilir mi.
     *
     * BEYAN SESSİZCE EZİLMEZ (plan §2.2, K2) — bu metot "ezer mi" sorusunu değil, "önerme
     * hakkı var mı" sorusunu yanıtlar. Yalnızca öğrencinin KENDİ BU DÖNEMKİ verisi önerme
     * hakkı doğurur: popülasyon dilimi öğrenciye özgü değildir, geçen yılın dilimi ise bu
     * döneme ait değildir.
     */
    public function beyanaOneriYapabilirMi(): bool
    {
        return match ($this) {
            self::SecenekBBireysel, self::SecenekBDonem => true,
            self::SecenekAFallback, self::SecenekBOnceki => false,
        };
    }
}
