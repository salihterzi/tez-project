<?php

namespace App\Tests\Webhook;

use App\Enum\DilimKaynagi;
use App\Enum\FlowStep;
use App\Enum\PreferredStudyTime;
use App\Enum\YanitTipi;
use App\Repository\StudentProfileRepository;
use App\Service\Saat;
use App\Service\WhatsAppClient;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * SAAT SELF-SERVİSİ (2026-12-30, İP-H) — öğrenci tek başına bir dilim adı yazarak gönderim
 * saatini kendisi ayarlar.
 *
 * NİÇİN BU TEST ŞART: bu dal, beyanı sessizce ezen mekanizmanın YERİNE geldi
 * ({@see \App\Service\MessageTimePriorityResolver}). Çalışmazsa, tasarımın "ezmiyoruz ama
 * kontrolü sana veriyoruz" vaadinin ikinci yarısı sessizce yok olur — ve bu, günlük mesajda
 * ÖĞRENCİYE SÖZ VERİLMİŞ bir yetenektir.
 *
 * Dozun ({@see \App\Controller\WhatsAppWebhookController::gunSayisiniGuncelle()}) birebir eşi
 * olduğu için aynı dört kapı sınanıyor: tam metin, açık akış yokken, oturumda bir kez,
 * günlük sayaçtan muaf. Beşinci kapı dozda YOK ve burada kritik: `!$butonBasisiMi`.
 */
final class SaatSelfServisTest extends WebTestCase
{
    private const int OGRENCI_NO = 998811;
    private const string TELEFON = '905000099811';
    private const string SIMULE_AN = '2027-03-15 09:00:00';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Connection $conn;
    private StudentProfileRepository $profilRepo;
    private CasusWhatsAppClient $casus;
    private int $wamidSayaci = 0;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        static::getContainer()->set(Saat::class, new SahteSaat(self::SIMULE_AN));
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

    /** Temel yol: dilim adı yazılır, beyan güncellenir, onay gider. */
    public function testDilimAdiYazilincaBeyanGuncellenir(): void
    {
        $this->mesajGonder('Akşam');

        self::assertSame(PreferredStudyTime::Aksam, $this->profil()->getPreferredStudyTime());
        self::assertSame('17:00', $this->profil()->getPreferredStudyTime()?->baslangicSaati()?->format('H:i'));

        self::assertCount(1, $this->casus->gonderilenler);
        self::assertStringContainsString('17:00', $this->casus->gonderilenler[0]['metin']);
        self::assertStringContainsString(
            'yarından itibaren',
            $this->casus->gonderilenler[0]['metin'],
            'onay, değişikliğin NE ZAMAN geçerli olacağını söylemeli — kuyruktaki mesaj eski saatiyle gidiyor',
        );
    }

    /**
     * BÜYÜK/KÜÇÜK HARF VE ÇEKİM: öğrenci yazıyor, butona basmıyor — "Gece" dördüncü dilim ve
     * WhatsApp'ın 3 buton sınırı yüzünden buton olarak hiç sunulamıyor, yani YAZILMAK zorunda.
     */
    public function testKucukHarfVeCekimliBicimTaninir(): void
    {
        $this->mesajGonder('geceleri');

        self::assertSame(PreferredStudyTime::Gece, $this->profil()->getPreferredStudyTime());
        self::assertSame('22:00', $this->profil()->getPreferredStudyTime()?->baslangicSaati()?->format('H:i'));
    }

    /** TAM METİN: cümle içindeki dilim adı güncelleme SAYILMAZ — dozdaki aynı disiplin. */
    public function testCumleIcindekiDilimAdiGuncellemez(): void
    {
        $this->mesajGonder('akşamları daha rahatım');

        self::assertNull(
            $this->profil()->getPreferredStudyTime(),
            'serbest metni yorumlamak, öğrencinin saatini sessizce değiştirmek olurdu',
        );
    }

    /**
     * BUTON BASIŞI SELF-SERVİS DEĞİLDİR — dozda olmayan, burada ZORUNLU olan kapı.
     *
     * Dilim adları aynı zamanda M1 saat sorusunun buton metinleri (Sabah/Öğle/Akşam). Geçmiş
     * bir mesajın butonuna BASAN öğrenci bir şey yazmıyor, eski bir mesaja dokunuyor; o
     * bayat basış dalına ait ve kendi açıklamasını orada buluyor.
     */
    public function testBayatButonBasisiSelfServisSayilmaz(): void
    {
        $this->mesajGonder('Sabah', 'button');

        self::assertNull(
            $this->profil()->getPreferredStudyTime(),
            'bayat buton basışı bir YAZMA değildir — kendi açıklamasını bayat basış dalında bulmalı',
        );
    }

    /**
     * AÇIK AKIŞ VARSA SELF-SERVİS DEVREDE DEĞİL — M1'in `ZamanGunSaatiBekleniyor` adımı TAM
     * OLARAK bir dilim adı bekliyor. Kapı olmasaydı akışın yanıtı self-servise kaçar, akış
     * açık kalırdı. Beyan yine güncellenir ama AKIŞ üzerinden, kaynak `buton` olarak.
     */
    public function testAcikAkisVarkenYanitAkisaGider(): void
    {
        $this->adimiKur(FlowStep::ZamanGunSaatiBekleniyor);

        $this->mesajGonder('Sabah');

        $profil = $this->profil();
        self::assertSame(PreferredStudyTime::Sabah, $profil->getPreferredStudyTime());
        self::assertNull($profil->getPendingFlowStep(), 'akış kapanmalı');
        self::assertFalse(
            $profil->oturumdaDilimYazildiMi(),
            'akış üzerinden gelen yanıt oturumun self-servis hakkını TÜKETMEMELİ',
        );
        self::assertSame(
            DilimKaynagi::Buton->value,
            $this->sonDilimKaynagi(),
            'kaynak akış butonu olmalı, self-servis değil',
        );
    }

    /** OTURUMDA BİR KEZ: ikinci dilim aynı oturumda ayarı DEĞİŞTİRMEZ. */
    public function testOturumdaIkinciDenemeDegistirmez(): void
    {
        $this->mesajGonder('Akşam');
        self::assertSame(PreferredStudyTime::Aksam, $this->profil()->getPreferredStudyTime());

        $this->mesajGonder('Sabah');

        self::assertSame(
            PreferredStudyTime::Aksam,
            $this->profil()->getPreferredStudyTime(),
            'onay mesajı günlük sayaçtan muaf — sınırsız değişiklik sınırsız giden mesaj demekti',
        );
    }

    /** İZ BIRAKIR: tezin "öğrenci zamanını KENDİ mi ayarladı" sorusu yalnızca buradan yanıtlanır. */
    public function testDegisiklikGecmiseYazilir(): void
    {
        $this->mesajGonder('Akşam');

        $satir = $this->conn->fetchAssociative(
            "SELECT alan, eski_deger, yeni_deger, kaynak FROM profil_degisiklik_gecmisi
              WHERE student_id = ? AND alan = 'preferred_study_time'",
            [self::OGRENCI_NO],
        );

        self::assertIsArray($satir);
        self::assertNull($satir['eski_deger']);
        self::assertSame('Akşam', $satir['yeni_deger'], 'dilim ADI yazılmalı, saat değil — eşleme tasarıma ait ve değişebilir');
        self::assertSame(DilimKaynagi::Yazarak->value, $satir['kaynak']);
    }

    /** ÖLÇÜM: reddedilen deneme de kayda geçer — dozdaki `DozRakami` ile aynı gerekçe. */
    public function testYanitTipiDilimAdiOlarakKaydedilir(): void
    {
        $this->mesajGonder('Akşam');

        self::assertSame(
            YanitTipi::DilimAdi->value,
            $this->conn->fetchOne(
                "SELECT yanit_tipi FROM oturum_mesaji WHERE ogrenci_no = ? AND yon = 'gelen' ORDER BY id DESC LIMIT 1",
                [self::OGRENCI_NO],
            ),
        );
    }

    /**
     * "DEĞİŞKEN" KABUL EDİLİR ama günlük mesajda ilan EDİLMEZ: yazanın niyeti açık ("beni bir
     * dilime sabitleme") ve bu meşru bir beyandır — gönderim gözleme düşer.
     */
    public function testDegiskenKabulEdilirVeGozlemeDuser(): void
    {
        $this->mesajGonder('Değişken');

        $profil = $this->profil();
        self::assertSame(PreferredStudyTime::Degisken, $profil->getPreferredStudyTime());
        self::assertNull($profil->getPreferredStudyTime()?->baslangicSaati());
        self::assertStringContainsString('erişim', $this->casus->gonderilenler[0]['metin']);
    }

    // --- yardımcılar -------------------------------------------------------------------

    private function profil(): \App\Entity\StudentProfile
    {
        $this->em->clear();

        return $this->profilRepo->find(self::OGRENCI_NO);
    }

    private function sonDilimKaynagi(): ?string
    {
        $deger = $this->conn->fetchOne(
            "SELECT kaynak FROM profil_degisiklik_gecmisi
              WHERE student_id = ? AND alan = 'preferred_study_time' ORDER BY id DESC LIMIT 1",
            [self::OGRENCI_NO],
        );

        return false === $deger ? null : (string) $deger;
    }

    private function mesajGonder(string $metin, string $tip = 'text'): void
    {
        ++$this->wamidSayaci;
        $wamid = sprintf('wamid.test.%s.%d', bin2hex(random_bytes(8)), $this->wamidSayaci);
        $mesaj = ['from' => self::TELEFON, 'id' => $wamid, 'type' => $tip];
        $mesaj += match ($tip) {
            'button' => ['button' => ['text' => $metin]],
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

        self::assertResponseIsSuccessful();
    }

    private function adimiKur(FlowStep $adim): void
    {
        $this->conn->executeStatement(
            'UPDATE student_profile SET pending_flow_step = ? WHERE student_id = ?',
            [$adim->value, self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function ogrenciyiOlustur(): void
    {
        $this->satirlariSil();
        $this->conn->executeStatement(
            'INSERT INTO ogrenci (ogrenci_no, cinsiyet, dogum_tarihi, ad, soyad, telefon_numarasi)
             VALUES (?, ?, ?, ?, ?, ?)',
            [self::OGRENCI_NO, 'E', '1990-04-06', 'Dilim', 'Test', self::TELEFON],
        );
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
        $this->conn->executeStatement('DELETE FROM oturum_mesaji WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM profil_degisiklik_gecmisi WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM student_profile WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM ogrenci WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
    }
}
