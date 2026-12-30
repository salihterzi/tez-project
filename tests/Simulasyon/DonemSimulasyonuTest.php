<?php

namespace App\Tests\Simulasyon;

use App\Enum\WhatsAppTemplate;
use App\Repository\StudentProfileRepository;
use App\Service\Saat;
use App\Service\WhatsAppClient;
use App\Service\WhatsAppTemplateSender;
use App\Tests\Webhook\CasusWhatsAppClient;
use App\Tests\Webhook\CasusWhatsAppTemplateSender;
use App\Tests\Webhook\SahteSaat;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * DÖNEM SİMÜLASYONU — dönem başından sonuna, gün gün (2026-12-10, kullanıcı kararı).
 *
 * NE YAPAR: 2027-02-23 → 2027-05-30 arasındaki her gün için
 *   1. `ogrenci_erisim_ozeti`'ni O GÜNE KADARKİ erişimlerden yeniden hesaplar (yoksa tetikleyiciler
 *      dönem sonu fotoğrafına bakar ve T2/T3 anlamsızlaşır),
 *   2. saati 02:30'a kurup `app:degerlendir-gunluk-tetikleyiciler --tarih=D` koşturur,
 *   3. kuyruğa satır düştüyse saati o satırın `target_at`'ine (15 dakikalık cron tikine
 *      yuvarlayarak) kurup `app:zamanlanmis-mesajlari-gonder --simdi=…` koşturur,
 *   4. giden mesaja ARKETİP POLİTİKASINA göre yanıt verir — gerçek `POST /webhook/whatsapp`
 *      üzerinden, yani çıkış/oturum sınırı/bildirim dalları da gerçekten çalışır,
 *   5. öğrenci durumunu ve giden/gelen her mesajı not dosyasına yazar.
 *
 * GERÇEK GÖNDERİM YOK — üç katman: test şeması, casus istemciler, `config/services_test.yaml`
 * içindeki `MockHttpClient` + sahte kimlikler.
 *
 * ÖN KOŞUL: `sh test-senaryolari/simulasyon-tohum.sh` (tek öğrencilik tohumu test şemasına atar).
 * Tohum yoksa test ATLANIR, düşmez — koşum sırası dayatmamak için.
 *
 * TEK ÖĞRENCİ, BİLİNÇLİ (kullanıcı kararı): bir kişi kronolojik yürüyüşü ve A1 iddiasını
 * (*"sistem 14 hafta kesintisiz işletilebilir"*) kanıtlamaya yeter. Karşılıklı dışlayan yollar
 * (hiç yanıtlamayan / çıkan / M1'in diğer iki dalı) tek kişide test EDİLEMEZ; onlar için
 * arketip başına birer öğrenci gerekir — sonraki aşama. T4 de bu aşamada tetiklenmez: kohort
 * medyanı tek öğrenciden hesaplanınca öğrenci kendi medyanının %50'sinin altına düşemez.
 */
final class DonemSimulasyonuTest extends WebTestCase
{
    private const string DONEM_BASI = '2027-02-23';
    private const string DONEM_SONU = '2027-05-30';
    private const string NOT_DOSYASI = __DIR__.'/../../test-senaryolari/donem-simulasyonu.md';

    /**
     * Öğrenci numarası → yanıt politikası. ÇEŞİTLİLİK KASITLI: tek bir "işbirlikçi öğrenci"
     * politikası 72 saat hatırlatmasını ve çıkış akışını hiç sınamıyordu (bkz. 2026-12-10
     * koşumunun "SINANMAYANLAR" bölümü).
     *
     *   isbirlikci → butonlara basar, M1 ağacını yürür
     *   sessiz     → hiç yanıt vermez → 72 saat hatırlatması + tetikleyicinin sessize alınması
     *   cikan      → İLK proaktif mesajda "mesaj göndermeyi durdur" yazar → onay → mutlak sessizlik
     */
    private const array POLITIKA = [
        998851 => 'isbirlikci',   // kaydırılmış gerçek desen (ilk tohum)
        990001 => 'sessiz',       // hic_girmeyen
        990002 => 'isbirlikci',   // iki_ardisik_yarilanma
        990003 => 'cikan',        // sinav_oncesi_uyanan
        990004 => 'isbirlikci',   // uzun_sessizlik
        990005 => 'isbirlikci',   // kohort_gerisinde (sosyal karşılaştırma izni Evet)
        990006 => 'sessiz',       // duzenli
    ];

    /**
     * Meta şablon adı deseni → insan okur kanal etiketi. TEK KAYNAK: hem kapsam tablosu hem
     * de gün gün çizelgenin satır cümleleri buradan okuyor (2026-12-11). İki yerde ayrı liste
     * tutmak, 2026-12-10'daki "SINANMAYANLAR" sapmasının aynısını üretirdi.
     *
     * Sıra ÖNEMLİ: `tetikleyici_t2_normal` ile `tetikleyici_t2_sinav` daha seçici oldukları
     * için `tetikleyici_t2_`den önce gelmeli.
     */
    private const array KANAL_ETIKETLERI = [
        'tetikleyici_t1_' => 'T1 (hiç erişim yok)',
        'tetikleyici_t2_normal' => 'T2 Normal (≥7 gün erişim yok)',
        'tetikleyici_t2_sinav' => 'T2 Sınav Öncesi (≥7 gün erişim yok)',
        'tetikleyici_t3_' => 'T3 (iki ardışık haftalık yarılanma)',
        'tetikleyici_t4_' => 'T4 (kohort medyanının %50 altında)',
        'm1_acilis_' => 'M1 engel teşhisi',
        'hatirlatma_72' => '72 saat hatırlatması',
        'sinav_gunu' => 'Sınav Günü (zorunlu kanal)',
        'gunluk_kontrol' => 'Günlük kontrol',
    ];

    private const array PERSONA_ETIKETLERI = [
        'gy' => 'GY (genç)',
        'yy' => 'YY (yetişkin)',
        'iy' => 'İY (ileri yaş)',
    ];

    private KernelBrowser $client;
    private SahteSaat $saat;
    private CasusWhatsAppClient $casusIstemci;
    private CasusWhatsAppTemplateSender $casusSablon;
    private EntityManagerInterface $em;
    private Connection $conn;
    private StudentProfileRepository $profilRepo;
    private Application $uygulama;

    /** @var list<array{gun: string, ogrenci: string, tip: string, aciklama: string, detay: string, cumle: string}> */
    private array $notlar = [];
    private int $wamidSayaci = 0;

    /** @var array<int, array{no: int, tel: string, ad: string}> */
    private array $ogrenciler = [];

    /** Çıkış ifadesini ZATEN yazmış öğrenciler — `cikan` politikası bir kez uygulanır. */
    private array $cikisDenendi = [];

    /** @var array<int, string> öğrenci → son yazılan durum imzası (tekrarları bastırmak için) */
    private array $sonDurum = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        $this->saat = new SahteSaat(self::DONEM_BASI.' 02:30:00');
        $this->casusIstemci = new CasusWhatsAppClient();
        $this->casusSablon = new CasusWhatsAppTemplateSender();

        static::getContainer()->set(Saat::class, $this->saat);
        static::getContainer()->set(WhatsAppClient::class, $this->casusIstemci);
        static::getContainer()->set(WhatsAppTemplateSender::class, $this->casusSablon);

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->conn = $this->em->getConnection();
        $this->profilRepo = static::getContainer()->get(StudentProfileRepository::class);
        $this->uygulama = new Application(self::$kernel);
    }

    public function testDonemBasindanSonunaKadarSimulasyon(): void
    {
        $this->ogrenciler = [];
        foreach ($this->conn->fetchAllAssociative('SELECT ogrenci_no, telefon_numarasi, ad FROM ogrenci ORDER BY ogrenci_no') as $r) {
            $this->ogrenciler[(int) $r['ogrenci_no']] = [
                'no' => (int) $r['ogrenci_no'],
                'tel' => (string) $r['telefon_numarasi'],
                'ad' => (string) $r['ad'],
            ];
        }

        if ([] === $this->ogrenciler) {
            self::markTestSkipped(
                'Tohum yok — önce: sh test-senaryolari/simulasyon-tohum.sh '
                .'ve docker compose exec python python simulasyon_veri_kaydirma.py',
            );
        }

        $this->simulasyonuSifirla();

        $gun = new \DateTimeImmutable(self::DONEM_BASI);
        $son = new \DateTimeImmutable(self::DONEM_SONU);
        $gonderimSayisi = 0;

        while ($gun <= $son) {
            $gunStr = $gun->format('Y-m-d');

            $this->erisimOzetiniGuncelle($gun);
            foreach ($this->ogrenciler as $o) {
                $this->durumuNotEt($gun, $o['no']);
            }

            // 1) Gece kararı (02:30) — tüm öğrenciler için tek koşum, gerçekte de böyle.
            $this->saat->ayarla($gunStr.' 02:30:00');
            $this->komut('app:degerlendir-gunluk-tetikleyiciler', ['--tarih' => $gunStr]);

            // 2) Kuyruğa düşen satırlar — hedef zamanı 15 dakikalık cron tikine yuvarla
            foreach ($this->bekleyenKuyruk() as $kayit) {
                $tik = $this->cronTikiniHesapla(new \DateTimeImmutable((string) $kayit['target_at']));
                $this->saat->ayarla($tik);
                $this->casusSablon->sifirla();
                $this->komut('app:zamanlanmis-mesajlari-gonder', ['--simdi' => $tik->format('Y-m-d H:i:s')]);

                foreach ($this->casusSablon->gonderilenler as $gonderilen) {
                    ++$gonderimSayisi;
                    $ogrenciNo = $this->telefondanOgrenci($gonderilen['to']);
                    $this->not(
                        $gunStr, $ogrenciNo, 'PROAKTİF', $gonderilen['sablon'], 'hedef: '.$tik->format('H:i'),
                        sprintf(
                            'Sistem %s öğrencisine %s kanalından proaktif mesaj gönderdi; %s personasının metni saat %s\'da gitti.',
                            $this->ad($ogrenciNo),
                            self::kanalEtiketi($gonderilen['sablon']),
                            self::personaEtiketi($gonderilen['sablon']),
                            $tik->format('H:i'),
                        ),
                    );
                    $this->yanitVer($gunStr, $ogrenciNo, $gonderilen['sablon'], $tik);
                }
            }

            $gun = $gun->modify('+1 day');
        }

        $this->notlariYaz($gonderimSayisi);

        self::assertGreaterThan(0, $gonderimSayisi, 'dönem boyunca en az bir proaktif mesaj gitmeliydi');
        self::assertNotEmpty($this->notlar);
    }

    // --- simülasyon parçaları -----------------------------------------------------------

    /**
     * Koşumu tohum durumuna döndürür — İDEMPOTENS için ZORUNLU (2026-12-10, ikinci koşumda
     * ortaya çıktı): ilk koşum `last_barrier_type`'ı doldurduğu için ikinci koşumda M1
     * bastırılıyor ve yerine T2'nin kendi varyantı gidiyordu. Yani aynı betik iki farklı
     * çizelge üretiyordu ve not dosyası yeniden üretilemez hâle geliyordu.
     *
     * DAVRANIŞ VERİSİNE DOKUNULMAZ: `materyal_erisim_log` tohumun değişmeyen parçası, burada
     * yalnızca öğrencinin DEĞİŞKEN durumu ve mesaj geçmişi sıfırlanıyor. Tercih alanları
     * tohumdaki değerlere (Sabah / 09:00 / pencere dönem başı) geri çekiliyor — M1 akışı
     * bunları değiştiriyor.
     */
    private function simulasyonuSifirla(): void
    {
        $this->conn->executeStatement('DELETE FROM scheduled_message');
        $this->conn->executeStatement('DELETE FROM sent_message_log');
        $this->conn->executeStatement('DELETE FROM oturum_mesaji');
        $this->conn->executeStatement('DELETE FROM profil_degisiklik_gecmisi');
        $this->conn->executeStatement("DELETE FROM islenen_webhook_mesaji WHERE wamid LIKE 'wamid.test.sim.%'");
        $this->cikisDenendi = [];
        $this->sonDurum = [];

        $this->conn->executeStatement(
            "UPDATE student_profile SET
                current_state = 'YENİ', pending_flow_step = NULL, last_barrier_type = NULL,
                last_barrier_type_set_at = NULL, silence_until = NULL, mesaj_cikisi_at = NULL,
                mesaj_cikisi_kaynagi = NULL, cikis_onayi_bekleniyor_at = NULL,
                tanitim_yaniti_bekleniyor_at = NULL, messages_sent_this_week = 0,
                last_message_sent_at = NULL, daily_message_count = 0, daily_message_at = NULL,
                oturum_id = NULL, oturum_kaynagi = NULL, oturumda_sayi_yazildi = 0,
                akis_tamamlandi_bildirildi = 0, secenek_hatirlatmasi_gonderildi = 0,
                gunluk_sinir_bildirildi_at = NULL, time_barrier_choice = NULL,
                difficulty_barrier_choice = NULL, difficulty_note_text = NULL,
                motivation_barrier_choice = NULL",
        );

        // Anket kolonları öğrenci başına FARKLI ve koşu İÇİNDE değişiyor: M1 Zaman dalı ve
        // "saat tercihi güncelleme" kanalı `preferred_study_time` / `weekly_hours_available`'ı
        // yazıyor. (2026-12-30: `preferred_message_time` kolonu silindi — beyanın tek yetkili
        // kaynağı `preferred_study_time`.) Sabit bir değere çekmek anketi silerdi, hiç
        // dokunmamak ise idempotensi bozuyordu (ölçüm: ikinci koşu 320 → 241 gönderim, tercih
        // saatleri 13:00/19:00 → 09:00'a düşmüştü). Tek doğru kaynak tohumun kendisi:
        // `simulasyon_veri_kaydirma.py` yazdığı satırın anlık görüntüsünü
        // `simulasyon_tohum_profil`'de bırakıyor, buradan geri alıyoruz.
        $tohumVar = (bool) $this->conn->fetchOne(
            "SELECT COUNT(*) FROM information_schema.tables
              WHERE table_schema = DATABASE() AND table_name = 'simulasyon_tohum_profil'",
        );
        self::assertTrue(
            $tohumVar,
            'simulasyon_tohum_profil yok — önce `docker compose exec python python simulasyon_veri_kaydirma.py`',
        );

        $this->conn->executeStatement(
            'UPDATE student_profile p JOIN simulasyon_tohum_profil t ON t.student_id = p.student_id SET
                p.student_term = t.student_term,
                p.weekly_hours_available = t.weekly_hours_available,
                p.preferred_study_time = t.preferred_study_time,
                p.social_comparison_optin = t.social_comparison_optin,
                p.enrollment_motivation = t.enrollment_motivation,
                p.observed_days = t.observed_days,
                p.observed_time_window_normal = t.observed_time_window_normal,
                p.observed_time_window_ara_sinav_oncesi = t.observed_time_window_ara_sinav_oncesi,
                p.observed_time_window_final_oncesi = t.observed_time_window_final_oncesi,
                -- Deneme penceresi (14 gün) dönem başına çekiliyor: tohumda NOW() yazılı ve
                -- o an simülasyon takviminin DIŞINDA, pencere hiç açılmazdı.
                p.preference_set_at = ?',
            [self::DONEM_BASI.' 00:00:00'],
        );
        $this->em->clear();
    }

    /**
     * `ogrenci_erisim_ozeti`'ni `$gun`'e KADARKİ erişimlerden yeniden hesaplar — Python'ın
     * `ogrenci_erisim_ozeti.py` betiğinin yaptığı işin "belirli bir güne göre" hâli. Haftalar
     * dönem başından sayılıyor (bu hafta / geçen hafta / önceki hafta), T3 tam bu üçlüye bakıyor.
     */
    private function erisimOzetiniGuncelle(\DateTimeImmutable $gun): void
    {
        // Pencereler ÜRETİMLE BİREBİR AYNI olmak zorunda (2026-12-11'de hizalandı).
        // `python/ogrenci_erisim_ozeti.py`:
        //     kumulatif    = islem_zamani <  bugun
        //     bu_hafta     = [bugun-7,  bugun)
        //     gecen_hafta  = [bugun-14, bugun-7)
        //     onceki_hafta = [bugun-21, bugun-14)
        // Hepsi YARI AÇIK ve BUGÜNÜ DIŞLIYOR. İlk hâlimde bugün dahil edilmişti; bu, gece
        // 02:30'da henüz gerçekleşmemiş erişimleri `bu_hafta`'ya sayıyordu — geleceği sızdıran
        // bir hata ve `bu_hafta`'yı şişirdiği için T3'ü (iki ardışık yarılanma) bastırıyordu.
        $d = static fn (int $gunOnce): string => $gun->modify(sprintf('-%d days', $gunOnce))->format('Y-m-d');

        $this->conn->executeStatement(
            'UPDATE ogrenci_erisim_ozeti o SET
                o.ilk_erisim_tarihi = (SELECT MIN(islem_zamani) FROM materyal_erisim_log m
                    WHERE m.ogrenci_no = o.student_id AND DATE(m.islem_zamani) <= ?),
                o.son_erisim_tarihi = (SELECT MAX(islem_zamani) FROM materyal_erisim_log m
                    WHERE m.ogrenci_no = o.student_id AND DATE(m.islem_zamani) <= ?),
                o.donem_kumulatif_erisim_sayisi = (SELECT COUNT(*) FROM materyal_erisim_log m
                    WHERE m.ogrenci_no = o.student_id AND DATE(m.islem_zamani) <= ?),
                o.bu_hafta_erisim_sayisi = (SELECT COUNT(*) FROM materyal_erisim_log m
                    WHERE m.ogrenci_no = o.student_id AND DATE(m.islem_zamani) BETWEEN ? AND ?),
                o.gecen_hafta_erisim_sayisi = (SELECT COUNT(*) FROM materyal_erisim_log m
                    WHERE m.ogrenci_no = o.student_id AND DATE(m.islem_zamani) BETWEEN ? AND ?),
                o.onceki_hafta_erisim_sayisi = (SELECT COUNT(*) FROM materyal_erisim_log m
                    WHERE m.ogrenci_no = o.student_id AND DATE(m.islem_zamani) BETWEEN ? AND ?),
                o.guncellenme_tarihi = ?',
            [
                $d(1), $d(1), $d(1),        // kümülatif / ilk / son: bugünden ÖNCE
                $d(7), $d(1),               // bu hafta:     [bugün-7, bugün-1]
                $d(14), $d(8),              // geçen hafta:  [bugün-14, bugün-8]
                $d(21), $d(15),             // önceki hafta: [bugün-21, bugün-15]
                $gun->format('Y-m-d').' 02:00:00',
            ],
        );
    }

    /** Dispatcher 15 dakikada bir koşuyor; hedef zamandan sonraki ilk tik. */
    private function cronTikiniHesapla(\DateTimeImmutable $hedef): \DateTimeImmutable
    {
        $dakika = (int) $hedef->format('i');
        $ileri = (int) (ceil($dakika / 15) * 15) - $dakika;

        return $hedef->modify(sprintf('+%d minutes', $ileri))->setTime(
            (int) $hedef->modify(sprintf('+%d minutes', $ileri))->format('H'),
            (int) $hedef->modify(sprintf('+%d minutes', $ileri))->format('i'),
        );
    }

    /** @return list<array<string, mixed>> */
    private function bekleyenKuyruk(): array
    {
        return $this->conn->fetchAllAssociative(
            'SELECT id, student_id, target_at, template_meta_name FROM scheduled_message
              WHERE sent_at IS NULL ORDER BY target_at',
        );
    }

    /**
     * Arketip yanıt politikası. Proaktif mesaj şablonuna göre bir buton seçer, webhook'a POST
     * eder, sonra REAKTİF zinciri (butonlu her yanıt için) sonuna kadar yürütür.
     *
     * Politika bilinçli olarak tek bir "işbirlikçi öğrenci" profili: M1'de zaman engeli bildirir,
     * haftada 1 oturum + Sabah seçer, tetikleyici seçeneklerinde "iyi gidiyorum" der, 72 saat
     * hatırlatmasına ve günlük kontrole YANIT VERMEZ (sessize alma dalı da sınansın).
     */
    private function yanitVer(string $gunStr, int $ogrenciNo, string $metaSablonAdi, \DateTimeImmutable $an): void
    {
        $politika = self::POLITIKA[$ogrenciNo] ?? 'isbirlikci';

        if ('sessiz' === $politika) {
            $this->not(
                $gunStr, $ogrenciNo, 'yanıt yok', '—', 'politika: sessiz öğrenci',
                sprintf(
                    '%s öğrencisi yanıt vermedi: bu arketip HİÇ yanıt vermeyen öğrenciyi temsil ediyor, böylece 72 saat hatırlatması ve tetikleyicinin kendiliğinden sessize alınması sınanıyor.',
                    $this->ad($ogrenciNo),
                ),
            );

            return;
        }

        // `cikan` politikası: İLK proaktif mesajda çıkış ifadesini yazar. Sonrası mutlak
        // sessizlik olduğu için bir kez uygulanması yeterli.
        if ('cikan' === $politika && !isset($this->cikisDenendi[$ogrenciNo])) {
            $this->cikisDenendi[$ogrenciNo] = true;
            $this->zinciriOyna($gunStr, $ogrenciNo, $an, 'mesaj göndermeyi durdur');

            return;
        }

        $yanit = $this->proaktifYanit($metaSablonAdi);
        if (null === $yanit) {
            $this->not(
                $gunStr, $ogrenciNo, 'yanıt yok', '—', 'politika: '.$metaSablonAdi.' yanıtsız',
                sprintf(
                    '%s öğrencisi bu mesaja yanıt vermedi: %s kanalı bilinçli olarak yanıtsız bırakılıyor (günlük kontrolün butonu URL, webhook\'a sinyal gelmiyor; hatırlatma ve sınav günü mesajları da yanıt beklemiyor).',
                    $this->ad($ogrenciNo),
                    self::kanalEtiketi($metaSablonAdi),
                ),
            );

            return;
        }

        $this->zinciriOyna($gunStr, $ogrenciNo, $an, $yanit);
    }

    /**
     * Bir yanıt gönderir ve giden karşılık BUTONLU olduğu sürece zinciri sürdürür — kapanışa
     * (butonsuz mesaja) kadar. Çıkış onayı da butonlu olduğu için aynı mekanizmayla yürüyor.
     */
    private function zinciriOyna(string $gunStr, int $ogrenciNo, \DateTimeImmutable $an, string $ilkYanit): void
    {
        $this->saat->ayarla($an->modify('+3 minutes'));
        $this->casusIstemci->sifirla();
        $this->mesajGonder($ogrenciNo, $ilkYanit);
        $this->not(
            $gunStr, $ogrenciNo, 'GELEN', $ilkYanit, '',
            sprintf(
                'mesaj göndermeyi durdur' === mb_strtolower($ilkYanit)
                    ? '%s öğrencisi "%s" yazarak mesajları durdurmak istedi; sistem önce ONAY sorusu göndermeli.'
                    : '%s öğrencisi gelen mesaja "%s" karşılığını verdi.',
                $this->ad($ogrenciNo),
                $ilkYanit,
            ),
        );

        $adim = 0;
        while ($this->casusIstemci->sayi() > 0 && ++$adim <= 6) {
            $son = $this->casusIstemci->gonderilenler[$this->casusIstemci->sayi() - 1];
            $this->not(
                $gunStr, $ogrenciNo, 'REAKTİF', mb_substr($son['metin'], 0, 80),
                'butonlar: '.(implode(' · ', $son['butonlar']) ?: '—'),
                sprintf(
                    [] === $son['butonlar']
                        ? 'Sistem %s öğrencisine şablonsuz karşılık gönderdi (24 saatlik yanıt penceresi, Meta şablonu gerekmiyor); mesajda buton olmadığı için konuşma burada KAPANDI.'
                        : 'Sistem %s öğrencisine şablonsuz karşılık gönderdi ve %d seçenek sundu (%s); öğrenci birini seçtiği sürece zincir sürüyor.',
                    $this->ad($ogrenciNo),
                    count($son['butonlar']),
                    implode(', ', $son['butonlar']),
                ),
            );

            if ([] === $son['butonlar']) {
                break;
            }

            $sonraki = $this->reaktifYanit($son['butonlar']);
            $this->saat->ayarla($this->saat->now()->modify('+2 minutes'));
            $this->casusIstemci->sifirla();
            $this->mesajGonder($ogrenciNo, $sonraki);
            $this->not(
                $gunStr, $ogrenciNo, 'GELEN', $sonraki, '',
                sprintf('%s öğrencisi sunulan seçeneklerden "%s" butonuna bastı.', $this->ad($ogrenciNo), $sonraki),
            );
        }
    }

    private function proaktifYanit(string $metaSablonAdi): ?string
    {
        $nokta = WhatsAppTemplate::tryFrom(preg_replace('/_(gy|yy|iy)$/', '', $metaSablonAdi) ?? '');

        return match ($nokta) {
            WhatsAppTemplate::M1AcilisT2, WhatsAppTemplate::M1AcilisT3, WhatsAppTemplate::M1AcilisT4 => 'Zamanım yok',
            WhatsAppTemplate::T1Secenek1, WhatsAppTemplate::T1Secenek2, WhatsAppTemplate::T1Secenek3 => 'Şimdi başla',
            WhatsAppTemplate::T2NormalV1, WhatsAppTemplate::T2NormalV2, WhatsAppTemplate::T2NormalV3,
            WhatsAppTemplate::T3NormalV1, WhatsAppTemplate::T3NormalV2, WhatsAppTemplate::T3NormalV3 => 'İyi, devam ediyorum',
            // SINAV ÖNCESİ varyantları (2026-12-11'de eklendi): T3 yalnızca final öncesi fazında
            // tetiklendi ve politikada karşılığı olmadığı için yanıtsız kalıyordu — kapanış
            // yönlendirmesi (K3) o dalda hiç yürümemişti. Buton metinleri `WhatsAppTemplate`'ten
            // birebir alınmalı: webhook gelen metni butonla EŞLEŞTİREREK yönlendiriyor.
            WhatsAppTemplate::T2SinavOncesiV1, WhatsAppTemplate::T2SinavOncesiV3,
            WhatsAppTemplate::T2SinavOncesiV4 => 'Göz atacağım',
            WhatsAppTemplate::T2SinavOncesiV2 => 'İyi gidiyor',
            WhatsAppTemplate::T3SinavOncesiV1, WhatsAppTemplate::T4SinavOncesiV1,
            WhatsAppTemplate::T4NormalV1Norm => 'Evet',
            WhatsAppTemplate::T3SinavOncesiV2 => 'Konu tekrarı',
            WhatsAppTemplate::T3SinavOncesiV3 => 'Planlı gidiyor',
            WhatsAppTemplate::T4SinavOncesiV2 => 'Evet, netleştirdim',
            WhatsAppTemplate::T4NormalV2Notr => 'Olur',
            // 72 saat hatırlatması ve günlük kontrol BİLEREK yanıtsız (sessize alma dalı sınansın,
            // günlük kontrolün butonu zaten URL — webhook'a sinyal gelmiyor).
            default => null,
        };
    }

    /** @param list<string> $butonlar */
    private function reaktifYanit(array $butonlar): string
    {
        foreach (['Evet, durdur', 'Haftada 1 oturum', 'Sabah', 'Materyale geri dön', 'Evet, geçerli'] as $tercih) {
            if (in_array($tercih, $butonlar, true)) {
                return $tercih;
            }
        }

        return $butonlar[0];
    }

    private function mesajGonder(int $ogrenciNo, string $metin): void
    {
        ++$this->wamidSayaci;
        $wamid = sprintf('wamid.test.sim.%s.%d', bin2hex(random_bytes(6)), $this->wamidSayaci);

        $this->client->request(
            'POST',
            '/webhook/whatsapp',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'entry' => [['changes' => [['value' => ['messages' => [[
                    'from' => $this->ogrenciler[$ogrenciNo]['tel'],
                    'id' => $wamid,
                    'type' => 'button',
                    'button' => ['text' => $metin],
                ]]]]]]],
            ], JSON_THROW_ON_ERROR),
        );
    }

    private function telefondanOgrenci(string $telefon): int
    {
        foreach ($this->ogrenciler as $o) {
            if ($o['tel'] === $telefon) {
                return $o['no'];
            }
        }

        self::fail('Casusa giden telefon hiçbir öğrenciyle eşleşmedi: '.$telefon);
    }

    private function durumuNotEt(\DateTimeImmutable $gun, int $ogrenciNo): void
    {
        $this->em->clear();
        $satir = $this->conn->fetchAssociative(
            'SELECT p.current_state, p.pending_flow_step, p.silence_until, p.last_barrier_type,
                    p.messages_sent_this_week, p.preferred_study_time, p.mesaj_cikisi_at,
                    o.bu_hafta_erisim_sayisi bu, o.gecen_hafta_erisim_sayisi gecen,
                    o.onceki_hafta_erisim_sayisi onceki, o.donem_kumulatif_erisim_sayisi kum,
                    DATE(o.son_erisim_tarihi) son_erisim
               FROM student_profile p LEFT JOIN ogrenci_erisim_ozeti o ON o.student_id = p.student_id
              WHERE p.student_id = ?',
            [$ogrenciNo],
        );

        if (false === $satir) {
            return;
        }

        $aciklama = sprintf(
            'erişim: bu %s / geçen %s / önceki %s · kümülatif %s · son %s',
            $satir['bu'] ?? '-', $satir['gecen'] ?? '-', $satir['onceki'] ?? '-',
            $satir['kum'] ?? '-', $satir['son_erisim'] ?? 'yok',
        );
        $detay = sprintf(
            '%s · adım %s · engel %s · haftalık %s · dilim %s · susturma %s%s',
            $satir['current_state'] ?? '-',
            $satir['pending_flow_step'] ?: '—',
            $satir['last_barrier_type'] ?: '—',
            $satir['messages_sent_this_week'] ?? '-',
            $satir['preferred_study_time'] ?? '-',
            $satir['silence_until'] ?: '—',
            $satir['mesaj_cikisi_at'] ? ' · ÇIKIŞ' : '',
        );

        // Aynı durum her gün tekrar yazılmasın — öğrenci başına imza tutuluyor.
        $imza = $aciklama.'|'.$detay;
        if (($this->sonDurum[$ogrenciNo] ?? null) === $imza) {
            return;
        }
        $this->sonDurum[$ogrenciNo] = $imza;

        $this->not($gun->format('Y-m-d'), $ogrenciNo, 'durum', $aciklama, $detay, $this->durumCumlesi($ogrenciNo, $satir));
    }

    /**
     * `durum` satırının düz Türkçe okunuşu. En bilgi yoğun satır bu: tetikleyici kararının
     * GİRDİSİ burada — üç kayan hafta sayacı, kümülatif ve son erişim. Koşullu cümleler
     * yalnızca o durum gerçekten varken ekleniyor, yoksa her satır aynı kalıpla şişerdi.
     *
     * @param array<string, mixed> $satir
     */
    private function durumCumlesi(int $ogrenciNo, array $satir): string
    {
        $kum = (int) ($satir['kum'] ?? 0);
        $erisim = 0 === $kum
            ? 'dönem başından beri hiçbir materyale erişmedi'
            : sprintf(
                'son üç haftada %s / %s / %s erişim yaptı (dönem toplamı %d, son erişim %s)',
                $satir['bu'] ?? '-', $satir['gecen'] ?? '-', $satir['onceki'] ?? '-',
                $kum, $satir['son_erisim'] ?? 'yok',
            );

        $cumle = sprintf(
            '%s öğrencisinin durumu değişti: %s. Sistemdeki durumu %s, bu hafta %s mesaj aldı (haftalık tavan 1) ve mesajları %s dilimine planlanıyor.',
            $this->ad($ogrenciNo),
            $erisim,
            $satir['current_state'] ?? '-',
            $satir['messages_sent_this_week'] ?? '-',
            // 2026-12-30: kolon silindi; raporda artık BEYAN EDİLEN DİLİM gösteriliyor.
            // Gönderim saati o dilimin başıdır (PreferredStudyTime::baslangicSaati()).
            (string) ($satir['preferred_study_time'] ?? '-'),
        );

        if ($satir['pending_flow_step']) {
            $cumle .= sprintf(' Sistem ondan bir yanıt bekliyor (bekleyen adım: %s).', $satir['pending_flow_step']);
        }
        if ($satir['last_barrier_type']) {
            $cumle .= sprintf(' M1 akışında bildirdiği engel "%s" olarak kayıtlı.', $satir['last_barrier_type']);
        }
        if ($satir['mesaj_cikisi_at']) {
            $cumle .= ' Öğrenci mesajları DURDURDU; bundan sonra hiçbir proaktif mesaj almayacak.';
        } elseif ($satir['silence_until']) {
            $cumle .= sprintf(' %s tarihine kadar susturulmuş, o güne dek tetikleyici mesaj gitmez.', substr((string) $satir['silence_until'], 0, 10));
        }

        return $cumle;
    }

    /**
     * @param string $cumle Satırın düz Türkçe okunuşu. Yapılandırılmış kolonlar makine için
     *                      kesin ama insan için okunmuyordu; cümle o boşluğu kapatıyor
     *                      (2026-12-11, kullanıcı isteği).
     */
    private function not(string $gun, int $ogrenciNo, string $tip, string $aciklama, string $detay, string $cumle = ''): void
    {
        $this->notlar[] = [
            'gun' => $gun,
            'ogrenci' => sprintf('%d %s', $ogrenciNo, $this->ogrenciler[$ogrenciNo]['ad'] ?? ''),
            'tip' => $tip,
            'aciklama' => $aciklama,
            'detay' => $detay,
            'cumle' => $cumle,
        ];
    }

    /** Şablon adından kanal etiketi; eşleşme yoksa şablon adının kendisi döner. */
    private static function kanalEtiketi(string $metaAd): string
    {
        foreach (self::KANAL_ETIKETLERI as $desen => $etiket) {
            if (str_contains($metaAd, $desen)) {
                return $etiket;
            }
        }

        return $metaAd;
    }

    private static function personaEtiketi(string $metaAd): string
    {
        return self::PERSONA_ETIKETLERI[substr($metaAd, -2)] ?? '?';
    }

    private function ad(int $ogrenciNo): string
    {
        return sprintf('%d (%s)', $ogrenciNo, $this->ogrenciler[$ogrenciNo]['ad'] ?? '?');
    }

    /** @param array<string, string> $secenekler */
    private function komut(string $ad, array $secenekler = []): void
    {
        (new CommandTester($this->uygulama->find($ad)))->execute($secenekler);
    }

    private function notlariYaz(int $gonderimSayisi): void
    {
        $satirlar = [
            '# Dönem simülasyonu — öğrenci 998851',
            '',
            '> **Bu dosya ELLE DÜZENLENMEZ.** `tests/Simulasyon/DonemSimulasyonuTest.php` her',
            '> koşumda yeniden üretir. Ön koşul: `sh test-senaryolari/simulasyon-tohum.sh`.',
            '',
            sprintf('Üretim: %s · dönem %s → %s · proaktif gönderim: **%d**',
                date('Y-m-d H:i'), self::DONEM_BASI, self::DONEM_SONU, $gonderimSayisi),
            '',
            'Gerçek WhatsApp gönderimi YOK: test şeması + casus istemciler + `MockHttpClient`.',
            'Davranış akışı öğrencinin GERÇEK 2024/2 verisinin pilot takvimine kaydırılmış hâli.',
            '',
        ];

        // ÖZET: 97 günlük tabloyu okumadan "ne sınandı, ne sınanmadı" görülebilsin.
        $sayim = [];
        foreach ($this->notlar as $n) {
            if ('PROAKTİF' === $n['tip']) {
                $sayim[$n['aciklama']] = ($sayim[$n['aciklama']] ?? 0) + 1;
            }
        }
        arsort($sayim);

        $satirlar[] = '## Gönderilen proaktif mesajlar (kanal bazında)';
        $satirlar[] = '';
        $satirlar[] = '| Meta şablonu | Adet |';
        $satirlar[] = '|---|---|';
        foreach ($sayim as $sablon => $adet) {
            $satirlar[] = sprintf('| %s | %d |', $sablon, $adet);
        }

        $gelen = count(array_filter($this->notlar, static fn (array $n): bool => 'GELEN' === $n['tip']));
        $reaktif = count(array_filter($this->notlar, static fn (array $n): bool => 'REAKTİF' === $n['tip']));
        $satirlar[] = sprintf('| **gelen (öğrenci yanıtı)** | **%d** |', $gelen);
        $satirlar[] = sprintf('| **reaktif (şablonsuz karşılık)** | **%d** |', $reaktif);
        $satirlar[] = '';
        // KAPSAM TABLOSU gerçek gönderimlerden HESAPLANIYOR (2026-12-11). Önce elle yazılmıştı
        // ve çok öğrencili koşumda YANLIŞ bilgi verdi: T1/T3/T4 "sınanmadı" diyordu, oysa
        // T1 38, T4 2 mesaj üretmişti. Sabit liste bayatlıyor; hesaplanan liste bayatlamaz.
        $gidenler = array_keys($sayim);
        $gelenMetinler = array_map(
            static fn (array $n): string => $n['aciklama'],
            array_filter($this->notlar, static fn (array $n): bool => 'GELEN' === $n['tip']),
        );
        $durumlar = array_map(
            static fn (array $n): string => $n['detay'],
            array_filter($this->notlar, static fn (array $n): bool => 'durum' === $n['tip']),
        );

        // Desen → etiket eşlemesi KANAL_ETIKETLERI'nde; burada ters çevriliyor ki hem bu
        // tablo hem satır cümleleri aynı kaynaktan okusun.
        $kapsam = array_flip(self::KANAL_ETIKETLERI);

        $satirlar[] = '## Kapsam — hangi kanal sınandı';
        $satirlar[] = '';
        $satirlar[] = '| Kanal | Durum |';
        $satirlar[] = '|---|---|';
        foreach ($kapsam as $etiket => $desen) {
            $var = [] !== array_filter($gidenler, static fn (string $ad): bool => str_contains($ad, $desen));
            $satirlar[] = sprintf('| %s | %s |', $etiket, $var ? 'sınandı' : '**SINANMADI**');
        }

        $reaktifKapsam = [
            'M1 Zaman dalı (tam ağaç)' => static fn (): bool => in_array('Haftada 1 oturum', $gelenMetinler, true),
            'Saat tercihi güncelleme' => static fn (): bool => in_array('Sabah', $gelenMetinler, true),
            'Çıkış akışı (onay + mutlak sessizlik)' => static fn (): bool => in_array('mesaj göndermeyi durdur', $gelenMetinler, true),
            'Çıkış onayı (Evet, durdur)' => static fn (): bool => in_array('Evet, durdur', $gelenMetinler, true),
            'Mutlak sessizlik uygulandı' => static fn (): bool => [] !== array_filter($durumlar, static fn (string $d): bool => str_contains($d, 'ÇIKIŞ')),
            'Tetikleyici kapanışları (K1-K4)' => static fn (): bool => in_array('İyi, devam ediyorum', $gelenMetinler, true),
        ];
        foreach ($reaktifKapsam as $etiket => $kontrol) {
            $satirlar[] = sprintf('| %s | %s |', $etiket, $kontrol() ? 'sınandı' : '**SINANMADI**');
        }
        $satirlar[] = '';
        $satirlar[] = 'Sınanmayan kanallar için ya arketip deseni uymuyor ya yanıt politikası o dala';
        $satirlar[] = 'girmiyor — ikisi de `tests/Simulasyon/DonemSimulasyonuTest.php` içinden ayarlanır.';
        $satirlar[] = '';
        // Okuma kılavuzu 2026-12-11'de eklendi: son iki kolonun ANLAMI `Tip`'e göre değişiyor
        // (durum satırında sayaç, PROAKTİF satırında şablon adı, GELEN satırında öğrencinin
        // yazdığı metin) ve bu çizelgeden okunamıyordu.
        $satirlar[] = '## Gün gün çizelge — okuma kılavuzu';
        $satirlar[] = '';
        $satirlar[] = 'Çizelge altı kolonlu. İlk üçü her satırda aynı anlamda:';
        $satirlar[] = '';
        $satirlar[] = '| Kolon | Anlamı |';
        $satirlar[] = '|---|---|';
        $satirlar[] = '| **Gün** | Simülasyon takviminde o an hangi gündeyiz (pilot dönem '
            .self::DONEM_BASI.' → '.self::DONEM_SONU.') |';
        $satirlar[] = '| **Öğrenci** | Test öğrenci numarası + arketip adı |';
        $satirlar[] = '| **Tip** | Satırın ne anlattığı — aşağıdaki beş değerden biri |';
        $satirlar[] = '';
        $satirlar[] = 'Son iki kolonun anlamı `Tip`\'e göre DEĞİŞİR:';
        $satirlar[] = '';
        $satirlar[] = '| Tip | Mesaj / durum kolonu | Ayrıntı kolonu |';
        $satirlar[] = '|---|---|---|';
        $satirlar[] = '| `durum` | Erişim sayaçları: `bu`/`geçen`/`önceki` = son üç kayan '
            .'haftanın erişim adedi · `kümülatif` = dönem başından beri toplam · `son` = son '
            .'erişim tarihi | Profil durumu: durum adı · bekleyen akış adımı · son engel türü · '
            .'o hafta gönderilen mesaj sayısı · tercih edilen saat · susturma bitişi (varsa '
            .'`ÇIKIŞ` = öğrenci mesajı durdurmuş) |';
        $satirlar[] = '| `PROAKTİF` | Gönderilen Meta şablonunun adı (sonundaki `_gy`/`_yy`/'
            .'`_iy` persona) | `hedef:` kuyruğa yazılan gönderim saati |';
        $satirlar[] = '| `GELEN` | Öğrencinin yazdığı/bastığı metin | — |';
        $satirlar[] = '| `REAKTİF` | Sisteme gelen mesaja karşılık giden metin (ilk 80 '
            .'karakter; şablon gerekmiyor, 24 saatlik pencere) | Mesajın butonları |';
        $satirlar[] = '| `yanıt yok` | — | Öğrencinin niye yanıt vermediği (arketip politikası) |';
        $satirlar[] = '';
        $satirlar[] = 'Altıncı kolon **Ne oldu**, aynı satırın düz Türkçe okunuşudur: '
            .'yapılandırılmış kolonlar makine için kesin ama insan için okunmuyordu. Satırı '
            .'yalnızca bu kolondan okumak da yeterli — diğerleri kesin değeri verir.';
        $satirlar[] = '';
        $satirlar[] = 'Bir günün tipik okunuşu: `durum` satırı o günün karar girdisini verir, '
            .'`PROAKTİF` o girdiyle hangi mesajın seçildiğini, `GELEN`/`REAKTİF` ikilisi de '
            .'yanıt zincirini gösterir.';
        $satirlar[] = '';
        $satirlar[] = '## Gün gün çizelge';
        $satirlar[] = '';
        $satirlar[] = '`durum` satırları yalnızca DEĞİŞTİĞİNDE yazılır — değişmeyen gün '
            .'tekrarlanmaz, bu yüzden her öğrenci her gün görünmez.';
        $satirlar[] = '';
        $satirlar[] = '| Gün | Öğrenci | Tip | Mesaj / durum | Ayrıntı | Ne oldu |';
        $satirlar[] = '|---|---|---|---|---|---|';

        foreach ($this->notlar as $n) {
            $satirlar[] = sprintf(
                '| %s | %s | %s | %s | %s | %s |',
                $n['gun'],
                $n['ogrenci'],
                $n['tip'],
                str_replace(['|', "\n"], ['\\|', ' '], $n['aciklama']),
                str_replace(['|', "\n"], ['\\|', ' '], $n['detay']),
                str_replace(['|', "\n"], ['\\|', ' '], $n['cumle']),
            );
        }

        file_put_contents(self::NOT_DOSYASI, implode("\n", $satirlar)."\n");
    }
}
