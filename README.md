# Künye

KVKK (6698 sayılı Kişisel Verilerin Korunması Kanunu) uyum aracı. Kişisel veri işleme envanterini, aydınlatma ve açık rıza metinlerini, ilgili kişi başvurularını ve saklama-imha sürecini tek yerde tutar.

PHP 8.3 + MariaDB ile yazıldı. Framework, Composer bağımlılığı ve CDN yok. Ubuntu Server 24.04 üzerinde tek komutla kurulur.

![PHP](https://img.shields.io/badge/PHP-8.3-777bb4) ![MariaDB](https://img.shields.io/badge/MariaDB-10.11-003545) ![Ubuntu](https://img.shields.io/badge/Ubuntu-24.04-e95420) [![Lisans](https://img.shields.io/badge/lisans-MIT-0f766e)](LICENSE)

## Ne yapar

**İşleme envanteri**
- Faaliyet kaydı: amaç, ilgili kişi grupları, veri kategorileri, hukuki sebep (m.5 / m.6), saklama süresi, sistemler, alıcılar, tedbirler.
- Özel nitelikli veri m.5 sebebine, normal veri m.6/3 sebebine dayandırılamaz. Bu kural veritabanında tetikleyiciyle uygulanır.
- Eksik faaliyet yürürlüğe alınamaz. Yürürlükteki faaliyet silinemez.
- Gözden geçirme tarihi takibi.
- VERBİS düzeninde CSV dışa aktarım ve yazdırılabilir envanter.

**Alıcılar ve yurt dışı aktarım**
- Yurt içi / yurt dışı alıcı, veri işleme sözleşmesi takibi.
- Yurt dışı alıcıda m.9 dayanağı zorunlu. Standart sözleşmenin Kurul'a 5 iş günü içinde bildirilmesi takip edilir; süre geçerse kritik eksik olarak görünür.

**Aydınlatma ve açık rıza metinleri**
- Metin, envanterdeki faaliyetlerden üretilir (m.10 unsurları).
- Akış: taslak → onaya sunma → onay. Sunan kişi kendi metnini onaylayamaz.
- Onaylanan sürüm SHA-256 ile mühürlenir ve değiştirilemez. Değişiklik için yeni sürüm açılır.
- Onaydan sonra bağlı faaliyet değişirse metin "güncel değil" olarak işaretlenir.
- Onaylı metin `/p/KOD` adresinde herkese açık yayımlanabilir.

**İlgili kişi başvuruları (m.11, m.13)**
- 30 günlük yanıt süresi, kalan gün ve gecikme takibi.
- Kimlik doğrulanmadan kabul yanıtı verilemez. Ret veya kısmi kabulde gerekçe zorunlu.
- Zaman çizelgesi değiştirilemez. Yanıt yazısı yazdırılabilir.

**Saklama ve imha**
- Periyodik imha takvimi (en fazla 6 ay arayla) ve başvuru üzerine imha.
- İmha tutanağı. Tamamlanan imha kaydı değiştirilemez ve silinemez.
- Saklama ve imha politikası envanterden üretilir.

**Diğer**
- Panelde 0–100 arası uyum skoru ve önem sırasına göre eksik listesi.
- Roller: yönetici, düzenleyici, onaylayıcı, izleyici.
- TOTP ile iki adımlı doğrulama (zorunlu tutulabilir).
- Değiştirilemez denetim izi.

## Kurulum

Temiz bir Ubuntu Server 24.04 üzerinde, depo klasöründen:

```bash
sudo ./deploy/install.sh --domain kunye.kurum.local --admin-email ben@kurum.local
```

Betik şunları yapar: Nginx, PHP-FPM 8.3 ve MariaDB'yi kurar; kodu `/opt/kunye` altına koyar; veritabanını ve iki hesabı açar (`kunye_migrate`, `kunye_app`); migration'ları uygular; kendinden imzalı TLS sertifikası üretir; gece yedeği için systemd zamanlayıcısını açar. Tekrar çalıştırmak güvenlidir; yalnızca kodu günceller ve bekleyen migration'ları uygular.

Seçenekler:

| Seçenek | Açıklama |
|---|---|
| `--domain ADI` | Nginx `server_name` |
| `--admin-email E` | İlk yönetici hesabı |
| `--admin-name "AD"` | İlk yöneticinin adı |
| `--demo` | Yönetici yerine demo verisi yükler |
| `--no-tls` | Yalnızca HTTP |
| `--no-firewall` | UFW'ye dokunmaz |

Kurulum sonrası:

| Yol | İçerik |
|---|---|
| `/etc/kunye/config.php` | Veritabanı ayarları |
| `/var/backups/kunye` | Gece yedekleri (14 gün) |
| `/opt/kunye` | Uygulama kodu (root'a ait, uygulama kullanıcısı yazamaz) |

Gerçek bir alan adı varsa sertifika için: `sudo certbot --nginx -d alan.adi`

Yeni kullanıcı:

```bash
sudo -u kunye php /opt/kunye/bin/create-user.php e-posta "Ad Soyad" editor
```

Roller: `admin`, `editor`, `approver`, `viewer`.

## Demo

`--demo` ile kurulursa "Örnek Lojistik A.Ş." verisi yüklenir: 8 faaliyet, 8 alıcı, 5 metin, 5 başvuru, 3 imha kaydı. Bazı eksikler bilerek bırakıldı (bildirilmemiş standart sözleşme, süresi geçmiş başvuru, onaydan sonra değişen faaliyet), panelde nasıl göründüklerini görmek için.

| E-posta | Rol |
|---|---|
| admin@ornek-lojistik.test | yönetici |
| ayse@ornek-lojistik.test | düzenleyici |
| mehmet@ornek-lojistik.test | onaylayıcı |
| denetci@ornek-lojistik.test | izleyici |

Parola hepsi için `demo-parola-2026`.

## Yedekten geri dönüş

```bash
cd /var/backups/kunye/YYYYMMDD-HHMMSS
sha256sum -c SHA256SUMS
gunzip -c kunye.sql.gz | sudo mariadb kunye
```

Döküm tetikleyicileri de içerir.

## Testler

Testler gerçek bir MariaDB veritabanında çalışır. Test veritabanını açın:

```sql
CREATE DATABASE kunye_test CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
CREATE USER 'kunye_test_migrate'@'127.0.0.1' IDENTIFIED BY 'migrate-test-pass';
GRANT CREATE, ALTER, DROP, INDEX, REFERENCES, TRIGGER, SELECT, INSERT, UPDATE, DELETE ON kunye_test.* TO 'kunye_test_migrate'@'127.0.0.1';
CREATE USER 'kunye_test_app'@'127.0.0.1' IDENTIFIED BY 'app-test-pass';
GRANT SELECT, INSERT, UPDATE, DELETE ON kunye_test.* TO 'kunye_test_app'@'127.0.0.1';
```

Çalıştırın:

```bash
KUNYE_CONFIG=tests/config.test.php php tests/run.php
```

121 test: şema ve tetikleyiciler, metin onay akışı, başvuru süreleri, imha, uyum skoru, denetim izi, CSV formül kaçışı, TOTP ve tüm sayfaların açılması. GitHub Actions her push'ta testleri ve kurulum betiğini çalıştırır.

## Klasörler

```
bin/         migrate, create-user, seed-demo
database/    migration'lar (tablolar, tetikleyiciler, başvuru listeleri)
deploy/      install.sh, backup.sh, nginx, php-fpm, systemd
public/      index.php ve statik dosyalar
src/         alan sınıfları ve route'lar
templates/   sayfa şablonları
tests/       entegrasyon testleri
```

## Güvenlik

- Uygulama hesabı veritabanında yalnızca SELECT/INSERT/UPDATE/DELETE yetkisine sahip; şemayı ve tetikleyicileri değiştiremez.
- İş kuralları veritabanı tetikleyicilerinde. Uygulama atlatılsa bile onaylı metin, kapanmış başvuru, tamamlanmış imha ve denetim izi değiştirilemez.
- Sıkı CSP (satır içi script ve stil yok), CSRF koruması, HSTS, `X-Frame-Options: DENY`.
- Parolalar PHP `password_hash` (bcrypt) ile saklanır; giriş denemeleri sınırlanır.

## Sınırlar

- Hukuki görüş yerine geçmez. Üretilen metinler kurumun hukuk birimince gözden geçirilmelidir.
- VERBİS'e doğrudan bağlanmaz; CSV dışa aktarım VERBİS'e elle giriş için düzenlenmiştir.
- E-posta bildirimi yok.

## Lisans

MIT. Bkz. [LICENSE](LICENSE).
