<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261126100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'student_profile.mesaj_cikisi_at — öğrencinin açıkça "mesaj göndermeyin" dediği '
            .'an (2026-11-26, kullanıcı kararı). Bayrak ve tarih TEK kolonda (dolu = çıkış '
            .'istendi); ayrı bir boolean eklenmedi çünkü bu projede elle tutulan ikili alanlar '
            .'birbirinden sapıyor. silence_until\'DEN ayrı: o alan "ne zamana kadar" tutuyor, '
            .'üç çıkış noktasının hepsinde yazılıyor ve süresizliği "şimdi + 36500 gün" diye '
            .'uydurma bir tarihle kodluyor — "kim kalıcı çıktı" sorusu ancak eşikle '
            .'cevaplanabiliyordu. Bu alan talebin ANI\'nı tutuyor, eşiksiz sorgulanabiliyor '
            .'(kullanıcı isteği) ve MUTLAK SESSİZLİĞİN tek kapısı: dolu olduğu an öğrenciye '
            .'hiçbir mesaj gönderilmez (akış tamamlandı bilgilendirmesi, seçenek hatırlatması '
            .'ve günlük sınır duyurusu dahil) ve kuyrukta zamanı gelmiş proaktif satırlar da '
            .'atlanır. Tek istisna "Merhaba" ile yeniden etkinleştirme. Akış İÇİNDEKİ '
            .'"Mesaj göndermeyin" butonları (Zaman dönüş süresi sorusu, 72 saat hatırlatması) '
            .'bu alanı YAZMAZ — orada öğrenci "ne zaman dönelim?" sorusuna cevap veriyor. '
            .'ÇEKİLME DEĞİL: öğrenci veri setinde kalır.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile ADD mesaj_cikisi_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE student_profile DROP mesaj_cikisi_at');
    }
}
