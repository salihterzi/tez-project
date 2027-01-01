<?php

namespace App\Command;

use App\Entity\ScheduledMessage;
use App\Entity\StudentProfile;
use App\Enum\EngagementTrigger;
use App\Enum\FlowStep;
use App\Enum\EnrollmentMotivation;
use App\Enum\Persona;
use App\Enum\Phase;
use App\Enum\PreferredStudyTime;
use App\Enum\ScheduledMessageKind;
use App\Enum\SocialComparisonOptin;
use App\Enum\StudentState;
use App\Enum\WhatsAppTemplate;
use App\Enum\ZamanGuncellemeDurumu;
use App\Repository\OgrenciErisimOzetiRepository;
use App\Repository\OgrenciRepository;
use App\Repository\ScheduledMessageRepository;
use App\Repository\SentMessageLogRepository;
use App\Repository\StudentProfileRepository;
use App\Repository\TermPhaseRepository;
use App\Service\DailyTriggerEvaluator;
use App\Service\EngagementFlowMessages;
use App\Service\EngagementFlowService;
use App\Service\EngagementTriggerResult;
use App\Service\MessageDispatchScheduler;
use App\Service\MessageFrequencyPolicy;
use App\Service\MessageTimePriorityResolver;
use App\Service\PersonaResolver;
use App\Service\ResponseFollowUpPolicy;
use App\Service\TriggerMessageCatalog;
use App\Service\TriggerMessageSelector;
use App\Service\FlowOutcome;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Her öğrenci için günlük etkileşim tetikleyicilerini (T1-T4, bkz. {@see DailyTriggerEvaluator})
 * hesaplar, öncelik sırasına göre kazananı belirler ve şunları uygular:
 *
 * 1. `current_state` durum makinesi geçişi (YENİ → AKTİF → YAVAŞLAYAN/KOHORT_GERİSİNDE →
 *    PASİF → AKTİF); ARA_VERMİŞ bu job tarafından set EDİLMEZ — bkz. proje kararı,
 *    {@see EngagementFlowService::zamanDonusSuresiYanitiIsle()} tarafından set edilir.
 * 2. Haftalık sıklık üst sınırı kontrolü (bkz. {@see MessageFrequencyPolicy}, Bölüm 4) —
 *    sınırdaysa mesaj kararı hiç hesaplanmaz, ertelenmiş sayılır. Üst sınır öğrencinin YBS
 *    Soru 5 (`weekly_hours_available`) cevabından gelir (kullanıcı kararı, 2026-10-06:
 *    "öğrenci haftada kaç mesaj isterse o kadar gönderilir") — anket doldurulmamışsa
 *    varsayılan (haftada 1) üst sınıra düşülür. M1 "zamanım yok" dalında "Haftada 1 kısa
 *    oturum" seçilirse ({@see EngagementFlowService::zamanHaftadaBirSecildi()}) bu AYNI
 *    alana doğrudan yazılır — anket cevabı varsa üzerine yazılarak güncel beyan kazanır.
 * 3. 72 saat yanıtsızlık kontrolü (bkz. {@see ResponseFollowUpPolicy}): geçmişte gönderilip
 *    hâlâ yanıtsız kalan her (öğrenci, tetikleyici) çifti için hatırlatma gerekip gerekmediği
 *    HER ZAMAN değerlendirilir (bugünün tetikleyicisinden bağımsız). Gerekiyorsa (2026-10-06,
 *    kullanıcı kararı) telefonu olan öğrenciler için GERÇEKTEN bir hatırlatma
 *    ({@see \App\Enum\WhatsAppTemplate::Hatirlatma72Saat}) zamanlanır — haftalık sıklık
 *    sınırının DIŞINDADIR (bkz. {@see \App\Enum\ScheduledMessageKind::Reminder}), ama tam
 *    susturma (`silence_until`) ve "zaten bekleyen bir mesajı var" kontrollerine uyar.
 *
 *    2026-12-27 (kullanıcı kararı): hatırlatmadan sonra 72 saat daha yanıt gelmediğinde
 *    uygulanan TETİKLEYİCİ SUSTURMASI KALDIRILDI — yerini küresel sessizlik kuralı aldı
 *    ({@see \App\Service\DailyTriggerEvaluator} `SESSIZLIK_ESIGI_GUN`). Gerekçe: iki kural da
 *    "yanıt yoksa sus" diyordu, biri 6. günde öteki 7. günde ateşliyordu ve ikincisi
 *    birincisini kapsıyordu. Eskisinin üç kusuru vardı: girdisi `sent_message_log`'du (senaryo
 *    betikleri her koşumda temizliyor), hiçbir testi yoktu, ve YALNIZCA tetikleyici kanalını
 *    kapatıp Günlük Kontrol'ü açık bırakarak jüri oturumu 01'in S3'ündeki asimetriyi
 *    üretiyordu. `reminder_sent_at` KORUNDU — hatırlatmanın iki kez gönderilmesini o engelliyor.
 * 4. Mesaj kararı hesabı (M1 mi yoksa tetikleyicinin kendi varyant mesajı mı, hangi varyant —
 *    bkz. {@see TriggerMessageSelector}, {@see MessageFrequencyPolicy}).
 *
 *    Telefonu OLAN öğrenciler için (2026-10-05, kullanıcı kararı — "haftada 1 gün şu saatte"
 *    tercihinin gerçek bir karşılığı olsun): bu job artık GERÇEK gönderimi HEMEN yapmaz —
 *    {@see self::zamanla()} ile bir {@see \App\Entity\ScheduledMessage} kuyruk kaydı oluşturur,
 *    hedef gün+saati {@see MessageDispatchScheduler} (`observed_days` + tercih/gözlem saati)
 *    belirler. `pending_flow_step`/`recordSent()`/`recordMessageSent()` mutasyonları BURADA
 *    uygulanmaz — gönderim gerçekten BAŞARILI olduğunda {@see \App\Command\DispatchScheduledMessagesCommand}
 *    (ayrı, sık çalışan bir cron) uygular; böylece öğrenci mesajı almadan "yanıt bekleniyor"
 *    durumuna asla girmez. Bir öğrencinin zaten BEKLEYEN (gönderilmemiş) bir kaydı varsa bu job
 *    o öğrenci için o gün hiçbir yeni karar üretmez (bkz. {@see \App\Repository\ScheduledMessageRepository::findStudentIdsWithPending()}
 *    — aksi halde haftalık sıklık sınırı bypass edilirdi, zira sayaç yalnızca GERÇEK gönderimde artar).
 *
 *    Telefonu OLMAYAN öğrenciler (örnek 53k verisinin tamamı) için davranış DEĞİŞMEDİ: M1 dalı
 *    {@see EngagementFlowService::baslatM1()}'i hemen çağırıp `pending_flow_step`'i ANINDA
 *    `ENGEL_BEKLENIYOR`'a set eder (mutasyon her zaman kalıcı — dönem simülasyonu durum
 *    makinesi gerçek gönderim altyapısı olmadan da ilerlemeli); varyant dalında hiçbir mutasyon
 *    yapılmadan sadece loglanır. Sınav Günü fazında
 *    T1-T4/M1 tamamen devre dışı (bunu zaten {@see DailyTriggerEvaluator} sağlıyor — o
 *    günlerde `trigger` herkes için `null`); bunun yerine, hangi sınavın (vize/final —
 *    {@see TriggerMessageCatalog::sinavTuru()}) günü olduğu belirlenip TÜM öğrenciler için
 *    (profil/duruma bakılmaksızın — doküman böyle söylüyor) tek bir "iyi şanslar" kararı
 *    loglanır — bu, zorunlu bilgilendirme kanalıdır (bkz. {@see \App\Enum\MessageChannel}),
 *    sıklık/72-saat kontrollerinden hiçbiri ona uygulanmaz.
 *
 * `docker/php/crontab` üzerinden günlük olarak, Python veri pipeline'ından HEMEN SONRA
 * çalıştırılmalı (bkz. {@see \App\Entity\OgrenciErisimOzeti}'nin docblock'u — T2/T3'ün
 * anlamlı kalması bu sıralamaya bağlı) (bkz. README). GERÇEK WhatsApp gönderimi artık BU job'ta
 * DEĞİL, {@see \App\Command\DispatchScheduledMessagesCommand}'da — o da crontab'da ayrıca, daha
 * sık (15 dakikada bir) çalışır.
 */
#[AsCommand(
    name: 'app:degerlendir-gunluk-tetikleyiciler',
    description: 'Her öğrenci için T1-T4 tetikleyicilerini hesaplar, current_state geçişini uygular ve M1/varyant mesaj kararını loglar.',
)]
class EvaluateDailyTriggersCommand extends Command
{
    /**
     * `current_state=PASİF` için: son erişimden bu yana en az bu kadar gün geçmiş olmalı.
     *
     * KALİBRE EDİLMEMİŞTİR — kategori **H**, kullanıcı kararı 2027-01-01 ("muhakeme yeter").
     * Tam kayıt `reports/degisken_kararlari.md` madde 12; tartışma `method.md` §7.4.
     *
     * BUGÜN HİÇBİR DAVRANIŞA ETKİSİ YOK (ölçüldü, 2027-01-01). `current_state`'i okuyan tek
     * davranışsal yer M1'in yeniden sorulma kapısıdır
     * ({@see \App\Repository\StudentProfileRepository::findStudentIdsWithValidBarrierType()})
     * ve o kapı yalnızca `!= 'AKTİF'` diye bakar. `gecenGun >= 14` olan her öğrencide T2 zaten
     * tetiklenmiştir ({@see DailyTriggerEvaluator::T2_THRESHOLD_DAYS_NORMAL} = 7), yani bu eşik
     * olmasaydı etiket `Yavaslayan` olurdu — **ikisi de `!= AKTİF`.** Ölçüm hattı (`make olcum`)
     * `current_state`'e hiç bakmıyor.
     *
     * KOŞULLU YENİDEN AÇMA: `current_state` analizde SONUÇ DEĞİŞKENİ olarak kullanılırsa
     * ("pasifleşme oranı düştü mü"), 14 bir müdahale parametresi değil **ölçüm tanımı** hâline
     * gelir ve gerekçelendirilmesi zorunlu olur. O durumda `$gecenGun`'ün takvim gününe
     * normalize edilmemesi de düzeltilmelidir: `$today->diff($sonErisim)->days` tam 24 saatlik
     * blok sayar, yani eşik son erişimin SAATİNE göre yarım gün kayar (sessizlik tabanında
     * 2026-12-28'de düzeltilen tuzağın aynısı).
     */
    private const int PASIF_ESIGI_GUN = 14;

    public function __construct(
        private readonly DailyTriggerEvaluator $evaluator,
        private readonly StudentProfileRepository $studentProfileRepository,
        private readonly OgrenciRepository $ogrenciRepository,
        private readonly TriggerMessageSelector $messageSelector,
        private readonly PersonaResolver $personaResolver,
        private readonly MessageFrequencyPolicy $frequencyPolicy,
        private readonly SentMessageLogRepository $sentMessageLogRepository,
        private readonly ResponseFollowUpPolicy $followUpPolicy,
        private readonly TermPhaseRepository $termPhaseRepository,
        private readonly MessageTimePriorityResolver $timePriorityResolver,
        private readonly EngagementFlowService $engagementFlowService,
        private readonly ScheduledMessageRepository $scheduledMessageRepository,
        private readonly MessageDispatchScheduler $dispatchScheduler,
        private readonly OgrenciErisimOzetiRepository $erisimOzetiRepository,
        #[Target('tetikleyici')]
        private readonly LoggerInterface $logger,
        private readonly ClockInterface $saat,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'tarih',
            null,
            InputOption::VALUE_REQUIRED,
            'Değerlendirmenin yapılacağı tarih (Y-m-d), varsayılan: bugün.',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $tarihStr = $input->getOption('tarih');
        $today = (null !== $tarihStr ? new \DateTimeImmutable($tarihStr) : $this->saat->now())->setTime(0, 0);

        $sonuclar = $this->evaluator->evaluateAll($today);
        $tumOgrenciNolar = array_map(static fn (EngagementTriggerResult $s): int => $s->ogrenciNo, $sonuclar);
        // 72 saat hatırlatması için: susturulmuş (silence_until) öğrencilere hatırlatma da
        // gönderilmemeli — "tam susturma" kararına bilerek saygı duyar.
        $susturulduByOgrenciNo = array_combine(
            array_map(static fn (EngagementTriggerResult $s): int => $s->ogrenciNo, $sonuclar),
            array_map(static fn (EngagementTriggerResult $s): bool => $s->susturuldu, $sonuclar),
        );

        $io->note('Öğrenci profilleri kontrol ediliyor (eksikler varsayılanla oluşturuluyor)...');
        $this->studentProfileRepository->ensureProfilesExist($tumOgrenciNolar);

        // --- current_state geçişi -----------------------------------------------------
        $ogrenciNolarByState = [];
        foreach ($sonuclar as $sonuc) {
            $yeniDurum = $this->belirleDurum($sonuc);
            if (null !== $yeniDurum) {
                $ogrenciNolarByState[$yeniDurum->value][] = $sonuc->ogrenciNo;
            }
        }
        foreach ($ogrenciNolarByState as $durumDegeri => $ogrenciNolar) {
            $this->studentProfileRepository->bulkSetCurrentState($ogrenciNolar, StudentState::from($durumDegeri), $today);
        }

        // --- Mesaj kararı için ön koşullar ---------------------------------------------
        // current_state geçişi YUKARIDA zaten uygulandı (satır ~164) — bu sorgu bugünün GÜNCEL
        // current_state'ini okur (bkz. findStudentIdsWithValidBarrierType() docblock'u).
        $gecerliBarrierIdleri = array_flip($this->studentProfileRepository->findStudentIdsWithValidBarrierType());
        $bekleyenFlowIdleri = array_flip($this->studentProfileRepository->findStudentIdsWithPendingFlow());
        // Zaten BEKLEYEN (gönderilmemiş) bir ScheduledMessage'ı olan öğrenciler — bugün onlar
        // için yeni bir karar üretilmez (bkz. ScheduledMessage'ın docblock'u: observed_days
        // hedef günü ilerideyse, aradaki her gecelik koşu aynı tetikleyici için ayrı bir kayıt
        // daha eklerdi, haftalık sıklık sınırı bypass edilirdi).
        $zamanlanmisBekleyenIdler = array_flip($this->scheduledMessageRepository->findStudentIdsWithPending());
        $aktifFaz = $this->evaluator->aktifFaz($today);
        $sinavGunuMu = Phase::SinavGunu === $aktifFaz;

        // FAZ SINIRI YENİDEN DENEMESİ (2026-12-27, `sessizlik-tasarimi-taslak.md` §1.5):
        // yayını kapanmış öğrenciye, sınav öncesi fazına girişte TEK bir tetikleyici denenir.
        // "Tek" koşulu fazın başlangıcından beri gönderim olup olmamasıyla sağlanıyor — ayrı
        // bir sayaç/bayrak tutulmuyor, durum türetiliyor (projenin current_state/susturma
        // yaklaşımıyla aynı). Yanıt gelmezse bir sonraki gece aynı kontrol "zaten gönderildi"
        // der ve yayın hemen yeniden kapanır; yeni bir 7 günlük süre BEKLENMEZ.
        $fazDenemesiPenceresi = true === $aktifFaz?->sinavOncesiMi()
            ? $this->termPhaseRepository->aktifFazBaslangici(DailyTriggerEvaluator::TERM_ID, $today)
            : null;
        $sonProaktifByStudent = null !== $fazDenemesiPenceresi
            ? $this->scheduledMessageRepository->findLatestSentAtByStudent($tumOgrenciNolar)
            : [];
        $fazUygunMu = null === $aktifFaz || Phase::Normal === $aktifFaz;

        // --- Persona (yaş × ton): mesaj metni seçiminde kullanılmak üzere toplu çekilir --
        // (Sınav Günü bloğu da telefonu olan öğrencileri bulmak için buna ihtiyaç duyuyor,
        // bu yüzden normalde daha aşağıda yapılan bu sorgu buraya taşındı.)
        $ogrencilerByNo = $this->ogrenciRepository->findIndexedByOgrenciNolar($tumOgrenciNolar);

        $sinavGunuIyiSanslarSayisi = 0;
        if ($sinavGunuMu) {
            $sinavTuru = TriggerMessageCatalog::sinavTuru($today);

            if (null === $sinavTuru) {
                // term_phases'te Sınav Günü fazı var ama sabit tarih aralıklarımızla (bkz.
                // TriggerMessageCatalog::sinavTuru) eşleşmiyor — yeni dönem/tarih eklenmiş
                // olabilir, ikisi senkron tutulmalı.
                $io->warning('Bugün Sınav Günü fazında ama hangi sınav (vize/final) olduğu TriggerMessageCatalog::sinavTuru() ile eşleşmedi — tarih aralıkları güncel değil olabilir.');
            } else {
                // Doküman: "tüm öğrencilere, profil veya duruma bakılmaksızın iletilir" —
                // silence_until/current_state/last_barrier_type hiçbiri kontrol edilmez. Metin
                // artık iki eksende değişiyor (persona + dönem boyunca hiç etkileşimi olup
                // olmadığı, bkz. TriggerMessageCatalog::sinavGunuMesaji() docblock'u — kullanıcı
                // kararı 2026-10-10), bu yüzden tek bir özet log yerine öğrenci bazlı logluyoruz.
                $kumulatifByOgrenciNo = array_combine(
                    array_map(static fn (EngagementTriggerResult $s): int => $s->ogrenciNo, $sonuclar),
                    array_map(static fn (EngagementTriggerResult $s): int => $s->donemKumulatifErisimSayisi, $sonuclar),
                );
                $sinavGunuIyiSanslarSayisi = count($tumOgrenciNolar);

                // Telefonu olan öğrenciler için (2026-10-07, kullanıcı kararı — T1-T4/M1'deki
                // AYNI desen) gerçek gönderim artık ScheduledMessage üzerinden zamanlanıyor.
                // Zaten bekleyen bir mesajı olanlar atlanır (findStudentIdsWithPending() aynı
                // genel kontrolü diğer tüm akışlarla paylaşıyor — bkz. proje notları, 2026-10-10
                // bulgusu: bu, zorunlu/koşulsuz bu mesajı da bloke edebiliyor, bilinçli bir
                // tasarım kararı değil, kullanıcıya açık bırakıldı).
                foreach ($tumOgrenciNolar as $ogrenciNo) {
                    if (isset($zamanlanmisBekleyenIdler[$ogrenciNo])) {
                        continue;
                    }

                    // 2026-10-22 (gerçek bir OOM ile bulunan bug, düzeltildi): telefon kontrolü
                    // BİLEREK `find()`'DAN ÖNCE yapılıyor -- aksi halde telefonu olmayan ~53k
                    // öğrencinin HER BİRİ için gereksiz yere StudentProfile hydrate edilirdi
                    // (aynı sınıf bug, bkz. Günlük Kontrol bloğundaki 2026-10-20 notu; bu blok
                    // o düzeltmeyi almamıştı çünkü yalnızca Sınav Günü'nde çalışır).
                    $ogrenci = $ogrencilerByNo[$ogrenciNo] ?? null;
                    $telefon = $ogrenci['telefonNumarasi'] ?? null;

                    if (null === $telefon || null === $ogrenci) {
                        continue;
                    }

                    $profil = $this->studentProfileRepository->find($ogrenciNo);
                    if (null === $profil) {
                        continue;
                    }

                    $persona = $this->personaHesapla($ogrenci);
                    $etkilesimVar = ($kumulatifByOgrenciNo[$ogrenciNo] ?? 0) > 0;
                    $sinavGunuMesaji = TriggerMessageCatalog::sinavGunuMesaji($sinavTuru, $etkilesimVar, $persona);

                    $ad = $ogrenci['ad'] ?? '';
                    $this->logger->info('Sınav günü "iyi şanslar" mesajı zamanlandı', [
                        'ogrenciNo' => $ogrenciNo,
                        'sinavTuru' => $sinavTuru,
                        'etkilesimVar' => $etkilesimVar,
                        'persona' => $persona->value,
                        'sablon' => $sinavGunuMesaji['sablon']->metaAdiPersonaIcin($persona),
                    ]);
                    $this->zamanla(
                        ScheduledMessageKind::SinavGunu,
                        $ogrenciNo,
                        null,
                        null,
                        $sinavGunuMesaji['sablon']->metaAdiPersonaIcin($persona),
                        [$ad],
                        str_replace('{ad}', $ad, $sinavGunuMesaji['metin']),
                        $telefon,
                        $persona,
                        $profil,
                        $aktifFaz,
                        $today,
                    );
                    $zamanlanmisBekleyenIdler[$ogrenciNo] = true;
                }
            }

            $io->note(sprintf(
                'Bugün Sınav Günü (%s) — T1-T4/M1 tamamen devre dışı. Tek yönlü "iyi şanslar" mesajı %d öğrenci için hesaplandı/loglandı; telefonu olanlar için gerçekten zamanlandı.',
                $sinavTuru ?? 'tür belirlenemedi',
                count($tumOgrenciNolar),
            ));
        }

        // --- Haftalık sıklık üst sınırı için toplu ön veri (Bölüm 4) --------------------
        $tetiklenenOgrenciNolar = array_values(array_map(
            static fn (EngagementTriggerResult $s): int => $s->ogrenciNo,
            array_filter($sonuclar, static fn (EngagementTriggerResult $s): bool => !$s->susturuldu && null !== $s->trigger),
        ));
        $siklikBilgileri = $this->studentProfileRepository->findFrequencyInfoFor($tetiklenenOgrenciNolar);

        // --- Etkin mesaj saati (bilgi amaçlı, bkz. sınıf docblock'u) -- yalnızca gözlem
        // kolonu olan bir fazdaysak anlamlı (Phase::SinavGunu veya aktifFaz=null'da hesaplanmaz).
        $mesajZamaniBilgileri = (null !== $aktifFaz && Phase::SinavGunu !== $aktifFaz)
            ? $this->studentProfileRepository->findMessageTimeInfoFor($tetiklenenOgrenciNolar, $aktifFaz)
            : [];

        // --- 72 saat yanıtsızlık: hatırlatma/sessize alma için toplu son gönderim verisi -
        // Tüm işlenen öğrenciler için (yalnızca bugün tetiklenenler değil — bir hatırlatma,
        // bugün o tetikleyici yeniden ateşlenmese bile gerekebilir).
        $sonGonderimler = $this->sentMessageLogRepository->findLatestPerStudentAndTrigger($tumOgrenciNolar);

        // --- Sayaçlar + tetikleyici loglama + mesaj kararı -----------------------------
        $sayaclar = [
            'sinav_gunu_iyi_sanslar' => $sinavGunuIyiSanslarSayisi,
            'T1' => 0, 'T2' => 0, 'T3' => 0, 'T4' => 0,
            'tetiklenmedi' => 0, 'susturuldu' => 0, 'yayin_kapali' => 0, 'faz_denemesi' => 0, 'siklik_sinirinda' => 0,
            'm1_uygun' => 0, 'varyant_secildi' => 0, 'hatirlatma_gerekli' => 0, 'hatirlatma_zamanlandi' => 0,
            'zamanlanmis_bekliyor' => 0, 'vetolu_gun_atlandi' => 0, 'doz_yok_atlandi' => 0,
            'gunluk_kontrol_sapma' => 0, 'sapma_bayati_kapatildi' => 0,
            'gunluk_kontrol_duz' => 0, 'gunluk_kontrol_ovgu' => 0,
        ];

        // 2026-10-19 (kullanıcı kararı): Günlük kontrol kanalı (hatırlatma/övgü), bugün
        // GERÇEKTEN bir trigger-kaynaklı (M1/Variant) mesaj zamanlanan öğrencilere gitmemeli —
        // aşağıdaki iki yerde (M1 ve Variant zamanlama noktaları) doldurulur.
        $tetikleyiciGonderilenIdler = [];

        // --- 72 saat: hatırlatma gereken (öğrenci, tetikleyici) çiftlerini zamanla -------
        // Bugünün tetikleyici sonucundan bağımsız — geçmişte gönderilmiş, hâlâ yanıtsız kalan
        // her mesaj için ayrı ayrı değerlendirilir. Haftalık sıklık sınırının DIŞINDADIR
        // (zorunlu bilgilendirme gibi, bkz. ScheduledMessageKind::Reminder docblock'u) — ama
        // tam susturma (silence_until) ve "zaten bekleyen bir mesajı var" kontrollerine uyar.
        foreach ($sonGonderimler as $ogrenciNo => $tetikleyicilerdekiSonKayit) {
            if ($susturulduByOgrenciNo[$ogrenciNo] ?? false) {
                continue;
            }

            foreach ($tetikleyicilerdekiSonKayit as $sonKayit) {
                if (!$this->followUpPolicy->hatirlatmaGerekiyorMu($sonKayit, $today)) {
                    continue;
                }

                ++$sayaclar['hatirlatma_gerekli'];
                $this->logger->info('72 saat yanıtsızlık — hatırlatma gerekli', [
                    'ogrenciNo' => $ogrenciNo,
                    'trigger' => $sonKayit->getTrigger()->value,
                    'gonderimTarihi' => $sonKayit->getSentAt()->format('Y-m-d H:i:s'),
                ]);

                if (isset($zamanlanmisBekleyenIdler[$ogrenciNo])) {
                    continue;
                }

                $ogrenci = $ogrencilerByNo[$ogrenciNo] ?? null;
                $telefon = $ogrenci['telefonNumarasi'] ?? null;

                if (null === $telefon || null === $ogrenci) {
                    // Telefonu olmayan öğrenciler için gerçek gönderim altyapısı yok (bkz.
                    // proje notları) — yalnızca yukarıdaki log ile bilgi amaçlı kalır. Kontrol
                    // BİLEREK find()'dan ÖNCE (bkz. Günlük Kontrol bloğundaki 2026-10-20 notu).
                    continue;
                }

                $persona = $this->personaHesapla($ogrenci);
                $profil = $this->studentProfileRepository->find($ogrenciNo);

                if (null === $profil) {
                    continue;
                }

                $this->zamanla(
                    ScheduledMessageKind::Reminder,
                    $ogrenciNo,
                    $sonKayit->getTrigger(),
                    null,
                    WhatsAppTemplate::Hatirlatma72Saat->metaAdiPersonaIcin($persona),
                    [$ogrenci['ad'] ?? ''],
                    EngagementFlowMessages::hatirlatma72Saat($ogrenci['ad'] ?? '', $persona),
                    $telefon,
                    $persona,
                    $profil,
                    $aktifFaz,
                    $today,
                    $sonKayit->getId(),
                );
                ++$sayaclar['hatirlatma_zamanlandi'];
                $zamanlanmisBekleyenIdler[$ogrenciNo] = true;
            }
        }

        /** @var list<array{ogrenciNo: int, trigger: EngagementTrigger}> $varyantGerekenler */
        $varyantGerekenler = [];

        foreach ($sonuclar as $sonuc) {
            if ($sonuc->susturuldu) {
                ++$sayaclar['susturuldu'];
                continue;
            }

            // Küresel sessizlik (2026-12-27): `susturuldu`'dan AYRI sayılıyor — biri öğrencinin
            // istediği sessizlik, öteki sistemin kapattığı yayın. Ayrım ölçümde gerekli
            // (bkz. EngagementTriggerResult::$yayinKapali).
            //
            // TEK İSTİSNA faz sınırı denemesi: sınav öncesi fazına girildiyse ve bu öğrenciye o
            // fazın başlangıcından beri hiç proaktif mesaj gitmediyse BİR deneme hakkı vardır.
            // Günlük Kontrol kanalı bu hakka dahil DEĞİL — aşağıdaki döngü `yayinKapali`'ya
            // koşulsuz bakar, yani kanal ancak öğrenci yanıt verip sayacı sıfırlayınca açılır.
            if ($sonuc->yayinKapali) {
                $sonProaktif = $sonProaktifByStudent[$sonuc->ogrenciNo] ?? null;
                // `findLatestSentAtByStudent()` DateTimeImmutable döndürüyor (dizgi değil) —
                // bu satır önce `new DateTimeImmutable($sonProaktif)` diyordu ve
                // `DonemSimulasyonuTest` TypeError ile yakaladı.
                $fazDenemesiUygun = null !== $fazDenemesiPenceresi
                    && (null === $sonProaktif || $sonProaktif < $fazDenemesiPenceresi);

                if (!$fazDenemesiUygun) {
                    ++$sayaclar['yayin_kapali'];
                    continue;
                }

                ++$sayaclar['faz_denemesi'];
                $this->logger->info('Yayın kapalı ama faz sınırı denemesi hakkı var — tek tetikleyici deneniyor.', [
                    'ogrenciNo' => $sonuc->ogrenciNo,
                    'faz' => $aktifFaz?->value,
                    'fazBaslangici' => $fazDenemesiPenceresi->format('Y-m-d'),
                ]);
            }

            if (null === $sonuc->trigger) {
                ++$sayaclar['tetiklenmedi'];
                continue;
            }

            ++$sayaclar[$sonuc->trigger->value];
            $this->logger->info('Günlük tetikleyici', [
                'ogrenciNo' => $sonuc->ogrenciNo,
                'trigger' => $sonuc->trigger->value,
            ]);

            // 2026-10-19 (kullanıcı kararı): tetikleyici sıklığı artık `weekly_hours_available`'dan
            // bağımsız, SABİT haftada-1 (bkz. MessageFrequencyPolicy docblock'u).
            //
            // 2026-10-20 (kullanıcı kararı, gerçek bir bug'dan bulundu): ham `messagesSentThisWeek`
            // sütunu OKUMA anında hafta-farkındalıksız kullanılırsa, haftanın son günü (örn.
            // Pazar) mesaj alan bir öğrenci yeni hafta başladıktan SONRA bile (sayaç sadece bir
            // SONRAKİ gerçek gönderimde sıfırlandığı için) KALICI olarak sıklık sınırında
            // kilitlenebiliyordu — bkz. StudentProfile::haftalikMesajSayisi()'nin docblock'u. Bu
            // sayede sıfır kalmayan ama BAYAT olan değer burada OKUMA anında da düzeltiliyor
            // (aynı `'o-W'` karşılaştırması, `recordMessageSent()`'in YAZMA anında yaptığıyla
            // birebir aynı).
            $siklik = $siklikBilgileri[$sonuc->ogrenciNo] ?? ['messagesSentThisWeek' => 0, 'lastMessageSentAt' => null];
            $ayniHaftaMi = null !== $siklik['lastMessageSentAt']
                && (new \DateTimeImmutable($siklik['lastMessageSentAt']))->format('o-W') === $today->format('o-W');
            $buHaftaGonderilen = $ayniHaftaMi ? $siklik['messagesSentThisWeek'] : 0;

            if (!$this->frequencyPolicy->siklikUygunMu($buHaftaGonderilen)) {
                ++$sayaclar['siklik_sinirinda'];
                $this->logger->info('Haftalık sıklık sınırı nedeniyle ertelendi', [
                    'ogrenciNo' => $sonuc->ogrenciNo,
                    'trigger' => $sonuc->trigger->value,
                ]);
                continue;
            }

            if (isset($zamanlanmisBekleyenIdler[$sonuc->ogrenciNo])) {
                ++$sayaclar['zamanlanmis_bekliyor'];
                $this->logger->info('Öğrencinin zaten bekleyen (gönderilmemiş) bir zamanlanmış mesajı var, bugün yeni karar üretilmedi.', [
                    'ogrenciNo' => $sonuc->ogrenciNo,
                    'trigger' => $sonuc->trigger->value,
                ]);
                continue;
            }

            // VETOLU GÜN KAPISI (2026-12-31, İP-D2 / TODO Z14): öğrenci bu günü anket Soru 6'da
            // "ders çalışmam mümkün değil" diye işaretlediyse T1–T4 BUGÜN zamanlanmaz.
            //
            // ÖTELENMEZ, ATLANIR — ve ikisi AYNI SONUCU verir: tetikleyiciler her gece sıfırdan
            // hesaplanıyor (`belirleDurum()` önceki durumdan bağımsız) ve atlanan tetikleyici
            // haftalık sayacı TÜKETMİYOR, `sent_message_log`'a satır yazmıyor. Dolayısıyla
            // koşul hâlâ geçerliyse tetikleyici o haftanın İLK UYGUN GÜNÜNDE kendiliğinden
            // düşer. Form en fazla 6 gün veto verdiği için her haftada en az bir uygun gün
            // GARANTİ; T4'ün kontrol penceresi de tam bir hafta (hafta 4/8/12), yani kontrol
            // noktası kaçmaz.
            //
            // NİÇİN İLERİ TARİHLİ KUYRUK SATIRI YAZMIYORUZ: kuyrukta `target_at <= NOW()` olan
            // satır sorgusuz gönderiliyor, bayatlık muhafızı YOK — jeton yenilendiğinde 5 gün
            // gecikmiş bir mesaj bu yüzden öğrencinin telefonuna gitti (CLAUDE.md'de kural).
            // Pazartesi "bir süredir görünmüyorsun" diye hesaplanan bir mesajı çarşambaya
            // ertelemek, aradaki erişimi hiç görmeden eski gerekçeyle göndermek olurdu.
            //
            // KABUL EDİLEN SONUÇ: öğrenci bu arada erişirse koşul ortadan kalkar ve mesaj HİÇ
            // gitmez. Doğru davranış budur, ama ölçümde "koşul hiç sağlanmadı" vakasından
            // ayırt edilemez — bu yüzden sayaç tutuluyor ve tezde raporlanıyor.
            //
            // KAPSAM: yalnızca M1/Variant (T1–T4) ve Günlük Kontrol. `Reminder` (72 saatlik
            // çapası var) ve `SinavGunu` (öğrenci çalışmaya değil SINAVA uğurlanıyor) veto
            // DIŞINDA — form cümlesi de buna göre daraltıldı ("ders çalışma hatırlatması").
            $vetoProfili = $this->studentProfileRepository->find($sonuc->ogrenciNo);
            if (null !== $vetoProfili && $this->dispatchScheduler->vetoluMu($vetoProfili, $today)) {
                ++$sayaclar['vetolu_gun_atlandi'];
                $this->logger->info('Öğrencinin vetolu günü — tetikleyici bugün zamanlanmadı, ertesi gece yeniden değerlendirilecek.', [
                    'ogrenciNo' => $sonuc->ogrenciNo,
                    'trigger' => $sonuc->trigger->value,
                    'gun' => $today->format('Y-m-d'),
                    'veto' => $vetoProfili->getCalisilamayanGunler(),
                ]);
                continue;
            }

            $m1Uygun = $fazUygunMu
                && in_array($sonuc->trigger, [EngagementTrigger::T2, EngagementTrigger::T3, EngagementTrigger::T4], true)
                && !isset($gecerliBarrierIdleri[$sonuc->ogrenciNo])
                && !isset($bekleyenFlowIdleri[$sonuc->ogrenciNo]);

            if ($m1Uygun) {
                ++$sayaclar['m1_uygun'];
                // Ogrenci kaydı eksikse (tutarsız veri) persona hesaplanamaz — bu durumda M1
                // metni de üretilemez (ton artık persona'ya bağlı, bkz. proje kararı 2026-10-04),
                // $m1Sonuc null kalır; M1 KARARININ kendisi (sayaç, pending_flow_step hariç) bundan
                // etkilenmez, yalnızca metin/şablon alanları loglanamaz.
                $ogrenci = $ogrencilerByNo[$sonuc->ogrenciNo] ?? null;
                $persona = null !== $ogrenci ? $this->personaHesapla($ogrenci) : null;
                $profil = $this->studentProfileRepository->find($sonuc->ogrenciNo);
                $telefon = $ogrenci['telefonNumarasi'] ?? null;

                // Telefonu olan öğrenciler (2026-10-04, kullanıcı kararı — varyant dalıyla
                // simetrik; 2026-10-05 güncellemesi: artık ANINDA değil, ScheduledMessage
                // üzerinden GERÇEK gönderim zamanına ({@see MessageDispatchScheduler}) kadar
                // ERTELENİR): `baslatM1()` BURADA ÇAĞRILMAZ — pending_flow_step'e henüz
                // dokunulmaz, aksi halde öğrenci mesajı almadan "yanıt bekleniyor" durumuna
                // girerdi. Mutasyon yalnızca {@see \App\Command\DispatchScheduledMessagesCommand}
                // gönderim BAŞARILI olduktan SONRA uygular. Telefonu olmayan öğrenciler (örnek
                // 53k verisinin tamamı) için davranış DEĞİŞMEDİ: `baslatM1()` hemen çağrılır,
                // mutasyon her zaman kalıcı (dönem simülasyonu için kasıtlı — gerçek gönderim
                // altyapısı olmasa da durum makinesi ilerlemeli).
                $m1Sonuc = null;
                if (null !== $profil && null !== $ogrenci && null !== $persona) {
                    if (null !== $telefon) {
                        $m1Sonuc = new FlowOutcome(
                            EngagementFlowMessages::m1($ogrenci['ad'] ?? '', $sonuc->trigger, $persona),
                            FlowStep::EngelBekleniyor,
                            EngagementFlowService::m1Sablonu($sonuc->trigger),
                        );
                        $this->zamanla(
                            ScheduledMessageKind::M1,
                            $sonuc->ogrenciNo,
                            $sonuc->trigger,
                            null,
                            $m1Sonuc->template->metaAdiPersonaIcin($persona),
                            [$ogrenci['ad'] ?? ''],
                            $m1Sonuc->message,
                            $telefon,
                            $persona,
                            $profil,
                            $aktifFaz,
                            $today,
                        );
                        $tetikleyiciGonderilenIdler[$sonuc->ogrenciNo] = true;
                    } else {
                        $m1Sonuc = $this->engagementFlowService->baslatM1($profil, $ogrenci['ad'] ?? '', $sonuc->trigger, $persona);
                    }
                }

                $this->logger->info('M1 gönderime uygun', [
                    'ogrenciNo' => $sonuc->ogrenciNo,
                    'trigger' => $sonuc->trigger->value,
                    // M1 yalnızca T2/T3/T4'ten tetiklenir (T1 asla) — aynı öncelik sınıflaması
                    // burada da geçerli, varyant mesajlarıyla aynı mantıkla loglanır.
                    'oncelik' => $this->frequencyPolicy->oncelik($sonuc->trigger)->name,
                    'persona' => $persona?->value,
                    'etkinMesajSaati' => $this->etkinMesajSaati($mesajZamaniBilgileri[$sonuc->ogrenciNo] ?? null),
                    'metin' => $m1Sonuc?->message,
                    'sablon' => $m1Sonuc?->template->metaAdiPersonaIcin($persona),
                    'zamanlandi' => null !== $telefon,
                ]);
                continue;
            }

            // M1 uygulanmıyor (T1 zaten hiç uygulanmaz, ya da barrier zaten biliniyor/flow
            // bekliyor) — tetikleyicinin kendi (faza göre) varyant mesajı devreye girer.
            $varyantGerekenler[] = ['ogrenciNo' => $sonuc->ogrenciNo, 'trigger' => $sonuc->trigger];
        }

        // `baslatM1()`'in yukarıda yaptığı `pending_flow_step` mutasyonlarını (entity üzerinde,
        // ORM ile) kalıcı hale getirir — bu komutun diğer tüm yazma işlemleri (bulkSetCurrentState,
        // ensureProfilesExist) kasıtlı olarak ham SQL kullanıp bu flush'tan bağımsızdır.
        $this->studentProfileRepository->getEntityManager()->flush();

        // --- Varyant seçimi: T4 için norm uygunluk kontrolü gereken alanları toplu çek --
        $t4OgrenciNolari = array_values(array_map(
            static fn (array $v): int => $v['ogrenciNo'],
            array_filter($varyantGerekenler, static fn (array $v): bool => EngagementTrigger::T4 === $v['trigger']),
        ));
        $t4ProfilAlanlari = $this->studentProfileRepository->findEnrollmentMotivationAndSocialOptInFor($t4OgrenciNolari);

        foreach ($varyantGerekenler as $v) {
            $alanlar = $t4ProfilAlanlari[$v['ogrenciNo']] ?? ['enrollmentMotivation' => null, 'socialComparisonOptin' => null];

            $varyant = $this->messageSelector->chooseVariant(
                $v['ogrenciNo'],
                $v['trigger'],
                $aktifFaz,
                null !== $alanlar['enrollmentMotivation'] ? EnrollmentMotivation::from($alanlar['enrollmentMotivation']) : null,
                null !== $alanlar['socialComparisonOptin'] ? SocialComparisonOptin::from($alanlar['socialComparisonOptin']) : null,
            );

            // Persona, varyant SEÇİMİNİ (rotasyon/norm filtresi) etkilemez — yalnızca hangi
            // metnin/şablonun ({@see \App\Service\TriggerMessageVariant::metinIcin()}/`sablon->metaAdiPersonaIcin()`)
            // gönderileceğini belirler (bkz. proje kararı 2026-10-04: "tonlama benim için önemli").
            $ogrenci = $ogrencilerByNo[$v['ogrenciNo']] ?? null;
            $persona = null !== $ogrenci ? $this->personaHesapla($ogrenci) : null;

            ++$sayaclar['varyant_secildi'];
            $this->logger->info('Tetikleyici varyant mesajı seçildi', [
                'ogrenciNo' => $v['ogrenciNo'],
                'trigger' => $v['trigger']->value,
                'variantNo' => $varyant->variantNo,
                'normIcerikli' => $varyant->normIcerikli,
                'persona' => $persona?->value,
                'metin' => $varyant->metinIcin($persona),
                'sablon' => null !== $persona ? $varyant->sablon->metaAdiPersonaIcin($persona) : null,
                'oncelik' => $this->frequencyPolicy->oncelik($v['trigger'])->name,
                'etkinMesajSaati' => $this->etkinMesajSaati($mesajZamaniBilgileri[$v['ogrenciNo']] ?? null),
            ]);

            $telefon = $ogrenci['telefonNumarasi'] ?? null;
            if (null !== $telefon && null !== $persona) {
                $profil = $this->studentProfileRepository->find($v['ogrenciNo']);
                if (null !== $profil) {
                    $bodyParametreleri = [$ogrenci['ad'] ?? ''];
                    if ($varyant->sinavTuruGerekli) {
                        // `{{2}}` — gerçek Meta parametresi (bkz. proje notları, 2026-10-10
                        // bulgusu: önceden hiç doldurulmuyordu, literal "{sınav}" metni gerçek
                        // şablona gömülüydü). Vize/final ayrımı iş kurallarını etkilemez (bkz.
                        // Phase::sinavOncesiMi()), sadece METNİ belirler.
                        $bodyParametreleri[] = Phase::AraSinavOncesi === $aktifFaz ? 'ara sınav' : 'final';
                    }

                    $this->zamanla(
                        ScheduledMessageKind::Variant,
                        $v['ogrenciNo'],
                        $v['trigger'],
                        $varyant->variantNo,
                        $varyant->sablon->metaAdiPersonaIcin($persona),
                        $bodyParametreleri,
                        $varyant->metinIcin($persona),
                        $telefon,
                        $persona,
                        $profil,
                        $aktifFaz,
                        $today,
                    );
                    $tetikleyiciGonderilenIdler[$v['ogrenciNo']] = true;
                }
            }
        }

        // Yukarıdaki döngünün persist ettiği ScheduledMessage(Variant) kayıtlarını kalıcı hale
        // getirir (M1 dalının flush'ı — satır ~378 — bu döngüden ÖNCE çalıştığı için onları
        // kapsamaz).
        $this->studentProfileRepository->getEntityManager()->flush();

        // --- Günlük kontrol kanalı (hatırlatma/övgü, T1-T4'ten AYRI) -------------------
        // 2026-10-19 (kullanıcı kararı): öğrencinin gözlem gününde ({@see MessageDispatchScheduler::bugunGozlemGunuMu()}),
        // bugün HİÇBİR trigger-kaynaklı mesaj (M1/Variant) zamanlanmadıysa devreye girer.
        // Barrier geçerliliği ({@see \App\Repository\StudentProfileRepository::findStudentIdsWithValidBarrierType()})
        // bu kanalı ETKİLEMEZ — kullanıcı kararı: kapsam dar tutuldu, sadece M1'i bastırıyor.
        // Sınav Günü'nde ({@see $sinavGunuMu}) hiç çalışmaz — o gün tek mesaj zorunlu "iyi
        // şanslar"dır.
        if (!$sinavGunuMu) {
            $erisimOzetleri = $this->erisimOzetiRepository->findByStudentIds($tumOgrenciNolar);
            $sonMesajTarihleri = $this->scheduledMessageRepository->findLatestSentAtByStudent($tumOgrenciNolar);
            $faz = $aktifFaz ?? Phase::Normal;

            foreach ($sonuclar as $sonuc) {
                $ogrenciNo = $sonuc->ogrenciNo;

                if ($sonuc->susturuldu
                    || $sonuc->yayinKapali
                    || isset($tetikleyiciGonderilenIdler[$ogrenciNo])
                    || isset($zamanlanmisBekleyenIdler[$ogrenciNo])
                ) {
                    continue;
                }

                // 2026-10-20 (gerçek bir OOM ile bulunan bug, düzeltildi): telefon/ogrenci
                // kontrolü BİLEREK `find()`'DAN ÖNCE yapılıyor — $ogrencilerByNo zaten
                // bellekte (ek sorgu yok), ama `studentProfileRepository->find()` her
                // çağrıldığında Doctrine'ın UnitOfWork'üne YENİ bir entity kaydediyor ve
                // bunlar HİÇ temizlenmiyor. Eski sıralamada (önce find(), sonra telefon
                // kontrolü) bu, telefonu olmayan ~53k öğrencinin HER BİRİ için gereksiz
                // yere StudentProfile hydrate ediyordu — `php -d memory_limit=1G` ile bile
                // "Allowed memory size exhausted" ile çöküyordu (gerçek 53k koşusunda
                // doğrulandı). Artık SADECE telefonu olan (gerçekte birkaç kişi) öğrenciler
                // için `find()` çağrılıyor.
                $ogrenci = $ogrencilerByNo[$ogrenciNo] ?? null;
                $telefon = $ogrenci['telefonNumarasi'] ?? null;

                if (null === $telefon || null === $ogrenci) {
                    // Telefonu olmayan öğrenciler için (örnek 53k verisi) gerçek gönderim
                    // altyapısı yok — bu kanal onlar için anlamsız, M1/Variant'la aynı gate.
                    continue;
                }

                $profil = $this->studentProfileRepository->find($ogrenciNo);
                $persona = $this->personaHesapla($ogrenci);

                if (null === $profil) {
                    continue;
                }

                // DOZ BEYANI YOKSA BU KANAL BEKLER (2026-12-31, TODO Z6b) — ve sessiz kalmaz.
                //
                // Niçin ayrı sayaç: `bugunGozlemGunuMu()` doz boşken de `false` dönüyor
                // (bkz. {@see MessageDispatchScheduler::kisisellestirilmisGunListesi()}), ama
                // o `false` ile "bugün öğrencinin gözlem günü değil" `false`'u AYNI ŞEY DEĞİL.
                // Birincisi bir BORU HATTI durumudur (anket içe aktarılmadı ya da çözülemedi)
                // ve takılı kalırsa öğrenci dönem boyunca hiç günlük mesaj almaz. Ayrı sayaç
                // olmadan bu, "bugün onun günü değildi" gürültüsünün içinde kaybolurdu.
                if (null === $profil->getWeeklyHoursAvailable()) {
                    ++$sayaclar['doz_yok_atlandi'];
                    $this->logger->warning('Haftalık gün beyanı (YBS anketi Soru 5) yok — Günlük Kontrol kanalı bekliyor, varsayılana düşülmedi.', [
                        'ogrenciNo' => $ogrenciNo,
                        'cozum' => 'app:import-ybs-anketi ile anket yüklenmeli',
                    ]);

                    continue;
                }

                if (!$this->dispatchScheduler->bugunGozlemGunuMu($profil, $faz, $today)) {
                    continue;
                }

                // Övgü/düz seçimi: son gönderilen mesajdan (tür fark etmez) SONRA gerçek
                // erişim oldu mu? Hiç mesaj gönderilmemişse (ilk kez) ve erişim varsa da övgü.
                $sonErisim = $erisimOzetleri[$ogrenciNo]['sonErisimTarihi'] ?? null;
                $sonMesaj = $sonMesajTarihleri[$ogrenciNo] ?? null;
                $erisimVarMi = null !== $sonErisim && (null === $sonMesaj || $sonErisim > $sonMesaj);

                $ad = $ogrenci['ad'] ?? '';

                // ÜÇÜNCÜ VARYANT: SAPMA BİLDİRİMİ (2026-12-31, İP-E). Övgü/düz'ün ÖNÜNE geçer —
                // o ikisi her gözlem gününde tekrarlanıyor, sapma dönem başına en fazla iki kez
                // gidiyor ve zamana duyarlı. Ek mesaj değil, aynı slotun farklı metni.
                //
                // PHP GÖNDERİM ANINDA YENİDEN DOĞRULAR — Python'un bayrağı BAYAT olabilir:
                // öğrenci bayrak yazıldıktan sonra M1 akışından yeniden beyan etmiş olabilir ve
                // gözlem artık uyuşuyor olabilir. Bayat bir bayrakla soru sormak saçma olurdu;
                // uyuşuyorsa durum sessizce kapatılır ve normal varyanta düşülür.
                //
                // İŞ BÖLÜMÜ: Python birim sayısını bilir (eşik), PHP beyanı bilir (karşılaştırma).
                // Python aday işaretler, PHP doğrular. Bkz. {@see \App\Enum\ZamanGuncellemeDurumu}.
                $sapmaBildirimi = false;
                $gozlenenDilim = null;

                if (ZamanGuncellemeDurumu::Onerilecek === $profil->getZamanGuncellemeDurumu()) {
                    $beyan = $profil->getPreferredStudyTime();
                    $gozlenenSaat = $profil->getObservedTimeWindowForPhase($faz);
                    $beyanSaati = $beyan?->baslangicSaati();

                    // Karşılaştırma SAAT üzerinden: PHP dilim sınırlarını bilmez, yalnızca dört
                    // başlangıç saatini bilir (plan §2.1, tuzak T3). Gözlenen kolonda zaten
                    // dilimin başlangıç saati duruyor.
                    if (null !== $beyanSaati && null !== $gozlenenSaat
                        && $beyanSaati->format('H:i') !== $gozlenenSaat->format('H:i')) {
                        $sapmaBildirimi = true;
                        $gozlenenDilim = PreferredStudyTime::fromBaslangicSaati($gozlenenSaat);
                    } else {
                        // Sapma ortadan kalkmış (ya da beyan/gözlem eksik) — öneriyi kapat,
                        // tavan sayacı HARCANMASIN. `flush()` aşağıda `zamanla()` içinde.
                        $profil->sapmaOnerisiniKapat();
                        ++$sayaclar['sapma_bayati_kapatildi'];
                        $this->logger->info('Sapma önerisi bayatlamış (gözlem artık beyanla uyuşuyor) — kapatıldı, soru sorulmadı.', [
                            'ogrenciNo' => $ogrenciNo,
                        ]);
                    }
                }

                if ($sapmaBildirimi && null !== $gozlenenDilim) {
                    $sablon = WhatsAppTemplate::GunlukHatirlatmaSapma;
                    $metin = EngagementFlowMessages::gunlukHatirlatmaSapma(
                        $ad,
                        $gozlenenDilim->value,
                        $profil->getPreferredStudyTime()->value,
                        $persona,
                    );
                    $sablonParametreleri = [$ad, $gozlenenDilim->value, $profil->getPreferredStudyTime()->value];
                    ++$sayaclar['gunluk_kontrol_sapma'];
                } else {
                    $sablon = $erisimVarMi ? WhatsAppTemplate::GunlukHatirlatmaOvgu : WhatsAppTemplate::GunlukHatirlatmaDuz;
                    $metin = $erisimVarMi
                        ? EngagementFlowMessages::gunlukHatirlatmaOvgu($ad, $persona)
                        : EngagementFlowMessages::gunlukHatirlatmaDuz($ad, $persona);
                    $sablonParametreleri = [$ad];
                    ++$sayaclar[$erisimVarMi ? 'gunluk_kontrol_ovgu' : 'gunluk_kontrol_duz'];
                }

                $this->logger->info('Günlük kontrol mesajı zamanlandı', [
                    'ogrenciNo' => $ogrenciNo,
                    'varyant' => $sapmaBildirimi ? 'sapma' : ($erisimVarMi ? 'ovgu' : 'duz'),
                    'persona' => $persona->value,
                    'sablon' => $sablon->metaAdiPersonaIcin($persona),
                ]);

                $this->zamanla(
                    ScheduledMessageKind::GunlukKontrol,
                    $ogrenciNo,
                    null,
                    null,
                    $sablon->metaAdiPersonaIcin($persona),
                    $sablonParametreleri,
                    $metin,
                    $telefon,
                    $persona,
                    $profil,
                    $aktifFaz,
                    $today,
                );
                $zamanlanmisBekleyenIdler[$ogrenciNo] = true;
            }

            $this->studentProfileRepository->getEntityManager()->flush();
        }

        $io->table(
            ['Sonuç', 'Öğrenci sayısı'],
            [
                ['Sınav günü "iyi şanslar" (zorunlu bilgilendirme)', $sayaclar['sinav_gunu_iyi_sanslar']],
                ['T1', $sayaclar['T1']],
                ['T2', $sayaclar['T2']],
                ['T3', $sayaclar['T3']],
                ['T4', $sayaclar['T4']],
                ['Tetiklenmedi', $sayaclar['tetiklenmedi']],
                ['Susturuldu (silence_until) — öğrencinin kendi isteği', $sayaclar['susturuldu']],
                ['Yayın kapalı (küresel sessizlik) — sistemin kararı', $sayaclar['yayin_kapali']],
                ['Faz sınırı denemesi (kapalı yayına tek tetikleyici)', $sayaclar['faz_denemesi']],
                ['Haftalık sıklık sınırında (ertelendi)', $sayaclar['siklik_sinirinda']],
                ['72 saat yanıtsızlık — hatırlatma gerekli', $sayaclar['hatirlatma_gerekli']],
                ['72 saat yanıtsızlık — hatırlatma zamanlandı (telefonu olan)', $sayaclar['hatirlatma_zamanlandi']],
                ['Zamanlanmış (gönderilmemiş) mesajı var — bugün atlandı', $sayaclar['zamanlanmis_bekliyor']],
                ['M1 gönderime uygun (T2/T3/T4 + barrier boş/süresi geçmiş + Normal faz)', $sayaclar['m1_uygun']],
                ['Tetikleyici varyant mesajı seçildi (M1 uygun değil)', $sayaclar['varyant_secildi']],
                ['Günlük kontrol — düz hatırlatma', $sayaclar['gunluk_kontrol_duz']],
                ['Günlük kontrol — övgü', $sayaclar['gunluk_kontrol_ovgu']],
                ['Toplam', count($sonuclar)],
            ],
        );

        return Command::SUCCESS;
    }

    /**
     * Gerçek gönderimi HEMEN yapmaz — {@see \App\Entity\ScheduledMessage} kuyruğuna bir kayıt
     * ekler, hedef gün+saati {@see MessageDispatchScheduler} hesaplar (2026-10-05, kullanıcı
     * kararı: öğrencinin `observed_days`/tercih saatinin gerçekten bir karşılığı olsun).
     * Gerçek HTTP gönderimi ve gönderim-sonrası mutasyonlar (pending_flow_step / recordSent /
     * recordMessageSent) artık {@see \App\Command\DispatchScheduledMessagesCommand}'da.
     *
     * 2026-10-19 (kullanıcı kararı): GÜN seçimi artık SADECE {@see ScheduledMessageKind::GunlukKontrol}
     * için uygulanıyor ({@see MessageDispatchScheduler::hedefZaman()}) — diğer tüm türler
     * (M1/Variant/Reminder/SinavGunu) {@see MessageDispatchScheduler::hedefZamanBugun()} ile
     * HER ZAMAN bugünü hedefler, sadece saat tercihi uygulanır. Sebep: bu türler acil/nadir
     * sinyaller taşıyor (düşüş tespiti, sınav günü, 72 saat yanıtsızlık) — "tercih edilen güne
     * kaydırma" bunları günlerce geciktirebiliyordu (bkz. proje notları).
     */
    private function zamanla(
        ScheduledMessageKind $kind,
        int $ogrenciNo,
        ?EngagementTrigger $trigger,
        ?int $variantNo,
        string $templateMetaName,
        array $bodyParameters,
        string $messageText,
        string $telefon,
        ?Persona $persona,
        StudentProfile $profil,
        ?Phase $aktifFaz,
        \DateTimeImmutable $today,
        ?int $ilgiliSentMessageLogId = null,
    ): void {
        $faz = $aktifFaz ?? Phase::Normal;
        $hedefZaman = ScheduledMessageKind::GunlukKontrol === $kind
            ? $this->dispatchScheduler->hedefZaman($profil, $faz, $today)
            : $this->dispatchScheduler->hedefZamanBugun($profil, $faz, $today);

        $kayit = new ScheduledMessage(
            $ogrenciNo,
            $kind,
            $trigger,
            $variantNo,
            $templateMetaName,
            $bodyParameters,
            $messageText,
            $telefon,
            $persona?->value,
            $hedefZaman,
            $this->saat->now(),
        );

        if (null !== $ilgiliSentMessageLogId) {
            $kayit->setSentMessageLogId($ilgiliSentMessageLogId);
        }

        $this->studentProfileRepository->getEntityManager()->persist($kayit);
    }

    /**
     * `$ogrencilerByNo`'daki ham dizi kaydından (bkz. {@see OgrenciRepository::findIndexedByOgrenciNolar()}
     * docblock'u -- OOM nedeniyle entity değil) Persona hesaplar.
     *
     * 2026-11-03: `cinsiyet` artık persona hesabına girmiyor (bkz. {@see PersonaResolver}
     * docblock'u). Dizi şeklinde alan duruyor — sorgu değişmedi, yalnızca kullanılmıyor.
     *
     * 2026-12-19: `yas` ÖNCELİKLİ girdi oldu, `dogumTarihi` nullable. `new DateTimeImmutable()`
     * doğrudan çağrılamaz — `dogum_tarihi` NULL olan satırda TypeError verirdi (kaynak
     * çıkarımı doğum tarihi vermiyor, bkz. Version20261219140000).
     *
     * @param array{ad: ?string, soyad: ?string, telefonNumarasi: ?string, cinsiyet: string, dogumTarihi: ?string, yas: ?int} $ogrenci
     */
    private function personaHesapla(array $ogrenci): Persona
    {
        $dogumTarihi = null !== ($ogrenci['dogumTarihi'] ?? null)
            ? new \DateTimeImmutable($ogrenci['dogumTarihi'])
            : null;

        return $this->personaResolver->resolveFromAlanlar($ogrenci['yas'] ?? null, $dogumTarihi);
    }

    /**
     * {@see MessageTimePriorityResolver}'ı `findMessageTimeInfoFor()`'un döndürdüğü ham satır
     * üzerinden çağırıp "H:i" formatında döner — bilgi amaçlı log alanı, bkz. sınıf docblock'u.
     * `$bilgi` yoksa (profil bulunamadı) `null` döner.
     *
     * 2026-12-30: imza sadeleşti. Beyan artık `preferred_study_time`'dan okunuyor,
     * `preference_set_at` ve `*_yontem` karara girmiyor (14 günlük deneme penceresi ve
     * 4 saatlik fark eşiği silindi — bkz. resolver docblock'u), `$simdi` gereksizleşti.
     *
     * @param ?array{preferredStudyTime: ?string, observedTime: ?string} $bilgi
     */
    private function etkinMesajSaati(?array $bilgi): ?string
    {
        if (null === $bilgi) {
            return null;
        }

        $etkinSaat = $this->timePriorityResolver->etkinSaatHesapla(
            null !== $bilgi['preferredStudyTime'] ? PreferredStudyTime::from($bilgi['preferredStudyTime']) : null,
            null !== $bilgi['observedTime'] ? new \DateTimeImmutable($bilgi['observedTime']) : null,
        );

        return $etkinSaat?->format('H:i');
    }

    /**
     * current_state FSM: her gün, o günün sinyallerinden doğrudan hesaplanır (önceki durumdan
     * bağımsız) — bu, YENİ → AKTİF → YAVAŞLAYAN/KOHORT_GERİSİNDE → PASİF → AKTİF döngüsünü
     * kendiliğinden gerçekler (sinyaller değiştikçe durum da değişir). `null` dönerse bu
     * öğrencinin durumuna dokunulmaz (yalnızca susturulmuş/ARA_VERMİŞ öğrenciler için).
     */
    private function belirleDurum(EngagementTriggerResult $sonuc): ?StudentState
    {
        if ($sonuc->susturuldu) {
            return null;
        }

        if (null === $sonuc->sonErisimdenGecenGun) {
            return StudentState::Yeni;
        }

        if ($sonuc->sonErisimdenGecenGun >= self::PASIF_ESIGI_GUN) {
            return StudentState::Pasif;
        }

        return match ($sonuc->trigger) {
            EngagementTrigger::T2, EngagementTrigger::T3 => StudentState::Yavaslayan,
            EngagementTrigger::T4 => StudentState::KohortGerisinde,
            default => StudentState::Aktif,
        };
    }
}
