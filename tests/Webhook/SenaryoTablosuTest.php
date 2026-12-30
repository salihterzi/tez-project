<?php

namespace App\Tests\Webhook;

use App\Entity\StudentProfile;
use App\Enum\EnrollmentMotivation;
use App\Enum\Persona;
use App\Enum\WeeklyHoursAvailable;
use App\Enum\WhatsAppTemplate;
use App\Repository\StudentProfileRepository;
use App\Service\EngagementFlowMessages;
use App\Service\MessageFrequencyPolicy;
use App\Service\TriggerMessageCatalog;
use App\Service\TriggerMessageVariant;
use App\Service\WhatsAppClient;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Öğrenciye GİDEBİLECEK her mesajın senaryo tablosu (2026-12-08, kullanıcı isteği:
 * "senaryolar oluştur ve her birinde gidebilecek mesajı test et").
 *
 * İKİ BÖLÜM, iki farklı doğrulama biçimi — çünkü iki kanal farklı çalışıyor:
 *
 * 1. **Tepkisel (reaktif) mesajlar** — öğrencinin kendi mesajına karşılık, 24 saatlik
 *    pencerede, Meta şablonu OLMADAN gidiyor. Metin KODDA, yani burada gerçek metni
 *    doğrulayabiliyoruz: her senaryo gerçek `POST /webhook/whatsapp` yüküyle sürülüyor ve
 *    {@see CasusWhatsAppClient} ne gittiğini kaydediyor. **Hiçbir gerçek gönderim yok.**
 * 2. **Proaktif mesajlar** — Meta şablonuyla gidiyor ve gövde META'DA saklanıyor
 *    (bkz. CLAUDE.md: "proaktif mesajın metni yalnızca kodda değiştirilemez"). Bu yüzden
 *    burada doğrulanan şey METİN DEĞİL, hangi mantıksal noktanın hangi persona-sonekli
 *    şablon adına ve hangi `body_parameters` sayısına bağlandığı. Kodun ürettiği yerel metin
 *    tabloya "log metni" olarak yazılıyor — gönderilen gövdenin kendisi değil.
 *
 * ÇIKTI: `test-senaryolari/senaryo-mesaj-tablosu.md` — testler her koştuğunda yeniden
 * üretilir, yani tablo bayatlayamaz. Tez için elle tutulan bir senaryo listesi tutmanın
 * alternatifi bu: tablo koddan türetiliyor.
 *
 * Kurulum gerekçeleri (`disableReboot()`, küresel tekil wamid, ayrı `whatsapp_messenger_test`
 * şeması) {@see CikisAkisiTest} docblock'unda. Öğrenci numarası 998803 — diğer iki testle
 * çakışmasın.
 */
final class SenaryoTablosuTest extends WebTestCase
{
    private const int OGRENCI_NO = 998803;
    private const string TELEFON = '905000099882';
    private const string AD = 'Elif';

    /** Tablonun 1. bölümü: tepkisel senaryolar. */
    private static array $reaktifSatirlar = [];

    /** Tablonun 2. bölümü: proaktif kanallar. */
    private static array $proaktifSatirlar = [];

    private KernelBrowser $client;
    private CasusWhatsAppClient $casus;
    private EntityManagerInterface $em;
    private Connection $conn;
    private StudentProfileRepository $profilRepo;
    private int $wamidSayaci = 0;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->casus = new CasusWhatsAppClient();
        static::getContainer()->set(WhatsAppClient::class, $this->casus);

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->conn = $this->em->getConnection();
        $this->profilRepo = static::getContainer()->get(StudentProfileRepository::class);

        $this->ogrenciyiOlustur();
    }

    protected function tearDown(): void
    {
        $this->satirlariSil();
        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        if ([] === self::$reaktifSatirlar && [] === self::$proaktifSatirlar) {
            return;
        }

        $hedef = __DIR__.'/../../test-senaryolari/senaryo-mesaj-tablosu.md';
        file_put_contents($hedef, self::tabloyuYaz());
    }

    // --- 1. BÖLÜM: tepkisel senaryolar (gerçek metin doğrulanıyor) ----------------------

    /**
     * Her senaryo: başlangıç durumu kurulur → öğrenciden bir mesaj gelir → GİDEN mesaj
     * beklenen metinle BİREBİR karşılaştırılır. `beklenen === null` olan senaryolarda hiçbir
     * mesaj gitmemesi doğrulanır (sessizlik de bir davranıştır ve kasıtlıdır).
     *
     * Tek bir test metodu, veri sağlayıcı DEĞİL: tablo her koşumda TAM olmak zorunda, bir
     * `--filter` ile yarım tablo üretilmesi istenmiyor.
     */
    public function testHerSenaryoBeklenenMesajiUretir(): void
    {
        $p = Persona::GencYakinlik;

        foreach ($this->senaryolar($p) as $s) {
            $this->durumuSifirla();
            ($s['hazirla'])();
            $this->casus->sifirla();

            $this->mesajGonder($s['girdi'], $s['tip'] ?? 'text');

            $etiket = sprintf('#%s (%s / %s)', $s['no'], $s['grup'], $s['girdi']);

            if (null === $s['beklenen']) {
                self::assertSame(0, $this->casus->sayi(), $etiket.': hiçbir mesaj gitmemeli');
                $giden = '— (sessizlik)';
                $butonlar = '—';
            } else {
                self::assertSame(1, $this->casus->sayi(), $etiket.': tam bir mesaj gitmeli');
                self::assertSame($s['beklenen'], $this->casus->sonMetin(), $etiket.': metin beklenenle aynı olmalı');
                $giden = $this->casus->sonMetin();
                $butonlar = [] === $this->casus->ilk()['butonlar'] ? '—' : implode(' · ', $this->casus->ilk()['butonlar']);
            }

            self::$reaktifSatirlar[] = [
                $s['no'],
                $s['grup'],
                $s['durum'],
                $s['girdi'],
                $giden,
                $butonlar,
                $s['kaynak'],
            ];
        }

        self::assertNotEmpty(self::$reaktifSatirlar);
    }

    /**
     * @return list<array{no: int|string, grup: string, durum: string, girdi: string, tip?: string, hazirla: callable, beklenen: ?string, kaynak: string}>
     */
    private function senaryolar(Persona $p): array
    {
        return [
            // --- Tanıtım (T0) bağlamı ---------------------------------------------------
            [
                'no' => 1, 'grup' => 'T0',
                'durum' => 'T0 gönderildi, bağlam açık',
                'girdi' => 'Tamam', 'tip' => 'button',
                'hazirla' => fn () => $this->tanitimBaglamiAc(),
                'beklenen' => EngagementFlowMessages::tanitimYanitiAlindi($p),
                'kaynak' => 'tanitimYanitiAlindi()',
            ],
            [
                'no' => 2, 'grup' => 'T0',
                'durum' => 'T0 gönderildi, bağlam açık',
                'girdi' => 'bu ne, anlamadım',
                'hazirla' => fn () => $this->tanitimBaglamiAc(),
                'beklenen' => EngagementFlowMessages::tanitimYanitiAlindi($p),
                'kaynak' => 'tanitimYanitiAlindi()',
            ],
            [
                'no' => 3, 'grup' => 'T0',
                'durum' => 'T0 bağlamı + bayat oturum bayrağı (akis_tamamlandi_bildirildi=1)',
                'girdi' => 'Tamam', 'tip' => 'button',
                'hazirla' => function (): void {
                    $this->sql('UPDATE student_profile SET akis_tamamlandi_bildirildi = 1 WHERE student_id = ?');
                    $this->tanitimBaglamiAc();
                },
                'beklenen' => EngagementFlowMessages::tanitimYanitiAlindi($p),
                'kaynak' => 'tanitimYanitiAlindi() — bayat bayraktan muaf',
            ],
            [
                'no' => 4, 'grup' => 'T0',
                'durum' => 'T0 sonrası İKİNCİ mesaj (işaretçi temizlendi, bayrak yazıldı)',
                'girdi' => 'peki ne zaman başlıyor',
                'hazirla' => fn () => $this->sql('UPDATE student_profile SET akis_tamamlandi_bildirildi = 1 WHERE student_id = ?'),
                'beklenen' => null,
                'kaynak' => '— (oturumda bir kez kuralı)',
            ],
            [
                'no' => 5, 'grup' => 'T0',
                'durum' => 'T0 bağlamı açık',
                'girdi' => '3',
                'hazirla' => fn () => $this->tanitimBaglamiAc(),
                'beklenen' => EngagementFlowMessages::gunSayisiGuncellendi(WeeklyHoursAvailable::UcGun, $p),
                'kaynak' => 'gunSayisiGuncellendi() — sayı dalı T0 bağlamından önce',
            ],
            [
                'no' => 6, 'grup' => 'T0',
                'durum' => 'T0 bağlamı açık — `_v3` gövdesinin istediği ifade',
                'girdi' => 'mesaj göndermeyi durdur',
                'hazirla' => fn () => $this->tanitimBaglamiAc(),
                'beklenen' => EngagementFlowMessages::cikisOnayiSorusu($p, false),
                'kaynak' => 'cikisOnayiSorusu(geriDonus: HAYIR) — kaynak tanitim',
            ],
            [
                // 2026-12-08: `_v3` ile T0'ın çıkış butonu kaldırıldı ve geçiş dalı silindi.
                // Eski ifade artık çıkış talebi DEĞİL — kabul edilmiş bedel, bkz. KARARLAR.md.
                'no' => '6b', 'grup' => 'T0',
                'durum' => 'T0 bağlamı açık, öğrenci ESKİ ifadeyi yazıyor',
                'girdi' => 'Mesaj göndermeyin',
                'hazirla' => fn () => $this->tanitimBaglamiAc(),
                'beklenen' => EngagementFlowMessages::tanitimYanitiAlindi($p),
                'kaynak' => 'tanitimYanitiAlindi() — eski ifade artık tanınmıyor',
            ],
            [
                'no' => 7, 'grup' => 'T0',
                'durum' => 'Çıkış onayı bekleniyor, kaynak=tanitim',
                'girdi' => 'Evet, durdur', 'tip' => 'interactive',
                'hazirla' => fn () => $this->sql("UPDATE student_profile SET cikis_onayi_bekleniyor_at = NOW(), mesaj_cikisi_kaynagi = 'tanitim' WHERE student_id = ?"),
                'beklenen' => EngagementFlowMessages::tanitimCikisKapanis($p),
                'kaynak' => 'tanitimCikisKapanis() — GERİ DÖNÜŞSÜZ',
            ],
            [
                'no' => 8, 'grup' => 'T0',
                'durum' => 'Çıkış onayı bekleniyor, kaynak=tanitim',
                'girdi' => 'Hayır, devam', 'tip' => 'interactive',
                'hazirla' => fn () => $this->sql("UPDATE student_profile SET cikis_onayi_bekleniyor_at = NOW(), mesaj_cikisi_kaynagi = 'tanitim' WHERE student_id = ?"),
                'beklenen' => EngagementFlowMessages::cikisIptal($p),
                'kaynak' => 'cikisIptal()',
            ],

            // --- Çıkış (dönem ortası, serbest) ------------------------------------------
            [
                'no' => 9, 'grup' => 'Çıkış',
                'durum' => 'Boşta (bekleyen akış yok)',
                'girdi' => 'mesaj göndermeyi durdur',
                'hazirla' => fn () => null,
                'beklenen' => EngagementFlowMessages::cikisOnayiSorusu($p, true),
                'kaynak' => 'cikisOnayiSorusu(geriDonus: VAR)',
            ],
            [
                'no' => 10, 'grup' => 'Çıkış',
                'durum' => 'Akışın İÇİNDE (TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR)',
                'girdi' => 'mesaj göndermeyi durdur',
                'hazirla' => fn () => $this->sql("UPDATE student_profile SET pending_flow_step = 'TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR' WHERE student_id = ?"),
                'beklenen' => EngagementFlowMessages::cikisOnayiSorusu($p, true),
                'kaynak' => 'cikisOnayiSorusu() — ifade KOŞULSUZ yakalanıyor',
            ],
            [
                'no' => 11, 'grup' => 'Çıkış',
                'durum' => 'Çıkış onayı bekleniyor, kaynak=serbest',
                'girdi' => 'Evet, durdur', 'tip' => 'interactive',
                'hazirla' => fn () => $this->sql("UPDATE student_profile SET cikis_onayi_bekleniyor_at = NOW(), mesaj_cikisi_kaynagi = 'serbest' WHERE student_id = ?"),
                'beklenen' => EngagementFlowMessages::cikisKapanis($p),
                'kaynak' => 'cikisKapanis() — "Merhaba" ile dönüş var',
            ],
            [
                'no' => 12, 'grup' => 'Çıkış',
                'durum' => 'Çıkmış (kaynak=serbest), mutlak sessizlik',
                'girdi' => 'Merhaba',
                'hazirla' => fn () => $this->sql("UPDATE student_profile SET mesaj_cikisi_at = NOW(), mesaj_cikisi_kaynagi = 'serbest', silence_until = DATE_ADD(NOW(), INTERVAL 100 YEAR) WHERE student_id = ?"),
                'beklenen' => EngagementFlowMessages::yenidenEtkinlesti($p),
                'kaynak' => 'yenidenEtkinlesti()',
            ],
            [
                'no' => 13, 'grup' => 'Çıkış',
                'durum' => 'Çıkmış (kaynak=tanitim), mutlak sessizlik',
                'girdi' => 'Merhaba',
                'hazirla' => fn () => $this->sql("UPDATE student_profile SET mesaj_cikisi_at = NOW(), mesaj_cikisi_kaynagi = 'tanitim', silence_until = DATE_ADD(NOW(), INTERVAL 100 YEAR) WHERE student_id = ?"),
                'beklenen' => null,
                'kaynak' => '— ilk temastaki çıkış geri alınamaz',
            ],
            [
                'no' => 14, 'grup' => 'Çıkış',
                'durum' => 'Çıkmış (kaynak=serbest)',
                'girdi' => 'tamam teşekkürler',
                'hazirla' => fn () => $this->sql("UPDATE student_profile SET mesaj_cikisi_at = NOW(), mesaj_cikisi_kaynagi = 'serbest' WHERE student_id = ?"),
                'beklenen' => null,
                'kaynak' => '— mutlak sessizlik muhafızı',
            ],
            [
                'no' => 15, 'grup' => 'Çıkış',
                'durum' => 'Susturulmuş (silence_until ileride), çıkış YOK',
                'girdi' => 'Merhaba',
                'hazirla' => fn () => $this->sql('UPDATE student_profile SET silence_until = DATE_ADD(NOW(), INTERVAL 7 DAY) WHERE student_id = ?'),
                'beklenen' => EngagementFlowMessages::yenidenEtkinlesti($p),
                'kaynak' => 'yenidenEtkinlesti()',
            ],

            // --- M1 engel teşhisi ağacı --------------------------------------------------
            [
                'no' => 16, 'grup' => 'M1',
                'durum' => 'M1 gönderildi (ENGEL_BEKLENIYOR)',
                'girdi' => 'Zamanım yok', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ENGEL_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanTakip($p),
                'kaynak' => 'zamanTakip()',
            ],
            [
                'no' => 17, 'grup' => 'M1',
                'durum' => 'M1 gönderildi (ENGEL_BEKLENIYOR)',
                'girdi' => 'İçerik zor', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ENGEL_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zorlukTakip($p),
                'kaynak' => 'zorlukTakip()',
            ],
            [
                'no' => 18, 'grup' => 'M1',
                'durum' => 'M1 gönderildi (ENGEL_BEKLENIYOR), kayıtlı hedef yok',
                'girdi' => 'Motivasyonum düşük', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ENGEL_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::motivasyonTakip(null, $p),
                'kaynak' => 'motivasyonTakip(hedef: null)',
            ],
            [
                'no' => 19, 'grup' => 'M1',
                'durum' => 'M1 (ENGEL_BEKLENIYOR), hedef = "Maaşımı yükseltmek"',
                'girdi' => 'Motivasyonum düşük', 'tip' => 'button',
                'hazirla' => function (): void {
                    $this->sql(sprintf("UPDATE student_profile SET enrollment_motivation = '%s' WHERE student_id = ?", EnrollmentMotivation::MaasimiYukseltmek->value));
                    $this->adim('ENGEL_BEKLENIYOR');
                },
                'beklenen' => EngagementFlowMessages::motivasyonTakip(EnrollmentMotivation::MaasimiYukseltmek, $p),
                'kaynak' => 'motivasyonTakip(hedef: kayıtlı)',
            ],
            [
                'no' => 20, 'grup' => 'M1 · Zaman',
                'durum' => 'ZAMAN_TAKIBI_BEKLENIYOR',
                'girdi' => 'Haftada 1 oturum', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ZAMAN_TAKIBI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanSaatSorusu($p),
                'kaynak' => 'zamanSaatSorusu()',
            ],
            [
                'no' => 21, 'grup' => 'M1 · Zaman',
                'durum' => 'ZAMAN_GUN_SAATI_BEKLENIYOR',
                'girdi' => 'Sabah', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ZAMAN_GUN_SAATI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanSaatKapanis($p),
                'kaynak' => 'zamanSaatKapanis()',
            ],
            [
                // 2026-12-08: "Gece" ankete eklendi. `fromButonMetni()` = `tryFrom()` olduğu
                // için akışta BUTON olarak sunulmasa da YAZILDIĞINDA kabul edilir ve
                // beyan Gece olur, gönderim saati 22:00 (dilimin başı). Önceden tanınmıyordu
                // (seçenek hatırlatması). 2026-12-30: `preferred_message_time` kolonu silindi
                // ve temsilci saat (23:00) yerine dilim başı (22:00) kullanılıyor.
                'no' => '21b', 'grup' => 'M1 · Zaman',
                'durum' => 'ZAMAN_GUN_SAATI_BEKLENIYOR — buton değil, YAZILMIŞ "Gece"',
                'girdi' => 'Gece',
                'hazirla' => fn () => $this->adim('ZAMAN_GUN_SAATI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanSaatKapanis($p),
                'kaynak' => 'zamanSaatKapanis() — tercih 23:00 olarak kaydedilir',
            ],
            [
                'no' => 22, 'grup' => 'M1 · Zaman',
                'durum' => 'ZAMAN_TAKIBI_BEKLENIYOR',
                'girdi' => 'Tempo aynı kalsın', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ZAMAN_TAKIBI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanTempoKapanis($p),
                'kaynak' => 'zamanTempoKapanis()',
            ],
            [
                'no' => 23, 'grup' => 'M1 · Zaman',
                'durum' => 'ZAMAN_TAKIBI_BEKLENIYOR',
                'girdi' => 'Ara vermek istiyorum', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ZAMAN_TAKIBI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanDonusSorusu($p),
                'kaynak' => 'zamanDonusSorusu()',
            ],
            [
                'no' => 24, 'grup' => 'M1 · Zaman',
                'durum' => 'ZAMAN_DONUS_SURESI_BEKLENIYOR',
                'girdi' => '1 hafta sonra', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ZAMAN_DONUS_SURESI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanDonusKapanis($p),
                'kaynak' => 'zamanDonusKapanis() — silence_until +7 gün',
            ],
            [
                'no' => 25, 'grup' => 'M1 · Zaman',
                'durum' => 'ZAMAN_DONUS_SURESI_BEKLENIYOR',
                'girdi' => 'Mesaj göndermeyin', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ZAMAN_DONUS_SURESI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::cikisKapanis($p),
                'kaynak' => 'cikisKapanis() — SIRADAN susturma, mesaj_cikisi_at YAZILMAZ',
            ],
            [
                'no' => 26, 'grup' => 'M1 · Zorluk',
                'durum' => 'ZORLUK_TAKIBI_BEKLENIYOR',
                'girdi' => 'Materyale geri dön', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ZORLUK_TAKIBI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zorlukMateryalKapanis($p),
                'kaynak' => 'zorlukMateryalKapanis()',
            ],
            [
                'no' => 27, 'grup' => 'M1 · Zorluk',
                'durum' => 'ZORLUK_TAKIBI_BEKLENIYOR',
                'girdi' => 'Notumu bırakayım', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('ZORLUK_TAKIBI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zorlukNotSorusu($p),
                'kaynak' => 'zorlukNotSorusu()',
            ],
            [
                'no' => 28, 'grup' => 'M1 · Zorluk',
                'durum' => 'ZORLUK_NOT_BEKLENIYOR (serbest metin kabul edilir)',
                'girdi' => 'üçüncü ünitedeki örnekler yetersiz geldi',
                'hazirla' => fn () => $this->adim('ZORLUK_NOT_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zorlukNotKapanis($p),
                'kaynak' => 'zorlukNotKapanis() — not difficulty_note_text\'e yazılır',
            ],
            [
                'no' => 29, 'grup' => 'M1 · Motivasyon',
                'durum' => 'MOTIVASYON_TAKIBI_BEKLENIYOR',
                'girdi' => 'Evet, geçerli', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('MOTIVASYON_TAKIBI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::motivasyonGecerliTakip($p),
                'kaynak' => 'motivasyonGecerliTakip() — Zaman dalına bağlanır',
            ],
            [
                'no' => 30, 'grup' => 'M1 · Motivasyon',
                'durum' => 'MOTIVASYON_TAKIBI_BEKLENIYOR',
                'girdi' => 'Emin değilim', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('MOTIVASYON_TAKIBI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::motivasyonEminDegilKapanis($p),
                'kaynak' => 'motivasyonEminDegilKapanis()',
            ],

            // --- T1 ----------------------------------------------------------------------
            [
                'no' => 31, 'grup' => 'T1',
                'durum' => 'T1_YANITI_BEKLENIYOR',
                'girdi' => 'Şimdi başla', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('T1_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::t1SimdiBaslaKapanis($p),
                'kaynak' => 't1SimdiBaslaKapanis() — e-kampüs linki ZORUNLU',
            ],
            [
                'no' => 32, 'grup' => 'T1',
                'durum' => 'T1_YANITI_BEKLENIYOR',
                'girdi' => 'Daha sonra', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('T1_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::t1DahaSonraKapanis($p),
                'kaynak' => 't1DahaSonraKapanis()',
            ],

            // --- T2/T3/T4 kendi seçenekleri (K1-K4) --------------------------------------
            [
                'no' => 33, 'grup' => 'T2-T4 seçenek',
                'durum' => 'TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR',
                'girdi' => 'Göz atacağım', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::kapanisK1($p),
                'kaynak' => 'kapanisK1() — e-kampüs yönlendirmesi',
            ],
            [
                'no' => 34, 'grup' => 'T2-T4 seçenek',
                'durum' => 'TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR',
                'girdi' => 'İyi, devam ediyorum', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::kapanisK2($p),
                'kaynak' => 'kapanisK2() — pekiştirme',
            ],
            [
                'no' => 35, 'grup' => 'T2-T4 seçenek',
                'durum' => 'TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR',
                'girdi' => 'Şu an uygun değil', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::kapanisK3($p),
                'kaynak' => 'kapanisK3() — nötr kabul',
            ],
            [
                'no' => 36, 'grup' => 'T2-T4 seçenek',
                'durum' => 'TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR',
                'girdi' => 'Destek lazım', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::kapanisK4($p),
                'kaynak' => 'kapanisK4() — e-kampüs + AÖS Destek',
            ],
            [
                'no' => 37, 'grup' => 'T2-T4 seçenek',
                'durum' => 'TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR (T3 Normal buton seti)',
                'girdi' => 'Yoğunum', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('TETIKLEYICI_SECENEK_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanTakip($p),
                'kaynak' => 'zamanTakip() — kapanış DEĞİL, Zaman dalı',
            ],

            // --- 72 saat yanıtsızlık hatırlatması ---------------------------------------
            [
                'no' => 38, 'grup' => '72 saat',
                'durum' => 'HATIRLATMA_72_SAAT_YANITI_BEKLENIYOR',
                'girdi' => 'Evet', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('HATIRLATMA_72_SAAT_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::kapanisK1($p),
                'kaynak' => 'kapanisK1() — yeni şablon gerekmedi',
            ],
            [
                'no' => 39, 'grup' => '72 saat',
                'durum' => 'HATIRLATMA_72_SAAT_YANITI_BEKLENIYOR',
                'girdi' => '1 hafta sonra', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('HATIRLATMA_72_SAAT_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::zamanDonusKapanis($p),
                'kaynak' => 'zamanDonusKapanis() — silence_until +7 gün',
            ],
            [
                'no' => 40, 'grup' => '72 saat',
                'durum' => 'HATIRLATMA_72_SAAT_YANITI_BEKLENIYOR',
                'girdi' => 'Mesaj göndermeyin', 'tip' => 'button',
                'hazirla' => fn () => $this->adim('HATIRLATMA_72_SAAT_YANITI_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::cikisKapanis($p),
                'kaynak' => 'cikisKapanis() — SIRADAN susturma',
            ],

            // --- Çapraz kurallar ----------------------------------------------------------
            [
                'no' => 41, 'grup' => 'Çapraz',
                'durum' => 'Akış AÇIK, metin tanınmıyor (oturumda ilk kez)',
                'girdi' => 'bilmiyorum ki',
                'hazirla' => fn () => $this->adim('ENGEL_BEKLENIYOR'),
                'beklenen' => EngagementFlowMessages::secenekHatirlatmasi($p),
                'kaynak' => 'secenekHatirlatmasi() — akış KAPANMAZ',
            ],
            [
                'no' => 42, 'grup' => 'Çapraz',
                'durum' => 'Akış AÇIK, metin tanınmıyor, hatırlatma zaten gönderilmiş',
                'girdi' => 'yine bilmiyorum',
                'hazirla' => function (): void {
                    $this->sql('UPDATE student_profile SET secenek_hatirlatmasi_gonderildi = 1 WHERE student_id = ?');
                    $this->adim('ENGEL_BEKLENIYOR');
                },
                'beklenen' => null,
                'kaynak' => '— oturumda bir kez',
            ],
            [
                'no' => 43, 'grup' => 'Çapraz',
                'durum' => 'Bekleyen akış YOK, oturum kaynağı bilinmiyor',
                'girdi' => 'merhaba nasılsınız',
                'hazirla' => fn () => null,
                'beklenen' => EngagementFlowMessages::akisTamamlandiBilgilendirmesi($p),
                'kaynak' => 'akisTamamlandiBilgilendirmesi()',
            ],
            [
                'no' => 44, 'grup' => 'Çapraz',
                'durum' => 'Bekleyen akış YOK, oturumu Günlük Kontrol açtı',
                'girdi' => 'teşekkürler',
                'hazirla' => fn () => $this->sql("UPDATE student_profile SET oturum_kaynagi = 'gunluk_kontrol' WHERE student_id = ?"),
                'beklenen' => EngagementFlowMessages::gunlukKontrolSerbestMetin($p),
                'kaynak' => 'gunlukKontrolSerbestMetin()',
            ],
            [
                'no' => 45, 'grup' => 'Çapraz',
                'durum' => 'Sayı yazıldı ama tercih hakkı bu oturumda kullanılmış',
                'girdi' => '5',
                'hazirla' => fn () => $this->sql('UPDATE student_profile SET oturumda_sayi_yazildi = 1 WHERE student_id = ?'),
                'beklenen' => EngagementFlowMessages::sayiHakkiKullanildi($p),
                'kaynak' => 'sayiHakkiKullanildi()',
            ],
            [
                'no' => 46, 'grup' => 'Çapraz',
                'durum' => 'Boşta, tercih hakkı duruyor',
                'girdi' => '2',
                'hazirla' => fn () => null,
                'beklenen' => EngagementFlowMessages::gunSayisiGuncellendi(WeeklyHoursAvailable::IkiGun, $p),
                'kaynak' => 'gunSayisiGuncellendi()',
            ],
            [
                'no' => 47, 'grup' => 'Çapraz',
                'durum' => sprintf('Günlük sayaç dolu (%d), akış AÇIK', MessageFrequencyPolicy::GUNLUK_UST_SINIR),
                'girdi' => 'bir şey daha soracağım',
                'hazirla' => function (): void {
                    $this->sql(sprintf('UPDATE student_profile SET daily_message_count = %d, daily_message_at = NOW() WHERE student_id = ?', MessageFrequencyPolicy::GUNLUK_UST_SINIR));
                    $this->adim('ENGEL_BEKLENIYOR');
                },
                'beklenen' => EngagementFlowMessages::gunlukMesajSiniriKapanis($p),
                'kaynak' => 'gunlukMesajSiniriKapanis() — akışı KAPATIR',
            ],
            [
                'no' => 48, 'grup' => 'Çapraz',
                'durum' => sprintf('Günlük sayaç dolu (%d), akış KAPALI', MessageFrequencyPolicy::GUNLUK_UST_SINIR),
                'girdi' => 'bir şey daha soracağım',
                'hazirla' => fn () => $this->sql(sprintf('UPDATE student_profile SET daily_message_count = %d, daily_message_at = NOW() WHERE student_id = ?', MessageFrequencyPolicy::GUNLUK_UST_SINIR)),
                'beklenen' => null,
                'kaynak' => '— kapatacak akış yok, sessizlik',
            ],
        ];
    }

    // --- 2. BÖLÜM: proaktif kanallar (şablon bağlantısı doğrulanıyor) -------------------

    /**
     * Proaktif mesajların GÖVDESİ Meta'da saklanıyor, bu yüzden burada metin değil ŞABLON
     * BAĞLANTISI doğrulanıyor: her mantıksal nokta, `config/whatsapp/templates.json`'da
     * GERÇEKTEN tanımlı bir persona-sonekli şablon adına çözülmeli. Bir sürüm yükseltmesi
     * (`_v3` → `_v4`) JSON'a eklenmeden koda yazılırsa bu test düşer.
     */
    public function testProaktifKanallarGercekSablonaBaglanir(): void
    {
        $p = Persona::GencYakinlik;
        $jsonAdlari = $this->templatesJsonAdlari();

        $kanallar = [
            ['Tanıtım (T0) — elle', WhatsAppTemplate::TanitimT0, 2, 'app:send-tanitim'],
            ['M1 açılış (T2\'den)', WhatsAppTemplate::M1AcilisT2, 1, 'gece 02:30 → kuyruk'],
            ['M1 açılış (T3\'ten)', WhatsAppTemplate::M1AcilisT3, 1, 'gece 02:30 → kuyruk'],
            ['M1 açılış (T4\'ten)', WhatsAppTemplate::M1AcilisT4, 1, 'gece 02:30 → kuyruk'],
            ['Günlük kontrol — düz', WhatsAppTemplate::GunlukHatirlatmaDuz, 1, 'gözlem günü, trigger yoksa'],
            ['Günlük kontrol — övgü', WhatsAppTemplate::GunlukHatirlatmaOvgu, 1, 'gözlem günü + erişim var'],
            ['72 saat hatırlatması', WhatsAppTemplate::Hatirlatma72Saat, 1, 'yanıtsız mesaj + 72 saat'],
            ['Sınav günü — vize, etkileşim var', WhatsAppTemplate::SinavGunuVizeEtkilesimVar, 1, 'Sınav Günü fazı (zorunlu)'],
            ['Sınav günü — vize, etkileşim yok', WhatsAppTemplate::SinavGunuVizeEtkilesimYok, 1, 'Sınav Günü fazı (zorunlu)'],
            ['Sınav günü — final, etkileşim var', WhatsAppTemplate::SinavGunuFinalEtkilesimVar, 1, 'Sınav Günü fazı (zorunlu)'],
            ['Sınav günü — final, etkileşim yok', WhatsAppTemplate::SinavGunuFinalEtkilesimYok, 1, 'Sınav Günü fazı (zorunlu)'],
        ];

        foreach ($kanallar as [$etiket, $sablon, $parametreSayisi, $tetikleyen]) {
            $metaAdi = $sablon->metaAdiPersonaIcin($p);
            self::assertContains($metaAdi, $jsonAdlari, $etiket.': şablon templates.json\'da tanımlı olmalı');

            self::$proaktifSatirlar[] = [
                $etiket,
                $metaAdi,
                $parametreSayisi,
                [] === $sablon->butonlar() ? '—' : implode(' · ', $sablon->butonlar()),
                $tetikleyen,
            ];
        }

        // T1-T4 varyantları: katalogdan okunur, her birinin şablonu da JSON'da olmalı.
        $varyantKataloglari = [
            'T1 Normal' => TriggerMessageCatalog::t1Normal(),
            'T2 Normal' => TriggerMessageCatalog::t2Normal(),
            'T2 Sınav Öncesi' => TriggerMessageCatalog::t2SinavOncesi(),
            'T3 Normal' => TriggerMessageCatalog::t3Normal(),
            'T3 Sınav Öncesi' => TriggerMessageCatalog::t3SinavOncesi(),
            'T4 Normal' => TriggerMessageCatalog::t4Normal(),
            'T4 Sınav Öncesi' => TriggerMessageCatalog::t4SinavOncesi(),
        ];

        foreach ($varyantKataloglari as $grup => $varyantlar) {
            /** @var TriggerMessageVariant $v */
            foreach ($varyantlar as $v) {
                $metaAdi = $v->sablon->metaAdiPersonaIcin($p);
                self::assertContains($metaAdi, $jsonAdlari, $grup.' v'.$v->variantNo.': şablon templates.json\'da tanımlı olmalı');
                self::assertNotSame('', trim($v->metinIcin($p)), $grup.' v'.$v->variantNo.': metin boş olmamalı');

                self::$proaktifSatirlar[] = [
                    sprintf('%s — varyant %d%s', $grup, $v->variantNo, $v->normIcerikli ? ' (norm içerikli)' : ''),
                    $metaAdi,
                    $v->sinavTuruGerekli ? 2 : 1,
                    [] === $v->secenekler ? '—' : implode(' · ', $v->secenekler),
                    'gece 02:30 → kuyruk',
                ];
            }
        }

        self::assertNotEmpty(self::$proaktifSatirlar);
    }

    /** @return list<string> */
    private function templatesJsonAdlari(): array
    {
        $yol = __DIR__.'/../../config/whatsapp/templates.json';
        $ham = json_decode((string) file_get_contents($yol), true, 512, JSON_THROW_ON_ERROR);

        return array_map(static fn (array $t): string => (string) $t['name'], $ham);
    }

    // --- tablo üretimi ------------------------------------------------------------------

    private static function tabloyuYaz(): string
    {
        $satir = static fn (array $hucreler): string => '| '.implode(' | ', array_map(
            static fn ($h): string => str_replace(['|', "\n"], ['\\|', ' '], (string) $h),
            $hucreler,
        )).' |';

        $md = [
            '# Senaryo → gidebilecek mesaj tablosu',
            '',
            '> **Bu dosya ELLE DÜZENLENMEZ.** `tests/Webhook/SenaryoTablosuTest.php` her koştuğunda',
            '> yeniden üretir (`make test`). Koddan türetildiği için bayatlayamaz.',
            '',
            sprintf('Üretim tarihi: %s · Persona: **GY (Genç + Yakınlık)** · Ad: `Elif`', date('Y-m-d H:i')),
            '',
            '## 1. Tepkisel mesajlar — gerçek metin doğrulandı',
            '',
            'Bu mesajlar öğrencinin kendi mesajına karşılık, WhatsApp\'ın 24 saatlik yanıt',
            'penceresinde gidiyor; **Meta şablonu gerekmiyor**, metin kodda. Her satır gerçek bir',
            '`POST /webhook/whatsapp` isteğiyle sürüldü ve giden metin birebir karşılaştırıldı.',
            'Hiçbir gerçek WhatsApp gönderimi yapılmadı (`CasusWhatsAppClient`).',
            '',
            $satir(['#', 'Grup', 'Başlangıç durumu', 'Öğrenciden gelen', 'Giden mesaj', 'Butonlar', 'Kaynak']),
            $satir(['---', '---', '---', '---', '---', '---', '---']),
        ];

        foreach (self::$reaktifSatirlar as $r) {
            $md[] = $satir($r);
        }

        $md[] = '';
        $md[] = '## 2. Proaktif mesajlar — şablon bağlantısı doğrulandı';
        $md[] = '';
        $md[] = 'Bu mesajların **gövdesi Meta\'da saklanıyor** (bkz. CLAUDE.md), yani metni yalnızca';
        $md[] = 'kodda değiştirmek öğrenciye gideni değiştirmez. Bu yüzden burada doğrulanan şey metin';
        $md[] = 'değil, her mantıksal noktanın `templates.json`\'da GERÇEKTEN tanımlı bir şablona';
        $md[] = 'çözülmesi. Buton metinleri Meta\'daki onaylı tanımdan gelir.';
        $md[] = '';
        $md[] = $satir(['Kanal', 'Meta şablonu (GY)', 'Parametre', 'Butonlar', 'Ne zaman']);
        $md[] = $satir(['---', '---', '---', '---', '---']);

        foreach (self::$proaktifSatirlar as $r) {
            $md[] = $satir($r);
        }

        $md[] = '';

        return implode("\n", $md)."\n";
    }

    // --- yardımcılar --------------------------------------------------------------------

    private function mesajGonder(string $metin, string $tip = 'text'): void
    {
        ++$this->wamidSayaci;
        $wamid = sprintf('wamid.test.%s.%d', bin2hex(random_bytes(8)), $this->wamidSayaci);
        $mesaj = ['from' => self::TELEFON, 'id' => $wamid, 'type' => $tip];
        $mesaj += match ($tip) {
            'button' => ['button' => ['text' => $metin]],
            'interactive' => ['interactive' => ['button_reply' => ['title' => $metin]]],
            default => ['text' => ['body' => $metin]],
        };

        $this->client->request(
            'POST',
            '/webhook/whatsapp',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['entry' => [['changes' => [['value' => ['messages' => [$mesaj]]]]]]], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful('webhook her durumda 200 dönmeli (Meta retry yapmasın)');
    }

    private function sql(string $sorgu): void
    {
        $this->conn->executeStatement($sorgu, [self::OGRENCI_NO]);
        $this->em->clear();
    }

    private function adim(string $adim): void
    {
        $this->conn->executeStatement(
            'UPDATE student_profile SET pending_flow_step = ? WHERE student_id = ?',
            [$adim, self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function tanitimBaglamiAc(): void
    {
        $this->sql('UPDATE student_profile SET tanitim_yaniti_bekleniyor_at = NOW() WHERE student_id = ?');
    }

    /**
     * Her senaryo TEMİZ bir profille başlar — aksi halde bir senaryonun yan etkisi (örn. 25.
     * senaryonun yazdığı `silence_until`) sonrakini sessizce başka dala düşürürdü.
     */
    private function durumuSifirla(): void
    {
        $this->conn->executeStatement(
            "UPDATE student_profile SET
                pending_flow_step = NULL, silence_until = NULL, current_state = 'YENİ',
                mesaj_cikisi_at = NULL, mesaj_cikisi_kaynagi = NULL, cikis_onayi_bekleniyor_at = NULL,
                tanitim_yaniti_bekleniyor_at = NULL, akis_tamamlandi_bildirildi = 0,
                secenek_hatirlatmasi_gonderildi = 0, oturumda_sayi_yazildi = 0,
                gunluk_sinir_bildirildi_at = NULL, daily_message_count = 0, daily_message_at = NULL,
                oturum_kaynagi = NULL, oturum_id = NULL, last_barrier_type = NULL,
                last_barrier_type_set_at = NULL, weekly_hours_available = NULL,
                enrollment_motivation = NULL, preferred_study_time = NULL,
                time_barrier_choice = NULL, difficulty_barrier_choice = NULL, difficulty_note_text = NULL,
                motivation_barrier_choice = NULL
             WHERE student_id = ?",
            [self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function profil(): StudentProfile
    {
        $this->em->clear();
        $profil = $this->profilRepo->find(self::OGRENCI_NO);
        self::assertNotNull($profil, 'test profili bulunamadı');

        return $profil;
    }

    private function ogrenciyiOlustur(): void
    {
        $this->satirlariSil();
        $this->conn->executeStatement(
            'INSERT INTO ogrenci (ogrenci_no, cinsiyet, dogum_tarihi, ad, soyad, telefon_numarasi)
             VALUES (?, ?, ?, ?, ?, ?)',
            [self::OGRENCI_NO, 'K', '2005-04-10', self::AD, 'Test', self::TELEFON],
        );
        // Doğum tarihi GY personasını üretir (bkz. CikisAkisiTest'teki aynı not).
        $this->conn->executeStatement(
            'INSERT INTO student_profile (student_id, messages_sent_this_week, updated_at)
             VALUES (?, 0, NOW())',
            [self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function satirlariSil(): void
    {
        $this->conn->executeStatement("DELETE FROM islenen_webhook_mesaji WHERE wamid LIKE 'wamid.test.%'");
        // `oturum_mesaji` DE silinmeli (2026-12-10'da bulundu): bu satır eksikti ve test şeması
        // 26 Kasım'dan beri öksüz satır biriktiriyordu (3788 satır) — öğrenci silinip mesaj
        // geçmişi kalıyordu. Dev şemasında aynı sınıf kalıntı bugün temizlendi.
        $this->conn->executeStatement('DELETE FROM oturum_mesaji WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
        // 2026-12-26: doz/sessizlik olay tablosu da temizlenmeli — `oturum_mesaji`'nde
        // unutulan aynı sınıf kalıntı (bkz. yukarıdaki not).
        $this->conn->executeStatement('DELETE FROM profil_degisiklik_gecmisi WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM scheduled_message WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM student_profile WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM ogrenci WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
    }
}
