-- =====================================================================
--  Zamanlanmış Görev (Scheduler) Sistemi – VERİTABANI KURULUM DOSYASI
--  cilginyazilim.com
-- ---------------------------------------------------------------------
--  KURULUM
--    1. phpMyAdmin → "İçe Aktar" → bu dosyayı seçin
--    2. Ya da komut satırından:
--         mysql -u root -p < database.sql
--
--  Dosya kendi veritabanını OLUŞTURUR; önce elle veritabanı açmanıza
--  gerek yoktur.
--
--  DİKKAT: DROP TABLE komutları vardır. Aynı isimli bir veritabanınız
--  varsa tabloları SİLER. Var olan bir sisteme uygularken bu bölümü
--  atlayın.
-- =====================================================================

-- BAĞLANTI KARAKTER KÜMESİ
-- ---------------------------------------------------------------
--  Bu satır olmadan "mysql -u root < database.sql" komutu, dosyayı
--  sunucunun VARSAYILAN karakter kümesiyle (çoğu Windows kurulumunda
--  latin1) okur. Sonuç sessiz bir bozulmadır: "GÜL" veritabanına
--  "GÃœL" olarak yazılır ve hata da vermez.
--
--  phpMyAdmin bunu kendisi ayarladığı için sorun oradan içe
--  aktarırken görülmez — bu da hatayı bulmayı zorlaştırır.
SET NAMES utf8mb4;

-- utf8mb4: Türkçe karakterlerin yanı sıra emoji de saklanabilir.
-- utf8mb4_unicode_ci: Büyük/küçük harf ve aksan duyarsız karşılaştırma.
CREATE DATABASE IF NOT EXISTS `cy_scheduler`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `cy_scheduler`;

-- Yabancı anahtar bağımlılığı olduğu için tabloları silmeden önce
-- yabancı anahtar denetimini kapatıyoruz. Aksi halde "users" tablosunu
-- silmeye çalışırken ona bağlı bir tablo yüzünden hata alırdık ve
-- dosyayı ikinci kez içe aktarmak imkânsız olurdu.
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_log`;
DROP TABLE IF EXISTS `remember_tokens`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;


-- ---------------------------------------------------------------
--  1) users – Uygulama kullanıcıları
-- ---------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,

  `name`          VARCHAR(150) NOT NULL,
  `surname`       VARCHAR(150) NOT NULL,

  -- 190 karakter: utf8mb4 + InnoDB'de bir sütunun UNIQUE indeks
  -- alabileceği güvenli üst sınırdır (eski MySQL sürümlerinde 767 bayt).
  `email`         VARCHAR(190) NOT NULL,

  -- password_hash() çıktısı. Bugün 60 karakter (bcrypt) ama ileride
  -- daha uzun algoritmalara geçilebilsin diye 255 bıraktık.
  -- ASLA düz parola saklanmaz.
  `password`      VARCHAR(255) NOT NULL,

  -- 0 = hesap pasif; giriş yapamaz.
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,

  -- Arayüz teması HESABA bağlıdır: kullanıcı hangi bilgisayardan
  -- girerse girsin kendi tercihini görür.
  `theme`         ENUM('light','dark') NOT NULL DEFAULT 'light',

  `last_login_at` DATETIME     NULL DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP    NULL DEFAULT NULL,

  PRIMARY KEY (`id`),

  -- BENZERSİZ E-POSTA: Aynı adresle iki hesap açılmasını veritabanı
  -- seviyesinde engeller. Uygulama da kontrol eder ama son söz
  -- burasıdır; iki istek aynı anda gelse bile çakışma olmaz.
  UNIQUE KEY `uk_users_email` (`email`),

  -- İNDEKSLER: SAYFALAMA için kritiktir.
  -- "ORDER BY id DESC LIMIT ... OFFSET ..." birincil anahtarı kullanır;
  -- ad/soyad aramaları ve durum filtresi de indekslenmiştir.
  KEY `idx_users_name`    (`name`),
  KEY `idx_users_surname` (`surname`),
  KEY `idx_users_active`  (`is_active`),
  KEY `idx_users_created` (`created_at`)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------
--  2) remember_tokens – "Beni hatırla" anahtarları
-- ---------------------------------------------------------------
--  ÇEREZDE NE VAR?   "selector:validator"
--  TABLODA NE VAR?   selector düz, validator'ın SHA-256 ÖZETİ
--
--  Validator'ı düz saklamıyoruz: veritabanı sızsa bile o özetlerden
--  çalışan bir çereze geri dönülemez. Parolayı neden özetliyorsak
--  aynı gerekçe geçerlidir.
CREATE TABLE `remember_tokens` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED NOT NULL,
  `selector`       CHAR(18)     NOT NULL,
  `validator_hash` CHAR(64)     NOT NULL,
  `expires_at`     DATETIME     NOT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_remember_selector` (`selector`),
  KEY `idx_remember_expires` (`expires_at`),

  -- ON DELETE CASCADE: Kullanıcı silinince anahtarları da silinir.
  CONSTRAINT `fk_remember_user`
      FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------
--  3) login_attempts – Kaba kuvvet (brute force) koruması
-- ---------------------------------------------------------------
--  Hatalı giriş denemeleri burada sayılır. Sayaç OTURUMDA değil
--  VERİTABANINDA tutulur; aksi halde saldırgan çerezini silerek
--  sayacı sıfırlayabilirdi.
CREATE TABLE `login_attempts` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

  -- E-posta + IP birleşiminin SHA-256 özeti. Düz e-posta yazsaydık,
  -- veritabanı sızdığında "hangi hesaplara saldırıldı" bilgisi de sızardı.
  `identifier`   CHAR(64)     NOT NULL,

  -- 45 karakter: IPv6 adresinin en uzun metin biçimine yeter.
  `ip`           VARCHAR(45)  NOT NULL DEFAULT '',
  `attempted_at` DATETIME     NOT NULL,

  PRIMARY KEY (`id`),
  -- Sorgu her zaman "şu anahtar için son X saniyedeki denemeler"
  -- biçiminde olduğu için bileşik indeks ideal.
  KEY `idx_attempts_lookup` (`identifier`, `attempted_at`)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------
--  4) activity_log – İşlem günlüğü (audit log)
-- ---------------------------------------------------------------
CREATE TABLE `activity_log` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

  -- NULL olabilir: hatalı giriş denemesinde kullanıcı bilinmez.
  `user_id`     INT UNSIGNED NULL DEFAULT NULL,

  `action`      VARCHAR(40)  NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `ip`          VARCHAR(45)  NOT NULL DEFAULT '',
  `created_at`  DATETIME     NOT NULL,

  PRIMARY KEY (`id`),
  KEY `idx_log_user`    (`user_id`),
  KEY `idx_log_created` (`created_at`),

  -- ON DELETE SET NULL: Kullanıcı silinse bile günlük satırı KALIR,
  -- yalnızca kime ait olduğu bilgisi boşalır. Günlük silinmemelidir.
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`)
      REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- ===============================================================
--  DEMO VERİLER
-- ---------------------------------------------------------------
--  GİRİŞ BİLGİLERİ
--    Yönetici  : admin@cilginyazilim.com / Admin1234
--    Kullanıcı : demo@cilginyazilim.com  / Demo1234
--    Diğer örnek kullanıcıların tamamı   : Demo1234
--
--  !!! CANLI SUNUCUYA ALIRKEN BU PAROLALARI MUTLAKA DEĞİŞTİRİN !!!
--
--  Parolalar bcrypt ile özetlenmiştir (password_hash / PASSWORD_DEFAULT).
--  Özet geri çevrilemez; veritabanı sızsa bile parolalar okunamaz.
--
--  NEDEN 51 KULLANICI?
--  Sayfalamayı gerçekten görebilmek için. 20'şer kayıtla 3 sayfa
--  oluşur; sayfa boyutunu 10'a düşürürseniz 6 sayfa çıkar ve
--  sayfa numaralarındaki "…" kısaltmasını da görebilirsiniz.
-- ===============================================================

SET @demo_pass  = '$2y$10$Pum/vll0wIHFZF4scJXJTubeqAJSc/lk6rmT8ysG3NEpWXqsdSdua'; -- Demo1234
SET @admin_pass = '$2y$10$3/.dKkIFNGVfVblONMvs.uJhs/7hp4Ivymrl0XxNrG5RnpF8I3nL6'; -- Admin1234

INSERT INTO `users` (`id`, `name`, `surname`, `email`, `password`, `is_active`, `created_at`)
VALUES
(1, 'Sistem', 'Yöneticisi', 'admin@cilginyazilim.com', @admin_pass, 1, '2025-01-01 09:00:00'),
(2, 'Demo', 'Kullanıcı', 'demo@cilginyazilim.com', @demo_pass, 1, '2025-01-01 09:05:00');

-- Sayfalamayı denemek için örnek kullanıcılar.
-- Birkaçı bilerek PASİF bırakılmıştır; durum filtresini deneyebilirsiniz.
INSERT INTO `users` (`id`, `name`, `surname`, `email`, `password`, `is_active`, `created_at`)
VALUES
(3, 'Evren', 'ÇILGIN', 'evren.cilgin@ornek.com', @demo_pass, 1, '2025-01-06 19:34:27'),
(4, 'Taha', 'BAYAR', 'taha.bayar@ornek.com', @demo_pass, 1, '2025-01-07 08:42:28'),
(5, 'Zeynep', 'TURAN', 'zeynep.turan@ornek.com', @demo_pass, 1, '2025-01-08 10:59:56'),
(6, 'Mustafa', 'YILMAZ', 'mustafa.yilmaz@ornek.com', @demo_pass, 1, '2025-01-08 18:44:32'),
(7, 'Elif', 'KAYA', 'elif.kaya@ornek.com', @demo_pass, 1, '2025-01-09 17:47:28'),
(8, 'Ahmet', 'DEMİR', 'ahmet.demir@ornek.com', @demo_pass, 1, '2025-01-11 11:49:05'),
(9, 'Ayşe', 'ŞAHİN', 'ayse.sahin@ornek.com', @demo_pass, 1, '2025-01-12 21:17:02'),
(10, 'Mehmet', 'ÇELİK', 'mehmet.celik@ornek.com', @demo_pass, 1, '2025-01-14 04:24:09'),
(11, 'Fatma', 'YILDIZ', 'fatma.yildiz@ornek.com', @demo_pass, 0, '2025-01-15 23:58:29'),
(12, 'Emre', 'YILDIRIM', 'emre.yildirim@ornek.com', @demo_pass, 1, '2025-01-16 16:30:24'),
(13, 'Selin', 'ÖZTÜRK', 'selin.ozturk@ornek.com', @demo_pass, 1, '2025-01-17 17:06:42'),
(14, 'Burak', 'AYDIN', 'burak.aydin@ornek.com', @demo_pass, 1, '2025-01-17 18:08:06'),
(15, 'Merve', 'ÖZDEMİR', 'merve.ozdemir@ornek.com', @demo_pass, 1, '2025-01-19 01:30:32'),
(16, 'Onur', 'ARSLAN', 'onur.arslan@ornek.com', @demo_pass, 1, '2025-01-19 20:00:51'),
(17, 'Ceren', 'DOĞAN', 'ceren.dogan@ornek.com', @demo_pass, 1, '2025-01-20 14:09:31'),
(18, 'Kaan', 'KILIÇ', 'kaan.kilic@ornek.com', @demo_pass, 1, '2025-01-20 22:05:15'),
(19, 'Büşra', 'ASLAN', 'busra.aslan@ornek.com', @demo_pass, 1, '2025-01-21 08:36:59'),
(20, 'Serkan', 'ÇETİN', 'serkan.cetin@ornek.com', @demo_pass, 1, '2025-01-22 16:06:12'),
(21, 'Gizem', 'KARA', 'gizem.kara@ornek.com', @demo_pass, 1, '2025-01-24 10:30:31'),
(22, 'Barış', 'KOÇ', 'baris.koc@ornek.com', @demo_pass, 1, '2025-01-25 07:19:52'),
(23, 'Deniz', 'KURT', 'deniz.kurt@ornek.com', @demo_pass, 1, '2025-01-26 01:28:52'),
(24, 'Hakan', 'ÖZKAN', 'hakan.ozkan@ornek.com', @demo_pass, 1, '2025-01-27 19:52:10'),
(25, 'İrem', 'ŞİMŞEK', 'irem.simsek@ornek.com', @demo_pass, 1, '2025-01-29 12:43:32'),
(26, 'Yusuf', 'POLAT', 'yusuf.polat@ornek.com', @demo_pass, 1, '2025-01-29 20:10:46'),
(27, 'Melis', 'ÖZER', 'melis.ozer@ornek.com', @demo_pass, 1, '2025-01-30 22:06:37'),
(28, 'Cem', 'KORKMAZ', 'cem.korkmaz@ornek.com', @demo_pass, 1, '2025-01-31 03:44:01'),
(29, 'Esra', 'ÇAKIR', 'esra.cakir@ornek.com', @demo_pass, 0, '2025-01-31 18:25:27'),
(30, 'Volkan', 'ERDOĞAN', 'volkan.erdogan@ornek.com', @demo_pass, 1, '2025-02-01 08:14:52'),
(31, 'Şeyma', 'GÜNEŞ', 'seyma.gunes@ornek.com', @demo_pass, 1, '2025-02-01 14:27:09'),
(32, 'Uğur', 'AKSOY', 'ugur.aksoy@ornek.com', @demo_pass, 1, '2025-02-03 03:12:55'),
(33, 'Pınar', 'BULUT', 'pinar.bulut@ornek.com', @demo_pass, 1, '2025-02-04 20:02:24'),
(34, 'Tolga', 'TAŞ', 'tolga.tas@ornek.com', @demo_pass, 1, '2025-02-04 21:02:35'),
(35, 'Nazlı', 'KAPLAN', 'nazli.kaplan@ornek.com', @demo_pass, 1, '2025-02-06 16:07:07'),
(36, 'Görkem', 'SOYLU', 'gorkem.soylu@ornek.com', @demo_pass, 1, '2025-02-08 01:23:35'),
(37, 'Damla', 'ATEŞ', 'damla.ates@ornek.com', @demo_pass, 1, '2025-02-09 07:56:33'),
(38, 'Berk', 'GÜLER', 'berk.guler@ornek.com', @demo_pass, 1, '2025-02-10 02:16:27'),
(39, 'Sude', 'BOZKURT', 'sude.bozkurt@ornek.com', @demo_pass, 1, '2025-02-10 18:54:39'),
(40, 'Alper', 'TEKİN', 'alper.tekin@ornek.com', @demo_pass, 1, '2025-02-11 10:55:00'),
(41, 'Ebru', 'ACAR', 'ebru.acar@ornek.com', @demo_pass, 1, '2025-02-13 09:17:40'),
(42, 'Sinan', 'BARAN', 'sinan.baran@ornek.com', @demo_pass, 1, '2025-02-15 08:26:15'),
(43, 'Aslı', 'SEZER', 'asli.sezer@ornek.com', @demo_pass, 1, '2025-02-16 06:25:42'),
(44, 'Furkan', 'KOCA', 'furkan.koca@ornek.com', @demo_pass, 0, '2025-02-17 21:37:35'),
(45, 'Nesrin', 'UZUN', 'nesrin.uzun@ornek.com', @demo_pass, 1, '2025-02-18 17:36:38'),
(46, 'Okan', 'AVCI', 'okan.avci@ornek.com', @demo_pass, 1, '2025-02-19 06:17:27'),
(47, 'Tuğçe', 'KESKİN', 'tugce.keskin@ornek.com', @demo_pass, 1, '2025-02-20 05:21:28'),
(48, 'Murat', 'ÜNAL', 'murat.unal@ornek.com', @demo_pass, 1, '2025-02-21 08:10:22'),
(49, 'Yasemin', 'GÜL', 'yasemin.gul@ornek.com', @demo_pass, 1, '2025-02-22 02:55:23'),
(50, 'Halil', 'DURMAZ', 'halil.durmaz@ornek.com', @demo_pass, 1, '2025-02-22 18:23:50'),
(51, 'Beyza', 'SARI', 'beyza.sari@ornek.com', @demo_pass, 1, '2025-02-23 10:36:41');


-- ---------------------------------------------------------------
--  Örnek işlem günlüğü
-- ---------------------------------------------------------------
INSERT INTO `activity_log` (`user_id`, `action`, `description`, `ip`, `created_at`) VALUES
(1, 'login',            'Panele giriş yapıldı.', '127.0.0.1', NOW() - INTERVAL 5 MINUTE),
(2, 'login',            'Panele giriş yapıldı.', '127.0.0.1', NOW() - INTERVAL 5 HOUR),
(1, 'password_changed', 'Parola değiştirildi.',  '127.0.0.1', NOW() - INTERVAL 3 DAY);



-- ===============================================================
--  PROJEYE ÖZEL TABLOLAR
-- ===============================================================

-- Dosyanın ikinci kez içe aktarılabilmesi için önce siliyoruz.
-- Sıra önemlidir: task_runs, scheduled_tasks'a bağlıdır.
DROP TABLE IF EXISTS `task_runs`;
DROP TABLE IF EXISTS `scheduled_tasks`;

-- ---------------------------------------------------------------
--  scheduled_tasks – Görev tanımları
-- ---------------------------------------------------------------
--  ZAMANLAMA BİLGİSİ NEDEN VERİTABANINDA?
--  Klasik yöntemde her görev için sunucuya ayrı bir cron satırı
--  yazılır. Bunun üç sorunu vardır:
--    - Bilgi kodun DIŞINDA, sunucu ayarlarında durur
--    - Sürüm kontrolüne girmez; depoya bakarak anlaşılamaz
--    - Yeni ortama taşırken elle kurulur, biri unutulur
--
--  Burada sunucuya TEK bir cron satırı yazılır ve gerisi
--  uygulamanın parçası olur.
-- ---------------------------------------------------------------
CREATE TABLE `scheduled_tasks` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,

  `name`         VARCHAR(150) NOT NULL,
  `description`  VARCHAR(255) NOT NULL DEFAULT '',

  -- Calistirilacak sinif; sutunda "App\Tasks\PruneLogsTask" durur.
  --
  -- DIKKAT: Asagidaki INSERT satirlarinda ters bolu CIFT yazilir.
  -- MySQL, metin icindeki tek ters boluyu kacis karakteri sayar ve
  -- sessizce yutar; sonuc "AppTasksPruneLogsTask" olur, sinif
  -- bulunamaz ve gorev her calistiginda hata verir. Kurulumda en
  -- sinsi tuzaklardan biridir.
  `task_class`   VARCHAR(190) NOT NULL,

  -- Göreve özel ayarlar (JSON). Saklama süresi, kaç yedek
  -- tutulacağı gibi değerler koda gömülmek yerine buradan gelir.
  `payload`      TEXT         NULL DEFAULT NULL,

  -- Cron ifadesi: "0 3 * * *" veya "@daily"
  `expression`   VARCHAR(100) NOT NULL DEFAULT '@daily',

  -- 0 = durduruldu. SİLMEK YERİNE PASİFLEŞTİRMEK, görevin
  -- ayarlarını ve geçmişini korur.
  `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,

  -- ÇAKIŞMA KİLİDİ
  -- Bir görev 3 dakika sürüyorsa ve "her dakika" çalışacaksa,
  -- 2. dakikada ikinci bir kopya başlar ve aynı tabloya yazan iki
  -- kopya veriyi bozar. Görev başlarken bu alan dolar, bitince
  -- boşalır.
  `locked_at`    DATETIME     NULL DEFAULT NULL,

  -- Kilidin ÖMRÜ (saniye). Görev çökerse kilit sonsuza kadar
  -- kalmasın diye, bu süreden eski kilitler geçersiz sayılır.
  -- DEĞER, GÖREVİN EN UZUN ÇALIŞMA SÜRESİNDEN UZUN OLMALIDIR;
  -- kısa verirseniz hâlâ çalışan bir görevin üzerine ikincisi başlar.
  `lock_timeout` INT UNSIGNED NOT NULL DEFAULT 3600,

  -- Son durum ve sayaçlar: panelde tek bakışta sağlık göstergesi.
  `last_run_at`  DATETIME     NULL DEFAULT NULL,
  `last_status`  ENUM('success','failed') NULL DEFAULT NULL,
  `run_count`    INT UNSIGNED NOT NULL DEFAULT 0,
  `fail_count`   INT UNSIGNED NOT NULL DEFAULT 0,

  `created_at`   DATETIME     NOT NULL,

  PRIMARY KEY (`id`),

  -- Zamanlayıcı dakikada bir "etkin görevleri" okur; küçük ama
  -- sürekli çalışan bir sorgudur.
  KEY `idx_task_active` (`is_active`)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------
--  task_runs – Çalışma geçmişi
-- ---------------------------------------------------------------
--  GEÇMİŞ OLMADAN ZAMANLAYICI KÖRDÜR. "Dün gece yedek alındı mı?"
--  sorusunun yanıtı burada durur.
--
--  Süreyi de kaydediyoruz: bir görevin giderek yavaşladığını
--  ancak böyle fark edersiniz. 30 günden eski kayıtlar
--  kendiliğinden budanır (bkz. Scheduler::record).
-- ---------------------------------------------------------------
CREATE TABLE `task_runs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id`     INT UNSIGNED NULL DEFAULT NULL,

  `status`      ENUM('success','failed') NOT NULL,
  `duration_ms` INT UNSIGNED NOT NULL DEFAULT 0,

  -- Görevin echo ile yazdığı her şey. "Ne yaptı?" sorusunun yanıtı.
  `output`      TEXT         NULL DEFAULT NULL,

  `ran_at`      DATETIME     NOT NULL,

  PRIMARY KEY (`id`),
  KEY `idx_run_task` (`task_id`, `id`),
  KEY `idx_run_time` (`ran_at`),

  -- ON DELETE SET NULL: Görev tanımı silinse bile geçmiş KALIR;
  -- yalnızca hangi göreve ait olduğu bilgisi boşalır.
  CONSTRAINT `fk_run_task` FOREIGN KEY (`task_id`)
      REFERENCES `scheduled_tasks` (`id`) ON DELETE SET NULL
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------
--  ÖRNEK GÖREVLER
-- ---------------------------------------------------------------
--  Üçü de gerçekten çalışır. Denemek için:
--      php bin/scheduler.php --list
--      php bin/scheduler.php --run=1
-- ---------------------------------------------------------------
INSERT INTO `scheduled_tasks`
    (`id`, `name`, `description`, `task_class`, `payload`, `expression`,
     `is_active`, `lock_timeout`, `last_run_at`, `last_status`,
     `run_count`, `fail_count`, `created_at`)
VALUES
(1, 'Günlük temizliği',
 '90 günden eski işlem günlüğü kayıtlarını siler.',
 'App\\Tasks\\PruneLogsTask',
 '{"days":90}',
 '0 3 * * *',            -- her gece 03:00
 1, 600, NOW() - INTERVAL 4 HOUR, 'success', 128, 0, NOW() - INTERVAL 130 DAY),

(2, 'Sağlık kontrolü',
 'Veritabanı, disk alanı ve yazma izinlerini denetler.',
 'App\\Tasks\\HealthCheckTask',
 '{"min_free_mb":500}',
 '*/15 * * * *',         -- her 15 dakikada bir
 1, 300, NOW() - INTERVAL 6 MINUTE, 'success', 12480, 37, NOW() - INTERVAL 130 DAY),

(3, 'Kullanıcı yedeği',
 'Kullanıcı tablosunu CSV olarak dışa aktarır, en yeni 5 dosyayı saklar.',
 'App\\Tasks\\BackupTask',
 '{"keep":5}',
 '30 2 * * 0',           -- her Pazar 02:30
 1, 3600, NOW() - INTERVAL 2 DAY, 'failed', 18, 1, NOW() - INTERVAL 130 DAY),

-- Bilerek PASİF bırakıldı: listedeki "Etkin/Pasif" anahtarını ve
-- "etkin görev" sayacının pasifleri saymadığını görebilmeniz için.
-- Zamanı gelse bile zamanlayıcı pasif görevi çalıştırmaz.
(4, 'Haftalık özet e-postası',
 'Yöneticilere haftanın kullanıcı ve hata özetini gönderir.',
 'App\\Tasks\\HealthCheckTask',
 '{"min_free_mb":500}',
 '0 9 * * 1',            -- her Pazartesi 09:00
 0, 300, NOW() - INTERVAL 9 DAY, 'success', 6, 0, NOW() - INTERVAL 60 DAY),

-- Sık çalışan bir görev: "Çalışma Geçmişi" sayfasının son 24 saatte
-- dolu görünmesini bu sağlar.
(5, 'Oturum çöpü toplama',
 'Süresi dolmuş oturum ve "beni hatırla" jetonlarını siler.',
 'App\\Tasks\\PruneLogsTask',
 '{"days":30}',
 '0 * * * *',            -- her saat başı
 1, 300, NOW() - INTERVAL 25 MINUTE, 'success', 3120, 4, NOW() - INTERVAL 130 DAY);

ALTER TABLE `scheduled_tasks` AUTO_INCREMENT = 11;


-- ===============================================================
--  ÖRNEK ÇALIŞMA GEÇMİŞİ
-- ---------------------------------------------------------------
--  Kontrol panelindeki "ÇALIŞMA (24 SAAT)" ve "HATA (24 SAAT)"
--  sayaçları bu tablodan gelir. Boş bırakılırsa panel sıfır gösterir
--  ve zamanlayıcının ne işe yaradığı hiç anlaşılmaz.
--
--  Listede bilerek HEM başarılı HEM başarısız çalışmalar var:
--    - başarılı satırlar ne üretildiğini yazar (çıktı sütunu)
--    - başarısız satırlar okunabilir bir hata mesajı taşır
--    - süreler gerçekçi biçimde değişir (6 ms ile 4,2 sn arası)
--
--  ZAMANLAR GÖRELİ: "NOW() - INTERVAL n MINUTE". Dosya ne zaman
--  yüklenirse yüklensin geçmiş "son 24 saat" içinde kalır ve
--  paneldeki 24 saatlik sayaçlar ilk açılışta doluyu gösterir.
-- ===============================================================

INSERT INTO `task_runs` (`task_id`, `status`, `duration_ms`, `output`, `ran_at`)
VALUES
-- Sağlık kontrolü — her 15 dakikada bir (son 3 saat)
(2, 'success',   41, 'Veritabanı: bağlı · Disk: 18,4 GB boş · storage/ yazılabilir', NOW() - INTERVAL 6 MINUTE),
(2, 'success',   38, 'Veritabanı: bağlı · Disk: 18,4 GB boş · storage/ yazılabilir', NOW() - INTERVAL 21 MINUTE),
(2, 'success',   52, 'Veritabanı: bağlı · Disk: 18,4 GB boş · storage/ yazılabilir', NOW() - INTERVAL 36 MINUTE),
(2, 'failed',  5031, 'Disk alanı eşiğin altına indi: 412 MB (asgari 500 MB).',       NOW() - INTERVAL 51 MINUTE),
(2, 'success',   44, 'Veritabanı: bağlı · Disk: 19,1 GB boş · storage/ yazılabilir', NOW() - INTERVAL 66 MINUTE),
(2, 'success',   39, 'Veritabanı: bağlı · Disk: 19,1 GB boş · storage/ yazılabilir', NOW() - INTERVAL 81 MINUTE),
(2, 'success',   47, 'Veritabanı: bağlı · Disk: 19,1 GB boş · storage/ yazılabilir', NOW() - INTERVAL 96 MINUTE),
(2, 'success',   40, 'Veritabanı: bağlı · Disk: 19,1 GB boş · storage/ yazılabilir', NOW() - INTERVAL 111 MINUTE),
(2, 'success',   43, 'Veritabanı: bağlı · Disk: 19,2 GB boş · storage/ yazılabilir', NOW() - INTERVAL 126 MINUTE),
(2, 'success',   45, 'Veritabanı: bağlı · Disk: 19,2 GB boş · storage/ yazılabilir', NOW() - INTERVAL 141 MINUTE),

-- Oturum çöpü toplama — her saat başı
(5, 'success',  118, '14 süresi dolmuş oturum, 3 "beni hatırla" jetonu silindi.', NOW() - INTERVAL 25 MINUTE),
(5, 'success',   96, '9 süresi dolmuş oturum silindi.',                           NOW() - INTERVAL 85 MINUTE),
(5, 'success',  104, '11 süresi dolmuş oturum, 1 "beni hatırla" jetonu silindi.', NOW() - INTERVAL 145 MINUTE),
(5, 'failed',  4204, 'Kilit alınamadı: görev hâlâ çalışıyor olabilir (lock_timeout 300 sn).', NOW() - INTERVAL 205 MINUTE),
(5, 'success',   99, '7 süresi dolmuş oturum silindi.',                           NOW() - INTERVAL 265 MINUTE),

-- Günlük temizliği — her gece 03:00
(1, 'success', 1842, '90 günden eski 2.318 günlük kaydı silindi.', NOW() - INTERVAL 4 HOUR),
(1, 'success', 1615, '90 günden eski 1.974 günlük kaydı silindi.', NOW() - INTERVAL 28 HOUR),
(1, 'success', 1733, '90 günden eski 2.106 günlük kaydı silindi.', NOW() - INTERVAL 52 HOUR),

-- Kullanıcı yedeği — her Pazar 02:30; son çalışmada diske yazamadı
(3, 'failed',   612, 'storage/backups/ yazılabilir değil (izin reddedildi).', NOW() - INTERVAL 2 DAY),
(3, 'success', 2470, 'users-2026-02-15.csv üretildi (51 satır); 5 dosya saklandı.', NOW() - INTERVAL 9 DAY),

-- Haftalık özet — görev pasife alınmadan önceki son çalışması
(4, 'success',  756, 'Haftalık özet 2 yöneticiye gönderildi.', NOW() - INTERVAL 9 DAY);


-- ---------------------------------------------------------------
--  DENEMEK İÇİN
-- ---------------------------------------------------------------
--      php bin/scheduler.php --list     hangi görev ne zaman çalışacak
--      php bin/scheduler.php            zamanı gelenleri çalıştır
--  Panelden "Şimdi çalıştır" düğmesiyle de tek bir görevi tetikleyip
--  sonucunu Çalışma Geçmişi sayfasında görebilirsiniz.
