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
     * Bu kaba dilimi temsil eden tek bir saat — {@see \App\Service\EngagementFlowService::zamanSaatYanitiIsle()}
     * bunu {@see \App\Entity\StudentProfile::setPreferredMessageTime()}'a yazar (kullanıcı
     * kararı: ayrı bir "kesin saat" sorusu yerine mevcut 3 seçenekli soru bir temsilci saate
     * eşlenir — "Öğleden sonra" WhatsApp'ın şablon başına 3 buton sınırı nedeniyle
     * `templates.docx`'in son halinde kaldırılmıştı (2026-10-04), 2026-10-12'de kullanıcı
     * kararıyla "Gece" yerine "Öğle" seçeneği getirildi — Sabah/Öğle/Akşam). O kaldırma
     * YALNIZCA BUTON SETİ içindir: 2026-12-08'de "Gece" ankete geri eklendi ({@see self::Gece}),
     * M1'in buton seti değişmedi. `Değişken`
     * için tek bir saat anlamlı olmadığından `null` döner — zaten `zamanSaatYanitiIsle()`'ın
     * beklediği WhatsApp butonlarında (`EngagementFlowMessages::ZAMAN_SAAT_SORUSU`) bu seçenek
     * hiç sunulmuyor, pratikte ulaşılmaz ama tip güvenliği için ele alınır.
     */
    public function temsilciSaat(): ?\DateTimeImmutable
    {
        return match ($this) {
            self::Sabah => new \DateTimeImmutable('09:00'),
            self::Ogle => new \DateTimeImmutable('13:00'),
            self::Aksam => new \DateTimeImmutable('19:00'),
            // 2026-12-08 (kullanıcı kararı): "Gece" ankette sunuluyor ve 23:00'a eşleniyor.
            // Bu, gerçekten 23:00-23:15 arasında WhatsApp mesajı gönderileceği anlamına gelir
            // (dispatcher 15 dakikada bir koşuyor) — bedeli karar alınırken kabul edildi, ama
            // onam formunda gece gönderimi AÇIKÇA belirtilmelidir. Kalıcı bir kilit değil:
            // 14 günlük deneme penceresinden sonra öğrencinin kendi etkileşiminden türeyen bir
            // gözlem 4 saatten fazla saparsa ({@see \App\Service\MessageTimePriorityResolver})
            // tercihin önüne geçer.
            self::Gece => new \DateTimeImmutable('23:00'),
            self::Degisken => null,
        };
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
     * Kabul edilen biçimler: v12 etiketleri, çıplak enum değerleri (eski form ve M1 buton
     * metinleri), ve "Öğleden sonra" (v12'nin `Öğle` karşılığı). Büyük/küçük harf,
     * çoklu boşluk ve tire çeşitleri önemsizdir.
     *
     * `Öğleden sonra (12:00–17:00)` → {@see self::Ogle} (13:00) eşlemesi bilinçli: enum değeri
     * `Öğle` olarak KALIYOR, çünkü değeri değiştirmek `columnDefinition` + migration + mevcut
     * 11 satırın dönüşümü demek ve temsilci saat (13:00) aralığın içinde kalıyor.
     */
    public static function fromAnketEtiketi(string $etiket): ?self
    {
        return match (self::anketNormalize($etiket)) {
            'sabah', 'sabah (06:00-12:00)' => self::Sabah,
            'öğle', 'öğleden sonra', 'öğleden sonra (12:00-17:00)' => self::Ogle,
            'akşam', 'akşam (17:00-22:00)' => self::Aksam,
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
     * {@see \App\Enum\BarrierType::fromButonMetni()} ile aynı mantık — bkz. `WhatsAppTemplate::ZamanSaatSorusu`.
     * Enum değerleri buton metinleriyle birebir aynı olduğu için `tryFrom()`'a sarmalayıcı
     * (diğer enum'larla aynı arayüz, {@see \App\Service\WebhookYanitRouter} için).
     */
    public static function fromButonMetni(string $metin): ?self
    {
        return self::tryFrom($metin);
    }
}
