<?php
/**
 * =====================================================================
 *  BackupTask – Basit veri dışa aktarımı
 * ---------------------------------------------------------------------
 *  Gerçek bir yedekleme mysqldump çağırır; burada onun yerine
 *  kullanıcı tablosunu CSV olarak dışa aktarıyoruz. Amaç, zamanlanmış
 *  bir görevin GERÇEKTEN dosya ürettiğini gözle görebilmeniz.
 *
 *  UZUN SÜREN GÖREV UYARISI
 *  Bu görev örnekte hızlıdır; gerçek yedekler dakikalar sürebilir.
 *  Böyle görevlerde kilit süresini (lock_timeout) görevin en uzun
 *  çalışma süresinden UZUN tutun; kısa verirseniz hâlâ çalışan bir
 *  yedeğin üzerine ikincisi başlar.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Tasks;

use PDO;
use RuntimeException;

final class BackupTask extends Task
{
    public static function label(): string
    {
        return 'Veri dışa aktarımı';
    }

    public static function description(): string
    {
        return 'Kullanıcı tablosunu CSV olarak storage/backups klasörüne yazar.';
    }

    /**
     * @param array<string,mixed> $payload  keep (kaç dosya saklansın)
     */
    public function handle(array $payload, PDO $db): void
    {
        $directory = CY_BASE . '/storage/backups';

        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Yedek klasörü oluşturulamadı: ' . $directory);
        }

        $file   = sprintf('%s/kullanicilar-%s.csv', $directory, date('Ymd-His'));
        $handle = fopen($file, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Yedek dosyası açılamadı.');
        }

        // UTF-8 BOM: Excel bunu görmeden CSV'yi ANSI sanır ve
        // Türkçe karakterler bozulur.
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, ['id', 'ad', 'soyad', 'eposta', 'aktif', 'kayit'], ';');

        /* SATIR SATIR OKUYORUZ (fetchAll değil).
         * fetchAll() tüm tabloyu belleğe alır; 500.000 satırlık bir
         * tabloda süreç bellek yetersizliğinden ölür. fetch() ile
         * akıtmak, tablo ne kadar büyürse büyüsün sabit bellek
         * kullanır. */
        $statement = $db->query('SELECT id, name, surname, email, is_active, created_at FROM users ORDER BY id');

        $count = 0;

        while ($row = $statement->fetch()) {
            fputcsv($handle, [
                $row['id'],
                $row['name'],
                $row['surname'],
                $row['email'],
                (int) $row['is_active'] === 1 ? 'evet' : 'hayir',
                $row['created_at'],
            ], ';');

            $count++;
        }

        fclose($handle);

        printf("%d kayit disa aktarildi: %s" . PHP_EOL, $count, basename($file));

        /* --- Eski yedekleri temizle -----------------------------
         * Temizlemeyen bir yedek görevi, diski dolduran bir göreve
         * dönüşür. En yeni N dosyayı tutuyoruz. */
        $keep = max(1, (int) ($payload['keep'] ?? 5));

        $files = glob($directory . '/kullanicilar-*.csv') ?: [];

        // Ad zaman damgası içerdiği için alfabetik sıralama =
        // kronolojik sıralamadır.
        rsort($files);

        foreach (array_slice($files, $keep) as $old) {
            unlink($old);

            printf("Eski yedek silindi: %s" . PHP_EOL, basename($old));
        }
    }
}
