<?php

namespace App\Service;

use Psr\Clock\ClockInterface;

/**
 * "Şimdi" tek bir yerden okunur (2026-12-10, kullanıcı kararı: dönem simülasyonu).
 *
 * NİYE VAR: kod zamanı doğrudan işletim sisteminden (`new \DateTimeImmutable()`) istediğinde,
 * ona "şu an 15 Mart 2027'ymiş gibi davran" demenin yolu yoktur. Dönem simülasyonu tam bunu
 * gerektiriyor. Desen yeni değil — Meta'ya da doğrudan gidilmiyor, {@see WhatsAppClient}
 * üzerinden gidiliyor ve testlerde yerine casus konuyor. Bu sınıf aynı şeyi ZAMAN için yapar.
 *
 * SİMÜLASYONDA OLMAZSA NE BOZULUR (hepsi gerçek kod yolları):
 *   - "1 hafta sonra" yanıtı `silence_until`'ı gerçek şimdiye göre kurar; 14 hafta birkaç
 *     dakikaya sıkıştığında öğrenci koşumun sonuna kadar susturulmuş kalır.
 *   - `preference_set_at` gerçek şimdiye damgalanır, 14 günlük deneme penceresi hiç kapanmaz
 *     ve gözlenen saatin tercihi ezdiği dal ({@see MessageTimePriorityResolver}) hiç çalışmaz.
 *   - Günlük sayaçlar gün karşılaştırması yapıyor; 98 simüle gün aynı gerçek güne düşerse
 *     10 mesajlık tavan dönemin tamamı için bir kez dolar.
 *   - `basarisiz_at`, çıkış onayı, T0 damgası gibi damgalar gerçek saati gösterir; tarih
 *     bazlı çizelge işe yaramaz.
 *
 * NİYE `symfony/clock` DEĞİL: `psr/clock` arayüzü projede zaten kurulu ve ihtiyacımız tek bir
 * metot. Yeni bir bağımlılık eklemek yerine arayüz burada uygulanıyor; sahte saat
 * {@see \App\Tests\Webhook\SahteSaat}.
 *
 * KAPSAM: yalnızca MANTIK taşıyan "şimdi" okumaları buraya taşındı. Entity'lerdeki
 * `touch()`/`updated_at` damgaları (denetim amaçlı) ve Meta'nın kendi `timestamp` alanından
 * üretilen anlar DIŞARIDA — onlar simülasyonun davranışını etkilemiyor.
 */
// `final` DEĞİL (2026-12-10): test ikizi {@see \App\Tests\Webhook\SahteSaat} bu sınıftan
// türeyip konteynerde onun yerine konuyor — {@see WhatsAppClient}/`CasusWhatsAppClient`
// ikilisindeki aynı desen.
class Saat implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
