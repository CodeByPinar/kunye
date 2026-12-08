<div align="center">

# Künye

**KVKK uyum aracı**

İşleme envanteri · Aydınlatma ve açık rıza metinleri · İlgili kişi başvuruları · Veri ihlalleri · Güvenlik tedbirleri · Saklama ve imha

[![CI](https://github.com/CodeByPinar/kunye/actions/workflows/ci.yml/badge.svg)](https://github.com/CodeByPinar/kunye/actions/workflows/ci.yml) ![Sürüm](https://img.shields.io/badge/s%C3%BCr%C3%BCm-0.2.0-0f766e) ![PHP](https://img.shields.io/badge/PHP-8.3-777bb4?logo=php&logoColor=white) ![MariaDB](https://img.shields.io/badge/MariaDB-10.11-003545?logo=mariadb&logoColor=white) ![Ubuntu](https://img.shields.io/badge/Ubuntu-24.04_LTS-e95420?logo=ubuntu&logoColor=white) [![Lisans](https://img.shields.io/badge/lisans-MIT-0f766e)](LICENSE)

<br>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/panel-dark.png">
  <img src="docs/screenshots/panel-light.png" alt="Künye paneli: uyum skoru, açık başvurular ve eksik listesi">
</picture>

<sub>Panel: uyum skoru, süresi yaklaşan başvurular ve önem sırasına göre eksikler. Görüntüler GitHub temanıza göre açık ya da koyu gelir.</sub>

</div>

<br>

6698 sayılı Kişisel Verilerin Korunması Kanunu için uyum aracı. Kişisel veri işleme envanterini, aydınlatma ve açık rıza metinlerini, ilgili kişi başvurularını, veri ihlallerini, güvenlik tedbirlerini ve saklama-imha sürecini tek yerde tutar. Metinler envanterden üretilir; envanter değişince hangi metnin güncellenmesi gerektiği görünür.

PHP 8.3 + MariaDB ile yazıldı. Framework, Composer bağımlılığı ve CDN yok. Ubuntu Server 24.04 üzerinde tek komutla kurulur.

## İçindekiler

- [Ne yapar](#ne-yapar)
- [Ekranlar](#ekranlar)
- [Kurulum](#kurulum)
- [Demo](#demo)
- [Yedek ve geri dönüş](#yedek-ve-geri-dönüş)
- [Sorun giderme](#sorun-giderme)
- [Testler](#testler)
- [Güvenlik](#güvenlik)
- [Sınırlar](#sınırlar)

## Ne yapar

| Modül | Kapsam |
|---|---|
| **İşleme envanteri** | Faaliyet başına amaç, ilgili kişi grupları, veri kategorileri, hukuki sebep (m.5 / m.6), saklama süresi, kayıt ortamları, alıcılar, tedbirler. VERBİS düzeninde CSV ve yazdırılabilir envanter. |
| **Alıcılar ve aktarım** | Yurt içi / yurt dışı alıcılar, veri işleme sözleşmeleri, m.9 dayanağı, standart sözleşmenin 5 iş günü içinde Kurul'a bildirimi. |
| **Aydınlatma ve açık rıza** | Envanterden üretilen m.10 metinleri. Taslak → onaya sunma → onay akışı, SHA-256 ile mühürlenen sürümler, herkese açık yayın adresi. |
| **Başvurular** | m.11 hakları, 30 günlük yanıt süresi, kimlik doğrulama, gerekçeli ret, değiştirilemez zaman çizelgesi, yanıt yazısı. İsteğe bağlı çevrim içi başvuru formu: T.C. kimlik no denetimi, bağlantı başına sınır, başvuru kapanınca kimlik numarasının silinmesi. |
| **Veri ihlalleri** | m.12/5: öğrenilme anından 72 saatlik geri sayım, Kurul'a bildirim için gereken bilgilerin formdaki sırayla çıktısı, geç bildirimde gerekçe zorunluluğu, ilgili kişilere bildirim, kök neden ve kapanış. Kayıtlar silinemez. |
| **Güvenlik tedbirleri** | Kurul'un tedbir listesi (31 tedbir). Her tedbir için durum, kanıt, sorumlu ve tarih; değiştirilemez değerlendirme geçmişi. Faaliyetin dayandığı tedbir uygulanmıyorsa eksik olarak görünür. |
| **E-posta** | İhlal kaydı açılınca ve 24 / 6 / 0 saat kala uyarı, yeni çevrim içi başvuru, başvurana alındı bilgisi, günlük hatırlatma özeti (başvuru, imha, gözden geçirme, tedbir süreleri). SMTP ya da kapalı. |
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

<details>
<summary>Yeni faaliyet: adım adım form</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/faaliyet-ekle-dark.png">
  <img src="docs/screenshots/faaliyet-ekle-light.png" alt="Yeni faaliyet formu: faaliyet, kişiler, veriler, paylaşım, saklama, tedbirler ve özet adımları">
</picture>

Yedi adım: faaliyet, kimin verisi, hangi veriler, kimlerle paylaşılıyor, ne kadar saklanıyor, nasıl korunuyor, özet. Her adımda neyin neden sorulduğu yazar; son adımda girilenlerin özeti görünür.
</details>

### Alıcılar ve yurt dışı aktarım

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/alicilar-dark.png">
  <img src="docs/screenshots/alicilar-light.png" alt="Alıcılar listesi: ülke, m.9 dayanağı ve eksikler">
</picture>

Yurt dışındaki alıcıda m.9 dayanağı zorunludur. Standart sözleşme 5 iş günü içinde bildirilmezse kritik eksik olarak işaretlenir.

<details>
<summary>Yeni alıcı</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/alici-ekle-dark.png">
  <img src="docs/screenshots/alici-ekle-light.png" alt="Yeni alıcı formu: alıcının rolü açıklamalı seçeneklerle">
</picture>

Rol seçenekleri örnekle açıklanır. Ülke TR değilse yurt dışı aktarım alanları, rol "veri işleyen" ise sözleşme tarihi açılır.
</details>

### Aydınlatma ve açık rıza metinleri

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/metin-dark.png">
  <img src="docs/screenshots/metin-light.png" alt="Aydınlatma metni: yayındaki sürüm, iş akışı ve bağlı faaliyetler">
</picture>

Metin bağlı faaliyetlerden üretilir. Onaya sunulunca dondurulur, onaylanınca SHA-256 ile mühürlenir. Onaydan sonra faaliyet değişirse metin "güncel değil" olarak işaretlenir.

<details>
<summary>Metin listesi, yeni metin ve herkese açık sayfa</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/metinler-dark.png">
  <img src="docs/screenshots/metinler-light.png" alt="Metin listesi: yayındaki sürüm, açık sürüm ve güncellik">
</picture>
<br><br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/metin-ekle-dark.png">
  <img src="docs/screenshots/metin-ekle-light.png" alt="Yeni metin formu: kişi grubu, faaliyetler, paragraflar ve özet adımları">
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

<details>
<summary>Yeni başvuru</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/basvuru-ekle-dark.png">
  <img src="docs/screenshots/basvuru-ekle-light.png" alt="Yeni başvuru formu: başvuru, başvuran, talep ve özet adımları">
</picture>

Dört adım: başvuru ne zaman ve nasıl geldi, başvuran kim, ne istiyor, özet.
</details>

<details>
<summary>Çevrim içi başvuru formu</summary>
<br>
<img src="docs/screenshots/cevrimici-basvuru.png" alt="Herkese açık başvuru formu: kimlik ve iletişim, talep edilen haklar">

Ayarlardan açılırsa `/basvuru` adresinde yayınlanır. Gelen başvuru "kimlik doğrulanmadı" olarak düşer ve ekibe e-posta gider; başvurana başvuru numarası ve son tarih bildirilir. Kimlik numarası başvuru kapanınca silinir.
</details>

### Veri ihlalleri

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/ihlal-dark.png">
  <img src="docs/screenshots/ihlal-light.png" alt="Veri ihlali ayrıntısı: Kurul'a bildirim için kalan süre, etkilenen veriler ve bildirim formları">
</picture>

72 saat ihlalin öğrenildiği andan sayılır. Kalan süre panelde ve ihlal sayfasında görünür; 24, 6 ve 0 saat kala ekibe e-posta gider. Kurul'a bildirim, kişilere bildirim ve kapanış aynı sayfadan kaydedilir.

<details>
<summary>İhlal listesi</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/ihlaller-dark.png">
  <img src="docs/screenshots/ihlaller-light.png" alt="İhlal listesi: Kurul'a bildirim süresi ve 72 saat içinde bildirim oranı">
</picture>
</details>

<details>
<summary>İhlal kaydet: adım adım form</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/ihlal-ekle-dark.png">
  <img src="docs/screenshots/ihlal-ekle-light.png" alt="İhlal kaydetme formu: ne oldu, veriler, etki ve özet adımları">
</picture>

Dört adım: ne oldu, hangi veriler ve kimler etkilendi, olası sonuçlar ve alınan önlemler, özet. Bilinmeyen alanlar boş bırakılıp sonra tamamlanır.
</details>

<details>
<summary>Kurul bildirim bilgileri</summary>
<br>
<img src="docs/screenshots/ihlal-bildirim.png" alt="Kurul'un ihlal bildirim formuna girilecek bilgiler, formdaki sırayla">

Kurul'un bildirim formuna girilecek bilgiler formdaki sırayla tek sayfada. Yazdırılır ya da PDF alınır.
</details>

### Güvenlik tedbirleri

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/tedbirler-dark.png">
  <img src="docs/screenshots/tedbirler-light.png" alt="Güvenlik tedbirleri: durum, kanıt, son değerlendirme ve dayanan faaliyet sayısı">
</picture>

Her tedbir için durum ve kanıt. Değerlendirmesi ayarlardaki süreden eski olanlar "yeniden bakılmalı" olarak işaretlenir. Faaliyetlerin dayandığı bir tedbir uygulanmıyorsa satır kırmızı görünür.

<details>
<summary>Tedbir ayrıntısı</summary>
<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/tedbir-dark.png">
  <img src="docs/screenshots/tedbir-light.png" alt="Tedbir ayrıntısı: değerlendirme formu, geçmiş ve dayanan faaliyetler">
</picture>
</details>

### Saklama ve imha

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/imha-dark.png">
  <img src="docs/screenshots/imha-light.png" alt="İmha kayıtları: periyodik imha takvimi ve kayıtlar">
</picture>

Periyodik imha aralığı en fazla 6 aydır (Yönetmelik m.11). Tamamlanan imha için tutanak yazdırılır; kayıt değiştirilemez ve silinemez.

### İlk kurulum

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/kurulum-dark.png">
  <img src="docs/screenshots/kurulum-light.png" alt="İlk kurulum sihirbazı: kurum, iletişim, birimler, süreler">
</picture>

Yönetici ilk girişte buraya yönlendirilir: kurum bilgileri, başvuru adresleri, birimler, süreler ve iki adımlı doğrulama. Sonra ilk faaliyet formu açılır.

## Kurulum

Künye tek bir Ubuntu Server 24.04 LTS sunucusuna, tek bir betikle kurulur. Aşağıdaki adımlar boş bir sanal makineden çalışan bir kuruluma kadar her şeyi anlatır. Ubuntu kurulumu dahil yaklaşık 20–30 dakika sürer.

**Adımlar:** [Gereksinimler](#gereksinimler) · [1. Sunucuyu hazırlama](#1-sunucuyu-hazırlama) · [2. Künye'yi kurma](#2-künyeyi-kurma) · [3. İlk giriş](#3-i%CC%87lk-giri%C5%9F) · [4. Kurum bilgileri](#4-kurum-bilgileri) · [5. Gerçek TLS sertifikası](#5-gerçek-tls-sertifikası) · [6. Kurulumu doğrulama](#6-kurulumu-doğrulama) · [Güncelleme](#güncelleme) · [Demo](#demo) · [Aynı sunucuda başka site](#aynı-sunucuda-başka-site) · [Sorun giderme](#sorun-giderme)

### Gereksinimler

| | En az | Önerilen |
|---|---|---|
| İşletim sistemi | Ubuntu Server 24.04 LTS (64 bit) | Aynı, güncel yamalarla |
| İşlemci | 1 vCPU | 2 vCPU |
| Bellek | 1 GB | 2 GB |
| Disk | 10 GB | 20 GB |
| Ağ | İnternet (paket kurulumu için) | Sabit IP ya da DNS kaydı |
| Erişim | `sudo` yetkili bir kullanıcı | SSH anahtarıyla giriş |

Nginx, PHP-FPM 8.3 ve MariaDB yalnızca Ubuntu'nun resmî depolarından kurulur. Ek PPA, Docker, Composer ya da CDN gerekmez.

### 1. Sunucuyu hazırlama

<details open>
<summary><b>a) Sanal makineyi oluşturun</b> (VirtualBox, Hyper-V, VMware ya da Proxmox)</summary>

<br>

1. Ubuntu Server 24.04 LTS ISO'sunu [ubuntu.com/download/server](https://ubuntu.com/download/server) adresinden indirin.
2. Yeni bir sanal makine açın: **Linux / Ubuntu (64-bit)**, 2 vCPU, 2 GB bellek, 20 GB disk.
3. Ağ bağdaştırıcısını seçin:
   - **Köprü (Bridged):** Sunucu yerel ağdan IP alır, aynı ağdaki herkes erişir. Kurum içi kullanım için.
   - **NAT + port yönlendirme:** Sunucuya yalnızca kendi bilgisayarınızdan erişilir. Deneme için.

VirtualBox'ta NAT kullanıyorsanız, makine kapalıyken şu yönlendirmeleri ekleyin (`Kunye-Server` yerine makinenizin adını yazın):

```powershell
VBoxManage modifyvm "Kunye-Server" --natpf1 "https,tcp,127.0.0.1,8443,,443"
VBoxManage modifyvm "Kunye-Server" --natpf1 "ssh,tcp,127.0.0.1,2222,,22"
```

Bu durumda Künye `https://localhost:8443`, SSH `ssh -p 2222 kullanici@127.0.0.1` ile açılır.

</details>

<details open>
<summary><b>b) Ubuntu Server'ı kurun</b></summary>

<br>

Kurulum sihirbazında varsayılanlar uygundur. Yalnızca şunlara dikkat edin:

| Ekran | Seçim |
|---|---|
| Kurulum türü | **Ubuntu Server** (minimized değil) |
| Ağ | DHCP ya da sabit IP; kurum içinde sabit IP önerilir |
| Disk | Tüm diski kullan; LVM varsayılanı uygundur |
| Profil | Sunucu adı (ör. `kunye`) ve `sudo` yetkili kullanıcınız |
| SSH | **Install OpenSSH server** işaretli |
| Ek paketler (snap) | Hiçbiri |

Kurulum bitince sunucuya bağlanıp sistemi güncelleyin:

```bash
ssh kullanici@SUNUCU_IP
sudo apt-get update && sudo apt-get -y upgrade
sudo reboot
```

Saat dilimini değiştirmeniz gerekmez: uygulama ve veritabanı oturumu Türkiye saatine (Europe/Istanbul) sabitlenmiştir, başvuru süreleri sunucunun saat diliminden etkilenmez. Saatin doğru olması ise önemlidir: `timedatectl` çıktısında `System clock synchronized: yes` görünmelidir.

> Sunucu yeni açıldığında Ubuntu arka planda otomatik güncelleme yapıyor olabilir. Betik `Could not get lock /var/lib/dpkg/lock-frontend` hatası verirse birkaç dakika bekleyip tekrar çalıştırın.

</details>

### 2. Künye'yi kurma

Sunucuya yeniden bağlanın, kodu indirin ve kurulum betiğini çalıştırın:

```bash
sudo apt-get install -y git
git clone https://github.com/CodeByPinar/kunye.git
cd kunye
sudo ./deploy/install.sh --domain kunye.kurum.local --admin-email ben@kurum.local --admin-name "Ad Soyad"
```

`--domain` için kullanıcıların tarayıcıya yazacağı adı verin. DNS kaydınız yoksa sunucunun IP adresini de yazabilirsiniz.

**Betik seçenekleri**

| Seçenek | Açıklama |
|---|---|
| `--domain AD` | Nginx'in yanıt vereceği ad ve sertifikadaki ad. Varsayılan: sunucunun adı |
| `--admin-email E` | İlk yöneticinin e-postası (yalnızca ilk kurulumda kullanılır) |
| `--admin-name "AD"` | İlk yöneticinin adı. Varsayılan: `Yönetici` |
| `--demo` | Yönetici yerine hayali "Örnek Lojistik A.Ş." verisini yükler ([aşağıda](#demo)) |
| `--no-tls` | Sertifika üretmez, yalnızca HTTP. Önünde TLS sonlandıran bir yük dengeleyici varsa kullanın |
| `--no-firewall` | UFW'ye dokunmaz. Güvenlik duvarını kendiniz yönetiyorsanız kullanın |
| `-h`, `--help` | Yardımı gösterir |

**Betiğin yaptıkları**

1. Nginx, PHP-FPM 8.3 (`mysql`, `mbstring`, `intl`, `xml` eklentileriyle) ve MariaDB'yi kurar.
2. `kunye` sistem kullanıcısını açar; kodu `root` sahipliğinde `/opt/kunye`'ye kopyalar. Uygulama kendi kodunu değiştiremez.
3. Biri migration, biri uygulama için iki veritabanı hesabı açar. Parolaları rastgele üretir ve `/etc/kunye/config.php` dosyasına (`root:kunye`, 640) yazar. Uygulama hesabının `TRIGGER`, `DROP`, `ALTER` yetkisi yoktur.
4. Migration'ları uygular: tablolar, koruma tetikleyicileri, veri kategorileri, ilgili kişi grupları ve tedbir listeleri.
5. `kunye` kullanıcısıyla çalışan ayrı bir PHP-FPM havuzu kurar (`open_basedir` ile kendi dizinleriyle sınırlı).
6. Nginx'te yalnızca `public/` klasörünü yayınlar; `index.php` dışındaki hiçbir `.php` dosyası çalışmaz. HTTP'yi HTTPS'e yönlendirir.
7. `--domain` adına kendinden imzalı TLS sertifikası üretir (`/etc/ssl/kunye/`).
8. Gece yedeği için `kunye-backup.timer`, ihlal uyarıları ve hatırlatmalar için saatlik `kunye-notify.timer` zamanlayıcısını açar.
9. UFW'de yalnızca SSH, HTTP ve HTTPS'e izin verir.
10. İlk yöneticiyi açar ve geçici parolasını ekrana **bir kez** yazar.

Betik bittiğinde şuna benzer bir çıktı görürsünüz:

```text
==> İlk yönetici
Kullanıcı oluşturuldu: ben@kurum.local (admin)
Geçici parola: ••••••••••••••••••••
Bu parola bir daha gösterilmeyecek.

==> Kurulum tamam
    Adres:  https://kunye.kurum.local/   (ya da https://192.168.1.50/)
    Ayarlar: /etc/kunye/config.php · Yedekler: /var/backups/kunye
```

> Geçici parolayı hemen bir parola yöneticisine kaydedin. Kaybederseniz [Sorun giderme](#sorun-giderme) bölümüne bakın.

### 3. İlk giriş

1. **Adı çözümleyin.** DNS kaydı yoksa, Künye'yi açacağınız bilgisayarın `hosts` dosyasına sunucuyu ekleyin:
   - Windows: `C:\Windows\System32\drivers\etc\hosts` (Not Defteri'ni yönetici olarak açın)
   - macOS / Linux: `/etc/hosts`

   ```text
   192.168.1.50   kunye.kurum.local
   ```

   VirtualBox NAT kullanıyorsanız IP yerine `127.0.0.1` yazın ve adresin sonuna port ekleyin: `https://kunye.kurum.local:8443`.

2. **Tarayıcıda açın:** `https://kunye.kurum.local`. Sertifika kendinden imzalı olduğu için tarayıcı uyarı gösterir; bu beklenen durumdur. Gerçek sertifika için [5. adım](#5-gerçek-tls-sertifikası).
3. **Giriş yapın.** Yönetici ilk girişte **kurulum sihirbazına** yönlendirilir; kurum bilgilerini orada girersiniz ([4. adım](#4-kurum-bilgileri)).
4. **Hesabınızı koruyun.** Sağ üstteki adınıza tıklayıp geçici parolayı değiştirin ve iki adımlı doğrulamayı (TOTP) açın.
5. **Kullanıcılar** sayfasından ekibinizi ekleyin. Geçici parolayı (en az 12 karakter) siz belirlersiniz; kişiye güvenli bir yoldan iletin ve ilk girişte değiştirmesini isteyin. Roller:

| Rol | Yapabilecekleri |
|---|---|
| İzleyici | Her şeyi görür, değiştiremez. İç denetçi ya da yönetim için |
| Düzenleyici | Envanter, alıcı, kayıt ortamı, metin taslağı, başvuru ve imha kayıtlarını düzenler; metni onaya sunar |
| Onaylayıcı | Her şeyi görür; onaya sunulan metni onaylar ya da gerekçeyle geri çevirir. Kayıt düzenleyemez |
| Yönetici | Hepsi + kullanıcılar, ayarlar, başvuru listeleri (kategori, ilgili kişi grubu, tedbir, birim) |

Metni onaya sunan kişi onu onaylayamaz. Bu yüzden küçük bir ekipte bile en az iki kişi gerekir: biri düzenleyici, biri onaylayıcı (ya da iki yönetici).

### 4. Kurum bilgileri

İlk girişte açılan kurulum sihirbazında dört adımda girilir: kurum, iletişim, birimler, süreler. Sonradan **Ayarlar** sayfasından değiştirilebilir. Aydınlatma metinleri bu bilgilerle üretilir; kurum adresi girilmeden hiçbir metin onaya sunulamaz.

| Alan | Nerede kullanılır |
|---|---|
| Kurum adı, adres, MERSİS, KEP, e-posta, telefon, web | Aydınlatma metninin "Veri sorumlusu" bölümü, başvuru yanıt yazısı, imha tutanağı |
| İrtibat kişisi, VERBİS kayıt no | Metinler, panel başlığı |
| Başvuru yöntemi paragrafı | Metinlerin "Haklarınız" bölümü. Boş bırakılırsa adres, KEP ve e-postadan üretilir |
| Periyodik imha aralığı (ay) | İmha takvimi. En fazla 6 |
| Faaliyet gözden geçirme aralığı (ay) | Gözden geçirmesi geçen faaliyetler eksik olarak listelenir |
| Başvuru uyarısı (gün) | Son güne bu kadar gün kala başvuru uyarı olarak görünür |
| Tedbirlerin yeniden değerlendirme aralığı (ay) | Bu süreden eski değerlendirmeler "yeniden bakılmalı" olarak listelenir |
| Hatırlatma günleri | Son tarihten kaç gün önce hatırlatma e-postası gideceği. Varsayılan `14,7,1` |
| Çevrim içi başvuru | Açıksa `/basvuru` adresinde herkese açık başvuru formu yayınlanır |
| İki adımlı doğrulama zorunlu | Açıksa 2FA'sı olmayan yönetici ve onaylayıcılar girişte kurulum sayfasına yönlendirilir |

Birimler sihirbazda girilir; sonradan **Listeler → Birimler** sayfasından eklenir. Veri türleri, kişi grupları ve tedbirler hazır gelir; kuruma göre ekleyip kapatabilirsiniz.

Önerilen başlangıç sırası: kayıt ortamları → alıcılar → işleme faaliyetleri → aydınlatma metinleri → onay ve yayın.

Sunucu tarafındaki ayarlar `/etc/kunye/config.php` dosyasındadır. Genellikle değiştirmeniz gerekmez:

| Anahtar | Ne için |
|---|---|
| `db`, `db_migrate` | Veritabanı hesapları. Betik üretti; **değiştirmeyin** |
| `app_url` | Tam adres, ör. `https://kunye.kurum.local` |
| `secure_cookies` | HTTPS'te `true`. `--no-tls` ile kurduysanız `false` |
| `mail` | E-posta. `transport`: `smtp`, `log` (yalnızca sunucu günlüğüne yazar) ya da `off` (varsayılan). SMTP için `host`, `port`, `encryption` (`starttls`, `tls`, `none`), `username`, `password`, `from`. Ayarlar → E-posta sayfasından deneme e-postası gönderilir |
| `debug` | Üretimde her zaman `false` |

Düzenledikten sonra:

```bash
sudo php -l /etc/kunye/config.php          # sözdizimi denetimi
sudo systemctl reload php8.3-fpm
```

### 5. Gerçek TLS sertifikası

Sunucunun internetten erişilebilen bir alan adı varsa Let's Encrypt kullanın:

```bash
sudo apt-get install -y certbot python3-certbot-nginx
sudo certbot --nginx -d kunye.kurum.com.tr
```

Kurum içi sertifika otoriteniz varsa, sertifikayı ve anahtarı Nginx'in kullandığı yollara koyun:

```bash
sudo cp kunye.crt /etc/ssl/kunye/kunye.crt          # sunucu + ara sertifikalar (fullchain)
sudo cp kunye.key /etc/ssl/kunye/kunye.key
sudo chmod 600 /etc/ssl/kunye/kunye.key
sudo nginx -t && sudo systemctl reload nginx
```

### 6. Kurulumu doğrulama

```bash
# Servisler ayakta mı?
systemctl is-active nginx php8.3-fpm mariadb

# Uygulama yanıt veriyor mu? (giriş sayfası 200, korumalı sayfa 303)
curl -sk -o /dev/null -w '%{http_code}\n' https://localhost/login
curl -sk -o /dev/null -w '%{http_code}\n' https://localhost/activities

# Kaynak kodu dışarıdan okunamıyor mu? (404 beklenir)
curl -sk -o /dev/null -w '%{http_code}\n' https://localhost/bootstrap.php

# Yedek zamanlayıcısı kurulu mu?
systemctl list-timers 'kunye-*' --no-pager

# İlk yedeği hemen alıp doğrulayın
sudo systemctl start kunye-backup.service
sudo sh -c 'cd /var/backups/kunye/$(ls -t /var/backups/kunye | head -1) && sha256sum -c SHA256SUMS'
```

Başka bir site de varsa `localhost` yerine `--domain` ile verdiğiniz adı kullanın: `curl -sk --resolve kunye.kurum.local:443:127.0.0.1 https://kunye.kurum.local/login`.

Panelde **KVKK uyum durumu** kartı görünüyorsa kurulum tamamdır. Yeni kurulumda skor düşük ve eksik listesi uzun olur, çünkü henüz faaliyet girilmemiştir.

### Güncelleme

Betik tekrar çalıştırılabilir: verilere dokunmaz, yalnızca kodu günceller ve bekleyen migration'ları uygular. Mevcut `config.php` korunur.

```bash
sudo systemctl start kunye-backup.service      # önce yedek
cd ~/kunye
git pull
sudo ./deploy/install.sh --domain kunye.kurum.local
```

Sürüm numarası sayfa altbilgisinde görünür.

### Demo

Sunum ya da deneme için, yönetici yerine hayali "Örnek Lojistik A.Ş." verisini yükler:

```bash
sudo ./deploy/install.sh --domain localhost --demo
```

| Demo kullanıcısı | Rol |
|---|---|
| `admin@ornek-lojistik.test` | Yönetici |
| `ayse@ornek-lojistik.test` | Düzenleyici (metinleri onaya sunan) |
| `mehmet@ornek-lojistik.test` | Onaylayıcı |
| `zeynep@ornek-lojistik.test` | Düzenleyici |
| `denetci@ornek-lojistik.test` | İzleyici |

Hepsinin parolası `demo-parola-2026`. Demo verisi boş olmayan bir veritabanına yüklenmez. **Demo kurulumu gerçek veriyle kullanmayın:** parolalar herkesçe bilinir.

Demoda 8 kayıt ortamı, 8 alıcı, 8 faaliyet (biri taslak), 5 metin (biri incelemede), 5 başvuru ve 3 imha kaydı var. Bazı eksikler bilerek bırakıldı: bildirilmemiş standart sözleşme, veri işleyen sözleşmesi olmayan alıcı, süresi geçmiş başvuru, onaydan sonra değişen faaliyet. Uyum skoru bu yüzden 54 çıkar.

Onay akışını denemek için: `ayse` ile girip incelemedeki metni açın, sonra `mehmet` ile girip onaylayın.

### Aynı sunucuda başka site

Künye kendi Nginx sitesi, PHP-FPM havuzu, veritabanı ve sertifikasıyla kurulur; aynı sunucudaki başka bir siteye dokunmaz. Nginx gelen isteği adına göre doğru siteye yönlendirir, bu yüzden her site için ayrı bir `--domain` verin ve DNS ya da `hosts` kaydını buna göre açın. İki site aynı IP'yi paylaşabilir.

Betik Nginx'in Ubuntu ile gelen varsayılan sitesini (`sites-enabled/default`) kapatır. O siteyi kullanıyorsanız kurulumdan sonra yeniden bağlayın.

### Dizinler

| Yol | İçerik | Sahip / izin |
|---|---|---|
| `/opt/kunye` | Kod | `root`, uygulama yazamaz |
| `/opt/kunye/public` | Web'e açık tek klasör | |
| `/etc/kunye/config.php` | Veritabanı parolaları | `root:kunye` 640 |
| `/var/lib/kunye/sessions` | Oturum dosyaları | `kunye` 750 |
| `/var/backups/kunye` | Gece yedekleri (14 gün) | `root` 700 |
| `/etc/ssl/kunye` | TLS sertifikası ve anahtarı | anahtar 600 |

### Yedek ve geri dönüş

`kunye-backup.timer` her gece 03:15'te (Türkiye saati) veritabanını tetikleyicilerle birlikte döker, `SHA256SUMS` dosyası üretir ve 14 günden eski yedekleri siler.

```bash
systemctl list-timers 'kunye-*'
journalctl -u kunye-backup.service -n 20
```

Geri dönüş:

```bash
cd /var/backups/kunye/YYYYMMDD-HHMMSS
sha256sum -c SHA256SUMS
gunzip -c kunye.sql.gz | sudo mariadb kunye
```

Yedekler aynı sunucuda durur. Sunucu kaybına karşı `/var/backups/kunye` klasörünü düzenli olarak başka bir yere kopyalayın.

### Sorun giderme

| Belirti | Olası neden | Çözüm |
|---|---|---|
| Betik `Could not get lock` diyor | Ubuntu arka planda güncelleme yapıyor | Birkaç dakika bekleyip betiği yeniden çalıştırın |
| `sudo: ./deploy/install.sh: command not found` | Dosya Windows'ta kopyalanıp çalıştırma izni kaybolmuş | `sudo bash ./deploy/install.sh ...` ile çalıştırın |
| Tarayıcı "bağlantı reddedildi" diyor | Ad çözümlenmiyor ya da güvenlik duvarı | `hosts` kaydını ve `sudo ufw status` çıktısını denetleyin; NAT'ta port yönlendirmesini kontrol edin |
| Başka bir sitenin sayfası açılıyor | Tarayıcıya yazılan ad `--domain` ile uyuşmuyor | Adresi `--domain` ile verdiğiniz adla açın |
| `502 Bad Gateway` | PHP-FPM çalışmıyor | `sudo systemctl status php8.3-fpm` ve `sudo journalctl -u php8.3-fpm -n 50` |
| "Yapılandırma bulunamadı" | `/etc/kunye/config.php` yok ya da okunamıyor | Betiği yeniden çalıştırın; izin `root:kunye 640` olmalı |
| "Veritabanına bağlanılamadı" | MariaDB kapalı | `sudo systemctl status mariadb` |
| Giriş yapınca tekrar giriş sayfasına dönüyor | HTTP üzerinden açılmış ama `secure_cookies` açık | HTTPS ile açın ya da `--no-tls` kurulumda `secure_cookies` değerini `false` yapın |
| "Çok fazla hatalı deneme" | 15 dakikada çok sayıda yanlış parola | 15 dakika bekleyin |
| Metin onaya sunulamıyor | Kurum adresi girilmemiş ya da faaliyet eksik | **Ayarlar**'dan kurum bilgilerini girin; metindeki faaliyetlerin eksiklerini tamamlayın |
| Yönetici parolası unutuldu | — | Aşağıdaki komutla yeni bir yönetici açın, onunla girip eski hesabın parolasını **Kullanıcılar** sayfasından sıfırlayın |

Yeni yönetici açmak için:

```bash
sudo -u kunye php /opt/kunye/bin/create-user.php yeni@kurum.local "Ad Soyad" admin
```

Roller: `admin`, `editor`, `approver`, `viewer`.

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

127 test: şema ve tetikleyiciler, metin onay akışı, başvuru süreleri, imha, uyum skoru, denetim izi, CSV formül kaçışı, TOTP, kurulum sihirbazı, adım adım formlar ve tüm sayfaların açılması. GitHub Actions her push'ta testleri çalıştırır ve kurulum betiğini temiz bir Ubuntu 24.04'te dener.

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
- Kurul'un veri ihlali bildirim formunu doldurmaz; bildirim Kurul'un sitesinden yapılır. Künye gereken bilgileri formdaki sırayla hazırlar.
- Çevrim içi başvuruda kimlik doğrulanmaz; başvuru "kimlik doğrulanmadı" olarak düşer, doğrulama ekip tarafından yapılır.

## Lisans

MIT. Bkz. [LICENSE](LICENSE).
