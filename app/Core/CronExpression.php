<?php
/**
 * =====================================================================
 *  CronExpression – Cron ifadesi çözümleyici (kütüphanesiz)
 * ---------------------------------------------------------------------
 *  Bir cron ifadesi beş alandan oluşur:
 *
 *      ┌───────────── dakika        (0-59)
 *      │ ┌─────────── saat          (0-23)
 *      │ │ ┌───────── ayın günü     (1-31)
 *      │ │ │ ┌─────── ay            (1-12)
 *      │ │ │ │ ┌───── haftanın günü (0-6, 0 = Pazar)
 *      │ │ │ │ │
 *      * * * * *
 *
 *  DESTEKLENEN SÖZDİZİMİ
 *      *          her değer
 *      5          tek değer
 *      1,15,30    liste
 *      9-17       aralık
 *      * / 15     adım  ("her 15 birimde bir" — boşluksuz yazılır)
 *      9-17/2     aralık + adım
 *
 *  KISAYOLLAR
 *      @yearly @annually @monthly @weekly @daily @midnight @hourly
 *
 *  ---------------------------------------------------------------
 *  BU SINIF "ŞU AN ÇALIŞMALI MI?" SORUSUNU YANITLAR, SAAT TUTMAZ.
 *  Zamanlayıcı dakikada bir uyanır ve her göreve bu soruyu sorar.
 *  Böylece görev sayısı ne olursa olsun sunucuda TEK bir cron
 *  girdisi yeter.
 *
 *  ---------------------------------------------------------------
 *  NEDEN HAZIR KÜTÜPHANE KULLANMIYORUZ?
 *  dragonmantank/cron-expression mükemmel bir paket ve gerçek
 *  projede tercih edilebilir. Ama cron sözdizimi 60 satırda
 *  anlaşılabilecek kadar basittir; içeriden görmek, "neden bu
 *  saatte çalışmadı" sorusunu yanıtlamayı çok kolaylaştırır.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use InvalidArgumentException;

final class CronExpression
{
    /** Her alanın geçerli aralığı: [en küçük, en büyük] */
    private const RANGES = [
        'minute' => [0, 59],
        'hour'   => [0, 23],
        'day'    => [1, 31],
        'month'  => [1, 12],
        'weekday' => [0, 6],
    ];

    /** Sık kullanılan ifadelerin okunabilir kısayolları. */
    private const SHORTCUTS = [
        '@yearly'   => '0 0 1 1 *',
        '@annually' => '0 0 1 1 *',
        '@monthly'  => '0 0 1 * *',
        '@weekly'   => '0 0 * * 0',
        '@daily'    => '0 0 * * *',
        '@midnight' => '0 0 * * *',
        '@hourly'   => '0 * * * *',
    ];

    /** @var array<string,array<int,int>> Alan adı → izin verilen değerler */
    private array $fields = [];

    private readonly string $expression;

    public function __construct(string $expression)
    {
        $expression = trim($expression);

        // Kısayolları önce açıyoruz; gerisi normal ayrıştırma.
        $expression = self::SHORTCUTS[strtolower($expression)] ?? $expression;

        $this->expression = $expression;

        /* preg_split ile ayırıyoruz, explode(' ') ile değil:
         * "0   9 * * *" gibi çoklu boşluklar da geçerli bir
         * ifadedir ve explode boş parçalar üretirdi. */
        $parts = preg_split('/\s+/', $expression) ?: [];

        if (count($parts) !== 5) {
            throw new InvalidArgumentException(
                'Cron ifadesi 5 alandan oluşmalıdır (dakika saat gün ay haftagünü). Gelen: ' . $expression
            );
        }

        foreach (array_keys(self::RANGES) as $index => $name) {
            $this->fields[$name] = $this->parseField($parts[$index], $name);
        }
    }

    /** Geçerli mi? İfade kullanıcıdan geliyorsa önce bununla süzün. */
    public static function isValid(string $expression): bool
    {
        try {
            new self($expression);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /* =================================================================
     *  ANA SORU
     * ============================================================== */

    /**
     * Verilen dakikada çalışmalı mı?
     *
     * SANİYE YOK SAYILIR: cron'un çözünürlüğü dakikadır. 14:05:37
     * ile 14:05:02 aynı dakikadır ve ikisi de aynı yanıtı almalıdır.
     */
    public function isDue(?DateTimeImmutable $now = null): bool
    {
        $now ??= new DateTimeImmutable('now');

        $minute  = (int) $now->format('i');
        $hour    = (int) $now->format('G');
        $day     = (int) $now->format('j');
        $month   = (int) $now->format('n');
        $weekday = (int) $now->format('w');   // 0 = Pazar

        if (!in_array($minute, $this->fields['minute'], true)) {
            return false;
        }

        if (!in_array($hour, $this->fields['hour'], true)) {
            return false;
        }

        if (!in_array($month, $this->fields['month'], true)) {
            return false;
        }

        /* GÜN KURALI – CRON'UN EN ŞAŞIRTICI DAVRANIŞI
         * ---------------------------------------------------------
         * "Ayın günü" ve "haftanın günü" alanlarının İKİSİ DE
         * kısıtlanmışsa (yani ikisi de "*" değilse), cron bunları
         * VE ile değil VEYA ile birleştirir:
         *
         *     0 0 1 * 1   →  "ayın 1'inde VEYA her Pazartesi"
         *
         * Sezgiye aykırıdır ama POSIX standardı böyledir ve tüm
         * cron uygulamaları buna uyar. VE gibi davransaydık,
         * kopyalanan ifadeler bu sistemde farklı çalışırdı.
         *
         * Biri "*" ise ortada seçim yoktur; diğeri belirleyicidir. */
        $dayRestricted     = $this->isRestricted('day');
        $weekdayRestricted = $this->isRestricted('weekday');

        $dayMatch     = in_array($day, $this->fields['day'], true);
        $weekdayMatch = in_array($weekday, $this->fields['weekday'], true);

        if ($dayRestricted && $weekdayRestricted) {
            return $dayMatch || $weekdayMatch;
        }

        return $dayMatch && $weekdayMatch;
    }

    /**
     * Bir sonraki çalışma zamanı.
     *
     * Panelde "sıradaki çalışma" bilgisini göstermek için. Dakika
     * dakika ileri sararak arıyoruz — kaba ama doğru ve okunur bir
     * yöntem. Üst sınır olarak dört yıl bakıyoruz: "29 Şubat"
     * (0 0 29 2 *) gibi bir ifade en fazla bu kadar bekletebilir.
     */
    public function nextRun(?DateTimeImmutable $from = null): ?DateTimeImmutable
    {
        $from ??= new DateTimeImmutable('now');

        // Saniyeleri atıp bir sonraki dakikadan başlıyoruz.
        $cursor = $from->setTime((int) $from->format('G'), (int) $from->format('i'), 0)
                       ->modify('+1 minute');

        // 4 yıl = 2.103.840 dakika. Artık yıl döngüsünü kapsar.
        $limit = 2103840;

        for ($i = 0; $i < $limit; $i++) {
            if ($this->isDue($cursor)) {
                return $cursor;
            }

            $cursor = $cursor->modify('+1 minute');
        }

        return null;
    }

    public function expression(): string
    {
        return $this->expression;
    }

    /**
     * İfadeyi Türkçe olarak anlatır.
     *
     * Kullanıcıya "*\/15 * * * *" göstermek yerine "her 15 dakikada
     * bir" demek, yanlış kurulmuş bir zamanlamayı gözle yakalamayı
     * kolaylaştırır. Tüm ifadeleri kapsamaya çalışmıyoruz; sık
     * kullanılan kalıpları tanıyıp gerisini ham bırakıyoruz.
     */
    public function describe(): string
    {
        $parts = preg_split('/\s+/', $this->expression) ?: [];

        if (count($parts) !== 5) {
            return $this->expression;
        }

        [$minute, $hour, $day, $month, $weekday] = $parts;

        // "7" de Pazar demektir; anlatımda 0'a çeviriyoruz.
        if ($weekday === '7') {
            $weekday = '0';
        }

        $everything = $day === '*' && $month === '*' && $weekday === '*';

        if ($everything && $hour === '*' && str_starts_with($minute, '*/')) {
            return sprintf('Her %d dakikada bir', (int) substr($minute, 2));
        }

        if ($everything && $hour === '*' && $minute === '*') {
            return 'Her dakika';
        }

        if ($everything && $hour === '*' && ctype_digit($minute)) {
            return (int) $minute === 0
                ? 'Her saat başı'
                : sprintf('Her saat başından %d dakika sonra', (int) $minute);
        }

        if ($everything && ctype_digit($hour) && ctype_digit($minute)) {
            return sprintf('Her gün saat %02d:%02d', (int) $hour, (int) $minute);
        }

        if ($day === '*' && $month === '*' && ctype_digit($weekday)
            && ctype_digit($hour) && ctype_digit($minute)) {
            $days = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];

            return sprintf('Her %s saat %02d:%02d', $days[(int) $weekday] ?? '?', (int) $hour, (int) $minute);
        }

        if ($month === '*' && $weekday === '*' && ctype_digit($day)
            && ctype_digit($hour) && ctype_digit($minute)) {
            return sprintf('Her ayın %d\'inde saat %02d:%02d', (int) $day, (int) $hour, (int) $minute);
        }

        return $this->expression;
    }

    /* =================================================================
     *  AYRIŞTIRMA
     * ============================================================== */

    /** Alan "*" mi, yoksa kısıtlanmış mı? */
    private function isRestricted(string $name): bool
    {
        [$min, $max] = self::RANGES[$name];

        // Tüm aralığı kapsıyorsa kısıtlanmamıştır.
        return count($this->fields[$name]) !== ($max - $min + 1);
    }

    /**
     * Tek bir alanı, izin verilen değerler dizisine çevirir.
     *
     * Değerleri ÖNCEDEN hesaplayıp saklamak, her isDue() çağrısında
     * yeniden ayrıştırmaktan çok daha hızlıdır: zamanlayıcı bunu
     * dakikada bir, her görev için çağırır.
     *
     * @return array<int,int>
     */
    private function parseField(string $field, string $name): array
    {
        [$min, $max] = self::RANGES[$name];

        $values = [];

        // Virgülle ayrılmış her parça bağımsız değerlendirilir.
        foreach (explode(',', $field) as $piece) {
            $piece = trim($piece);

            if ($piece === '') {
                throw new InvalidArgumentException('Boş cron parçası: ' . $field);
            }

            /* --- Adım (step): "*\/15" veya "9-17/2" --------------- */
            $step = 1;

            if (str_contains($piece, '/')) {
                [$piece, $stepText] = explode('/', $piece, 2);

                if (!ctype_digit($stepText) || (int) $stepText < 1) {
                    throw new InvalidArgumentException('Geçersiz adım değeri: ' . $stepText);
                }

                $step = (int) $stepText;
            }

            /* --- Aralık belirleme ------------------------------- */
            if ($piece === '*') {
                $from = $min;
                $to   = $max;
            } elseif (str_contains($piece, '-')) {
                [$fromText, $toText] = explode('-', $piece, 2);

                $from = $this->number($fromText, $name);
                $to   = $this->number($toText, $name);

                if ($from > $to) {
                    throw new InvalidArgumentException('Aralığın başı sonundan büyük: ' . $piece);
                }
            } else {
                $from = $to = $this->number($piece, $name);
            }

            for ($value = $from; $value <= $to; $value += $step) {
                $values[] = $value;
            }
        }

        /* Tekrarları atıp sıralıyoruz: "1,1,2" ile "1,2" aynı
         * anlama gelir ve in_array aramaları da hızlanır. */
        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }

    /**
     * Metni sayıya çevirir ve alanın aralığında olduğunu doğrular.
     *
     * ARALIK KONTROLÜ ŞART: "0 25 * * *" (saat 25) sessizce hiç
     * çalışmayan bir görev üretirdi ve sebebi aylarca fark
     * edilmezdi. Kurulum anında hata vermek çok daha iyidir.
     */
    private function number(string $text, string $name): int
    {
        $text = trim($text);

        // Haftanın günü için 7 = Pazar da kabul edilir (yaygın gelenek).
        if ($name === 'weekday' && $text === '7') {
            return 0;
        }

        if (!ctype_digit($text)) {
            throw new InvalidArgumentException('Cron alanında sayı bekleniyordu: ' . $text);
        }

        $value = (int) $text;
        [$min, $max] = self::RANGES[$name];

        if ($value < $min || $value > $max) {
            throw new InvalidArgumentException(
                sprintf('%s alanı %d-%d aralığında olmalı, %d verildi.', $name, $min, $max, $value)
            );
        }

        return $value;
    }
}
