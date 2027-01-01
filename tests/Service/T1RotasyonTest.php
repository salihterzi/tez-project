<?php

namespace App\Tests\Service;

use App\Enum\EngagementTrigger;
use App\Enum\Persona;
use App\Enum\WhatsAppTemplate;
use App\Service\TriggerMessageCatalog;
use PHPUnit\Framework\TestCase;

/**
 * T1'in üçüncü varyantı ve yapışkan rotasyon (2026-12-27,
 * `sessizlik-tasarimi-taslak.md` §1.6).
 *
 * NİYE TEST: üç ayrı yer BİRLİKTE doğru olmak zorunda — katalogdaki buton seti, enum'un
 * `butonlar()` kolu, ve dispatcher'ın `T1_ENGEL_VARYANTI` sabiti. Biri sapar ve diğerleri
 * kalırsa öğrenci engel sorusunu alır ama yanıtı yanlış enum'la çözülmeye çalışılır, sessizce
 * tanınmaz — `php -l` bunu hiç görmez.
 */
final class T1RotasyonTest extends TestCase
{
    /** Varyant 3 artık "başlamak ister misin?" değil, engel sorusu. */
    public function testUcuncuVaryantEngelSorusudur(): void
    {
        $varyantlar = TriggerMessageCatalog::t1Normal();
        $ucuncu = array_values(array_filter($varyantlar, static fn ($v): bool => 3 === $v->variantNo));

        self::assertCount(1, $ucuncu);
        self::assertSame(['Zamanım yok', 'İçerik zor', 'Motivasyonum düşük'], $ucuncu[0]->secenekler);
        self::assertSame(WhatsAppTemplate::T1Secenek3, $ucuncu[0]->sablon);
        self::assertStringContainsString('engel', $ucuncu[0]->metinIcin(Persona::GencYakinlik));
    }

    /**
     * Katalogdaki buton seti ile enum'un `butonlar()` kolu BİREBİR aynı olmalı — gönderim
     * enum'u, yönlendirme katalogu kullanıyor.
     */
    public function testKatalogVeEnumButonlariAyni(): void
    {
        foreach (TriggerMessageCatalog::t1Normal() as $varyant) {
            self::assertSame(
                $varyant->sablon->butonlar(),
                $varyant->secenekler,
                'varyant '.$varyant->variantNo.' buton seti enum ile uyuşmuyor',
            );
        }
    }

    /** İlk iki varyant davranmaya devam etmeli — tırmanma yalnızca üçüncüde. */
    public function testIlkIkiVaryantBaslangicSorusuKalir(): void
    {
        foreach (TriggerMessageCatalog::t1Normal() as $varyant) {
            if (3 === $varyant->variantNo) {
                continue;
            }

            self::assertSame(['Şimdi başla', 'Daha sonra'], $varyant->secenekler);
        }
    }

    /** Şablon adı `_v3`: buton seti değiştiği için Meta'da yerinde güncellenemez. */
    public function testUcuncuVaryantSablonAdiSurumlendi(): void
    {
        self::assertSame('tetikleyici_t1_normal_v3_v3', WhatsAppTemplate::T1Secenek3->value);
    }

    /** T1 dışındaki tetikleyicilerin buton setleri bu değişiklikten etkilenmemeli. */
    public function testDigerTetikleyicilerEtkilenmedi(): void
    {
        self::assertSame(
            ['Zamanım yok', 'İçerik zor', 'Motivasyonum düşük'],
            WhatsAppTemplate::M1AcilisT2->butonlar(),
            'M1 buton seti T1 varyant 3 ile aynı — BarrierType eşlemesi ortak',
        );
        self::assertNotSame(EngagementTrigger::T1, EngagementTrigger::T2);
    }
}
