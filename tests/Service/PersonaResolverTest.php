<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Ogrenci;
use App\Enum\Cinsiyet;
use App\Enum\Persona;
use App\Service\DailyTriggerEvaluator;
use App\Service\PersonaResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Persona artık ÖNCE `yas` kolonuna bakıyor (2026-12-19, kullanıcı kararı) — kurumsal
 * çıkarım `dogum_tarihi` vermiyor, anlık `yas` veriyor.
 *
 * BU TEST NİYE ŞART: değişiklik yalnızca bir imza genişletmesi gibi görünüyor ve `php -l`
 * ile 51 testlik süit onu yakalamıyordu. Asıl sorular runtime'da: `yas` gerçekten öncelikli
 * mi, eski satırlar hâlâ DÖNEM BAŞLANGICINA göre mi hesaplanıyor, ve ikisi de yokken ne
 * oluyor. Üçüncüsü özellikle önemli — tanımsız bırakılırsa `dogum_tarihi` NULL olan ilk
 * öğrencide ölümcül hata verirdi (kolon bu sürümde nullable oldu).
 */
final class PersonaResolverTest extends TestCase
{
    private PersonaResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new PersonaResolver();
    }

    /**
     * Eşikler {@see \App\Enum\YasGrubu}'nda: ≤25 Genç (2026-12-29: 24→25, Arnett 2000 s. 469),
     * ≥65 İleri Yaş, arası Yetişkin.
     * Sınır değerleri de sınanıyor — kademe kayması tam oralarda oluyor.
     */
    public static function bildirilenYasSaglayicisi(): \Generator
    {
        yield 'alt sınır' => [18, Persona::GencYakinlik];
        yield 'Genç, eski sınır (hâlâ Genç)' => [24, Persona::GencYakinlik];
        yield 'Genç üst sınırı (dahil)' => [25, Persona::GencYakinlik];
        yield 'Yetişkin alt sınırı' => [26, Persona::YetiskinYakinlik];
        yield 'Yetişkin ortası' => [40, Persona::YetiskinYakinlik];
        yield 'Yetişkin üst sınırı' => [64, Persona::YetiskinYakinlik];
        yield 'İleri Yaş alt sınırı (dahil)' => [65, Persona::IleriYasYakinlik];
        yield 'İleri Yaş' => [72, Persona::IleriYasYakinlik];
    }

    #[DataProvider('bildirilenYasSaglayicisi')]
    public function testBildirilenYasPersonayiBelirler(int $yas, Persona $beklenen): void
    {
        self::assertSame($beklenen, $this->resolver->resolveFromAlanlar($yas));
    }

    public function testBildirilenYasDogumTarihiniEzer(): void
    {
        // Doğum tarihi "Genç" derken bildirilen yaş "İleri Yaş" diyor; kurumdan gelen kazanır.
        $dogumTarihi = new \DateTimeImmutable('2010-01-01');

        self::assertSame(
            Persona::IleriYasYakinlik,
            $this->resolver->resolveFromAlanlar(70, $dogumTarihi),
        );
    }

    /**
     * Mevcut 53.431 satırda `yas` yok — onlar eskisi gibi DÖNEM BAŞLANGICINA göre
     * hesaplanmalı (2026-11-03 kararı), "şimdi"ye göre değil.
     */
    public function testYasYokkenDogumTarihindenDonemBasinaGoreHesaplanir(): void
    {
        $donemBasi = new \DateTimeImmutable(DailyTriggerEvaluator::TERM_START_DATE);

        // Dönem başlangıcında tam 25 (Genç üst sınırı, 2026-12-29: 24→25) → bir gün sonra 26.
        $tamYirmiBes = $donemBasi->modify('-25 years')->modify('+1 day');
        self::assertSame(
            Persona::GencYakinlik,
            $this->resolver->resolveFromAlanlar(null, $tamYirmiBes),
            'Dönem başında 25 olan öğrenci Genç kalmalı',
        );

        // Dönem başlangıcında tam 26 → Yetişkin.
        $tamYirmiAlti = $donemBasi->modify('-26 years');
        self::assertSame(
            Persona::YetiskinYakinlik,
            $this->resolver->resolveFromAlanlar(null, $tamYirmiAlti),
        );
    }

    /**
     * İKİSİ DE YOK — `dogum_tarihi` bu sürümde nullable oldu, yani bu durum artık
     * gerçekten oluşabilir. Tanımlı davranış: Yetişkin (orta kademe). Genç kademesi daha
     * hızlı tempolu ve daha az resmî bir metin ürettiği için, yaşı bilinmeyen öğrenciye
     * onu göndermek daha riskli.
     */
    public function testIkisiDeYokkenYetiskineDuser(): void
    {
        self::assertSame(Persona::YetiskinYakinlik, $this->resolver->resolveFromAlanlar(null, null));
        self::assertSame(Persona::YetiskinYakinlik, $this->resolver->resolveFromAlanlar(null));
    }

    /** Veri hatası: sıfır/negatif yaş yok sayılır ve doğum tarihine düşülür. */
    public function testGecersizYasDogumTarihineDuser(): void
    {
        $donemBasi = new \DateTimeImmutable(DailyTriggerEvaluator::TERM_START_DATE);
        $yetmisYasinda = $donemBasi->modify('-70 years');

        self::assertSame(Persona::IleriYasYakinlik, $this->resolver->resolveFromAlanlar(0, $yetmisYasinda));
        self::assertSame(Persona::IleriYasYakinlik, $this->resolver->resolveFromAlanlar(-5, $yetmisYasinda));
    }

    /** Entity üzerinden çağrı da aynı önceliği izlemeli. */
    public function testEntityUzerindenYasOnceliklidir(): void
    {
        $ogrenci = new Ogrenci(12345, Cinsiyet::Kadin, new \DateTimeImmutable('2010-01-01'));
        self::assertSame(Persona::GencYakinlik, $this->resolver->resolve($ogrenci));

        $ogrenci->setYas(70);
        self::assertSame(Persona::IleriYasYakinlik, $this->resolver->resolve($ogrenci));
    }

    /** `dogum_tarihi` olmadan oluşturulan öğrenci (yeni çıkarım) ölümcül hata vermemeli. */
    public function testDogumTarihiOlmadanOgrenciCozulebilir(): void
    {
        $ogrenci = new Ogrenci(999, Cinsiyet::Erkek);

        self::assertNull($ogrenci->getDogumTarihi());
        self::assertNull($ogrenci->getHesaplananYas());
        self::assertSame(Persona::YetiskinYakinlik, $this->resolver->resolve($ogrenci));

        $ogrenci->setYas(22);
        self::assertSame(22, $ogrenci->etkinYas());
        self::assertSame(Persona::GencYakinlik, $this->resolver->resolve($ogrenci));
    }
}
