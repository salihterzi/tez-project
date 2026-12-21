<?php

namespace App\Tests\Webhook;

use App\Service\Saat;

/**
 * Zamanı testin/simülasyonun belirlediği saat — {@see \App\Service\Saat}'in test ikizi
 * (2026-12-10). {@see CasusWhatsAppClient} ile aynı rolü oynar: gerçek dünyaya giden bir
 * bağımlılığı kontrol altına alır.
 *
 * Dönem simülasyonunun çalışma biçimi: her simüle gün için `ayarla()` ile tarih kurulur,
 * gün içindeki gönderim tikleri için `ilerlet()` kullanılır. Böylece `silence_until`,
 * `preference_set_at` ve günlük sayaçlar SİMÜLE zamana göre hesaplanır.
 */
final class SahteSaat extends Saat
{
    private \DateTimeImmutable $an;

    public function __construct(string $baslangic = '2027-02-23 02:30:00')
    {
        $this->an = new \DateTimeImmutable($baslangic);
    }

    public function now(): \DateTimeImmutable
    {
        return $this->an;
    }

    public function ayarla(string|\DateTimeImmutable $an): self
    {
        $this->an = $an instanceof \DateTimeImmutable ? $an : new \DateTimeImmutable($an);

        return $this;
    }

    /** Örn. `ilerlet('+15 minutes')`, `ilerlet('+1 day')`. */
    public function ilerlet(string $aralik): self
    {
        $this->an = $this->an->modify($aralik);

        return $this;
    }
}
