<?php

namespace App\Service;

use App\Entity\StudentProfile;
use App\Enum\Phase;

/**
 * Bir mesajın GERÇEKTEN gönderileceği gün+saati ({@see \App\Entity\ScheduledMessage::$targetAt})
 * hesaplar — kullanıcı kararı (2026-10-05): öğrencinin `observed_days` (Python'ın hesapladığı,
 * faz başına en uygun günler) ve tercih/gözlem saati ({@see MessageTimePriorityResolver})
 * artık sadece loglanan bilgi değil, gerçek gönderim zamanlamasını belirler.
 *
 * 2026-10-19 (kullanıcı kararı): bu GÜN seçimi artık yalnızca {@see self::hedefZaman()}
 * (SADECE {@see \App\Enum\ScheduledMessageKind::GunlukKontrol} tarafından kullanılıyor)
 * tarafından uygulanıyor. Bulunan sorun: M1/Variant/Reminder/SinavGunu gibi ACİL/nadir
 * mesajlar da aynı "en yakın tercih edilen güne kaydır" mantığına tabiydi — bir düşüş
 * sinyali (T2/T3/T4) ya da sınav günü "iyi şanslar" mesajı, öğrencinin tercih ettiği gün
 * bugün değilse 6 güne kadar gecikebiliyordu (haftada-1 trigger tavanıyla birleşince bu
 * zaten nadir olan mesajı daha da değersizleştiriyordu). Bu dört tür için artık
 * {@see self::hedefZamanBugun()} kullanılıyor — SADECE saat tercihi uygulanır, gün HER
 * ZAMAN bugündür. GunlukKontrol için davranış DEĞİŞMEDİ çünkü o kanal zaten sadece
 * {@see self::bugunGozlemGunuMu()} true olduğunda (yani bugün zaten gözlem günüyken)
 * tetikleniyor — gün arama döngüsü onun için her zaman ilk adımda (bugün) eşleşiyordu.
 *
 * İki bağımsız karar:
 * 1. GÜN (sadece `hedefZaman()`'da): `$profil->getObservedDays()[$faz->value]` (Python'ın
 *    zaten sıraladığı "top-N en uygun gün" listesi) — `$profil->getWeeklyHoursAvailable()`
 *    doluysa (YBS anketi Soru 5) listenin BAŞINDAN yalnızca o kadar gün alınır (gün SAYISI
 *    tüm fazlarda aynı, ama HANGİ günler olduğu yine fazın KENDİ listesinden seçilir — faz
 *    bazlı farklılık korunur, bkz. {@see \App\Enum\WeeklyHoursAvailable::gunSayisiUstSiniri()}).
 *    Bu (kırpılmış ya da kırpılmamış) listede bugün yoksa, hedef gün listedeki bugünden
 *    sonraki en yakın güne kayar (en fazla 7 gün ileri bakılır — liste geçerliyse mutlaka 7
 *    gün içinde bir eşleşme bulunur). Liste boşsa/yoksa (Python pipeline hiç çalışmamışsa)
 *    gün filtresi uygulanmaz — bugün hedeflenir (eski davranışla aynı).
 *    2026-12-31 (İP-D2): gün listesinden ÖNCE öğrencinin vetolu günleri çıkarılır
 *    ({@see self::vetoluMu()}); veto önceliklidir, uygun küme dozdan küçükse doz kapanır.
 * 2. SAAT (her iki metotta da ortak): {@see MessageTimePriorityResolver::etkinSaat()}'in
 *    döndürdüğü saat — beyan edilen dilimin başı, yoksa gözlenen dilimin başı. O da `null`
 *    dönerse (ne beyan ne gözlem var) {@see self::VARSAYILAN_SAAT}'e düşülür.
 */
final class MessageDispatchScheduler
{
    /**
     * Ne beyan ne gözlenen saat varsa düşülecek varsayılan saat — zincirin SON kademesi.
     *
     * 10:00 → 12:00 (2026-12-30). Eski değerin gerekçesi *"gün içi, makul bir an"*dı; bu bir
     * gerekçe değildi (`method.md` kategori I — izi sürülemez). Yeni değer **2025 Bahar
     * havuzunun modal dilimi** olan "Öğleden sonra"nın başlangıç saatidir ve kararlılığı
     * 51 kesitte sınanmıştır: 20 haftalık kümülatif + 3 faz toplamı + 28 faz-içi günlük
     * kesitte liderlik HİÇ değişmedi (`reports/degisken_kararlari.md` md. 10). Kategori I → A.
     *
     * PRATİKTE ~0 ÖĞRENCİYE ULAŞIR: Python her öğrenci için en azından popülasyon dilimini
     * yazdığından kolon boş kalmaz; bu sabit yalnızca Python hattı HİÇ koşmamışken devreye
     * girer. Popülasyon dilimi yedeğiyle KARIŞTIRILMAMALI — o Python'un yazdığı değerdir ve
     * dönemde hiç verisi olmayan öğrencilere (%7,5) ulaşır (plan F8).
     *
     * Dilim başlangıçlarının tek sahibi `python/dilim.py`'dir; buradaki değer
     * {@see \App\Enum\PreferredStudyTime::Ogle}'nin başlangıç saatiyle aynı olmak
     * zorundadır (`zamanlama-uygulama-listesi.md` T3).
     */
    private const string VARSAYILAN_SAAT = '12:00';

    /** PHP `DateTimeImmutable::format('N')` (1=Pazartesi..7=Pazar) -> `observed_days`'teki Türkçe gün adı. */
    private const array GUN_ADLARI = [
        1 => 'Pazartesi',
        2 => 'Salı',
        3 => 'Çarşamba',
        4 => 'Perşembe',
        5 => 'Cuma',
        6 => 'Cumartesi',
        7 => 'Pazar',
    ];

    public function __construct(
        private readonly MessageTimePriorityResolver $timePriorityResolver,
    ) {
    }

    /**
     * SADECE {@see \App\Enum\ScheduledMessageKind::GunlukKontrol} için — gün VE saat tercihini
     * birlikte uygular (bkz. sınıf docblock'u).
     */
    public function hedefZaman(StudentProfile $profil, Phase $faz, \DateTimeImmutable $bugun): \DateTimeImmutable
    {
        $hedefGun = $this->hedefGunBelirle($profil, $faz, $bugun);

        return $hedefGun->setTime(...$this->saatParcalari($profil, $faz));
    }

    /**
     * M1/Variant/Reminder/SinavGunu için — gün HER ZAMAN bugündür, sadece saat tercihi
     * uygulanır (bkz. sınıf docblock'u, 2026-10-19 kullanıcı kararı).
     */
    public function hedefZamanBugun(StudentProfile $profil, Phase $faz, \DateTimeImmutable $bugun): \DateTimeImmutable
    {
        return $bugun->setTime(...$this->saatParcalari($profil, $faz));
    }

    /**
     * @return array{int, int} [saat, dakika] — `setTime(...)` ile spread edilmek üzere.
     */
    private function saatParcalari(StudentProfile $profil, Phase $faz): array
    {
        $saat = $this->timePriorityResolver->etkinSaat($profil, $faz)
            ?? new \DateTimeImmutable(self::VARSAYILAN_SAAT);

        return [(int) $saat->format('H'), (int) $saat->format('i')];
    }

    private function hedefGunBelirle(StudentProfile $profil, Phase $faz, \DateTimeImmutable $bugun): \DateTimeImmutable
    {
        $gunler = $this->kisisellestirilmisGunListesi($profil, $faz);
        if ([] === $gunler) {
            return $bugun;
        }

        for ($i = 0; $i < 7; ++$i) {
            $aday = $bugun->modify(sprintf('+%d days', $i));
            if (in_array(self::GUN_ADLARI[(int) $aday->format('N')], $gunler, true)) {
                return $aday;
            }
        }

        // Liste tutarsız (bilinmeyen gün adları içeriyor) — güvenlik ağı: bugün hedefle.
        return $bugun;
    }

    /**
     * Bugün, öğrencinin (gün sayısı tercihiyle kırpılmış) gözlem gün listesinde mi?
     * 2026-10-19 (kullanıcı kararı) — {@see \App\Enum\ScheduledMessageKind::GunlukKontrol}
     * kanalının "bugün bu öğrenciye gidilsin mi" kararı burada veriliyor; `hedefGunBelirle()`den
     * farkı, GELECEKTEKİ en yakın günü değil, SADECE bugünün listede olup olmadığına bakması
     * (zaten BİR mesajın ne zaman gönderileceğini değil, YENİ bir mesaj üretilip
     * üretilmeyeceğini belirliyor). Liste boşsa/yoksa (Python pipeline hiç çalışmamışsa) `false`
     * döner — eski `hedefGunBelirle()`'nin "liste yoksa bugünü hedefle" davranışından BİLEREK
     * farklı, çünkü burada "her gün" varsayımı yanlış bir sıklığa yol açardı.
     */
    public function bugunGozlemGunuMu(StudentProfile $profil, Phase $faz, \DateTimeImmutable $bugun): bool
    {
        $gunler = $this->kisisellestirilmisGunListesi($profil, $faz);

        return in_array(self::GUN_ADLARI[(int) $bugun->format('N')], $gunler, true);
    }

    /**
     * Öğrenci bu günü anket Soru 6'da "ders çalışmam mümkün değil" diye işaretlemiş mi
     * (2026-12-31, İP-D2 — {@see StudentProfile::$calisilamayanGunler}).
     *
     * YEDİ GÜNÜN TAMAMI VETOLUYSA VETO YOK SAYILIR. Doz zorunludur (anket en az 1 gün
     * sunuyor), veto isteğe bağlıdır — çelişkide zorunlu olan kazanır. Ayrıca mesaj
     * istemeyenin kendi mekanizması var (`mesaj göndermeyi durdur`); anketten sessizce
     * susturulmamalı. Asıl koruma FORMDADIR ("en fazla 6 gün işaretleyebilirsiniz"), bu
     * yalnızca savunma derinliği.
     */
    public function vetoluMu(StudentProfile $profil, \DateTimeImmutable $gun): bool
    {
        $veto = $profil->getCalisilamayanGunler();
        if (null === $veto || [] === $veto || count($veto) >= count(self::GUN_ADLARI)) {
            return false;
        }

        return in_array(self::GUN_ADLARI[(int) $gun->format('N')], $veto, true);
    }

    /**
     * @return string[]
     */
    private function kisisellestirilmisGunListesi(StudentProfile $profil, Phase $faz): array
    {
        $gunler = $profil->getObservedDays()[$faz->value] ?? null;
        if (null === $gunler || [] === $gunler) {
            return [];
        }

        // DOZ BEYANI YOKSA GÖNDERİM BEKLER (2026-12-31, TODO Z6b) — varsayılana DÜŞÜLMEZ.
        //
        // Bu satır bir boşluğu kapatıyor: `weekly_hours_available` boşken aşağıdaki
        // `array_slice` hiç çalışmıyor ve liste yedi gün kalıyordu, yani beyanı olmayan
        // öğrenci Günlük Kontrol'ü HER GÜN alıyordu. Bu kimsenin verdiği bir karar değildi —
        // "kırpma yoksa kırpma" davranışının yan ürünüydü.
        //
        // NİÇİN VARSAYILAN DEĞİL BEKLEME: aynı soru T0'da sorulmuş ve cevaplanmış
        // ({@see \App\Command\SendTanitimCommand}): *"beyan yoksa dürüst bir söz kurulamaz …
        // bu yüzden gönderim engellenir, varsayılana düşülmez"* — o yorum 7 günlük yan ürünü
        // BİLEREK devralmamış. Bu kanal o ilkeyle tutarsızdı; artık değil.
        //
        // AYNI GEREKÇE AŞAĞIDA DA VAR: {@see self::bugunGozlemGunuMu()} zaten "liste
        // boşsa/yoksa `false`" diyor ve gerekçesi *"burada 'her gün' varsayımı yanlış bir
        // sıklığa yol açardı"*. Boş doz da tam olarak o varsayımı üretiyordu.
        //
        // BOŞ DOZ BİR TERCİH DEĞİL, BORU HATTI DURUMUDUR: anket Soru 5 zorunlu olduğundan
        // (form doğrulaması) boş kalması ya içe aktarımın henüz koşmadığı ya da çözülemediği
        // anlamına gelir. Doğru davranış beklemektir, çünkü sıklık beyanı geldiğinde kendi
        // kendine düzelir.
        //
        // ÖĞRENCİ TEDAVİSİZ KALMAZ: T1–T4 dozdan BAĞIMSIZDIR ({@see self::hedefZamanBugun()}
        // gün listesine hiç bakmaz), yani yönlendirme mesajları gitmeye devam eder. Duran
        // yalnızca Günlük Kontrol kanalıdır. Ayrıca T0 kapısı zaten yukarıdadır: beyanı
        // olmayan öğrenciye tanıtım mesajı bile gönderilmez.
        //
        // SESSİZ KALMAZ: atlanan öğrenciler `EvaluateDailyTriggersCommand`'ın
        // `doz_yok_atlandi` sayacında görünür — takılmış bir içe aktarım gece raporunda
        // ortaya çıkar.
        if (null === $profil->getWeeklyHoursAvailable()) {
            return [];
        }

        // SIRA ÖNEMLİ: önce VETO ÇIKARILIR, sonra doza göre kırpılır (2026-12-31, İP-D2).
        // Ters sıra vetolu günü de sayıya dahil ederdi: doz 3 + listenin ilk günü vetoluysa
        // öğrenci 3 gün beyan edip 2 gün mesaj alırdı. Veto önceliklidir; uygun küme dozdan
        // küçükse DOZ KAPANIR (`min(doz, 7 − veto)`) — öğrenci kendi bıraktığı kadarını alır.
        $veto = $profil->getCalisilamayanGunler();
        if (null !== $veto && [] !== $veto && count($veto) < count(self::GUN_ADLARI)) {
            $gunler = array_values(array_diff($gunler, $veto));
            if ([] === $gunler) {
                return [];
            }
        }

        // Doz yukarıda zorunlu kılındığı için `?->` ve null kolu GEREKSİZ: buraya gelen her
        // profilin beyanı var. `gunSayisiUstSiniri()` hiçbir zaman null dönmez.
        return array_slice($gunler, 0, $profil->getWeeklyHoursAvailable()->gunSayisiUstSiniri());
    }
}
