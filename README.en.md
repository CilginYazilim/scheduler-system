<div align="center">

<img src="assets/images/logo.png" alt="Çılgın Yazılım" width="90">

# Scheduled Tasks (Scheduler)

### PHP 8 · PDO · MySQL · Session-Based Admin Panel · Cron Parser · Locking · Run History · Çılgın Yazılım Design Pattern

**Write one cron line on the server; manage the tasks from a panel.**

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://mysql.com)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![Composer](https://img.shields.io/badge/Composer-not_required-16a34a?style=flat-square)](#installation)
[![License](https://img.shields.io/badge/License-MIT-16a34a?style=flat-square)](LICENSE)

[🇹🇷 Türkçe](README.md) · **🇬🇧 English**

[**▶ Live Demo**](https://cilginyazilim.com/kutuphane/uygulama/scheduler-system/) · [Code Library](https://cilginyazilim.com/kutuphane/php-scheduler-cron) · [cilginyazilim.com](https://cilginyazilim.com)

</div>

---

<div align="center">

## Live Demo

**No setup, no sign-up, no download — try it in your browser in 3 seconds.**

<a href="https://cilginyazilim.com/kutuphane/uygulama/scheduler-system/"><img src="https://img.shields.io/badge/OPEN_LIVE_DEMO-0b5cb5?style=for-the-badge&logo=googlechrome&logoColor=white&labelColor=061321" alt="Open Live Demo" height="42"></a>
<a href="https://cilginyazilim.com/kutuphane/php-scheduler-cron"><img src="https://img.shields.io/badge/BROWSE_SOURCE-0ea5e9?style=for-the-badge&logo=readthedocs&logoColor=white&labelColor=061321" alt="Browse Source" height="42"></a>
<a href="https://github.com/CilginYazilim/scheduler-system/archive/refs/heads/main.zip"><img src="https://img.shields.io/badge/DOWNLOAD_ZIP-16a34a?style=for-the-badge&logo=github&logoColor=white&labelColor=061321" alt="Download ZIP" height="42"></a>

<br><br>

<a href="https://cilginyazilim.com/kutuphane/uygulama/scheduler-system/" title="Click to open the live demo">
  <img src="docs/screenshots/03-gorevler.png" alt="Scheduled tasks live demo preview" width="860">
</a>

<sub>▲ Click the image to open the demo</sub>

</div>

<br>

### Demo accounts

| Role | E-mail | Password |
|---|---|---|
| Administrator | `admin@cilginyazilim.com` | `Admin1234` |
| User | `demo@cilginyazilim.com` | `Demo1234` |

### What can you try in 60 seconds?

| # | Try this | What happens behind the scenes |
|---|---|---|
| **1** | Open **Scheduled Tasks** and look at the "Next run" column | Every row shows a **real date**. It is found by parsing the cron expression in PHP and projecting it forward — not a static string |
| **2** | Change "Log cleanup" from `0 3 * * *` to `*/5 * * * *` and press **Save** | The description below instantly becomes **"Every 5 minutes"** and "Next run" is recalculated. The human-readable text comes from the same parser |
| **3** | Try saving `abc` as the expression | Rejected. `CronExpression::isValid()` filters every user-supplied expression; an invalid one is **never written** to the database |
| **4** | Look at "Weekly summary e-mail": its **Next run** is empty and it says "stopped" | The task is inactive. It won't run even when due, and it isn't counted in the "active tasks" tile |
| **5** | Toggle a task's **Stop / Start** switch | `is_active` flips and the counter updates immediately |
| **6** | Press **"Run now"** | The task is triggered regardless of schedule. The result lands in **Run History** within seconds: duration, output and status |
| **7** | Open the **Run History** page | 16 runs in the last 24 hours, 2 of them failed. Failed rows carry a **red** badge and a readable error message |
| **8** | Look at "User backup": its last status is **Error** | When a task fails, `fail_count` increases but the task is **not stopped**. A task that failed once is better than a task that never runs again |
| **9** | Look at the **Cron Syntax** card at the bottom | What the five fields are and what expressions like `*/15` and `30 9-17/2 * * 1-5` mean, with examples |
| **10** | Open it on your phone | The task table narrows, counters stack vertically; there is **no horizontal scrolling** on the page body |

> **Note:** There is no real per-minute cron on the demo server; the history entries are sample data. The "Run now" button, however, genuinely runs and adds a new row to the history.

### What to know about the demo area

| Topic | Status |
|---|---|
| **Data** | **51 users + 5 tasks + 21 run records** from `database.sql`. No real personal data. |
| **Reset** | The demo database is **periodically restored** to its initial state. |
| **Cron** | **Not installed** on the demo. One line locally. |
| **Authentication** | **Yes.** Sessions, "remember me", rate limiting and CSRF. |
| **`APP_DEBUG`** | Automatically **`false`** in production — derived from the host name. |
| **Dependencies** | **Zero.** No Composer, no npm, no CDN. |

---

## What Is This Project?

Scheduled work multiplies in a project: log cleanup at night, a health check every 15 minutes, a backup on Sunday morning. Each gets its own cron line on the server. Then these problems arrive, in order:

- **What tasks exist?** The answer is in `crontab -e` output, which most of the team cannot reach.
- **Did it run last night?** There is no answer. If cron output goes to `/dev/null`, no trace remains.
- **Why did it run twice?** A new run started before the previous one finished; both wrote to the same table.
- **Pausing a task temporarily** requires an SSH session.

This project inverts the problem: **one** cron line is written on the server, and that line calls `bin/scheduler.php` every minute. Which task runs when now lives in the database and is managed from a panel; every run is **recorded** with its duration, output and status.

The `CronExpression` class that parses cron expressions, computes the next run and translates them into plain language ships inside the project — no external library.

**Who is it for?**

- Anyone with several scheduled jobs who wants to see them all in one place
- Anyone who has to answer "did the nightly report run?"
- Anyone producing duplicate records because of overlapping tasks
- Anyone who wants to learn how cron expressions are parsed in PHP
- Anyone looking for a reusable admin panel pattern built on Bootstrap 5

This project is one of the documented, production-ready examples published in the **[Çılgın Yazılım Code Library](https://cilginyazilim.com/kutuphane)**.

---

## Table of Contents

- [Live Demo](#live-demo)
- [What Is This Project?](#what-is-this-project)
- [Screenshots](#screenshots)
- [One cron line](#one-cron-line)
- [Key Decisions](#key-decisions)
- [What's Included?](#whats-included)
- [Cron syntax](#cron-syntax)
- [Writing your own task](#writing-your-own-task)
- [Security: What Did We Close, and How?](#security-what-did-we-close-and-how)
- [Installation](#installation)
- [Configuration](#configuration)
- [File Structure](#file-structure)
- [How Does It Work?](#how-does-it-work)
- [Database Schema](#database-schema)
- [FAQ](#faq)
- [Going to Production](#going-to-production)
- [Troubleshooting](#troubleshooting)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [License](#license)

---

## Screenshots

### Scheduled tasks

The cron expression is edited in place, with its plain-language meaning ("Every 15 minutes") appearing underneath as you type. **Next run** is a real date — a misconfigured task shows itself right away instead of months later. The status cell carries each task's total run and failure counts; the cron syntax card below lists the fields and the most common expressions.

![Scheduled tasks: in-place cron editing, next run and last status](docs/screenshots/03-gorevler.png)

### Run history

Every run is stored with its status, **duration in milliseconds** and timestamp. "show output" expands everything the task printed — there is no separate logging API; output is captured with `ob_start()`.

![Run history: successful and failed runs with durations and expandable output](docs/screenshots/04-calisma-gecmisi.png)

### Dashboard

The **single** cron line you add to the server sits here, ready to copy. The counter strip gives the scheduler's pulse: how many tasks are active, how many runs happened in the last 24 hours, how many of them failed.

![Dashboard: counter strip and the single cron line for the server](docs/screenshots/02-kontrol-paneli.png)

### Login screen

Demo accounts fill in with one click. Login attempts are rate limited; after repeated failures the account is locked temporarily.

![Login screen with one-click demo accounts](docs/screenshots/01-giris.png)

### Dark theme

The theme is stored on the **user account**, not in the browser, so it follows you to another device.

![Dark theme](docs/screenshots/05-koyu-tema.png)

### Mobile view

At 390px the bottom navigation takes over. The page body never scrolls horizontally; wide tables scroll inside their own container only.

<img src="docs/screenshots/06-mobil.png" alt="Mobile view at 390px" width="360">

---

## One cron line

This is the **only** line you write on the server:

```cron
* * * * * cd /var/www/app && php bin/scheduler.php >> /dev/null 2>&1
```

It runs every minute, looks at the tasks in the database and runs the ones that are **due**. When you add a new task you don't touch the server; adding a row in the panel is enough.

**On Windows**, define a Task Scheduler task that repeats every minute:

| Field | Value |
|---|---|
| Program | `C:\xampp\php\php.exe` |
| Argument | `C:\xampp\htdocs\scheduler-system\bin\scheduler.php` |
| Repeat | Every 1 minute |

**To try it by hand:**

```bash
php bin/scheduler.php --list      # tasks and their next run times
php bin/scheduler.php             # run everything that is due
php bin/scheduler.php --run=3     # run task 3 regardless of schedule
php bin/scheduler.php --quiet     # no output (for cron)
php bin/scheduler.php --help
```

---

## Key Decisions

### 1. A lock prevents overlap — and the lock has a timeout

Cron runs every minute. If a task takes 90 seconds, the second run starts before the first finishes. If both write to the same table, you produce duplicates.

The classic and **wrong** fix:

```php
if ($task['locked_at'] === null) {        // ◄── race condition
    $db->exec("UPDATE tasks SET locked_at = NOW() WHERE id = {$id}");
    // ...
}
```

Two processes can pass the `if` at the same moment. The right way is to do the check and the write in **one statement**:

```sql
UPDATE scheduled_tasks
   SET locked_at = NOW()
 WHERE id = :id
   AND (locked_at IS NULL OR locked_at < (NOW() - INTERVAL :timeout SECOND))
```

```php
if ($lock->rowCount() === 0) {
    return false;   // someone else holds the lock — skip this run
}
```

**What if there's no timeout?** If the process crashes, `locked_at` stays set forever and the task **never** runs again — silently. That's why a lock is always paired with a "treat it as invalid if older than N seconds" rule. The duration is configurable per task (`lock_timeout`); the backup task gets 3600 seconds, the health check 300.

### 2. Cron expressions are parsed in PHP, with no library

The `CronExpression` class parses the five fields and answers three questions:

| Method | Answers |
|---|---|
| `isValid()` | Is this expression valid? (for filtering user input) |
| `isDue()` | Should it run right now? |
| `nextRun()` | When is the next run? |
| `describe()` | What does it mean in plain language? |

Thanks to `nextRun()` the panel can print "Next run: 04.09.2026 03:00". Cron normally never tells you this, and it instantly reveals a **misconfigured** task: if the date isn't what you expected, the expression is wrong.

`describe()` renders `*/15 * * * *` as "Every 15 minutes". Cron syntax is never intuitive to someone who looks at it once a day.

**A parsing detail:** the fields are split with `preg_split('/\s+/')`, not `explode(' ')`. If a user writes `0  3 * * *` with a double space, `explode` would produce empty parts and the expression would be rejected as invalid.

### 3. The task definition lives in the database; the task **code** lives in a file

```
scheduled_tasks.task_class   →  App\Tasks\PruneLogsTask
scheduled_tasks.payload      →  {"days":90}
```

When it runs and with which parameters lives in the database — these change often and should be managed from a panel. **What it does** lives in code; it belongs in version control and goes through code review.

The scheduler verifies that the loaded class extends `Task`; even if a value is written into `task_class` by hand, an arbitrary class cannot be run.

### 4. A failed task is not stopped

When a task errors, `fail_count` increases, `last_status` becomes `failed` and a row with the error message lands in the run history. But the task is **not deactivated**.

The reason: stopping a task permanently because of a transient failure (disk full, database blipped for a second) would also block the next genuine run. A task that failed once is better than a task that never runs again. The counters already make the problem visible.

### 5. Every run is recorded — with its duration and output

The `task_runs` table keeps a row per run: status, duration **in milliseconds**, and output.

Duration is the most useful field: if a health check that normally takes 40 ms starts taking 5 seconds, you learn something broke *before* it starts failing.

### 6. "Run now" ignores the schedule, not the lock

A task triggered from the panel skips the `isDue()` check — running it regardless of schedule is the whole point. But it still **takes the lock**: if cron is running that same task at that moment, the button will not start it a second time.

---

## What's Included?

<table>
<tr><td valign="top" width="50%">

**Scheduler core**

- `CronExpression` — parsing, validation, next run, description
- Support for `*`, `*/n`, `a-b`, `a,b,c`, `a-b/n`
- Atomic lock + per-task timeout
- Run history: status, duration (ms), output
- Run and failure counters
- Per-task active/inactive switch

**CLI**

- `--list` tasks and next run times
- `--run=<id>` run one task now
- `--quiet` silent mode (for cron)
- `PHP_SAPI` check — never runs from a browser

</td><td valign="top" width="50%">

**Panel**

- Task list with inline expression editing
- "Next run" column — a real computed date
- Plain-language description (`Every 15 minutes`)
- Run now / Stop / Start
- Run history, success and failure distinguished
- Cron syntax reference card

**Shared infrastructure**

- Session login, "remember me", rate limiting, CSRF
- CSP (`script-src 'self'`), `X-Frame-Options: DENY`
- Light / dark theme, stored on the account
- Bottom navigation on mobile, no horizontal scrolling

</td></tr>
</table>

---

## Cron syntax

```
┌───────────── minute        (0-59)
│ ┌─────────── hour          (0-23)
│ │ ┌───────── day of month  (1-31)
│ │ │ ┌─────── month         (1-12)
│ │ │ │ ┌───── day of week   (0-6, 0 = Sunday)
│ │ │ │ │
* * * * *
```

| Expression | Meaning |
|---|---|
| `* * * * *` | Every minute |
| `*/15 * * * *` | Every 15 minutes |
| `0 * * * *` | Every hour, on the hour |
| `0 3 * * *` | Every day at 03:00 |
| `30 2 * * 0` | Every Sunday at 02:30 |
| `0 9 * * 1` | Every Monday at 09:00 |
| `0 0 1 * *` | Midnight on the 1st of every month |
| `30 9-17/2 * * 1-5` | Weekdays at 09:30, 11:30, 13:30, 15:30, 17:30 |

Four operators are supported:

| Operator | Example | Meaning |
|---|---|---|
| `*` | `*` | Every value |
| `,` | `1,15` | The listed values |
| `-` | `9-17` | A range |
| `/` | `*/15`, `9-17/2` | A step (can be combined with a range) |

---

## Writing your own task

A task is a class that extends `Task` and implements three methods.

```php
<?php
namespace App\Tasks;

use PDO;

final class ExpireCouponsTask extends Task
{
    public static function label(): string
    {
        return 'Expired coupons';
    }

    public static function description(): string
    {
        return 'Deactivates coupons whose validity has expired.';
    }

    /**
     * The task itself.
     *
     * EVERYTHING YOU PRINT is recorded. The scheduler wraps the
     * handle() call in ob_start() / ob_get_clean() and writes the
     * captured text to task_runs.output. So there is no separate
     * "log this" API to learn: echo is enough.
     *
     * Write a sentence that SAYS what happened. "14 coupons
     * deactivated" tells you far more than "Done" six months later.
     *
     * If it throws, the run counts as FAILED: the error message is
     * appended to the output as "HATA: ..." and fail_count increases.
     */
    public function handle(array $payload, PDO $db): void
    {
        $days = (int) ($payload['days'] ?? 0);

        $stmt = $db->prepare(
            'UPDATE coupons SET active = 0
              WHERE active = 1 AND ends_at < (NOW() - INTERVAL :days DAY)'
        );
        $stmt->execute([':days' => $days]);

        printf('%d coupons deactivated.' . PHP_EOL, $stmt->rowCount());
    }
}
```

Then add its row, from the panel or directly in the database:

```sql
INSERT INTO scheduled_tasks
    (name, description, task_class, payload, expression, is_active, lock_timeout, created_at)
VALUES
    ('Expired coupons',
     'Deactivates coupons whose validity has expired.',
     'App\\Tasks\\ExpireCouponsTask',
     '{"days":0}',
     '0 4 * * *',
     1, 300, NOW());
```

**Three rules:**

1. **Keep tasks short.** Run long work in a [job queue](https://cilginyazilim.com/kutuphane/php-queue-worker), not here; let the scheduled task merely enqueue a job. Cron decides *when*; the queue provides durability.
2. **Set `lock_timeout` above the task's runtime.** Otherwise a still-running task is declared stuck and started a second time.
3. **Write meaningful output.** Everything you `echo`/`printf` lands in the history. Six months from now "Done" tells you nothing; "2,318 records deleted" does.

---

## Security: What Did We Close, and How?

| Vulnerability | Typical broken code | In this project |
|---|---|---|
| **Arbitrary class execution** | `(new $row['class'])->run()` | A class that doesn't extend `Task` is **never executed** |
| **Race condition (overlap)** | "Check first, then lock" | Check and write in a **single `UPDATE`**, verified with `rowCount()` |
| **A task locked forever** | A lock with no timeout | A lock older than `lock_timeout` seconds is treated as **invalid** |
| **Invalid cron expression** | Saving without validation | `CronExpression::isValid()` — invalid expressions never reach the database |
| **SQL injection** | `"... WHERE id = $id"` | All queries are prepared statements; `ATTR_EMULATE_PREPARES = false` |
| **Web access to CLI scripts** | An open `bin/` folder | Closed by `bin/.htaccess` **and** a `PHP_SAPI === 'cli'` check |
| **CSRF** | No hidden field | A token on every POST; `hash_equals()` |
| **XSS** | `echo $run['output']` | `e()` on the server; plus CSP `script-src 'self'` |
| **Password leakage** | `md5($password)` | `password_hash()` / `password_verify()` |
| **Brute force** | Unlimited attempts | Rate limiting per e-mail + IP via `login_attempts` |
| **Error leakage** | `display_errors=On` in production | `APP_DEBUG` is **derived from the environment** |
| **Unbounded history growth** | A log table nobody cleans | An indexed date column on `task_runs`; a sample cleanup task ships with the project |

---

## Installation

### Requirements

| | |
|---|---|
| PHP | 8.0 or newer (CLI access required) |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Web server | Apache (`mod_rewrite`) or Nginx |
| PHP extensions | `pdo_mysql`, `mbstring` |

### Steps

```bash
git clone https://github.com/CilginYazilim/scheduler-system.git
cd scheduler-system

mysql -u root -p < database.sql
cp .env.example .env        # Windows: copy .env.example .env
```

Open `http://localhost/scheduler-system/` · Log in with `admin@cilginyazilim.com` / `Admin1234`

Then set up the single cron line → [One cron line](#one-cron-line)

---

## Configuration

```env
APP_DEBUG=true          # delete this line: on locally, off in production
APP_URL=
APP_PRETTY_URLS=true

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=cy_scheduler
DB_USER=root
DB_PASS=
```

> **The timezone matters.** `app.timezone` in `config/config.php` (`Europe/Istanbul`) must match the MySQL server's timezone. If they differ, the task you scheduled for "03:00" runs at some other hour. To check, compare the output of `SELECT NOW();` with `date('Y-m-d H:i:s')`.

---

## File Structure

```
scheduler-system/
│
├── index.php                  Front controller — the SINGLE entry point
├── database.sql               Schema + 5 tasks + 21 run records
├── .env.example
│
├── bin/
│   ├── scheduler.php          ★ The single file cron calls
│   └── .htaccess              Closed to web access
│
├── app/
│   ├── Core/
│   │   ├── CronExpression.php ★ Parsing · isDue · nextRun · describe
│   │   ├── Scheduler.php      ★ Lock acquisition, execution, history writing
│   │   ├── Auth.php · Session.php · Csrf.php · RateLimiter.php
│   │   ├── Database.php       PDO (EMULATE_PREPARES = false)
│   │   ├── Env.php            .env reader + isLocalHost()
│   │   └── ...
│   │
│   ├── Tasks/
│   │   ├── Task.php           ★ Abstract base: handle() · label() · description()
│   │   ├── PruneLogsTask.php  Example: delete old log records
│   │   ├── HealthCheckTask.php Example: database/disk/permission checks
│   │   └── BackupTask.php     Example: CSV backup, keep the newest 5
│   │
│   ├── Http/Controllers/      Auth · Dashboard · Schedule · User
│   ├── Repositories/          ScheduleRepository · UserRepository · ActivityRepository
│   └── Support/helpers.php
│
├── storage/                   Backup and report output (closed to the web)
├── views/                     Layouts, task and history pages
├── assets/                    css · js · images
├── config/config.php
├── routes/web.php
└── docs/screenshots/
```

---

## How Does It Work?

```
crontab:  * * * * *  php bin/scheduler.php
                │
                ▼  (every minute)
      Scheduler::runDue()
                │
                ▼
      SELECT * FROM scheduled_tasks WHERE is_active = 1
                │
                ▼  for each task
        ┌───────────────────────────────────┐
        │ CronExpression($task['expression'])│
        │        ->isDue(now)                │
        └───────────────────────────────────┘
                │              │
             no │              │ yes
                ▼              ▼
              SKIP     ┌──────────────────────────────────┐
                       │ ATOMIC LOCK                      │
                       │ UPDATE scheduled_tasks           │
                       │    SET locked_at = NOW()         │
                       │  WHERE id = ?                    │
                       │    AND (locked_at IS NULL        │
                       │     OR  locked_at < NOW()        │
                       │         - INTERVAL timeout SEC)  │
                       └──────────────────────────────────┘
                                   │
                        rowCount() === 0 ?
                          │              │
                      yes │              │ no (the lock is ours)
                          ▼              ▼
                   SKIP (someone    Task::handle($payload, $db)
                    else is running)       │
                                          ├─ success   → last_status='success'
                                          │              run_count++
                                          │
                                          └─ exception → last_status='failed'
                                                         fail_count++
                                          │
                                          ▼
                                  a row in task_runs
                                  (status · duration(ms) · output)
                                          │
                                          ▼
                                  locked_at = NULL   ◄── lock released
```

---

## Database Schema

### `scheduled_tasks` — task definitions

| Column | Type | Purpose |
|---|---|---|
| `id` | INT UNSIGNED | Primary key |
| `name` · `description` | VARCHAR | Name and description shown in the panel |
| `task_class` | VARCHAR(190) | The class to run (`App\Tasks\PruneLogsTask`) |
| `payload` | TEXT | The task's parameters (JSON) |
| `expression` | VARCHAR(100) | Cron expression (`0 3 * * *`) |
| `is_active` | TINYINT(1) | If inactive, it won't run even when due |
| `locked_at` | DATETIME | Set while running; `NULL` = idle |
| `lock_timeout` | INT UNSIGNED | Seconds after which the lock is treated as invalid |
| `last_run_at` · `last_status` | DATETIME · ENUM | Last run time and its outcome |
| `run_count` · `fail_count` | INT UNSIGNED | Total runs and failures |

### `task_runs` — run history

| Column | Type | Purpose |
|---|---|---|
| `id` | BIGINT UNSIGNED | Primary key |
| `task_id` | INT UNSIGNED | Which task (`ON DELETE CASCADE`) |
| `status` | ENUM('success','failed') | Outcome |
| `duration_ms` | INT UNSIGNED | Duration — **an early warning signal** |
| `output` | TEXT | The text the task printed (captured from the output buffer), plus any error message |
| `ran_at` | DATETIME | When it ran (indexed) |

| Decision | Why |
|---|---|
| History in a **separate table** | `scheduled_tasks` is read every minute and must not bloat with history rows |
| Duration in **milliseconds** | A jump from 40 ms to 5,000 ms reveals degradation before an error occurs |
| `locked_at` on the task row, not a separate table | So taking the lock and updating the task is **one `UPDATE`**; a separate table would open a second race condition |
| `last_status` kept as a summary | So the list page doesn't query the history table for every row (N+1) |
| Counters (`run_count`) on the row | Same reason: a ready number instead of `COUNT(*)` |

---

## FAQ

<details>
<summary><b>My server has no cron — what can I do?</b></summary>

Three options:

1. **cPanel / Plesk**: they have a "Cron Jobs" section; put the command there.
2. **Windows**: define a Task Scheduler task that repeats every minute.
3. **An external trigger**: expose a protected web URL instead of `bin/scheduler.php` and call it every minute with a service like cron-job.org. In that case you **must** put a secret key in the URL; a publicly reachable address means anyone can trigger your tasks.
</details>

<details>
<summary><b>My task runs every minute even though I wrote `0 3 * * *`</b></summary>

Almost always a timezone mismatch. If PHP is on `Europe/Istanbul` and MySQL on `UTC`, `NOW()` is three hours behind and nothing lines up.

Compare `SELECT NOW();` with `php -r "echo date('Y-m-d H:i:s');"`. If they differ, fix MySQL's `time_zone` setting or align `app.timezone` in `config/config.php` with the server.
</details>

<details>
<summary><b>A task ran twice — isn't the lock working?</b></summary>

The lock is working; most likely `lock_timeout` is **shorter** than the task's runtime.

If the task takes 400 seconds but `lock_timeout` is 300, the lock is considered stale at second 300 and a second run begins. Tune it using the `duration_ms` values in the run history; at least twice the longest run is a good starting point.
</details>

<details>
<summary><b>Can I run a long job from here?</b></summary>

You can, but it isn't recommended. A scheduled task decides **when**; it provides no durability (retries, backoff, a failed-job box). A job that blows up inside cron is lost.

The right pattern: the scheduled task enqueues a job, and a worker runs it. See [Job Queue and Worker System](https://cilginyazilim.com/kutuphane/php-queue-worker) for the queue example.
</details>

<details>
<summary><b>The run history has grown huge</b></summary>

Expected: a task running every 15 minutes produces ~35,000 rows a year.

The project's `PruneLogsTask` exists exactly for this; add a similar cleanup task for `task_runs` and run it nightly. The `ran_at` column is indexed, so the delete query is fast.
</details>

<details>
<summary><b>Can I define a task that runs every second?</b></summary>

No — cron's smallest unit is a minute, and this scheduler works at minute resolution too.

If something must run more often than that, it isn't a "scheduled task" but a continuously running process. A queue worker is the right tool for that job.
</details>

---

## Going to Production

- [ ] Set `APP_DEBUG=false` in `.env` (or delete the line)
- [ ] Install the single cron line and add `--quiet`
- [ ] Verify PHP and MySQL are on **the same timezone**
- [ ] Set each task's `lock_timeout` above its longest run
- [ ] Verify `bin/` and `storage/` are not reachable from the browser (403)
- [ ] Add a cleanup task for `task_runs`
- [ ] Create a **non-root** database user
- [ ] Enforce HTTPS
- [ ] Change the demo account passwords, or delete the accounts

---

## Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| No task runs at all | Cron isn't installed | Check with `crontab -l` |
| Tasks run at the wrong hour | PHP and MySQL timezones differ | Align them |
| A task never runs but shows as "running" | The process crashed, the lock remains | It clears itself once `lock_timeout` passes; if urgent, set `locked_at = NULL` |
| A task runs twice | `lock_timeout` is shorter than the runtime | Raise the value |
| "Next run" is empty | The task is inactive | Press Start |
| The expression won't save | Invalid cron syntax | Check for five fields and correct operators |
| `bin/scheduler.php` returns 403 in a browser | By design | CLI scripts are closed to the web |
| Every URL returns 404 | `mod_rewrite` is off | Enable it, or set `APP_PRETTY_URLS=false` |

---

## Roadmap

- [ ] E-mail / webhook notification when a task fails
- [ ] A "new task" form in the panel (currently added via SQL)
- [ ] A run-duration chart (last 24 hours)
- [ ] Shorthand expressions like `@daily`, `@hourly`
- [ ] Task dependencies (don't run B until A finishes)

---

## Contributing

Open an [issue](https://github.com/CilginYazilim/scheduler-system/issues) for bug reports and suggestions.

## License

[MIT](LICENSE) — free to use in commercial projects too.

---

<div align="center">

**[Çılgın Yazılım](https://cilginyazilim.com)** · [Code Library](https://cilginyazilim.com/kutuphane) · [All Examples](https://github.com/CilginYazilim)

</div>
