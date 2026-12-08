<?php
// Künye yapılandırması.
// Sunucuda bu dosya /etc/kunye/config.php olarak durur (depoda DEĞİL),
// sahibi root:kunye, izinleri 640. Farklı bir yol için KUNYE_CONFIG
// ortam değişkenini kullanın. install.sh bu dosyayı kendisi üretir.

return [
    // Uygulamanın kullandığı hesap: yalnızca SELECT/INSERT/UPDATE/DELETE.
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=kunye;charset=utf8mb4',
        'user' => 'kunye_app',
        'pass' => 'DEGISTIR',
    ],

    // Yalnızca bin/migrate.php kullanır: tablo ve tetikleyici oluşturabilir.
    'db_migrate' => [
        'dsn'  => 'mysql:host=localhost;dbname=kunye;charset=utf8mb4',
        'user' => 'kunye_migrate',
        'pass' => 'DEGISTIR',
    ],

    // HTTPS arkasında true olmalı (oturum çerezi yalnızca HTTPS ile gider).
    'secure_cookies' => true,

    // Hata ayrıntılarını ekrana bas. Üretimde false.
    'debug' => false,

    // E-postalardaki bağlantılar için uygulamanın adresi.
    'app_url' => 'https://kunye.kurum.local',

    // E-posta: veri ihlali uyarıları (72 saat), çevrim içi başvuru bildirimi,
    // başvuru sahibine alındı bilgisi ve günlük hatırlatma özeti.
    // transport: smtp | log (yalnızca sunucu günlüğüne yazar) | off
    'mail' => [
        'transport'  => 'off',
        'host'       => 'smtp.kurum.local',
        'port'       => 587,
        'encryption' => 'starttls',      // starttls | tls (465) | none
        'username'   => '',
        'password'   => '',
        'from'       => 'kunye@kurum.local',
        'from_name'  => 'Künye',
        'verify_peer'=> true,
    ],
];
