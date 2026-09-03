<?php
/**
 * =====================================================================
 *  PARÇA: Kontrol panelinde zamanlayıcı durumu
 * ---------------------------------------------------------------------
 *  views/dashboard/index.php bu dosyayı VARSA basar.
 *
 *  "Zamanlayıcı çalışıyor mu?" sorusunu KESİN olarak yanıtlayamayız —
 *  o ayrı bir süreçtir. Ama DOLAYLI bir ipucu var: hiç çalışma
 *  kaydı yoksa veya son kayıt çok eskiyse, cron girdisi büyük
 *  ihtimalle kurulmamıştır.
 * =====================================================================
 */

$last = App\Core\Database::connection()
    ->query('SELECT MAX(ran_at) AS son FROM task_runs')
    ->fetch();

$lastRun  = $last['son'] ?? null;
$neverRan = $lastRun === null;
$stale    = !$neverRan && (time() - strtotime((string) $lastRun)) > 3600;
?>
<div class="cy-card mt-3">
    <div class="cy-card__head">
        <h2 class="cy-section-title">
            <?= icon('calendar', 'cy-icon cy-icon--sm') ?> Zamanlayıcı Kurulumu
        </h2>
    </div>

    <div class="cy-card__body">
        <?php if ($neverRan || $stale): ?>
            <div class="cy-setup-note mb-3">
                <?= icon('alert', 'cy-icon cy-icon--sm') ?>
                <span>
                    <?php if ($neverRan): ?>
                        <strong>Hiç çalışma kaydı yok.</strong>
                        Cron girdisi henüz kurulmamış olabilir.
                    <?php else: ?>
                        <strong>Son çalışma bir saatten eski</strong>
                        (<?= e(human_date((string) $lastRun)) ?>).
                        Zamanlayıcı durmuş olabilir.
                    <?php endif; ?>
                </span>
            </div>
        <?php endif; ?>

        <p class="mb-2">Sunucuya yazılacak <strong>tek</strong> satır:</p>

        <code class="cy-code">* * * * * cd <?= e(CY_BASE) ?> && php bin/scheduler.php</code>

        <p class="cy-muted mt-3 mb-0" style="font-size:.8125rem">
            Windows'ta Görev Zamanlayıcı'da her dakika tekrarlanan bir görev tanımlayın:
            <code>C:\xampp\php\php.exe</code> · argüman: <code><?= e(CY_BASE) ?>\bin\scheduler.php</code>
            <br>
            Elle denemek için: <code>php bin/scheduler.php --list</code> ·
            <a href="<?= e(url('schedule')) ?>">Görevler</a> ·
            <a href="<?= e(url('schedule/history')) ?>">Geçmiş</a>
        </p>
    </div>
</div>
