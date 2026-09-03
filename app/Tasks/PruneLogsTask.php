<?php
/**
 * =====================================================================
 *  PruneLogsTask – Eski günlük kayıtlarını temizler
 * ---------------------------------------------------------------------
 *  Zamanlanmış görevlerin en klasik örneği: hiç kimsenin elle
 *  yapmayacağı, ama yapılmazsa aylar içinde tabloyu şişiren bakım işi.
 *
 *  Günlük tablosu neden büyür? Her giriş, her hatalı deneme, her
 *  önemli işlem bir satır ekler. Yılda birkaç yüz bin satır normaldir
 *  ve bir noktadan sonra sorgular yavaşlar.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Tasks;

use PDO;

final class PruneLogsTask extends Task
{
    public static function label(): string
    {
        return 'Günlük temizliği';
    }

    public static function description(): string
    {
        return 'Belirtilen günden eski işlem günlüğü kayıtlarını siler.';
    }

    /**
     * @param array<string,mixed> $payload  days
     */
    public function handle(array $payload, PDO $db): void
    {
        /* Saklama süresi görevin AYARINDAN gelir, koda gömülü
         * değildir. Böylece panelden değiştirilebilir ve farklı
         * ortamlarda farklı olabilir. */
        $days = (int) ($payload['days'] ?? 90);
        $days = max(1, min(3650, $days));

        $stmt = $db->prepare(
            'DELETE FROM activity_log WHERE created_at < (NOW() - INTERVAL :days DAY)'
        );
        $stmt->execute([':days' => $days]);

        // Çıktı geçmişe kaydedilir; "ne yaptı?" sorusunun yanıtıdır.
        printf("%d günden eski %d günlük kaydı silindi." . PHP_EOL, $days, $stmt->rowCount());
    }
}
