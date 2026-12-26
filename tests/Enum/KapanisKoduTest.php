<?php

namespace App\Tests\Enum;

use App\Enum\KapanisKodu;
use PHPUnit\Framework\TestCase;

/**
 * {@see KapanisKodu}'nun buton metni eşlemesi — özellikle K4 (2026-12-26, jüri oturumu 01).
 *
 * NİYE TEST: `python/destek_talebi_orani.py`, "Destek lazım" butonunun DİZGİSİNİ sayıyor
 * (`oturum_mesaji.metin` üzerinden; `KapanisKodu` hiçbir yerde saklanmıyor, kapanış mesajını
 * seçmek için anlık hesaplanıp atılıyor). Buton metni değişirse betik hata vermez — SESSİZCE
 * SIFIR sayar ve olumsuz sonuç izleme protokolünün üç sinyalinden biri fark edilmeden ölür.
 * Bu test, metni betiğin donmuş sözlüğüne bağlar: dizgi değişirse önce burası kırılır.
 *
 * Sözlüğü değiştirmek gerekirse betikteki `DESTEK_IFADELERI` ile buradaki beklenen küme BİRLİKTE
 * güncellenmeli; biri değişip diğeri kalırsa seride sessiz bir kopukluk oluşur.
 */
final class KapanisKoduTest extends TestCase
{
    /** Betiğin saydığı dizgi. Değişirse `python/destek_talebi_orani.py` de güncellenmeli. */
    private const string DESTEK_BUTON_METNI = 'Destek lazım';

    public function testDestekLazimK4yeEslenir(): void
    {
        self::assertSame(
            KapanisKodu::K4,
            KapanisKodu::fromButonMetni(self::DESTEK_BUTON_METNI),
            'Destek talebi sinyali bu eşlemeye dayanıyor (python/destek_talebi_orani.py).',
        );
    }

    /**
     * K4 YALNIZCA destek talebine karşılık gelmeli: başka bir buton metni de K4'e düşerse
     * betik destek talebini olduğundan çok sayar.
     */
    public function testK4yeEslenen_tek_metin_vardir(): void
    {
        $tumButonMetinleri = [
            'Evet', 'Konu tekrarı', 'Olur', 'Göz atacağım', 'Biraz zorlanıyorum',
            'Henüz başlamadım', 'Biraz dağınık', 'Henüz oturmadı', 'Henüz değil',
            "E-kampüs'e git",
            'Zaten çalışıyorum', 'İyi gidiyor', 'Planlı gidiyor', 'Evet, netleştirdim',
            'İyi, devam ediyorum',
            'Şimdilik gerek yok', 'Şu an gerek yok', 'Gerek yok', 'Şimdi değil',
            'Şimdilik geç', 'Şu an uygun değil', 'Hayır',
            self::DESTEK_BUTON_METNI,
        ];

        $k4eDusenler = array_values(array_filter(
            $tumButonMetinleri,
            static fn (string $metin): bool => KapanisKodu::K4 === KapanisKodu::fromButonMetni($metin),
        ));

        self::assertSame([self::DESTEK_BUTON_METNI], $k4eDusenler);
    }

    /** Tanınmayan metin `null` dönmeli — "sessizce bir kapanışa düşme" hatasına karşı. */
    public function testTaninmayanMetinNullDoner(): void
    {
        self::assertNull(KapanisKodu::fromButonMetni('destek lazım'));
        self::assertNull(KapanisKodu::fromButonMetni('Destek lazım.'));
        self::assertNull(KapanisKodu::fromButonMetni('merhaba'));
    }
}
