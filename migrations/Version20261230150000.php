<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `oturum_mesaji.yanit_tipi` kümesine `dilim_adi` eklenir (2026-12-30, İP-H).
 *
 * NİÇİN: öğrenci artık tek başına bir zaman dilimi adı yazarak gönderim saatini
 * ayarlayabiliyor. `doz_rakami` değerinin varlık sebebiyle BİREBİR aynı gerekçe geçerli —
 * kolon mesajın NE OLDUĞUNU kaydediyor, kabul edilip edilmediğini değil: REDDEDİLEN deneme
 * (oturum hakkı tükenmişse ya da açık akış varken yazıldıysa) başka hiçbir yerde kayıtlı
 * olmaz, ve "kaç öğrenci zamanını kendi ayarlamaya çalıştı" sorusu yalnızca buradan
 * yanıtlanır.
 *
 * MEVCUT DEĞERLER YENİDEN TANIMLANMADI, küme genişletildi — eski satırlar olduğu gibi
 * geçerli kalır. Yeni değer SONA eklendi.
 *
 * BU MIGRATION OLMADAN SESSİZ DEĞİL, GÜRÜLTÜLÜ BOZULUYOR: strict mode'da "Data truncated for
 * column 'yanit_tipi'" ile 500 veriyor (testle bulundu). Enum değeri değiştiren her kararda
 * şema tarafının da güncellenmesi gerektiğinin bu projedeki dördüncü örneği.
 */
final class Version20261230150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'oturum_mesaji.yanit_tipi kümesine dilim_adi eklenir — öğrencinin tek başına yazdığı '
            .'zaman dilimi adı (doz_rakami ile aynı ölçüm gerekçesi).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE oturum_mesaji
                MODIFY yanit_tipi ENUM(
                    'gecerli_secenek','bayat_buton','bayat_cikis_niyeti',
                    'cikis_ifadesi','doz_rakami','serbest_metin','dilim_adi'
                ) DEFAULT NULL
            SQL);
    }

    public function down(Schema $schema): void
    {
        // Daraltmadan ÖNCE yeni değer eski kümeye indirgenir, yoksa MySQL o satırları boş
        // dizgiye çevirir (sessiz veri kaybı). `serbest_metin` doğru indirgeme: dilim adı
        // yazmak, `dilim_adi` değeri var olmadan önce zaten serbest metin sayılıyordu.
        $this->addSql("UPDATE oturum_mesaji SET yanit_tipi = 'serbest_metin' WHERE yanit_tipi = 'dilim_adi'");
        $this->addSql(<<<'SQL'
            ALTER TABLE oturum_mesaji
                MODIFY yanit_tipi ENUM(
                    'gecerli_secenek','bayat_buton','bayat_cikis_niyeti',
                    'cikis_ifadesi','doz_rakami','serbest_metin'
                ) DEFAULT NULL
            SQL);
    }
}
