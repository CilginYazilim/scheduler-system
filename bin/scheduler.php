<?php
/**
 * =====================================================================
 *  ZAMANLAYICI – KOMUT SATIRI GİRİŞ NOKTASI
 * ---------------------------------------------------------------------
 *  SUNUCUYA YAZILACAK TEK SATIR
 *
 *    Linux (crontab -e):
 *        * * * * * cd /var/www/proje && php bin/scheduler.php >> /dev/null 2>&1
 *
 *    Windows (Görev Zamanlayıcı):
 *        Program : C:\xampp\php\php.exe
 *        Argüman : C:\xampp\htdocs\scheduler-system\bin\scheduler.php
 *        Tetikleyici: Her 1 dakikada bir tekrarla
 *
 *  Bu satır dakikada bir çalışır ve zamanı gelen TÜM görevleri
 *  tetikler. Yeni bir görev eklemek için sunucuya dokunmanız
 *  gerekmez; kayıt veritabanındadır.
 *
 *  ---------------------------------------------------------------
 *  KULLANIM
 *      php bin/scheduler.php              zamanı gelenleri çalıştır
 *      php bin/scheduler.php --list       görevleri ve sıradaki
 *                                          çalışma zamanlarını listele
 *      php bin/scheduler.php --run=3      3 numaralı görevi ŞİMDİ çalıştır
 *      php bin/scheduler.php --quiet      çıktı basma (cron için)
 *
 *  ---------------------------------------------------------------
 *  NEDEN ">> /dev/null 2>&1"?
 *  cron, çalıştırdığı komutun çıktısını sunucu kullanıcısına e-posta
 *  olarak gönderir. Dakikada bir çıktı üreten bir görev, gelen
 *  kutunuzu doldurur. Yönlendirme bunu susturur; asıl günlük zaten
 *  veritabanındaki task_runs tablosundadır.
 * =====================================================================
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Bu betik yalnızca komut satırından çalıştırılabilir.');
}

define('CY_BASE', dirname(__DIR__));

require CY_BASE . '/app/Core/Env.php';
require CY_BASE . '/app/Core/Autoloader.php';

App\Core\Autoloader::register('App', CY_BASE . '/app');

use App\Core\Config;
use App\Core\CronExpression;
use App\Core\Database;
use App\Core\Env;
use App\Core\Scheduler;

Env::load(CY_BASE . '/.env');
Config::load(CY_BASE . '/config/config.php');

/* SAAT DİLİMİ KRİTİKTİR.
 * "Her gece 03:00" ifadesi, hangi saate göre 03:00? PHP'nin
 * varsayılanı UTC olabilir ve görev üç saat erken çalışır.
 * Ayarı config'den okuyup açıkça uyguluyoruz. */
date_default_timezone_set((string) Config::get('app.timezone', 'Europe/Istanbul'));

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Uzun süren bir görev, web isteği zaman sınırına takılmamalı.
set_time_limit(0);

$options = getopt('', ['list', 'run::', 'quiet', 'help']);
$verbose = !isset($options['quiet']);

if (isset($options['help'])) {
    echo <<<TEXT

    Zamanlayıcı

      php bin/scheduler.php [seçenekler]

      (seçeneksiz)   Zamanı gelen görevleri çalıştırır — cron bunu çağırır
      --list         Görevleri ve sıradaki çalışma zamanlarını listeler
      --run=<id>     Belirtilen görevi zamanına bakmadan ŞİMDİ çalıştırır
      --quiet        Çıktı basmaz (cron satırında kullanışlıdır)
      --help         Bu yardım

    TEXT;

    exit(0);
}

try {
    $db        = Database::connection();
    $scheduler = new Scheduler($db);

    /* ---------------------------------------------------------------
     *  --list : Görev listesi
     * ------------------------------------------------------------- */
    if (isset($options['list'])) {
        $tasks = $db->query('SELECT * FROM scheduled_tasks ORDER BY id')->fetchAll();

        printf("\n%-4s %-26s %-16s %-22s %s\n", 'ID', 'Görev', 'İfade', 'Sıradaki çalışma', 'Durum');
        echo str_repeat('-', 92) . PHP_EOL;

        foreach ($tasks as $task) {
            $next = '—';

            if (CronExpression::isValid((string) $task['expression'])) {
                $next = (new CronExpression((string) $task['expression']))
                    ->nextRun()?->format('d.m.Y H:i') ?? '—';
            }

            printf(
                "%-4d %-26s %-16s %-22s %s\n",
                $task['id'],
                mb_substr((string) $task['name'], 0, 26),
                $task['expression'],
                (int) $task['is_active'] === 1 ? $next : '(pasif)',
                (string) ($task['last_status'] ?? '—')
            );
        }

        echo PHP_EOL;
        exit(0);
    }

    /* ---------------------------------------------------------------
     *  --run=<id> : Tek görevi elle çalıştır
     * ------------------------------------------------------------- */
    if (isset($options['run'])) {
        $id = (int) $options['run'];

        $stmt = $db->prepare('SELECT * FROM scheduled_tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);

        $task = $stmt->fetch();

        if ($task === false) {
            fwrite(STDERR, 'Görev bulunamadı: ' . $id . PHP_EOL);
            exit(1);
        }

        /* Zamanına BAKMIYORUZ ama kilide bakıyoruz: görev zaten
         * çalışıyorsa ikinci kopyayı başlatmak veri bozabilir. */
        echo 'Elle çalıştırılıyor: ' . $task['name'] . PHP_EOL;

        $scheduler->run($task, $verbose);

        exit(0);
    }

    /* ---------------------------------------------------------------
     *  Varsayılan: zamanı gelenleri çalıştır
     * ------------------------------------------------------------- */
    if ($verbose) {
        echo '[' . date('Y-m-d H:i') . '] Zamanlayıcı çalışıyor…' . PHP_EOL;
    }

    $summary = $scheduler->runDue(null, $verbose);

    if ($verbose) {
        printf(
            "Kontrol edilen: %d · çalışan: %d · atlanan: %d · hatalı ifade: %d\n",
            $summary['checked'],
            $summary['ran'],
            $summary['skipped'],
            $summary['failed']
        );
    }
} catch (Throwable $e) {
    /* Çıkış kodu 1: cron ve izleme araçları bunu "başarısız" sayar.
     * Sessizce 0 dönmek, zamanlayıcının aylarca çalışmadığını
     * gizleyebilirdi. */
    fwrite(STDERR, 'HATA: ' . $e->getMessage() . PHP_EOL);

    exit(1);
}
