<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile.preferred_study_time — "Gece" seçeneği eklendi (2026-12-08, '
            .'kullanıcı kararı) ve 23:00\'a eşlendi (PreferredStudyTime::temsilciSaat()). '
            .'YALNIZCA ANKET (YBS formu Soru 6) seçeneğidir: M1 akışının saat sorusu WhatsApp\'ın '
            .'3 buton sınırı nedeniyle Sabah/Öğle/Akşam olarak KALIYOR. Aynı asimetri '
            .'"Değişken" için zaten vardı. Gece\'nin 2026-10-12\'de kaldırılma gerekçesi o '
            .'buton sınırıydı; ankette böyle bir sınır yok. "Gece" değeri enum listesinin '
            .'SONUNA eklendi — araya sokmak mevcut satırların dönüşümünü gereksizce '
            .'riske atardı. KABUL EDİLEN BEDEL: bu tercihi işaretleyen öğrenciye proaktif '
            .'mesaj gerçekten 23:00-23:15 arasında gider; onam formunda gece gönderimi '
            .'açıkça belirtilmelidir (bkz. TODO).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "ALTER TABLE student_profile CHANGE preferred_study_time preferred_study_time "
            ."ENUM('Sabah','Öğle','Akşam','Değişken','Gece') DEFAULT NULL"
        );
    }

    public function down(Schema $schema): void
    {
        // Geri alma, 'Gece' kullanan satır varsa onu kaybeder — bu yüzden önce temizlenir.
        // (Doctrine down() otomatik çalıştırılmıyor; bilinçli bir geri alma kararıdır.)
        $this->addSql("UPDATE student_profile SET preferred_study_time = NULL WHERE preferred_study_time = 'Gece'");
        $this->addSql(
            "ALTER TABLE student_profile CHANGE preferred_study_time preferred_study_time "
            ."ENUM('Sabah','Öğle','Akşam','Değişken') DEFAULT NULL"
        );
    }
}
