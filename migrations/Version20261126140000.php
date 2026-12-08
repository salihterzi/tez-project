<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261126140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile: mesaj_cikisi_kaynagi + tanitim_yaniti_bekleniyor_at '
            .'(2026-11-26, kullanıcı kararı). "Mesaj göndermeyin" talebi artık BAĞLAMIYLA '
            .'kaydediliyor, çünkü aynı ifade iki farklı anlam taşıyor: tanıtım (T0) mesajına '
            .'verilen yanıtta öğrenci sistemi hiç görmeden ilk temasta istemediğini söylüyor ve '
            .'bu çıkış GERİ DÖNÜŞSÜZ ("Merhaba" dalı reddeder, kod başka bir geri alma yolu da '
            .'sunmaz); dönem ortasında kendiliğinden yazılan talepte ise geri dönüş mümkün. '
            .'tanitim_yaniti_bekleniyor_at, app:send-tanitim tarafından yazılıp öğrencinin ilk '
            .'mesajında temizlenen bağlam işaretçisidir. KASITLI olarak pending_flow_step '
            .'KULLANILMADI: o kolon findStudentIdsWithPendingFlow() üzerinden '
            .'EvaluateDailyTriggersCommand\'e besleniyor ve dolu olan öğrenciyi gece kararından '
            .'tamamen dışlıyor — T0 butonlarına hiç basmayan öğrencilerde adım askıda kalır ve '
            .'dönem boyunca T1-T4/M1 hiç gönderilmezdi.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "ALTER TABLE student_profile "
            ."ADD mesaj_cikisi_kaynagi ENUM('tanitim','serbest') DEFAULT NULL, "
            ."ADD tanitim_yaniti_bekleniyor_at DATETIME DEFAULT NULL"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile DROP mesaj_cikisi_kaynagi, DROP tanitim_yaniti_bekleniyor_at');
    }
}
