<?php

namespace App\Enum;

/**
 * Öğrencinin yaş grubu. 2026-11-03'ten (kullanıcı kararı) beri personanın **TEK girdisi** —
 * cinsiyet atama kuralından çıkarıldı, bkz. {@see Persona} ve
 * {@see \App\Service\PersonaResolver}.
 *
 * Yaş, "şimdi"ye göre değil **dönem başlangıcına** göre hesaplanır
 * ({@see \App\Service\DailyTriggerEvaluator::TERM_START_DATE}) — dönem içinde eşiği geçen
 * öğrencinin kademesi, dolayısıyla hitap biçimi ortasında kaymasın diye.
 *
 * ## Eşiklerin dayanağı — ikisi aynı güçte değil
 *
 * - **65 (İleri Yaş alt sınırı):** gerontoloji/WHO yakınsaması. Kavramsal dayanağı
 *   Baltes & Baltes (1990) Seçici Optimizasyon ve Telafi modeli — SOC ilkesi özellikle ileri
 *   yaşta sınırlı zaman/enerjinin önceliklendirilerek yönetilmesini öne çıkarır; metinlerdeki
 *   "kendi önceliklerinize göre" vurgusu bunun dile çevrilmiş hali. Carstensen ve ark. (1999)
 *   sosyoemosyonel seçicilik kuramı da aynı yönde, yönlü bir öngörü sağlar.
 * - **25 (Genç üst sınırı):** 2026-12-29 (kullanıcı kararı) **24 → 25**, gerekçe
 *   ARNETT'E BAĞLANDI. Önceki hâli `templates.docx`'teki 2'li Genç/Yetişkin ayrımından
 *   DEVRALINMIŞTI ve izi sürülemiyordu (kategori I).
 *
 *   Yeni dayanak: Arnett (2000) "beliren yetişkinlik"i (emerging adulthood) ergenlikten de
 *   genç yetişkinlikten de ayrı bir gelişim dönemi olarak tanımlar ve odağına **18-25 yaş
 *   aralığını** alır (s. 469). Sınır bu aralığın üst ucudur; `fromYas()` kapsayıcı
 *   (`<= 25`) olduğu için 18-25 bandını TAM karşılar — popülasyonun en küçük yaşı zaten 18
 *   olduğundan ayrı bir alt sınır kuralı gerekmez (ölçüm: 2027-02-23 itibarıyla
 *   53.431 öğrencide min 18, maks 57).
 *
 *   SINIRLILIK — ÇERÇEVEDEN SAPMA, TEZDE BÖYLE RAPORLANMALI: Arnett'in yetişkinliğe geçiş
 *   ölçütleri kronolojik DEĞİL özneldir (kendi sorumluluğunu üstlenmek, bağımsız karar
 *   vermek, ekonomik bağımsızlık — s. 473) ve dönemin kendisi kültürel koşullara bağlıdır
 *   (ss. 470, 478). Burada ölçüt kronolojik yaş olarak işletimselleştirilmiştir; bu bir
 *   sapmadır. Beyana dayalı hitap tercihi gelecek çalışmaya bırakıldı.
 *
 *   CİNSİYET KARARIYLA ÇELİŞMEZ: cinsiyet ekseni, grup düzeyindeki bir EĞİLİMDEN bireyin
 *   dil kullanımı yordandığı için kaldırılmıştı (Leaper ve Ayres, 2007, d = 0,12). Burada
 *   birey hakkında çıkarım yoktur — Türkçenin hitap NORMUNUN toplumsal sınırı
 *   konumlandırılmaktadır; Arnett sınırın yerini verir, mekanizmayı değil.
 *
 *   ETKİSİ ÖLÇÜLDÜ: 24 → 25 değişimi 1.369 öğrenciyi (%2,6) Yetişkin'den Genç'e taşır;
 *   Genç kademesi 9.505 → 10.874 olur. Sınır bandı (23-26) 5.538 öğrenci (%10,4), yani
 *   eşik "pratikte konusuz" DEĞİLDİR.
 *
 * ## İLERİ YAŞ KADEMESİ BU POPÜLASYONDA BOŞ (2026-12-29 ölçümü)
 *
 * 65 eşiği hiçbir öğrenciyi yakalamıyor: `ogrenci` tablosundaki 53.431 öğrencinin doğum
 * tarihi tam dolu ve dönem başlangıcı itibarıyla **en büyük yaş 57**, 65+ sayısı **0**.
 * Kademe kodda ileriye dönük olarak KORUNUYOR, ama persona işletimsel olarak ÜÇ değil
 * İKİ kademelidir ve tezde böyle raporlanmalıdır. Bkz. `reports/degisken_kararlari.md`
 * madde 6b.
 */
enum YasGrubu: string
{
    case Genc = 'Genc';
    case Yetiskin = 'Yetiskin';
    case IleriYas = 'Ileri_Yas';

    /** Genç Yetişkin üst sınırı (dahil) — bu yaş ve altı Genç sayılır. Arnett (2000, s. 469)
     * beliren yetişkinlik aralığının (18-25) üst ucu; bkz. sınıf docblock'u. */
    private const int GENC_UST_SINIR = 25;

    /** İleri Yaş alt sınırı (dahil) — bu yaş ve üstü İleri Yaş sayılır (WHO/gerontoloji standardı). */
    private const int ILERI_YAS_ALT_SINIR = 65;

    public static function fromYas(int $yas): self
    {
        return match (true) {
            $yas <= self::GENC_UST_SINIR => self::Genc,
            $yas >= self::ILERI_YAS_ALT_SINIR => self::IleriYas,
            default => self::Yetiskin,
        };
    }
}
