<?php

namespace App\Service;

use App\Enum\SessizlikKaynagi;
use App\Enum\WeeklyHoursAvailable;
use App\Enum\WeeklyHoursKaynagi;
use Doctrine\DBAL\Connection;

/**
 * Doz ve sessizlik değişimlerini `profil_degisiklik_gecmisi` tablosuna loglar (2026-12-26,
 * kullanıcı kararı; jüri oturumu 01). Niye sütun değil olay tablosu: bkz.
 * `migrations/Version20261226130000.php`.
 *
 * {@see OturumMesajLoglayici} ile AYNI desen: ham DBAL, entity yok, alan başına ayrı metot
 * (çağıran `alan` dizgisini elle yazmaz — bu projede elle yazılan dizgiler kaynağından
 * sapıyor).
 *
 * NE ZAMAN ÇAĞRILIR: profil değişikliği GERÇEKTEN kalıcı olduktan sonra, yani `flush()`'un
 * ARDINDAN — "önce gönder, sonra kaydet" kuralının aynısı. Flush'tan önce çağrılırsa,
 * gönderim başarısız olup ORM mutasyonu geri alındığında geçmişte olmamış bir değişim kalır
 * ve seri sessizce şişer.
 *
 * KAPSAM DIŞI: `app:simule-webhook-yaniti` {@see WebhookYanitRouter}'ı doğrudan çağırıyor ve
 * webhook denetleyicisinin flush sonrası adımlarını hiç görmüyor; simülasyon koşumları bu
 * tabloya yazmaz. Bilinçli — simülasyon verisi ölçüm serisine karışmamalı.
 */
class ProfilDegisiklikGecmisi
{
    private const string ALAN_DOZ = 'weekly_hours_available';
    private const string ALAN_SESSIZLIK = 'silence_until';

    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * Haftalık gün sayısı (doz) değişimi. Değer DEĞİŞMEDİYSE satır yazılmaz — muhafız burada,
     * çağıranda değil: anket import'u her koşumda 53 binden fazla profile aynı değeri yazıyor
     * ve koşulsuz kayıt tabloyu her gece aynı satırlarla şişirirdi.
     */
    public function dozKaydet(
        int $ogrenciNo,
        ?WeeklyHoursAvailable $eski,
        ?WeeklyHoursAvailable $yeni,
        WeeklyHoursKaynagi $kaynak,
        \DateTimeImmutable $simdi,
    ): void {
        if ($eski === $yeni) {
            return;
        }

        $this->connection->insert('profil_degisiklik_gecmisi', [
            'student_id' => $ogrenciNo,
            'alan' => self::ALAN_DOZ,
            'eski_deger' => $eski?->value,
            'yeni_deger' => $yeni?->value,
            'kaynak' => $kaynak->value,
            'olusturulan_at' => $simdi->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Sessizlik değişimi. `$kaynak` yalnızca susturmada doludur; `$yeni === null` (öğrenci
     * "Merhaba" ile döndü) satırında kaynak yoktur — o bir susturma değil, kaldırmadır.
     *
     * Süre ayrı bir alanda tutulmaz: `yeni_deger - olusturulan_at` farkı 7 / 14 /
     * {@see EngagementFlowService::SESSIZLIK_SURESIZ_GUN} ayrımını zaten veriyor.
     */
    public function sessizlikKaydet(
        int $ogrenciNo,
        ?\DateTimeImmutable $eski,
        ?\DateTimeImmutable $yeni,
        ?SessizlikKaynagi $kaynak,
        \DateTimeImmutable $simdi,
    ): void {
        if ($eski?->format('Y-m-d') === $yeni?->format('Y-m-d')) {
            return;
        }

        $this->connection->insert('profil_degisiklik_gecmisi', [
            'student_id' => $ogrenciNo,
            'alan' => self::ALAN_SESSIZLIK,
            'eski_deger' => $eski?->format('Y-m-d'),
            'yeni_deger' => $yeni?->format('Y-m-d'),
            'kaynak' => $kaynak?->value,
            'olusturulan_at' => $simdi->format('Y-m-d H:i:s'),
        ]);
    }
}
