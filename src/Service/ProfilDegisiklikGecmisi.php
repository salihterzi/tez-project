<?php

namespace App\Service;

use App\Enum\DilimKaynagi;
use App\Enum\PreferredStudyTime;
use App\Enum\SessizlikKaynagi;
use App\Enum\WeeklyHoursAvailable;
use App\Enum\WeeklyHoursKaynagi;
use Doctrine\DBAL\Connection;

/**
 * Doz, sessizlik ve zaman dilimi değişimlerini `profil_degisiklik_gecmisi` tablosuna loglar (2026-12-26,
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
    private const string ALAN_DILIM = 'preferred_study_time';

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

    /**
     * Beyan edilen zaman dilimi değişimi (2026-12-30).
     *
     * NİYE AYRI METOT: tezin "öğrenci zamanını KENDİ mi ayarladı" sorusu yalnızca `kaynak`
     * ayrımından yanıtlanabiliyor — beyanı yazan üç yerden biri 53 binlik anket içe aktarımı
     * ({@see DilimKaynagi}). Alanın kendisi yalnızca son değeri tutuyor.
     *
     * Değer DEĞİŞMEDİYSE satır yazılmaz — muhafız burada, çağıranda değil (doz metodundaki
     * aynı gerekçe: anket içe aktarımı her koşumda aynı değeri yazıyor).
     *
     * `yeni_deger` olarak dilimin ADI yazılır, saati değil: gönderim saati dilimden türetilen
     * bir sonuç ({@see PreferredStudyTime::baslangicSaati()}) ve tasarım kararıyla değişebilir.
     * Saat yazılsaydı geçmiş, bugünkü eşlemeyle dondurulmuş olurdu.
     */
    public function dilimKaydet(
        int $ogrenciNo,
        ?PreferredStudyTime $eski,
        ?PreferredStudyTime $yeni,
        DilimKaynagi $kaynak,
        \DateTimeImmutable $simdi,
    ): void {
        if ($eski === $yeni) {
            return;
        }

        $this->connection->insert('profil_degisiklik_gecmisi', [
            'student_id' => $ogrenciNo,
            'alan' => self::ALAN_DILIM,
            'eski_deger' => $eski?->value,
            'yeni_deger' => $yeni?->value,
            'kaynak' => $kaynak->value,
            'olusturulan_at' => $simdi->format('Y-m-d H:i:s'),
        ]);
    }
}
