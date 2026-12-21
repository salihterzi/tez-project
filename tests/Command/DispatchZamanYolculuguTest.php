<?php

namespace App\Tests\Command;

use App\Command\DispatchScheduledMessagesCommand;
use App\Repository\ScheduledMessageRepository;
use App\Repository\SentMessageLogRepository;
use App\Entity\ScheduledMessage;
use App\Enum\ScheduledMessageKind;
use App\Repository\StudentProfileRepository;
use App\Tests\Webhook\CasusWhatsAppTemplateSender;
use App\Service\OturumMesajLoglayici;
use App\Service\Saat;
use App\Service\TriggerMessageSelector;
use App\Service\WhatsAppTemplateSender;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Dispatcher'ın `--simdi` (zaman yolculuğu) seçeneği — dönem simülasyonunun ön koşulu
 * (2026-12-10, kullanıcı kararı).
 *
 * NİYE TEST: bu komut GERÇEK gönderim yapıyor ve `--simdi` geçmiş bir an verildiğinde ileri
 * tarihli kuyruk satırlarını "zamanı gelmiş" sayar. Prod muhafızı bu yüzden kozmetik değil —
 * tek bir yanlış parametre, haftalar sonrasına planlanmış mesajları bir anda gönderebilirdi
 * (projenin 2026-11-10'daki "jeton yenilenince birikmiş ne varsa gider" kazasının elle
 * tetiklenmiş hâli). Muhafızın çalıştığı ÇALIŞTIRILARAK doğrulanıyor; `php -l` bunu görmez.
 *
 * Gönderim riski YOK: test şemasındaki kuyruk boş, yani `findDue()` hiçbir satır döndürmüyor
 * ve `WhatsAppTemplateSender` hiç çağrılmıyor.
 */
final class DispatchZamanYolculuguTest extends KernelTestCase
{
    private const string KOMUT = 'app:zamanlanmis-mesajlari-gonder';

    public function testProdOrtamindaSimdiReddedilir(): void
    {
        $tester = new CommandTester($this->komutuKur('prod'));

        $tester->execute(['--simdi' => '2027-03-15 09:00']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode(), 'prod\'da --simdi kabul edilmemeli');
        self::assertStringContainsString('prod ortamında kullanılamaz', $tester->getDisplay());
    }

    public function testGecerliSimdiZamanYolculuguUyarisiVerir(): void
    {
        $tester = new CommandTester($this->konteynerKomutu());

        $tester->execute(['--simdi' => '2027-03-15 09:00']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $cikti = $tester->getDisplay();
        self::assertStringContainsString('ZAMAN YOLCULUĞU', $cikti, 'operatör zaman yolculuğunda olduğunu görmeli');
        self::assertStringContainsString('2027-03-15 09:00:00', $cikti);
    }

    /**
     * Tanınmayan değerde operatör NE OLDUĞUNU görmeli. 2026-12-10'da bu test boş bir
     * `[ERROR]` bloğu yakaladı: `DateMalformedStringException`'ın mesajı hatalı baytı ham
     * taşıyor, Türkçe girdide geçersiz UTF-8 üretiyor ve Symfony blok biçimlendiricisi mesajı
     * tamamen yutuyordu. Bu yüzden artık istisna metni KULLANILMIYOR, biçim katı doğrulanıyor.
     *
     * @param string $deger kabul EDİLMEMESİ gereken girdi
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('gecersizSimdiDegerleri')]
    public function testGecersizSimdiAnlasilirHataVerir(string $deger): void
    {
        $tester = new CommandTester($this->konteynerKomutu());

        $tester->execute(['--simdi' => $deger]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode(), sprintf('"%s" kabul edilmemeli', $deger));
        self::assertStringContainsString('biçimi geçersiz', $tester->getDisplay(), 'hata mesajı BOŞ olmamalı');
    }

    public static function gecersizSimdiDegerleri(): iterable
    {
        yield 'türkçe serbest metin (geçersiz UTF-8 tuzağı)' => ['dün olabilir'];
        yield 'strtotime kısayolu' => ['+1 day'];
        yield 'yesterday' => ['yesterday'];
        yield 'yalnızca saat' => ['09:00'];
        yield 'ters sıralı tarih' => ['15-03-2027'];
        yield 'boş' => [' '];
    }

    /**
     * Üç biçim kabul edilmeli ve belirtilmeyen alanlar SIFIRLANMALI (`!` öneki) — yoksa
     * `createFromFormat` eksik alanları "şimdi"den doldurur ve `--simdi=2027-03-15` gerçek
     * saatle karışık bir an üretirdi.
     */
    public function testKabulEdilenUcBicimVeSifirlama(): void
    {
        $beklenen = [
            '2027-03-15' => '2027-03-15 00:00:00',
            '2027-03-15 09:00' => '2027-03-15 09:00:00',
            '2027-03-15 09:00:30' => '2027-03-15 09:00:30',
        ];

        foreach ($beklenen as $deger => $cikti) {
            $tester = new CommandTester($this->konteynerKomutu());
            $tester->execute(['--simdi' => $deger]);

            self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $deger.' kabul edilmeli');
            self::assertStringContainsString($cikti, $tester->getDisplay(), $deger.' → '.$cikti);
        }
    }

    public function testSecenekVerilmezseGercekZamanKullanilirVeUyariCikmaz(): void
    {
        $tester = new CommandTester($this->konteynerKomutu());

        $tester->execute([]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringNotContainsString('ZAMAN YOLCULUĞU', $tester->getDisplay());
    }

    /**
     * ASIL DOĞRULAMA: `--simdi` gerçekten `findDue()`'ya geçiyor mu? Kuyruğa 2027-03-15 09:00
     * hedefli bir satır konup eşiğin iki yanında koşuluyor. Gönderim CASUSA gidiyor
     * ({@see CasusWhatsAppTemplateSender}), yani gerçek bir WhatsApp mesajı YOK.
     *
     * `kind = SinavGunu` bilinçli: o kind gönderim sonrası hiçbir mutasyon uygulamıyor
     * (bkz. {@see ScheduledMessageKind::SinavGunu}), yani test yalnızca zaman eşiğini ölçüyor.
     */
    public function testSimdiFindDueEsiginiGercektenKaydirir(): void
    {
        $ogrenciNo = 998809;
        $hedef = new \DateTimeImmutable('2027-03-15 09:00:00');

        self::bootKernel();
        $casus = new CasusWhatsAppTemplateSender();
        static::getContainer()->set(WhatsAppTemplateSender::class, $casus);

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $em->getConnection();
        $conn->executeStatement('DELETE FROM scheduled_message WHERE student_id = ?', [$ogrenciNo]);

        $em->persist(new ScheduledMessage(
            $ogrenciNo,
            ScheduledMessageKind::SinavGunu,
            null,
            null,
            'tetikleyici_sinav_gunu_vize_var_v1_yy',
            ['Test'],
            'iyi şanslar',
            '905000099889',
            null,
            $hedef,
            new \DateTimeImmutable('2027-03-01 02:30:00'),
        ));
        $em->flush();

        $uygulama = new Application(self::$kernel);

        // Eşiğin bir dakika ÖNCESİ: satır zamanı gelmemiş sayılmalı.
        $tester = new CommandTester($uygulama->find(self::KOMUT));
        $tester->execute(['--simdi' => '2027-03-15 08:59']);
        self::assertStringContainsString('0 kayıt işlendi', $tester->getDisplay(), 'eşikten önce gönderilmemeli');
        self::assertSame(0, $casus->sayi(), 'casusa hiçbir şey gitmemeli');

        // Eşiğin TAM ÜSTÜ: satır gönderilmeli.
        $tester = new CommandTester($uygulama->find(self::KOMUT));
        $tester->execute(['--simdi' => '2027-03-15 09:00']);
        self::assertStringContainsString('1 kayıt işlendi: 1 başarılı', $tester->getDisplay());
        self::assertSame(1, $casus->sayi(), 'casus tam bir gönderim görmeli');
        self::assertSame('tetikleyici_sinav_gunu_vize_var_v1_yy', $casus->son()['sablon']);

        $gonderildi = $conn->fetchOne('SELECT sent_at FROM scheduled_message WHERE student_id = ?', [$ogrenciNo]);
        self::assertNotNull($gonderildi, 'sent_at işaretlenmeli');

        $conn->executeStatement('DELETE FROM scheduled_message WHERE student_id = ?', [$ogrenciNo]);
    }

    /** Konteynerden gelen gerçek komut (ortam = `test`). */
    private function konteynerKomutu(): Command
    {
        $application = new Application(self::bootKernel());

        return $application->find(self::KOMUT);
    }

    /**
     * Komutu ELLE kurar; tek sebebi `$ortam`'ı sahteleyebilmek — prod muhafızını denemek için
     * APP_ENV=prod ile çekirdek başlatmak gerekirdi, o da prod yapılandırmasına/sırlarına
     * bağlanmayı denerdi. Bağımlılıklar konteynerden alınıyor, yani gerçek servisler.
     */
    private function komutuKur(string $ortam): Command
    {
        $c = static::getContainer();

        return new DispatchScheduledMessagesCommand(
            $c->get(ScheduledMessageRepository::class),
            $c->get(StudentProfileRepository::class),
            $c->get(TriggerMessageSelector::class),
            $c->get(SentMessageLogRepository::class),
            $c->get(WhatsAppTemplateSender::class),
            $c->get(OturumMesajLoglayici::class),
            new NullLogger(),
            // Gerçek saat: bu test zamanı değil ORTAM muhafızını ölçüyor.
            new Saat(),
            $ortam,
        );
    }
}
