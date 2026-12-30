<?php

namespace App\Tests\Webhook;

use App\Entity\StudentProfile;
use App\Enum\Persona;
use App\Enum\WeeklyHoursAvailable;
use App\Enum\WeeklyHoursKaynagi;
use App\Repository\StudentProfileRepository;
use App\Service\EngagementFlowMessages;
use App\Service\ProfilDegisiklikGecmisi;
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

        // 2026-12-26 (jüri oturumu 01, S2): doz düşürme sinyali `profil_degisiklik_gecmisi`'ne
        // dayanıyor. Satır yazılmazsa olumsuz sonuç izleme protokolünün üç sinyalinden biri
        // sessizce ölür — yazım flush sonrasına taşındığı için `php -l` bunu hiç görmez.
        $olaylar = $this->dozOlaylari();
        self::assertCount(1, $olaylar, 'doz değişimi tam olarak bir olay satırı yazmalı');
        self::assertSame('weekly_hours_available', $olaylar[0]['alan']);
        self::assertNull($olaylar[0]['eski_deger'], 'profil testte dozsuz açılıyor');
        self::assertSame(WeeklyHoursAvailable::UcGun->value, $olaylar[0]['yeni_deger']);
        self::assertSame('rakam', $olaylar[0]['kaynak']);

        // 2026-12-27: gelen mesajın tipi de yazılmalı. Başarılı doz değişimi zaten
        // profil_degisiklik_gecmisi'nde; bu kolon REDDEDİLEN denemeleri de ölçülebilir kılıyor.
        self::assertSame('doz_rakami', $this->sonGelenYanitTipi());
    }

    /**
     * ASIL VAKA, uçtan uca: öğrenci sohbette yukarı kaydırıp geçmiş bir mesajın "Mesaj
     * göndermeyin" butonuna basıyor. Açık adım o butona ait olmadığı için basış hiçbir şey
     * YAPMIYOR — ama artık kayda geçiyor. Bugüne kadar bu olay hiçbir tabloda görünmüyordu.
     */
    public function testBayatCikisNiyetiKaydaGecer(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Mesaj göndermeyin', 'interactive');

        self::assertSame('bayat_cikis_niyeti', $this->sonGelenYanitTipi());
        self::assertFalse($this->profil()->mesajCikisiIstendiMi(), 'bayat basış çıkış UYGULAMAZ');
        self::assertNull($this->profil()->getSilenceUntil(), 'bayat basış susturma da yazmaz');
    }

    /** Serbest metin ayrı tip — "bayat buton" ile karışmamalı. */
    public function testSerbestMetinSerbestMetinOlarakKaydedilir(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('hocam sınav tarihi değişti mi');

        self::assertSame('serbest_metin', $this->sonGelenYanitTipi());
    }

    // --- bayat basış bildirimleri (2026-12-27) -------------------------------------------

    /**
     * Bayat ÇIKIŞ NİYETİ karşılıksız kalmaz: eylem uygulanmaz ama yol gösterilir ve metin
     * çıkış ifadesini BİREBİR içerir (eşleşme tam dizgi olduğu için en ufak fark çıkışı
     * erişilemez kılar).
     */
    public function testBayatCikisNiyetineYolGosterenYanitGider(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Mesaj göndermeyin', 'interactive');

        self::assertSame(
            EngagementFlowMessages::bayatCikisNiyeti(Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );
        self::assertStringContainsString('mesaj göndermeyi durdur', $this->casus->sonMetin());
        self::assertFalse($this->profil()->mesajCikisiIstendiMi(), 'eylem UYGULANMAZ');
        self::assertNull($this->profil()->getSilenceUntil(), 'susturma da yazılmaz');
    }

    /**
     * Çıkış niyeti OTURUM SINIRINDAN MUAF — bir rıza talebini "bu oturumda zaten cevap verdim"
     * diye yutmak, S1'in bulduğu arızanın aynısı olurdu.
     */
    public function testBayatCikisNiyetiOturumdaBirKezIleSinirliDegildir(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Mesaj göndermeyin', 'interactive');
        $this->casus->sifirla();
        $this->mesajGonder('Mesaj göndermeyin', 'interactive');

        self::assertSame(1, $this->casus->sayi(), 'ikinci basış da karşılık almalı');
        self::assertSame(
            EngagementFlowMessages::bayatCikisNiyeti(Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );
    }

    /** Durdurma niyeti taşımayan bayat buton: akış kapalıyken kendi metnini alır. */
    public function testBayatButonAkisKapaliMetniniAlir(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Şimdi başla', 'interactive');

        self::assertSame('bayat_buton', $this->sonGelenYanitTipi());
        self::assertSame(
            EngagementFlowMessages::bayatBasisAkisKapali(Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );
    }

    /** Bayat buton bildirimi OTURUMDA BİR KEZ — ikinci basışta sessiz kalınır. */
    public function testBayatButonBildirimiOturumdaBirKez(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Şimdi başla', 'interactive');
        $this->casus->sifirla();
        $this->mesajGonder('Daha sonra', 'interactive');

        self::assertSame(0, $this->casus->sayi(), 'ikinci bayat basışta sessiz kalınmalı');
        self::assertSame('bayat_buton', $this->sonGelenYanitTipi(), 'ama kayda yine geçmeli');
    }

    /**
     * İki bütçe AYRI: bayat basış bildirimi, serbest metne verilen "akış tamamlandı"
     * bildiriminin hakkını harcamamalı.
     */
    public function testBayatBasisSerbestMetinHakkiniHarcamaz(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Şimdi başla', 'interactive');
        $this->casus->sifirla();
        $this->mesajGonder('bir şey sormak istiyorum');

        self::assertSame(1, $this->casus->sayi(), 'serbest metin kendi karşılığını almalı');
    }

    /**
     * Aynı değer yeniden yazıldığında İKİNCİ bir olay satırı OLUŞMAMALI: anket import'u her
     * koşumda 53 binden fazla profile aynı değeri yazıyor, koşulsuz kayıt tabloyu her gece
     * aynı satırlarla şişirirdi. Muhafız yazıcı servisin içinde, çağıranda değil.
     */
    public function testAyniDegerYenidenYazilirsaIkinciOlayYazilmaz(): void
    {
        $this->tanitimBaglamiAc();
        $this->mesajGonder('3');
        self::assertCount(1, $this->dozOlaylari());

        static::getContainer()->get(ProfilDegisiklikGecmisi::class)->dozKaydet(
            self::OGRENCI_NO,
            WeeklyHoursAvailable::UcGun,
            WeeklyHoursAvailable::UcGun,
            WeeklyHoursKaynagi::Anket,
            new \DateTimeImmutable(),
        );

        self::assertCount(1, $this->dozOlaylari(), 'değişmeyen değer için satır yazılmamalı');
    }

    /** Dozu DEĞİŞEN ikinci bir yazım ise seriye eklenmeli — "salınım" sorusu buna dayanıyor. */
    public function testDozDegisirseIkinciOlayYazilir(): void
    {
        $this->tanitimBaglamiAc();
        $this->mesajGonder('3');

        static::getContainer()->get(ProfilDegisiklikGecmisi::class)->dozKaydet(
            self::OGRENCI_NO,
            WeeklyHoursAvailable::UcGun,
            WeeklyHoursAvailable::BirGun,
            WeeklyHoursKaynagi::Buton,
            new \DateTimeImmutable(),
        );

        $olaylar = $this->dozOlaylari();
        self::assertCount(2, $olaylar);
        self::assertSame(WeeklyHoursAvailable::UcGun->value, $olaylar[1]['eski_deger']);
        self::assertSame(WeeklyHoursAvailable::BirGun->value, $olaylar[1]['yeni_deger']);
        self::assertSame('buton', $olaylar[1]['kaynak']);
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

    /**
     * Son gelen mesajın `yanit_tipi`'si — uçtan uca bağlantıyı doğrular (denetleyici →
     * sınıflandırıcı → loglayıcı → kolon). Birim testleri sınıflandırma MANTIĞINI kapsıyor
     * ama yazımın gerçekten olduğunu yalnızca bu gösterir.
     */
    private function sonGelenYanitTipi(): ?string
    {
        $tip = $this->conn->fetchOne(
            "SELECT yanit_tipi FROM oturum_mesaji
             WHERE ogrenci_no = ? AND yon = 'gelen' ORDER BY id DESC LIMIT 1",
            [self::OGRENCI_NO],
        );

        return false === $tip || null === $tip ? null : (string) $tip;
    }

    /**
     * `profil_degisiklik_gecmisi`'ndeki doz olayları, yazılma sırasıyla.
     *
     * @return list<array<string, mixed>>
     */
    private function dozOlaylari(): array
    {
        return $this->conn->fetchAllAssociative(
            "SELECT alan, eski_deger, yeni_deger, kaynak FROM profil_degisiklik_gecmisi
             WHERE student_id = ? AND alan = 'weekly_hours_available' ORDER BY id",
            [self::OGRENCI_NO],
        );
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
        // 2026-12-26: doz/sessizlik olay tablosu da silinmeli — `oturum_mesaji`'nde unutulan
        // aynı sınıf kalıntı (bkz. yukarıdaki not).
        $this->conn->executeStatement('DELETE FROM profil_degisiklik_gecmisi WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM scheduled_message WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM student_profile WHERE student_id = ?', [self::OGRENCI_NO]);
        $this->conn->executeStatement('DELETE FROM ogrenci WHERE ogrenci_no = ?', [self::OGRENCI_NO]);
    }
}
