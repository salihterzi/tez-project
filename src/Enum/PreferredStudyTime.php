<?php

namespace App\Enum;

enum PreferredStudyTime: string
{
    case Sabah = 'Sabah';
    case Ogle = 'Öğle';
    case Aksam = 'Akşam';
    case Degisken = 'Değişken';

    /**
     * YALNIZCA ANKET seçeneği (2026-12-08, kullanıcı kararı) — YBS formu Soru 6'ya eklendi,
     * M1 akışının saat sorusuna EKLENMEDİ. Sebebi WhatsApp'ın şablon/interaktif mesaj başına
     * **3 buton** sınırı: `ZamanSaatSorusu`'nun seti Sabah/Öğle/Akşam olarak kalıyor ve bu
     * seçenek 2026-10-12'de tam bu yüzden kaldırılmıştı. Ankette böyle bir sınır yok, yani
     * asimetri bilinçli — "Değişken" için de aynısı geçerliydi.
     *
     * Enum listesinin SONUNDA duruyor ve `columnDefinition` da aynı sırada: araya sokmak
     * mevcut satırların dönüşümünü gereksizce riske atardı.
     */
    case Gece = 'Gece';

    /**
     * Bu dilimin BAŞLANGIÇ SAATİ — gönderim saati olarak kullanılan değer (2026-12-30).
     *
     * Tasarım: `reports/zamanlama-dilim-plani.md` §2.1. Mesaj, öğrencinin beyan ettiği
     * dilimin BAŞINDA gönderilir; böylece öğrenci dilimin tamamını önünde bulur. Dilimin
     * ortasına ya da bir "temsilci saate" göndermek, dilimin ilk yarısını kaçırmak demekti.
     * Eski `temsilciSaat()` metodu (09:00 / 13:00 / 19:00 / 23:00) 2026-12-30'da SİLİNDİ;
     * eski eşleme `reports/degisken_kararlari.md` md. 7'de kayıtlıdır.
     *
     * PHP DİLİM SINIRLARINI BİLMEZ — yalnızca bu dört saati bilir. Python kolona dilimin
     * başlangıç saatini yazar, PHP de iki saati doğrudan karşılaştırır; "13:30 hangi dilime
     * düşer" sorusu PHP'de hiç sorulmaz. Ortak sözleşme dört *aralık* değil dört *saat*,
     * sapma yüzeyi 8 sayıdan 4'e iner (`zamanlama-uygulama-listesi.md` T3, çözüm 1).
     *
     * SINIRLARIN TEK SAHİBİ `python/dilim.py`'dir. Oradaki `DILIM_BASLANGIC` ile bu match
     * bloğu AYNI dört saati vermek ZORUNDADIR; iki ucuz bekçi testi bunu her iki dilde de
     * çiviliyor (T3, çözüm 3).
     *
     * `Değişken` için `null` döner — öğrenci "beni bir dilime sabitleme" demiştir; bu
     * eksik veri DEĞİL, beyan edilmiş bir kategoridir (plan §2.3) ve gözlem zincirine
     * örtük izin sayılır.
     */
    public function baslangicSaati(): ?\DateTimeImmutable
    {
        return match ($this) {
            self::Sabah => new \DateTimeImmutable('09:00'),
            self::Ogle => new \DateTimeImmutable('12:00'),
            self::Aksam => new \DateTimeImmutable('17:00'),
            self::Gece => new \DateTimeImmutable('22:00'),
            self::Degisken => null,
        };
    }

    /**
     * Dilimin BAŞLANGIÇ SAATİNDEN dilimi çözer — {@see self::baslangicSaati()}'nin tersi
     * (2026-12-31, İP-E).
     *
     * NİÇİN GEREKLİ: `student_profile.observed_time_window_*` kolonlarında dilim ADI değil
     * başlangıç SAATİ duruyor (ortak sözleşme dört *aralık* değil dört *saat* — tuzak T3).
     * Sapma bildirimi öğrenciye dilimin ADINI söylemek zorunda ("çoğunlukla akşam saatlerinde
     * giriyorsun"), yani saatten ada geri dönmek gerekiyor.
     *
     * Dört saatten biri değilse `null` döner — sessizce bir dilime YUVARLANMAZ. Böyle bir
     * değer varsa o, emekli `mesaj_zamanlamasi_hibrit.py`'nin çalıştırıldığının işaretidir
     * (dakika hassasiyetli saatler yazar) ve Python tarafındaki bekçi sorgusu da bunu
     * yakalar; sessiz yuvarlama o arızayı gizlerdi.
     */
    public static function fromBaslangicSaati(\DateTimeImmutable $saat): ?self
    {
        $hhmm = $saat->format('H:i');

        foreach (self::cases() as $dilim) {
            if ($dilim->baslangicSaati()?->format('H:i') === $hhmm) {
                return $dilim;
            }
        }

        return null;
    }

    /**
     * Anket (YBS formu Soru 6) etiketinden dilimi çözer (2026-12-08) — `v12` formu seçenekleri
     * ARALIKLI etiketlerle sunuyor (`Sabah (06:00–12:00)` gibi) ve enum değerleriyle birebir
     * eşleşmiyorlar. Bu metot olmadan `tryFrom()` her satırda `null` dönüyor, tercih sessizce
     * HİÇ kaydedilmiyordu (yalnızca bir uyarı sayacı artıyordu).
     *
     * DOCX'TEN OKUNAN GERÇEK KARAKTERLER (elle yazarken gözden kaçar, testle sabitlendi):
     * etiketlerdeki boşluklar **kırılmaz boşluk** (U+00A0), aralık çizgisi **en dash**
     * (U+2013). Düz boşluk/tire ile karşılaştırma yapan bir eşleme sessizce başarısız olurdu —
     * bu yüzden {@see self::anketNormalize()} ikisini de düzleştiriyor.
     *
     * Kabul edilen biçimler: GÜNCEL form etiketleri, ESKİ form etiketleri (geriye dönük içe
     * aktarım), çıplak enum değerleri (M1 buton metinleri) ve "Öğleden sonra". Büyük/küçük
     * harf, çoklu boşluk ve tire çeşitleri önemsizdir.
     *
     * 2026-12-31 — YAŞANMIŞ HATA: form etiketleri tasarımla hizalanırken (`Sabah (06:00-12:00)`
     * → `(09:00-12:00)`, `Gece (22:00 sonrası)` → `Gece ve erken sabah (22:00-09:00)`) bu
     * match bloğu GÜNCELLENMEDİ ve beş etiketin ikisi çözülemez hâle geldi. İçe aktarımda
     * `tryFrom()` null döner, uyarı sayacı artar ve öğrencinin beyanı SESSİZCE kaybolurdu —
     * 2026-12-08'de bir kez yaşanmış hatanın birebir aynısı. Ders: form metni değişince bu
     * blok ve {@see \App\Tests\Enum\PreferredStudyTimeTest} BİRLİKTE güncellenmeli; test
     * artık formdaki BEŞ etiketin TAMAMINI sayıyor, örnek bir tanesini değil.
     *
     * `Öğleden sonra (12:00–17:00)` → {@see self::Ogle} eşlemesi bilinçli: enum değeri `Öğle`
     * olarak KALIYOR, çünkü değeri değiştirmek `columnDefinition` + migration + mevcut 11
     * satırın dönüşümü demek. 2026-12-30: gönderim saati artık 13:00 (temsilci) değil 12:00
     * (dilimin başı), yani etiket ile saat TAM olarak hizalandı.
     */
    public static function fromAnketEtiketi(string $etiket): ?self
    {
        return match (self::anketNormalize($etiket)) {
            // GÜNCEL FORM ETİKETLERİ (2026-12-31) — tasarımın dilim sınırlarıyla hizalı.
            'sabah (09:00-12:00)',
            // ESKİ ETİKETLER: geriye dönük içe aktarım için KORUNUYOR. Daha önce toplanmış
            // yanıtlar 06:00-12:00 diyordu; o satırlar hâlâ çözülebilmeli.
            'sabah', 'sabah (06:00-12:00)' => self::Sabah,

            'öğle', 'öğleden sonra', 'öğleden sonra (12:00-17:00)' => self::Ogle,

            'akşam', 'akşam (17:00-22:00)' => self::Aksam,

            // "Gece ve erken sabah" (2026-12-31): etiket, Gece diliminin 22:00-09:00 olduğunu
            // ve 06:00-09:00 arasını da kapsadığını formda GÖRÜNÜR kılmak için genişletildi —
            // yoksa 07:00'de çalışan öğrenci hangi kutuyu işaretleyeceğini bilemezdi.
            'gece ve erken sabah (22:00-09:00)',
            'gece', 'gece (22:00 sonrası)' => self::Gece,

            'değişken', 'belirli bir saat yok' => self::Degisken,
            default => null,
        };
    }

    /**
     * Anket etiketini karşılaştırmaya hazırlar: kırılmaz boşluk düz boşluğa, en/em dash ve
     * eksi işareti düz tireye, boşluk dizileri tek boşluğa iner; sonra Türkçe `İ`/`I` tuzağı
     * ({@see \App\Controller\WhatsAppWebhookController::normalizeEslesmeMetni()}'deki aynı
     * sebep — `mb_strtolower('İ')` tek bir `i` üretmez) ele alınıp küçük harfe çevrilir.
     */
    private static function anketNormalize(string $metin): string
    {
        $metin = str_replace(
            ["\u{00A0}", "\u{202F}", "\u{2013}", "\u{2014}", "\u{2212}"],
            [' ', ' ', '-', '-', '-'],
            $metin,
        );
        $metin = preg_replace('/\s+/u', ' ', $metin) ?? $metin;

        // TÜRKÇE KÜÇÜLTME, denetleyicideki `normalizeEslesmeMetni()`'den FARKLI: orada
        // `I → i` eşlenir, çünkü tek bir ASCII anahtar ifade ("mesaj göndermeyi durdur")
        // karşılaştırılıyor ve İngilizce klavyeden büyük `I` yazan öğrencinin niyeti `i`'dir.
        // Burada karşılaştırılan metinler Türkçe etiketler: `I`'nın küçüğü `ı` olmak ZORUNDA,
        // aksi halde "GECE (22:00 SONRASI)" → "sonrasi" olup "sonrası" ile eşleşmiyor
        // (testle bulundu, 2026-12-08).
        return mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], trim($metin)));
    }

    /**
     * Buton metninden VEYA ÖĞRENCİNİN SERBESTÇE YAZDIĞI metinden dilimi çözer.
     *
     * 2026-12-30'A KADAR bu metot yalnızca `self::tryFrom($metin)` idi: birebir eşleşme ve
     * BÜYÜK/KÜÇÜK HARFE DUYARLI. "Gece" çalışıyordu, "gece" çalışmıyordu, "akşamları" hiç
     * çalışmıyordu. Bu bir tuzaktı çünkü WhatsApp'ın şablon başına **3 buton** sınırı
     * yüzünden dördüncü dilim (Gece) buton olarak sunulamıyor — öğrencinin onu YAZMASI
     * gerekiyor (plan İP-C).
     *
     * Artık {@see self::anketNormalize()} kullanılır: kırılmaz boşluk (U+00A0), dar boşluk
     * (U+202F), en/em dash ve eksi işareti düzleştirilir; Türkçe `İ`/`I` doğru küçültülür
     * (`mb_strtolower('İ')` tek bir `i` ÜRETMEZ — testle bulundu, 2026-12-08). Çoklu boşluk
     * tek boşluğa iner.
     *
     * TAM METİN KABUL EDİLİR: `fromAnketEtiketi()`'nin tanıdığı aralıklı etiketler
     * ("Akşam (17:00-22:00)") burada da çözülür — öğrenci formdaki ifadeyi kopyalarsa
     * çalışması gerekir.
     *
     * ÇIKIŞ NİYETİ ÖNCELİKLİDİR: serbest metin kabul etmek, "mesaj göndermeyi durdur"
     * gibi bir ifadenin yanlışlıkla dilim sanılması riskini doğurur. Çözüm bu metotta
     * değil, denetleyicinin sırasındadır — çıkış dalı `WhatsAppWebhookController`'da
     * dilim dalından ÖNCE çalışır (T5). Buradaki varyant listesi de kasıtlı olarak DAR
     * tutulmuştur: yalnızca zaman bildiren ifadeler.
     */
    public static function fromButonMetni(string $metin): ?self
    {
        $n = self::anketNormalize($metin);

        return match ($n) {
            'sabah', 'sabahları', 'sabahleyin', 'sabahçıyım' => self::Sabah,
            'öğle', 'öğlen', 'öğleyin', 'öğleden sonra', 'öğlenleri' => self::Ogle,
            'akşam', 'akşamları', 'akşamleyin', 'akşamüstü' => self::Aksam,
            'gece', 'geceleri', 'gece yarısı', 'geç saatler', 'geç saatlerde' => self::Gece,
            'değişken', 'belirli bir saat yok', 'farketmez', 'fark etmez' => self::Degisken,
            // Aralıklı form etiketleri (öğrenci formdan kopyalayabilir) — tek kaynak
            // `fromAnketEtiketi()`; burada TEKRARLANMAZ, oraya devredilir.
            default => self::fromAnketEtiketi($metin),
        };
    }
}
