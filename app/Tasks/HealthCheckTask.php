<?php
/**
 * =====================================================================
 *  HealthCheckTask – Sistem sağlık kontrolü
 * ---------------------------------------------------------------------
 *  Düzenli aralıklarla "her şey yerinde mi?" diye bakar. Bir sorun
 *  bulursa İSTİSNA FIRLATIR; görev "başarısız" olarak kaydedilir ve
 *  panelde kırmızı görünür.
 *
 *  Bu, zamanlayıcının en değerli kullanımlarından biridir: sorunu
 *  kullanıcı fark etmeden önce siz fark edersiniz.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Tasks;

use PDO;
use RuntimeException;

final class HealthCheckTask extends Task
{
    public static function label(): string
    {
        return 'Sağlık kontrolü';
    }

    public static function description(): string
    {
        return 'Veritabanı bağlantısını, disk alanını ve yazma izinlerini denetler.';
    }

    /**
     * @param array<string,mixed> $payload  min_free_mb
     */
    public function handle(array $payload, PDO $db): void
    {
        $problems = [];

        /* --- 1) Veritabanı yanıt veriyor mu? --------------------- */
        $users = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        printf("Veritabanı: erişilebilir (%d kullanıcı)." . PHP_EOL, $users);

        /* --- 2) Disk alanı --------------------------------------- */
        $minFreeMb = (int) ($payload['min_free_mb'] ?? 500);
        $free      = disk_free_space(CY_BASE);

        if ($free === false) {
            $problems[] = 'Disk alanı okunamadı.';
        } else {
            $freeMb = (int) ($free / 1048576);

            printf("Boş disk alanı: %d MB." . PHP_EOL, $freeMb);

            if ($freeMb < $minFreeMb) {
                $problems[] = sprintf('Boş disk alanı düşük: %d MB (sınır %d MB).', $freeMb, $minFreeMb);
            }
        }

        /* --- 3) storage/ yazılabilir mi? -------------------------- */
        $storage = CY_BASE . '/storage';

        if (!is_dir($storage) || !is_writable($storage)) {
            $problems[] = 'storage/ klasörü yazılabilir değil.';
        } else {
            echo 'storage/ yazılabilir.' . PHP_EOL;
        }

        /* SORUN VARSA İSTİSNA FIRLATIYORUZ.
         * Sessizce "başarılı" dönmek, sağlık kontrolünün amacını
         * tamamen ortadan kaldırırdı. */
        if ($problems !== []) {
            throw new RuntimeException(implode(' | ', $problems));
        }

        echo 'Tüm kontroller başarılı.' . PHP_EOL;
    }
}
