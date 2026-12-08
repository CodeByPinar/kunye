<?php
declare(strict_types=1);

// Saatlik iş (kunye-notify.timer): Kurul'a bildirilmemiş veri ihlalleri için
// 72 saat uyarıları; saat 07.00'den sonraki ilk çalışmada günlük özet e-postaları
// (kullanıcı başına günde en çok bir tane).

require __DIR__ . '/../src/bootstrap.php';

use Kunye\Mailer;
use Kunye\Notify;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
if (Mailer::transport() === 'off') {
    echo "E-posta kapalı (mail.transport = off); bildirim gönderilmedi.\n";
}
$n = Notify::breachAlerts();
echo "İhlal uyarısı: $n gönderildi.\n";
$failed = 0;
if ((int) date('G') >= 7 || in_array('--digest', $argv, true)) {
    $m = Notify::reminders();
    $failed = $m['failed'];
    echo "Günlük özet: {$m['sent']} gönderildi, {$m['failed']} başarısız, {$m['skipped']} atlandı.\n";
}
exit($failed ? 1 : 0);
