<?php

namespace App\Service;

use App\Entity\StudentProfile;
use App\Enum\Phase;
use App\Enum\PreferredStudyTime;

/**
 * Bir öğrenciye mesaj gönderirken hangi saatin kullanılacağına karar verir.
 *
 * Tasarım: `reports/zamanlama-dilim-plani.md` §2.2 · Kararlar: `reports/degisken_kararlari.md`
 * md. 7, 8, Y3.
 *
 * KURAL TEK CÜMLEDİR (2026-12-30): **beyan varsa beyanın dilim başı, yoksa gözlenen dilimin
 * başı.** Beyan hiçbir koşulda sessizce ezilmez.
 *
 * ===================================================================================
 * NİÇİN DEĞİŞTİ — SİLİNEN İKİ KAPI
 * ===================================================================================
 * Bu sınıf 2026-12-30'a kadar iki kapılı bir "ezme" mekanizması işletiyordu:
 *
 *   1. `DENEME_PENCERESI_GUN` (14): tercih kaydedildikten sonraki 14 gün boyunca tercih
 *      her zaman kazanırdı.
 *   2. `FARK_ESIGI_SAAT` (4,0): pencere geçtiyse, `secenek_b_bireysel` bir gözlem tercihten
 *      4 saatten fazla saparsa **tercihin önüne geçerdi.**
 *
 * İkisi de SİLİNDİ. Üç gerekçe:
 *
 *   * **Verilmiş sözün üstüneydi.** `EngagementFlowMessages::zamanSaatKapanis()` öğrenciye
 *     *"seni bu saate göre hatırlatacağım"* diyor; 14 gün sonra sistem HİÇBİR BİLDİRİM
 *     GÖNDERMEDEN başka saate geçebiliyordu. Tezin şeffaflık iddiasıyla (Hansen ve
 *     Jespersen, 2013 — Tip 2 + şeffaf kadran) çelişiyordu.
 *   * **Gözlem sinyali ezmeye yetecek kadar güçlü değil.** Modal dilim, öğrencinin
 *     etkinliğinin yalnızca %48'ini kapsıyor (plan F1); öğrencilerin %18,1'i yoğunlaşmış.
 *   * **`FARK_ESIGI_SAAT`'in gerekçesi sonradan kurulmuştu.** Değerin özgün türetmesine dair
 *     hiçbir iz yoktu (`method.md` §10 kural 1).
 *
 * Yerine geçen mekanizma **ezme değil, ÖNERİ**: gözlem beyandan farklı bir dilimi
 * işaret ediyor ve öğrencinin bu dönemdeki birim sayısı `SORMA_MIN_BIRIM`'i (10) geçiyorsa
 * sistem **bir kez** sorar ("erişiminiz başka bir zamanı işaret ediyor, güncellemek ister
 * misiniz?"). Kararı öğrenci verir. O akış bu sınıfta DEĞİL, İP-E'dedir; eşiğin kendisi
 * Python tarafındadır (`mesaj_zamanlamasi_dilim.py::SORMA_MIN_BIRIM`) çünkü gözlem sayısını
 * PHP bilmez.
 *
 * ===================================================================================
 * BEYANIN KAYNAĞI DEĞİŞTİ
 * ===================================================================================
 * Eskiden `preferred_message_time` (TIME) okunuyordu; o kolon `preferred_study_time`'dan
 * `temsilciSaat()` ile TÜRETİLİYORDU, yani iki kaynak aynı bilgiyi taşıyordu. Kolon
 * **silindi** (migration `Version20261230...`): tek yetkili kaynak `preferred_study_time`,
 * saate çevrimi {@see PreferredStudyTime::baslangicSaati()} yapar. İki kopya tutmak, bu
 * projede üç kez yaşanmış "elle yazılmış değer kaynağından sapar" hatasının aynısıydı.
 *
 * `preference_set_at` KORUNDU — artık hiçbir mantık ona bağlı değil (14 günlük pencere
 * silindi), ama beyanın NE ZAMAN verildiği kaydı izlenebilirlik için duruyor.
 *
 * ===================================================================================
 * `yontem` ARTIK BU KARARA GİRMİYOR
 * ===================================================================================
 * Gözlenen değer yalnızca beyan YOKKEN kullanıldığı için, hangi kademeden geldiğinin
 * (bkz. {@see \App\Enum\GozlemYontemi}) bu kararla ilgisi kalmadı: popülasyon dilimi bile
 * `MessageDispatchScheduler::VARSAYILAN_SAAT`'ten iyidir. Kademe bilgisi hâlâ yazılıyor ve
 * öneri akışının (İP-E) girdisi; burada okunmuyor.
 *
 * Çekirdek hesap ({@see self::etkinSaatHesapla()}) kasıtlı olarak ham değerler üzerinde
 * çalışır, `StudentProfile`'a bağlı değildir — binlerce öğrenci için tam entity hydrate
 * etmeden tek SQL ile toplu okuma yapılabilsin diye (bkz.
 * {@see \App\Repository\StudentProfileRepository::findMessageTimeInfoFor()},
 * {@see \App\Command\EvaluateDailyTriggersCommand}).
 */
final class MessageTimePriorityResolver
{
    /**
     * `$faz` için kullanılacak saati döner: beyan, gözlem, ya da hiçbiri yoksa `null`.
     *
     * `$simdi` parametresi 2026-12-30'da KALDIRILDI — kararın artık zamanla ilişkisi yok
     * (14 günlük deneme penceresi silindi). Çağıranlar sadeleşti.
     */
    public function etkinSaat(StudentProfile $profil, Phase $faz): ?\DateTimeImmutable
    {
        return $this->etkinSaatHesapla(
            $profil->getPreferredStudyTime(),
            $profil->getObservedTimeWindowForPhase($faz),
        );
    }

    /**
     * {@see self::etkinSaat()}'in ham değerler üzerinde çalışan çekirdek hesabı.
     *
     * `Değişken` beyanı {@see PreferredStudyTime::baslangicSaati()}'nden `null` döndüğü için
     * doğal olarak gözleme düşer — öğrenci "beni bir dilime sabitleme" demiştir, bu eksik
     * veri değil beyan edilmiş bir kategoridir (plan §2.3) ve gözlemle bulmaya örtük izindir.
     */
    public function etkinSaatHesapla(
        ?PreferredStudyTime $beyan,
        ?\DateTimeImmutable $gozlem,
    ): ?\DateTimeImmutable {
        return $beyan?->baslangicSaati() ?? $gozlem;
    }
}
