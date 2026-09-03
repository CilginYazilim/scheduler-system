<?php
/**
 * =====================================================================
 *  Task – Tüm zamanlanmış görevlerin ortak atası
 * ---------------------------------------------------------------------
 *  Bir "görev" (task), belirli zamanlarda kendiliğinden çalışan bir
 *  bakım işidir: eski kayıtları temizle, rapor üret, dış sistemle
 *  eşitle.
 *
 *  GÖREV İLE İŞ (JOB) ARASINDAKİ FARK
 *  ---------------------------------------------------------------
 *    KUYRUK İŞİ : bir OLAY tetikler ("kullanıcı kaydoldu → e-posta")
 *                 Bir kez çalışır, sonra silinir.
 *    GÖREV      : ZAMAN tetikler ("her gece 03:00'te temizlik")
 *                 Süresiz olarak tekrar eder.
 *
 *  ---------------------------------------------------------------
 *  BİR GÖREVİN UYMASI GEREKEN ÜÇ KURAL
 *
 *  1. TEKRARA DAYANIKLI OLMALI.
 *     Görev iki kez çalışabilir (kilit süresi dolmuşsa, ya da siz
 *     panelden "şimdi çalıştır" derken zamanı da gelmişse). İkinci
 *     çalıştırma zarar vermemelidir.
 *
 *  2. SESSİZ ÇALIŞMAMALI.
 *     echo ile ne yaptığını yazsın; çıktı geçmişe kaydedilir ve
 *     "dün gece ne oldu?" sorusunu yanıtlar.
 *
 *  3. HATA DURUMUNDA İSTİSNA FIRLATMALI.
 *     Sessizce başarısız olan bir bakım görevi, aylar sonra
 *     "yedekler neden yok?" sorusuyla ortaya çıkar.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Tasks;

use PDO;

abstract class Task
{
    /**
     * Görevi çalıştırır.
     *
     * @param array<string,mixed> $payload Göreve tanımlanmış ayarlar
     */
    abstract public function handle(array $payload, PDO $db): void;

    /** Panelde görünecek okunabilir ad. */
    abstract public static function label(): string;

    /** Görevin ne yaptığını bir cümleyle anlatır. */
    abstract public static function description(): string;
}
