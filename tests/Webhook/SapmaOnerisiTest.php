<?php

namespace App\Tests\Webhook;

use App\Enum\PreferredStudyTime;
use App\Enum\ZamanGuncellemeDurumu;
use App\Repository\StudentProfileRepository;
use App\Service\Saat;
use App\Service\WhatsAppClient;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * SAPMA ÖNERİSİNİN YANIT TARAFI (2026-12-31, İP-E).
 *
 * Soru PROAKTİF gider (Günlük Kontrol'ün üçüncü varyantı); burada sınanan, öğrencinin ona
 * verdiği yanıtın durum makinesini doğru hareket ettirmesi. Durum makinesinin tamamı ve
 * niçinleri {@see ZamanGuncellemeDurumu}'nde.
 *
 * NİÇİN ŞART: "bir kez sorulur" kuralını tutan TEK ŞEY bu alandır. Python her gece sıfırdan
 * koşuyor; durum yanlış hareket ederse sistem aynı soruyu her hafta sorar ve tasarımın
 * "ezmiyoruz, bir kez soruyoruz" vaadi sessizce dürtmeye döner.
 */
final class SapmaOnerisiTest extends WebTestCase
{
    private const int OGRENCI_NO = 998812;
    private const string TELEFON = '905000099812';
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

    /** RET: "kalsın" → beyan korunur, durum `reddedildi`, reddedilen dilim SAKLANIR. */
    public function testKalsinYazilincaReddedilir(): void
    {
        $this->soruyuKur(PreferredStudyTime::Sabah, 'Akşam');

        $this->mesajGonder('kalsın');

        $profil = $this->profil();
        self::assertSame(ZamanGuncellemeDurumu::Reddedildi, $profil->getZamanGuncellemeDurumu());
        self::assertSame(PreferredStudyTime::Sabah, $profil->getPreferredStudyTime(), 'beyan KORUNMALI');
        self::assertSame(
            'Akşam',
            $profil->getZamanOnerisiDilim(),
            'reddedilen dilim saklanmalı — "dilim değişti mi" testi buna bakıyor',
        );
        self::assertCount(1, $this->casus->gonderilenler);
    }

    /**
     * "Kalsın" YALNIZCA SORU AÇIKKEN tanınır. Bağlamsız bir "kalsın" hiçbir şey yapmamalı,
     * yoksa kelime genel bir anahtar kelimeye dönüşür ve öğrenci neyi onayladığını bilmeden
     * durum değiştirir.
     */
    public function testSoruAcikDegilkenKalsinEtkisiz(): void
    {
        $this->mesajGonder('kalsın');

        self::assertSame(ZamanGuncellemeDurumu::Yok, $this->profil()->getZamanGuncellemeDurumu());
    }

    /** KABUL: dilim adı yazmak hem beyanı günceller hem soruyu KAPATIR. */
    public function testDilimYazilincaOneriKapanir(): void
    {
        $this->soruyuKur(PreferredStudyTime::Sabah, 'Akşam');

        $this->mesajGonder('Akşam');

        $profil = $this->profil();
        self::assertSame(PreferredStudyTime::Aksam, $profil->getPreferredStudyTime());
        self::assertSame(ZamanGuncellemeDurumu::Yok, $profil->getZamanGuncellemeDurumu());
        self::assertNull($profil->getZamanOnerisiDilim(), 'bekleyen iddia kalmamalı');
    }

    /**
     * ÖNERİLENDEN BAŞKA BİR DİLİM YAZMAK DA KABULDÜR — soru "şunu onaylıyor musun" değil,
     * "zamanını güncellemek ister misin". Öğrenci üçüncü bir dilim yazarsa o yazılır ve soru
     * yine kapanır.
     */
    public function testBaskaDilimYazmakDaOneriyiKapatir(): void
    {
        $this->soruyuKur(PreferredStudyTime::Sabah, 'Akşam');

        $this->mesajGonder('Gece');

        $profil = $this->profil();
        self::assertSame(PreferredStudyTime::Gece, $profil->getPreferredStudyTime());
        self::assertSame(ZamanGuncellemeDurumu::Yok, $profil->getZamanGuncellemeDurumu());
    }

    /**
     * TAVAN SAYACI YANITTA ARTMAZ — soru gönderildiğinde artmıştı. Sayaç SORULARI sayar,
     * yanıtları değil; ret de kabul de aynı soruya verilmiş cevaptır.
     */
    public function testYanitTavanSayacınıArtirmaz(): void
    {
        $this->soruyuKur(PreferredStudyTime::Sabah, 'Akşam');
        self::assertSame(1, $this->profil()->getZamanOnerisiSayisi());

        $this->mesajGonder('kalsın');

        self::assertSame(1, $this->profil()->getZamanOnerisiSayisi());
    }

    /** Buton basışı "kalsın" sayılmaz — yazılan metin ile basılan buton farklı olaylar. */
    public function testButonBasisiKalsinSayilmaz(): void
    {
        $this->soruyuKur(PreferredStudyTime::Sabah, 'Akşam');

        $this->mesajGonder('kalsın', 'button');

        self::assertSame(
            ZamanGuncellemeDurumu::Soruldu,
            $this->profil()->getZamanGuncellemeDurumu(),
            'buton basışı bir YAZMA değildir',
        );
    }

    /** Cümle içindeki "kalsın" tanınmaz — doz/dilim ile aynı tam metin disiplini. */
    public function testCumleIcindekiKalsinTaninmaz(): void
    {
        $this->soruyuKur(PreferredStudyTime::Sabah, 'Akşam');

        $this->mesajGonder('bence böyle kalsın daha iyi');

        self::assertSame(ZamanGuncellemeDurumu::Soruldu, $this->profil()->getZamanGuncellemeDurumu());
    }

    // --- yardımcılar -------------------------------------------------------------------

    /** Soru GÖNDERİLMİŞ gibi kurar: beyan + durum `soruldu` + önerilen dilim + sayaç 1. */
    private function soruyuKur(PreferredStudyTime $beyan, string $onerilen): void
    {
        $this->conn->executeStatement(
            "UPDATE student_profile SET preferred_study_time = ?, zaman_guncelleme_durumu = 'soruldu',
             zaman_onerisi_dilim = ?, zaman_onerisi_sayisi = 1 WHERE student_id = ?",
            [$beyan->value, $onerilen, self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function profil(): \App\Entity\StudentProfile
    {
        $this->em->clear();

        return $this->profilRepo->find(self::OGRENCI_NO);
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

    private function ogrenciyiOlustur(): void
    {
        $this->satirlariSil();
        $this->conn->executeStatement(
            'INSERT INTO ogrenci (ogrenci_no, cinsiyet, dogum_tarihi, ad, soyad, telefon_numarasi)
             VALUES (?, ?, ?, ?, ?, ?)',
            [self::OGRENCI_NO, 'E', '1990-04-06', 'Sapma', 'Test', self::TELEFON],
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
