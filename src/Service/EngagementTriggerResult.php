<?php

namespace App\Service;

use App\Enum\EngagementTrigger;

/**
 * Bir öğrenci için günlük tetikleyici değerlendirmesinin sonucu.
 */
final readonly class EngagementTriggerResult
{
    /**
     * @param ?int $sonErisimdenGecenGun     son erişimden bu yana geçen gün sayısı; öğrenci hiç
     *                                       erişmemişse (T1 durumu) `null`
     * @param int  $donemKumulatifErisimSayisi dönem başından bu yana toplam erişim sayısı —
     *                                       Sınav Günü mesajının "etkileşim var mı" ayrımı için
     *                                       (bkz. proje notları, 2026-10-10 kullanıcı kararı)
     * @param bool $yayinKapali              KÜRESEL SESSİZLİK: dinleyen olmadığı için sistemin
     *                                       kendi kararıyla kapattığı yayın (2026-12-27,
     *                                       `sessizlik-tasarimi-taslak.md` §1.2)
     *
     * `$susturuldu` ile `$yayinKapali` BİLEREK AYRI iki alandır, ikisi de aynı kanalları
     * kapatsa da. Ayrım iki yerde gerekli:
     *   - DÖNÜŞ KURALI farklı: öğrencinin istediği sessizlikte otomatik dönüş YOK
     *     (2026-10-16 kararı), sistemin kapattığında faz sınırında var.
     *   - ÖLÇÜM: `Degerlendirme_Tasarimi` 4.4 "kaç öğrenci kendi istedi, kaç öğrencide yayın
     *     kapandı" diye ayırmak zorunda; tek bayrağa bindirilse bu sayı üretilemezdi.
     */
    public function __construct(
        public int $ogrenciNo,
        public ?EngagementTrigger $trigger,
        public bool $susturuldu,
        public ?int $sonErisimdenGecenGun,
        public int $donemKumulatifErisimSayisi = 0,
        public bool $yayinKapali = false,
    ) {
    }
}
