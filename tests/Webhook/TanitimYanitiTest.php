<?php

namespace App\Tests\Webhook;

use App\Entity\StudentProfile;
use App\Enum\Persona;
use App\Enum\WeeklyHoursAvailable;
use App\Enum\WeeklyHoursKaynagi;
use App\Repository\StudentProfileRepository;
use App\Service\EngagementFlowMessages;
use App\Service\WhatsAppClient;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tanıtım (T0) mesajından sonra öğrenciden gelen İLK mesaja ne olduğu (2026-12-08).
 *
 * NİYE AYRI BİR TEST: T0'a "Tamam" diyen öğrenci, düzeltmeden önce
 * {@see EngagementFlowMessages::akisTamamlandiBilgilendirmesi()}'ne düşüyor ve ilk temasta
 * "Bu konuşmayı tamamlamıştık, bekleyen bir soru yok" cümlesini görüyordu. İkinci ve daha
 * sinsi arıza: T0, {@see \App\Entity\StudentProfile::oturumuBaslat()}'ı ÇAĞIRMADIĞI için
 * `akis_tamamlandi_bildirildi` bayrağı haftalar önceki bir oturumdan kalma `true` olabiliyor
 * ve o durumda öğrencinin ilk temasa verdiği yanıt HİÇ karşılık almıyordu. İkisi de yalnızca
 * {@see \App\Controller\WhatsAppWebhookController}'da yaşıyor — `app:simule-webhook-yaniti`
 * bu dalı hiç görmez (o komut doğrudan {@see \App\Service\WebhookYanitRouter}'ı çağırıyor).
 *
 * Kurulum gerekçeleri (disableReboot, küresel tekil wamid, AYRI `whatsapp_messenger_test`
 * şeması) {@see CikisAkisiTest} docblock'unda ayrıntılı anlatılıyor; burada tekrarlanmıyor.
 * Öğrenci numarası o testle ÇAKIŞMAMASI için 998802.
 */
final class TanitimYanitiTest extends WebTestCase
{
    private const int OGRENCI_NO = 998802;
    private const string TELEFON = '905000099881';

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

    // --- T0 bağlamı: kendi metni gider -------------------------------------------------

    public function testTanitimaTamamDenildigindeTanitimaOzguMetinGider(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Tamam', 'button');

        self::assertSame(1, $this->casus->sayi(), 'tam bir karşılık gitmeli');
        self::assertSame(
            EngagementFlowMessages::tanitimYanitiAlindi(Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );
        self::assertStringNotContainsString(
            'tamamlamıştık',
            $this->casus->sonMetin(),
            'ilk temasta tamamlanmış bir konuşma YOK — eski metnin asıl arızası buydu',
        );
    }

    /** Buton değil serbest metin de T0 bağlamıdır: öğrenci "bu ne?" diye yazabilir. */
    public function testTanitimBaglamindaSerbestMetneDeAyniKarsilikGider(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('bu ne, anlamadım');

        self::assertSame(
            EngagementFlowMessages::tanitimYanitiAlindi(Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );
    }

    /**
     * ASIL REGRESYON: T0 oturum açmadığı için bayat `akis_tamamlandi_bildirildi` bayrağı
     * öğrencinin ilk temasa verdiği yanıtı susturuyordu. Tanıtım bağlamı o hakkın dışında.
     */
    public function testBayatOturumHakkiTanitimYanitiniSusturmaz(): void
    {
        $this->bayrakKur(akisTamamlandiBildirildi: true);
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Tamam', 'button');

        self::assertSame(1, $this->casus->sayi(), 'haftalar önceki bir oturumun bayrağı ilk temasa engel olmamalı');
        self::assertSame(
            EngagementFlowMessages::tanitimYanitiAlindi(Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );
    }

    /**
     * Muafiyet TEK SEFERLİK olmalı: işaretçi ilk mesajda temizlendiği için ikinci mesaj
     * normal "oturumda bir kez" kuralına tabidir ve sessiz kalınır.
     */
    public function testIkinciMesajaKarsilikGitmez(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Tamam', 'button');
        self::assertSame(1, $this->casus->sayi());
        $this->casus->sifirla();

        $this->mesajGonder('peki ne zaman başlıyor');

        self::assertSame(0, $this->casus->sayi(), 'bildirim hakkı ilk mesajda harcandı');
        self::assertTrue($this->profil()->akisTamamlandiBildirildiMi(), 'bayrak yazılmış olmalı');
        self::assertNull($this->profil()->getTanitimYanitiBekleniyorAt(), 'işaretçi ilk mesajda temizlenmeli');
    }

    // --- bağlam yokken davranış DEĞİŞMEDİ ----------------------------------------------

    public function testTanitimBaglamiYokkenEskiMetinKorunur(): void
    {
        $this->mesajGonder('merhaba nasılsınız');

        self::assertSame(
            EngagementFlowMessages::akisTamamlandiBilgilendirmesi(Persona::GencYakinlik),
            $this->casus->sonMetin(),
            'T0 bağlamı dışındaki serbest metin eski dalında kalmalı',
        );
    }

    /**
     * Sıra kontrolü: T0 bağlamında bile SAYI dalı önce gelir — öğrenci "3" yazdıysa niyeti
     * gün sayısını ayarlamaktır, ona tanıtım karşılığı göndermek talebi yutardı.
     */
    public function testTanitimBaglamindaSayiYazilirsaGunSayisiGuncellenir(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('3');

        self::assertSame(WeeklyHoursAvailable::UcGun, $this->profil()->getWeeklyHoursAvailable());
        self::assertSame(
            EngagementFlowMessages::gunSayisiGuncellendi(WeeklyHoursAvailable::UcGun, Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );

        // 2026-12-26 (jüri oturumu 01, S2): doz düşürme sinyali bu iki alana dayanıyor —
        // kaynak yazılmazsa öğrencinin kendi hamlesi, anket import'unun 53 binlik toplu
        // yazımından ayrıştırılamaz; damga yazılmazsa "dönemin kaçıncı haftasında düşürdü"
        // sorusu cevaplanamaz. İkisi de setter'ın İÇİNDE atılıyor, yani sessizce kaybolabilir.
        self::assertSame(WeeklyHoursKaynagi::Rakam, $this->profil()->getWeeklyHoursKaynagi());
        self::assertNotNull($this->profil()->getWeeklyHoursSetAt(), 'Doz değişiminin damgası yazılmalı');
    }

    /**
     * Aynı değer yeniden yazıldığında damga TAZELENMEMELİ: anket import'u her koşumda 53
     * binden fazla satıra aynı değeri yazıyor; koşulsuz damga seriyi içe aktarım tarihine
     * kaydırır ve hafta hafta karşılaştırmayı imkânsız kılar.
     */
    public function testAyniDegerYenidenYazilirsaDamgaTazelenmez(): void
    {
        $this->tanitimBaglamiAc();
        $this->mesajGonder('3');

        $ilkDamga = $this->profil()->getWeeklyHoursSetAt();
        self::assertNotNull($ilkDamga);

        $this->profil()->setWeeklyHoursAvailable(
            WeeklyHoursAvailable::UcGun,
            WeeklyHoursKaynagi::Anket,
            new \DateTimeImmutable('+10 days'),
        );

        // Nesne kimliği DEĞİL değer karşılaştırılıyor: profil yeniden hidrat edildiğinde
        // damga aynı anı taşıyan FARKLI bir DateTimeImmutable nesnesi olur.
        self::assertSame(
            $ilkDamga->format(\DateTimeInterface::ATOM),
            $this->profil()->getWeeklyHoursSetAt()?->format(\DateTimeInterface::ATOM),
        );
        self::assertSame(WeeklyHoursKaynagi::Rakam, $this->profil()->getWeeklyHoursKaynagi());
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

    private function profil(): StudentProfile
    {
        $this->em->clear();
        $profil = $this->profilRepo->find(self::OGRENCI_NO);
        self::assertNotNull($profil, 'test profili bulunamadı');

        return $profil;
    }

    private function tanitimBaglamiAc(): void
    {
        $this->conn->executeStatement(
            'UPDATE student_profile SET tanitim_yaniti_bekleniyor_at = NOW() WHERE student_id = ?',
            [self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function bayrakKur(bool $akisTamamlandiBildirildi): void
    {
        $this->conn->executeStatement(
            'UPDATE student_profile SET akis_tamamlandi_bildirildi = ? WHERE student_id = ?',
            [$akisTamamlandiBildirildi ? 1 : 0, self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function ogrenciyiOlustur(): void
    {
        $this->satirlariSil();
        $this->conn->executeStatement(
            'INSERT INTO ogrenci (ogrenci_no, cinsiyet, dogum_tarihi, ad, soyad, telefon_numarasi)
             VALUES (?, ?, ?, ?, ?, ?)',
            [self::OGRENCI_NO, 'K', '2005-04-10', 'Elif', 'Test', self::TELEFON],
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
        $this->conn->executeStatement('DELETE FROM scheduled_message WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM student_profile WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM ogrenci WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
    }
}
