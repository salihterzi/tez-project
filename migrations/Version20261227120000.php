<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * `oturum_mesaji.yanit_tipi` — gelen mesajın türü (2026-12-27, kullanıcı kararı).
 *
 * NİYE VAR: `sent_message_log.replied_at` tek alanla iki ayrı soruya cevap veriyordu —
 * operasyonel "ulaşabiliyor muyuz" (içerikten bağımsız olması DOĞRU) ve araştırma "mesaja
 * cevap verdi mi" (içerik tam olarak önemli). İkincisi birincisinin üstüne binince ölçüm
 * bozuluyordu: çıkış denemesi ve bayat buton basışı "yanıt" olarak sayılıyor, yanıt oranı
 * şişiyordu. Bu kolon ikinci soruyu ayırır; `replied_at`'in davranışı DEĞİŞMEZ.
 *
 * NİYE `sent_message_log` DEĞİL `oturum_mesaji`: (1) bu tablo DOLU, öteki boş ve boş olma
 * sebebi hâlâ doğrulanmadı; (2) beş kanalı birden kapsıyor — Günlük Kontrol'e verilen cevabın
 * `sent_message_log`'da satırı yok; (3) ilişki 1:1 — satırın kendisi zaten yanıt, oysa
 * `markUnansweredRepliesIfAny()` tek gelen mesajla BİRDEN ÇOK tetikleyici satırını kapattığı
 * için tip oraya yazılsa aynı değer birkaç satıra birden düşerdi.
 *
 * DEĞERLER {@see \App\Enum\YanitTipi} ile birebir aynı sırada (proje kuralı: elle yazılan enum
 * dizgileri kaynağından sapıyor — üç sapma bulundu, biri veri kaybı riskiydi).
 *
 * NULL = SINIFLANDIRILMAMIŞ, bir kategori DEĞİL: `yon='giden'` satırlar ve bu migration'dan
 * önceki tüm satırlar null kalır; analizde `serbest_metin` ile birleştirilmemeli.
 */
final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'oturum_mesaji.yanit_tipi — gelen mesajın türü (geçerli seçenek / bayat buton / '
            .'bayat çıkış niyeti / çıkış ifadesi / doz rakamı / serbest metin).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE oturum_mesaji
                ADD yanit_tipi ENUM(
                    'gecerli_secenek','bayat_buton','bayat_cikis_niyeti',
                    'cikis_ifadesi','doz_rakami','serbest_metin'
                ) DEFAULT NULL
            SQL);
        $this->addSql('CREATE INDEX idx_oturum_mesaji_yanit_tipi ON oturum_mesaji (yanit_tipi, olusturulan_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_oturum_mesaji_yanit_tipi ON oturum_mesaji');
        $this->addSql('ALTER TABLE oturum_mesaji DROP yanit_tipi');
    }
}
