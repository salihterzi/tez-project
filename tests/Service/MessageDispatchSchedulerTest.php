<?php

namespace App\Tests\Service;

use App\Entity\Ogrenci;
use App\Entity\StudentProfile;
use App\Enum\Cinsiyet;
use App\Enum\Phase;
use App\Enum\PreferredStudyTime;
use App\Enum\WeeklyHoursAvailable;
use App\Service\MessageDispatchScheduler;
use App\Service\MessageTimePriorityResolver;
use PHPUnit\Framework\TestCase;

/**
 * {@see MessageDispatchScheduler}'ın SAAT tarafı — 2026-12-30'da sıfırdan yazıldı.
 *
 * NİYE ŞART: CLAUDE.md'nin "runtime duman testi — `php -l` YETERSİZ" kuralı tam bu sınıfa
 * bakıyor. Bu oturumda {@see MessageTimePriorityResolver::etkinSaat()}'in imzasından
 * `$simdi` parametresi KALDIRILDI; `php -l` ve `lint:container` bunu yakalamaz, çünkü hata
 * ancak metot ÇAĞRILDIĞINDA ortaya çıkar — yani gece 02:30 işinde. Bu test onu derleme
 * anına çeker.
 *
 * Gün tarafı burada sınanmıyor (ayrı bir karar ekseni); yalnızca saatin doğru kaynaktan
 * geldiği ve varsayılanın doğru değer olduğu çivileniyor.
 */
final class MessageDispatchSchedulerTest extends TestCase
{
    private MessageDispatchScheduler $scheduler;

    protected function setUp(): void
    {
        $this->scheduler = new MessageDispatchScheduler(new MessageTimePriorityResolver());
    }

    /** `StudentProfile` bir `Ogrenci` istiyor; testin konusu değil, iskelet. */
    private function bosProfil(): StudentProfile
    {
        return new StudentProfile(new Ogrenci(900001, Cinsiyet::Erkek));
    }

    /** Beyan edilen dilimin BAŞI kullanılır — temsilci saat (13:00) değil, 12:00. */
    public function testBeyanEdilenDiliminBasinaZamanlanir(): void
    {
        $profil = ($this->bosProfil())->setPreferredStudyTime(PreferredStudyTime::Ogle);

        self::assertSame(
            '2027-03-15 12:00',
            $this->scheduler
                ->hedefZamanBugun($profil, Phase::Normal, new \DateTimeImmutable('2027-03-15 08:00'))
                ->format('Y-m-d H:i'),
        );
    }

    /** Beyan yoksa Python'un yazdığı gözlem dilimi kullanılır. */
    public function testBeyanYoksaGozlemDilimineZamanlanir(): void
    {
        $profil = ($this->bosProfil())
            ->setObservedTimeWindowNormal(new \DateTimeImmutable('22:00'));

        self::assertSame(
            '2027-03-15 22:00',
            $this->scheduler
                ->hedefZamanBugun($profil, Phase::Normal, new \DateTimeImmutable('2027-03-15 08:00'))
                ->format('Y-m-d H:i'),
        );
    }

    /**
     * Ne beyan ne gözlem varsa `VARSAYILAN_SAAT`.
     *
     * Değer 2026-12-30'da 10:00'dan 12:00'ye çekildi: eskisinin gerekçesi *"gün içi, makul
     * bir an"*dı (kategori I — izi sürülemez); yenisi 2025 Bahar havuzunun modal diliminin
     * başlangıcıdır ve kararlılığı 51 kesitte sınanmıştır (`degisken_kararlari.md` md. 10).
     * Sabit yazıldı — türetilirse bekçilik işlevi biter.
     */
    public function testHicbiriYoksaVarsayilanaDuser(): void
    {
        self::assertSame(
            '2027-03-15 12:00',
            $this->scheduler
                ->hedefZamanBugun($this->bosProfil(), Phase::Normal, new \DateTimeImmutable('2027-03-15 08:00'))
                ->format('Y-m-d H:i'),
            'VARSAYILAN_SAAT 12:00 olmalı (karar 10) — 10:00 eski değerdir',
        );
    }

    /**
     * BEYAN GÖZLEMİ EZER, TERSİ DEĞİL — gönderim yolunun ucunda doğrulanıyor.
     *
     * Vaka kasıtlı olarak eski 4 saatlik eşiği AŞAN bir farkla kuruldu (09:00 ↔ 22:00 =
     * 11 saat): eski kodda gözlem 14 gün sonra beyanın önüne geçer ve mesaj 22:00'de
     * giderdi. Artık 09:00'da gider.
     */
    public function testBeyanGozlemiEzer(): void
    {
        $profil = ($this->bosProfil())
            ->setPreferredStudyTime(PreferredStudyTime::Sabah)
            ->setObservedTimeWindowNormal(new \DateTimeImmutable('22:00'));

        self::assertSame(
            '09:00',
            $this->scheduler
                ->hedefZamanBugun($profil, Phase::Normal, new \DateTimeImmutable('2027-03-15 08:00'))
                ->format('H:i'),
        );
    }

    /** `Değişken` beyanı gözleme düşer — beyan edilmiş bir izindir, eksik veri değil. */
    public function testDegiskenBeyaniGozlemeDuser(): void
    {
        $profil = ($this->bosProfil())
            ->setPreferredStudyTime(PreferredStudyTime::Degisken)
            ->setObservedTimeWindowNormal(new \DateTimeImmutable('17:00'));

        self::assertSame(
            '17:00',
            $this->scheduler
                ->hedefZamanBugun($profil, Phase::Normal, new \DateTimeImmutable('2027-03-15 08:00'))
                ->format('H:i'),
        );
    }

    /** Faz başına ayrı kolon okunuyor (karar Y3: faz bazlı kademe KORUNDU). */
    public function testFazBasinaAyriKolonOkunur(): void
    {
        $profil = ($this->bosProfil())
            ->setObservedTimeWindowNormal(new \DateTimeImmutable('09:00'))
            ->setObservedTimeWindowAraSinavOncesi(new \DateTimeImmutable('22:00'));

        $bugun = new \DateTimeImmutable('2027-03-15 08:00');

        self::assertSame('09:00', $this->scheduler->hedefZamanBugun($profil, Phase::Normal, $bugun)->format('H:i'));
        self::assertSame('22:00', $this->scheduler->hedefZamanBugun($profil, Phase::AraSinavOncesi, $bugun)->format('H:i'));
    }

    // --- VETO (İP-D2, 2026-12-31) -----------------------------------------------------

    /**
     * Vetolu gün gözlem günü SAYILMAZ — Günlük Kontrol kanalının "bugün gidilsin mi" kararı
     * `kisisellestirilmisGunListesi()`'nden okuduğu için kendiliğinden süzülür.
     *
     * 2027-03-15 bir PAZARTESİ (testte sabitlendi; takvim değişirse bu testler yanlış şeyi
     * ölçer, bu yüzden gün adı da ayrıca doğrulanıyor).
     */
    public function testVetoluGunGozlemGunuSayilmaz(): void
    {
        $pazartesi = new \DateTimeImmutable('2027-03-15');
        self::assertSame('1', $pazartesi->format('N'), 'test verisi bozulmuş: 2027-03-15 pazartesi olmalı');

        $profil = $this->bosProfil()
            ->setObservedDays(['Normal' => ['Pazartesi', 'Salı', 'Çarşamba']])
            ->setCalisilamayanGunler(['Pazartesi'])
            // Doz ŞART: beyan yoksa kanal zaten bekliyor (Z6b) ve bu test o yüzden değil,
            // VETO yüzünden geçtiğini gösteremezdi.
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::UcGun);

        self::assertFalse($this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, $pazartesi));
        self::assertTrue($this->scheduler->vetoluMu($profil, $pazartesi));
    }

    /** Vetosuz gün normal akar. */
    public function testVetosuzGunEtkilenmez(): void
    {
        $sali = new \DateTimeImmutable('2027-03-16');
        $profil = $this->bosProfil()
            ->setObservedDays(['Normal' => ['Pazartesi', 'Salı', 'Çarşamba']])
            ->setCalisilamayanGunler(['Pazartesi'])
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::UcGun);

        self::assertTrue($this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, $sali));
        self::assertFalse($this->scheduler->vetoluMu($profil, $sali));
    }

    /**
     * SIRA TESTİ — önce veto çıkar, SONRA doza göre kırpılır.
     *
     * Ters sıra sessiz bir hata üretirdi: doz 2 + listenin ilk günü vetolu → öğrenci 2 gün
     * beyan edip 1 gün mesaj alırdı. Vaka kasıtlı olarak bu farkı ayırt edecek biçimde
     * kuruldu: liste [Pzt, Sal, Çar], veto [Pzt], doz 2.
     *   Doğru sıra  → [Sal, Çar]  (iki gün)
     *   Yanlış sıra → [Sal]       (bir gün)
     */
    public function testOnceVetoCikarSonraDozaGoreKirpilir(): void
    {
        $profil = $this->bosProfil()
            ->setObservedDays(['Normal' => ['Pazartesi', 'Salı', 'Çarşamba']])
            ->setCalisilamayanGunler(['Pazartesi'])
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::IkiGun);

        $sali = new \DateTimeImmutable('2027-03-16');
        $carsamba = new \DateTimeImmutable('2027-03-17');

        self::assertTrue($this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, $sali));
        self::assertTrue(
            $this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, $carsamba),
            'veto dozdan ÖNCE çıkarılmazsa Çarşamba kırpılır ve bu iddia düşer',
        );
    }

    /**
     * VETO ÖNCELİKLİ: uygun küme dozdan küçükse doz KAPANIR (`min(doz, 7 − veto)`).
     * Öğrenci "her gün" demiş ama beş gün vetolamış → iki gün alır.
     */
    public function testUygunKumeDozdanKucukseDozKapanir(): void
    {
        $profil = $this->bosProfil()
            ->setObservedDays(['Normal' => ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar']])
            ->setCalisilamayanGunler(['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma'])
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::HerGun);

        $gunler = [];
        foreach (range(15, 21) as $g) {   // 2027-03-15 pazartesi … 2027-03-21 pazar
            $gun = new \DateTimeImmutable(sprintf('2027-03-%02d', $g));
            if ($this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, $gun)) {
                $gunler[] = $gun->format('N');
            }
        }

        self::assertSame(['6', '7'], $gunler, 'yalnızca Cumartesi ve Pazar kalmalı');
    }

    /**
     * YEDİ GÜNÜN TAMAMI VETOLUYSA VETO YOK SAYILIR — doz zorunlu, veto isteğe bağlı;
     * çelişkide zorunlu olan kazanır. Mesaj istemeyenin kendi mekanizması var
     * (`mesaj göndermeyi durdur`); anketten sessizce susturulmamalı.
     *
     * Asıl koruma formdadır ("en fazla 6 gün"); bu savunma derinliğidir.
     */
    public function testYediGunVetoYokSayilir(): void
    {
        $profil = $this->bosProfil()
            ->setObservedDays(['Normal' => ['Pazartesi', 'Salı', 'Çarşamba']])
            ->setCalisilamayanGunler(['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'])
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::UcGun);

        $pazartesi = new \DateTimeImmutable('2027-03-15');

        self::assertFalse($this->scheduler->vetoluMu($profil, $pazartesi));
        self::assertTrue($this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, $pazartesi));
    }

    /**
     * `null` İLE `[]` AYNI ŞEY DEĞİL ama DAVRANIŞÇA aynı: ikisi de veto uygulamaz.
     * Ayrım analiz içindir (`null` = yanıtlanmadı, `[]` = "Kısıtım yok" beyan edildi) ve
     * burada yalnızca ikisinin de gönderimi engellemediği çivileniyor.
     */
    public function testNullVeBosDiziVetoUygulamaz(): void
    {
        $pazartesi = new \DateTimeImmutable('2027-03-15');

        $yanitsiz = $this->bosProfil()->setObservedDays(['Normal' => ['Pazartesi']])
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::BirGun);
        $kisitYok = $this->bosProfil()->setObservedDays(['Normal' => ['Pazartesi']])
            ->setCalisilamayanGunler([])
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::BirGun);

        self::assertNull($yanitsiz->getCalisilamayanGunler());
        self::assertSame([], $kisitYok->getCalisilamayanGunler());
        self::assertFalse($this->scheduler->vetoluMu($yanitsiz, $pazartesi));
        self::assertFalse($this->scheduler->vetoluMu($kisitYok, $pazartesi));
    }

    /**
     * GARANTİ: en fazla 6 veto → her haftada EN AZ bir uygun gün. Bu, T4'ün kontrol
     * penceresinin tam bir hafta olması (hafta 4/8/12) ile birlikte tetikleyicinin kontrol
     * noktasını hiç kaçırmamasını sağlıyor. Formun "en fazla 6 gün" doğrulaması bu yüzden
     * dekoratif değil, tasarımın bir parçası.
     */
    public function testAltiVetoyaRagmenHaftadaEnAzBirUygunGun(): void
    {
        $profil = $this->bosProfil()
            ->setObservedDays(['Normal' => ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar']])
            ->setCalisilamayanGunler(['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'])
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::HerGun);

        $uygun = 0;
        foreach (range(15, 21) as $g) {
            if ($this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, new \DateTimeImmutable(sprintf('2027-03-%02d', $g)))) {
                ++$uygun;
            }
        }

        self::assertSame(1, $uygun, 'altı veto bırakınca tam bir gün kalmalı');
    }

    // --- DOZ BEYANI ZORUNLU (TODO Z6b, 2026-12-31) ------------------------------------

    /**
     * DOZ BEYANI YOKSA GÜNLÜK KONTROL BEKLER — varsayılana düşülmez.
     *
     * 2026-12-31'e kadar `weekly_hours_available` boşken kırpma hiç yapılmıyordu ve liste
     * yedi gün kalıyordu: beyanı olmayan öğrenci Günlük Kontrol'ü HER GÜN alıyordu. Bu bir
     * karar değil, "kırpma yoksa kırpma" davranışının yan ürünüydü (TODO Z6b).
     *
     * Vaka kasıtlı olarak ESKİ davranışı ayırt edecek biçimde kuruldu: liste yedi günün
     * tamamı, doz yok. Eski kodda her gün `true` dönerdi.
     */
    public function testDozBeyaniYoksaGozlemGunuYok(): void
    {
        $profil = $this->bosProfil()
            ->setObservedDays(['Normal' => ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar']]);

        self::assertNull($profil->getWeeklyHoursAvailable());

        foreach (range(15, 21) as $g) {   // 2027-03-15 pazartesi … 2027-03-21 pazar
            self::assertFalse(
                $this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, new \DateTimeImmutable(sprintf('2027-03-%02d', $g))),
                'doz beyanı yokken hiçbir gün gözlem günü sayılmamalı — eski kod HEPSİNE true dönüyordu',
            );
        }
    }

    /** Beyan gelince kanal normal akar — bekleme kendi kendine çözülür. */
    public function testDozBeyaniGelinceKanalAcilir(): void
    {
        $profil = $this->bosProfil()
            ->setObservedDays(['Normal' => ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar']])
            ->setWeeklyHoursAvailable(WeeklyHoursAvailable::UcGun);

        $uygun = 0;
        foreach (range(15, 21) as $g) {
            if ($this->scheduler->bugunGozlemGunuMu($profil, Phase::Normal, new \DateTimeImmutable(sprintf('2027-03-%02d', $g)))) {
                ++$uygun;
            }
        }

        self::assertSame(3, $uygun, 'üç gün beyan edildi, üç gün hedeflenmeli');
    }

    /**
     * T1–T4 DOZDAN BAĞIMSIZ — beklemenin öğrenciyi tedavisiz bırakmadığının kanıtı.
     *
     * `hedefZamanBugun()` gün listesine hiç bakmaz; doz boş olsa da tetikleyici mesajının
     * hedef zamanı üretilir. Bu iddia Z6b kararının dayanağı: duran yalnızca Günlük Kontrol
     * kanalıdır, yönlendirme mesajları gitmeye devam eder.
     */
    public function testTetikleyiciZamaniDozdanBagimsiz(): void
    {
        $profil = $this->bosProfil()->setPreferredStudyTime(PreferredStudyTime::Aksam);
        self::assertNull($profil->getWeeklyHoursAvailable());

        self::assertSame(
            '2027-03-15 17:00',
            $this->scheduler
                ->hedefZamanBugun($profil, Phase::Normal, new \DateTimeImmutable('2027-03-15 08:00'))
                ->format('Y-m-d H:i'),
            'doz boş olsa da tetikleyici zamanı üretilmeli — bekleme yalnızca Günlük Kontrol kanalını durdurur',
        );
    }
}
