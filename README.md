<div align="center">

# Künye

**KVKK uyum aracı**

İşleme envanteri · Aydınlatma ve açık rıza metinleri · İlgili kişi başvuruları · Saklama ve imha

[![CI](https://github.com/CodeByPinar/kunye/actions/workflows/ci.yml/badge.svg)](https://github.com/CodeByPinar/kunye/actions/workflows/ci.yml) ![Sürüm](https://img.shields.io/badge/s%C3%BCr%C3%BCm-0.1.0-0f766e) ![PHP](https://img.shields.io/badge/PHP-8.3-777bb4?logo=php&logoColor=white) ![MariaDB](https://img.shields.io/badge/MariaDB-10.11-003545?logo=mariadb&logoColor=white) ![Ubuntu](https://img.shields.io/badge/Ubuntu-24.04_LTS-e95420?logo=ubuntu&logoColor=white) [![Lisans](https://img.shields.io/badge/lisans-MIT-0f766e)](LICENSE)

<br>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/panel-dark.png">
  <img src="docs/screenshots/panel-light.png" alt="Künye paneli: uyum skoru, açık başvurular ve eksik listesi">
</picture>

<sub>Panel: uyum skoru, süresi yaklaşan başvurular ve önem sırasına göre eksikler. Görüntüler GitHub temanıza göre açık ya da koyu gelir.</sub>

</div>

<br>

6698 sayılı Kişisel Verilerin Korunması Kanunu için uyum aracı. Kişisel veri işleme envanterini, aydınlatma ve açık rıza metinlerini, ilgili kişi başvurularını ve saklama-imha sürecini tek yerde tutar. Metinler envanterden üretilir; envanter değişince hangi metnin güncellenmesi gerektiği görünür.

PHP 8.3 + MariaDB ile yazıldı. Framework, Composer bağımlılığı ve CDN yok. Ubuntu Server 24.04 üzerinde tek komutla kurulur.

## İçindekiler

- [Ne yapar](#ne-yapar)
- [Ekranlar](#ekranlar)
- [Kurulum](#kurulum)
- [Demo](#demo)
- [Yedekten geri dönüş](#yedekten-geri-dönüş)
- [Testler](#testler)
- [Güvenlik](#güvenlik)
- [Sınırlar](#sınırlar)

## Ne yapar

| Modül | Kapsam |
|---|---|
| **İşleme envanteri** | Faaliyet başına amaç, ilgili kişi grupları, veri kategorileri, hukuki sebep (m.5 / m.6), saklama süresi, kayıt ortamları, alıcılar, tedbirler. VERBİS düzeninde CSV ve yazdırılabilir envanter. |
| **Alıcılar ve aktarım** | Yurt içi / yurt dışı alıcılar, veri işleme sözleşmeleri, m.9 dayanağı, standart sözleşmenin 5 iş günü içinde Kurul'a bildirimi. |
| **Aydınlatma ve açık rıza** | Envanterden üretilen m.10 metinleri. Taslak → onaya sunma → onay akışı, SHA-256 ile mühürlenen sürümler, herkese açık yayın adresi. |
| **Başvurular** | m.11 hakları, 30 günlük yanıt süresi, kimlik doğrulama, gerekçeli ret, değiştirilemez zaman çizelgesi, yanıt yazısı. |
| **Saklama ve imha** | Periyodik imha takvimi (en fazla 6 ay), başvuru üzerine imha, imha tutanağı, envanterden üretilen saklama ve imha politikası. |
| **Yönetim** | Uyum skoru, roller, TOTP ile iki adımlı doğrulama, değiştirilemez denetim izi. |

Kurallar veritabanı tetikleyicilerinde uygulanır. Uygulama katmanı atlatılsa da şunlar yapılamaz:

- Özel nitelikli veriyi m.5 sebebine, normal veriyi m.6/3 sebebine dayandırmak
- Eksik faaliyeti yürürlüğe almak, yürürlükteki faaliyeti silmek
- Onaylı metni değiştirmek ya da kendi sunduğu metni onaylamak
- Kimlik doğrulanmadan başvuruyu kabul etmek, ret ya da kısmi kabulde gerekçe yazmamak
- Kapanmış başvuruyu, tamamlanmış imhayı ya da denetim izini değiştirmek veya silmek

## Ekranlar

### İşleme envanteri

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/envanter-dark.png">
  <img src="docs/screenshots/envanter-light.png" alt="İşleme faaliyetleri listesi">
</picture>

Faaliyetler birim, veri kategorisi, ilgili kişi grubu, özel nitelikli veri ve yurt dışı aktarıma göre süzülür. VERBİS CSV ve yazdırma düğmeleri listenin üstünde.

<details>
<summary>Faaliyet ayrıntısı</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/faaliyet-dark.png">
  <img src="docs/screenshots/faaliyet-light.png" alt="Faaliyet ayrıntısı: veri kategorileri, hukuki sebepler, saklama süresi ve eksikler">
</picture>

Her kategori için hukuki sebep, saklama süresi, kayıt ortamları ve tedbirler. Sağ sütunda eksikler, bağlı metinler ve imha kayıtları.
</details>

### Alıcılar ve yurt dışı aktarım

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/alicilar-dark.png">
  <img src="docs/screenshots/alicilar-light.png" alt="Alıcılar listesi: ülke, m.9 dayanağı ve eksikler">
</picture>

Yurt dışındaki alıcıda m.9 dayanağı zorunludur. Standart sözleşme 5 iş günü içinde bildirilmezse kritik eksik olarak işaretlenir.

### Aydınlatma ve açık rıza metinleri

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/metin-dark.png">
  <img src="docs/screenshots/metin-light.png" alt="Aydınlatma metni: yayındaki sürüm, iş akışı ve bağlı faaliyetler">
</picture>

Metin bağlı faaliyetlerden üretilir. Onaya sunulunca dondurulur, onaylanınca SHA-256 ile mühürlenir. Onaydan sonra faaliyet değişirse metin "güncel değil" olarak işaretlenir.

<details>
<summary>Metin listesi ve herkese açık sayfa</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/metinler-dark.png">
  <img src="docs/screenshots/metinler-light.png" alt="Metin listesi: yayındaki sürüm, açık sürüm ve güncellik">
</picture>
<br><br>
<img src="docs/screenshots/herkese-acik-metin.png" alt="Herkese açık aydınlatma metni sayfası">

Yayımlanan metin `/p/KOD` adresinden giriş yapmadan okunur; web sitesine bağlantı verilebilir.
</details>

### İlgili kişi başvuruları

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/basvurular-dark.png">
  <img src="docs/screenshots/basvurular-light.png" alt="Başvuru listesi: süresi yaklaşan ve geçen başvurular">
</picture>

<details>
<summary>Başvuru ayrıntısı</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/basvuru-dark.png">
  <img src="docs/screenshots/basvuru-light.png" alt="Başvuru ayrıntısı: son gün, zaman çizelgesi ve işlemler">
</picture>

Son gün, alınma tarihinden 30 gün sonrasıdır. Kimlik doğrulama, sorumlu atama, not ve yanıt adımları zaman çizelgesine işlenir.
</details>

### Saklama ve imha

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/imha-dark.png">
  <img src="docs/screenshots/imha-light.png" alt="İmha kayıtları: periyodik imha takvimi ve kayıtlar">
</picture>

Periyodik imha aralığı en fazla 6 aydır (Yönetmelik m.11). Tamamlanan imha için tutanak yazdırılır; kayıt değiştirilemez ve silinemez.

## Kurulum

Temiz bir Ubuntu Server 24.04 üzerinde:

```bash
git clone https://github.com/CodeByPinar/kunye.git
cd kunye
sudo ./deploy/install.sh --domain kunye.kurum.local --admin-email ben@kurum.local
```

Betik şunları yapar:

1. Nginx, PHP-FPM 8.3 ve MariaDB'yi kurar.
2. Kodu `/opt/kunye` altına koyar (root'a ait, uygulama kullanıcısı yazamaz).
3. Veritabanını ve iki hesabı açar: `kunye_migrate` şemayı kurar, `kunye_app` yalnızca veri okur ve yazar.
4. Migration'ları uygular.
5. Kendinden imzalı TLS sertifikası üretir.
6. Gece yedeği için systemd zamanlayıcısını açar.

Tekrar çalıştırmak güvenlidir: yalnızca kodu günceller ve bekleyen migration'ları uygular.

| Seçenek | Açıklama |
|---|---|
| `--domain ADI` | Nginx `server_name` |
| `--admin-email E` | İlk yönetici hesabı |
| `--admin-name "AD"` | İlk yöneticinin adı |
| `--demo` | Yönetici yerine demo verisi yükler |
| `--no-tls` | Yalnızca HTTP |
| `--no-firewall` | UFW'ye dokunmaz |

| Yol | İçerik |
|---|---|
| `/etc/kunye/config.php` | Veritabanı ayarları |
| `/var/backups/kunye` | Gece yedekleri (14 gün) |
| `/opt/kunye` | Uygulama kodu |

Gerçek bir alan adı varsa sertifika için: `sudo certbot --nginx -d alan.adi`

Yeni kullanıcı:

```bash
sudo -u kunye php /opt/kunye/bin/create-user.php e-posta "Ad Soyad" editor
```

Roller: `admin`, `editor`, `approver`, `viewer`.

## Demo

`--demo` ile kurulursa "Örnek Lojistik A.Ş." verisi yüklenir: 8 faaliyet, 8 alıcı, 5 metin, 5 başvuru, 3 imha kaydı. Bazı eksikler bilerek bırakıldı (bildirilmemiş standart sözleşme, süresi geçmiş başvuru, onaydan sonra değişen faaliyet); panelde nasıl göründükleri yukarıdaki ekranlarda var.

| E-posta | Rol |
|---|---|
| admin@ornek-lojistik.test | yönetici |
| ayse@ornek-lojistik.test | düzenleyici |
| mehmet@ornek-lojistik.test | onaylayıcı |
| denetci@ornek-lojistik.test | izleyici |

Parola hepsi için `demo-parola-2026`. Kişi ve kurum adları hayalidir.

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

121 test: şema ve tetikleyiciler, metin onay akışı, başvuru süreleri, imha, uyum skoru, denetim izi, CSV formül kaçışı, TOTP ve tüm sayfaların açılması. GitHub Actions her push'ta testleri çalıştırır ve kurulum betiğini temiz bir Ubuntu 24.04'te dener.

<details>
<summary>Klasörler</summary>

```
bin/         migrate, create-user, seed-demo
database/    migration'lar (tablolar, tetikleyiciler, başvuru listeleri)
deploy/      install.sh, backup.sh, nginx, php-fpm, systemd
docs/        ekran görüntüleri
public/      index.php ve statik dosyalar
src/         alan sınıfları ve route'lar
templates/   sayfa şablonları
tests/       entegrasyon testleri
```
</details>

## Güvenlik

- Uygulama hesabı veritabanında yalnızca SELECT/INSERT/UPDATE/DELETE yetkisine sahip; şemayı ve tetikleyicileri değiştiremez.
- Sıkı CSP (satır içi script ve stil yok), CSRF koruması, HSTS, `X-Frame-Options: DENY`.
- Parolalar PHP `password_hash` (bcrypt) ile saklanır; giriş denemeleri sınırlanır.
- İki adımlı doğrulama tüm kullanıcılar için zorunlu tutulabilir.

## Sınırlar

- Hukuki görüş yerine geçmez. Üretilen metinler kurumun hukuk birimince gözden geçirilmelidir.
- VERBİS'e doğrudan bağlanmaz; CSV dışa aktarım VERBİS'e elle giriş için düzenlenmiştir.
- E-posta bildirimi yok.

## Lisans

MIT. Bkz. [LICENSE](LICENSE).
