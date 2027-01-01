<?php

namespace App\Tests\Enum;

use App\Enum\GozlemYontemi;
use App\Enum\PreferredStudyTime;
use PHPUnit\Framework\TestCase;

/**
 * {@see PreferredStudyTime}'ın dilim başlangıç saati eşlemesi ve serbest metin çözümü.
 *
 * NİYE TEST: bu eşleme, mesajın GERÇEKTEN kaça zamanlandığını belirliyor
 * ({@see \App\Service\MessageDispatchScheduler}) ve `match` kolları `php -l`'den sessizce
 * geçiyor — CLAUDE.md'nin "boş match kolu sözdizimsel olarak geçerlidir, ancak çağrıldığında
 * patlar" notu tam bu sınıf hataya bakıyor. Yeni bir dilim eklenip `baslangicSaati()`'ne kol
 * yazılmazsa PHP 8 `UnhandledMatchError` fırlatır — o da ancak gece 02:30 işi koşarken ortaya
 * çıkar. Bu test onu derleme anına çeker.
 *
 * BEKÇİ TESTİ (2026-12-30, `zamanlama-uygulama-listesi.md` T3 çözüm 3): dört başlangıç saati
 * `python/dilim.py::DILIM_BASLANGIC` ile AYNI olmak zorunda. Sınırların tek sahibi Python,
 * ama PHP dört SAATİ biliyor; iki taraf saparsa bu test (ve Python tarafındaki sağlama
 * sorgusu) yakalar.
 *
 * Veritabanıyla ilgisi yok, kernel gerekmez — düz `TestCase`.
 */
final class PreferredStudyTimeTest extends TestCase
{
    /**
     * Beklenen saatler, `columnDefinition`'daki ENUM listesiyle BİREBİR aynı kümedir; biri
     * değişip diğeri kalırsa (bu projede üç kez olmuş bir hata) buradaki sayım düşer.
     */
    public function testHerDilimBeklenenSaateEslenir(): void
    {
        // 2026-12-30: değerler `temsilciSaat()`'in eşlemesinden (09:00/13:00/19:00/23:00)
        // dilimin BAŞLANGICINA çekildi — mesaj dilimin başında gider ki öğrenci dilimin
        // tamamını önünde bulsun (plan §2.1). `temsilciSaat()` silindi.
        $beklenen = [
            'Sabah' => '09:00',
            'Öğle' => '12:00',
            'Akşam' => '17:00',
            'Gece' => '22:00',
            'Değişken' => null,
        ];

        self::assertCount(
            count($beklenen),
            PreferredStudyTime::cases(),
            'enum\'a yeni bir dilim eklendi ama beklenen saat tablosu güncellenmedi',
        );

        foreach (PreferredStudyTime::cases() as $dilim) {
            self::assertArrayHasKey($dilim->value, $beklenen, 'beklenen tabloda yok: '.$dilim->value);

            $saat = $dilim->baslangicSaati();
            if (null === $beklenen[$dilim->value]) {
                self::assertNull($saat, $dilim->value.' için tek bir saat anlamlı olmamalı');

                continue;
            }

            self::assertNotNull($saat, $dilim->value.' bir saate eşlenmeli');
            self::assertSame($beklenen[$dilim->value], $saat->format('H:i'), $dilim->value.' saati');
        }
    }

    /**
     * FORMDAKİ ETİKETLERİN TAMAMI — örnek bir tanesi DEĞİL.
     *
     * 2026-12-31'de bu testin eksikliği gerçek bir hataya yol açtı: form etiketleri tasarımla
     * hizalanırken (`Sabah (06:00-12:00)` → `(09:00-12:00)`, `Gece (22:00 sonrası)` →
     * `Gece ve erken sabah (22:00-09:00)`) `fromAnketEtiketi()` güncellenmedi ve beş etiketin
     * İKİSİ çözülemez hâle geldi. Test o sırada yalnızca ESKİ etiketleri sayıyordu, dolayısıyla
     * yeşil kaldı — kaçmasının sebebi tam olarak buydu.
     *
     * Bu yüzden tablo artık formun GÜNCEL beş etiketini de, geriye dönük içe aktarım için
     * korunan ESKİ etiketleri de tek tek sayıyor. Form metni değişirse bu tablo da değişmeli;
     * değişmezse test düşer ve beyan sessizce kaybolmaz.
     *
     * KARAKTERLER DOCX'TEN BİREBİR: boşluklar **kırılmaz boşluk** (U+00A0), aralık çizgisi
     * **en dash** (U+2013). Düz boşluk/tire ile yazılmış bir eşleme bu testte düşer; kaçış
     * dizileri bu yüzden kasıtlı olarak açık yazıldı.
     */
    public function testAnketEtiketlerininTamamiTaninir(): void
    {
        $guncel = [
            "Sabah\u{00A0}(09:00\u{2013}12:00)" => PreferredStudyTime::Sabah,
            "Öğleden\u{00A0}sonra\u{00A0}(12:00\u{2013}17:00)" => PreferredStudyTime::Ogle,
            "Akşam\u{00A0}(17:00\u{2013}22:00)" => PreferredStudyTime::Aksam,
            "Gece\u{00A0}ve\u{00A0}erken\u{00A0}sabah\u{00A0}(22:00\u{2013}09:00)" => PreferredStudyTime::Gece,
            "Değişken" => PreferredStudyTime::Degisken,
        ];

        foreach ($guncel as $etiket => $dilim) {
            self::assertSame(
                $dilim,
                PreferredStudyTime::fromAnketEtiketi($etiket),
                'GÜNCEL form etiketi çözülemiyor: '.$etiket,
            );
        }

        // ESKİ etiketler — daha önce toplanmış yanıtlar hâlâ içe aktarılabilmeli.
        $eski = [
            "Sabah\u{00A0}(06:00\u{2013}12:00)" => PreferredStudyTime::Sabah,
            "Gece\u{00A0}(22:00\u{00A0}sonrası)" => PreferredStudyTime::Gece,
            "Belirli\u{00A0}bir\u{00A0}saat\u{00A0}yok" => PreferredStudyTime::Degisken,
        ];

        foreach ($eski as $etiket => $dilim) {
            self::assertSame(
                $dilim,
                PreferredStudyTime::fromAnketEtiketi($etiket),
                'ESKİ form etiketi geriye dönük çözülmeli: '.$etiket,
            );
        }

        self::assertCount(
            count(PreferredStudyTime::cases()),
            $guncel,
            'enum\'a dilim eklendi ama formun güncel etiket tablosu güncellenmedi',
        );
    }

    /** Eski form, M1 buton metinleri ve yazım çeşitleri de kabul edilmeli. */
    public function testCiplakDegerlerVeYazimCesitleriTaninir(): void
    {
        self::assertSame(PreferredStudyTime::Sabah, PreferredStudyTime::fromAnketEtiketi('Sabah'));
        self::assertSame(PreferredStudyTime::Ogle, PreferredStudyTime::fromAnketEtiketi('Öğle'));
        self::assertSame(PreferredStudyTime::Degisken, PreferredStudyTime::fromAnketEtiketi('Değişken'));
        // düz boşluk + düz tire (form yeniden yazılırsa)
        self::assertSame(PreferredStudyTime::Aksam, PreferredStudyTime::fromAnketEtiketi('Akşam (17:00-22:00)'));
        // büyük harf + çoklu boşluk
        self::assertSame(PreferredStudyTime::Gece, PreferredStudyTime::fromAnketEtiketi('  GECE   (22:00 SONRASI) '));
        self::assertNull(PreferredStudyTime::fromAnketEtiketi('Öğleden önce'));
    }

    /**
     * İP-C: SERBEST YAZMA (2026-12-30).
     *
     * 2026-12-30'a kadar bu test `fromButonMetni()`'nin birebir ve BÜYÜK/KÜÇÜK HARFE DUYARLI
     * olmasını ÇİVİLİYORDU ("gece" → null bekleniyordu). O davranış kasıtlı olarak
     * değiştirildi: WhatsApp'ın şablon başına 3 buton sınırı yüzünden dördüncü dilim (Gece)
     * buton olarak sunulamıyor, öğrencinin YAZMASI gerekiyor — ve yazan öğrenci küçük harf
     * kullanır (plan İP-C).
     *
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('serbestMetinVakalari')]
    public function testSerbestMetinDilimeCozulur(string $metin, ?string $beklenen): void
    {
        self::assertSame($beklenen, PreferredStudyTime::fromButonMetni($metin)?->value, $metin);
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function serbestMetinVakalari(): iterable
    {
        yield 'buton metni — eski davranış KORUNUR' => ['Sabah', 'Sabah'];
        yield 'buton metni — Gece' => ['Gece', 'Gece'];
        yield 'küçük harf' => ['gece', 'Gece'];
        yield 'BÜYÜK harf' => ['GECE', 'Gece'];

        // TÜRKÇE KÜÇÜLTME TUZAĞI: `mb_strtolower('İ')` tek bir `i` üretmez ve `I`'nın küçüğü
        // `ı` olmak ZORUNDA, yoksa "SONRASI" → "sonrasi" olup "sonrası" ile eşleşmez.
        yield 'Türkçe İ tuzağı' => ['ÖĞLEN', 'Öğle'];

        yield 'çekimli — akşamları' => ['akşamları', 'Akşam'];
        yield 'çekimli — geceleri' => ['geceleri', 'Gece'];
        yield 'çekimli — sabahları' => ['sabahları', 'Sabah'];
        yield 'öğleden sonra (v12 karşılığı)' => ['Öğleden sonra', 'Öğle'];
        yield 'gece yarısı' => ['gece yarısı', 'Gece'];
        yield 'baştaki/sondaki boşluk' => ['  akşam  ', 'Akşam'];

        // Aralıklı form etiketi artık `fromButonMetni()` üzerinden de çözülür (öğrenci
        // formdaki ifadeyi kopyalayabilir) — eskiden null dönüyordu. Kırılmaz boşluk
        // (U+00A0) ve en dash (U+2013) KASITLI olarak kaçış dizisiyle yazıldı: düz
        // boşluk/tire ile yazılmış bir eşleme burada düşer (T4).
        yield 'v12 etiketi, görünmez karakterlerle' => [
            "Akşam\u{00A0}(17:00\u{2013}22:00)", 'Akşam',
        ];
        yield 'v12 etiketi, düz karakterlerle' => ['Gece (22:00 sonrası)', 'Gece'];

        yield 'değişken' => ['Değişken', 'Değişken'];
        yield 'fark etmez' => ['fark etmez', 'Değişken'];

        // ÇIKIŞ NİYETİ DİLİM SANILMAMALI. Asıl koruma denetleyicinin SIRASINDADIR (çıkış dalı
        // dilim dalından ÖNCE çalışır — `zamanlama-uygulama-listesi.md` T5); bu vaka o
        // korumanın yedeğidir: varyant listesi kasıtlı olarak DAR tutuldu.
        yield 'çıkış niyeti' => ['mesaj göndermeyi durdur', null];
        yield 'doz talebi (sayı)' => ['3', null];
        yield 'alakasız metin' => ['merhaba', null];
        yield 'boş' => ['', null];
    }

    /**
     * BEKÇİ TESTİ (`zamanlama-uygulama-listesi.md` T3, çözüm 3): dört başlangıç saati
     * `python/dilim.py::DILIM_BASLANGIC`'a HARFİYEN çivilidir. Sınırların tek sahibi Python,
     * ama PHP dört SAATİ biliyor; bir taraf değişip diğeri unutulursa bu test düşer.
     * Değerler kasıtlı olarak sabit yazıldı — türetilirse bekçilik işlevi biter.
     */
    public function testBaslangicSaatleriPythonIleAyni(): void
    {
        $saatler = [];
        foreach (PreferredStudyTime::cases() as $dilim) {
            $saat = $dilim->baslangicSaati();
            if (null !== $saat) {
                $saatler[] = $saat->format('H:i');
            }
        }
        sort($saatler);

        self::assertSame(
            ['09:00', '12:00', '17:00', '22:00'],
            $saatler,
            'python/dilim.py::DILIM_BASLANGIC ile sapma — iki taraf BİRLİKTE güncellenmeli',
        );
    }

    /**
     * {@see GozlemYontemi}'nin kademe → "beyana öneri yapabilir mi" eşlemesi. Eksik `match`
     * kolu `php -l`'den geçer, `UnhandledMatchError` ancak gece 02:30 işinde patlardı.
     */
    public function testKademelerinOneriHakki(): void
    {
        $beklenen = [
            'secenek_b_bireysel' => true,   // [A] bu dönem, BU FAZDAKİ dilim
            'secenek_b_donem' => true,      // [A] bu dönem, diğer fazlardan
            'secenek_b_onceki' => false,    // [B] geçen yıl — kanıt bu döneme ait değil
            'secenek_a_fallback' => false,  // [C] popülasyon — öğrenciye özgü değil
        ];

        self::assertCount(count($beklenen), GozlemYontemi::cases(), 'kademe eklendi, tablo güncellenmedi');

        foreach (GozlemYontemi::cases() as $kademe) {
            self::assertArrayHasKey($kademe->value, $beklenen);
            self::assertSame($beklenen[$kademe->value], $kademe->beyanaOneriYapabilirMi(), $kademe->value);
        }
    }
}
