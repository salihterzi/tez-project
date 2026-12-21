<?php

namespace App\Tests\Enum;

use App\Enum\PreferredStudyTime;
use PHPUnit\Framework\TestCase;

/**
 * {@see PreferredStudyTime}'ın temsilci saat eşlemesi (2026-12-08).
 *
 * NİYE TEST: bu eşleme, mesajın GERÇEKTEN kaça zamanlandığını belirliyor
 * ({@see \App\Service\MessageDispatchScheduler}) ve `match` kolları `php -l`'den sessizce
 * geçiyor — CLAUDE.md'nin "boş match kolu sözdizimsel olarak geçerlidir, ancak çağrıldığında
 * patlar" notu tam bu sınıf hataya bakıyor. Yeni bir dilim eklenip `temsilciSaat()`'e kol
 * yazılmazsa PHP 8 `UnhandledMatchError` fırlatır — o da ancak gece 02:30 işi koşarken ortaya
 * çıkar. Bu test onu derleme anına çeker.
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
        $beklenen = [
            'Sabah' => '09:00',
            'Öğle' => '13:00',
            'Akşam' => '19:00',
            'Gece' => '23:00',
            'Değişken' => null,
        ];

        self::assertCount(
            count($beklenen),
            PreferredStudyTime::cases(),
            'enum\'a yeni bir dilim eklendi ama beklenen saat tablosu güncellenmedi',
        );

        foreach (PreferredStudyTime::cases() as $dilim) {
            self::assertArrayHasKey($dilim->value, $beklenen, 'beklenen tabloda yok: '.$dilim->value);

            $saat = $dilim->temsilciSaat();
            if (null === $beklenen[$dilim->value]) {
                self::assertNull($saat, $dilim->value.' için tek bir saat anlamlı olmamalı');

                continue;
            }

            self::assertNotNull($saat, $dilim->value.' bir saate eşlenmeli');
            self::assertSame($beklenen[$dilim->value], $saat->format('H:i'), $dilim->value.' saati');
        }
    }

    /**
     * `v12` formunun GERÇEK etiketleri — docx'ten okunan karakterlerle birebir: boşluklar
     * **kırılmaz boşluk** (U+00A0), aralık çizgisi **en dash** (U+2013). Düz boşluk/tire ile
     * yazılmış bir eşleme bu testte düşer; bu yüzden kaçış dizileri kasıtlı olarak açık yazıldı.
     */
    public function testV12AnketEtiketleriTaninir(): void
    {
        $beklenen = [
            "Sabah\u{00A0}(06:00\u{2013}12:00)" => PreferredStudyTime::Sabah,
            "Öğleden\u{00A0}sonra\u{00A0}(12:00\u{2013}17:00)" => PreferredStudyTime::Ogle,
            "Akşam\u{00A0}(17:00\u{2013}22:00)" => PreferredStudyTime::Aksam,
            "Gece\u{00A0}(22:00\u{00A0}sonrası)" => PreferredStudyTime::Gece,
            "Belirli\u{00A0}bir\u{00A0}saat\u{00A0}yok" => PreferredStudyTime::Degisken,
        ];

        foreach ($beklenen as $etiket => $dilim) {
            self::assertSame($dilim, PreferredStudyTime::fromAnketEtiketi($etiket), 'v12 etiketi: '.$etiket);
        }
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
     * Anket içe aktarımı ({@see \App\Command\ImportYbsAnketiCommand}) ve akış yönlendirmesi
     * ({@see \App\Service\WebhookYanitRouter}) ikisi de `fromButonMetni()` üzerinden birebir
     * dizgi eşleştiriyor. Formdaki/butondaki metin ile enum değeri ayrışırsa tercih sessizce
     * kaydedilmez — bu yüzden dizgiler de testli.
     */
    public function testDizgiEslesmesiBirebirdir(): void
    {
        self::assertSame(PreferredStudyTime::Gece, PreferredStudyTime::fromButonMetni('Gece'));
        self::assertSame(PreferredStudyTime::Sabah, PreferredStudyTime::fromButonMetni('Sabah'));
        self::assertNull(PreferredStudyTime::fromButonMetni('gece'), 'eşleşme harfe duyarlıdır');
        self::assertNull(PreferredStudyTime::fromButonMetni('Gece (22:00 sonrası)'), 'aralıklı etiket enum değeri DEĞİL');
    }
}
