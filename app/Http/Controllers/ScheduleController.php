<?php
/**
 * =====================================================================
 *  ScheduleController – Görev yönetim ekranı
 * ---------------------------------------------------------------------
 *  Üç şey yapar:
 *      1. Görevleri ve sıradaki çalışma zamanlarını listeler
 *      2. Cron ifadesini değiştirmeye / görevi durdurmaya izin verir
 *      3. Çalışma geçmişini ve çıktıları gösterir
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\CronExpression;
use App\Core\Flash;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Scheduler;
use App\Http\Controller;
use App\Repositories\ScheduleRepository;

final class ScheduleController extends Controller
{
    /* =================================================================
     *  GÖREV LİSTESİ
     * ============================================================== */

    public function index(Request $request): void
    {
        $repository = new ScheduleRepository($this->db);

        $total     = $repository->countTasks();
        $paginator = new Paginator($total, Paginator::pageFromRequest($request), 10);
        $tasks     = $repository->pageTasks($paginator->offset(), $paginator->perPage());

        /* Sıradaki çalışma zamanını GÖRÜNÜMDE değil BURADA
         * hesaplıyoruz: nextRun() dakika dakika ileri sarar ve
         * görünüm içinde çağırmak, katman ayrımını bozmanın yanında
         * hesabın kaç kez yapıldığını da gizler. */
        foreach ($tasks as &$task) {
            $task['next_run'] = null;
            $task['human']    = (string) $task['expression'];
            $task['valid']    = CronExpression::isValid((string) $task['expression']);

            if ($task['valid']) {
                $cron = new CronExpression((string) $task['expression']);

                $task['human']    = $cron->describe();
                $task['next_run'] = $cron->nextRun()?->format('Y-m-d H:i:s');
            }
        }

        unset($task); // Referansı bırak; sonraki döngülerde sızmasın.

        $this->view('schedule/index', [
            'title'     => 'Zamanlanmış Görevler',
            'subtitle'  => 'Tek cron girdisiyle yönetilen görevler',
            'stats'     => $repository->stats(),
            'tasks'     => $tasks,
            'paginator' => $paginator,
            'scripts'   => ['schedule.js'],
        ]);
    }

    /* =================================================================
     *  ÇALIŞMA GEÇMİŞİ
     * ============================================================== */

    public function history(Request $request): void
    {
        $repository = new ScheduleRepository($this->db);

        /* Belirli bir göreve göre süzme. 0 = süzme yok.
         * (int) dönüşümü "abc" için 0 verir; bu da "tümü" demektir
         * ve güvenli bir varsayılandır. */
        $taskId = (int) $request->input('task');
        $filter = $taskId > 0 ? $taskId : null;

        $total     = $repository->countRuns($filter);
        $paginator = new Paginator($total, Paginator::pageFromRequest($request), 15);
        $runs      = $repository->pageRuns($paginator->offset(), $paginator->perPage(), $filter);

        $this->view('schedule/history', [
            'title'     => 'Çalışma Geçmişi',
            'subtitle'  => 'Ne zaman çalıştı, ne kadar sürdü, ne yazdı?',
            'runs'      => $runs,
            'paginator' => $paginator,
            'taskId'    => $taskId,
            'scripts'   => ['schedule.js'],
        ]);
    }

    /* =================================================================
     *  İŞLEMLER
     * ============================================================== */

    /** Görevi etkinleştirir / durdurur. */
    public function toggle(Request $request): void
    {
        $id = (int) $request->input('id');

        if ((new ScheduleRepository($this->db))->toggle($id)) {
            Flash::success('Görev durumu değiştirildi.');
        } else {
            Flash::error('Görev bulunamadı.');
        }

        Response::redirect(url('schedule'));
    }

    /**
     * Cron ifadesini günceller.
     *
     * DOĞRULAMA KAYDETMEDEN ÖNCE YAPILIR. Geçersiz bir ifade
     * kaydedilirse görev sessizce hiç çalışmaz ve sebebi aylarca
     * fark edilmez — bu yüzden kapıda durduruyoruz.
     */
    public function update(Request $request): void
    {
        $id         = (int) $request->input('id');
        $expression = trim($request->input('expression'));

        if (!CronExpression::isValid($expression)) {
            Flash::error('Geçersiz cron ifadesi: ' . $expression . ' — örnek: 0 3 * * *');
            Response::redirect(url('schedule'));
        }

        if ((new ScheduleRepository($this->db))->updateExpression($id, $expression)) {
            $cron = new CronExpression($expression);

            $this->activity()->log(
                Auth::id(),
                'task_updated',
                sprintf('Görev #%d zamanlaması değiştirildi: %s', $id, $expression),
                $request->ip()
            );

            Flash::success('Zamanlama güncellendi: ' . $cron->describe());
        } else {
            Flash::error('Görev bulunamadı.');
        }

        Response::redirect(url('schedule'));
    }

    /**
     * Görevi zamanına bakmadan ŞİMDİ çalıştırır.
     *
     * Kilit yine de kontrol edilir: görev zaten çalışıyorsa ikinci
     * kopyayı başlatmak veri bozabilir.
     *
     * DİKKAT: Bu, web isteğinin içinde çalışır ve uzun süren bir
     * görev isteği zaman aşımına uğratabilir. Gerçek projede bu
     * düğme görevi bir KUYRUĞA atmalıdır; burada akışı doğrudan
     * görebilmek için senkron bıraktık.
     */
    public function runNow(Request $request): void
    {
        $id   = (int) $request->input('id');
        $task = (new ScheduleRepository($this->db))->findTask($id);

        if ($task === null) {
            Flash::error('Görev bulunamadı.');
            Response::redirect(url('schedule'));
        }

        // verbose = false: çıktı ekrana değil, geçmişe yazılsın.
        $ran = (new Scheduler($this->db))->run($task, false);

        $this->activity()->log(
            Auth::id(),
            'task_ran',
            sprintf('Görev elle çalıştırıldı: %s', $task['name']),
            $request->ip()
        );

        if ($ran) {
            Flash::success(sprintf('"%s" çalıştırıldı. Sonucu geçmişte görebilirsiniz.', $task['name']));
        } else {
            Flash::warning('Görev şu anda zaten çalışıyor; ikinci kopya başlatılmadı.');
        }

        Response::redirect(url('schedule/history', ['task' => $id]));
    }
}
