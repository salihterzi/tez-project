<?php

namespace App\Tests\Service;

use App\Service\DailyTriggerEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * T4 kohort medyanı BÖLÜM BAZINDA hesaplanıyor (2026-12-31, kullanıcı kararı); öncesinde
 * havuzun tamamı tek kohorttu (`SELECT ogrenci_no FROM ogrenci`, süzgeçsiz).
 *
 * NİYE TEST: geçiş, üretimdeki T4 eşiğini tek bir sayıdan bölüm başına bir sayıya çeviriyor
 * ve iki sessiz kırılma noktası var. (1) Bölümü BOŞ olan öğrenciler süzülürse T4 onlar için
 * sessizce kapanır — veritabanında 53.431 satırın 53.331'inde `bolum_kodu` boş (tarihsel
 * erişim havuzu anonim geldi), yani süzme hatası üretimin neredeyse tamamını etkilerdi ve
 * hiçbir hata vermezdi. (2) Kovalar birleşirse (ör. boş bölüm anahtarı '' olsaydı ve bir
 * bölüm kodu da boş dizgi gelseydi) iki kohort tek medyana düşerdi.
 *
 * Yüklem `private` ve SAF (hiçbir bağımlılığa dokunmuyor), bu yüzden
 * {@see \App\Tests\Service\SessizlikTabaniTest}'teki desenle yansıma üzerinden çağrılıyor.
 */
final class KohortMedyaniTest extends TestCase
{
    private \ReflectionMethod $hesapla;
    private DailyTriggerEvaluator $evaluator;

    protected function setUp(): void
    {
        $this->evaluator = (new \ReflectionClass(DailyTriggerEvaluator::class))->newInstanceWithoutConstructor();
        $this->hesapla = new \ReflectionMethod(DailyTriggerEvaluator::class, 'kohortMedyanlariniHesapla');
    }

    /**
     * @param array<int, int|null>    $kumulatifler ogrenciNo => kümülatif erişim (null = özet satırı YOK)
     * @param array<int, string|null> $bolumler     ogrenciNo => bölüm kodu
     *
     * @return array<string, float>
     */
    private function cagir(array $kumulatifler, array $bolumler): array
    {
        $ozetler = [];
        foreach ($kumulatifler as $no => $k) {
            if (null !== $k) {
                $ozetler[$no] = ['donemKumulatifErisimSayisi' => $k];
            }
        }

        return $this->hesapla->invoke($this->evaluator, array_keys($kumulatifler), $ozetler, $bolumler);
    }

    public function testHerBolumKendiMedyaniniAlir(): void
    {
        $medyanlar = $this->cagir(
            [1 => 10, 2 => 20, 3 => 30, 4 => 100, 5 => 200, 6 => 300],
            [1 => 'YBS', 2 => 'YBS', 3 => 'YBS', 4 => 'SOS', 5 => 'SOS', 6 => 'SOS'],
        );

        self::assertSame(['YBS' => 20.0, 'SOS' => 200.0], $medyanlar);
    }

    /**
     * ESKİ DAVRANIŞ GERİ GELMEMELİ: havuz medyanı (bu veride 65) hiçbir kovada çıkmamalı.
     */
    public function testHavuzMedyaniArtikHesaplanmiyor(): void
    {
        $medyanlar = $this->cagir(
            [1 => 10, 2 => 20, 3 => 30, 4 => 100, 5 => 200, 6 => 300],
            [1 => 'YBS', 2 => 'YBS', 3 => 'YBS', 4 => 'SOS', 5 => 'SOS', 6 => 'SOS'],
        );

        self::assertNotContains(65.0, $medyanlar);
    }

    /**
     * Bölümü boş olan öğrenci SÜZÜLMEZ, ayrı bir kovaya düşer. Süzülseydi medyanı
     * hesaplanamaz, ön koşul sağlanmaz ve T4 o öğrenciler için sessizce kapanırdı.
     */
    public function testBolumuBosOlanlarAyriKovadaVeSuzulmuyor(): void
    {
        $medyanlar = $this->cagir(
            [1 => 10, 2 => 20, 3 => 30, 4 => 1000, 5 => 2000, 6 => 3000],
            [1 => 'YBS', 2 => 'YBS', 3 => 'YBS', 4 => null, 5 => null, 6 => null],
        );

        self::assertCount(2, $medyanlar);
        self::assertSame(20.0, $medyanlar['YBS']);

        $bosKova = array_diff_key($medyanlar, ['YBS' => null]);
        self::assertSame([2000.0], array_values($bosKova), 'boş bölüm kovası kendi medyanını almalı');
    }

    /**
     * Haritada HİÇ olmayan öğrenci de (`?? self::BOLUMU_BILINMEYEN`) aynı kovaya düşmeli —
     * `null` değerli anahtar ile eksik anahtar aynı muameleyi görür.
     */
    public function testHaritadaHicOlmayanOgrenciDeBosKovayaDuser(): void
    {
        $medyanlar = $this->cagir([1 => 5, 2 => 7, 3 => 9], [2 => null]);

        self::assertCount(1, $medyanlar);
        self::assertSame(7.0, reset($medyanlar));
    }

    /**
     * Boş bölüm anahtarı gerçek bir bölüm koduyla ÇAKIŞMAMALI. Anahtar boş dizgi olsaydı,
     * `bolum_kodu = ''` olan bir satır sessizce o kovaya karışırdı.
     */
    public function testBosKovaAnahtariGercekBolumKoduylaCakismiyor(): void
    {
        $medyanlar = $this->cagir(
            [1 => 10, 2 => 20, 3 => 30, 4 => 1000, 5 => 2000, 6 => 3000],
            [1 => '', 2 => '', 3 => '', 4 => null, 5 => null, 6 => null],
        );

        self::assertCount(2, $medyanlar, "boş dizgi bölüm kodu, bölümü bilinmeyenlerle birleşmemeli");
        self::assertSame(20.0, $medyanlar['']);
    }

    /**
     * Erişim özeti satırı OLMAYAN öğrenci 0 sayılır ve medyana GİRER (`?? 0`). Bu tanım,
     * `T4_KOHORT_ORANI` = 0,50 ölçümünün yapıldığı tanımdır; değişirse eşik de kayar.
     */
    public function testOzetiOlmayanOgrenciSifirSayilirVeMedyanaGirer(): void
    {
        $medyanlar = $this->cagir([1 => null, 2 => null, 3 => 30, 4 => 40, 5 => 50], []);

        self::assertSame(['__bolum_yok__' => 30.0], $medyanlar);
    }

    #[DataProvider('medyanVerileri')]
    public function testMedyanTekVeCiftElemanda(array $degerler, float $beklenen): void
    {
        $kumulatifler = [];
        $bolumler = [];
        foreach ($degerler as $i => $d) {
            $kumulatifler[$i + 1] = $d;
            $bolumler[$i + 1] = 'YBS';
        }

        self::assertSame(['YBS' => $beklenen], $this->cagir($kumulatifler, $bolumler));
    }

    public static function medyanVerileri(): iterable
    {
        yield 'tek kişilik kohort — dejenere, medyan o kişinin kendisi' => [[42], 42.0];
        yield 'iki kişi — iki ortanın ortalaması' => [[10, 21], 15.5];
        yield 'tek sayıda eleman' => [[1, 5, 100], 5.0];
        yield 'çift sayıda eleman' => [[1, 5, 7, 100], 6.0];
        yield 'tamamı sıfır — ön koşul sağlanmaz, T4 sessiz' => [[0, 0, 0], 0.0];
    }
}
