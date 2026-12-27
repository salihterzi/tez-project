<?php

namespace App\Tests\Webhook;

use App\Enum\FlowStep;
use App\Service\EngagementFlowService;
use App\Service\WebhookYanitRouter;
use PHPUnit\Framework\TestCase;

/**
 * {@see WebhookYanitRouter::tanirMi()} — saf tanıma yüklemi (2026-12-27).
 *
 * NİYE TEST: `tanirMi()`, `yanitiIsle()`'nin adım→enum eşlemesinin İKİNCİ bir kopyasıdır ve
 * ikisinin senkron kalması gerekir. Yeni bir `FlowStep` eklenip `tanirMi()`'ye kol yazılmazsa
 * PHP 8 `UnhandledMatchError` fırlatır — ama bu `php -l`'den sessizce geçer ve ancak gerçek
 * bir webhook isteğinde patlar (CLAUDE.md: "boş match kolu sözdizimsel olarak geçerlidir").
 * Aşağıdaki test her `FlowStep` kolunu çağırarak o hatayı derleme anına çeker.
 *
 * Router saf yüklem için bağımlılık kullanmıyor; `EngagementFlowService` yalnızca
 * yapılandırıcı imzası gereği veriliyor (stateless, kurucu parametresi yok).
 */
final class YanitTanimaTest extends TestCase
{
    private WebhookYanitRouter $router;

    protected function setUp(): void
    {
        $this->router = new WebhookYanitRouter(new EngagementFlowService());
    }

    /** Her adım için en az bir kez çağrılmalı — eksik `match` kolu burada düşer. */
    public function testHerAkisAdimiIcinCagrilabilir(): void
    {
        foreach (FlowStep::cases() as $adim) {
            $this->router->tanirMi($adim, 'rastgele bir metin');
            self::assertTrue(true, $adim->value);
        }
    }

    public function testAcikAdimYokkenHicbirMetinGecerliDegil(): void
    {
        self::assertFalse($this->router->tanirMi(null, 'Evet'));
        self::assertFalse($this->router->tanirMi(null, 'Şimdi başla'));
    }

    public function testAdimaAitButonTanininir(): void
    {
        self::assertTrue($this->router->tanirMi(FlowStep::T1YanitiBekleniyor, 'Şimdi başla'));
        self::assertTrue($this->router->tanirMi(FlowStep::Hatirlatma72SaatYanitiBekleniyor, 'Mesaj göndermeyin'));
        self::assertTrue($this->router->tanirMi(FlowStep::ZamanDonusSuresiBekleniyor, '2 hafta sonra'));
    }

    /** Asıl mesele: doğru buton, YANLIŞ adım. */
    public function testBaskaAdimaAitButonTaninmaz(): void
    {
        self::assertFalse($this->router->tanirMi(FlowStep::T1YanitiBekleniyor, 'Mesaj göndermeyin'));
        self::assertFalse($this->router->tanirMi(FlowStep::TetikleyiciSecenekYanitiBekleniyor, 'Şimdi başla'));
    }

    /**
     * "Yoğunum" `KapanisKodu`'na dahil DEĞİL ama router onu özel olarak yakalıyor
     * ({@see WebhookYanitRouter::tetikleyiciSecenek()}) — yüklem bu istisnayı bilmeli.
     */
    public function testYogunumTetikleyiciSecenekAdiminda_gecerlidir(): void
    {
        self::assertTrue($this->router->tanirMi(FlowStep::TetikleyiciSecenekYanitiBekleniyor, 'Yoğunum'));
    }

    /** Zorluk NOT adımı serbest metin bekler — orada her metin geçerlidir. */
    public function testZorlukNotAdimindaHerMetinGecerlidir(): void
    {
        self::assertTrue($this->router->tanirMi(FlowStep::ZorlukNotBekleniyor, 'bu konuyu hiç anlamadım'));
    }
}
