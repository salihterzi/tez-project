<?php

namespace App\EventSubscriber;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleErrorEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * `app:*` komutlarının koşum kaydını `kosum_gecmisi` tablosuna yazar (2026-12-20,
 * kullanıcı kararı).
 *
 * NİYE DİNLEYİCİ, NİYE KOMUTLARIN İÇİNDE DEĞİL (kullanıcı kararı: "koşum kaydı komutla
 * olmamalı"): Symfony Console üç olay yayınlıyor ve tek bir dinleyici 11 komutun hepsini
 * yakalıyor — komutların HİÇBİRİNE satır eklenmiyor. Yeni bir `app:*` komutu yazıldığında
 * da kendiliğinden kapsama giriyor; kimsenin bir şey hatırlaması gerekmiyor.
 *
 * SATIR BAŞTA AÇILIR, SONDA KAPANIR. Yalnızca bitişte yazsaydı, yazamayacak kadar sert
 * ölen bir koşum (OOM, konteyner durdu) hiç iz bırakmaz ve "hiç başlamadı" ile aynı
 * görünürdü. Değerlendirme komutu 53.431 öğrenciyle `-d memory_limit=1024M` istiyor;
 * OOM varsayımsal değil.
 *
 * YALNIZCA `app:*`: filtre olmasaydı her `cache:clear`, `debug:container`, `lint:container`
 * de kaydedilir ve tablo kullanılamaz hâle gelirdi.
 *
 * DISPATCHER KAPSAM DIŞI DEĞİL ama dikkat: `app:zamanlanmis-mesajlari-gonder` 15 dakikada
 * bir koşuyor, yani günde ~96 satır. Tablo bu yüzden `durum` üzerinden de indeksli;
 * temizlik gerekirse `durum='basarili'` olan eski satırlar silinebilir.
 */
final class KosumKaydiSubscriber implements EventSubscriberInterface
{
    /**
     * Açık koşumların id'leri, komut adına göre. DİZİ, tek değişken DEĞİL: bir komut
     * başka bir komutu çağırabiliyor (alt komut) ve tek değişken olsaydı içteki koşum
     * dıştakinin id'sini ezip dıştaki satır sonsuza dek 'calisiyor' kalırdı.
     *
     * @var array<string, int>
     */
    private array $acikKayitlar = [];

    private ?Connection $baglanti = null;

    public function __construct(
        private readonly Connection $varsayilanBaglanti,
        private readonly ClockInterface $saat,
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ConsoleEvents::COMMAND => 'komutBasladi',
            // TERMINATE önceliği düşük tutuldu: diğer dinleyiciler çıkış kodunu
            // değiştirebiliyor, biz EN SON görülen değeri kaydetmek istiyoruz.
            ConsoleEvents::TERMINATE => ['komutBitti', -256],
            ConsoleEvents::ERROR => 'komutHataVerdi',
        ];
    }

    public function komutBasladi(ConsoleCommandEvent $olay): void
    {
        $ad = $olay->getCommand()?->getName();
        if (null === $ad || !$this->kapsamda($ad)) {
            return;
        }

        $this->korumali(function () use ($ad): void {
            $baglanti = $this->baglantiAl();
            $baglanti->insert('kosum_gecmisi', [
                'is_adi' => $ad,
                'baslangic_at' => $this->saat->now()->format('Y-m-d H:i:s'),
                'durum' => 'calisiyor',
            ]);
            $this->acikKayitlar[$ad] = (int) $baglanti->lastInsertId();
        });
    }

    public function komutHataVerdi(ConsoleErrorEvent $olay): void
    {
        $ad = $olay->getCommand()?->getName();
        if (null === $ad || !isset($this->acikKayitlar[$ad])) {
            return;
        }

        // Yalnızca hata detayını işaretler; satırı TERMINATE kapatır (o her durumda
        // çalışıyor, ERROR ise yalnızca istisna fırlarsa).
        $hata = $olay->getError();
        $this->korumali(fn () => $this->baglantiAl()->update(
            'kosum_gecmisi',
            ['hata_detay' => sprintf('%s: %s', $hata::class, $hata->getMessage())],
            ['id' => $this->acikKayitlar[$ad]],
        ));
    }

    public function komutBitti(ConsoleTerminateEvent $olay): void
    {
        $ad = $olay->getCommand()?->getName();
        if (null === $ad || !isset($this->acikKayitlar[$ad])) {
            return;
        }

        $id = $this->acikKayitlar[$ad];
        unset($this->acikKayitlar[$ad]);
        $cikisKodu = $olay->getExitCode();

        $this->korumali(fn () => $this->baglantiAl()->update(
            'kosum_gecmisi',
            [
                'bitis_at' => $this->saat->now()->format('Y-m-d H:i:s'),
                'cikis_kodu' => $cikisKodu,
                'durum' => 0 === $cikisKodu ? 'basarili' : 'hatali',
            ],
            ['id' => $id],
        ));
    }

    private function kapsamda(string $ad): bool
    {
        return str_starts_with($ad, 'app:');
    }

    /**
     * AYRI BAĞLANTI (kritik): uygulamanın kendi bağlantısı kullanılsaydı, işini bir
     * transaction içinde yapıp geri alan bir komut başlangıç satırını da birlikte geri
     * alırdı — koşum kaydı tam da en çok gerektiği durumda kaybolurdu.
     *
     * Tembel kurulur: yalnızca bir `app:*` komutu koştuğunda açılır, `cache:clear` gibi
     * komutlar ikinci bir bağlantı maliyeti ödemez.
     *
     * PARAMETRELER VARSAYILAN BAĞLANTIDAN KOPYALANIR, `DATABASE_URL` AYRIŞTIRILMAZ
     * (2026-12-20, çalıştırarak bulundu): önce `DriverManager::getConnection(["url" => ...])`
     * yazılmıştı ve DBAL 4'te bu sessizce DEĞİL ama anlaşılmaz biçimde patlıyor —
     * "The options driver or driverClass are mandatory"; DBAL 4 `url` anahtarını
     * DriverManager'dan kaldırdı (ayrıştırma artık `Tools\DsnParser`'da).
     * `getParams()` kullanmak hem o tuzağı atlıyor hem de charset/sunucu sürümü gibi
     * ayarların birebir aynı olmasını garanti ediyor — elle kurulan bir eşleme
     * kaynağından sessizce sapabilirdi (projenin `columnDefinition` dizgilerinde
     * yaşadığı hata sınıfının aynısı).
     */
    private function baglantiAl(): Connection
    {
        return $this->baglanti ??= DriverManager::getConnection($this->varsayilanBaglanti->getParams());
    }

    /**
     * Kayıt tutamamak, işin kendisini düşürmekten İYİDİR. Veritabanı erişilemezse
     * (ki `app:durum` gibi bir komut tam da bunu teşhis etmek için koşuyor olabilir)
     * dinleyici sessizce geri çekilir ve yalnızca log'a yazar.
     */
    private function korumali(callable $is): void
    {
        try {
            $is();
        } catch (\Throwable $hata) {
            $this->logger->warning('Koşum kaydı yazılamadı.', [
                'hata' => $hata->getMessage(),
            ]);
        }
    }
}
