<?php

namespace App\Service;

use App\Entity\SentMessageLog;
use App\Enum\EngagementTrigger;
use App\Enum\EnrollmentMotivation;
use App\Enum\Phase;
use App\Enum\RotationStrategy;
use App\Enum\SocialComparisonOptin;
use App\Repository\SentMessageLogRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Bir tetikleyici (T1-T4) ateşlendiğinde, faza (Normal/Sınav Öncesi) göre doğru varyant
 * setini seçer, T4 için norm uygunluk kontrolünü uygular ve seçilen set içinden öğrenciye
 * en son gönderilenden farklı bir varyant seçer (rotasyon).
 *
 * Kullanıcının kendi TODO'sundaki iki açık karar burada şöyle ele alındı:
 * - Rotasyon sıralı mı rastgele mi: varsayılan {@see self::VARSAYILAN_STRATEJI} = Sıralı
 *   (deterministik, tez için yeniden üretilebilir); {@see RotationStrategy::Random} de
 *   uygulanmış durumda, çağıran taraf `$strateji` parametresiyle geçebilir.
 * - Rotasyon geçmişi nerede tutulsun: {@see SentMessageLog} (ayrı, append-only bir tablo —
 *   bkz. o entity'nin docblock'u).
 *
 * `chooseVariant()` salt-okunurdur (DB'ye yazmaz) — gerçek gönderim gerçekleştiğinde
 * {@see self::recordSent()} çağrılmalıdır. Çağıran taraf
 * {@see \App\Command\DispatchScheduledMessagesCommand}'dır: karar motoru bir
 * {@see \App\Entity\ScheduledMessage} kuyruk kaydı üretir, dispatcher gönderim BAŞARILI
 * olduğunda `recordSent()`'i çağırır — böylece mesaj gitmeden rotasyon ilerlemez.
 *
 * (2026-11-03 düzeltme: "taşıma katmanı bu tez turunun kapsamında değil, telefon eşlemesi
 * yok" notu BAYATTI; gönderim kuyruk üzerinden canlı çalışıyor.)
 */
class TriggerMessageSelector
{
    private const RotationStrategy VARSAYILAN_STRATEJI = RotationStrategy::Sequential;

    /**
     * Rotasyonun SON VARYANTTA KALDIĞI (başa dönmediği) tetikleyiciler — 2026-12-27, kullanıcı
     * kararı.
     *
     * T1 burada çünkü üçüncü varyantı artık aynı sorunun başka bir ifadesi değil, bir TIRMANMA:
     * "niçin başlayamadın?" (bkz. {@see \App\Enum\WhatsAppTemplate::T1Secenek3}). Rotasyon başa
     * dönseydi, engel sorusunu sorduktan sonra dördüncü haftada yine "başlamak ister misin?"
     * sorulurdu — sistem unutmuş gibi okunur.
     *
     * Bu, "Daha sonra"ya her hafta basan öğrenci için GERÇEK bir senaryo: her basış küresel
     * sessizlik sayacını sıfırladığı için yayın kapanmaz ve dördüncü haftaya varılır.
     *
     * Öğrenci engel sorusunu CEVAPLARSA sorun kendiliğinden çözülür (`last_barrier_type`
     * yazılır, Zaman/Zorluk/Motivasyon dalı açılır); cevaplamazsa varyant 3'te kalır — doğru
     * davranış odur.
     */
    private const array YAPISKAN_SON_VARYANT = [EngagementTrigger::T1->value => true];

    public function __construct(
        private readonly SentMessageLogRepository $sentMessageLogRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function chooseVariant(
        int $ogrenciNo,
        EngagementTrigger $trigger,
        ?Phase $aktifFaz,
        ?EnrollmentMotivation $enrollmentMotivation,
        ?SocialComparisonOptin $socialComparisonOptin,
        ?RotationStrategy $strateji = null,
    ): TriggerMessageVariant {
        $adaylar = $this->adaylariBelirle($trigger, $aktifFaz, $enrollmentMotivation, $socialComparisonOptin);
        $sonVaryantNo = $this->sentMessageLogRepository->findLastVariantNo($ogrenciNo, $trigger);

        return $this->rotasyonSec($adaylar, $sonVaryantNo, $strateji ?? self::VARSAYILAN_STRATEJI, $trigger);
    }

    public function recordSent(int $ogrenciNo, EngagementTrigger $trigger, int $variantNo, \DateTimeImmutable $simdi): void
    {
        $this->entityManager->persist(new SentMessageLog($ogrenciNo, $trigger, $variantNo, $simdi));
        $this->entityManager->flush();
    }

    /**
     * @return TriggerMessageVariant[]
     */
    private function adaylariBelirle(
        EngagementTrigger $trigger,
        ?Phase $aktifFaz,
        ?EnrollmentMotivation $enrollmentMotivation,
        ?SocialComparisonOptin $socialComparisonOptin,
    ): array {
        if (EngagementTrigger::T1 === $trigger) {
            return TriggerMessageCatalog::t1Normal();
        }

        $sinavOncesiMi = $aktifFaz?->sinavOncesiMi() ?? false;

        $tumVaryantlar = match ($trigger) {
            EngagementTrigger::T2 => $sinavOncesiMi ? TriggerMessageCatalog::t2SinavOncesi() : TriggerMessageCatalog::t2Normal(),
            EngagementTrigger::T3 => $sinavOncesiMi ? TriggerMessageCatalog::t3SinavOncesi() : TriggerMessageCatalog::t3Normal(),
            EngagementTrigger::T4 => $sinavOncesiMi ? TriggerMessageCatalog::t4SinavOncesi() : TriggerMessageCatalog::t4Normal(),
            EngagementTrigger::T1 => TriggerMessageCatalog::t1Normal(),
        };

        if (EngagementTrigger::T4 !== $trigger || $sinavOncesiMi) {
            // T2/T3: her zaman tam set. T4 Sınav Öncesi: zaten tamamen nötr, filtre gereksiz.
            return $tumVaryantlar;
        }

        // T4 Normal faz: norm uygunluk kontrolü — social_comparison_optin = Evet → norm
        // içerikli varyant; aksi halde nötr varyant.
        //
        // 2026-11-10 (kullanıcı kararı): `enrollment_motivation ≠ "zorunlu"` kapısı KALDIRILDI.
        // Soru 8 artık ders beklentisi değil KAYIT MOTİVASYONU soruyor ve yeni dört seçeneğin
        // hiçbiri "zorunlu olduğu için" değil (bkz. {@see EnrollmentMotivation} docblock'u) — yani
        // kapının bakacağı değer kalmadı. Norm uygunluğu artık yalnızca öğrencinin AÇIK
        // beyanına dayanıyor; bu bir ÇIKARIMI açık izinle değiştirdiği için daha savunulabilir
        // (zorunlu-ders beyanından "norm istemez" sonucunu çıkarmak bir varsayımdı).
        //
        // `$enrollmentMotivation` parametresi BİLEREK korundu: motivasyon dalı mesajlarını besliyor
        // ({@see \App\Service\EngagementFlowMessages::motivasyonTakip()}) ve ileride norm
        // uygunluğuna yeniden girmesi gerekirse imza değişmesin.
        $normUygun = SocialComparisonOptin::Evet === $socialComparisonOptin;

        return array_values(array_filter(
            $tumVaryantlar,
            static fn (TriggerMessageVariant $v): bool => $v->normIcerikli === $normUygun,
        ));
    }

    /**
     * @param TriggerMessageVariant[] $adaylar
     */
    private function rotasyonSec(array $adaylar, ?int $sonVaryantNo, RotationStrategy $strateji, EngagementTrigger $trigger): TriggerMessageVariant
    {
        if ([] === $adaylar) {
            throw new \LogicException('Aday varyant kalmadı (T4 norm filtresi tüm seti elemiş olabilir).');
        }

        if (RotationStrategy::Random === $strateji) {
            $digerleri = array_values(array_filter($adaylar, static fn (TriggerMessageVariant $v): bool => $v->variantNo !== $sonVaryantNo));
            $havuz = [] !== $digerleri ? $digerleri : $adaylar;

            return $havuz[array_rand($havuz)];
        }

        // Sıralı: son gönderilenden sonraki, listede sırayla, sona gelince başa dön.
        if (null === $sonVaryantNo) {
            return $adaylar[0];
        }

        $mevcutIndex = null;
        foreach ($adaylar as $i => $varyant) {
            if ($varyant->variantNo === $sonVaryantNo) {
                $mevcutIndex = $i;
                break;
            }
        }

        $sonIndex = count($adaylar) - 1;

        // YAPIŞKAN SON VARYANT (2026-12-27): başa dönmek yerine son varyantta kalınır.
        // Gerekçe: {@see self::YAPISKAN_SON_VARYANT}.
        if ($mevcutIndex === $sonIndex && isset(self::YAPISKAN_SON_VARYANT[$trigger->value])) {
            return $adaylar[$sonIndex];
        }

        $sonrakiIndex = (null !== $mevcutIndex ? $mevcutIndex + 1 : 0) % count($adaylar);

        return $adaylar[$sonrakiIndex];
    }
}
