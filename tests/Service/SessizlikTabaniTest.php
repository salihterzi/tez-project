<?php

namespace App\Tests\Service;

use App\Service\DailyTriggerEvaluator;
use PHPUnit\Framework\TestCase;

/**
 * Küresel sessizlik sayacının taban çizgisi (2026-12-27,
 * `sessizlik-tasarimi-taslak.md` §1.2).
 *
 * NİYE TEST: taslağın ilk hâli KIRIKTI ve bu test o hatanın geri gelmemesi için var. Taban
 * yalnızca "son gelen mesaj" olsaydı, öğrenci "1 hafta sonra" dediğinde o basış sayacı
 * sıfırlıyor ama ara boyunca mesaj gönderilmediği için yeni gelen mesaj da olamıyordu — ara
 * bittiği gün sayaç çoktan eşiğe varmış oluyor ve öğrencinin İSTEDİĞİ ara kalıcı sessizliğe
 * dönüşüyordu. Üstelik kapanış metni ona "belirlediğin zamanda tekrar yazarım" diye söz
 * vermişken.
 *
 * Yüklem `private`; davranış, kamuya açık sabit ve mantık üzerinden sınanıyor —
 * `sessizlikTabani()` saf olduğu için yansıma (reflection) ile doğrudan çağrılıyor.
 */
final class SessizlikTabaniTest extends TestCase
{
    private \ReflectionMethod $taban;
    private DailyTriggerEvaluator $evaluator;

    protected function setUp(): void
    {
        // Yüklem saf: hiçbir bağımlılığa dokunmuyor, bu yüzden kurucu atlanıyor.
        $this->evaluator = (new \ReflectionClass(DailyTriggerEvaluator::class))->newInstanceWithoutConstructor();
        $this->taban = new \ReflectionMethod(DailyTriggerEvaluator::class, 'sessizlikTabani');
    }

    private function cagir(?string $sonDinleyen, ?string $silenceUntil, ?string $ilkGiden): ?\DateTimeImmutable
    {
        return $this->taban->invoke(
            $this->evaluator,
            $sonDinleyen,
            null !== $silenceUntil ? new \DateTimeImmutable($silenceUntil) : null,
            $ilkGiden,
        );
    }

    /** ASIL VAKA: öğrencinin istediği ara, taban çizgisini ileri taşımalı. */
    public function testIstenenAraTabaniIleriTasir(): void
    {
        $taban = $this->cagir('2027-03-03 14:00:00', '2027-03-10', '2027-02-24 10:00:00');

        self::assertNotNull($taban);
        self::assertSame('2027-03-10', $taban->format('Y-m-d'), 'ara bitişi en yeni değer olmalı');
    }

    /** Öğrenci konuştuysa ve ara yoksa, son dinleyen mesaj taban olur. */
    public function testSonDinleyenMesajTabanOlur(): void
    {
        $taban = $this->cagir('2027-03-03 14:00:00', null, '2027-02-24 10:00:00');

        self::assertSame('2027-03-03', $taban?->format('Y-m-d'));
    }

    /** Hiç konuşmamış öğrencide ilk proaktif temas tabandır — yoksa sayaç hiç başlamaz. */
    public function testHicKonusmamistaIlkGidenTabanOlur(): void
    {
        $taban = $this->cagir(null, null, '2027-02-24 10:00:00');

        self::assertSame('2027-02-24', $taban?->format('Y-m-d'));
    }

    /**
     * Hiçbir temas yoksa taban YOK: henüz hiçbir şey gönderilmemiş bir öğrenciyi "sessiz"
     * saymak anlamsız olurdu (ve dönem başında herkesi kapatırdı).
     */
    public function testHicTemasYoksaTabanYok(): void
    {
        self::assertNull($this->cagir(null, null, null));
    }

    /** Geçmişte kalmış bir ara, daha yeni bir mesajın önüne geçmemeli. */
    public function testEskiAraDahaYeniMesajiGecemez(): void
    {
        $taban = $this->cagir('2027-04-01 09:00:00', '2027-03-10', '2027-02-24 10:00:00');

        self::assertSame('2027-04-01', $taban?->format('Y-m-d'));
    }
}
