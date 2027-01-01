<?php

namespace App\Controller;

use App\Conversation\ConversationPrompt;
use App\Entity\ConversationMessage;
use App\Entity\Ogrenci;
use App\Entity\StudentProfile;
use App\Enum\CikisOnayi;
use App\Enum\DilimKaynagi;
use App\Enum\FlowStep;
use App\Enum\MesajCikisiKaynagi;
use App\Enum\PreferredStudyTime;
use App\Enum\ScheduledMessageKind;
use App\Enum\SessizlikKaynagi;
use App\Enum\WeeklyHoursKaynagi;
use App\Enum\WeeklyHoursAvailable;
use App\Enum\WhatsAppTemplate;
use App\Enum\YanitTipi;
use App\Enum\ZamanGuncellemeDurumu;
use App\Repository\OgrenciRepository;
use App\Repository\SentMessageLogRepository;
use App\Repository\StudentProfileRepository;
use App\Service\ConversationManager;
use App\Service\EngagementFlowMessages;
use App\Service\EngagementFlowService;
use App\Service\MessageFrequencyPolicy;
use App\Service\MessageGeneratorService;
use App\Service\OturumMesajLoglayici;
use App\Service\ProfilDegisiklikGecmisi;
use App\Service\YanitTipiSiniflandirici;
use App\Service\PersonaResolver;
use App\Service\WebhookMesajTekrarKorumasi;
use App\Service\WebhookYanitRouter;
use App\Service\WhatsAppClient;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * WhatsApp Cloud API webhook uç noktası (Meta -> Symfony).
 *
 * SINIRLAMA (bilinçli): Tüm akış senkron çalışır. Meta, webhook'un birkaç saniye
 * içinde 200 dönmesini bekler; OpenAI çağrısı yavaşlarsa Meta timeout'a düşüp
 * isteği retry edebilir (idempotency bu yüzden {@see ConversationManager::hasProcessedMessage}
 * ile korunuyor). İleride mesaj işleme Symfony Messenger ile asenkron kuyruğa alınmalı;
 * webhook sadece payload'ı doğrulayıp hemen 200 dönmeli.
 *
 * `PILOT_KARAR_AGACI_AKTIF=1` (2026-10-04, kullanıcı kararı): bu bayrak açıkken gelen
 * her yanıt, aşağıdaki genel OpenAI sohbet akışı yerine karar ağacına
 * ({@see WebhookYanitRouter}) yönlendirilir — sıradaki takip mesajı artık GERÇEKTEN
 * gönderilir (2026-10-05, tüm takip şablonlarının Meta onayı tamamlandığı doğrulandıktan
 * sonra bağlandı; 2026-10-08'de şablon sisteminden tamamen çıkarıldı — bu mesajlar HER ZAMAN
 * öğrencinin kendi yanıtına karşılık, yani 24 saatlik pencere içinde gönderildiği için hiç
 * şablon gerekmiyordu, bkz. {@see self::handleKararAgaciYaniti()} ve proje notları), `StudentProfile`
 * mutasyonu gönderim BAŞARILI olduktan SONRA flush edilir. Bayrak
 * kapalıyken (varsayılan) bu sınıfın geri kalanı hiç değişmeden, eskisi gibi çalışır.
 */
#[Route('/webhook/whatsapp')]
class WhatsAppWebhookController extends AbstractController
{
    private const CLOSING_NOTE = "\n\nBugünlük bu kadar, iyi çalışmalar! 🌿";

    /** Bugünkü oturum tamamlanmışken öğrenci tekrar yazarsa gönderilen sabit (AI-dışı) mesaj. */
    private const SESSION_ENDED_MESSAGE = 'Bugünlük sohbetimizi tamamladık 🌿 Emeğin için teşekkürler, yarın tekrar görüşmek üzere. İyi çalışmalar!';

    /** Bugün için henüz komutla bir oturum açılmamışken öğrenci yazarsa gönderilen sabit mesaj. */
    private const NO_SESSION_TODAY_MESSAGE = 'Bugün için henüz bir görüşme oturumu başlatılmadı. Oturum açıldığında sana buradan ulaşacağız.';

    public function __construct(
        private readonly ConversationManager $conversations,
        private readonly MessageGeneratorService $messageGenerator,
        private readonly WhatsAppClient $whatsAppClient,
        private readonly OgrenciRepository $ogrenciRepository,
        private readonly StudentProfileRepository $studentProfileRepository,
        private readonly SentMessageLogRepository $sentMessageLogRepository,
        private readonly PersonaResolver $personaResolver,
        private readonly WebhookYanitRouter $kararAgaciRouter,
        private readonly WebhookMesajTekrarKorumasi $tekrarKorumasi,
        private readonly OturumMesajLoglayici $oturumMesajlari,
        private readonly ProfilDegisiklikGecmisi $profilDegisiklikGecmisi,
        private readonly YanitTipiSiniflandirici $yanitSiniflandirici,
        // "Şimdi" tek kaynaktan (2026-12-10) — dönem simülasyonu zamanı dışarıdan verebilsin
        // diye. Üretimde {@see \App\Service\Saat} gerçek zamanı döner, davranış değişmez.
        private readonly ClockInterface $saat,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'WHATSAPP_VERIFY_TOKEN')]
        private readonly string $verifyToken,
        #[Autowire(env: 'META_APP_SECRET')]
        private readonly string $appSecret,
        #[Autowire(env: 'bool:PILOT_KARAR_AGACI_AKTIF')]
        private readonly bool $kararAgaciAktif = false,
    ) {
    }

    /**
     * Meta webhook doğrulama isteği (bir kez, webhook kurulurken çağrılır).
     * hub.mode === 'subscribe' ve hub.verify_token bizim token ile eşleşiyorsa
     * hub.challenge değerini düz metin olarak 200 döneriz; aksi halde 403.
     */
    #[Route('', name: 'whatsapp_webhook_verify', methods: ['GET'])]
    public function verify(Request $request): Response
    {
        $mode = (string) $request->query->get('hub_mode', '');
        $token = (string) $request->query->get('hub_verify_token', '');
        $challenge = (string) $request->query->get('hub_challenge', '');

        if ('subscribe' === $mode && '' !== $this->verifyToken && hash_equals($this->verifyToken, $token)) {
            return new Response($challenge, Response::HTTP_OK, ['Content-Type' => 'text/plain']);
        }

        return new Response('Forbidden', Response::HTTP_FORBIDDEN);
    }

    /**
     * Gelen mesaj bildirimi. Meta her durumda hızlı bir 200 bekler; bu yüzden
     * beklenmeyen/işlenemeyen payload'larda da hata değil sessiz 200 döneriz.
     */
    #[Route('', name: 'whatsapp_webhook_receive', methods: ['POST'])]
    public function receive(Request $request): Response
    {
        $rawBody = $request->getContent();

        // İmza doğrulama. Prototipte prod DIŞINDA atlanır.
        // ÜRETİMDE (prod) BU KONTROL ZORUNLUDUR: doğrulanmamış istek işlenmemeli.
        if ('prod' === $this->getParameter('kernel.environment') && !$this->isValidSignature($request, $rawBody)) {
            $this->logger->warning('WhatsApp webhook: geçersiz imza, istek reddedildi.');

            return new JsonResponse(['status' => 'invalid_signature'], Response::HTTP_FORBIDDEN);
        }

        $payload = json_decode($rawBody, true);
        if (!\is_array($payload)) {
            return $this->ok();
        }

        $value = $payload['entry'][0]['changes'][0]['value'] ?? [];

        // `statuses` bildirimi: bizim gönderdiğimiz bir mesajın delivered/read durumu.
        // Aynı payload'da `messages` olmaz; burada işleyip devam ediyoruz.
        foreach ((array) ($value['statuses'] ?? []) as $statusEntry) {
            $this->handleStatusUpdate($statusEntry);
        }

        $message = $value['messages'][0] ?? null;

        // `messages` yoksa: bu yalnızca bir `statuses` bildirimiydi (yukarıda işlendi) ya da
        // alakasız bir olaydır. Mesaj değil -> hiçbir şey yapma, 200 dön.
        if (!\is_array($message)) {
            return $this->ok();
        }

        // TODO: metin/buton/interactive dışı tipler (image / audio / document / location ...)
        // ileride burada desteklenebilir. Şimdilik yok sayılıp 200 dönülür.
        $messageType = $message['type'] ?? null;
        if (!\in_array($messageType, ['text', 'button', 'interactive'], true)) {
            return $this->ok();
        }

        $from = (string) ($message['from'] ?? '');
        $whatsappMessageId = (string) ($message['id'] ?? '');
        // Template quick-reply buton tıklaması `type: "button"` olarak gelir (`button.text`).
        // Şablon-DIŞI (2026-10-08'den sonraki takip mesajları, bkz. {@see self::handleKararAgaciYaniti()})
        // interaktif buton tıklaması `type: "interactive"` + `interactive.button_reply.title`
        // olarak gelir — ikisi de aynı şekilde "kullanıcı metni" sayılır.
        $text = match ($messageType) {
            'button' => trim((string) ($message['button']['text'] ?? '')),
            'interactive' => trim((string) ($message['interactive']['button_reply']['title'] ?? '')),
            default => trim((string) ($message['text']['body'] ?? '')),
        };
        $rawTimestamp = $message['timestamp'] ?? null;
        $whatsappTimestamp = (null !== $rawTimestamp && is_numeric($rawTimestamp))
            ? (new \DateTimeImmutable())->setTimestamp((int) $rawTimestamp)
            : null;

        if ('' === $from || '' === $whatsappMessageId || '' === $text) {
            return $this->ok();
        }

        // Meta retry/çift teslimat koruması (2026-10-28): wamid'i ATOMİK olarak sahiplen.
        // Eski koruma `conversation_message`'a bakıyordu ama karar ağacı dalı o tabloya hiç
        // yazmıyor — koruma o akışta fiilen çalışmıyordu (bkz. WebhookMesajTekrarKorumasi).
        if (!$this->tekrarKorumasi->ilkKezMiIsleniyor($whatsappMessageId, $this->saat->now())) {
            $this->logger->info('WhatsApp webhook: mesaj zaten işlenmiş, atlanıyor.', ['wamid' => $whatsappMessageId]);

            return $this->ok();
        }

        if ($this->kararAgaciAktif) {
            $this->handleKararAgaciYaniti($from, $text, $whatsappMessageId, \in_array($messageType, ['button', 'interactive'], true));

            return $this->ok();
        }

        // Oturumlar burada AÇILMAZ — yalnızca komutla (OutboundController) açılır.
        // Webhook sadece bugüne ait mevcut oturumun durumuna göre davranır.
        $today = $this->conversations->findTodaysSession($from);

        if (null === $today) {
            // Önceki günden kalma, hiç kapanmamış bir oturum varsa temizle.
            $this->conversations->closeStaleActiveSession($from);
            $this->sendStaticReply($from, self::NO_SESSION_TODAY_MESSAGE);

            return $this->ok();
        }

        if (!$today->isActive()) {
            // Bugünkü oturum tamamlanmış: AI'a hiç gitmeden sabit kapanış mesajını gönder.
            $this->sendStaticReply($from, self::SESSION_ENDED_MESSAGE);

            return $this->ok();
        }

        $session = $today;
        $this->conversations->addMessage($session, ConversationMessage::ROLE_USER, $text, $whatsappMessageId, $whatsappTimestamp);

        $history = $this->conversations->buildAiHistory($session, ConversationPrompt::SYSTEM);

        try {
            $replyText = $this->messageGenerator->generateReply($history);
        } catch (\Throwable $e) {
            // Öğrenci mesajı kaydedildi ama yanıt üretilemedi. 200 dönüyoruz ki Meta
            // sonsuz retry yapmasın; öğrenci tekrar yazarsa geçmiş korunmuş olacak.
            $this->logger->error('WhatsApp webhook: OpenAI yanıt üretimi başarısız.', [
                'exception' => $e,
                'session' => $session->getId(),
            ]);

            return $this->ok();
        }

        if ('' === $replyText) {
            $this->logger->error('WhatsApp webhook: OpenAI boş yanıt döndü.', ['session' => $session->getId()]);

            return $this->ok();
        }

        if ($this->conversations->incrementTurnAndCheckComplete($session)) {
            $this->conversations->closeSession($session);
            $replyText .= self::CLOSING_NOTE;
        }

        // Önce gönder, sonra kaydet: hem gerçekte gönderilen NİHAİ metni (kapanış notu dahil)
        // DB'ye yazmış oluyoruz, hem de Send API'nin döndüğü wamid'i yakalayıp mesaja
        // işleyebiliyoruz (delivered/read `statuses` bildirimlerini buna eşlemek için).
        $wamid = null;
        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $replyText);
            $wamid = $waResponse['messages'][0]['id'] ?? null;
        } catch (\Throwable $e) {
            $this->logger->error('WhatsApp webhook: yanıt gönderilemedi.', [
                'exception' => $e,
                'session' => $session->getId(),
            ]);
        }

        $this->conversations->addMessage($session, ConversationMessage::ROLE_ASSISTANT, $replyText, $wamid);

        return $this->ok();
    }

    private function ok(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok'], Response::HTTP_OK);
    }

    /**
     * `PILOT_KARAR_AGACI_AKTIF=1` iken çalışan yol — bkz. sınıf docblock'u. Telefon
     * numarasından öğrenciyi bulur, {@see WebhookYanitRouter} ile `pending_flow_step`'e göre
     * doğru akışı tetikler ve sıradaki mesajı GERÇEKTEN WhatsApp şablonuyla gönderir (2026-10-05,
     * tüm takip şablonlarının Meta onayı tamamlandığı doğrulandıktan sonra bağlandı — T1-T4/M1
     * açılışının gönderim şablonuyla simetrik, bkz. [[real-send-wiring]]).
     *
     * "Önce gönder, sonra kaydet": {@see WebhookYanitRouter::yanitiIsle()} `$profil` üzerinde
     * mutasyonu (yeni `pending_flow_step` dahil) hemen in-memory uygular, ama bu metot `flush()`'u
     * yalnızca gerçek gönderim BAŞARILI olduktan sonra çağırır. Gönderim başarısız olursa hiç
     * flush edilmez — bu TEK profil için TEK istekte başka bir flush çağrısı yok, dolayısıyla
     * router'ın yaptığı tüm mutasyonlar (pending_flow_step dahil) otomatik olarak geri alınmış
     * olur; öğrenci aynı yanıtı (ya da Meta'nın retry'ını) tekrar gönderdiğinde akış baştan
     * (hâlâ eski adımdan) değerlendirilir.
     *
     * Takip şablonlarının çoğunda (zaman/zorluk/kapanış) body parametresi YOK — Meta'da
     * tamamen statik metin olarak onaylandılar. Tek istisna: motivasyon dalının takip şablonu
     * (`m1_motivasyon_takip_*`), öğrencinin kayıtlı hedefini GERÇEKTEN `{{1}}` parametresiyle
     * taşır (bkz. {@see FlowOutcome::$bodyParameters}, 2026-10-07 düzeltmesi — önceden bu
     * şablon da statikti, "belirttiğiniz hedef" ibaresi hiç değişmeden gidiyordu). Diğer
     * şablonlar için `FlowOutcome::$message` yalnızca LOG amaçlıdır, gerçekte gönderilen metin
     * Meta'daki onaylı şablonun kendi sabit body'sidir.
     */
    private function handleKararAgaciYaniti(string $from, string $text, string $whatsappMessageId, bool $butonBasisiMi): void
    {
        $ogrenci = $this->ogrenciRepository->findByTelefonNumarasi($from);
        if (null === $ogrenci) {
            $this->logger->info('Karar ağacı: telefon numarasından öğrenci bulunamadı.', ['from' => $from]);

            return;
        }

        $simdi = $this->saat->now();
        $this->markUnansweredRepliesIfAny($ogrenci->getOgrenciNo(), $simdi);

        $profil = $this->studentProfileRepository->find($ogrenci->getOgrenciNo());
        if (null === $profil) {
            $this->logger->info('Karar ağacı: öğrencinin student_profile satırı yok.', ['ogrenciNo' => $ogrenci->getOgrenciNo()]);

            return;
        }

        // Akışın sonunda ne olursa olsun (yanıt gitsin/gitmesin, sessiz kalınsın) öğrencinin
        // GERÇEKTEN bu metni yazdığı olgusu kayda geçsin (2026-10-30, kullanıcı kararı — bkz.
        // {@see OturumMesajLoglayici}'nin docblock'u).
        // Yanıt tipi, mesaj GELDİĞİ ANDA sınıflandırılır (2026-12-27) — açık akış adımı burada
        // hâlâ bilinen değer, router koştuktan SONRA değişmiş olabilir. Kullanılan dört testin
        // dördü de metnin SAF fonksiyonu olduğu için erken çağrılabiliyor; `isCikisMessage()`,
        // `gunSayisiTalebiMi()` ve `zamanDilimiTalebiMi()` aşağıda ikinci kez çağrılıyor, yan
        // etkileri yok.
        //
        // `gunSayisiTalebiMi()` ve `zamanDilimiTalebiMi()` burada ADIM KAPISI OLMADAN soruluyor:
        // kolon mesajın NE OLDUĞUNU kaydediyor, kabul edilip edilmediğini değil — reddedilen
        // deneme de ölçülmek isteniyor (bkz. YanitTipi::DozRakami, YanitTipi::DilimAdi).
        $yanitTipi = $this->yanitSiniflandirici->siniflandir(
            $text,
            $profil->getPendingFlowStep(),
            $this->isCikisMessage($text),
            null !== $this->gunSayisiTalebiMi($text),
            $butonBasisiMi,
            null !== $this->zamanDilimiTalebiMi($text),
        );

        $this->oturumMesajlari->gelenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $text, $whatsappMessageId, $simdi, $yanitTipi);

        // TANITIM (T0) BAĞLAMI (2026-11-26, kullanıcı kararı) — bu mesaj, T0 gönderildikten
        // sonra öğrenciden gelen İLK mesaj mı? Bağlam yalnızca burada okunabilir: işaretçi
        // hemen temizleniyor, çünkü "ilk mesaj" bir kez olur ve ikinci mesaj artık T0'a yanıt
        // sayılmaz. Değer yerel bir değişkene alınıp İKİ yerde kullanılıyor: aşağıdaki çıkış
        // dalında (kaynak `tanitim` mi `serbest` mi) ve oturum bildirim dalında (T0'a özgü
        // karşılık metni, bkz. {@see self::oturumBildirimiGonder()}).
        //
        // Temizleme HEMEN flush ediliyor: aşağıdaki dalların bir kısmı flush ETMEDEN return
        // ediyor (örn. mutlak sessizlik muhafızı) ve işaretçi diskte kalırsa öğrencinin ikinci
        // mesajı da T0 bağlamında sayılırdı — geri dönüşsüz çıkış gibi ağır bir sonuç için
        // kabul edilemez bir kayma.
        $tanitimBaglami = $profil->tanitimYanitiBekleniyorMu();
        if ($tanitimBaglami) {
            $profil->setTanitimYanitiBekleniyorAt(null);
            $this->studentProfileRepository->getEntityManager()->flush();
        }

        // 2026-10-18 (kullanıcı kararı): "Merhaba" ile yeniden etkinleştirme, günlük mesaj
        // sayacından TAMAMEN MUAF -- hem öğrencinin bu mesajı hem sistemin verdiği onay yanıtı
        // sayılmaz (Sınav Günü/72s hatırlatması gibi, kendi başına ayrı bir istisna kanalı).
        // Bu yüzden sayaç kontrolünden ÖNCE değerlendirilir -- aksi halde bu mesajın kendisi
        // sayaca girip (ya da sınırı aşıp günlük kapanışı tetikleyip) susturmayı kaldırma
        // işlevini bozardı.
        // 2026-11-26 (kullanıcı kararı): `cikistanDonusMumkunMu()` koşulu eklendi. TANITIM (T0)
        // bağlamında çıkmış öğrenci "Merhaba" yazsa da DÖNMEZ — ilk temasta, sistemi hiç
        // görmeden istemediğini söyledi; bu, akışın içinde "şimdilik dur" demekten farklı bir
        // karar (bkz. {@see \App\Enum\MesajCikisiKaynagi}). Koşul sağlanmazsa akış aşağıdaki
        // mutlak sessizlik muhafızına düşer ve öğrenciye hiçbir yanıt gitmez.
        //
        // Çıkışı OLMAYAN (yalnızca `silence_until`'ı olan, örn. "2 hafta sonra" demiş) öğrenci
        // etkilenmez: `cikistanDonusMumkunMu()` çıkış yoksa `false` döndüğü için koşul ayrıca
        // `!mesajCikisiIstendiMi()` ile birleştirildi.
        if (null === $profil->getPendingFlowStep() && $this->isReactivationMessage($text)
            && null !== $profil->getSilenceUntil() && $profil->getSilenceUntil() > $simdi
            && (!$profil->mesajCikisiIstendiMi() || $profil->cikistanDonusMumkunMu())) {
            $this->susturulmusOgrenciyiYenidenEtkinlestir($profil, $ogrenci, $from);

            return;
        }

        // MUTLAK SESSİZLİK (2026-11-26, kullanıcı kararı) — öğrenci açıkça "mesaj göndermeyin"
        // demişse bu noktadan sonraki HİÇBİR dal çalışmaz: "akış tamamlandı" bilgilendirmesi,
        // seçenek hatırlatması, günlük sınır duyurusu, karar ağacı yanıtı... hiçbiri. Öğrenci
        // ayrılmak istediğini söyledi; ona "şunu da yazabilirsin" demek istediğinin tersi.
        //
        // Sırası ZORUNLU olarak "Merhaba" dalından SONRA: o dal mutlak sessizliğin TEK
        // istisnası ve çıkış onay metninde verilen sözün ({@see EngagementFlowMessages::cikisKapanis()})
        // karşılığı. Önce gelse öğrenci bir daha asla dönemezdi.
        //
        // Günlük sayaç BİLEREK artırılmıyor: o sayacın işi diyalog uzunluğunu sınırlamak,
        // burada diyalog yok. Öğrencinin yazdığı olgusu yukarıdaki `gelenKaydet()` ile zaten
        // kayda geçti.
        if ($profil->mesajCikisiIstendiMi()) {
            $this->logger->info('Karar ağacı: öğrenci mesaj çıkışı istemişti — mutlak sessizlik, yanıt gönderilmedi.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'mesajCikisiAt' => $profil->getMesajCikisiAt()?->format('Y-m-d H:i:s'),
                'metin' => $text,
            ]);

            return;
        }

        // ÇIKIŞ ONAYI BEKLENİYOR (2026-11-26, kullanıcı kararı) — öğrenci ifadeyi yazdı,
        // "emin misiniz?" soruldu, şimdi yanıtı geldi. Çıkış ANCAK burada uygulanıyor.
        //
        // Sırası ZORUNLU: mutlak sessizlik muhafızından SONRA (çıkış henüz uygulanmadığı için
        // o muhafaza zaten devreye girmez) ama çıkış ifadesi dallarından ve router'dan ÖNCE —
        // öğrencinin bu mesajı bekleyen bir soruya yanıt, akışa ait bir girdi değil.
        //
        // TANINMAYAN YANIT = İPTAL: öğrenci "Evet, durdur"/"Hayır, devam" dışında bir şey
        // yazdıysa onay düşer ve mesaj NORMAL yoluna devam eder (return YOK). Gerekçe: bekleyen
        // onayı süresiz tutmak, haftalar sonra başka bir bağlamda yazılmış bir "Evet"i çıkış
        // onayı saymak riskini doğururdu. Onaylanmamış bir çıkış, uygulanmamış çıkıştır.
        if ($profil->cikisOnayiBekleniyorMu()) {
            $yanit = CikisOnayi::fromButonMetni($text);

            if (CikisOnayi::Evet === $yanit) {
                $this->mesajCikisiniKaydet($profil, $ogrenci, $from, $simdi, $profil->getMesajCikisiKaynagi() ?? MesajCikisiKaynagi::Serbest);

                return;
            }

            if (CikisOnayi::Hayir === $yanit) {
                $this->cikisOnayiniIptalEt($profil, $ogrenci, $from, $simdi, true);

                return;
            }

            $this->cikisOnayiniIptalEt($profil, $ogrenci, $from, $simdi, false);
        }

        // AÇIK ÇIKIŞ TALEBİ — KOŞULSUZ (2026-11-26, kullanıcı kararı).
        //
        // {@see self::CIKIS_IFADESI} hiçbir butonun metni DEĞİL, bu yüzden bağlamdan bağımsız
        // olarak denetlenebiliyor: öğrenci akışın ortasında da olsa, boşta da olsa bu ifadeyi
        // yazdıysa niyeti tek. Muhafaza GEREKMEZ, yan yol GEREKMEZ — ifadenin ayrık olması
        // çakışma kavramını ortadan kaldırıyor.
        //
        // Kaynak, tanıtım bağlamı işaretçisinden geliyor: akış açıkken bu işaretçi zaten
        // temizlenmiş olur (dispatcher temizliyor), yani `serbest` çıkar ve öğrenci "Merhaba"
        // ile dönebilir. Yalnızca T0'dan sonraki İLK mesajda `tanitim` olur.
        if ($this->isCikisMessage($text)) {
            $this->cikisOnayiIste(
                $profil,
                $ogrenci,
                $from,
                $simdi,
                $tanitimBaglami ? MesajCikisiKaynagi::Tanitim : MesajCikisiKaynagi::Serbest,
            );

            return;
        }

        // BAYAT ÇIKIŞ NİYETİ (2026-12-27, `sessizlik-tasarimi-taslak.md` §3.2): öğrenci geçmiş
        // bir mesajın durdurma butonuna bastı. Basış EYLEMİ ÇALIŞTIRMAZ (akış otoritedir) ama
        // karşılıksız da kalmaz — yol gösterilir.
        //
        // ÇIKIŞ İFADESİNİN HEMEN ARDINDA ve GÜNLÜK SINIRIN ÜSTÜNDE: bu bir rıza meselesi, bir
        // sohbet alışverişi değil. Günlük sınıra takılıp sessiz kalması, S1'in bulduğu "sessizce
        // başarısız olan çıkış" arızasını tekrarlardı. Aynı sebeple OTURUM SINIRI DA YOK.
        if (YanitTipi::BayatCikisNiyeti === $yanitTipi) {
            $this->bayatCikisNiyetiniBildir($profil, $ogrenci, $from, $text, $simdi);

            return;
        }

        // 2026-10-19 (kullanıcı kararı): haftalık gün sayısını ("Günlük kontrol" kanalının
        // hatırlatma sıklığı, bkz. ScheduledMessageKind::GunlukKontrol) öğrenci istediği an
        // SERBESTÇE güncelleyebilsin -- özel bir anahtar kelime/komut DEĞİL, bu mesajların
        // metninde zaten anlatılan "1/2/3 yazman yeterli" bilgisine karşılık. "Merhaba" ile
        // AYNI desen: sadece bekleyen bir akış yokken tanınır (aksi halde mevcut bir flow'un
        // beklediği serbest metin yanıtıyla çakışabilirdi), ve AYNI şekilde günlük mesaj
        // sayacından MUAF -- bu da bir sohbet alışverişi değil, basit bir tercih güncellemesi.
        //
        // 2026-10-30 (kullanıcı kararı): bu hak OTURUMDA BİR KEZ. İkinci sayı ayarı
        // DEĞİŞTİRMEZ ve onay üretmez; aşağıdaki bildirim dalına düşer ve orada kendi metnini
        // bulur (EngagementFlowMessages::sayiHakkiKullanildi). Gerekçe: onay mesajı sayaçtan
        // muaf olduğu için hiçbir üst sınırı yoktu, öğrenci `3 → 5 → 2 → 7` yazarak sınırsız
        // giden mesaj üretebiliyordu -- 28 Ekim'de günlük sınır duyurusunda bulunan arızanın
        // aynısı (bkz. StudentProfile::$oturumdaSayiYazildi).
        $gunSayisiTalebi = null === $profil->getPendingFlowStep() ? $this->gunSayisiTalebiMi($text) : null;
        if (null !== $gunSayisiTalebi && !$profil->oturumdaSayiYazildiMi()) {
            $this->gunSayisiniGuncelle($profil, $ogrenci, $from, $gunSayisiTalebi);

            return;
        }

        // SAAT SELF-SERVİSİ (2026-12-30, İP-H) — doz dalının birebir eşi: öğrenci tek başına
        // bir dilim adı yazarak gönderim saatini kendisi ayarlar. Yetenek her Günlük Kontrol
        // mesajında ilan ediliyor (bkz. EngagementFlowMessages::gunlukHatirlatmaDuz()).
        //
        // NİÇİN EZME YERİNE SELF-SERVİS: gözlem beyanı sessizce ezen mekanizma kaldırıldı
        // (bkz. {@see \App\Service\MessageTimePriorityResolver}'ın docblock'u) — yerine
        // öğrenciye kontrol verildi. Bu dal o kararın uygulama tarafı.
        //
        // AYNI üç kapı: (1) açık akış yokken — M1'in `ZamanGunSaatiBekleniyor` adımı TAM OLARAK
        // bir dilim adı bekliyor, kapı olmazsa akışın yanıtı self-servise kaçardı; (2) oturumda
        // bir kez; (3) günlük sayaçtan MUAF — bu bir sohbet alışverişi değil, tercih güncellemesi.
        //
        // DOZDAN FARKLI TEK KAPI — `!$butonBasisiMi`: dilim adları aynı zamanda M1 saat
        // sorusunun BUTON metinleridir (Sabah/Öğle/Akşam). Geçmiş bir mesajın butonuna BASAN
        // öğrenci bir şey yazmıyor, eski bir mesaja dokunuyor; o aşağıdaki bayat basış dalına
        // aittir ve kendi açıklamasını orada bulur. Doz rakamları hiçbir butonun metni
        // olmadığı için orada bu ayrım gerekmiyordu.
        $zamanDilimiTalebi = null === $profil->getPendingFlowStep() && !$butonBasisiMi
            ? $this->zamanDilimiTalebiMi($text)
            : null;
        if (null !== $zamanDilimiTalebi && !$profil->oturumdaDilimYazildiMi()) {
            $this->zamanDiliminiGuncelle($profil, $ogrenci, $from, $zamanDilimiTalebi, $simdi);

            return;
        }

        // "KALSIN" — sapma sorusunun RET yanıtı (2026-12-31, İP-E).
        //
        // Dilim dalının hemen ARDINDA, çünkü ikisi aynı soruya iki cevap: dilim adı "evet",
        // "kalsın" "hayır". Yanıt vermemek de geçerli bir cevap ve o zaten hiçbir dala düşmez.
        //
        // YALNIZCA SORU AÇIKKEN TANINIR (`Soruldu`): bağlamsız bir "kalsın" mesajı hiçbir şey
        // yapmamalı, yoksa kelime genel bir anahtar kelimeye dönüşür ve öğrenci neyi
        // onayladığını bilmeden durum değiştirir.
        //
        // AYNI KAPILAR: tam metin eşleşmesi · açık akış yokken · buton basışı değil. Oturum
        // hakkı TÜKETMEZ — bu bir tercih DEĞİŞİKLİĞİ değil, bir sorunun yanıtı; ve zaten
        // dönem başına en fazla iki kez sorulabiliyor (tavan).
        if (ZamanGuncellemeDurumu::Soruldu === $profil->getZamanGuncellemeDurumu()
            && null === $profil->getPendingFlowStep()
            && !$butonBasisiMi
            && self::KALSIN_IFADESI === $this->normalizeEslesmeMetni($text)) {
            $this->sapmaOnerisiniReddet($profil, $ogrenci, $from, $simdi);

            return;
        }

        // 2026-10-18 (kullanıcı kararı, aynı gün genişletildi): öğrenci başına GÜNLÜK mesaj
        // sınırı -- öğrenciden GERÇEKTEN bir mesaj geldiği an (yanıt gönderilsin/gönderilmesin,
        // tanınsın/tanınmasın) sayılır; bu, Sınav Günü/72s hatırlatması/"Merhaba" yeniden
        // etkinleştirme (yukarıda, ayrıca MUAF) İSTİSNA tutularak proaktif M1/T1-T4
        // gönderimiyle (bkz. DispatchScheduledMessagesCommand) AYNI sayaca ekleniyor (bkz.
        // StudentProfile::$dailyMessageCount'un docblock'u). Gelen mesaj kendisi gerçek bir
        // OLAY olduğu için (markUnansweredRepliesIfAny ile AYNI mantık) gönderimin başarılı
        // olup olmamasından bağımsız hemen flush edilir.
        $profil->gunlukMesajiKaydet($simdi);
        $this->studentProfileRepository->getEntityManager()->flush();

        if ($profil->gunlukMesajSayisi($simdi) > self::GUNLUK_MESAJ_LIMITI) {
            // 2026-10-30 (kullanıcı kararı): akış KAPALIYSA bu bildirim hiç gönderilmez.
            // İki nedenle: (1) kapatacak bir akış yok, (2) bu noktada öğrencinin mesajlarına
            // zaten karşılık vermiyoruz (bildirim hakkı aşağıda oturumda bir kez harcandı,
            // sonrası sessizlik) -- "mesajlaşma sınırına ulaştık" demek gerçek değil ve
            // "oturumda bir kez, sonra sessiz" sözünü bozuyor. Bu mesajın işi AKTİF bir
            // konuşmayı nazikçe bitirmek.
            if (null === $profil->getPendingFlowStep()) {
                $this->logger->info('Karar ağacı: oturum sınırı aşıldı ama bekleyen akış yok — sessiz kalındı.', [
                    'ogrenciNo' => $ogrenci->getOgrenciNo(),
                    'bugunGonderilen' => $profil->gunlukMesajSayisi($simdi),
                    'metin' => $text,
                ]);

                return;
            }

            // Oturumda YALNIZCA BİR KEZ (2026-10-28, kullanıcı kararı). Önceden sınır
            // aşıldıktan sonra gelen her mesajda tekrar gönderiliyordu; mesajlaşmayı kesmesi
            // gereken mekanizma sınırsız mesaj üretiyordu.
            if ($profil->gunlukSinirBildirildiMi($simdi)) {
                $this->logger->info('Karar ağacı: günlük sınır aşıldı, bildirim bugün için zaten gönderilmiş — atlandı.', [
                    'ogrenciNo' => $ogrenci->getOgrenciNo(),
                    'bugunGonderilen' => $profil->gunlukMesajSayisi($simdi),
                ]);

                return;
            }

            $this->gunlukMesajSiniriniBildir($profil, $ogrenci, $from, $simdi);

            return;
        }

        // BAYAT BUTON (2026-12-27): durdurma niyeti taşımayan, bilinen ama bu adıma ait olmayan
        // bir butona basılmış. Akış açık/kapalı ayrımına göre metin seçilir; OTURUMDA BİR KEZ
        // (boştayken butonlara dokunup duran öğrenciye her dokunuşta cevap vermek yük yaratır).
        // Çıkış niyetinden AYRI bayrak kullanılır — bkz. StudentProfile::$bayatBasisBildirildi.
        if (YanitTipi::BayatButon === $yanitTipi) {
            $this->bayatBasisiBildir($profil, $ogrenci, $from, $text, $simdi);

            return;
        }

        if (null === $profil->getPendingFlowStep()) {
            // Her akış kapanışında / oturumda YALNIZCA BİR KEZ (2026-10-28, kullanıcı kararı).
            // Bayrak, yeni bir oturum başladığında StudentProfile::oturumuBaslat() içinde
            // sıfırlanır. 2026-10-30 (kullanıcı kararı): bu TEK hak artık dört metni birlikte
            // yönetiyor (bkz. oturumBildirimiGonder()) — hangisi önce çıkarsa diğerleri de o
            // oturumda bir daha çıkmaz; öğrenci serbest metnine zaten bir kez karşılık almış
            // olur, ikinci bir "şunu yapabilirsin" mesajı gürültü olurdu.
            //
            // TANITIM (T0) BAĞLAMI BU HAKKIN DIŞINDA (2026-12-08, kullanıcı kararı): T0 bir
            // oturum AÇMIYOR ({@see \App\Command\SendTanitimCommand} `oturumuBaslat()`
            // çağırmaz, çünkü ScheduledMessage kuyruğundan geçmiyor), dolayısıyla bu bayrak
            // haftalar önceki bir oturumdan kalma `true` olabilir ve öğrencinin İLK TEMASA
            // verdiği yanıt sessizce karşılıksız kalırdı — tam da 28 Ekim'de "sistem bozuk
            // görünüyor" diye kapatılan deliğin aynısı, en kritik anda.
            //
            // SINIRSIZ MESAJ RİSKİ YOK: bağlam kendi başına tek seferlik. İşaretçi bu isteğin
            // en başında temizlenip HEMEN flush edildi (bkz. yukarıdaki `$tanitimBaglami`),
            // yani bu muafiyet T0 gönderimi başına en fazla bir kez devreye girer. Bayrak
            // aşağıda yine yazılır: öğrencinin İKİNCİ mesajı normal "oturumda bir kez"
            // kuralına tabi ve sessiz kalınır.
            if (!$tanitimBaglami && $profil->akisTamamlandiBildirildiMi()) {
                $this->logger->info('Karar ağacı: bekleyen akış yok, bildirim bu oturumda zaten gönderilmiş — atlandı.', [
                    'ogrenciNo' => $ogrenci->getOgrenciNo(),
                    'metin' => $text,
                ]);

                return;
            }

            $this->oturumBildirimiGonder($profil, $ogrenci, $from, $text, null !== $gunSayisiTalebi, $tanitimBaglami);

            return;
        }

        $persona = $this->personaResolver->resolve($ogrenci);
        $oncekiAdim = $profil->getPendingFlowStep();
        // Geçmiş kaydı için flush ÖNCESİ anlık görüntü (2026-12-26, jüri oturumu 01): router
        // mutasyonu hemen in-memory uyguluyor, bu yüzden eski değer çağrıdan ÖNCE alınmalı.
        // Yazma ise flush'tan SONRA — bkz. ProfilDegisiklikGecmisi docblock'u.
        $oncekiDoz = $profil->getWeeklyHoursAvailable();
        $oncekiSessizlik = $profil->getSilenceUntil();
        $oncekiDilim = $profil->getPreferredStudyTime();

        // ÇAKIŞMA İZLEME (2026-12-30, İP-H) — ölçülüyor, düzeltilmiyor.
        //
        // `ZorlukNotBekleniyor`, router'ın SERBEST METİN yutan TEK adımı: gelen her metin
        // zorluk notu olarak kaydedilir. Günlük Kontrol mesajı ise artık "hangi vakti tercih
        // ettiğini yazman yeterli" diyor. İkisi örtüşürse (not adımı açık + bugün gözlem günü +
        // o gün tetikleyici mesajı yok) öğrencinin yazdığı "Akşam" SAAT DEĞİŞTİRMEZ, zorluk
        // notu olur — öğrenci saatini değiştirdiğini sanır, değiştirmemiştir.
        //
        // NİÇİN DÜZELTİLMİYOR: "not adımında dilim adı gelirse self-servise yönlendir" kuralı,
        // veri yokken eklenen bir özel durum olurdu ve zamanla çürür. Önce SIKLIĞI ölçülüyor;
        // pilotta bu log hiç düşmezse kural hiç yazılmaz. ("Akşam" zaten anlamlı bir zorluk
        // notu değil, yani yönlendirme güvenli — ama gerekli olduğu gösterilmeden eklenmiyor.)
        if (FlowStep::ZorlukNotBekleniyor === $oncekiAdim && null !== $this->zamanDilimiTalebiMi($text)) {
            $this->logger->warning('Karar ağacı: zorluk notu TAM OLARAK bir dilim adı — öğrenci saatini değiştirdiğini sanmış olabilir.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'metin' => $text,
                'oturumId' => $profil->getOturumId(),
            ]);
        }

        $sonuc = $this->kararAgaciRouter->yanitiIsle($profil, $text, $persona, $simdi);

        if (null === $sonuc) {
            // 2026-10-28 (kullanıcı kararı): tanınmayan metne OTURUMDA BİR KEZ "seçeneklerden
            // birini seçin" hatırlatması gider; öğrenci devam ederse sessiz kalınır. Akış
            // KAPANMAZ — öğrenci bu uyarıdan sonra da butona basıp devam edebilir.
            $this->secenekHatirlatmasiniGonder($profil, $ogrenci, $from, $text, $oncekiAdim, $simdi);

            return;
        }

        // 2026-10-08 (kullanıcı kararı): bu takip mesajları HER ZAMAN öğrencinin kendi
        // yanıtına karşılık gönderiliyor — yani her zaman WhatsApp'ın 24 saatlik "customer
        // service window"ı içindeyiz. Bu pencerede şablon GEREKMEZ; serbest metin/interaktif
        // buton mesajı onaysız ve anında gönderilebilir. Bu yüzden artık `templateSender`
        // DEĞİL, `whatsAppClient` kullanılıyor — `$sonuc->template`/`metaAdiPersonaIcin()`
        // sadece LOGLAMA için (hangi mantıksal noktaya karşılık geldiğini izlemek) kalıyor,
        // gerçek gönderime karışmıyor. Bkz. proje notları: 254 Meta şablonundan 108'i bu
        // yüzden hiç şablon olmak zorunda değildi.
        $sablonAdi = $sonuc->template->metaAdiPersonaIcin($persona);
        $butonlar = $sonuc->template->butonlar();

        try {
            $waResponse = [] !== $butonlar
                ? $this->whatsAppClient->sendInteractiveButtonsMessage($from, $sonuc->message, $butonlar)
                : $this->whatsAppClient->sendTextMessage($from, $sonuc->message);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: takip mesajı gönderimi başarısız (istisna) — mutasyon flush edilmedi.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'oncekiAdim' => $oncekiAdim->value,
                'mantiksalNokta' => $sablonAdi,
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: takip mesajı gönderimi başarısız (beklenmeyen WhatsApp yanıtı) — mutasyon flush edilmedi.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'oncekiAdim' => $oncekiAdim->value,
                'mantiksalNokta' => $sablonAdi,
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        // 2026-10-18 (kullanıcı kararı): `recordMessageSent()` (HAFTALIK, proaktif) BİLEREK
        // çağrılmıyor -- haftalık sıklık sınırı (`MessageFrequencyPolicy`) kasıtlı olarak
        // yalnızca PROAKTİF ("kişiselleştirilmiş mesaj", bkz. o sınıfın docblock'u) gönderimleri
        // kapsıyor; bu metot ise öğrencinin KENDİ başlattığı bir diyaloğun (zaten bekleyen bir
        // akışın) REAKTİF devamını gönderiyor. Eskiden burada da çağrılıyordu -- sonucu, M1
        // gibi çok adımlı bir akışı tamamlayan (iyi bir sonuç!) bir öğrencinin, sadece bu
        // yüzden aynı hafta yeni bir tetikleyiciden mahrum kalmasıydı (ters teşvik). GÜNLÜK
        // toplam sayaç (`gunlukMesajiKaydet`) zaten bu metodun başında (gelen mesaj için)
        // artırıldı -- burada bu giden yanıt için TEKRAR artırılır (gelen+giden ayrı ayrı sayılır).
        $profil->gunlukMesajiKaydet($simdi);
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $sonuc->message, $wamid, $simdi);

        // Doz/sessizlik değişimi geçmişe YALNIZCA burada, flush ve gönderim başarılı olduktan
        // sonra yazılır. Dal bağlamını FlowOutcome taşıyor; dal bu alanı doldurmadıysa (ör.
        // zorluk/motivasyon dalları) zaten değişim de yoktur ve kaynak null olduğu için
        // yazılmaz.
        if (null !== $sonuc->dozKaynagi) {
            $this->profilDegisiklikGecmisi->dozKaydet(
                $ogrenci->getOgrenciNo(),
                $oncekiDoz,
                $profil->getWeeklyHoursAvailable(),
                $sonuc->dozKaynagi,
                $simdi,
            );
        }

        if (null !== $sonuc->dilimKaynagi) {
            $this->profilDegisiklikGecmisi->dilimKaydet(
                $ogrenci->getOgrenciNo(),
                $oncekiDilim,
                $profil->getPreferredStudyTime(),
                $sonuc->dilimKaynagi,
                $simdi,
            );
        }

        if (null !== $sonuc->sessizlikKaynagi) {
            $this->profilDegisiklikGecmisi->sessizlikKaydet(
                $ogrenci->getOgrenciNo(),
                $oncekiSessizlik,
                $profil->getSilenceUntil(),
                $sonuc->sessizlikKaynagi,
                $simdi,
            );
        }

        $this->logger->info('Karar ağacı: yanıt yönlendirildi ve takip mesajı gerçekten gönderildi (şablonsuz, session mesajı).', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'persona' => $persona->value,
            'oncekiAdim' => $oncekiAdim->value,
            'yeniAdim' => $sonuc->nextStep?->value,
            'siradakiMesaj' => $sonuc->message,
            'mantiksalNokta' => $sablonAdi,
            'wamid' => $wamid,
        ]);
    }

    /** Susturulmuş bir öğrencinin mesajları kendi isteğiyle yeniden başlatmak için yazması gereken kelime. */
    private const string YENIDEN_ETKINLESTIRME_KELIMESI = 'merhaba';

    /**
     * Öğrencinin mesajları tamamen durdurmak için yazması gereken ifade (2026-11-26,
     * kullanıcı kararı — "mesaj göndermeyin"den buna çevrildi).
     *
     * NİYE DEĞİŞTİ: eski ifade AYNI ZAMANDA iki akışın buton metniydi
     * (`ZamanDonusSorusu`, `Hatirlatma72Saat`). Aynı dizginin bağlama göre iki farklı anlam
     * taşıması, çıkış dalının `pending_flow_step === null` ile korunmasını ve akış içinde
     * ayrı bir yan yol açılmasını gerektiriyordu. Bu ifade HİÇBİR butonun metni olmadığı için
     * çakışma kavramı ortadan kalkıyor: koşulsuz, en başta denetlenebiliyor.
     */
    private const string CIKIS_IFADESI = 'mesaj göndermeyi durdur';

    /**
     * Sapma sorusunun RET yanıtı (2026-12-31, İP-E). `normalizeEslesmeMetni()` üzerinden
     * karşılaştırılır — Türkçe `İ`/`I` tuzağı ve noktalama orada ele alınıyor.
     *
     * Tek kelime seçildi çünkü doz (`3`) ve dilim (`Akşam`) desenleriyle simetrik: öğrenciden
     * cümle değil, tek bir şey yazması bekleniyor.
     */
    private const string KALSIN_IFADESI = 'kalsın';

    /**
     * Öğrenci başına, bir günde o öğrenciyle karşılıklı gönderilecek/alınacak en fazla TOPLAM
     * mesaj sayısı (gelen+giden, proaktif+reaktif — bkz. {@see \App\Entity\StudentProfile::$dailyMessageCount}'un
     * docblock'u; 2026-10-18, kullanıcı kararı, aynı gün genişletildi).
     */
    /** @deprecated Sabit {@see MessageFrequencyPolicy::GUNLUK_UST_SINIR}'a taşındı (2026-10-28) —
     *              dispatcher ile aynı kaynağı kullanmak için. Bu takma ad geriye dönük okunabilirlik içindir. */
    private const int GUNLUK_MESAJ_LIMITI = MessageFrequencyPolicy::GUNLUK_UST_SINIR;

    /**
     * Gelen metin (baştaki/sondaki boşluk ve yaygın noktalama işaretleri atılıp küçük harfe
     * çevrilerek) tam olarak {@see self::YENIDEN_ETKINLESTIRME_KELIMESI}'ye eşitse true döner.
     * Gerçek bir buton tıklaması değil, öğrencinin serbestçe yazdığı bir metin olduğu için
     * (enum'lardaki `fromButonMetni()` metotlarının aksine) kasıtlı olarak esnek eşleşiyor.
     */
    private function isReactivationMessage(string $text): bool
    {
        return self::YENIDEN_ETKINLESTIRME_KELIMESI === $this->normalizeEslesmeMetni($text);
    }

    /**
     * Serbest metin anahtar kelimelerini ({@see self::YENIDEN_ETKINLESTIRME_KELIMESI},
     * {@see self::CIKIS_IFADESI}) karşılaştırmaya hazırlar: baştaki/sondaki boşluk ve yaygın
     * noktalama atılır, Türkçe büyük "İ"/"I" tekilleştirilir, sonra küçük harfe çevrilir.
     *
     * TÜRKÇE "İ" TUZAĞI (2026-11-26, duman testi çalıştırılarak bulundu — `php -l` ve
     * `lint:container` bunu YAKALAMAZ): `mb_strtolower('İ')` tek bir `i` DEĞİL, `i` + U+0307
     * (birleşen nokta) üretir. Bu yüzden büyük harfle yazılmış "MESAJ GÖNDERMEYİN" normalize
     * edilince "mesaj göndermeyi̇n" oluyor ve sabitle EŞİT ÇIKMIYOR — öğrencinin açık çıkış
     * talebi sessizce yok sayılırdı. (CLAUDE.md'deki "Python'ın upper() Türkçe i → İ yapmaz"
     * notunun aynadaki hali.)
     *
     * `I` de `i`'ye eşlenir: İngilizce klavyeden büyük harfle yazan öğrenci onu üretir ve
     * niyeti yine `i`'dir. Bu, Türkçe'nin kendi kuralına (`I → ı`) aykırı; burada kasıtlı,
     * çünkü karşılaştırma TEK bir sabit ifadeyle yapılıyor, yani gevşetmenin başka bir
     * kelimeye bulaşma riski yok. Genel amaçlı bir küçültme fonksiyonu olarak KULLANILMAMALI.
     *
     * `merhaba` için sonuç değişmez (hedefte ne `i` ne `I` var) — testle doğrulandı.
     */
    private function normalizeEslesmeMetni(string $text): string
    {
        return mb_strtolower(str_replace(['İ', 'I'], ['i', 'i'], trim($text, " \t\n\r\0\x0B!.?")));
    }

    /**
     * Gelen metin, {@see self::normalizeEslesmeMetni()}'den sonra {@see self::CIKIS_IFADESI}'ne
     * eşitse true (2026-11-26). Türkçe "İ" tuzağı o yardımcıda açıklanıyor.
     *
     * YALNIZCA ÖĞRENCİNİN YAZDIĞI METİN: 2026-12-08'den beri hiçbir butonun metni bu ifade
     * değil (`tanitim_t0_v3` ile T0'ın çıkış butonu kaldırıldı, tek buton `Tamam`). Çakışma
     * kavramı bu yüzden yok ve dal koşulsuz denetlenebiliyor. Enum'lardaki `fromButonMetni()`
     * metotlarının aksine (onlar birebir, harfe duyarlı eşleşir) kasıtlı olarak esnek; testle
     * doğrulanan kabul edilen biçimler: "mesaj göndermeyi durdur", "Mesaj Göndermeyi Durdur",
     * "mesaj göndermeyi durdur.", "  mesaj göndermeyi durdur!  ", "MESAJ GÖNDERMEYİ DURDUR".
     *
     * TAM eşleşme aranır, "içeriyor mu" DEĞİL: "mesaj göndermeyi durdur lütfen" ve
     * "göndermeyi durdur" çıkış SAYILMAZ (testle doğrulandı). Eş anlamlılar
     * ("mesaj istemiyorum", "beni listeden çıkar") BİLEREK kapsanmadı: yanlış pozitif riski
     * taşırlar ve karşılığı, geri alınması öğrencinin ikinci bir eylemine bağlı olan mutlak
     * sessizlik. Dar ve öngörülebilir tutuldu.
     */
    private function isCikisMessage(string $text): bool
    {
        return self::CIKIS_IFADESI === $this->normalizeEslesmeMetni($text);
    }

    /**
     * Gelen metin tam olarak "1"/"2"/"3" ise karşılık gelen {@see WeeklyHoursAvailable}'ı
     * döner, aksi halde `null`. Anket artık 1-6 + "Her gün" (7) sunduğu için (2026-10-19,
     * kullanıcı kararı -- eski "4 günden fazla" kaldırıldı) tüm aralık 1-7 kabul ediliyor;
     * "7" doğrudan {@see WeeklyHoursAvailable::HerGun}'a eşlenir.
     */
    private function gunSayisiTalebiMi(string $text): ?WeeklyHoursAvailable
    {
        return match (trim($text, " \t\n\r\0\x0B!.?")) {
            '1' => WeeklyHoursAvailable::BirGun,
            '2' => WeeklyHoursAvailable::IkiGun,
            '3' => WeeklyHoursAvailable::UcGun,
            '4' => WeeklyHoursAvailable::DortGun,
            '5' => WeeklyHoursAvailable::BesGun,
            '6' => WeeklyHoursAvailable::AltiGun,
            '7' => WeeklyHoursAvailable::HerGun,
            default => null,
        };
    }

    /**
     * Öğrenci "1"/"2"/"3" yazarak haftalık gün sayısını (`weekly_hours_available`) kendi
     * isteğiyle güncellediğinde (2026-10-19, kullanıcı kararı -- Günlük kontrol kanalının
     * mesaj metninde bu bilgi zaten veriliyor, bkz. {@see EngagementFlowMessages::gunlukHatirlatmaDuz()}).
     * Önce gönder sonra kaydet: onay mesajı başarıyla gönderilmeden alan güncellenmez.
     */
    private function gunSayisiniGuncelle(StudentProfile $profil, Ogrenci $ogrenci, string $from, WeeklyHoursAvailable $yeniDeger): void
    {
        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = EngagementFlowMessages::gunSayisiGuncellendi($yeniDeger, $persona);

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: gün sayısı güncelleme onay mesajı gönderimi başarısız (istisna) -- weekly_hours_available güncellenmedi.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: gün sayısı güncelleme onay mesajı gönderimi başarısız (beklenmeyen WhatsApp yanıtı) -- weekly_hours_available güncellenmedi.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        $oncekiDoz = $profil->getWeeklyHoursAvailable();
        $profil->setWeeklyHoursAvailable($yeniDeger);
        // 2026-10-30 (kullanıcı kararı): oturumun tercih hakkı burada tükenir -- aynı oturumda
        // gelen ikinci sayı ayarı DEĞİŞTİRMEZ, bildirim dalına düşer. "Önce gönder sonra kaydet"
        // kuralı gereği bayrak da ancak onay mesajı GERÇEKTEN gittikten sonra yanar: gönderim
        // başarısızsa ayar da hak da harcanmamış olur, öğrenci tekrar deneyebilir.
        $profil->sayiYazildiginiKaydet();
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $this->saat->now());
        $this->profilDegisiklikGecmisi->dozKaydet(
            $ogrenci->getOgrenciNo(),
            $oncekiDoz,
            $yeniDeger,
            WeeklyHoursKaynagi::Rakam,
            $this->saat->now(),
        );

        $this->logger->info('Karar ağacı: öğrenci haftalık gün sayısını kendi isteğiyle güncelledi (oturumda bir kez).', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'yeniDeger' => $yeniDeger->value,
            'wamid' => $wamid,
        ]);
    }

    /**
     * Metin, tek başına yazılmış bir ZAMAN DİLİMİ adı mı (2026-12-30, İP-H).
     *
     * `gunSayisiTalebiMi()` ile AYNI disiplin: eşleşme TÜM MESAJA uygulanır, cümle içinde
     * arama yapılmaz. `Akşam` kabul, `akşamları daha rahatım` RED. Serbest metni yorumlamak
     * yanlış güncelleme riski taşır ve öğrencinin saatini sessizce değiştirmek, bu tasarımın
     * tam olarak kaldırdığı şeydir.
     *
     * Normalizasyon {@see PreferredStudyTime::fromButonMetni()}'ne devredilmiştir: kırılmaz
     * boşluk (U+00A0), dar boşluk, en/em dash, eksi işareti düzleşir ve Türkçe `İ`/`I` doğru
     * küçülür (`mb_strtolower('İ')` tek bir `i` ÜRETMEZ). Çekimli biçimler de tanınır
     * ("geceleri", "akşamları"). İkinci bir normalizasyon kopyası burada TUTULMUYOR — bu
     * projede elle kopyalanan normalizasyon üç kez kaynağından sapmıştır.
     *
     * `Değişken` KABUL EDİLİR ama ilan EDİLMEZ (2026-12-30, kullanıcı kararı): yazanın niyeti
     * açıktır ("beni bir dilime sabitleme") ve bu meşru bir beyandır — zinciri devreye sokar.
     * Günlük mesajdaki nota beşinci seçenek olarak eklenmedi; "değişken"in ne anlama geldiğini
     * anlatmak mesajı gereksiz uzatırdı.
     */
    private function zamanDilimiTalebiMi(string $text): ?PreferredStudyTime
    {
        return PreferredStudyTime::fromButonMetni(trim($text, " \t\n\r\0\x0B!.?"));
    }

    /**
     * Öğrenci tek başına bir dilim adı yazarak gönderim saatini kendisi güncellediğinde
     * (2026-12-30, İP-H) — {@see self::gunSayisiniGuncelle()}'nin birebir eşi.
     *
     * ÖNCE GÖNDER SONRA KAYDET: onay mesajı başarıyla gönderilmeden ne beyan ne oturum hakkı
     * harcanır; gönderim başarısızsa öğrenci tekrar deneyebilir.
     *
     * SAAT NE ZAMAN YÜRÜRLÜĞE GİRER: kuyruğa girmiş bir mesaj ESKİ saatiyle gider — satırın
     * `target_at`'i gece 02:30'da zaten hesaplanmıştır. Yeni dilim bir sonraki değerlendirmeden
     * itibaren geçerlidir, yani en geç ertesi gün. Onay metni bunu açıkça söylüyor ki öğrenci
     * "değişmedi" sanmasın.
     */
    private function zamanDiliminiGuncelle(
        StudentProfile $profil,
        Ogrenci $ogrenci,
        string $from,
        PreferredStudyTime $yeniDeger,
        \DateTimeImmutable $simdi,
    ): void {
        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = EngagementFlowMessages::zamanDilimiGuncellendi($yeniDeger, $persona);

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: dilim güncelleme onay mesajı gönderimi başarısız (istisna) — preferred_study_time güncellenmedi.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: dilim güncelleme onay mesajı gönderimi başarısız (beklenmeyen WhatsApp yanıtı) — preferred_study_time güncellenmedi.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        $oncekiDilim = $profil->getPreferredStudyTime();
        $profil->setPreferredStudyTime($yeniDeger, $simdi);
        $profil->dilimYazildiginiKaydet();
        // Açık bir sapma sorusu varsa KAPANIR (2026-12-31, İP-E): öğrenci dilim yazmak
        // suretiyle zaten cevap vermiştir. Kapatılmazsa durum makinesi gerçeklikten koparı
        // ve aynı soru bir daha sorulabilirdi. Yazdığı dilim önerilenle aynı olmasa da
        // kapanır — soru "şunu onaylıyor musun" değil, "zamanını güncellemek ister misin".
        if (ZamanGuncellemeDurumu::Yok !== $profil->getZamanGuncellemeDurumu()) {
            $profil->sapmaOnerisiniKapat();
        }
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);
        $this->profilDegisiklikGecmisi->dilimKaydet(
            $ogrenci->getOgrenciNo(),
            $oncekiDilim,
            $yeniDeger,
            DilimKaynagi::Yazarak,
            $simdi,
        );

        $this->logger->info('Karar ağacı: öğrenci zaman dilimini kendi isteğiyle güncelledi (oturumda bir kez).', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'yeniDeger' => $yeniDeger->value,
            'gonderimSaati' => $yeniDeger->baslangicSaati()?->format('H:i') ?? 'gözleme düşer',
            'wamid' => $wamid,
        ]);
    }

    /**
     * Öğrenci "kalsın" yazdı — beyan korunur, durum `reddedildi` olur (2026-12-31, İP-E).
     *
     * ÖNCE GÖNDER SONRA KAYDET: onay mesajı gitmeden durum değişmez; gönderim başarısızsa
     * öğrenci tekrar yazabilir ve soru hâlâ açık kalır.
     *
     * RET KANALI KAPATMAZ, O İDDİAYI REDDEDER. Gözlenen dilim sonradan başka bir şeye kayarsa
     * bu YENİ bir iddiadır ve reddedilmemiştir; Python durumu yeniden açabilir
     * ({@see \App\Enum\ZamanGuncellemeDurumu::Reddedildi}). Bu yüzden onay metni "bir daha
     * sormayacağım" DEMEZ — tutamayacağımız bir söz olurdu.
     *
     * TAVAN SAYACI BURADA ARTMAZ: soru gönderildiğinde zaten artmıştı
     * ({@see \App\Entity\StudentProfile::sapmaSorusuSoruldu()}). Sayaç soruları sayar,
     * yanıtları değil.
     */
    private function sapmaOnerisiniReddet(
        StudentProfile $profil,
        Ogrenci $ogrenci,
        string $from,
        \DateTimeImmutable $simdi,
    ): void {
        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = EngagementFlowMessages::zamanDilimiKalsin($persona);

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: "kalsın" onay mesajı gönderimi başarısız (istisna) — durum değiştirilmedi.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: "kalsın" onay mesajı gönderimi başarısız (beklenmeyen WhatsApp yanıtı) — durum değiştirilmedi.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        $profil->sapmaOnerisiReddedildi();
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);

        $this->logger->info('Karar ağacı: öğrenci sapma önerisini reddetti ("kalsın") — beyan korundu.', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'reddedilenDilim' => $profil->getZamanOnerisiDilim(),
            'wamid' => $wamid,
        ]);
    }

    /**
     * Susturulmuş (silence_until gelecekte) bir öğrenci, bekleyen akışı yokken "Merhaba"
     * yazarsa mesajları kendi isteğiyle yeniden başlatır (2026-10-16, kullanıcı kararı --
     * "mesaj göndermeyin" artık otomatik geri dönmüyor, bu dal onun karşılığı). Önce gönder
     * sonra kaydet kuralı burada da geçerli: onay mesajı başarıyla gönderilmeden
     * `silence_until` temizlenmez. `current_state` elle `AKTİF`'e çekilmiyor -- her gece
     * `belirleDurum()` zaten sıfırdan hesaplıyor, `silence_until` temizlenince FSM kendi
     * akışında doğru durumu bulur.
     *
     * 2026-10-18 (kullanıcı kararı): bu alışveriş (öğrencinin "Merhaba"sı VE bu onay yanıtı)
     * günlük mesaj sayacına TAMAMEN dahil DEĞİL -- bkz. çağıran yerdeki kontrol sırası.
     */
    private function susturulmusOgrenciyiYenidenEtkinlestir(StudentProfile $profil, Ogrenci $ogrenci, string $from): void
    {
        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = EngagementFlowMessages::yenidenEtkinlesti($persona);

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: yeniden etkinleştirme mesajı gönderimi başarısız (istisna) -- silence_until temizlenmedi.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: yeniden etkinleştirme mesajı gönderimi başarısız (beklenmeyen WhatsApp yanıtı) -- silence_until temizlenmedi.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        $oncekiSessizlik = $profil->getSilenceUntil();
        $profil->setSilenceUntil(null);
        // Mutlak sessizlik de kalkar (2026-11-26). Yoksa `silence_until` temizlenmiş ama
        // muhafız hâlâ açık kalır ve öğrenci bu onaydan sonra bir daha hiçbir yanıt alamaz —
        // "kaldığımız yerden devam ederiz" sözü tutulmazdı.
        $profil->setMesajCikisiAt(null);
        $profil->setMesajCikisiKaynagi(null);
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $this->saat->now());
        // Kaldırma da bir olaydır: kaynak null, `yeni_deger` null — satır "susturma kalktı" der.
        $this->profilDegisiklikGecmisi->sessizlikKaydet(
            $ogrenci->getOgrenciNo(),
            $oncekiSessizlik,
            null,
            null,
            $this->saat->now(),
        );

        $this->logger->info('Karar ağacı: öğrenci "Merhaba" yazarak susturmayı kendi isteğiyle sonlandırdı.', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'wamid' => $wamid,
        ]);
    }

    /**
     * Öğrenci "mesaj göndermeyin" dedi: çıkışı kaydeder ve TEK bir onay mesajı gönderir
     * (2026-11-26, kullanıcı kararı). Bu, öğrenciye gidecek son mesajdır.
     *
     * EV KURALINDAN BİLİNÇLİ SAPMA — burada "önce gönder sonra kaydet" UYGULANMIYOR, tersi:
     * önce kaydedilip flush ediliyor, sonra onay gönderiliyor. Projenin geri kalanında önce
     * gönderim yapılır ki başarısız bir gönderimden sonra tutarsız durum kalmasın. Ama bu
     * dalda başarısızlığın iki yönü eşit değil:
     *
     * - Önce gönderseydik ve gönderim patlasaydı, çıkış KAYDEDİLMEZDİ: öğrenci "mesaj
     *   göndermeyin" demiş olmasına rağmen mesaj almaya devam ederdi. Sessizce yanlış yönde
     *   hata.
     * - Şimdiki sırada gönderim patlarsa çıkış yine kayıtlıdır; öğrenci onay mesajını
     *   görmez ama talebi UYGULANIR. Yanlış yön değil, eksik bildirim.
     *
     * İkincisi kabul edilebilir, birincisi değil. Bir talebi kaybetmek yerine bir onayı
     * kaybetmeyi seçiyoruz.
     *
     * `silence_until` de yazılıyor: gece değerlendirmesini ({@see \App\Service\DailyTriggerEvaluator})
     * durduran şey hâlâ o alan. `mesaj_cikisi_at` ise mutlak sessizliğin kapısı ve
     * sorgulanabilir kayıt. İkisi birlikte yazılmalı, biri eksik kalırsa ya proaktif mesaj
     * sızar ya reaktif yanıt.
     */
    /**
     * Öğrenci "mesaj göndermeyi durdur" yazdı: çıkışı UYGULAMAZ, önce onay ister
     * (2026-11-26, kullanıcı kararı). Çıkışın kendisi {@see self::mesajCikisiniKaydet()}'te
     * ve ancak "Evet, durdur" yanıtından sonra.
     *
     * KAYNAK ŞİMDİ YAZILIYOR, ÇIKIŞ TARİHİ YAZILMIYOR. Sebebi: `tanitim_yaniti_bekleniyor_at`
     * öğrencinin ilk mesajında — yani tam da bu mesajda — temizleniyor, bu yüzden "bu T0
     * bağlamıydı" bilgisi onay adımına taşınmak zorunda. `mesaj_cikisi_at` boş kaldığı için
     * mutlak sessizlik devreye GİRMEZ ve `/isletim` sorgusu bu öğrenciyi getirmez — doğrusu
     * da bu, talep henüz tamamlanmadı.
     *
     * `pending_flow_step` BİLEREK temizlenmiyor: öğrenci "Hayır, devam" derse yarım kalan
     * akışına dönebilmeli. Çıkış onaylanırsa {@see self::mesajCikisiniKaydet()} temizliyor.
     *
     * Soru İNTERAKTİF BUTONLARLA gidiyor: tepkisel mesaj (24 saat penceresi), Meta şablonu
     * gerekmiyor. Gönderim başarısız olursa onay bayrağı YAZILMAZ — öğrenci soruyu görmediyse
     * bekleyen bir onayı olmamalı, aksi halde sonraki herhangi bir mesajı iptal dalına düşerdi.
     */
    private function cikisOnayiIste(
        StudentProfile $profil,
        Ogrenci $ogrenci,
        string $from,
        \DateTimeImmutable $simdi,
        MesajCikisiKaynagi $kaynak,
    ): void {
        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = EngagementFlowMessages::cikisOnayiSorusu($persona, $kaynak->donusMumkunMu());

        try {
            $waResponse = $this->whatsAppClient->sendInteractiveButtonsMessage($from, $mesaj, CikisOnayi::BUTONLAR);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: çıkış onay sorusu gönderilemedi (istisna) — onay bayrağı yazılmadı.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: çıkış onay sorusu gönderilemedi (beklenmeyen WhatsApp yanıtı) — onay bayrağı yazılmadı.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        $profil->setCikisOnayiBekleniyorAt($simdi);
        $profil->setMesajCikisiKaynagi($kaynak);
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);

        $this->logger->info('Karar ağacı: çıkış talebi alındı, onay soruldu — çıkış HENÜZ uygulanmadı.', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'kaynak' => $kaynak->value,
            'geriDonusVar' => $kaynak->donusMumkunMu(),
            'wamid' => $wamid,
        ]);
    }

    /**
     * Bekleyen çıkış onayını düşürür (2026-11-26). `$yanitVerildi`, öğrencinin açıkça
     * "Hayır, devam" demesiyle (true) tanınmayan bir metin yazmasını (false) ayırır: yalnızca
     * ilkinde iptal mesajı gönderilir. İkincisinde öğrenci onay sorusuna cevap vermedi, başka
     * bir şey yazdı — ona "iptal ettim" demek yanıltıcı olurdu; mesajı normal yoluna devam
     * ediyor ve orada kendi karşılığını buluyor.
     */
    private function cikisOnayiniIptalEt(
        StudentProfile $profil,
        Ogrenci $ogrenci,
        string $from,
        \DateTimeImmutable $simdi,
        bool $yanitVerildi,
    ): void {
        $profil->setCikisOnayiBekleniyorAt(null);
        $profil->setMesajCikisiKaynagi(null);
        $this->studentProfileRepository->getEntityManager()->flush();

        $this->logger->info('Karar ağacı: bekleyen çıkış onayı düştü.', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'acikcaIptal' => $yanitVerildi,
        ]);

        if (!$yanitVerildi) {
            return;
        }

        $mesaj = EngagementFlowMessages::cikisIptal($this->personaResolver->resolve($ogrenci));

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: çıkış iptal mesajı gönderilemedi — onay zaten düşmüş durumda.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null !== $wamid) {
            $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);
        }
    }

    private function mesajCikisiniKaydet(
        StudentProfile $profil,
        Ogrenci $ogrenci,
        string $from,
        \DateTimeImmutable $simdi,
        MesajCikisiKaynagi $kaynak,
    ): void {
        $profil->setMesajCikisiAt($simdi);
        $profil->setMesajCikisiKaynagi($kaynak);
        // Onay tüketildi (2026-11-26): bayrak kalsa öğrencinin sonraki mesajı — mutlak
        // sessizlik muhafızı yüzünden hiç buraya gelmese de — mantıksal olarak "hâlâ onay
        // bekliyor" görünürdü.
        $profil->setCikisOnayiBekleniyorAt(null);
        $oncekiSessizlik = $profil->getSilenceUntil();
        $profil->setSilenceUntil($simdi->modify(sprintf('+%d days', EngagementFlowService::SESSIZLIK_SURESIZ_GUN)));
        // Bekleyen akış kapatılır: öğrenci ayrılıyor, yarım kalmış bir senaryoyu askıda
        // tutmanın anlamı yok. Boştaki çıkışta zaten `null`, yani etkisiz. Akış içinden
        // gelen çıkışta ise gerekli — aksi halde `serbest` bir çıkıştan "Merhaba" ile dönen
        // öğrenci, haftalar önce açılmış bayat bir adımla devam etmiş olurdu.
        $profil->setPendingFlowStep(null);
        $this->studentProfileRepository->getEntityManager()->flush();

        // Geçmiş kaydı burada, flush'ın HEMEN ardında — gönderimden sonra DEĞİL. Bu dalda sıra
        // bilinçli olarak terstir: aşağıdaki iki `return` dalı "çıkış YİNE DE kayıtlı" diyor,
        // yani onay mesajı gitmese bile çıkış kalıcıdır. Yazımı gönderim sonrasına koymak,
        // onayı gönderilememiş çıkışları seriden sessizce düşürürdü.
        $this->profilDegisiklikGecmisi->sessizlikKaydet(
            $ogrenci->getOgrenciNo(),
            $oncekiSessizlik,
            $profil->getSilenceUntil(),
            SessizlikKaynagi::SerbestCikis,
            $simdi,
        );

        $persona = $this->personaResolver->resolve($ogrenci);
        // Metin KAYNAĞA göre seçiliyor ve bu zorunlu: `cikisKapanis` "Merhaba yazmanız
        // yeterli" diye söz veriyor, T0 çıkışında ise dönüş YOK — o metni orada göndermek
        // yalan olurdu (bkz. EngagementFlowMessages::tanitimCikisKapanis()).
        $mesaj = MesajCikisiKaynagi::Tanitim === $kaynak
            ? EngagementFlowMessages::tanitimCikisKapanis($persona)
            : EngagementFlowMessages::cikisKapanis($persona);

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: çıkış onayı gönderilemedi (istisna) — çıkış YİNE DE kayıtlı, mesajlar duracak.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: çıkış onayı gönderilemedi (beklenmeyen WhatsApp yanıtı) — çıkış YİNE DE kayıtlı.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);

        $this->logger->info('Karar ağacı: öğrenci mesaj çıkışı istedi — kaydedildi, onay gönderildi, bundan sonra mutlak sessizlik.', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'kaynak' => $kaynak->value,
            'donusMumkun' => $kaynak->donusMumkunMu(),
            'wamid' => $wamid,
        ]);
    }

    /**
     * Bayat buton basışı — durdurma niyeti TAŞIMAYAN (2026-12-27).
     *
     * Metin akış durumuna göre seçilir: açık bir adım varsa "bekleyen soru en son mesajda",
     * yoksa "bekleyen bir soru yok". Oturumda bir kez; bayrak
     * {@see StudentProfile::$bayatBasisBildirildi} ve her proaktif mesajla sıfırlanır.
     *
     * `pending_flow_step` DEĞİŞTİRİLMEZ — bayat basış akışı ne açar ne kapatır.
     */
    private function bayatBasisiBildir(StudentProfile $profil, Ogrenci $ogrenci, string $from, string $text, \DateTimeImmutable $simdi): void
    {
        if ($profil->bayatBasisBildirildiMi()) {
            $this->logger->info('Karar ağacı: bayat buton basışı, bildirim bu oturumda zaten gönderilmiş — sessiz kalındı.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'metin' => $text,
            ]);

            return;
        }

        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = null !== $profil->getPendingFlowStep()
            ? EngagementFlowMessages::bayatBasisAkisAcik($persona)
            : EngagementFlowMessages::bayatBasisAkisKapali($persona);

        $wamid = $this->reaktifGonder($from, $mesaj, $ogrenci, 'bayat buton bildirimi');
        if (null === $wamid) {
            return;
        }

        $profil->bayatBasisBildirildiginiKaydet();
        $profil->gunlukMesajiKaydet($simdi);
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);

        $this->logger->info('Karar ağacı: bayat buton basışı, bildirim gönderildi (oturumda bir kez).', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'persona' => $persona->value,
            'acikAdim' => $profil->getPendingFlowStep()?->value,
            'metin' => $text,
            'wamid' => $wamid,
        ]);
    }

    /**
     * Bayat basış, DURDURMA niyeti taşıyan bir butona (2026-12-27).
     *
     * OTURUM SINIRI YOK ve günlük sınırın ÜSTÜNDE çağrılır: bu bir rıza meselesidir. Bir çıkış
     * talebini "bu oturumda zaten bir kez cevap verdim" diye yutmak, jüri oturumu 01'in S1'inde
     * bulunan arızanın aynısı olurdu.
     *
     * Eylem ÇALIŞTIRILMAZ — `silence_until` da `mesaj_cikisi_at` da yazılmaz. Akış otoritedir;
     * bayat basış yalnızca yol gösteren bir karşılık doğurur.
     */
    private function bayatCikisNiyetiniBildir(StudentProfile $profil, Ogrenci $ogrenci, string $from, string $text, \DateTimeImmutable $simdi): void
    {
        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = EngagementFlowMessages::bayatCikisNiyeti($persona);

        $wamid = $this->reaktifGonder($from, $mesaj, $ogrenci, 'bayat çıkış niyeti bildirimi');
        if (null === $wamid) {
            return;
        }

        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);

        $this->logger->info('Karar ağacı: bayat ÇIKIŞ NİYETİ basışı — eylem uygulanmadı, yol gösterildi.', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'persona' => $persona->value,
            'acikAdim' => $profil->getPendingFlowStep()?->value,
            'metin' => $text,
            'wamid' => $wamid,
        ]);
    }

    /**
     * Reaktif (şablonsuz) metin gönderir ve wamid döner; başarısızsa `null` ve hata loglanır.
     * Üç bayat basış dalının gönderim/hata kalıbı birebir aynıydı — tek yerde toplandı.
     */
    private function reaktifGonder(string $from, string $mesaj, Ogrenci $ogrenci, string $ne): ?string
    {
        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error(sprintf('Karar ağacı: %s gönderilemedi (istisna).', $ne), [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return null;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error(sprintf('Karar ağacı: %s gönderilemedi (beklenmeyen WhatsApp yanıtı).', $ne), [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return null;
        }

        return $wamid;
    }

    /**
     * Bekleyen bir akış adımı varken gelen metin tanınmadığında (2026-10-28, kullanıcı kararı).
     * OTURUMDA BİR KEZ hatırlatma gönderilir; öğrenci devam ederse yalnızca loglanır.
     *
     * Önceden bu dal tamamen sessizdi: öğrenci aktif bir soruya cevap vermeye çalışıyor,
     * beceremiyor, hiçbir tepki alamıyor ve her denemesi oturum sayacını tüketiyordu.
     *
     * `pending_flow_step` BİLEREK DEĞİŞTİRİLMEZ — akış açık kalır ki öğrenci butona basıp
     * devam edebilsin. Reaktif gönderim olduğu için şablon gerekmez.
     */
    private function secenekHatirlatmasiniGonder(StudentProfile $profil, Ogrenci $ogrenci, string $from, string $text, ?FlowStep $oncekiAdim, \DateTimeImmutable $simdi): void
    {
        if ($profil->secenekHatirlatmasiGonderildiMi()) {
            $this->logger->info('Karar ağacı: metin tanınmadı, hatırlatma bu oturumda zaten gönderilmiş — sessiz kalındı.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'oncekiAdim' => $oncekiAdim?->value,
                'metin' => $text,
            ]);

            return;
        }

        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = EngagementFlowMessages::secenekHatirlatmasi($persona);

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: seçenek hatırlatması gönderilemedi (istisna).', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: seçenek hatırlatması gönderilemedi (beklenmeyen WhatsApp yanıtı).', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        $profil->secenekHatirlatmasiniKaydet();
        $profil->gunlukMesajiKaydet($simdi);
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);

        $this->logger->info('Karar ağacı: metin tanınmadı, seçenek hatırlatması gönderildi (oturumda bir kez).', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'persona' => $persona->value,
            'oncekiAdim' => $oncekiAdim?->value,
            'metin' => $text,
            'wamid' => $wamid,
        ]);
    }

    /**
     * Bekleyen bir akış adımı YOKKEN öğrenci bir şey yazdığında (2026-10-28, kullanıcı kararı).
     * Önceden bu durum sessizce loglanıp bırakılıyordu; öğrenci hiçbir karşılık almadığı için
     * sistem "bozuk" izlenimi veriyordu.
     *
     * 2026-10-30 (kullanıcı kararı): tek bir metin yerine DÖRT metinden biri gönderilir
     * (2026-12-08'de tanıtım varyantı eklendi), hepsi oturumdaki AYNI tek hakkı paylaşır
     * (`akis_tamamlandi_bildirildi`):
     *
     * 1. Gelen metin SAYI ama tercih hakkı bu oturumda kullanılmış →
     *    {@see EngagementFlowMessages::sayiHakkiKullanildi()}. Öğrenci muhtemelen yanlış
     *    yazdığını düzeltiyor; sessiz kalınsa ayarının değişmediğini hiç öğrenemezdi.
     * 2. Mesaj, tanıtım (T0) gönderildikten sonra gelen İLK mesaj →
     *    {@see EngagementFlowMessages::tanitimYanitiAlindi()} (2026-12-08, kullanıcı kararı).
     *    Önceden bu durum 4. maddeye düşüyor ve öğrenci ilk temasta "Bu konuşmayı
     *    tamamlamıştık" cümlesini görüyordu — tamamlanmış bir konuşma yoktu.
     * 3. Oturumu günlük kontrol kanalı açtı ve tercih hakkı DURUYOR →
     *    {@see EngagementFlowMessages::gunlukKontrolSerbestMetin()}. Bu kanalda hiç akış
     *    açılmadığı için (`pending_flow_step` bilerek set edilmez, 2026-10-19) "akış
     *    tamamlandı" demek yanlıştı: hiç konuşma başlamamıştı.
     * 4. Diğer durumlar → {@see EngagementFlowMessages::akisTamamlandiBilgilendirmesi()}.
     *    1. maddenin dışında kalan tüm sayı dizilimlerinde de buraya düşülür, çünkü onay
     *    gönderilmişse gerçekten tamamlanmış bir alışveriş var.
     *
     * SIRA ÖNEMLİ, iki yerde:
     * - 1. koşul 2. ve 3.'ten önce bakılır — tercih hakkı kullanılmışsa diğer iki metnin
     *   "1-7 arası bir sayı yazabilirsin" cümlesi o oturumda artık doğru değildir.
     * - 2. koşul 3.'ten önce bakılır: T0 oturum AÇMADIĞI için `oturum_kaynagi` haftalar
     *   önceki günlük kontrol mesajından kalma olabilir ve o metin "yukarıdaki butonu
     *   kullanabilirsin" diyor — T0'ın öyle bir butonu yok.
     *
     * `$tanitimBaglami` için "oturumda bir kez" hakkı ÇAĞIRAN TARAFTA atlanır (bkz.
     * {@see self::handleKararAgaciYaniti()}); gerekçesi orada.
     *
     * Çağrıldığı noktada iki koşul zaten sağlanmıştır: oturum mesaj limiti aşılmamıştır
     * (aşılmışsa akış açıkken {@see self::gunlukMesajSiniriniBildir()}, kapalıyken sessizlik
     * devreye girer) ve öğrenci gerçekten bir şey yazmıştır. Döngü riski "oturumda bir kez"
     * kuralıyla sınırlanır.
     *
     * Reaktif gönderim olduğu için şablon gerekmez (24 saatlik yanıt penceresi içindeyiz).
     * Gönderim başarısız olursa hiçbir mutasyon yapılmaz; öğrencinin yazdığı olgusu
     * {@see self::markUnansweredRepliesIfAny()} ve `gunlukMesajiKaydet()` tarafından çağıran
     * tarafta zaten kaydedilmiştir.
     */
    private function oturumBildirimiGonder(StudentProfile $profil, Ogrenci $ogrenci, string $from, string $text, bool $gelenSayiMi, bool $tanitimBaglami): void
    {
        $persona = $this->personaResolver->resolve($ogrenci);
        $varyant = match (true) {
            $gelenSayiMi => 'sayi_hakki_kullanildi',
            $tanitimBaglami => 'tanitim_yaniti',
            ScheduledMessageKind::GunlukKontrol === $profil->getOturumKaynagi() => 'gunluk_kontrol_serbest_metin',
            default => 'akis_tamamlandi',
        };
        $mesaj = match ($varyant) {
            'sayi_hakki_kullanildi' => EngagementFlowMessages::sayiHakkiKullanildi($persona),
            'tanitim_yaniti' => EngagementFlowMessages::tanitimYanitiAlindi($persona),
            'gunluk_kontrol_serbest_metin' => EngagementFlowMessages::gunlukKontrolSerbestMetin($persona),
            default => EngagementFlowMessages::akisTamamlandiBilgilendirmesi($persona),
        };

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: oturum bildirimi gönderilemedi (istisna).', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'varyant' => $varyant,
                'metin' => $text,
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: oturum bildirimi gönderilemedi (beklenmeyen WhatsApp yanıtı).', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'varyant' => $varyant,
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        // Oturum sayacı BİLEREK artırılmıyor (2026-10-29, kullanıcı kararı: "sınır
        // duyurusundan kastım akış tamamlandığına dair ise sayma"). Bu mesaj öğrencinin
        // istediği bir alışveriş değil, tek seferlik bir bilgilendirme notu; 10 mesajlık
        // oturum bütçesinden yemesi öğrencinin gerçek etkileşim payını azaltırdı. Zaten
        // oturum başına bir kez gönderiliyor ({@see StudentProfile::$akisTamamlandiBildirildi}
        // -- 2026-10-30'dan beri üç varyantın paylaştığı tek hak), yani sayılmaması sınırsız
        // mesaj üretme riski doğurmuyor.
        $profil->akisTamamlandiBildirimiKaydet();
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $this->saat->now());

        $this->logger->info('Karar ağacı: bekleyen akış yok, oturum bildirimi gönderildi (oturumda bir kez).', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'persona' => $persona->value,
            'varyant' => $varyant,
            'oturumKaynagi' => $profil->getOturumKaynagi()?->value,
            'metin' => $text,
            'wamid' => $wamid,
        ]);
    }

    /**
     * Oturumda {@see self::GUNLUK_MESAJ_LIMITI} mesaj (gelen+giden, bu mesaj dahil)
     * alınıp/gönderildikten sonra öğrenci yine yazdığında devreye girer (2026-10-18, kullanıcı
     * kararı) -- bekleyen akışı kapatır (`pending_flow_step=null`) ve oturumu bitirir.
     *
     * YALNIZCA akış AÇIKKEN çağrılır (2026-10-30, kullanıcı kararı — çağıran taraftaki
     * kontrole bkz.): kapalıyken kapatacak bir akış yok ve o noktada öğrencinin mesajlarına
     * zaten karşılık vermiyoruz, dolayısıyla "mesajlaşma sınırına ulaştık" demek gerçek değil.
     *
     * Oturumda bir kez (`gunluk_sinir_bildirildi_at`) ve sayacı ARTIRMAZ (2026-10-28, kullanıcı
     * kararı — iki ayrı arıza: sınır aşıldıktan sonra her mesajda tekrar gönderiliyordu, ve
     * sayacı artırdığı için eşiği fiilen bir mesaj yukarı kaydırıyordu). Önce gönder sonra
     * kaydet kuralı burada da geçerli.
     */
    private function gunlukMesajSiniriniBildir(StudentProfile $profil, Ogrenci $ogrenci, string $from, \DateTimeImmutable $simdi): void
    {
        $persona = $this->personaResolver->resolve($ogrenci);
        $mesaj = EngagementFlowMessages::gunlukMesajSiniriKapanis($persona);

        try {
            $waResponse = $this->whatsAppClient->sendTextMessage($from, $mesaj);
        } catch (\Throwable $e) {
            $this->logger->error('Karar ağacı: günlük mesaj sınırı bildirimi gönderimi başarısız (istisna) -- akış kapatılmadı.', [
                'exception' => $e,
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
            ]);

            return;
        }

        $wamid = $waResponse['messages'][0]['id'] ?? null;
        if (null === $wamid) {
            $this->logger->error('Karar ağacı: günlük mesaj sınırı bildirimi gönderimi başarısız (beklenmeyen WhatsApp yanıtı) -- akış kapatılmadı.', [
                'ogrenciNo' => $ogrenci->getOgrenciNo(),
                'whatsappYaniti' => $waResponse,
            ]);

            return;
        }

        $profil->setPendingFlowStep(null);
        // 2026-10-28 (kullanıcı kararı): bu bildirim günlük sayacı ARTIRMAZ. "Artık mesaj
        // göndermiyoruz" diyen bir mesajın kotayı tüketmesi mantıksızdı; ayrıca sayacı
        // artırdığı için sınırın kendisini fiilen bir mesaj yukarı kaydırıyordu.
        $profil->gunlukSinirBildirimiKaydet($simdi);
        $this->studentProfileRepository->getEntityManager()->flush();
        $this->oturumMesajlari->gidenKaydet($ogrenci->getOgrenciNo(), $profil->getOturumId(), $mesaj, $wamid, $simdi);

        $this->logger->info('Karar ağacı: günlük mesaj sınırına ulaşıldı, akış sonlandırıldı.', [
            'ogrenciNo' => $ogrenci->getOgrenciNo(),
            'wamid' => $wamid,
        ]);
    }

    /**
     * Öğrenciden GERÇEKTEN bir webhook isteği geldiğinde (metin/buton/interactive, içeriği/akışla
     * eşleşip eşleşmediğine bakılmaksızın) o öğrencinin hâlâ `repliedAt=null` olan TÜM
     * {@see \App\Entity\SentMessageLog} kayıtlarını "yanıtlandı" işaretler — kullanıcı kararı
     * (2026-10-09): 72 saat yanıtsızlık/sessize alma mekanizması için "mesajı aldığında dönüş
     * yapması yeterli", hangi tetikleyiciye/hangi soruya cevap verdiği önemsizdir. Gönderim
     * başarılı olsun olmasın bağımsız bir GERÇEK (öğrenci yazdı) olduğu için hemen flush edilir
     * — aşağıdaki "önce gönder sonra kaydet" kuralına (başarısız gönderimde mutasyonun geri
     * alınması) tabi DEĞİLDİR.
     */
    private function markUnansweredRepliesIfAny(int $ogrenciNo, \DateTimeImmutable $simdi): void
    {
        $yanitsizKayitlar = $this->sentMessageLogRepository->findUnansweredByStudent($ogrenciNo);
        if ([] === $yanitsizKayitlar) {
            return;
        }

        foreach ($yanitsizKayitlar as $kayit) {
            $kayit->markReplied($simdi);
        }

        $this->sentMessageLogRepository->getEntityManager()->flush();

        $this->logger->info('Karar ağacı: öğrenciden yanıt geldi, bekleyen 72 saat takip kayıtları kapatıldı.', [
            'ogrenciNo' => $ogrenciNo,
            'kapatilanKayitSayisi' => \count($yanitsizKayitlar),
        ]);
    }

    /**
     * Meta'nın `statuses` bildirimindeki tek bir kaydı (delivered/read/sent/failed) işler.
     * İlgili wamid bizim gönderdiğimiz bir mesaja aitse {@see ConversationManager::recordDeliveryStatus()}
     * ile o mesajın delivered_at/read_at alanlarına yazılır; bize ait değilse sessizce yok sayılır.
     */
    private function handleStatusUpdate(mixed $statusEntry): void
    {
        if (!\is_array($statusEntry)) {
            return;
        }

        $wamid = (string) ($statusEntry['id'] ?? '');
        $status = (string) ($statusEntry['status'] ?? '');
        $rawTimestamp = $statusEntry['timestamp'] ?? null;

        if ('' === $wamid || '' === $status || null === $rawTimestamp || !is_numeric($rawTimestamp)) {
            return;
        }

        $zaman = (new \DateTimeImmutable())->setTimestamp((int) $rawTimestamp);
        $hata = $statusEntry['errors'] ?? null;

        if ('failed' === $status) {
            $this->logger->warning('WhatsApp webhook: mesaj teslim edilemedi (failed status).', [
                'wamid' => $wamid,
                'errors' => $hata,
            ]);
            $this->tanitimDamgasiniGeriAl($wamid);
        }

        // Hangi wamid'in hangi tabloya ait olduğunu burada bilmiyoruz (karar ağacı ->
        // oturum_mesaji, eski AI-sohbet dalı -> conversation_message); ikisine de sorulur,
        // eşleşmeyen tarafta sessizce hiçbir satır etkilenmez.
        $this->oturumMesajlari->teslimDurumuGuncelle($wamid, $status, $zaman, \is_array($hata) ? $hata : null);
        $this->conversations->recordDeliveryStatus($wamid, $status, $zaman);
    }

    /**
     * AI'dan bağımsız, sabit metinli bir WhatsApp mesajı gönderir (oturum-dışı durumlar için).
     */
    /**
     * Teslim edilemeyen (`failed`) bir mesaj TANITIM (T0) gönderimiyse,
     * {@see \App\Entity\StudentProfile::$tanitimYanitiBekleniyorAt} damgasını GERİ ALIR
     * (2026-12-10, kullanıcı kararı).
     *
     * NİYE GEREKLİ — gerçek vaka: 2026-12-10'da T0 gönderimi Meta tarafından KABUL EDİLDİ
     * (wamid döndü, komut damgayı yazdı), 9 saniye sonra `failed` bildirimi geldi: hata
     * **131049**, *"In order to maintain a healthy ecosystem engagement, the message failed
     * to be delivered."* — MARKETING kategorisine uygulanan kullanıcı başına tavan. Sonuç:
     * öğrenci mesajı HİÇ GÖRMEDİ ama "T0 bağlamında" işaretli kaldı. O haliyle yazacağı ilk
     * metin, görmediği bir mesaja yanıt sayılır; çıkış ifadesi olursa kaynak `tanitim` olur
     * ve çıkış **GERİ DÖNÜŞSÜZDÜR** ({@see \App\Enum\MesajCikisiKaynagi::Tanitim}). Yani
     * hayalet bir mesaj yüzünden telafisi olmayan bir sonuç uygulanabilirdi.
     *
     * NASIL AYIRT EDİLİYOR: `oturum_mesaji`'de o wamid'in metni şablon adını taşıyor
     * (`[şablon: tanitim_t0_v3_gy]` gibi, bkz. {@see \App\Command\SendTanitimCommand}) —
     * {@see WhatsAppTemplate::TanitimT0}'ın değeri içinde geçiyorsa bu bir T0 gönderimidir.
     * Persona soneki aranmaz, sürüm değişse de ({@see WhatsAppTemplate::TanitimT0} tek
     * kaynak) karşılaştırma kendiliğinden güncel kalır.
     *
     * Diğer kanallara DOKUNMAZ: proaktif tetikleyici/günlük kontrol mesajlarının başarısızlığı
     * `oturum_mesaji.basarisiz_at`'a zaten yazılıyor ve onların damgası yok; T0 dışındaki bir
     * wamid için bu metot sessizce çıkar.
     */
    private function tanitimDamgasiniGeriAl(string $wamid): void
    {
        $satir = $this->oturumMesajlari->wamidIleBul($wamid);
        if (null === $satir || !str_contains($satir['metin'], WhatsAppTemplate::TanitimT0->value)) {
            return;
        }

        $profil = $this->studentProfileRepository->find($satir['ogrenciNo']);
        if (null === $profil || !$profil->tanitimYanitiBekleniyorMu()) {
            return;
        }

        $profil->setTanitimYanitiBekleniyorAt(null);
        $this->studentProfileRepository->getEntityManager()->flush();

        $this->logger->warning(
            'Karar ağacı: T0 teslim EDİLEMEDİ — tanıtım bağlamı damgası geri alındı. '
            .'Öğrenci mesajı görmediği için sonraki mesajı T0 yanıtı SAYILMAYACAK.',
            ['ogrenciNo' => $satir['ogrenciNo'], 'wamid' => $wamid],
        );
    }

    private function sendStaticReply(string $to, string $message): void
    {
        try {
            $this->whatsAppClient->sendTextMessage($to, $message);
        } catch (\Throwable $e) {
            $this->logger->error('WhatsApp webhook: sabit yanıt gönderilemedi.', [
                'exception' => $e,
                'to' => $to,
            ]);
        }
    }

    /**
     * X-Hub-Signature-256 header'ını META_APP_SECRET ile hesaplanan HMAC-SHA256 ile
     * karşılaştırır. Header formatı: "sha256=<hex>".
     *
     * ÜRETİMDE ZORUNLU — {@see self::receive} içinde yalnızca prod ortamında çağrılıyor.
     */
    private function isValidSignature(Request $request, string $rawBody): bool
    {
        if ('' === $this->appSecret) {
            return false;
        }

        $header = (string) $request->headers->get('X-Hub-Signature-256', '');
        if (!str_starts_with($header, 'sha256=')) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $this->appSecret);

        return hash_equals($expected, $header);
    }
}
