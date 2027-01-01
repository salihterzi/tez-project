<?php

namespace App\Tests\Service;

use App\Enum\PreferredStudyTime;
use App\Service\MessageTimePriorityResolver;
use PHPUnit\Framework\TestCase;

/**
 * {@see MessageTimePriorityResolver} — 2026-12-30'da SIFIRDAN yazıldı.
 *
 * NİYE ÖNEMLİ: bu sınıfın o tarihe kadar HİÇ TESTİ YOKTU, ve tam da bu yüzden davranışının
 * değiştiğini kimse fark etmezdi. Sınıf 2026-12-30'da yeniden yazıldı (14 günlük deneme
 * penceresi + 4 saatlik fark eşiği silindi); "eskisi neydi" sorusu ancak koddan okunabildi.
 *
 * KURAL TEK CÜMLE: beyan varsa beyanın dilim başı, yoksa gözlenen dilimin başı. Beyan
 * hiçbir koşulda sessizce ezilmez — ezme yerine ÖNERİ gelir (İP-E) ve kararı öğrenci verir.
 *
 * Veritabanıyla ilgisi yok, kernel gerekmez — çekirdek hesap ham değerler üzerinde çalışıyor.
 */
final class MessageTimePriorityResolverTest extends TestCase
{
    private MessageTimePriorityResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new MessageTimePriorityResolver();
    }

    /** Beyan yoksa gözlem kullanılır — zincirin hangi kademesinden geldiğine BAKILMAZ. */
    public function testBeyanYoksaGozlemKullanilir(): void
    {
        self::assertSame(
            '17:00',
            $this->resolver->etkinSaatHesapla(null, new \DateTimeImmutable('17:00'))?->format('H:i'),
        );
    }

    /** Ne beyan ne gözlem varsa `null` — çağıran `VARSAYILAN_SAAT`'e düşer. */
    public function testIkisiDeYoksaNull(): void
    {
        self::assertNull($this->resolver->etkinSaatHesapla(null, null));
    }

    /**
     * BEYAN KAZANIR — gözlem ne kadar sapmış olursa olsun.
     *
     * Bu, eski davranışın AÇIKÇA TERSİDİR: 2026-12-30'a kadar `secenek_b_bireysel` bir gözlem
     * beyandan 4 saatten fazla saparsa 14 gün sonra beyanın ÖNÜNE GEÇİYORDU — hem de
     * öğrenciye hiçbir bildirim gitmeden, "seni bu saate göre hatırlatacağım" sözünün
     * üstüne. Vaka kasıtlı olarak eski eşiği (4,0 saat) AŞAN bir farkla kuruldu: Sabah
     * (09:00) beyan + 22:00 gözlem = 11 saat. Eski kodda 22:00 kazanırdı, yenisinde 09:00.
     */
    public function testBeyanVarsaGozlemNeKadarSaparsaSapsinBeyanKazanir(): void
    {
        self::assertSame(
            '09:00',
            $this->resolver->etkinSaatHesapla(
                PreferredStudyTime::Sabah,
                new \DateTimeImmutable('22:00'),
            )?->format('H:i'),
            'beyan sessizce ezilmemeli — ezme yerine ÖNERİ gelir (İP-E)',
        );
    }

    /** Beyan ile gözlem aynı dilimdeyse zaten fark yok. */
    public function testBeyanVeGozlemAyniDilimde(): void
    {
        self::assertSame(
            '12:00',
            $this->resolver->etkinSaatHesapla(
                PreferredStudyTime::Ogle,
                new \DateTimeImmutable('12:00'),
            )?->format('H:i'),
        );
    }

    /** Beyan var ama gözlem hiç yok — beyan yine kazanır. */
    public function testBeyanVarGozlemYok(): void
    {
        self::assertSame(
            '22:00',
            $this->resolver->etkinSaatHesapla(PreferredStudyTime::Gece, null)?->format('H:i'),
        );
    }

    /**
     * "DEĞİŞKEN" AYRI BİR KATEGORİDİR, EKSİK VERİ DEĞİL (plan §2.3).
     *
     * Öğrenci "zamanım değişken" dediğinde bir şey BEYAN ETMİŞTİR: *"beni bir dilime
     * sabitleme."* Bu, gözlemle bulmaya örtük izindir — dolayısıyla zincir kullanılır.
     * Mekanik olarak `baslangicSaati()` `null` döndüğü için gözleme düşer; bu davranış
     * tesadüf değil, tasarımdır ve bu testle çivilenmiştir.
     */
    public function testDegiskenBeyaniGozlemeDuser(): void
    {
        self::assertSame(
            '17:00',
            $this->resolver->etkinSaatHesapla(
                PreferredStudyTime::Degisken,
                new \DateTimeImmutable('17:00'),
            )?->format('H:i'),
            '"Değişken" gözlemi engellemez — beyan edilmiş bir izindir',
        );
    }

    /** `Değişken` + gözlem yok → `null`; çağıran varsayılana düşer. */
    public function testDegiskenVeGozlemYoksaNull(): void
    {
        self::assertNull($this->resolver->etkinSaatHesapla(PreferredStudyTime::Degisken, null));
    }

    /**
     * Dört beyanın tamamı dilim başına çözülür. Bir dilim eklenip `baslangicSaati()`'ne kol
     * yazılmazsa `UnhandledMatchError` fırlar — ve bu sınıf gönderim yolunda olduğu için
     * hata ancak gece 02:30 işinde görülürdü.
     */
    public function testDortBeyanDaDilimBasinaCozulur(): void
    {
        $beklenen = ['Sabah' => '09:00', 'Öğle' => '12:00', 'Akşam' => '17:00', 'Gece' => '22:00'];

        foreach ($beklenen as $deger => $saat) {
            $beyan = PreferredStudyTime::from($deger);
            self::assertSame(
                $saat,
                $this->resolver->etkinSaatHesapla($beyan, new \DateTimeImmutable('03:00'))?->format('H:i'),
                $deger,
            );
        }
    }
}
