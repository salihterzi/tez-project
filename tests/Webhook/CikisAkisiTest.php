<?php

namespace App\Tests\Webhook;

use App\Entity\StudentProfile;
use App\Enum\CikisOnayi;
use App\Enum\FlowStep;
use App\Enum\MesajCikisiKaynagi;
use App\Enum\Persona;
use App\Repository\StudentProfileRepository;
use App\Service\EngagementFlowMessages;
use App\Service\WhatsAppClient;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * "Mesaj göndermeyi durdur" akışının uçtan uca testi (2026-11-26).
 *
 * NİYE GERÇEK HTTP UÇ NOKTASINDAN: `app:simule-webhook-yaniti` bu işi göremiyor — o komut
 * {@see \App\Service\WebhookYanitRouter}'ı DOĞRUDAN çağırıyor ve
 * {@see \App\Controller\WhatsAppWebhookController}'dan hiç geçmiyor. Çıkış dalları, onay
 * adımı, mutlak sessizlik muhafızı ve tanıtım bağlamı yalnızca denetleyicide yaşıyor. Burada
 * `POST /webhook/whatsapp` ile gerçek yük gönderiliyor; imza doğrulaması prod dışında
 * atlandığı için ek kurulum gerekmiyor.
 *
 * NİYE DUMAN TESTİ OLARAK KALICI: CLAUDE.md `php -l`'in yetersiz olduğunu söylüyor (boş
 * `match` kolu ve eksik dizi anahtarı sözdizimsel olarak geçerli, ancak çağrıldığında
 * patlıyor). Bu dosyadan önce her değişiklikte atılabilir betikler yazılıp siliniyordu;
 * 2026-11-26'da dört tane yazıldı. Türkçe `İ` tuzağı da tam böyle bir testle bulundu —
 * `mb_strtolower('İ')` tek bir `i` üretmiyor ve lint bunu yakalamıyor.
 *
 * VERİTABANI: AYRI şema — `whatsapp_messenger_test`. Doctrine test ortamında DB adına `_test`
 * ekliyor (`config/packages/doctrine.yaml` `when@test` → `dbname_suffix`), yani dev verisine
 * hiç dokunulmuyor. Şema `APP_ENV=test bin/console doctrine:migrations:migrate` ile kurulur;
 * yeni bir migration eklendiğinde test şemasına da uygulanmalı, yoksa testler "kolon yok"
 * diye düşer. Öğrenci numarası 9988xx aralığından ve her test kendi satırlarını siler.
 */
final class CikisAkisiTest extends WebTestCase
{
    private const int OGRENCI_NO = 998801;
    private const string TELEFON = '905000099880';

    private KernelBrowser $client;
    private CasusWhatsAppClient $casus;
    private EntityManagerInterface $em;
    private Connection $conn;
    private StudentProfileRepository $profilRepo;
    private int $wamidSayaci = 0;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // ZORUNLU (2026-11-26, testle bulundu): KernelBrowser varsayılan olarak HER istekte
        // çekirdeği yeniden başlatıyor ve bu, aşağıdaki `set()` ile konulan casusu SİLİYOR —
        // istek gerçek WhatsAppClient'a düşüyor, gönderim başarısız oluyor ve "başarısız
        // gönderimde bayrak yazılmaz" davranışı yüzünden testler yanıltıcı biçimde düşüyordu.
        // Yeniden başlatmayı kapatmak ayrıca gerçek hayata daha yakın: webhook aynı süreçte
        // birbirini izleyen birkaç istek alıyor.
        $this->client->disableReboot();
        $this->casus = new CasusWhatsAppClient();
        // Gerçek istemcinin yerine casusu koyuyoruz. Sıra önemli: istek yapılmadan ÖNCE,
        // çünkü denetleyici her istekte konteynerden yeniden kuruluyor.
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

    // --- 1. adım: ifade yazılır, çıkış UYGULANMAZ ----------------------------------------

    public function testIfadeYazildigindaCikisUygulanmazOnaySorulur(): void
    {
        $this->mesajGonder('mesaj göndermeyi durdur');

        $profil = $this->profil();
        self::assertTrue($profil->cikisOnayiBekleniyorMu(), 'onay bekleniyor olmalı');
        self::assertFalse($profil->mesajCikisiIstendiMi(), 'çıkış HENÜZ uygulanmamalı');
        self::assertNull($profil->getSilenceUntil(), 'susturma da yazılmamalı');
        self::assertSame(MesajCikisiKaynagi::Serbest, $profil->getMesajCikisiKaynagi());

        self::assertSame(1, $this->casus->sayi(), 'tam bir mesaj gitmeli');
        self::assertSame('buton', $this->casus->ilk()['tip'], 'soru interaktif butonlu olmalı');
        self::assertSame(CikisOnayi::BUTONLAR, $this->casus->ilk()['butonlar']);
    }

    // --- 2. adım: onay ------------------------------------------------------------------

    public function testOnaylandigindaCikisUygulanir(): void
    {
        $this->mesajGonder('mesaj göndermeyi durdur');
        $this->casus->sifirla();

        $this->mesajGonder('Evet, durdur', 'interactive');

        $profil = $this->profil();
        self::assertTrue($profil->mesajCikisiIstendiMi(), 'çıkış uygulanmalı');
        self::assertNotNull($profil->getSilenceUntil(), 'susturma yazılmalı');
        self::assertFalse($profil->cikisOnayiBekleniyorMu(), 'onay bayrağı tüketilmeli');
        self::assertSame(
            EngagementFlowMessages::cikisKapanis(Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );

        // 2026-12-26 (jüri oturumu 01, S1): çıkış oranı artık tek bir tanımsız sayı değil,
        // kaynak ayrımlı bir seri. Bu dalda geçmiş kaydı gönderimden ÖNCE, flush'ın hemen
        // ardında yazılır (çıkış, onay mesajı gitmese bile kalıcıdır) — yerleşim yanlış
        // olursa onayı gönderilememiş çıkışlar seriden sessizce düşerdi.
        $olaylar = $this->sessizlikOlaylari();
        self::assertCount(1, $olaylar);
        self::assertSame('serbest_cikis', $olaylar[0]['kaynak']);
        self::assertNull($olaylar[0]['eski_deger'], 'çıkıştan önce susturma yoktu');
        self::assertNotNull($olaylar[0]['yeni_deger']);
    }

    /** Susturmanın KALKMASI da bir olaydır: kaynak null, `yeni_deger` null. */
    public function testMerhabaIleDonusGecmiseKaldirmaOlarakYazilir(): void
    {
        $this->cikisiTamamla();
        self::assertCount(1, $this->sessizlikOlaylari());

        $this->mesajGonder('Merhaba');

        $olaylar = $this->sessizlikOlaylari();
        self::assertCount(2, $olaylar, 'kaldırma ikinci bir satır yazmalı');
        self::assertNull($olaylar[1]['yeni_deger'], 'susturma kalktı');
        self::assertNull($olaylar[1]['kaynak'], 'kaldırmanın kaynağı yok — susturma değil');
        self::assertNotNull($olaylar[1]['eski_deger'], 'eski susturma tarihi kayıtlı kalmalı');
    }

    public function testReddedildigindeHicbirSeyKalmaz(): void
    {
        $this->mesajGonder('mesaj göndermeyi durdur');
        $this->casus->sifirla();

        $this->mesajGonder('Hayır, devam', 'interactive');

        $profil = $this->profil();
        self::assertFalse($profil->mesajCikisiIstendiMi(), 'çıkış uygulanmamalı');
        self::assertFalse($profil->cikisOnayiBekleniyorMu(), 'onay bayrağı düşmeli');
        self::assertNull($profil->getMesajCikisiKaynagi(), 'kaynak temizlenmeli');
        self::assertSame(
            EngagementFlowMessages::cikisIptal(Persona::GencYakinlik),
            $this->casus->sonMetin(),
        );
    }

    public function testOnayBeklerkenTaninmayanMetinOnayiDusururVeIptalMesajiGondermez(): void
    {
        $this->mesajGonder('mesaj göndermeyi durdur');
        $this->casus->sifirla();

        $this->mesajGonder('ne demek istiyorsunuz');

        $profil = $this->profil();
        self::assertFalse($profil->cikisOnayiBekleniyorMu(), 'onay bayrağı düşmeli');
        self::assertFalse($profil->mesajCikisiIstendiMi());
        self::assertNotSame(
            EngagementFlowMessages::cikisIptal(Persona::GencYakinlik),
            $this->casus->sonMetin(),
            'öğrenci soruya cevap vermedi; ona "iptal ettim" demek yanıltıcı olur',
        );
    }

    // --- mutlak sessizlik ---------------------------------------------------------------

    public function testCiktiktanSonraHicMesajGonderilmez(): void
    {
        $this->cikisiTamamla();
        $this->casus->sifirla();

        $this->mesajGonder('tamam teşekkürler');
        self::assertSame(0, $this->casus->sayi(), 'serbest metne yanıt gitmemeli');

        $this->mesajGonder('3');
        self::assertSame(0, $this->casus->sayi(), 'gün sayısı dalı da kapalı olmalı');
    }

    // --- bağlam: serbest geri dönülebilir, tanıtım dönülemez ----------------------------

    public function testSerbestCikistanMerhabaIleDonulur(): void
    {
        $this->cikisiTamamla();
        $this->casus->sifirla();

        $this->mesajGonder('Merhaba');

        $profil = $this->profil();
        self::assertFalse($profil->mesajCikisiIstendiMi(), 'çıkış temizlenmeli');
        self::assertNull($profil->getSilenceUntil());
        self::assertSame(1, $this->casus->sayi(), 'karşılama mesajı gitmeli');
    }

    public function testTanitimBaglamindakiCikisGeriDonussuzdur(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('mesaj göndermeyi durdur');
        self::assertStringContainsString(
            'geri alınamaz',
            $this->casus->sonMetin(),
            'onay sorusu geri dönüşsüzlüğü SÖYLEMELİ — bilgilendirilmiş onam',
        );
        self::assertStringNotContainsString('Merhaba', $this->casus->sonMetin());

        $this->mesajGonder('Evet, durdur', 'interactive');
        $profil = $this->profil();
        self::assertSame(MesajCikisiKaynagi::Tanitim, $profil->getMesajCikisiKaynagi());
        self::assertFalse($profil->cikistanDonusMumkunMu());

        $this->casus->sifirla();
        $this->mesajGonder('Merhaba');
        self::assertSame(0, $this->casus->sayi(), '"Merhaba" geri döndürmemeli');
        self::assertTrue($this->profil()->mesajCikisiIstendiMi(), 'çıkış durmalı');
    }

    // --- çakışma regresyonu: akış içi buton kendi dalında kalmalı ------------------------

    /**
     * Akış İÇİNDEKİ "Mesaj göndermeyin" butonu (Zaman dönüş süresi sorusu, 72 saat
     * hatırlatması) SIRADAN susturma üretir: onay istenmez, mutlak sessizlik uygulanmaz.
     * Bu ayrım kasıtlı — orada öğrenci "ne zaman dönelim?" sorusuna cevap veriyor.
     */
    public function testAkisIciButonOnaysizVeMutlakSessizlikUygulamaz(): void
    {
        foreach ([FlowStep::ZamanDonusSuresiBekleniyor, FlowStep::Hatirlatma72SaatYanitiBekleniyor] as $adim) {
            $this->adimiKur($adim);
            $this->casus->sifirla();

            $this->mesajGonder('Mesaj göndermeyin', 'button');

            $profil = $this->profil();
            self::assertFalse($profil->cikisOnayiBekleniyorMu(), $adim->value.': onay istenmemeli');
            self::assertFalse($profil->mesajCikisiIstendiMi(), $adim->value.': mutlak sessizlik olmamalı');
            self::assertNotNull($profil->getSilenceUntil(), $adim->value.': sıradan susturma yazılmalı');
        }
    }

    public function testYeniIfadeAkisIcindeDeTaninir(): void
    {
        $this->adimiKur(FlowStep::TetikleyiciSecenekYanitiBekleniyor);

        $this->mesajGonder('mesaj göndermeyi durdur');
        $profil = $this->profil();
        self::assertTrue($profil->cikisOnayiBekleniyorMu(), 'akış içinde de onay istenmeli');
        self::assertSame(
            FlowStep::TetikleyiciSecenekYanitiBekleniyor,
            $profil->getPendingFlowStep(),
            '"Hayır" derse akışına dönebilsin diye adım korunmalı',
        );

        $this->mesajGonder('Evet, durdur', 'interactive');
        self::assertNull($this->profil()->getPendingFlowStep(), 'onaylanınca akış kapanmalı');
    }

    // --- yazım varyantları ve yanlış pozitifler -----------------------------------------

    /**
     * `MESAJ GÖNDERMEYİ DURDUR` özellikle önemli: `mb_strtolower('İ')` tek bir `i` değil
     * `i` + U+0307 üretiyor ve bu yüzden eşleşme sessizce başarısız oluyordu (2026-11-26'da
     * bulundu; `php -l` ve `lint:container` yakalamıyor).
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('tanınanVaryantlar')]
    public function testYazimVaryantlariTaninir(string $metin): void
    {
        $this->mesajGonder($metin);

        self::assertTrue($this->profil()->cikisOnayiBekleniyorMu(), sprintf('"%s" tanınmalı', $metin));
    }

    public static function tanınanVaryantlar(): iterable
    {
        yield 'küçük harf' => ['mesaj göndermeyi durdur'];
        yield 'baş harfler büyük' => ['Mesaj Göndermeyi Durdur'];
        yield 'nokta ile' => ['mesaj göndermeyi durdur.'];
        yield 'boşluk ve ünlem' => ['  mesaj göndermeyi durdur!  '];
        yield 'tamamı büyük (Türkçe İ)' => ['MESAJ GÖNDERMEYİ DURDUR'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('tanınmayanVaryantlar')]
    public function testYanlisPozitifYok(string $metin): void
    {
        $this->mesajGonder($metin);

        self::assertFalse(
            $this->profil()->cikisOnayiBekleniyorMu(),
            sprintf('"%s" çıkış talebi SAYILMAMALI', $metin),
        );
    }

    public static function tanınmayanVaryantlar(): iterable
    {
        yield 'eş anlamlı' => ['mesaj istemiyorum'];
        yield 'eksik kelime' => ['göndermeyi durdur'];
        yield 'fazla kelime' => ['mesaj göndermeyi durdur lütfen'];
        yield 'yakın ama farklı' => ['mesaj gönderimini durdur'];
    }

    // --- eski ifade artık TANINMIYOR (geçiş dalı 2026-12-08'de silindi) ----------------

    /**
     * `tanitim_t0_v3` ile T0'ın çıkış butonu kaldırıldı ve geçiş dalı silindi; eski ifade
     * ("mesaj göndermeyin") artık boştayken çıkış talebi SAYILMAZ.
     *
     * Bu testin işi silinen davranışın geri gelmesini engellemek: eski ifadenin yeniden
     * tanınması, akış İÇİNDEKİ iki butonun ({@see \App\Enum\WhatsAppTemplate::ZamanDonusSorusu},
     * `Hatirlatma72Saat`) AYNI metnini taşıdığı için onların sıradan susturmasını mutlak
     * sessizliğe çevirme riskini geri getirirdi — muhafazalı dalın varlık sebebi tam buydu.
     *
     * Bedeli kayıtlı ve kabul edilmiş: eski ifadeyi ezberinden yazan öğrenci çıkış talebi
     * üretmez, tanıtım/akış-kapandı karşılığını alır (bkz. KARARLAR.md 2026-12-08).
     */
    public function testEskiIfadeArtikCikisTalebiSayilmaz(): void
    {
        $this->tanitimBaglamiAc();

        $this->mesajGonder('Mesaj göndermeyin');

        $profil = $this->profil();
        self::assertFalse($profil->cikisOnayiBekleniyorMu(), 'eski ifade onay istememeli');
        self::assertFalse($profil->mesajCikisiIstendiMi(), 'çıkış hiç uygulanmamalı');
        self::assertNull($profil->getMesajCikisiKaynagi(), 'kaynak yazılmamalı');
    }

    // --- yardımcılar --------------------------------------------------------------------

    private function mesajGonder(string $metin, string $tip = 'text'): void
    {
        // wamid KÜRESEL OLARAK tekil olmak zorunda (2026-11-26, testle bulundu):
        // WebhookMesajTekrarKorumasi `islenen_webhook_mesaji`'ye unique INSERT yapıyor ve aynı
        // wamid'i sessizce yok sayıyor — doğrusu da bu, Meta retry koruması. Ama test başına
        // sıfırlanan bir sayaç kullanınca ikinci test birinci testin wamid'lerini tekrar
        // üretiyor, mesajlar yok sayılıyor ve testler TEK TEK geçip TOPLUCA düşüyordu.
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
     * `profil_degisiklik_gecmisi`'ndeki sessizlik olayları, yazılma sırasıyla.
     *
     * @return list<array<string, mixed>>
     */
    private function sessizlikOlaylari(): array
    {
        return $this->conn->fetchAllAssociative(
            "SELECT eski_deger, yeni_deger, kaynak FROM profil_degisiklik_gecmisi
             WHERE student_id = ? AND alan = 'silence_until' ORDER BY id",
            [self::OGRENCI_NO],
        );
    }

    private function profil(): StudentProfile
    {
        // ZORUNLU: denetleyici kendi isteğinde flush etti, buradaki EntityManager bayat
        // nesneyi tutuyor olabilir. Temizlemeden okumak testi yanlış dala baktırır.
        $this->em->clear();
        $profil = $this->profilRepo->find(self::OGRENCI_NO);
        self::assertNotNull($profil, 'test profili bulunamadı');

        return $profil;
    }

    private function cikisiTamamla(): void
    {
        $this->mesajGonder('mesaj göndermeyi durdur');
        $this->mesajGonder('Evet, durdur', 'interactive');
    }

    private function tanitimBaglamiAc(): void
    {
        $this->conn->executeStatement(
            'UPDATE student_profile SET tanitim_yaniti_bekleniyor_at = NOW() WHERE student_id = ?',
            [self::OGRENCI_NO],
        );
        $this->em->clear();
    }

    private function adimiKur(FlowStep $adim): void
    {
        $this->conn->executeStatement(
            'UPDATE student_profile SET pending_flow_step = ?, mesaj_cikisi_at = NULL,
             mesaj_cikisi_kaynagi = NULL, cikis_onayi_bekleniyor_at = NULL, silence_until = NULL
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
            [self::OGRENCI_NO, 'K', '2005-04-10', 'Elif', 'Test', self::TELEFON],
        );
        // Doğum tarihi GY personasını üretir (dönem başında 21 yaş) — beklenen metinler
        // Persona::GencYakinlik'e göre kontrol ediliyor.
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
