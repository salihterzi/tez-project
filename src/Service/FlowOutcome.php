<?php

namespace App\Service;

use App\Enum\DilimKaynagi;
use App\Enum\FlowStep;
use App\Enum\SessizlikKaynagi;
use App\Enum\WeeklyHoursKaynagi;
use App\Enum\WhatsAppTemplate;

/**
 * {@see EngagementFlowService}'in bir yanıt işleme metodunun sonucu: öğrenciye gönderilecek
 * bir sonraki mesaj, hangi Meta şablonuyla gönderilmesi gerektiği ({@see WhatsAppTemplate}) ve
 * senaryonun hangi adıma geçtiği (`null` = senaryo tamamlandı).
 */
final readonly class FlowOutcome
{
    /**
     * @param string[] $bodyParameters Meta şablonundaki {{1}}, {{2}}, ... yerine sırayla
     *                                 basılacak değerler — çoğu şablon tamamen statik
     *                                 onaylandığı için varsayılan olarak boş.
     * @param ?WeeklyHoursKaynagi $dozKaynagi       Bu dal dozu (`weekly_hours_available`)
     *                                 değiştirdiyse hangi bağlamda değiştirdiği
     * @param ?SessizlikKaynagi $sessizlikKaynagi   Bu dal `silence_until` yazdıysa hangi
     *                                 bağlamda yazdığı
     * @param ?DilimKaynagi $dilimKaynagi           Bu dal beyan edilen zaman dilimini
     *                                 (`preferred_study_time`) yazdıysa hangi bağlamda yazdığı
     *                                 (2026-12-30)
     *
     * SON ÜÇ ALAN NİYE BURADA (2026-12-26, jüri oturumu 01): değişimin GEÇMİŞE yazılması
     * `flush()`'tan SONRA olmak zorunda ("önce gönder, sonra kaydet" — gönderim başarısızsa
     * ORM mutasyonu geri alınır ve geçmişte olmamış bir değişim kalırdı). Flush'ı
     * {@see \App\Controller\WhatsAppWebhookController} yapıyor, ama bağlamı
     * ({@see EngagementFlowService}'in hangi dalı olduğunu) yalnızca akış servisi biliyor.
     * Bu iki alan o bilgiyi flush noktasına taşıyan kanaldır; {@see ProfilDegisiklikGecmisi}
     * oradan çağrılır.
     */
    public function __construct(
        public string $message,
        public ?FlowStep $nextStep,
        public WhatsAppTemplate $template,
        public array $bodyParameters = [],
        public ?WeeklyHoursKaynagi $dozKaynagi = null,
        public ?SessizlikKaynagi $sessizlikKaynagi = null,
        public ?DilimKaynagi $dilimKaynagi = null,
    ) {
    }
}
