# Değişiklik Günlüğü

Bu dosyanın biçimi [Keep a Changelog](https://keepachangelog.com/tr/1.1.0/)
kalıbını izler ve proje [Semantic Versioning](https://semver.org/lang/tr/)
kurallarına uyar.

---

## [1.1.0] — 2026-09-04

### Eklendi

- Kullanıcılar sayfasında filtreler **"Uygula"ya basmadan** çalışır:
  açılır listeler anında, arama kutusu 450 ms beklemeyle (her tuş
  vuruşunda istek gitmesin diye). Sayfa yenilendikten sonra imleç arama
  kutusunun sonuna geri konur. Ajax **kullanılmadı**: filtre ve sayfa
  numarası adres çubuğunda taşındığı için bağlantı paylaşılabiliyor, geri
  tuşu çalışıyor ve yenilenince aynı sonuç geliyor. JavaScript kapalıysa
  "Uygula" düğmesi görünür kalır ve form normal gönderilir — hiçbir işlev
  kaybolmaz.
- `.gitattributes`: satır sonları depoda her zaman LF olarak saklanır,
  ikili dosyalar (PNG) işaretlendi, Bootstrap ve jQuery `linguist-vendored`
  ile GitHub dil çubuğundan çıkarıldı. Bu dosya olmadan satır sonu
  davranışı her katkıcının `core.autocrlf` ayarına kalıyor ve tek bir
  boşluk değişmediği hâlde "dosyanın tamamı değişti" diyen commit'ler
  çıkıyordu.

### Değiştirildi

- **Ekran Görüntüleri bölümü yeniden yazıldı.** Görseller iki sütunlu bir
  markdown tablosunun hücrelerinde duruyordu; kütüphane vitrini README'yi
  makale olarak bastığında bu tablo satırları düz metne dönüşüyor ve sayfada
  `| Giriş | Kontrol Paneli |` `|---|---|` diye kırık satırlar görünüyordu.
  Her ekran görüntüsü artık kendi alt başlığı, bir açıklama paragrafı ve tam
  genişlikte tek bir görselle veriliyor — hem GitHub'da hem vitrinde düzgün
  görünüyor. (Aynı kalıp `audit-log` örneğinde kullanılıyor.)
- Depo adı `PHP-MySQL-Zamanlanmis-Gorevler-Cron-Kilit-Calisma-Gecmisi`
  yerine **`scheduler-system`** oldu; klon, ZIP, issue ve canlı demo
  adresleri buna göre güncellendi. GitHub eski adresi yenisine yönlendirir,
  eski bağlantılar kırılmaz.

### Kaldırıldı

- `views/errors/403.php` — ortak panel iskeletinden taşınmıştı ama bu
  projede rol tabanlı kısıt yok; hiçbir kod yolu bu görünümü basmıyordu.
  Yetkisiz istek girişe yönlendirilir, CSRF hatası panele döner.
- `config/config.php` içindeki `'locale' => 'tr_TR'` anahtarı. Hiçbir
  yerden okunmuyordu; tarih biçimlendirmesi `human_date()` ile elle yapılıyor.

### Güvenlik

- `.env.example` artık `APP_DEBUG=true` **ile gelmiyor**; satır yorumda.
  Dosyayı olduğu gibi kopyalayıp canlıya çıkan biri, açık bir hata yığınıyla
  dosya yollarını, tablo adlarını ve sorgularını sızdırıyordu. Satır yokken
  kararı `Env::isLocalHost()` verir: yerelde açık, gerçek bir alan adında
  kapalı. Yerelde elle açmak gerekmiyor.

### Düzeltildi

- README'lerin "Dosya Yapısı" bölümü `TaskRepository` diyordu; sınıfın
  gerçek adı `ScheduleRepository`.

---

## [1.0.0] — 2026-09-03

İlk yayın. Zamanlanmış Görevler (Scheduler), Çılgın Yazılım Kaynak Kütüphanesi'nde yayınlandı.

### Eklendi

- `CronExpression` sınıfı: ayrıştırma, doğrulama, sonraki çalışma ve insan diline çeviri
- `*`, `*/n`, `a-b`, `a,b,c` ve `a-b/n` operatörleri
- Sunucuda tek cron satırı; görevler veritabanından yönetiliyor
- Üst üste binmeyi engelleyen atomik kilit + görev başına zaman aşımı
- Çalışma geçmişi: durum, milisaniye cinsinden süre ve çıktı
- Çıktının `ob_start()` ile yakalanması — ayrı bir günlük API'si yok
- Görev başına etkin/pasif anahtarı ve "Şimdi çalıştır" düğmesi
- Komut satırı: `--list` `--run=<id>` `--quiet` `--help`
- Üç örnek görev: günlük temizliği, sağlık kontrolü, CSV yedeği
- Örnek veri: 5 görev + son 24 saate yayılmış 21 çalışma kaydı

**Ortak altyapı (bütün panelli örneklerde aynı)**

- Oturum girişi, "beni hatırla" jetonu ve giriş denemesi hız sınırı
- CSRF koruması (`hash_equals` ile karşılaştırma)
- Sertleştirilmiş oturum: `HttpOnly`, `SameSite`, girişte kimlik yenileme
- Güvenlik başlıkları: CSP (`script-src 'self'`), `X-Frame-Options: DENY`,
  `X-Content-Type-Options: nosniff`, `Referrer-Policy`
- Tüm sorgular hazır ifade; `ATTR_EMULATE_PREPARES = false`
- Sunucu tarafında sayfalama ve arama; sıralama sütunu beyaz listeden
- Açık / koyu tema, kullanıcı hesabına kayıtlı
- Mobilde alt navigasyon; sayfa gövdesinde yatay kaydırma yok
- Türkçe ve İngilizce belgeler, ekran görüntüleriyle
- Sıfır bağımlılık: Composer yok, npm yok, CDN yok

### Güvenlik

- `APP_DEBUG` **ortamdan türetiliyor**: `.env` dosyası olmadan canlıya
  alınsa bile hata yığını ziyaretçiye görünmez (`Env::isLocalHost()`)
- `json_encode()` çağrılarında `JSON_INVALID_UTF8_SUBSTITUTE`; bozuk tek
  bir bayt yanıtın tamamını yutmuyor
- Komut satırı betikleri hem `.htaccess` ile hem `PHP_SAPI` kontrolüyle
  web erişimine kapalı

### Düzeltildi

- Koyu temada tablo hücrelerinin kontrastı 1,10:1 idi (okunamıyordu).
  Bootstrap'in `--bs-table-color` değişkeni markanın metin rengine
  bağlandı; ölçülen kontrast **14,48:1**
- `--cy-primary` ve `--cy-surface-2` CSS değişkenleri hiçbir yerde
  tanımlı değildi; tanımsız değişken sessizce başarısız olduğu için aktif
  menü rengi ve mobil alt çubuk renksiz kalıyordu
- "Son İşlemler" listesi `id DESC` ile sıralanıyordu; başlık zamana işaret
  ettiği hâlde sıra tarihle uyuşmuyordu. Artık `created_at DESC, id DESC`

[1.1.0]: https://github.com/CilginYazilim/scheduler-system/releases/tag/v1.1.0
[1.0.0]: https://github.com/CilginYazilim/scheduler-system/releases/tag/v1.0.0
