<?php

namespace App\Repository;

use App\Entity\TermPhase;
use App\Enum\Phase;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TermPhase>
 */
class TermPhaseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TermPhase::class);
    }

    /**
     * Verilen dönem ve tarih için tanımlı fazı döner (`$date`, `start_date`/`end_date`
     * aralığına dahilse). `term_phases` içinde eşleşen bir aralık yoksa `null` — çağıran
     * taraf bunu "Normal" gibi davranarak yorumlayabilir.
     */
    public function findActivePhase(int $termId, \DateTimeImmutable $date): ?Phase
    {
        $termPhase = $this->createQueryBuilder('t')
            ->andWhere('t.termId = :termId')
            ->andWhere('t.startDate <= :date')
            ->andWhere('t.endDate >= :date')
            ->setParameter('termId', $termId)
            ->setParameter('date', $date)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $termPhase?->getPhase();
    }

    /**
     * `$tarih`'i İÇEREN fazın başlangıç günü; faz yoksa `null` (2026-12-27).
     *
     * Faz sınırı yeniden denemesi için gerekli: "bu öğrenciye bu faz içinde zaten bir deneme
     * yapıldı mı" sorusu, fazın başlangıcından beri gönderim olup olmadığına bakarak
     * cevaplanıyor ({@see \App\Command\EvaluateDailyTriggersCommand}).
     */
    public function aktifFazBaslangici(int $termId, \DateTimeImmutable $tarih): ?\DateTimeImmutable
    {
        $deger = $this->getEntityManager()->getConnection()->executeQuery(
            'SELECT start_date FROM term_phases
             WHERE term_id = ? AND start_date <= ? AND end_date >= ?
             ORDER BY start_date DESC LIMIT 1',
            [$termId, $tarih->format('Y-m-d'), $tarih->format('Y-m-d')],
        )->fetchOne();

        return false === $deger || null === $deger ? null : new \DateTimeImmutable((string) $deger);
    }

    /**
     * `$tarih`'ten SONRA başlayan ilk sınav öncesi fazının başlangıç günü; yoksa `null`
     * (2026-12-27, `sessizlik-tasarimi-taslak.md` §1.5).
     *
     * İKİ İŞİ VAR: (1) yayın kapandıktan sonra hangi faz sınırında yeniden deneneceğini
     * belirler, (2) kapanış mesajının "sınav dönemi yaklaşırken tekrar yazarım" SÖZÜNÜ verip
     * veremeyeceğini belirler — sonraki sınav öncesi fazı yoksa o söz YALAN olur (ör. final
     * öncesinde susan öğrenci).
     *
     * Ara sınav/final ayrımı YAPILMAZ: iş kuralları ikisini ayırmıyor
     * ({@see \App\Enum\Phase::sinavOncesiMi()}).
     */
    public function sonrakiSinavOncesiBaslangici(\DateTimeImmutable $tarih): ?\DateTimeImmutable
    {
        $deger = $this->getEntityManager()->getConnection()->executeQuery(
            "SELECT MIN(start_date) FROM term_phases
             WHERE phase IN ('Ara_Sinav_Oncesi', 'Final_Oncesi') AND start_date > ?",
            [$tarih->format('Y-m-d')],
        )->fetchOne();

        return false === $deger || null === $deger ? null : new \DateTimeImmutable((string) $deger);
    }
}
