<?php
/**
 * =====================================================================
 *  GÖRÜNÜM: Çalışma geçmişi
 * ---------------------------------------------------------------------
 *  GEÇMİŞ OLMADAN ZAMANLAYICI KÖRDÜR. "Dün gece yedek alındı mı?"
 *  sorusunun yanıtı burada durur. Süre de kaydedilir; bir görevin
 *  giderek yavaşladığını ancak böyle fark edersiniz.
 *
 *  @var array<int,array<string,mixed>> $runs
 *  @var App\Core\Paginator             $paginator
 *  @var int                            $taskId  0 = tümü
 * =====================================================================
 */

use App\Core\View;
?>

<div class="cy-card">
    <div class="cy-card__head">
        <h2 class="cy-section-title">
            <?= icon('activity', 'cy-icon cy-icon--sm') ?>
            Çalışma Geçmişi<?= $taskId > 0 ? ' (süzülmüş)' : '' ?>
        </h2>

        <?php if ($taskId > 0): ?>
            <a class="btn cy-btn cy-btn--sm cy-btn--ghost" href="<?= e(url('schedule/history')) ?>">
                Süzmeyi kaldır
            </a>
        <?php else: ?>
            <a class="btn cy-btn cy-btn--sm cy-btn--ghost" href="<?= e(url('schedule')) ?>">
                ← Görevlere dön
            </a>
        <?php endif; ?>
    </div>

    <div class="cy-card__body cy-card__body--flush">
        <div class="cy-table-wrap">
            <table class="table cy-table w-100">
                <thead>
                    <tr>
                        <th scope="col">Görev</th>
                        <th scope="col">Durum</th>
                        <th scope="col" class="cy-hide-sm">Süre</th>
                        <th scope="col" class="cy-hide-sm">Zaman</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($runs === []): ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                Henüz çalışma kaydı yok.
                                <br>
                                <span style="font-size:.8125rem">
                                    Bir görevi denemek için <code>php bin/scheduler.php --run=1</code>
                                    komutunu çalıştırın veya görev listesindeki
                                    "Şimdi çalıştır" düğmesini kullanın.
                                </span>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($runs as $run): ?>
                        <tr>
                            <td>
                                <div class="cy-user-cell">
                                    <span class="cy-user-cell__name">
                                        <?= e($run['name'] ?? 'Silinmiş görev') ?>
                                    </span>

                                    <?php /* Görevin çıktısı burada. Uzun çıktıyı
                                             <details> içine alıyoruz: liste
                                             okunabilir kalıyor, ayrıntı isteyen
                                             açıyor. JavaScript gerekmez. */ ?>
                                    <?php if (trim((string) $run['output']) !== ''): ?>
                                        <details class="cy-output">
                                            <summary>çıktıyı göster</summary>
                                            <pre><?= e($run['output']) ?></pre>
                                        </details>
                                    <?php else: ?>
                                        <span class="cy-user-cell__meta">çıktı yok</span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <td>
                                <?php if ($run['status'] === 'success'): ?>
                                    <span class="cy-status is-active">
                                        <span class="cy-status__dot"></span> Başarılı
                                    </span>
                                <?php else: ?>
                                    <span class="cy-status is-danger">
                                        <span class="cy-status__dot"></span> Hata
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="cy-hide-sm">
                                <?php
                                /* Süreyi okunur biçimde gösteriyoruz: 1250 ms
                                   yerine "1,25 sn". Yavaşlayan bir görevi
                                   gözle yakalamak böyle kolaylaşır. */
                                $ms = (int) $run['duration_ms'];
                                ?>
                                <?= $ms < 1000
                                    ? $ms . ' ms'
                                    : number_format($ms / 1000, 2, ',', '.') . ' sn' ?>
                            </td>

                            <td class="cy-hide-sm"><?= e(human_date((string) $run['ran_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php /* Süzme etkinse sayfa bağlantıları onu TAŞIMALIDIR;
                 aksi halde 2. sayfada süzme kaybolur. */ ?>
        <?php View::partial('partials/pagination', [
            'paginator' => $paginator,
            'route'     => 'schedule/history',
            'query'     => ['task' => $taskId > 0 ? $taskId : ''],
        ]); ?>
    </div>
</div>
