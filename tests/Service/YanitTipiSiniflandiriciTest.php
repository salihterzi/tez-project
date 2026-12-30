<?php

namespace App\Tests\Service;

use App\Enum\CikisOnayi;
use App\Enum\FlowStep;
use App\Enum\Hatirlatma72SaatResponse;
use App\Enum\YanitTipi;
use App\Enum\ZamanDonusSuresi;
use App\Enum\ZamanResponse;
use App\Service\EngagementFlowService;
use App\Service\WebhookYanitRouter;
use App\Service\YanitTipiSiniflandirici;
use PHPUnit\Framework\TestCase;

/**
 * {@see YanitTipiSiniflandirici} — `oturum_mesaji.yanit_tipi` sınıflandırması (2026-12-27).
 */
final class YanitTipiSiniflandiriciTest extends TestCase
{
    private YanitTipiSiniflandirici $siniflandirici;

    protected function setUp(): void
    {
        $this->siniflandirici = new YanitTipiSiniflandirici(new WebhookYanitRouter(new EngagementFlowService()));
    }

    /** Varsayılan `$buton = true`: testlerin çoğu bayat BASIŞ senaryosunu inceliyor. */
    private function tip(
        string $metin,
        ?FlowStep $adim = null,
        bool $cikis = false,
        bool $rakam = false,
        bool $buton = true,
    ): YanitTipi {
        return $this->siniflandirici->siniflandir($metin, $adim, $cikis, $rakam, $buton);
    }

    public function testAcikAdimaAitButonGecerliSecenektir(): void
    {
        self::assertSame(
            YanitTipi::GecerliSecenek,
            $this->tip('Mesaj göndermeyin', FlowStep::Hatirlatma72SaatYanitiBekleniyor),
        );
    }

    /**
     * ASIL VAKA: öğrenci sohbette yukarı kaydırıp eski hatırlatmanın butonuna basıyor, oysa
     * şu an başka bir adım açık. Bugün sessizce düşen ve hiçbir yerde kaydedilmeyen durum.
     */
    public function testBaskaAdimdakiDurdurmaButonuBayatCikisNiyetidir(): void
    {
        self::assertSame(
            YanitTipi::BayatCikisNiyeti,
            $this->tip('Mesaj göndermeyin', FlowStep::TetikleyiciSecenekYanitiBekleniyor),
        );
        self::assertSame(YanitTipi::BayatCikisNiyeti, $this->tip('Evet, durdur', FlowStep::T1YanitiBekleniyor));
        self::assertSame(YanitTipi::BayatCikisNiyeti, $this->tip('Ara vermek istiyorum', null));
    }

    public function testDurdurmaNiyetiTasimayanBayatButonAyriKategoridir(): void
    {
        self::assertSame(YanitTipi::BayatButon, $this->tip('Şimdi başla', FlowStep::EngelBekleniyor));
        // "Hayır, devam" bir durdurma DEĞİL, durdurmayı iptal etme yanıtı.
        self::assertSame(YanitTipi::BayatButon, $this->tip('Hayır, devam', FlowStep::T1YanitiBekleniyor));
    }

    public function testCikisIfadesiKendiTipindedir(): void
    {
        self::assertSame(YanitTipi::CikisIfadesi, $this->tip('mesaj göndermeyi durdur', null, cikis: true));
    }

    public function testTekRakamDozRakamidir(): void
    {
        self::assertSame(YanitTipi::DozRakami, $this->tip('3', null, rakam: true));
        // Adım açıkken bile tip korunur: kolon mesajın NE OLDUĞUNU kaydeder, kabul edilip
        // edilmediğini değil.
        self::assertSame(YanitTipi::DozRakami, $this->tip('3', FlowStep::T1YanitiBekleniyor, rakam: true));
    }

    /**
     * Buton metnini ELLE YAZMAK bayat basış değildir — öğrenci geçmiş bir mesaja dokunmuyor.
     * 2026-12-08 kararı (T0'ın eski çıkış ifadesi artık tanınmıyor) bu ayrıma bağlı.
     */
    public function testButonMetniniYAZMAKBayatBasisDegildir(): void
    {
        self::assertSame(YanitTipi::SerbestMetin, $this->tip('Mesaj göndermeyin', null, buton: false));
        self::assertSame(YanitTipi::SerbestMetin, $this->tip('Şimdi başla', FlowStep::EngelBekleniyor, buton: false));
    }

    public function testTaninmayanMetinSerbestMetindir(): void
    {
        self::assertSame(YanitTipi::SerbestMetin, $this->tip('hocam sınav tarihi değişti mi'));
        self::assertSame(YanitTipi::SerbestMetin, $this->tip('merhaba', FlowStep::T1YanitiBekleniyor));
    }

    /**
     * Zorluk NOT adımı serbest metin bekliyor; orada yazılan not GEÇERLİ SEÇENEKTİR.
     * Aynı metin başka bir adımda serbest metin olarak sınıflanır.
     */
    public function testZorlukNotAdimindaSerbestMetinGecerliSecenektir(): void
    {
        self::assertSame(YanitTipi::GecerliSecenek, $this->tip('anlamadım', FlowStep::ZorlukNotBekleniyor));
        self::assertSame(YanitTipi::SerbestMetin, $this->tip('anlamadım', FlowStep::T1YanitiBekleniyor));
    }

    /**
     * DONMUŞ SÖZLÜK KONTROLÜ: `DURDURMA_NIYETI` listesindeki beş dizgi, ilgili enum'lar
     * tarafından hâlâ TANINIYOR olmalı. Buton metni değişirse sınıflandırma sessizce sapardı
     * (durdurma niyeti `bayat_buton`'a düşer ve S1'in ölçüsü kaybolur) — bu test onu kırılmaya
     * çevirir.
     */
    public function testDurdurmaSozlugundekiMetinlerHalaEnumlardaTanimli(): void
    {
        self::assertNotNull(Hatirlatma72SaatResponse::fromButonMetni('Mesaj göndermeyin'));
        self::assertNotNull(ZamanDonusSuresi::fromButonMetni('Mesaj göndermeyin'));
        self::assertNotNull(ZamanDonusSuresi::fromButonMetni('1 hafta sonra'));
        self::assertNotNull(ZamanDonusSuresi::fromButonMetni('2 hafta sonra'));
        self::assertNotNull(ZamanResponse::fromButonMetni('Ara vermek istiyorum'));
        self::assertContains('Evet, durdur', CikisOnayi::BUTONLAR);
    }
}
