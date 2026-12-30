<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Zamanlama dilim tasarımı — şema tarafı (2026-12-30).
 *
 * Tasarım: `reports/zamanlama-dilim-plani.md` · Uygulama listesi: İP-A, İP-B, T2.
 */
final class Version20261230120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile: observed_time_window_*_yontem ENUM kümesi zincirin dört kademesini '
            .'kapsayacak şekilde genişletilir (secenek_b_donem, secenek_b_onceki eklenir); '
            .'preferred_message_time kolonu SİLİNİR — beyanın tek yetkili kaynağı preferred_study_time, '
            .'saate çevrimi PreferredStudyTime::baslangicSaati() yapar.';
    }

    public function up(Schema $schema): void
    {
        // --- 1. T2: `*_yontem` kümesi genişletiliyor -------------------------------------
        // Mevcut iki değer YENİDEN TANIMLANMADI, küme genişletildi — eski satırlar olduğu
        // gibi geçerli kalır, dönüşüm gerekmez. Anlam kayması `App\Enum\GozlemYontemi`
        // docblock'una TARİHLİ olarak kaydedildi.
        //
        // Sıra enum'daki sırayla aynı tutuluyor ve yeni değerler SONA ekleniyor: araya
        // sokmak mevcut satırların dönüşümünü gereksizce riske atardı (aynı gerekçe
        // `preferred_study_time`'a 'Gece' eklenirken de uygulandı).
        $yeniKume = "ENUM('secenek_a_fallback','secenek_b_bireysel','secenek_b_donem','secenek_b_onceki') DEFAULT NULL";

        foreach (['normal', 'ara_sinav_oncesi', 'final_oncesi'] as $faz) {
            $this->addSql("ALTER TABLE student_profile MODIFY observed_time_window_{$faz}_yontem {$yeniKume}");
        }

        // --- 2. İP-B: `preferred_message_time` siliniyor ---------------------------------
        // VERİ KAYBI YOK: kolonu yazan iki yer de (`ImportYbsAnketiCommand`,
        // `EngagementFlowService::zamanSaatYanitiIsle()`) AYNI anda `preferred_study_time`'ı
        // da yazıyordu — kolon o alanın `temsilciSaat()` ile saate çevrilmiş KOPYASIYDI.
        // Doğrulandı: `preferred_message_time IS NOT NULL AND preferred_study_time IS NULL`
        // koşulunu sağlayan satır YOK.
        //
        // `preference_set_at` KORUNUYOR: artık hiçbir mantık ona bağlı değil (14 günlük
        // deneme penceresi silindi) ama beyanın ne zaman verildiği kaydı izlenebilirlik
        // için duruyor; damgayı artık `setPreferredStudyTime()` vuruyor.
        $this->addSql('ALTER TABLE student_profile DROP preferred_message_time');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile ADD preferred_message_time TIME DEFAULT NULL');

        // GERİ ALMA KAYIPLIDIR — kolon geri gelir ama İÇERİĞİ gelmez. Değer
        // `preferred_study_time`'dan yeniden türetilebilir, ama ESKİ eşlemeyle
        // (`temsilciSaat()`: 09:00/13:00/19:00/23:00), yeni `baslangicSaati()` ile değil.
        // Bu yüzden burada otomatik doldurulmuyor: sessizce yanlış saat üretmektense boş
        // bırakmak yeğdir.
        $eskiKume = "ENUM('secenek_a_fallback','secenek_b_bireysel') DEFAULT NULL";

        foreach (['normal', 'ara_sinav_oncesi', 'final_oncesi'] as $faz) {
            // Daraltmadan önce yeni kademeler eski kümeye indirgenir, yoksa MySQL o
            // satırları boş dizgiye çevirir (sessiz veri kaybı).
            $this->addSql("UPDATE student_profile SET observed_time_window_{$faz}_yontem = 'secenek_b_bireysel' WHERE observed_time_window_{$faz}_yontem = 'secenek_b_donem'");
            $this->addSql("UPDATE student_profile SET observed_time_window_{$faz}_yontem = 'secenek_a_fallback' WHERE observed_time_window_{$faz}_yontem = 'secenek_b_onceki'");
            $this->addSql("ALTER TABLE student_profile MODIFY observed_time_window_{$faz}_yontem {$eskiKume}");
        }
    }
}
