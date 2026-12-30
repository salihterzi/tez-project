<?php

namespace App\Tests\Webhook;

use App\Enum\FlowStep;
use App\Enum\PreferredStudyTime;
use App\Repository\StudentProfileRepository;
use App\Service\Saat;
use App\Service\WhatsAppClient;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Saat enjeksiyonunun GERÇEKTEN çalıştığının kanıtı (2026-12-10) — dönem simülasyonunun
 * ön koşulu.
 *
 * NİYE BU TEST ŞART: `new \DateTimeImmutable()` çağrılarını servise taşımak, testler geçmeye
 * devam ettiği sürece "çalışıyor" gibi görünür — ama gerçek soru şu: sahte saati koyduğumuzda
 * veritabanına SİMÜLE zaman mı yazılıyor, yoksa hâlâ gerçek zaman mı? İki kritik alan
 * doğrulanıyor, ikisi de mantık taşıyor:
 *
 *   - `preference_set_at` → beyanın ne zaman verildiği damgası.
 *     2026-12-30 NOTU: bu damga ARTIK MANTIK TAŞIMIYOR — ona bağlı olan 14 günlük deneme
 *     penceresi {@see \App\Service\MessageTimePriorityResolver}'dan silindi (gözlem artık
 *     beyanı hiç ezmiyor). Test yine de duruyor: damgayı vuran kod
 *     ({@see \App\Entity\StudentProfile::setPreferredStudyTime()}) hâlâ enjekte edilen saati
 *     kullanmak zorunda, yoksa simüle takvimde anlamsız bir tarih yazar. Yani bu artık bir
 *     mantık testi değil, SAAT ENJEKSİYONUNUN kendi testidir.
 *   - `silence_until` → "1 hafta sonra" yanıtının süresi. Gerçek zamana bağlı kalsa 14 haftayı
 *     dakikalara sıkıştıran bir koşumda öğrenci sonuna kadar susturulmuş kalırdı.
 */
final class SaatEnjeksiyonuTest extends WebTestCase
{
    private const int OGRENCI_NO = 998810;
    private const string TELEFON = '905000099810';
    private const string SIMULE_AN = '2027-03-15 09:00:00';

    private KernelBrowser $client;
    private SahteSaat $saat;
    private EntityManagerInterface $em;
    private Connection $conn;
    private StudentProfileRepository $profilRepo;
    private int $wamidSayaci = 0;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        // Saat de WhatsApp istemcisi gibi değiştirilir. YALNIZCA `App\Service\Saat` kimliğiyle:
        // denetleyici/komutlar `ClockInterface` istiyor ama konteyner o takma adı derleme
        // sırasında `App\Service\Saat` servisine ÇÖZÜP kaldırıyor (`debug:container`: "service
        // or alias has been removed or inlined"). Kaldırılmış bir kimliğe `set()` denemek
        // istisna fırlatır ve çekirdeği ayakta bırakır — sonraki testler "kernel already
        // booted" ile zincirleme düşer (2026-12-10, çalıştırılarak bulundu).
        $this->saat = new SahteSaat(self::SIMULE_AN);
        static::getContainer()->set(Saat::class, $this->saat);
        static::getContainer()->set(WhatsAppClient::class, new CasusWhatsAppClient());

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

    public function testTercihDamgasiSimuleZamanaYazilir(): void
    {
        $this->adimiKur(FlowStep::ZamanGunSaatiBekleniyor);

        $this->mesajGonder('Sabah', 'button');

        $this->em->clear();
        $profil = $this->profilRepo->find(self::OGRENCI_NO);
        self::assertSame(PreferredStudyTime::Sabah, $profil->getPreferredStudyTime());

        // 2026-12-30: `preferred_message_time` kolonu SİLİNDİ. Beyanın tek yetkili kaynağı
        // `preferred_study_time`; saate çevrimi gönderim anında `baslangicSaati()` yapar.
        // Eski satır `getPreferredMessageTime()` ile '09:00' bekliyordu — aynı değeri artık
        // dilimin kendisinden doğruluyoruz.
        self::assertSame('09:00', $profil->getPreferredStudyTime()?->baslangicSaati()?->format('H:i'));

        self::assertSame(
            '2027-03-15 09:00:00',
            $profil->getPreferenceSetAt()?->format('Y-m-d H:i:s'),
            'preference_set_at SİMÜLE zamana yazılmalı — damgayı setPreferredStudyTime() vuruyor',
        );
    }

    public function testAraVermeSuresiSimuleZamandanSayilir(): void
    {
        $this->adimiKur(FlowStep::ZamanDonusSuresiBekleniyor);

        $this->mesajGonder('1 hafta sonra', 'button');

        $this->em->clear();
        $silence = $this->profilRepo->find(self::OGRENCI_NO)->getSilenceUntil();

        self::assertSame(
            '2027-03-22',
            $silence?->format('Y-m-d'),
            '"1 hafta sonra" simüle zamandan +7 gün olmalı, gerçek şimdiden değil',
        );
    }

    /** Gelen/giden satırların damgası da simüle zaman olmalı; yoksa tarih bazlı çizelge yalan söyler. */
    public function testOturumMesajiDamgalariSimuleZaman(): void
    {
        $this->adimiKur(FlowStep::T1YanitiBekleniyor);

        $this->mesajGonder('Şimdi başla', 'button');

        $satirlar = $this->conn->fetchAllAssociative(
            'SELECT yon, olusturulan_at FROM oturum_mesaji WHERE ogrenci_no = ? ORDER BY id',
            [self::OGRENCI_NO],
        );

        self::assertCount(2, $satirlar, 'bir gelen bir giden satır beklenir');
        foreach ($satirlar as $satir) {
            self::assertStringStartsWith('2027-03-15 09:00', (string) $satir['olusturulan_at'], $satir['yon']);
        }
    }

    /** Saat ilerletilebilmeli — simülasyon gün içinde birkaç tik koşturacak. */
    public function testSaatIlerletilebilir(): void
    {
        $this->saat->ayarla('2027-04-01 19:30:00');
        $this->adimiKur(FlowStep::ZamanGunSaatiBekleniyor);

        $this->mesajGonder('Akşam', 'button');

        $this->em->clear();
        self::assertSame(
            '2027-04-01 19:30:00',
            $this->profilRepo->find(self::OGRENCI_NO)->getPreferenceSetAt()?->format('Y-m-d H:i:s'),
        );
    }

    // --- yardımcılar --------------------------------------------------------------------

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
            'UPDATE student_profile SET pending_flow_step = ?, silence_until = NULL,
             preference_set_at = NULL, preferred_study_time = NULL
             WHERE student_id = ?',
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
            [self::OGRENCI_NO, 'E', '1990-04-06', 'Saat', 'Test', self::TELEFON],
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
        // 2026-12-26: doz/sessizlik olay tablosu da temizlenmeli — `oturum_mesaji`'nde
        // unutulan aynı sınıf kalıntı (bkz. yukarıdaki not).
        $this->conn->executeStatement('DELETE FROM profil_degisiklik_gecmisi WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM student_profile WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM ogrenci WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
    }
}
