<?php
/**
 * =====================================================================
 *  ScheduleRepository – Görev tanımları ve çalışma geçmişi
 * ---------------------------------------------------------------------
 *  Scheduler görevleri ÇALIŞTIRIR; bu sınıf onları YÖNETİR ve GÖSTERİR.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ScheduleRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /* =================================================================
     *  GÖREVLER
     * ============================================================== */

    public function countTasks(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM scheduled_tasks')->fetchColumn();
    }

    /**
     * LIMIT/OFFSET tamsayı olarak gömülür; bkz. UserRepository::page().
     *
     * @return array<int,array<string,mixed>>
     */
    public function pageTasks(int $offset, int $limit): array
    {
        $sql = 'SELECT * FROM scheduled_tasks
                 ORDER BY id ASC
                 LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;

        return $this->db->query($sql)->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function findTask(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM scheduled_tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Görevi etkinleştirir / devre dışı bırakır.
     *
     * SİLMEK YERİNE PASİFLEŞTİRMEK: Bir görevi geçici olarak
     * durdurmak isteyen kişi, onu silerse ayarlarını ve geçmişini de
     * kaybeder. Pasif görev hiç değerlendirilmez ama tanımı durur.
     */
    public function toggle(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE scheduled_tasks SET is_active = 1 - is_active WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Cron ifadesini günceller.
     *
     * DOĞRULAMA DENETLEYİCİDE YAPILIR (CronExpression::isValid).
     * Geçersiz bir ifadeyi kaydetmek, sessizce hiç çalışmayan bir
     * görev üretir ve sebebi aylarca fark edilmez.
     */
    public function updateExpression(int $id, string $expression): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE scheduled_tasks SET expression = :expression WHERE id = :id'
        );
        $stmt->execute([':expression' => $expression, ':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /* =================================================================
     *  ÇALIŞMA GEÇMİŞİ
     * ============================================================== */

    public function countRuns(?int $taskId = null): int
    {
        if ($taskId === null) {
            return (int) $this->db->query('SELECT COUNT(*) FROM task_runs')->fetchColumn();
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM task_runs WHERE task_id = :id');
        $stmt->execute([':id' => $taskId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Çalışma geçmişi, en yeniden eskiye.
     *
     * LEFT JOIN: Görev silinmiş olsa bile geçmiş satırı listede
     * kalsın; "ne olduğunu" görmek için kaydın kendisi yeter.
     *
     * @return array<int,array<string,mixed>>
     */
    public function pageRuns(int $offset, int $limit, ?int $taskId = null): array
    {
        $where  = '';
        $params = [];

        if ($taskId !== null) {
            $where            = ' WHERE r.task_id = :id';
            $params[':id']    = $taskId;
        }

        $sql = 'SELECT r.id, r.task_id, r.status, r.duration_ms, r.output, r.ran_at,
                       t.name, t.expression
                  FROM task_runs r
                  LEFT JOIN scheduled_tasks t ON t.id = r.task_id'
             . $where
             . ' ORDER BY r.id DESC
                 LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /* =================================================================
     *  ÖZET
     * ============================================================== */

    /**
     * Panel kartları için sayılar.
     *
     * "Son 24 saatte başarısız" en önemli sayıdır: toplam hata
     * sayısı geçmişte kalmış sorunları da kapsar ve yanıltıcıdır.
     *
     * @return array{total:int,active:int,failed24h:int,runs24h:int}
     */
    public function stats(): array
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS toplam,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS etkin
               FROM scheduled_tasks'
        )->fetch();

        $runs = $this->db->query(
            'SELECT COUNT(*) AS adet,
                    SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) AS hatali
               FROM task_runs
              WHERE ran_at >= (NOW() - INTERVAL 1 DAY)'
        )->fetch();

        return [
            // SUM() tablo boşken NULL döner; (int) bunu 0 yapar.
            'total'     => (int) ($row['toplam'] ?? 0),
            'active'    => (int) ($row['etkin'] ?? 0),
            'runs24h'   => (int) ($runs['adet'] ?? 0),
            'failed24h' => (int) ($runs['hatali'] ?? 0),
        ];
    }
}
