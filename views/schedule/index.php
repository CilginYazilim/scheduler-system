<?php
/**
 * =====================================================================
 *  GÖRÜNÜM: Zamanlanmış görevler
 * ---------------------------------------------------------------------
 *  @var array{total:int,active:int,failed24h:int,runs24h:int} $stats
 *  @var array<int,array<string,mixed>>                        $tasks
 *  @var App\Core\Paginator                                    $paginator
 * =====================================================================
 */

use App\Core\View;
?>

<!-- ==============================================================
     1) ÖZET
============================================================== -->
<div class="cy-stats mb-3">
    <div class="cy-stat">
        <span class="cy-stat__icon cy-stat__icon--brand"><?= icon('calendar') ?></span>
        <span>
            <span class="cy-stat__label">Görev</span>
            <span class="cy-stat__value"><?= (int) $stats['total'] ?></span>
            <span class="cy-stat__hint"><?= (int) $stats['active'] ?> etkin</span>
        </span>
    </div>

    <div class="cy-stat">
        <span class="cy-stat__icon cy-stat__icon--success"><?= icon('activity') ?></span>
        <span>
            <span class="cy-stat__label">Son 24 saat</span>
            <span class="cy-stat__value"><?= (int) $stats['runs24h'] ?></span>
            <span class="cy-stat__hint">çalışma</span>
        </span>
    </div>

    <div class="cy-stat">
        <span class="cy-stat__icon cy-stat__icon--danger"><?= icon('alert') ?></span>
        <span>
            <span class="cy-stat__label">Başarısız (24s)</span>
            <span class="cy-stat__value"><?= (int) $stats['failed24h'] ?></span>
            <span class="cy-stat__hint">
                <a href="<?= e(url('schedule/history')) ?>">geçmişe bak →</a>
            </span>
        </span>
    </div>
</div>

<!-- ==============================================================
     2) TEK CRON GİRDİSİ HATIRLATMASI
     --------------------------------------------------------------
     Bu satır yazılmadan hiçbir görev kendiliğinden çalışmaz.
============================================================== -->
<div class="cy-setup-note mb-3">
    <?= icon('alert', 'cy-icon cy-icon--sm') ?>
    <span>
        Görevlerin kendiliğinden çalışması için sunucuda <strong>tek bir</strong>
        cron girdisi gerekir:
        <code>* * * * * cd <?= e(CY_BASE) ?> &amp;&amp; php bin/scheduler.php</code>
        <br>
        Windows'ta Görev Zamanlayıcı'da her dakika tekrarlanan bir görev tanımlayın.
        Elle denemek için: <code>php bin/scheduler.php --list</code>
    </span>
</div>

<!-- ==============================================================
     3) GÖREV LİSTESİ
============================================================== -->
<div class="cy-card">
    <div class="cy-card__head">
        <h2 class="cy-section-title">
            <?= icon('calendar', 'cy-icon cy-icon--sm') ?> Görevler
        </h2>

        <a class="btn cy-btn cy-btn--sm cy-btn--ghost" href="<?= e(url('schedule/history')) ?>">
            Çalışma geçmişi →
        </a>
    </div>

    <div class="cy-card__body cy-card__body--flush">
        <div class="cy-table-wrap">
            <table class="table cy-table w-100">
                <thead>
                    <tr>
                        <th scope="col">Görev</th>
                        <th scope="col">Zamanlama</th>
                        <th scope="col" class="cy-hide-sm">Sıradaki</th>
                        <th scope="col" class="cy-hide-sm">Son durum</th>
                        <th scope="col" class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task): ?>
                        <tr>
                            <td>
                                <div class="cy-user-cell">
                                    <span class="cy-user-cell__name"><?= e($task['name']) ?></span>
                                    <span class="cy-user-cell__meta cy-task-desc"><?= e($task['description']) ?></span>
                                </div>
                            </td>

                            <td>
                                <?php /* Cron ifadesi doğrudan düzenlenebilir.
                                         Kaydetmeden önce sunucuda doğrulanır;
                                         geçersiz ifade sessizce hiç çalışmayan
                                         bir görev üretirdi. */ ?>
                                <form method="post" action="<?= e(url('schedule/update')) ?>"
                                      class="cy-cron-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">

                                    <input type="text" class="form-control form-control-sm cy-cron-input"
                                           name="expression" value="<?= e($task['expression']) ?>"
                                           aria-label="Cron ifadesi"
                                           pattern="[^&lt;&gt;]+" required>

                                    <button type="submit" class="btn cy-btn cy-btn--sm cy-btn--ghost">
                                        Kaydet
                                    </button>
                                </form>

                                <span class="cy-cron-human">
                                    <?php if ($task['valid']): ?>
                                        <?= e($task['human']) ?>
                                    <?php else: ?>
                                        <span class="text-danger">Geçersiz ifade — görev hiç çalışmaz</span>
                                    <?php endif; ?>
                                </span>
                            </td>

                            <td class="cy-hide-sm">
                                <?php if ((int) $task['is_active'] !== 1): ?>
                                    <span class="cy-muted">durduruldu</span>
                                <?php elseif ($task['next_run'] !== null): ?>
                                    <?= e(date('d.m.Y H:i', strtotime((string) $task['next_run']))) ?>
                                <?php else: ?>
                                    <span class="cy-muted">—</span>
                                <?php endif; ?>
                            </td>

                            <td class="cy-hide-sm">
                                <?php if ($task['last_status'] === 'success'): ?>
                                    <span class="cy-status is-active">
                                        <span class="cy-status__dot"></span> Başarılı
                                    </span>
                                <?php elseif ($task['last_status'] === 'failed'): ?>
                                    <span class="cy-status is-danger">
                                        <span class="cy-status__dot"></span> Hata
                                    </span>
                                <?php else: ?>
                                    <span class="cy-muted">hiç çalışmadı</span>
                                <?php endif; ?>

                                <?php if ((int) $task['run_count'] > 0): ?>
                                    <div class="cy-run-meta">
                                        <?= (int) $task['run_count'] ?> çalışma ·
                                        <?= (int) $task['fail_count'] ?> hata
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td class="text-end">
                                <div class="cy-actions justify-content-end">
                                    <form method="post" action="<?= e(url('schedule/run')) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                                        <button type="submit" class="btn cy-btn cy-btn--sm cy-btn--primary">
                                            Şimdi çalıştır
                                        </button>
                                    </form>

                                    <?php /* DURDURMA SİLME DEĞİLDİR: pasif görev
                                             hiç değerlendirilmez ama tanımı ve
                                             geçmişi durur. */ ?>
                                    <form method="post" action="<?= e(url('schedule/toggle')) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                                        <button type="submit" class="btn cy-btn cy-btn--sm cy-btn--ghost">
                                            <?= (int) $task['is_active'] === 1 ? 'Durdur' : 'Başlat' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php View::partial('partials/pagination', [
            'paginator' => $paginator,
            'route'     => 'schedule',
        ]); ?>
    </div>
</div>

<!-- ==============================================================
     4) CRON SÖZDİZİMİ KILAVUZU
============================================================== -->
<div class="cy-card mt-3">
    <div class="cy-card__head">
        <h2 class="cy-section-title">
            <?= icon('activity', 'cy-icon cy-icon--sm') ?> Cron Sözdizimi
        </h2>
    </div>

    <div class="cy-card__body">
        <code class="cy-code">┌───────────── dakika        (0-59)
│ ┌─────────── saat          (0-23)
│ │ ┌───────── ayın günü     (1-31)
│ │ │ ┌─────── ay            (1-12)
│ │ │ │ ┌───── haftanın günü (0-6, 0 = Pazar)
│ │ │ │ │
* * * * *</code>

        <div class="cy-table-wrap mt-3">
            <table class="table cy-table w-100">
                <thead>
                    <tr>
                        <th scope="col">İfade</th>
                        <th scope="col">Anlamı</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $examples = [
                        ['*/15 * * * *',  'Her 15 dakikada bir'],
                        ['0 * * * *',     'Her saat başı'],
                        ['0 3 * * *',     'Her gün saat 03:00'],
                        ['30 9-17/2 * * 1-5', 'Hafta içi 09:30, 11:30, 13:30, 15:30, 17:30'],
                        ['0 0 * * 0',     'Her Pazar gece yarısı'],
                        ['0 0 1 * *',     'Her ayın 1’inde gece yarısı'],
                        ['@daily',        'Her gün gece yarısı (kısayol)'],
                        ['@hourly',       'Her saat başı (kısayol)'],
                    ];
                    ?>
                    <?php foreach ($examples as [$expression, $meaning]): ?>
                        <tr>
                            <td><code><?= e($expression) ?></code></td>
                            <td class="text-muted"><?= e($meaning) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="cy-muted mt-3 mb-0" style="font-size:.8125rem">
            <strong>Dikkat:</strong> "Ayın günü" ve "haftanın günü" alanlarının ikisi de
            belirtilmişse cron bunları <strong>VEYA</strong> ile birleştirir.
            <code>0 0 1 * 1</code> → "ayın 1'inde <em>veya</em> her Pazartesi".
            Sezgiye aykırıdır ama POSIX standardı böyledir.
        </p>
    </div>
</div>
