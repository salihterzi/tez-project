<?php

namespace App\Command;

use App\Entity\StudentProfile;
use App\Enum\DilimKaynagi;
use App\Enum\EnrollmentMotivation;
use App\Enum\PreferredStudyTime;
use App\Enum\SocialComparisonOptin;
use App\Enum\WeeklyHoursAvailable;
use App\Enum\WeeklyHoursKaynagi;
use App\Repository\OgrenciRepository;
use App\Repository\StudentProfileRepository;
use App\Service\ProfilDegisiklikGecmisi;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `YBS_Arastirma_Kayit_Formu (2).docx`'teki kayıt anketinin (Google Form/Excel export)
 * cevaplarını okuyup `student_profile`'a yazar — `roadmap-faz.md`'nin "Form verileri"
 * boşluğunu kapatır (2026-10-12/13 kullanıcı kararı: tek bir genel komut, 5 alanın hepsi).
 *
 * Beklenen sütun adları (başlık satırı, {@see SpreadsheetRowReaderTrait::readRows()} ile
 * esnek eşlenir — harf büyüklüğü/alt çizgi/boşluk önemsiz): `ogrenciNo` (zorunlu, Soru 3 —
 * eşleştirme anahtarı), `studentTerm` (Soru 4), `weeklyHoursAvailable` (Soru 5),
 * `preferredStudyTime` (Soru 6), `socialComparisonOptin` (Soru 7), `enrollmentMotivation` (Soru 8).
 *
 * DİKKAT (2026-11-10): Soru 8 artık ders beklentisi değil KAYIT MOTİVASYONU soruyor ve
 * seçenekleri tamamen değişti (bkz. {@see \App\Enum\EnrollmentMotivation}). Excel'deki
 * `enrollmentMotivation` hücreleri yeni dört seçenekle BİREBİR aynı olmalı: "Maaşımı yükseltmek",
 * "Unvanımı değiştirmek", "Kendimi gerçekleştirmek", "Alanımla ilgili bilgi edinmek".
 * Eski seçeneklerle doldurulmuş bir Excel sessizce atlanır ({@see EnrollmentMotivation::tryFrom()}
 * null döner, alan uyarısı sayılır) — anket formunun güncel sürümüyle veri toplandığı
 * doğrulanmalı.
 * Google Forms ham export'u soru METNİNİ başlık yapar — bu komutu çalıştırmadan önce
 * başlık satırının bu kısa alan adlarıyla değiştirilmesi gerekir (tek seferlik, elle).
 *
 * Soru 1 (katılım onayı) ve Soru 2 (WhatsApp kullanıyor musunuz?) birer ÖN KOŞUL —
 * her ikisi de "Hayır" ise anket orada sonlanıyor, bu yüzden `student_profile`'da karşılık
 * gelen bir kolonları YOK: export'ta satırı olan her öğrenci, dolaylı olarak ikisine de
 * "Evet" demiş sayılır.
 *
 * Değer eşleme: `weeklyHoursAvailable`/`preferredStudyTime`/`socialComparisonOptin`/
 * `enrollmentMotivation` hücreleri docx'teki checkbox metniyle BİREBİR aynı olmalı (örn. "1 gün",
 * "Öğle", "Evet", "İyi bir not almak") — DB enum'ları zaten bu metinleri taşıyor, ayrı bir
 * çeviri tablosu gerekmiyor. `studentTerm` tek istisna: "2. dönem"/"3. dönem" gibi metinden
 * baştaki sayı ayıklanır (bkz. {@see self::parseStudentTerm()}).
 *
 * Her alan BAĞIMSIZ opsiyoneldir — bir satırda bir alan boşsa ya da beklenmeyen bir metin
 * içeriyorsa (yazım hatası vb.) sadece o alan atlanır ve uyarı sayılır, satırın diğer
 * alanları yine de yazılır. `ogrenciNo` istisna: zorunlu VE `ogrenci` tablosunda bulunmalı
 * (bulunamazsa satırın tamamı atlanır — eşleştirilecek bir öğrenci yoksa yazacak yer yok).
 *
 * Idempotent: `student_profile` satırı yoksa oluşturulur, varsa üzerine yazılır (upsert) —
 * anket düzeltme/yeniden gönderim durumunda güvenle tekrar çalıştırılabilir.
 *
 * `preferredStudyTime` özel durumu: `student_profile.preferred_study_time`'a yazılır ve
 * {@see \App\Service\EngagementFlowService::zamanSaatYanitiIsle()} ile AYNI yoldan
 * {@see \App\Service\MessageTimePriorityResolver}'a girer (kullanıcı kararı 2026-10-13).
 * 2026-12-30: ikinci yazım (`preferred_message_time`) kaldırıldı — o kolon silindi, beyanın
 * tek yetkili kaynağı `preferred_study_time`; saate çevrimi gönderim anında
 * {@see PreferredStudyTime::baslangicSaati()} yapar.
 */
#[AsCommand(
    name: 'app:import-ybs-anketi',
    description: 'YBS kayıt anketinin (Excel export) cevaplarını student_profile\'a yazar (ogrenciNo, studentTerm, weeklyHoursAvailable, preferredStudyTime, socialComparisonOptin, enrollmentMotivation).',
)]
class ImportYbsAnketiCommand extends Command
{
    use SpreadsheetRowReaderTrait;

    private const int BATCH_SIZE = 200;

    /** Soru 4'ün en yüksek yanıtı — `v12` formu "8. yarıyıl ve üzeri" ile bitiyor. */
    private const int EN_YUKSEK_YARIYIL = 8;

    /** @var string[] */
    private const array FIELDS = [
        'ogrenciNo', 'studentTerm', 'weeklyHoursAvailable',
        // 2026-12-31 (İP-D2): Soru 6 — çalışılamayan günler. Sütun sırası formdaki soru
        // sırasıyla AYNI olmak zorunda; yeni soru Soru 5 ile saat sorusunun ARASINA girdiği
        // için burada da oraya eklendi, sona değil.
        'calisilamayanGunler',
        'preferredStudyTime', 'socialComparisonOptin', 'enrollmentMotivation',
    ];

    /**
     * Soru 6'nın tanıdığı gün adları — formdaki sırayla. `MessageDispatchScheduler::GUN_ADLARI`
     * ile AYNI dizgiler olmak ZORUNDA: `observed_days` da bu adları taşıyor ve süzme
     * `array_diff` ile yapılıyor, yani tek harf sapması vetoyu SESSİZCE etkisiz kılar.
     *
     * @var list<string>
     */
    private const array GUN_ADLARI = [
        'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar',
    ];

    /** Soru 6'nın "kısıtım yok" seçeneği — işaretlenirse boş dizi yazılır, `null` değil. */
    private const string KISIT_YOK = 'kısıtım yok';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OgrenciRepository $ogrenciRepository,
        private readonly StudentProfileRepository $studentProfileRepository,
        private readonly ClockInterface $saat,
        private readonly ProfilDegisiklikGecmisi $profilDegisiklikGecmisi,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('dosya', InputArgument::REQUIRED, 'İçe aktarılacak .xlsx dosyasının yolu');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $path = $input->getArgument('dosya');
        if (!is_file($path)) {
            $io->error(sprintf('Dosya bulunamadı: %s', $path));

            return Command::FAILURE;
        }

        $io->note(sprintf('"%s" okunuyor...', $path));

        try {
            $spreadsheet = IOFactory::load($path);
            $sheet = $this->getSheet($spreadsheet);
        } catch (\Throwable $e) {
            $io->error('Dosya okunamadı: ' . $e->getMessage());

            return Command::FAILURE;
        }

        [$islenen, $bulunamadiSayisi, $alanUyarilari] = $this->importAnket($sheet, $io);

        if ($bulunamadiSayisi > 0) {
            $io->warning(sprintf('%d satırda ogrenciNo "ogrenci" tablosunda bulunamadı, satır tamamen atlandı.', $bulunamadiSayisi));
        }
        foreach ($alanUyarilari as $alan => $sayi) {
            if (0 === $sayi) {
                continue;
            }

            // Soru 6'nın üç doğrulama kuralı (2026-12-31, İP-D2) — üçü de HATA değil, veri
            // kalitesi göstergesi. Sessiz kalmamaları önemli: yedi günü de vetolayan öğrencide
            // veto yok sayılıyor, yani bir BEYANIN üstüne gidiliyor ve bu görünür olmalı.
            if ('calisilamayanGunlerTumu' === $alan) {
                $io->warning(sprintf(
                    '%d satırda yedi günün TAMAMI "çalışamam" olarak işaretlenmiş; veto yok '
                    .'sayıldı (doz zorunlu, veto isteğe bağlı). Formun "en fazla 6 gün" '
                    .'doğrulaması çalışmıyor olabilir.',
                    $sayi,
                ));

                continue;
            }

            if ('calisilamayanGunlerCelisik' === $alan) {
                $io->warning(sprintf(
                    '%d satırda "Kısıtım yok" ile birlikte gün de işaretlenmiş; "Kısıtım yok" '
                    .'kazandı (kısıt kaydedilmedi).',
                    $sayi,
                ));

                continue;
            }

            if ('calisilamayanGunlerTanimsiz' === $alan) {
                $io->warning(sprintf(
                    '%d satırda Soru 6\'da tanınmayan gün adı var; o değerler atlandı. '
                    .'Form etiketleri ImportYbsAnketiCommand::GUN_ADLARI ile birebir aynı olmalı.',
                    $sayi,
                ));

                continue;
            }

            // Bu sayaç bir HATA değil, bilgilendirme: form "birden fazla işaretleyebilirsiniz"
            // diyor ama model tek bir temsilci saat tutuyor (bkz. self::parsePreferredStudyTime()).
            if ('preferredStudyTimeCoklu' === $alan) {
                $io->warning(sprintf(
                    '%d satırda birden fazla saat dilimi işaretlenmiş; İLK tanınan dilim '
                    .'kullanıldı (model tek bir temsilci saat tutuyor).',
                    $sayi,
                ));

                continue;
            }

            $io->warning(sprintf('%d satırda "%s" değeri tanınamadı, o alan atlandı.', $sayi, $alan));
        }

        $io->success(sprintf('%d satır işlendi, ilgili öğrenci profillerine yazıldı.', $islenen));

        return Command::SUCCESS;
    }

    /**
     * @return array{0: int, 1: int, 2: array<string, int>}
     */
    private function importAnket(Worksheet $sheet, SymfonyStyle $io): array
    {
        $islenen = 0;
        $bulunamadiSayisi = 0;
        /** @var list<array{0: int, 1: ?WeeklyHoursAvailable, 2: WeeklyHoursAvailable}> */
        $dozOlaylari = [];
        $dilimOlaylari = [];
        $alanUyarilari = [
            'studentTerm' => 0,
            'weeklyHoursAvailable' => 0,
            'preferredStudyTime' => 0,
            'preferredStudyTimeCoklu' => 0,
            'calisilamayanGunlerTanimsiz' => 0,
            'calisilamayanGunlerTumu' => 0,
            'calisilamayanGunlerCelisik' => 0,
            'socialComparisonOptin' => 0,
            'enrollmentMotivation' => 0,
        ];

        foreach ($this->readRows($sheet, self::FIELDS) as $row) {
            $ogrenciNo = $this->toInt($row['ogrenciNo']);
            $ogrenci = $this->ogrenciRepository->find($ogrenciNo);

            if (null === $ogrenci) {
                ++$bulunamadiSayisi;
                continue;
            }

            $profil = $this->studentProfileRepository->find($ogrenciNo) ?? new StudentProfile($ogrenci);

            $studentTerm = $this->parseStudentTerm($row['studentTerm']);
            if (null !== $studentTerm) {
                $profil->setStudentTerm($studentTerm);
            } elseif ('' !== $this->toStr($row['studentTerm'])) {
                ++$alanUyarilari['studentTerm'];
            }

            $weeklyHours = WeeklyHoursAvailable::tryFrom($this->toStr($row['weeklyHoursAvailable']));
            if (null !== $weeklyHours) {
                // Doz olayları HEMEN yazılmaz, flush'ı bekler (2026-12-26, jüri oturumu 01):
                // bu komut toplu flush yapıyor ve flush düşerse profil değişmemiş olur —
                // geçmişte olmamış bir değişim kalmasın diye olaylar kuyruğa alınıp flush'tan
                // sonra boşaltılıyor. Değer gerçekten değişmediyse yazıcı servis zaten atlar,
                // yani komutun her yeniden koşumu tabloyu şişirmez.
                $oncekiDoz = $profil->getWeeklyHoursAvailable();
                $profil->setWeeklyHoursAvailable($weeklyHours);
                $dozOlaylari[] = [$profil->getStudent()->getOgrenciNo(), $oncekiDoz, $weeklyHours];
            } elseif ('' !== $this->toStr($row['weeklyHoursAvailable'])) {
                ++$alanUyarilari['weeklyHoursAvailable'];
            }

            // Soru 6 — çalışılamayan günler (2026-12-31, İP-D2). `null` ile `[]` AYNI ŞEY
            // DEĞİL: `null` = soru yanıtlanmadı, `[]` = "Kısıtım yok" işaretlendi. İkincisi
            // BEYAN EDİLMİŞ bir kategoridir ve analizde eksik veriyle birleştirilmemelidir.
            [$vetoGunleri, $vetoUyarisi] = $this->parseCalisilamayanGunler($row['calisilamayanGunler']);
            if (null !== $vetoUyarisi) {
                ++$alanUyarilari[$vetoUyarisi];
            }
            $profil->setCalisilamayanGunler($vetoGunleri);

            [$saat, $cokluDilim] = $this->parsePreferredStudyTime($row['preferredStudyTime']);
            if (null !== $saat) {
                // 2026-12-30: `preferred_message_time` kolonu silindi (tek yetkili kaynak
                // `preferred_study_time`); damgayı artık setter'ın kendisi vuruyor.
                // Dilim olayları da doz olaylarıyla AYNI gerekçeyle kuyruğa alınıyor — bkz.
                // yukarıdaki yorum ve {@see self::dilimOlaylariniBosalt()}.
                $oncekiDilim = $profil->getPreferredStudyTime();
                $profil->setPreferredStudyTime($saat, $this->saat->now());
                $dilimOlaylari[] = [$profil->getStudent()->getOgrenciNo(), $oncekiDilim, $saat];
                if ($cokluDilim) {
                    ++$alanUyarilari['preferredStudyTimeCoklu'];
                }
            } elseif ('' !== $this->toStr($row['preferredStudyTime'])) {
                ++$alanUyarilari['preferredStudyTime'];
            }

            $sosyalKarsilastirma = SocialComparisonOptin::tryFrom($this->toStr($row['socialComparisonOptin']));
            if (null !== $sosyalKarsilastirma) {
                $profil->setSocialComparisonOptin($sosyalKarsilastirma);
            } elseif ('' !== $this->toStr($row['socialComparisonOptin'])) {
                ++$alanUyarilari['socialComparisonOptin'];
            }

            $hedef = EnrollmentMotivation::tryFrom($this->toStr($row['enrollmentMotivation']));
            if (null !== $hedef) {
                $profil->setEnrollmentMotivation($hedef);
            } elseif ('' !== $this->toStr($row['enrollmentMotivation'])) {
                ++$alanUyarilari['enrollmentMotivation'];
            }

            $this->entityManager->persist($profil);

            if (0 === ++$islenen % self::BATCH_SIZE) {
                $this->entityManager->flush();
                $dozOlaylari = $this->dozOlaylariniBosalt($dozOlaylari);
                $dilimOlaylari = $this->dilimOlaylariniBosalt($dilimOlaylari);
            }
        }

        $this->entityManager->flush();
        $this->dozOlaylariniBosalt($dozOlaylari);
        $this->dilimOlaylariniBosalt($dilimOlaylari);

        return [$islenen, $bulunamadiSayisi, $alanUyarilari];
    }

    /**
     * Kuyruktaki doz olaylarını `profil_degisiklik_gecmisi`'ne yazar ve kuyruğu boşaltır.
     * Yalnızca `flush()` BAŞARILI olduktan sonra çağrılmalı — gerekçe çağrı yerindeki yorumda.
     *
     * @param list<array{0: int, 1: ?WeeklyHoursAvailable, 2: WeeklyHoursAvailable}> $olaylar
     *
     * @return list<array{0: int, 1: ?WeeklyHoursAvailable, 2: WeeklyHoursAvailable}> boş liste
     */
    private function dozOlaylariniBosalt(array $olaylar): array
    {
        $simdi = $this->saat->now();

        foreach ($olaylar as [$ogrenciNo, $eski, $yeni]) {
            $this->profilDegisiklikGecmisi->dozKaydet($ogrenciNo, $eski, $yeni, WeeklyHoursKaynagi::Anket, $simdi);
        }

        return [];
    }

    /**
     * Kuyruktaki dilim olaylarını `profil_degisiklik_gecmisi`'ne yazar (2026-12-30) —
     * {@see self::dozOlaylariniBosalt()}'ın eşi, aynı flush kuralına tabi.
     *
     * NİÇİN KAYNAK AYRIMI ŞART: bu komut 53 binden fazla profile aynı değeri yazıyor. Kaynak
     * `anket` olarak işaretlenmezse, öğrencinin KENDİ hamlesi (dilim adı yazarak ya da M1
     * butonuyla) toplu içe aktarımla aynı torbaya düşer ve tezin "öğrenci zamanını kendi
     * ayarladı mı" sorusu yanıtlanamaz hâle gelir ({@see \App\Enum\DilimKaynagi}).
     *
     * @param list<array{0: int, 1: ?PreferredStudyTime, 2: PreferredStudyTime}> $olaylar
     *
     * @return list<array{0: int, 1: ?PreferredStudyTime, 2: PreferredStudyTime}> boş liste
     */
    private function dilimOlaylariniBosalt(array $olaylar): array
    {
        $simdi = $this->saat->now();

        foreach ($olaylar as [$ogrenciNo, $eski, $yeni]) {
            $this->profilDegisiklikGecmisi->dilimKaydet($ogrenciNo, $eski, $yeni, DilimKaynagi::Anket, $simdi);
        }

        return [];
    }

    /**
     * "2. dönem" / "3. dönem" / "2" / "3" gibi metinlerden baştaki tam sayıyı ayıklar.
     * Hiç sayı yoksa `null` döner.
     */
    /**
     * Soru 4'ün yanıtından **yarıyıl** numarasını çıkarır (2026-12-08, kullanıcı kararı:
     * `student_term` yarıyıl olarak kabul edilir). `v12` formu 1.-8. yarıyıl sunuyor
     * (eski form "2. dönem / 3. dönem" diyordu); metindeki ilk sayı alınır, yani
     * "3. yarıyıl" → 3, "8. yarıyıl ve üzeri" → 8.
     *
     * ARALIK DOĞRULAMASI (1-8): dışında kalan değer kabul EDİLMEZ, `null` döner ve çağıran
     * taraf uyarı sayacını artırır. Önceden her sayı kabul ediliyordu — "2020" yazan bir
     * hücre sessizce `student_term = 2020` oluyordu.
     *
     * DİKKAT, ANLAM KAYDI: yarıyıl ≠ sınıf. Tez dokümanlarındaki "birincil örneklem 3. sınıf"
     * ifadesi yarıyıl diliyle **5./6. yarıyıl** demektir; `student_term = 3` diye filtrelemek
     * 2. sınıfı seçer.
     */
    private function parseStudentTerm(mixed $value): ?int
    {
        $str = $this->toStr($value);
        if ('' === $str) {
            return null;
        }

        if (!preg_match('/\d+/', $str, $m)) {
            return null;
        }

        $yariyil = (int) $m[0];

        return ($yariyil >= 1 && $yariyil <= self::EN_YUKSEK_YARIYIL) ? $yariyil : null;
    }

    /**
     * Soru 6'nın yanıtını çözer. İki şeyi birlikte ele alır:
     *
     * 1. **Aralıklı etiketler** — `v12` formu `Sabah (06:00–12:00)` gibi seçenekler sunuyor ve
     *    bunlar enum değerleriyle eşleşmiyor; eşleme
     *    {@see PreferredStudyTime::fromAnketEtiketi()}'nde (kırılmaz boşluk/en-dash dayanıklı).
     * 2. **Çoklu seçim** — form "birden fazla seçenek işaretleyebilirsiniz" diyor, ama
     *    `preferred_study_time` TEK bir değer ve {@see PreferredStudyTime::baslangicSaati()}
     *    TEK bir saat dönüyor. Birden fazla dilim işaretlenmişse **ilk tanınan** dilim kullanılır
     *    ve çağıran tarafa `true` bildirilir; komut bunu ayrı bir uyarı satırı olarak yazar,
     *    yani seçim sessizce yutulmaz. Kalıcı çözüm formu tek seçime çevirmek ya da listeyi
     *    ayrı bir kolonda saklamaktır (bkz. TODO).
     *
     * @return array{0: ?PreferredStudyTime, 1: bool} [dilim, birden fazla mı işaretlenmiş]
     */
    /**
     * Soru 6'yı çözer: *"Haftanın hangi günlerinde ders çalışmanız mümkün olmuyor?"*
     *
     * Dönen değer `null` ise soru YANITLANMADI; `[]` ise **"Kısıtım yok" işaretlendi**. İkisi
     * analizde birleştirilmemeli (bkz. {@see \App\Entity\StudentProfile::$calisilamayanGunler}).
     *
     * ÜÇ DOĞRULAMA KURALI (2026-12-31, kullanıcı kararı):
     *
     * 1. **"Kısıtım yok" + gün birlikte** → çelişki. "Kısıtım yok" kazanır (`[]`), uyarı
     *    sayılır. Formun kendisi bunu engellemeli ama Google Forms çoklu seçimde karşılıklı
     *    dışlama yapamıyor.
     * 2. **Yedi günün tamamı** → veto YOK SAYILIR (`[]`), uyarı sayılır. Doz zorunlu (anket
     *    en az 1 gün sunuyor), veto isteğe bağlı — çelişkide zorunlu olan kazanır; mesaj
     *    istemeyenin kendi mekanizması var (`mesaj göndermeyi durdur`), anketten sessizce
     *    susturulmamalı. Asıl koruma FORMDA ("en fazla 6 gün"), bu savunma derinliği.
     * 3. **Tanınmayan gün adı** → o ad atlanır ve uyarı sayılır; satır sessizce yutulmaz.
     *
     * Ayrıştırma virgül/noktalı virgül/satır sonuna göre bölünür (form dışa aktarımları
     * çoklu seçimi farklı ayırıcılarla veriyor) ve karşılaştırma küçük harf üzerinden yapılır.
     *
     * @return array{0: ?list<string>, 1: ?string} [günler, uyarı anahtarı]
     */
    private function parseCalisilamayanGunler(mixed $ham): array
    {
        $metin = trim($this->toStr($ham));
        if ('' === $metin) {
            return [null, null];
        }

        $parcalar = preg_split('/[,;\n\r]+/u', $metin) ?: [];
        $gunler = [];
        $kisitYok = false;
        $tanimsiz = false;

        foreach ($parcalar as $parca) {
            $p = mb_strtolower(trim($parca), 'UTF-8');
            if ('' === $p) {
                continue;
            }
            if (self::KISIT_YOK === $p) {
                $kisitYok = true;

                continue;
            }

            $eslesen = null;
            foreach (self::GUN_ADLARI as $gun) {
                if (mb_strtolower($gun, 'UTF-8') === $p) {
                    $eslesen = $gun;

                    break;
                }
            }

            if (null === $eslesen) {
                $tanimsiz = true;

                continue;
            }

            if (!in_array($eslesen, $gunler, true)) {
                $gunler[] = $eslesen;
            }
        }

        if ($kisitYok) {
            // Kural 1: "Kısıtım yok" kazanır. Yanında gün işaretlenmişse çelişkidir.
            return [[], [] !== $gunler ? 'calisilamayanGunlerCelisik' : ($tanimsiz ? 'calisilamayanGunlerTanimsiz' : null)];
        }

        if (count($gunler) >= count(self::GUN_ADLARI)) {
            // Kural 2: yedi günün tamamı → veto yok sayılır.
            return [[], 'calisilamayanGunlerTumu'];
        }

        if ([] === $gunler) {
            // Hiçbir şey tanınmadı — yanıt VARDI ama çözülemedi; `null` dönmek "yanıtlanmadı"
            // demek olurdu, bu yüzden uyarı ile birlikte `null` dönüyoruz ve sayaç bunu
            // "çözülemedi" olarak ayırt ediyor.
            return [null, 'calisilamayanGunlerTanimsiz'];
        }

        return [$gunler, $tanimsiz ? 'calisilamayanGunlerTanimsiz' : null];
    }

    private function parsePreferredStudyTime(mixed $value): array
    {
        $ham = $this->toStr($value);
        if ('' === $ham) {
            return [null, false];
        }

        $tek = PreferredStudyTime::fromAnketEtiketi($ham);
        if (null !== $tek) {
            return [$tek, false];
        }

        /** @var list<PreferredStudyTime> $bulunanlar */
        $bulunanlar = [];
        foreach (preg_split('/[,;\/\n\r|]+/u', $ham) ?: [] as $parca) {
            $dilim = PreferredStudyTime::fromAnketEtiketi($parca);
            if (null !== $dilim && !in_array($dilim, $bulunanlar, true)) {
                $bulunanlar[] = $dilim;
            }
        }

        if ([] === $bulunanlar) {
            return [null, false];
        }

        return [$bulunanlar[0], count($bulunanlar) > 1];
    }
}
