<?php
/**
 * =====================================================================
 *  Scheduler – Zamanı gelen görevleri bulur ve çalıştırır
 * ---------------------------------------------------------------------
 *  TEK CRON GİRDİSİ FİKRİ
 *  ---------------------------------------------------------------
 *  Klasik yöntemde her görev için sunucuya ayrı bir cron satırı
 *  yazılır:
 *
 *      0 3 * * *              php /var/www/proje/temizle.php
 *      0,15,30,45 * * * *     php /var/www/proje/senkron.php
 *
 *  Bunun üç sorunu vardır:
 *    - Zamanlama bilgisi KODUN DIŞINDA, sunucu ayarlarında durur
 *    - Sürüm kontrolüne girmez; hangi görevin ne zaman çalıştığı
 *      depoya bakarak anlaşılamaz
 *    - Yeni ortama taşırken elle kurulur, biri unutulur
 *
 *  Bu sistemde sunucuya TEK BİR satır yazılır:
 *
 *      * * * * * php /var/www/proje/bin/scheduler.php
 *
 *  Zamanlayıcı dakikada bir uyanır, veritabanındaki görevlere
 *  "senin zamanın geldi mi?" diye sorar ve gelenleri çalıştırır.
 *  Zamanlama artık uygulamanın parçasıdır.
 *
 *  ---------------------------------------------------------------
 *  ÇAKIŞMA (overlap) SORUNU
 *  Bir görev 3 dakika sürüyorsa ve "her dakika" çalışacaksa, 2.
 *  dakikada ikinci bir kopya başlar. İki kopya aynı tabloya yazarsa
 *  veri bozulur. Bu yüzden her görevin bir KİLİDİ vardır: çalışan
 *  bir görev bitmeden ikincisi başlatılmaz.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

use App\Tasks\Task;
use DateTimeImmutable;
use PDO;
use Throwable;

final class Scheduler
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Bu dakikada çalışması gereken tüm görevleri çalıştırır.
     *
     * @param  bool $verbose Ekrana günlük bassın mı?
     * @return array{checked:int,ran:int,skipped:int,failed:int}
     */
    public function runDue(?DateTimeImmutable $now = null, bool $verbose = true): array
    {
        $now ??= new DateTimeImmutable('now');

        $summary = ['checked' => 0, 'ran' => 0, 'skipped' => 0, 'failed' => 0];

        // Yalnızca ETKİN görevler. Pasif bir görev hiç değerlendirilmez.
        $tasks = $this->db->query(
            'SELECT * FROM scheduled_tasks WHERE is_active = 1 ORDER BY id ASC'
        )->fetchAll();

        foreach ($tasks as $task) {
            $summary['checked']++;

            /* BOZUK İFADE TÜM ZAMANLAYICIYI DURDURMAMALI.
             * Bir görevin cron ifadesi geçersizse onu atlayıp
             * diğerlerine devam ediyoruz; aksi halde tek bir yazım
             * hatası bütün zamanlanmış işleri durdururdu. */
            try {
                $cron = new CronExpression((string) $task['expression']);
            } catch (\InvalidArgumentException $e) {
                $this->log($verbose, sprintf('  ! #%d geçersiz ifade: %s', $task['id'], $e->getMessage()));
                $summary['failed']++;

                continue;
            }

            if (!$cron->isDue($now)) {
                continue;
            }

            if ($this->run($task, $verbose, $now)) {
                $summary['ran']++;
            } else {
                $summary['skipped']++;
            }
        }

        return $summary;
    }

    /**
     * Tek bir görevi çalıştırır.
     *
     * @param  array<string,mixed> $task
     * @return bool Çalıştıysa true, kilit yüzünden atlandıysa false
     */
    public function run(array $task, bool $verbose = true, ?DateTimeImmutable $now = null): bool
    {
        $now ??= new DateTimeImmutable('now');

        $id   = (int) $task['id'];
        $name = (string) $task['name'];

        /* --- 1) KİLİT AL ---------------------------------------------
         * ATOMİK UPDATE ile: "kilitli değilse kilitle". İki
         * zamanlayıcı aynı anda çalışsa bile yalnızca biri
         * rowCount() === 1 alır.
         *
         * Kilidin bir ÖMRÜ vardır: görev çökerse kilit sonsuza kadar
         * kalmasın diye, belirtilen süreden eski kilitler geçersiz
         * sayılır. */
        $timeout = max(60, (int) $task['lock_timeout']);

        $lock = $this->db->prepare(
            'UPDATE scheduled_tasks
                SET locked_at = NOW()
              WHERE id = :id
                AND (locked_at IS NULL OR locked_at < (NOW() - INTERVAL :timeout SECOND))'
        );
        $lock->execute([':id' => $id, ':timeout' => $timeout]);

        if ($lock->rowCount() === 0) {
            $this->log($verbose, sprintf('  ~ %s atlandı (hâlâ çalışıyor)', $name));

            return false;
        }

        $this->log($verbose, sprintf('  → %s', $name));

        /* --- 2) ÇALIŞTIR --------------------------------------------
         * Çıktıyı tamponluyoruz: görev echo ile bir şey yazarsa onu
         * yakalayıp geçmişe kaydediyoruz. Aksi halde çıktı terminale
         * karışır ve sonradan "ne oldu?" sorusu yanıtsız kalır. */
        $started = microtime(true);
        $status  = 'success';
        $output  = '';

        ob_start();

        try {
            $class = (string) $task['task_class'];

            /* Sınıfı doğrulamadan örneklemiyoruz: task_class
             * veritabanından gelir ve oraya satır ekleyebilen biri
             * rastgele bir sınıf adı yazabilir. */
            if (!class_exists($class) || !is_subclass_of($class, Task::class)) {
                throw new \RuntimeException('Bilinmeyen görev sınıfı: ' . $class);
            }

            /** @var Task $instance */
            $instance = new $class();

            $payload = json_decode((string) ($task['payload'] ?? '[]'), true);

            $instance->handle(is_array($payload) ? $payload : [], $this->db);

            $output = (string) ob_get_clean();
        } catch (Throwable $e) {
            /* Tampon MUTLAKA temizlenmeli; catch içinde ob_get_clean
             * çağırmayı unutmak, sonraki çıktının kaybolmasına yol
             * açan sinsi bir hatadır. */
            $output = (string) ob_get_clean();
            $status = 'failed';
            $output .= ($output === '' ? '' : "\n") . 'HATA: ' . $e->getMessage();

            $this->log($verbose, '    ✘ ' . $e->getMessage());
        }

        $duration = (int) round((microtime(true) - $started) * 1000);

        if ($status === 'success') {
            $this->log($verbose, sprintf('    ✔ tamamlandı (%d ms)', $duration));
        }

        /* --- 3) KİLİDİ BIRAK ve GEÇMİŞE YAZ ------------------------
         * Kilit HER DURUMDA bırakılmalıdır — hata olsa bile. Aksi
         * halde bir kez patlayan görev, kilit süresi dolana kadar
         * bir daha hiç çalışmaz. */
        $this->release($id, $status, $now);
        $this->record($id, $status, $duration, $output);

        return true;
    }

    /* =================================================================
     *  KAYIT
     * ============================================================== */

    private function release(int $id, string $status, DateTimeImmutable $now): void
    {
        $stmt = $this->db->prepare(
            'UPDATE scheduled_tasks
                SET locked_at    = NULL,
                    last_run_at  = :now,
                    last_status  = :status,
                    run_count    = run_count + 1,
                    fail_count   = fail_count + :failed
              WHERE id = :id'
        );

        $stmt->execute([
            ':now'    => $now->format('Y-m-d H:i:s'),
            ':status' => $status,
            ':failed' => $status === 'failed' ? 1 : 0,
            ':id'     => $id,
        ]);
    }

    /**
     * Çalışma geçmişine bir satır ekler.
     *
     * GEÇMİŞ OLMADAN ZAMANLAYICI KÖRDÜR: "dün gece yedek alındı mı?"
     * sorusunun yanıtı burada durur. Süreyi de kaydediyoruz; bir
     * görevin giderek yavaşladığını ancak böyle fark edersiniz.
     */
    private function record(int $id, string $status, int $durationMs, string $output): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO task_runs (task_id, status, duration_ms, output, ran_at)
             VALUES (:task, :status, :duration, :output, NOW())'
        );

        $stmt->execute([
            ':task'     => $id,
            ':status'   => $status,
            ':duration' => $durationMs,
            // Sütunu taşırmamak için kırpıyoruz; uzun çıktı hataya yol açmasın.
            ':output'   => mb_substr(trim($output), 0, 4000),
        ]);

        /* Geçmiş sonsuza kadar büyümemeli. Her çalıştırmada değil,
         * ara sıra buduyoruz: maliyeti 50'de bire indiriyor. */
        if (random_int(1, 50) === 1) {
            $this->db->exec('DELETE FROM task_runs WHERE ran_at < (NOW() - INTERVAL 30 DAY)');
        }
    }

    private function log(bool $verbose, string $message): void
    {
        if ($verbose) {
            echo $message . PHP_EOL;
        }
    }
}
