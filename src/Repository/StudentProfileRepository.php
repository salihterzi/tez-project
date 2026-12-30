<?php

namespace App\Repository;

use App\Entity\StudentProfile;
use App\Enum\Phase;
use App\Enum\StudentState;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StudentProfile>
 */
class StudentProfileRepository extends ServiceEntityRepository
{
    private const int TOPLU_ISLEM_PARCA_BOYUTU = 1000;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StudentProfile::class);
    }

    /**
     * `silence_until` dolu olan öğrencilerin susturma tarihi (tam susturma kontrolü için —
     * bkz. {@see \App\Service\DailyTriggerEvaluator}). Profili olmayan/`silence_until`u boş
     * olan öğrenciler dizide yer almaz (çağıran taraf "susturulmamış" varsaymalı).
     *
     * @return array<int, \DateTimeImmutable> student_id => silence_until
     */
    public function findSilenceUntilByStudent(): array
    {
        $rows = $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            'SELECT student_id, silence_until FROM student_profile WHERE silence_until IS NOT NULL',
        );

        return array_map(static fn (string $v): \DateTimeImmutable => new \DateTimeImmutable($v), $rows);
    }

    /**
     * `last_barrier_type` dolu VE öğrenci henüz `current_state=AKTİF`'e dönmemiş öğrenci
     * id'leri — yani M1'in TEKRAR SORULMAMASI gereken öğrenciler.
     *
     * 2026-10-18 (kullanıcı kararı): eskiden sabit bir hafta sayısına (bkz. artık kaldırılmış
     * {@see \App\Service\EngagementFlowService}::BARRIER_GECERLILIK_HAFTASI) bağlıydı — keyfi bir
     * sayı seçmek yerine, zaten her gün yeniden hesaplanan `current_state` FSM'ine ({@see
     * \App\Command\EvaluateDailyTriggersCommand::belirleDurum()}) bağlandı: öğrenci GERÇEKTEN
     * iyileşip (current_state=AKTİF) tekrar düşüşe girerse bu YENİ bir vaka sayılır, M1 o zaman
     * tekrar sorulabilir. `BarrierType::Zaman` + "Ara vermek istiyorum" seçimi zaten DAHA GÜÇLÜ
     * bir mekanizmayla (`silence_until`, bkz. {@see EngagementFlowService::zamanDonusSuresiYanitiIsle()})
     * ayrıca korunuyor — `DailyTriggerEvaluator` o süre boyunca tetikleyiciyi hiç hesaplamadığı
     * için bu sorgu o öğrenciler için zaten devreye girmiyor.
     *
     * @return int[]
     */
    public function findStudentIdsWithValidBarrierType(): array
    {
        return array_map(intval(...), $this->getEntityManager()->getConnection()->executeQuery(
            "SELECT student_id FROM student_profile WHERE last_barrier_type IS NOT NULL AND current_state != 'AKTİF'",
        )->fetchFirstColumn());
    }

    /**
     * Şu an M1 senaryosunun bir adımında bekleyen (pending_flow_step dolu) öğrenci id'leri —
     * bunlara M1 tekrar gönderilmez (yanıt bekleniyor).
     *
     * @return int[]
     */
    /**
     * Öğrenci başına, son DİNLEYEN gelen mesajın tarihi — küresel sessizlik kuralının girdisi
     * (2026-12-27, `sessizlik-tasarimi-taslak.md` §1.2-1.3).
     *
     * "Dinleyen" = `oturum_mesaji.yanit_tipi` bu üç değerden biri: `gecerli_secenek`,
     * `serbest_metin`, `doz_rakami`. Bayat basışlar (`bayat_buton`, `bayat_cikis_niyeti`) ve
     * çıkış ifadesi BİLEREK dışarıda: ilki açık soruya cevap değil, diğer ikisi katılım değil
     * DURDURMA SİNYALİ — sayacı sıfırlamaları, çıkmaya çalışan öğrencinin yayını açık tutması
     * demek olurdu (bu arıza 2026-12-27'de izlendi).
     *
     * `yanit_tipi IS NULL` satırlar da dışarıda: migration'dan önceki satırlar sınıflandırılmamış,
     * "serbest metin" DEĞİL. Dönem başlamadan önceki tarihî satırların sayacı etkilememesi doğru
     * davranış.
     *
     * NİYE `sent_message_log` DEĞİL: orası yalnızca tetikleyicileri tutuyor ve
     * `replied_at` içerikten bağımsız işaretleniyor — "ulaşabiliyor muyuz" sorusunun cevabı,
     * "dinleyen var mı" sorusunun değil.
     *
     * @param int[] $ogrenciNolar
     *
     * @return array<int, string> ogrenci_no => 'Y-m-d H:i:s'
     */
    public function findSonDinleyenMesajByStudent(array $ogrenciNolar): array
    {
        if ([] === $ogrenciNolar) {
            return [];
        }

        $satirlar = $this->getEntityManager()->getConnection()->executeQuery(
            "SELECT ogrenci_no, MAX(olusturulan_at) AS son
             FROM oturum_mesaji
             WHERE yon = 'gelen'
               AND yanit_tipi IN ('gecerli_secenek', 'serbest_metin', 'doz_rakami')
               AND ogrenci_no IN (?)
             GROUP BY ogrenci_no",
            [$ogrenciNolar],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        )->fetchAllAssociative();

        $sonuc = [];
        foreach ($satirlar as $satir) {
            $sonuc[(int) $satir['ogrenci_no']] = (string) $satir['son'];
        }

        return $sonuc;
    }

    /**
     * Öğrenci başına İLK proaktif temasın tarihi — küresel sessizlik sayacının taban çizgisi
     * (2026-12-27).
     *
     * NİYE T0 DEĞİL: tanıtım mesajı, anket beyanı yoksa HİÇ GÖNDERİLMİYOR
     * ({@see \App\Command\SendTanitimCommand} beyan yokken `Command::FAILURE` döner) — oysa o
     * öğrenciye Günlük Kontrol gidiyor. T0 taban alınsaydı o öğrencinin tabanı hiç oluşmaz ve
     * yayın asla kapanmazdı. İlk `yon='giden'` satır herkesi kapsar: hiç yazmamış öğrencide
     * reaktif mesaj olamayacağı için o satır zaten ilk proaktif temastır.
     *
     * @param int[] $ogrenciNolar
     *
     * @return array<int, string> ogrenci_no => 'Y-m-d H:i:s'
     */
    public function findIlkGidenMesajByStudent(array $ogrenciNolar): array
    {
        if ([] === $ogrenciNolar) {
            return [];
        }

        $satirlar = $this->getEntityManager()->getConnection()->executeQuery(
            "SELECT ogrenci_no, MIN(olusturulan_at) AS ilk
             FROM oturum_mesaji
             WHERE yon = 'giden' AND ogrenci_no IN (?)
             GROUP BY ogrenci_no",
            [$ogrenciNolar],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        )->fetchAllAssociative();

        $sonuc = [];
        foreach ($satirlar as $satir) {
            $sonuc[(int) $satir['ogrenci_no']] = (string) $satir['ilk'];
        }

        return $sonuc;
    }

    public function findStudentIdsWithPendingFlow(): array
    {
        return array_map(intval(...), $this->getEntityManager()->getConnection()
            ->executeQuery('SELECT student_id FROM student_profile WHERE pending_flow_step IS NOT NULL')
            ->fetchFirstColumn());
    }

    /**
     * Verilen öğrenci id'leri için `enrollment_motivation` ve `social_comparison_optin` değerleri —
     * T4'ün norm uygunluk kontrolü için (bkz. {@see \App\Service\TriggerMessageSelector}).
     * Profili olmayan/alan boş olan öğrenciler dizide yer almaz (çağıran taraf `null` varsaymalı).
     *
     * @param int[] $ogrenciNolar
     *
     * @return array<int, array{enrollmentMotivation: ?string, socialComparisonOptin: ?string}>
     */
    public function findEnrollmentMotivationAndSocialOptInFor(array $ogrenciNolar): array
    {
        if ([] === $ogrenciNolar) {
            return [];
        }

        $connection = $this->getEntityManager()->getConnection();
        $sonuc = [];

        foreach (array_chunk($ogrenciNolar, self::TOPLU_ISLEM_PARCA_BOYUTU) as $parca) {
            $yerTutucular = implode(', ', array_fill(0, count($parca), '?'));
            $rows = $connection->fetchAllAssociative(
                "SELECT student_id, enrollment_motivation, social_comparison_optin FROM student_profile WHERE student_id IN ({$yerTutucular})",
                $parca,
            );

            foreach ($rows as $row) {
                $sonuc[(int) $row['student_id']] = [
                    'enrollmentMotivation' => $row['enrollment_motivation'],
                    'socialComparisonOptin' => $row['social_comparison_optin'],
                ];
            }
        }

        return $sonuc;
    }

    /**
     * Verilen öğrenci id'leri için `messages_sent_this_week` ve `last_message_sent_at` —
     * haftalık sıklık üst sınırı kontrolü için (bkz. {@see \App\Service\MessageFrequencyPolicy}).
     *
     * 2026-10-20 (kullanıcı kararı, gerçek bir bug'dan bulundu): `messages_sent_this_week`'in
     * ISO-hafta sıfırlanması SADECE {@see \App\Entity\StudentProfile::recordMessageSent()}
     * (YAZMA anında) uygulanıyordu — bu metot (OKUMA) ham sütunu olduğu gibi döndürüyordu,
     * "bu değer hâlâ BU haftaya mı ait" diye hiç kontrol etmiyordu. Sonuç: bir öğrenci haftanın
     * son günü (örn. Pazar) 1 mesaj alırsa, `last_message_sent_at` yeni haftaya (Pazartesi)
     * geçtikten SONRA bile `messages_sent_this_week=1` okunmaya devam ediyordu — ve bu değeri
     * sıfırlayacak tek yer (`recordMessageSent()`) ZATEN bu kontrolün GEÇMESİNİ gerektirdiği
     * için öğrenci KALICI olarak "haftalık sıklık sınırında" kilitleniyordu (gerçek veriyle
     * doğrulandı — bkz. proje notları). Artık `lastMessageSentAt` de döndürülüyor, çağıran taraf
     * ({@see \App\Command\EvaluateDailyTriggersCommand}) `recordMessageSent()`'in KULLANDIĞI
     * AYNI `'o-W'` karşılaştırmasını OKUMA anında da uyguluyor.
     *
     * `weekly_hours_available` artık burada DÖNDÜRÜLMÜYOR — tetikleyici sıklığı 2026-10-19'dan
     * beri bu alandan bağımsız, sabit haftada-1 (bkz. {@see \App\Service\MessageFrequencyPolicy}
     * docblock'u); o alan artık GunlukKontrol kanalının günlerini belirliyor, oradan okunuyor.
     *
     * Profili olmayan öğrenciler dizide yer almaz (çağıran taraf messagesSentThisWeek=0
     * varsaymalı).
     *
     * @param int[] $ogrenciNolar
     *
     * @return array<int, array{messagesSentThisWeek: int, lastMessageSentAt: ?string}>
     */
    public function findFrequencyInfoFor(array $ogrenciNolar): array
    {
        if ([] === $ogrenciNolar) {
            return [];
        }

        $connection = $this->getEntityManager()->getConnection();
        $sonuc = [];

        foreach (array_chunk($ogrenciNolar, self::TOPLU_ISLEM_PARCA_BOYUTU) as $parca) {
            $yerTutucular = implode(', ', array_fill(0, count($parca), '?'));
            $rows = $connection->fetchAllAssociative(
                "SELECT student_id, messages_sent_this_week, last_message_sent_at FROM student_profile WHERE student_id IN ({$yerTutucular})",
                $parca,
            );

            foreach ($rows as $row) {
                $sonuc[(int) $row['student_id']] = [
                    'messagesSentThisWeek' => (int) $row['messages_sent_this_week'],
                    'lastMessageSentAt' => $row['last_message_sent_at'],
                ];
            }
        }

        return $sonuc;
    }

    /** {@see self::findMessageTimeInfoFor()}'un `$faz`'a göre okuyacağı gözlem saati/yöntem kolonları. */
    /**
     * Faz → gözlem saati kolonu. 2026-12-30'da `*_yontem` kolonları bu haritadan ÇIKARILDI:
     * {@see self::findMessageTimeInfoFor()} artık yöntemi okumuyor (bkz. o metodun
     * docblock'u). Kolonlar hâlâ var ve Python yazıyor — yalnızca bu toplu sorgu okumuyor.
     */
    private const array FAZ_GOZLEM_KOLONLARI = [
        'Normal' => 'observed_time_window_normal',
        'Ara_Sinav_Oncesi' => 'observed_time_window_ara_sinav_oncesi',
        'Final_Oncesi' => 'observed_time_window_final_oncesi',
    ];

    /**
     * Verilen öğrenci id'leri için `preferred_study_time` ve `$faz`'a karşılık gelen gözlem
     * saati — {@see \App\Service\MessageTimePriorityResolver}'ı tam `StudentProfile`
     * entity'si hydrate etmeden toplu çağırabilmek için (bkz. diğer `find*For()` metotları
     * ile aynı desen). `Phase::SinavGunu` için gözlem kolonu yoktur, bu fazla çağrılırsa
     * `\InvalidArgumentException` fırlatılır.
     *
     * 2026-12-30: `preferred_message_time` kolonu SİLİNDİ (tek yetkili kaynak
     * `preferred_study_time`), `preference_set_at` artık karara girmiyor (14 günlük deneme
     * penceresi kaldırıldı) ve `*_yontem` de okunmuyor — gözlenen değer yalnızca beyan
     * yokken kullanıldığı için hangi kademeden geldiğinin kararla ilgisi kalmadı
     * (bkz. resolver docblock'u). Sorgu üç kolondan iki kolona indi.
     *
     * @param int[] $ogrenciNolar
     *
     * @return array<int, array{preferredStudyTime: ?string, observedTime: ?string}>
     */
    public function findMessageTimeInfoFor(array $ogrenciNolar, Phase $faz): array
    {
        if ([] === $ogrenciNolar) {
            return [];
        }

        if (!isset(self::FAZ_GOZLEM_KOLONLARI[$faz->value])) {
            throw new \InvalidArgumentException(sprintf('%s fazı için gözlem saati kolonu yok.', $faz->value));
        }

        $saatKolonu = self::FAZ_GOZLEM_KOLONLARI[$faz->value];

        $connection = $this->getEntityManager()->getConnection();
        $sonuc = [];

        foreach (array_chunk($ogrenciNolar, self::TOPLU_ISLEM_PARCA_BOYUTU) as $parca) {
            $yerTutucular = implode(', ', array_fill(0, count($parca), '?'));
            $rows = $connection->fetchAllAssociative(
                "SELECT student_id, preferred_study_time, {$saatKolonu} AS observed_time FROM student_profile WHERE student_id IN ({$yerTutucular})",
                $parca,
            );

            foreach ($rows as $row) {
                $sonuc[(int) $row['student_id']] = [
                    'preferredStudyTime' => $row['preferred_study_time'],
                    'observedTime' => $row['observed_time'],
                ];
            }
        }

        return $sonuc;
    }

    /**
     * Verilen öğrenci numaraları için `student_profile` satırı yoksa varsayılan
     * (current_state=YENİ, messages_sent_this_week=0) bir satır oluşturur — zaten var olanlar
     * `INSERT IGNORE` ile sessizce atlanır. Günlük tetikleyici job'ı current_state'i
     * güncelleyebilmek için her öğrencinin bir profili olmasını gerektirir.
     *
     * @param int[] $ogrenciNolar
     */
    public function ensureProfilesExist(array $ogrenciNolar): void
    {
        $connection = $this->getEntityManager()->getConnection();
        $simdi = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        foreach (array_chunk($ogrenciNolar, self::TOPLU_ISLEM_PARCA_BOYUTU) as $parca) {
            $degerler = implode(', ', array_fill(0, count($parca), '(?, ?, 0, ?)'));
            $parametreler = [];
            foreach ($parca as $ogrenciNo) {
                $parametreler[] = $ogrenciNo;
                $parametreler[] = StudentState::Yeni->value;
                $parametreler[] = $simdi;
            }

            $connection->executeStatement(
                "INSERT IGNORE INTO student_profile (student_id, current_state, messages_sent_this_week, updated_at) VALUES {$degerler}",
                $parametreler,
            );
        }
    }

    /**
     * Verilen öğrenci id'lerinin `current_state`ini tek bir toplu UPDATE ile ayarlar
     * (id listesi büyükse parçalara bölünür).
     *
     * @param int[] $ogrenciNolar
     */
    public function bulkSetCurrentState(array $ogrenciNolar, StudentState $state, \DateTimeImmutable $simdi): void
    {
        if ([] === $ogrenciNolar) {
            return;
        }

        $connection = $this->getEntityManager()->getConnection();

        foreach (array_chunk($ogrenciNolar, self::TOPLU_ISLEM_PARCA_BOYUTU) as $parca) {
            $yerTutucular = implode(', ', array_fill(0, count($parca), '?'));

            $connection->executeStatement(
                "UPDATE student_profile SET current_state = ?, updated_at = ? WHERE student_id IN ({$yerTutucular})",
                [$state->value, $simdi->format('Y-m-d H:i:s'), ...$parca],
            );
        }
    }
}
