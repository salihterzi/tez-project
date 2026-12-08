<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261126170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile.cikis_onayi_bekleniyor_at — çıkış talebi artık İKİ ADIMLI '
            .'(2026-11-26, kullanıcı kararı). Öğrenci "mesaj göndermeyi durdur" yazar, sistem '
            .'"emin misiniz?" sorar (tepkisel, gerçek interaktif butonlarla — Meta şablonu '
            .'gerekmez) ve ancak onaylanırsa çıkış uygulanır. Bu alan dolu olduğu sürece çıkış '
            .'HENÜZ uygulanmamıştır: mutlak sessizlik devrede değildir ve /isletim\'in '
            .'"mesaj_cikisi_at IS NOT NULL" sorgusu bu öğrenciyi getirmez. Gerekçe: çıkışın '
            .'sonucu ağır (mutlak sessizlik; tanıtım bağlamında geri dönüşsüz) ve tek adımlı '
            .'hâlinde yanlışlıkla yazılan bir mesaj öğrenciyi dönem boyunca dışarıda '
            .'bırakabiliyordu. KASITLI olarak pending_flow_step KULLANILMADI: o kolon '
            .'findStudentIdsWithPendingFlow() üzerinden gece kararından dışlanmaya yol açıyor, '
            .'onay sorusunu yanıtsız bırakan öğrenci T1-T4/M1 alamazdı.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile ADD cikis_onayi_bekleniyor_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile DROP cikis_onayi_bekleniyor_at');
    }
}
