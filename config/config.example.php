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
];
