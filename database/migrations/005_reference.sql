-- Başlangıç başvuru verileri: VERBİS kişisel veri kategorileri, ilgili kişi
-- grupları ve Kişisel Veri Güvenliği Rehberi'ndeki idari/teknik tedbirler.
-- Kurum kendi listesine göre ekleyip pasifleştirebilir.

SET NAMES utf8mb4;

INSERT INTO data_categories (name, special, examples, sort_key) VALUES
  ('Kimlik', 0, 'Ad soyad, T.C. kimlik no, doğum tarihi, uyruk', 10),
  ('İletişim', 0, 'Telefon, adres, e-posta', 20),
  ('Lokasyon', 0, 'Araç ya da cihaz konum bilgisi', 30),
  ('Özlük', 0, 'Bordro, izin, performans, özlük dosyası bilgileri', 40),
  ('Hukuki İşlem', 0, 'Yazışmalar, dava ve icra dosyası bilgileri', 50),
  ('Müşteri İşlem', 0, 'Sipariş, fatura, talep ve şikâyet bilgileri', 60),
  ('Fiziksel Mekân Güvenliği', 0, 'Giriş-çıkış kayıtları, ziyaretçi bilgileri', 70),
  ('İşlem Güvenliği', 0, 'IP adresi, kullanıcı adı, log kayıtları', 80),
  ('Risk Yönetimi', 0, 'Ticari, teknik ve idari riskleri yönetmek için işlenen bilgiler', 90),
  ('Finans', 0, 'Banka hesap bilgileri, IBAN, borç-alacak bilgisi', 100),
  ('Mesleki Deneyim', 0, 'Diploma, kurs, sertifika, özgeçmiş bilgileri', 110),
  ('Pazarlama', 0, 'Alışveriş geçmişi, anket, çerez ve kampanya bilgileri', 120),
  ('Görsel ve İşitsel Kayıtlar', 0, 'Fotoğraf, kamera ve ses kayıtları', 130),
  ('Irk ve Etnik Köken', 1, NULL, 200),
  ('Siyasi Düşünce', 1, NULL, 210),
  ('Felsefi İnanç, Din, Mezhep ve Diğer İnançlar', 1, NULL, 220),
  ('Kılık ve Kıyafet', 1, NULL, 230),
  ('Dernek Üyeliği', 1, NULL, 240),
  ('Vakıf Üyeliği', 1, NULL, 250),
  ('Sendika Üyeliği', 1, NULL, 260),
  ('Sağlık Bilgileri', 1, 'Engellilik, kan grubu, sağlık raporu, işe giriş muayenesi', 270),
  ('Cinsel Hayat', 1, NULL, 280),
  ('Ceza Mahkûmiyeti ve Güvenlik Tedbirleri', 1, 'Adli sicil kaydı', 290),
  ('Biyometrik Veri', 1, 'Parmak izi, yüz tanıma', 300),
  ('Genetik Veri', 1, NULL, 310);

INSERT INTO subject_groups (name, sort_key) VALUES
  ('Çalışan', 10),
  ('Çalışan Adayı', 20),
  ('Stajyer', 30),
  ('Müşteri', 40),
  ('Potansiyel Ürün veya Hizmet Alıcısı', 50),
  ('Tedarikçi Çalışanı', 60),
  ('Tedarikçi Yetkilisi', 70),
  ('İş Ortağı Yetkilisi', 80),
  ('Ziyaretçi', 90),
  ('Hissedar / Ortak', 100),
  ('Veli / Vasi / Temsilci', 110),
  ('Web Sitesi Kullanıcısı', 120);

INSERT INTO measures (kind, name, special, sort_key) VALUES
  ('technical', 'Ağ güvenliği ve uygulama güvenliği sağlanmaktadır', 0, 10),
  ('technical', 'Güvenlik duvarı ve saldırı tespit/önleme sistemleri kullanılmaktadır', 0, 20),
  ('technical', 'Kullanıcı hesap yönetimi ve yetki kontrol sistemi uygulanmaktadır', 0, 30),
  ('technical', 'Erişim logları kullanıcı müdahalesi olmayacak şekilde tutulmaktadır', 0, 40),
  ('technical', 'Kişisel veriler şifrelenerek saklanmakta ve aktarılmaktadır', 0, 50),
  ('technical', 'Kişisel verilerin güvenliğini sağlayacak şekilde yedekleme yapılmaktadır', 0, 60),
  ('technical', 'Kötü amaçlı yazılımlara karşı koruma (antivirüs) kullanılmaktadır', 0, 70),
  ('technical', 'Sızma testi ve zafiyet taraması yapılmaktadır', 0, 80),
  ('technical', 'Veri kaybı önleme (DLP) yazılımları kullanılmaktadır', 0, 90),
  ('technical', 'İki aşamalı kimlik doğrulama uygulanmaktadır', 0, 100),
  ('technical', 'Kişisel veri içeren taşınabilir bellek ve cihazlar şifrelenmektedir', 0, 110),
  ('administrative', 'Kişisel veri güvenliği politika ve prosedürleri belirlenmiştir', 0, 200),
  ('administrative', 'Çalışanlara kişisel veri güvenliği eğitimi verilmektedir', 0, 210),
  ('administrative', 'Çalışanlarla gizlilik taahhütnameleri imzalanmaktadır', 0, 220),
  ('administrative', 'Kurum içi periyodik ve rastgele denetimler yapılmaktadır', 0, 230),
  ('administrative', 'Veri işleyenlerle yapılan sözleşmelere veri güvenliği hükümleri eklenmektedir', 0, 240),
  ('administrative', 'Görev değişikliği ya da işten ayrılmada yetkiler kaldırılmaktadır', 0, 250),
  ('administrative', 'Kişisel veri içeren fiziksel ortamlara giriş-çıkış kontrol altındadır', 0, 260),
  ('administrative', 'Kişisel veri güvenliğini ihlal eden çalışanlar için disiplin düzenlemesi vardır', 0, 270),
  ('administrative', 'Veri minimizasyonu: yalnızca amaç için gerekli veri toplanmaktadır', 0, 280),
  ('administrative', 'Özel nitelikli kişisel veriler için ayrı politika ve prosedür belirlenmiştir', 1, 300),
  ('administrative', 'Özel nitelikli verilere erişen çalışanlara düzenli eğitim verilmekte ve gizlilik sözleşmesi imzalatılmaktadır', 1, 310),
  ('technical', 'Özel nitelikli verilere erişim yetkileri ayrıca tanımlanmakta ve periyodik olarak gözden geçirilmektedir', 1, 320),
  ('technical', 'Özel nitelikli veriler şifreli saklanmakta; aktarımda KEP, şifreli e-posta ya da VPN kullanılmaktadır', 1, 330),
  ('administrative', 'Özel nitelikli veri içeren fiziksel ortamlara yetkisiz giriş-çıkış engellenmektedir', 1, 340);

INSERT INTO departments (name) VALUES
  ('İnsan Kaynakları'), ('Bilgi Teknolojileri'), ('Muhasebe ve Finans'), ('Satış ve Pazarlama'),
  ('Operasyon'), ('İdari İşler'), ('Hukuk');
