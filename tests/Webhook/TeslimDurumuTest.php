<?php

namespace App\Tests\Webhook;

use App\Enum\WhatsAppTemplate;
use App\Repository\StudentProfileRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Meta'nın `statuses` bildirimlerinin işlenmesi — özellikle teslim EDİLEMEYEN T0 gönderiminde
 * tanıtım bağlamı damgasının geri alınması (2026-12-10).
 *
 * GERÇEK VAKA: T0 gönderimi Meta tarafından kabul edildi (wamid döndü, komut damgayı yazdı),
 * 9 saniye sonra `failed` bildirimi geldi — hata **131049**, *"In order to maintain a healthy
 * ecosystem engagement, the message failed to be delivered."* (MARKETING kategorisine
 * uygulanan kullanıcı başına tavan). Öğrenci mesajı HİÇ görmedi ama "T0 bağlamında" işaretli
 * kaldı; o haliyle yazacağı ilk metin görmediği bir mesaja yanıt sayılır ve çıkış ifadesi
 * olursa çıkış GERİ DÖNÜŞSÜZ olur. Bu test o deliğin kapandığını sabitler.
 *
 * Kurulum gerekçeleri {@see CikisAkisiTest} docblock'unda. Öğrenci numarası 998807.
 */
final class TeslimDurumuTest extends WebTestCase
{
    private const int OGRENCI_NO = 998807;
    private const string TELEFON = '905000099887';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Connection $conn;
    private StudentProfileRepository $profilRepo;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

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

    public function testTeslimEdilemeyenT0DamgasiniGeriAlir(): void
    {
        $wamid = $this->gidenKaydiOlustur(sprintf('[şablon: %s_yy]', WhatsAppTemplate::TanitimT0->value));
        $this->tanitimBaglamiAc();

        $this->durumBildir($wamid, 'failed', [[
            'code' => 131049,
            'title' => 'This message was not delivered to maintain healthy ecosystem engagement.',
        ]]);

        $this->em->clear();
        $profil = $this->profilRepo->find(self::OGRENCI_NO);
        self::assertNotNull($profil);
        self::assertFalse(
            $profil->tanitimYanitiBekleniyorMu(),
            'T0 teslim edilemediyse öğrenci "T0 bağlamında" sayılmamalı — hayalet mesaja yanıt riski',
        );

        $satir = $this->conn->fetchAssociative('SELECT basarisiz_at, hata_detay FROM oturum_mesaji WHERE wamid = ?', [$wamid]);
        self::assertNotFalse($satir);
        self::assertNotNull($satir['basarisiz_at'], 'başarısızlık veritabanına yazılmalı (log yeterli değil)');
        self::assertStringContainsString('131049', (string) $satir['hata_detay'], 'hata kodu sorgulanabilir olmalı');
    }

    /**
     * Proaktif tetikleyici mesajının başarısızlığı T0 damgasına DOKUNMAMALI — damga yalnızca
     * T0'a ait ve iki kanal aynı `statuses` yolunu paylaşıyor.
     */
    public function testT0DisiBasarisizlikDamgayaDokunmaz(): void
    {
        $wamid = $this->gidenKaydiOlustur('[şablon: tetikleyici_t2_normal_v1_v3_yy]');
        $this->tanitimBaglamiAc();

        $this->durumBildir($wamid, 'failed', [['code' => 131049, 'title' => 'drop']]);

        $this->em->clear();
        self::assertTrue(
            $this->profilRepo->find(self::OGRENCI_NO)->tanitimYanitiBekleniyorMu(),
            'T0 dışı bir mesajın başarısızlığı tanıtım bağlamını düşürmemeli',
        );
    }

    public function testTeslimEdilenMesajDamgayiKorurVeIsaretlenir(): void
    {
        $wamid = $this->gidenKaydiOlustur(sprintf('[şablon: %s_yy]', WhatsAppTemplate::TanitimT0->value));
        $this->tanitimBaglamiAc();

        $this->durumBildir($wamid, 'delivered');

        $this->em->clear();
        self::assertTrue(
            $this->profilRepo->find(self::OGRENCI_NO)->tanitimYanitiBekleniyorMu(),
            'teslim edilen T0 bağlamı korunmalı',
        );
        $satir = $this->conn->fetchAssociative('SELECT teslim_edildi_at, basarisiz_at FROM oturum_mesaji WHERE wamid = ?', [$wamid]);
        self::assertNotNull($satir['teslim_edildi_at']);
        self::assertNull($satir['basarisiz_at']);
    }

    /** Bilinmeyen wamid (ör. başka bir sistemin mesajı) sessizce yok sayılmalı, patlamamalı. */
    public function testBilinmeyenWamidSessizceGecer(): void
    {
        $this->tanitimBaglamiAc();

        $this->durumBildir('wamid.test.bilinmeyen.'.bin2hex(random_bytes(6)), 'failed', [['code' => 131049]]);

        $this->em->clear();
        self::assertTrue($this->profilRepo->find(self::OGRENCI_NO)->tanitimYanitiBekleniyorMu());
    }

    // --- yardımcılar --------------------------------------------------------------------

    /** @param list<array<string, mixed>>|null $hatalar */
    private function durumBildir(string $wamid, string $status, ?array $hatalar = null): void
    {
        $kayit = [
            'id' => $wamid,
            'status' => $status,
            'timestamp' => (string) time(),
            'recipient_id' => self::TELEFON,
        ];
        if (null !== $hatalar) {
            $kayit['errors'] = $hatalar;
        }

        $this->client->request(
            'POST',
            '/webhook/whatsapp',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['entry' => [['changes' => [['value' => ['statuses' => [$kayit]]]]]]], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful('webhook her durumda 200 dönmeli');
    }

    private function gidenKaydiOlustur(string $metin): string
    {
        $wamid = 'wamid.test.'.bin2hex(random_bytes(10));
        $this->conn->insert('oturum_mesaji', [
            'ogrenci_no' => self::OGRENCI_NO,
            'oturum_id' => null,
            'yon' => 'giden',
            'metin' => $metin,
            'wamid' => $wamid,
            'olusturulan_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ]);

        return $wamid;
    }

    private function tanitimBaglamiAc(): void
    {
        $this->conn->executeStatement(
            'UPDATE student_profile SET tanitim_yaniti_bekleniyor_at = NOW() WHERE student_id = ?',
            [self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function ogrenciyiOlustur(): void
    {
        $this->satirlariSil();
        $this->conn->executeStatement(
            'INSERT INTO ogrenci (ogrenci_no, cinsiyet, dogum_tarihi, ad, soyad, telefon_numarasi)
             VALUES (?, ?, ?, ?, ?, ?)',
            [self::OGRENCI_NO, 'E', '1988-04-06', 'Teslim', 'Test', self::TELEFON],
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
        $this->conn->executeStatement('DELETE FROM oturum_mesaji WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
        // 2026-12-26: doz/sessizlik olay tablosu da temizlenmeli — `oturum_mesaji`'nde
        // unutulan aynı sınıf kalıntı (bkz. yukarıdaki not).
        $this->conn->executeStatement('DELETE FROM profil_degisiklik_gecmisi WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM student_profile WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM ogrenci WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
    }
}
