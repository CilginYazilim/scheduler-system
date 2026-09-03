/* ==================================================================
 *  ZAMANLANMIŞ GÖREVLER – SAYFA KODU
 *  cilginyazilim.com – Zamanlanmış Görev (Scheduler) Sistemi
 * ------------------------------------------------------------------
 *  Cron ifadesi yazılırken ANINDA geri bildirim verir.
 *
 *  NEDEN ÖNEMLİ? Yanlış bir cron ifadesi hata vermez; görev
 *  sessizce hiç çalışmaz ve bu aylarca fark edilmez. Kullanıcı
 *  yazarken "her gün saat 03:00" yazısını görüyorsa, yanlış
 *  yazdığını anında anlar.
 *
 *  Sunucu tarafı doğrulaması YİNE DE yapılır (CronExpression::isValid);
 *  buradaki kontrol yalnızca kolaylıktır, güvenlik önlemi değildir.
 * ================================================================== */

/* global jQuery */
(function ($) {
    'use strict';

    /* Sunucudaki CronExpression::describe() metodunun küçük bir
     * kardeşi. Tüm ifadeleri kapsamaya çalışmıyoruz; sık kullanılan
     * kalıpları tanıyıp gerisi için "geçerli görünüyor" diyoruz. */
    function describe(expression) {
        var shortcuts = {
            '@yearly': 'Her yıl 1 Ocak gece yarısı',
            '@annually': 'Her yıl 1 Ocak gece yarısı',
            '@monthly': 'Her ayın 1’inde gece yarısı',
            '@weekly': 'Her Pazar gece yarısı',
            '@daily': 'Her gün gece yarısı',
            '@midnight': 'Her gün gece yarısı',
            '@hourly': 'Her saat başı'
        };

        var text = $.trim(expression);

        if (shortcuts[text.toLowerCase()]) {
            return shortcuts[text.toLowerCase()];
        }

        var parts = text.split(/\s+/);

        if (parts.length !== 5) {
            return '5 alan gerekiyor (dakika saat gün ay haftagünü)';
        }

        var minute = parts[0], hour = parts[1];
        var everything = parts[2] === '*' && parts[3] === '*' && parts[4] === '*';

        if (everything && hour === '*' && /^\*\/\d+$/.test(minute)) {
            return 'Her ' + minute.slice(2) + ' dakikada bir';
        }

        if (everything && hour === '*' && minute === '*') {
            return 'Her dakika';
        }

        if (everything && hour === '*' && /^\d+$/.test(minute)) {
            return minute === '0' ? 'Her saat başı' : 'Her saat başından ' + minute + ' dakika sonra';
        }

        if (everything && /^\d+$/.test(hour) && /^\d+$/.test(minute)) {
            return 'Her gün saat ' + pad(hour) + ':' + pad(minute);
        }

        return 'Geçerli görünüyor';
    }

    function pad(value) {
        return String(value).length < 2 ? '0' + value : String(value);
    }

    /* Olay, sabit bir üst elemana bağlanır ("event delegation");
     * sayfadaki her satır için ayrı dinleyici kurmaya gerek kalmaz. */
    $(document).on('input', '.cy-cron-input', function () {
        $(this).closest('td').find('.cy-cron-human').text(describe(this.value));
    });
})(jQuery);
