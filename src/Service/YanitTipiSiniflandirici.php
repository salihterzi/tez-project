<?php

namespace App\Service;

use App\Enum\CikisOnayi;
use App\Enum\FlowStep;
use App\Enum\YanitTipi;

/**
 * Öğrenciden gelen bir mesajı {@see YanitTipi}'ne ayırır — `oturum_mesaji.yanit_tipi`
 * (2026-12-27, kullanıcı kararı). Niçin bu alan var ve değerler niçin bunlar: {@see YanitTipi}.
 *
 * SAF SINIF: hiçbir şey yazmaz, hiçbir yan etkisi yoktur. Sınıflandırma, mesaj geldiği ANDA
 * ({@see \App\Controller\WhatsAppWebhookController}'ın gelen mesajı loglamasından hemen önce)
 * yapılır — o noktada açık akış adımı zaten biliniyor ve router henüz koşmamış olsa da
 * gerekli üç test de ({@see WebhookYanitRouter::tanirMi()}, çıkış ifadesi, tek rakam) metnin
 * SAF fonksiyonu olduğu için erken çağrılabiliyor.
 *
 * SÖZLÜK KOPYALANMAZ, TÜRETİLİR: "bu metin bilinen bir buton mu" sorusu, her `FlowStep` için
 * router'ın kendi yüklemini çağırarak cevaplanıyor ({@see self::bilinenButonMu()}). Adım→enum
 * eşlemesinin ikinci bir kopyası burada TUTULMUYOR.
 */
final class YanitTipiSiniflandirici
{
    /**
     * Durdurma/ara verme niyeti taşıyan buton metinleri. Bu beş dizgi ilgili enum'larda
     * tanımlı ({@see \App\Enum\ZamanDonusSuresi}, {@see \App\Enum\Hatirlatma72SaatResponse},
     * {@see \App\Enum\ZamanResponse}, {@see CikisOnayi}) ama o enum'lar buton METNİNİ dışarı
     * vermiyor — yalnızca metin→case eşlemesi sunuyorlar. Bu yüzden liste burada ikinci kez
     * yazılmak zorunda; senkron kalması {@see \App\Tests\Service\YanitTipiSiniflandiriciTest}
     * ile test zamanına çekildi (her dizginin hâlâ ilgili enum tarafından TANINDIĞI iddia
     * ediliyor — metin değişirse test kırılır, sınıflandırma sessizce sapmaz).
     *
     * `Hayır, devam` BİLEREK listede YOK: o bir durdurma değil, durdurmayı iptal etme yanıtı.
     */
    private const array DURDURMA_NIYETI = [
        'Mesaj göndermeyin',
        'Evet, durdur',
        'Ara vermek istiyorum',
        '1 hafta sonra',
        '2 hafta sonra',
    ];

    public function __construct(
        private readonly WebhookYanitRouter $router,
    ) {
    }

    /**
     * `$cikisIfadesiMi` ve `$rakamMi`, çağıranın ZATEN sahip olduğu iki saf testin sonucu
     * (çıkış ifadesi normalizasyonu ve tek rakam kontrolü denetleyicide yaşıyor). Buraya
     * kopyalanmıyor: normalizasyonun iki yerde yaşaması, bu projede üç kez görülmüş sapma
     * sınıfı olurdu.
     */
    public function siniflandir(string $metin, ?FlowStep $acikAdim, bool $cikisIfadesiMi, bool $rakamMi): YanitTipi
    {
        if ($this->router->tanirMi($acikAdim, $metin)) {
            return YanitTipi::GecerliSecenek;
        }

        if ($cikisIfadesiMi) {
            return YanitTipi::CikisIfadesi;
        }

        if ($rakamMi) {
            return YanitTipi::DozRakami;
        }

        if ($this->bilinenButonMu($metin)) {
            return \in_array($metin, self::DURDURMA_NIYETI, true)
                ? YanitTipi::BayatCikisNiyeti
                : YanitTipi::BayatButon;
        }

        return YanitTipi::SerbestMetin;
    }

    /**
     * Metin, HERHANGİ bir akış adımının buton kümesinde geçiyor mu — yani bilinen bir buton mu.
     *
     * `ZorlukNotBekleniyor` DIŞARIDA: o adım serbest metin bekliyor ve router orada her metni
     * geçerli sayıyor; birleşime dahil edilirse her metin "bilinen buton" olurdu.
     * `CikisOnayi` ise bir `FlowStep` değil (`cikis_onayi_bekleniyor_at` damgasıyla yönetiliyor),
     * bu yüzden ayrıca ekleniyor.
     */
    private function bilinenButonMu(string $metin): bool
    {
        if (\in_array($metin, CikisOnayi::BUTONLAR, true)) {
            return true;
        }

        foreach (FlowStep::cases() as $adim) {
            if (FlowStep::ZorlukNotBekleniyor === $adim) {
                continue;
            }

            if ($this->router->tanirMi($adim, $metin)) {
                return true;
            }
        }

        return false;
    }
}
