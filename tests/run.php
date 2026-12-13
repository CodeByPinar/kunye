<?php
declare(strict_types=1);

// Entegrasyon testleri — GERÇEK bir MariaDB'ye karşı çalışır ve test
// veritabanını SIFIRLAR. Asla üretim veritabanına yöneltmeyin.
//
//   KUNYE_CONFIG=tests/config.test.php php tests/run.php
//
// Testler uygulama hesabıyla (kunye_app) çalışır; böylece kuralların
// yalnızca uygulama kodunda değil, veritabanında da geçerli olduğu
// doğrulanır.

require __DIR__ . '/../src/bootstrap.php';

use Kunye\Activities;
use Kunye\Auth;
use Kunye\Breaches;
use Kunye\Compliance;
use Kunye\Csv;
use Kunye\Db;
use Kunye\Disposal;
use Kunye\Kvkk;
use Kunye\Measures;
use Kunye\Notices;
use Kunye\Notify;
use Kunye\Registers;
use Kunye\Requests;
use Kunye\Seq;
use Kunye\Totp;

if (!str_contains((string) Kunye\Config::get('db.dsn'), 'test')) {
    fwrite(STDERR, "Güvenlik: test veritabanı adında 'test' geçmeli.\n");
    exit(2);
}

$passed = 0;
$failed = 0;
function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  \033[32m✓\033[0m $name\n";
    } catch (\Throwable $e) {
        $failed++;
        echo "  \033[31m✗\033[0m $name\n      " . get_class($e) . ': ' . $e->getMessage() . "\n";
    }
}
function ok(bool $cond, string $msg = 'beklenen koşul sağlanmadı'): void
{
    if (!$cond) {
        throw new \RuntimeException($msg);
    }
}
function throws(callable $fn, string $contains = ''): void
{
    try {
        $fn();
    } catch (\Throwable $e) {
        if ($contains !== '' && !str_contains($e->getMessage(), $contains)) {
            throw new \RuntimeException("Hata bekleniyordu ama mesaj farklı: {$e->getMessage()}");
        }
        return;
    }
    throw new \RuntimeException('Hata bekleniyordu, oluşmadı.' . ($contains ? " ($contains)" : ''));
}

// ------------------------------------------------------------------ Sıfırla ve kur
echo "Test veritabanı sıfırlanıyor…\n";
$mig = Db::connect('db_migrate');
$mig->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($mig->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
    $mig->exec("DROP TABLE `$t`");
}
$mig->exec('SET FOREIGN_KEY_CHECKS = 1');
passthru(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/../bin/migrate.php'), $code);
ok($code === 0, 'migration başarısız');

$_SESSION = [];
// Şablonlardaki tanımsız dizin gibi uyarılar da test hatası sayılsın.
set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    throw new \ErrorException($msg, 0, $no, $file, $line);
});
$mk = static fn (string $email, string $role): array => [
    'id' => Db::insert('INSERT INTO users (email, name, role, password_hash) VALUES (?, ?, ?, ?)',
        [$email, ucfirst(strtok($email, '@')), $role, password_hash('x', PASSWORD_DEFAULT)]),
    'email' => $email, 'name' => ucfirst(strtok($email, '@')), 'role' => $role, 'totp_enabled' => 0,
];
$admin = $mk('admin@test.local', 'admin');
$editor = $mk('editor@test.local', 'editor');
$approver = $mk('approver@test.local', 'approver');
Auth::actAs($editor);

$cat = array_column(Db::all('SELECT id, name FROM data_categories'), 'id', 'name');
$grp = array_column(Db::all('SELECT id, name FROM subject_groups'), 'id', 'name');
$dep = array_column(Db::all('SELECT id, name FROM departments'), 'id', 'name');
$specialMeasure = (int) Db::value('SELECT id FROM measures WHERE special = 1 LIMIT 1');
$plainMeasure = (int) Db::value('SELECT id FROM measures WHERE special = 0 LIMIT 1');
$sysCode = Registers::saveSystem(['name' => 'İK yazılımı', 'medium' => 'electronic']);
$sysId = (int) Db::value('SELECT id FROM systems WHERE code = ?', [$sysCode]);

/** Yürürlüğe alınabilir tam faaliyet girdisi. */
$full = static fn (array $over = []): array => $over + [
    'name' => 'Özlük dosyası', 'department_id' => $dep['İnsan Kaynakları'], 'purpose' => 'İş sözleşmesinin ifası.',
    'channels' => ['paper', 'system'], 'retention_years' => 10, 'retention_months' => 0, 'retention_trigger' => 'İş ilişkisinin sona ermesi',
    'retention_basis' => 'İş Kanunu m.75', 'disposal_method' => 'destroy',
    'data' => [$cat['Kimlik'] => '5_2c', $cat['Özlük'] => '5_2cc'], 'subjects' => [$grp['Çalışan']],
    'systems' => [$sysId], 'measures' => [$plainMeasure],
];

echo "\nŞema ve başvuru listeleri\n";
test('25 veri kategorisi, 12\'si özel nitelikli', fn () => ok((int) Db::value('SELECT COUNT(*) FROM data_categories') === 25
    && (int) Db::value('SELECT COUNT(*) FROM data_categories WHERE special = 1') === 12));
test('12 ilgili kişi grubu, 31 tedbir (5 özel)', fn () => ok((int) Db::value('SELECT COUNT(*) FROM subject_groups') === 12
    && (int) Db::value('SELECT COUNT(*) FROM measures') === 31 && (int) Db::value('SELECT COUNT(*) FROM measures WHERE special = 1') === 5));
test('migration tekrar çalıştırılabilir', function () {
    exec(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/../bin/migrate.php'), $out, $code);
    ok($code === 0 && str_contains(implode("\n", $out), 'güncel'));
});
test('kod üreteci PREFIX-YIL-NNNN', fn () => ok((bool) preg_match('/^TST-\d{4}-0001$/', Seq::next('TST'))));
test('uygulama hesabı tetikleyici silemez', fn () => throws(fn () => Db::exec('DROP TRIGGER trg_ad_bi')));

echo "\nİşleme envanteri\n";
test('özel nitelikli veri m.5 sebebine dayanamaz (tetikleyici)', fn () => throws(fn () => Activities::save($full([
    'data' => [$cat['Sağlık Bilgileri'] => '5_2c']])), 'm.6/3'));
test('normal veri m.6/3 sebebine dayanamaz (tetikleyici)', fn () => throws(fn () => Activities::save($full([
    'data' => [$cat['Kimlik'] => '6_3a']])), 'm.5'));
test('geçersiz hukuki sebep reddedilir', fn () => throws(fn () => Activities::save($full(['data' => [$cat['Kimlik'] => '5_9']])), 'hukuki sebep'));
test('alıcı seçilip amaç yazılmazsa kaydedilmez', function () use ($full) {
    $r = Registers::saveRecipient(['name' => 'SGK', 'role' => 'authority', 'recipient_group' => 'Yetkili Kamu Kurum ve Kuruluşları']);
    $rid = (int) Db::value('SELECT id FROM recipients WHERE code = ?', [$r]);
    throws(fn () => Activities::save($full(['recipients' => [$rid]])), 'aktarım amacı');
});
$empty = Activities::save(['name' => 'Boş', 'department_id' => $dep['Hukuk'], 'purpose' => 'Deneme.']);
test('eksik faaliyet yürürlüğe alınamaz (tetikleyici)', fn () => throws(fn () => Activities::setStatus(Activities::get($empty), 'active'), 'Yürürlüğe almak'));
$a1 = Activities::save($full());
Activities::setStatus(Activities::get($a1), 'active');
test('tam faaliyet yürürlüğe alınır', fn () => ok(Activities::get($a1)['status'] === 'active'));
test('yürürlükteki faaliyet silinemez', fn () => throws(fn () => Activities::delete(Activities::get($a1)), 'taslak'));
test('faaliyet kodu değiştirilemez', fn () => throws(fn () => Db::exec("UPDATE activities SET code = 'ISL-2000-0001' WHERE code = ?", [$a1]), 'kodu'));
test('taslak faaliyet silinebilir', function () use ($empty) {
    Activities::delete(Activities::get($empty));
    ok(Activities::get($empty) === null);
});
test('özel nitelikli veri için ek tedbir eksikse uyarır', function () use ($full, $specialMeasure) {
    $c = Activities::save($full(['name' => 'İSG', 'data' => [$cat = (int) Db::value("SELECT id FROM data_categories WHERE name = 'Sağlık Bilgileri'") => '6_3f']]));
    $msgs = array_column(Activities::issues(Activities::get($c)), 1);
    ok((bool) array_filter($msgs, static fn ($m) => str_contains($m, '2018/10')));
    Activities::save($full(['name' => 'İSG', 'data' => [$cat => '6_3f'], 'measures' => [$specialMeasure]]), Activities::get($c));
    ok(!array_filter(array_column(Activities::issues(Activities::get($c)), 1), static fn ($m) => str_contains($m, '2018/10')));
});
test('saklama süresi değişince metin etkilenmez, veri değişince etkilenir', function () use ($a1, $full) {
    $before = Activities::get($a1)['content_changed_at'];
    sleep(1);
    Activities::save($full(['retention_years' => 12]), Activities::get($a1));
    ok(Activities::get($a1)['content_changed_at'] === $before, 'saklama değişikliği metni etkiledi');
    Activities::save($full(['retention_years' => 12, 'data' => [$GLOBALS['cat']['Kimlik'] => '5_2c', $GLOBALS['cat']['Özlük'] => '5_2cc', $GLOBALS['cat']['İletişim'] => '5_2c']]), Activities::get($a1));
    ok(Activities::get($a1)['content_changed_at'] > $before, 'veri değişikliği metni etkilemedi');
});
test('liste süzgeçleri: özel nitelikli ve kategori', function () use ($a1) {
    ok(!in_array($a1, array_column(Activities::list(['special' => '1']), 'code'), true));
    ok(in_array($a1, array_column(Activities::list(['category' => (string) $GLOBALS['cat']['Özlük']]), 'code'), true));
});
$retired = Activities::save($full(['name' => 'Eski süreç']));
Activities::setStatus(Activities::get($retired), 'active');
Activities::setStatus(Activities::get($retired), 'retired');
test('sona eren faaliyet değiştirilemez', fn () => throws(fn () => Activities::save($full(['name' => 'Yeni ad']), Activities::get($retired)), 'Sona'));
test('sona eren faaliyete veri eklenemez', fn () => throws(fn () => Db::exec('INSERT INTO activity_data (activity_id, category_id, legal_basis) VALUES (?, ?, ?)',
    [Activities::get($retired)['id'], $GLOBALS['cat']['Finans'], '5_2c']), 'Sona'));
test('kullanılan kategorinin özel nitelik durumu değiştirilemez', fn () => throws(fn () => Db::exec(
    'UPDATE data_categories SET special = 1 WHERE id = ?', [$GLOBALS['cat']['Kimlik']]), 'özel nitelik'));

echo "\nAlıcılar ve yurt dışı aktarım\n";
test('yurt dışı alıcıda m.9 dayanağı zorunlu', fn () => throws(fn () => Registers::saveRecipient(['name' => 'X Inc.', 'role' => 'processor',
    'recipient_group' => 'Tedarikçiler', 'country' => 'US']), 'm.9'));
test('yurt içi alıcıda dayanak olamaz (CHECK)', fn () => throws(fn () => Db::exec(
    "INSERT INTO recipients (code, name, role, recipient_group, country, transfer_mechanism) VALUES ('ALC-T-1', 'Y', 'processor', 'Tedarikçiler', 'TR', 'scc')")));
test('bildirim tarihi imzadan önce olamaz (CHECK)', fn () => throws(fn () => Db::exec(
    "INSERT INTO recipients (code, name, role, recipient_group, country, transfer_mechanism, scc_signed_at, scc_notified_at)
     VALUES ('ALC-T-2', 'Z', 'processor', 'Tedarikçiler', 'US', 'scc', '2026-05-10', '2026-05-01')")));
test('standart sözleşme bildirimi 5 iş günü (Cuma → Cuma)', fn () => ok(Registers::sccDeadline(['transfer_mechanism' => 'scc', 'scc_signed_at' => '2024-03-01']) === '2024-03-08'));
test('süresi geçmiş bildirim kritik, veri işleme sözleşmesi eksikliği yüksek', function () {
    $iss = Registers::recipientIssues(['role' => 'processor', 'dpa_signed_at' => null, 'transfer_mechanism' => 'scc', 'scc_signed_at' => '2024-01-02', 'scc_notified_at' => null]);
    ok(in_array('crit', array_column($iss, 0), true) && in_array('high', array_column($iss, 0), true));
});
$usCode = Registers::saveRecipient(['name' => 'CloudERP Inc.', 'role' => 'processor', 'recipient_group' => 'Tedarikçiler', 'country' => 'us',
    'transfer_mechanism' => 'scc', 'scc_signed_at' => '2024-01-02', 'dpa_signed_at' => '2024-01-02']);
test('ülke kodu büyük harfe çevrilir', fn () => ok(Registers::recipient($usCode)['country'] === 'US'));
test('Beyan tedarikçi kodu biçimi denetlenir', fn () => throws(fn () => Registers::saveRecipient(['name' => 'Q', 'role' => 'other',
    'recipient_group' => 'Diğer', 'supplier_code' => 'ABC']), 'TED-'));

echo "\nAydınlatma ve açık rıza metinleri\n";
$usId = (int) Db::value('SELECT id FROM recipients WHERE code = ?', [$usCode]);
Activities::save($full(['retention_years' => 12, 'recipients' => [$usId], 'recipient_purpose' => [$usId => 'ERP barındırma'],
    'data' => [$cat['Kimlik'] => '5_2c', $cat['Özlük'] => '5_2cc', $cat['İletişim'] => '5_2c']]), Activities::get($a1));
$mkt = Activities::save($full(['name' => 'E-bülten', 'purpose' => 'Kampanya duyuruları.', 'channels' => ['web'],
    'data' => [$cat['İletişim'] => '5_1', $cat['Pazarlama'] => '5_1'], 'subjects' => [$grp['Müşteri']]]));
Activities::setStatus(Activities::get($mkt), 'active');

$n1 = Notices::create(['kind' => 'notice', 'title' => 'Çalışan Aydınlatma Metni', 'subject_group_id' => $grp['Çalışan'], 'is_public' => '1',
    'activities' => [Activities::get($a1)['id']]]);
test('veri sorumlusu adresi yoksa onaya sunulamaz', fn () => throws(fn () => Notices::submit(Notices::get($n1)), 'Adres'));
Db::exec("REPLACE INTO settings (k, v) VALUES ('org_name', 'Test Lojistik A.Ş.'), ('org_address', 'Test Cad. No:1 İstanbul'), ('org_kep', 'test@hs01.kep.tr')");
settings_reset();
test('farklı ilgili kişi grubunun faaliyeti metne giremez', function () use ($grp, $mkt) {
    $x = Notices::create(['kind' => 'notice', 'title' => 'Yanlış', 'subject_group_id' => $grp['Ziyaretçi'], 'activities' => [Activities::get($mkt)['id']]]);
    ok((bool) array_filter(Notices::validate(Notices::get($x)), static fn ($e) => str_contains($e, 'grubunu')));
    Notices::retire(Notices::get($x));
});
test('açık rızaya dayanmayan faaliyet rıza metnine giremez', function () use ($grp, $a1) {
    $x = Notices::create(['kind' => 'consent', 'title' => 'Yanlış rıza', 'subject_group_id' => $grp['Çalışan'], 'activities' => [Activities::get($a1)['id']]]);
    ok((bool) array_filter(Notices::validate(Notices::get($x)), static fn ($e) => str_contains($e, 'açık rızaya dayanmıyor')));
});
test('metne bağlı taslak faaliyet bile silinemez', function () use ($full, $grp) {
    $d = Activities::save($full(['name' => 'Bağlı taslak']));
    Notices::create(['kind' => 'notice', 'title' => 'T', 'subject_group_id' => $grp['Çalışan'], 'activities' => [Activities::get($d)['id']]]);
    throws(fn () => Activities::delete(Activities::get($d)), 'bağlı');
});

Notices::submit(Notices::get($n1));
$n = Notices::get($n1);
test('onaya sunulunca metin üretilir ve SHA-256 hesaplanır', fn () => ok($n['open']['status'] === 'in_review'
    && $n['open']['body_sha256'] === hash('sha256', $n['open']['body'])));
test('metin m.10 unsurlarını içerir', function () use ($n) {
    $b = $n['open']['body'];
    foreach (['Test Lojistik A.Ş.', 'Test Cad. No:1', 'hukuki yükümlülüğümüzü', 'Tedarikçiler', 'Yurt dışına aktarım', 'ABD', 'standart sözleşme',
              'Kişisel verilerinin işlenip işlenmediğini öğrenme', 'Zararın giderilmesini talep etme', 'test@hs01.kep.tr', 'otuz gün'] as $needle) {
        ok(str_contains(mb_strtolower($b), mb_strtolower($needle)), "metinde yok: $needle");
    }
});
test('incelemedeki metin değiştirilemez (tetikleyici)', fn () => throws(fn () => Db::exec(
    "UPDATE notice_versions SET body = 'x' WHERE id = ?", [$n['open']['id']])));
test('sunan kişi kendi metnini onaylayamaz (görevler ayrılığı)', fn () => throws(fn () => Notices::approve($n), 'Görevler ayrılığı'));
Auth::actAs($approver);
test('özet tutmazsa onay reddedilir (tetikleyici)', fn () => throws(fn () => Db::exec(
    "UPDATE notice_versions SET status = 'approved', approved_by = ?, approved_at = NOW(), body_sha256 = REPEAT('0', 64) WHERE id = ?",
    [$approver['id'], $n['open']['id']])));
Notices::approve(Notices::get($n1));
$n = Notices::get($n1);
test('onaylanan sürüm yayında', fn () => ok($n['approved'] !== null && Notices::published($n1)['version_no'] == 1));
test('onaylı metin değiştirilemez (tetikleyici)', fn () => throws(fn () => Db::exec(
    "UPDATE notice_versions SET body = CONCAT(body, 'x') WHERE id = ?", [$n['approved']['id']])));
test('onaylı sürüm silinemez', fn () => throws(fn () => Db::exec('DELETE FROM notice_versions WHERE id = ?', [$n['approved']['id']])));
test('metin silinemez', fn () => throws(fn () => Db::exec('DELETE FROM notices WHERE id = ?', [$n['id']]), 'silinemez'));
test('yeni sürüm taslak olarak açılır; ikinci açık sürüm açılamaz', function () use ($n1) {
    Notices::newVersion(Notices::get($n1));
    ok(Notices::get($n1)['open']['version_no'] == 2);
    throws(fn () => Notices::newVersion(Notices::get($n1)), 'açık');
});
test('yeni sürüm taslağı insert ile onaylı açılamaz (tetikleyici)', fn () => throws(fn () => Db::exec(
    "INSERT INTO notice_versions (notice_id, version_no, status, body, body_sha256, created_by, submitted_by, approved_by, approved_at)
     VALUES (?, 9, 'approved', 'x', SHA2('x', 256), ?, ?, ?, NOW())", [$n['id'], $editor['id'], $editor['id'], $approver['id']])));
Auth::actAs($editor);
Notices::submit(Notices::get($n1));
Auth::actAs($approver);
test('geri çevrilen sürüm gerekçesiyle taslağa döner', function () use ($n1) {
    Notices::reject(Notices::get($n1), 'Giriş paragrafı eksik.');
    $o = Notices::get($n1)['open'];
    ok($o['status'] === 'draft' && $o['review_note'] === 'Giriş paragrafı eksik.' && $o['body_sha256'] === null);
});
Auth::actAs($editor);
Notices::saveDraft(Notices::get($n1), ['intro' => 'Özel giriş paragrafı.']);
Notices::submit(Notices::get($n1));
Auth::actAs($approver);
Notices::approve(Notices::get($n1));
test('yeni sürüm onaylanınca eskisi "eski sürüm" olur', function () use ($n1) {
    $st = array_column(Notices::get($n1)['versions'], 'status', 'version_no');
    ok($st[2] === 'approved' && $st[1] === 'superseded' && str_contains(Notices::published($n1)['body'], 'Özel giriş paragrafı.'));
});
Auth::actAs($editor);
test('onaydan sonra faaliyet değişirse metin güncel sayılmaz', function () use ($a1, $full, $usId, $cat) {
    ok(!array_filter(array_column(Activities::issues(Activities::get($a1)), 1), static fn ($m) => str_contains($m, 'güncelleyin')));
    sleep(1);
    Activities::save($full(['retention_years' => 12, 'channels' => ['paper', 'system', 'email'], 'recipients' => [$usId], 'recipient_purpose' => [$usId => 'ERP barındırma'],
        'data' => [$cat['Kimlik'] => '5_2c', $cat['Özlük'] => '5_2cc', $cat['İletişim'] => '5_2c']]), Activities::get($a1));
    ok((bool) array_filter(array_column(Activities::issues(Activities::get($a1)), 1), static fn ($m) => str_contains($m, 'güncelleyin')));
});
$rz = Notices::create(['kind' => 'consent', 'title' => 'Bülten Açık Rıza Metni', 'subject_group_id' => $grp['Müşteri'], 'is_public' => '0',
    'activities' => [Activities::get($mkt)['id']]]);
test('açık rıza metni faaliyet başına onay kutusu üretir', function () use ($rz) {
    $body = Notices::generate(Notices::get($rz), Notices::get($rz)['open']);
    ok(substr_count($body, '[ ] Açık rıza veriyorum') === 1 && str_contains($body, 'İletişim'));
    ok(str_contains(Notices::html($body), '☐'));
});
test('yayımlanmamış (herkese kapalı) metin dışarıya gösterilmez', function () use ($rz, $approver, $editor) {
    Notices::submit(Notices::get($rz));
    Auth::actAs($approver);
    Notices::approve(Notices::get($rz));
    Auth::actAs($editor);
    ok(Notices::published($rz) === null);
});
test('HTML çevirici kaçış uygular', fn () => ok(!str_contains(Notices::html("# <script>x</script>\n- <b>"), '<script>')
    && str_contains(Notices::html("# Başlık\n- madde"), '<h1>Başlık</h1><ul><li>madde</li></ul>')));

echo "\nİlgili kişi başvuruları\n";
test('alınma zamanı gelecekte olamaz', fn () => throws(fn () => Requests::create(['received_at' => date('Y-m-d H:i', strtotime('+2 days')), 'channel' => 'kep',
    'applicant_name' => 'A', 'applicant_contact' => 'a', 'description' => 'x', 'rights' => ['learn']]), 'gelecekte'));
test('hak seçilmeden başvuru kaydedilmez', fn () => throws(fn () => Requests::create(['received_at' => date('Y-m-d H:i'), 'channel' => 'kep',
    'applicant_name' => 'A', 'applicant_contact' => 'a', 'description' => 'x', 'rights' => []]), 'hak'));
$b1 = Requests::create(['received_at' => date('Y-m-d', strtotime('-35 days')) . 'T10:00', 'channel' => 'written', 'applicant_name' => 'Ali Veli',
    'applicant_contact' => 'Adres', 'description' => 'Silinsin.', 'rights' => ['erase', 'learn']]);
test('son gün alınma tarihinden 30 gün sonra (üretilmiş kolon)', fn () => ok(Requests::get($b1)['due_date'] === date('Y-m-d', strtotime('-5 days'))));
test('süresi geçmiş başvuru sayılır', fn () => ok(Requests::stats()['overdue_n'] === 1 && Requests::daysLeft(Requests::get($b1)) === -5));
test('başvurunun alınma zamanı değiştirilemez', fn () => throws(fn () => Db::exec('UPDATE requests SET received_at = NOW() WHERE code = ?', [$b1]), 'alınma'));
test('kimlik doğrulanmadan kabul yanıtı verilemez (tetikleyici)', fn () => throws(fn () => Requests::respond(Requests::get($b1),
    ['outcome' => 'accepted', 'response' => 'Silindi.']), 'Kimliği'));
test('ret ya da kısmi kabulde gerekçe zorunlu', fn () => throws(fn () => Requests::respond(Requests::get($b1),
    ['outcome' => 'partial', 'response' => 'Kısmen.']), 'gerekçe'));
Requests::verifyIdentity(Requests::get($b1), 'Islak imzalı dilekçe');
test('kimlik doğrulanınca başvuru incelemeye geçer', fn () => ok(Requests::get($b1)['status'] === 'in_progress'));
Requests::respond(Requests::get($b1), ['outcome' => 'accepted', 'response' => 'Verileriniz silindi.']);
test('geç yanıt zaman çizelgesine işlenir', fn () => ok(str_contains((string) Db::value(
    "SELECT note FROM request_events WHERE request_id = ? AND kind = 'responded'", [Requests::get($b1)['id']]), 'aşıldı')));
test('yanıtlanmış başvuru yeniden açılamaz', fn () => throws(fn () => Db::exec("UPDATE requests SET status = 'in_progress' WHERE code = ?", [$b1]), 'yeniden'));
test('gönderilmiş yanıt değiştirilemez', fn () => throws(fn () => Db::exec("UPDATE requests SET response = 'x' WHERE code = ?", [$b1]), 'yanıt'));
test('yanıtlanmadan kapatılamaz', function () {
    $b = Requests::create(['received_at' => date('Y-m-d H:i'), 'channel' => 'kep', 'applicant_name' => 'B', 'applicant_contact' => 'b', 'description' => 'x', 'rights' => ['info']]);
    throws(fn () => Requests::close(Requests::get($b)), 'yanıtlanmadan');
});
Requests::close(Requests::get($b1));
test('kapatılmış başvuru değiştirilemez ve silinemez', function () use ($b1) {
    throws(fn () => Db::exec("UPDATE requests SET handler_user_id = NULL WHERE code = ?", [$b1]), 'Kapatılmış');
    throws(fn () => Db::exec('DELETE FROM requests WHERE code = ?', [$b1]), 'silinemez');
});
test('zaman çizelgesi değiştirilemez', fn () => throws(fn () => Db::exec('DELETE FROM request_events WHERE request_id = ?', [Requests::get($b1)['id']])));
test('süresinde yanıt oranı hesaplanır', fn () => ok(Requests::stats()['ontime_pct'] === 0 && Requests::stats()['done_n'] === 1));

echo "\nİmha\n";
test('periyodik imhada dönem zorunlu', fn () => throws(fn () => Disposal::create(['kind' => 'periodic', 'planned_date' => date('Y-m-d')]), 'dönem'));
test('başvuru üzerine imhada başvuru zorunlu', fn () => throws(fn () => Disposal::create(['kind' => 'request', 'planned_date' => date('Y-m-d'), 'request_code' => 'BSV-1']), 'bulunamadı'));
$d1 = Disposal::create(['kind' => 'periodic', 'planned_date' => date('Y-m-d'), 'period_start' => date('Y-m-d', strtotime('-6 months')), 'period_end' => date('Y-m-d')]);
test('kalemsiz imha tamamlanamaz (tetikleyici)', fn () => throws(fn () => Disposal::complete(Disposal::get($d1), []), 'satırı'));
Disposal::addItem(Disposal::get($d1), ['method' => 'delete', 'technique' => 'Kalıcı silme', 'description' => 'Aday başvuruları', 'record_count' => '12']);
test('imha zamanı gelecekte olamaz (tetikleyici)', fn () => throws(fn () => Disposal::complete(Disposal::get($d1),
    ['performed_at' => date('Y-m-d', strtotime('+3 days')) . 'T10:00']), 'gelecekte'));
Disposal::complete(Disposal::get($d1), ['performed_at' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'witness' => 'Tanık']);
test('tamamlanan imha değiştirilemez', fn () => throws(fn () => Db::exec("UPDATE disposal_runs SET witness = 'x' WHERE code = ?", [$d1]), 'değiştirilemez'));
test('tamamlanan imhaya kalem eklenemez', fn () => throws(fn () => Disposal::addItem(Disposal::get($d1),
    ['method' => 'delete', 'technique' => 'x', 'description' => 'y']), 'eklenemez'));
test('imha kaydı silinemez (3 yıl)', fn () => throws(fn () => Db::exec('DELETE FROM disposal_runs WHERE code = ?', [$d1]), 'üç yıl'));
test('periyodik takvim: son imhadan 6 ay sonra', function () {
    $s = Disposal::schedule();
    ok($s['due'] === date('Y-m-d', strtotime(date('Y-m-d', strtotime('-1 day')) . ' +6 months')) && !$s['overdue']);
});
test('imha aralığı ayarı 6 ayı aşamaz', function () {
    Db::exec("REPLACE INTO settings (k, v) VALUES ('disposal_interval_months', '12')");
    settings_reset();
    ok(Disposal::schedule()['interval'] === 6);
    Db::exec("REPLACE INTO settings (k, v) VALUES ('disposal_interval_months', '6')");
    settings_reset();
});
test('başvuru üzerine imha başvuru zaman çizelgesine işlenir', function () use ($b1) {
    $b = Requests::create(['received_at' => date('Y-m-d H:i', strtotime('-1 hour')), 'channel' => 'kep', 'applicant_name' => 'C', 'applicant_contact' => 'c', 'description' => 'x', 'rights' => ['erase']]);
    $d = Disposal::create(['kind' => 'request', 'planned_date' => date('Y-m-d'), 'request_code' => $b]);
    ok(Disposal::get($d)['request_code'] === $b && (int) Db::value("SELECT COUNT(*) FROM request_events WHERE request_id = ? AND kind = 'disposal'", [Requests::get($b)['id']]) === 1);
});

echo "\nVeri ihlalleri\n";
$hAgo = static fn (int $h): string => date('Y-m-d H:i', time() - $h * 3600);
$ihl = static fn (array $over = []): string => Breaches::create($over + ['title' => 'Dizüstü bilgisayar çalındı', 'kind' => 'lost',
    'detected_at' => $hAgo(1), 'description' => 'Araçtan çalındı.', 'activities' => [(int) Activities::get($a1)['id']]]);
test('gelecekte öğrenilmiş ihlal kaydedilmez (tetikleyici)', fn () => throws(fn () => Db::exec(
    "INSERT INTO breaches (code, title, kind, detected_at, description, created_by) VALUES ('IHL-T-1', 'x', 'other', NOW() + INTERVAL 1 DAY, 'x', ?)", [$editor['id']])));
test('ihlal öğrenilmeden önce başlamış olmalı', fn () => throws(fn () => $ihl(['started_at' => date('Y-m-d H:i', time() + 3600)]), 'başlamış'));
$late = $ihl(['detected_at' => $hAgo(80)]);
test('ihlal kodu IHL-YIL-NNNN, son an öğrenilmeden 72 saat sonra', function () use ($late) {
    $b = Breaches::get($late);
    ok((bool) preg_match('/^IHL-\d{4}-\d{4}$/', $late) && $b['deadline_at'] === Breaches::deadline($b) && Breaches::hoursLeft($b) < 0);
});
test('faaliyet seçilince veri türleri ve kişi grupları faaliyetten gelir', function () use ($late, $cat) {
    $b = Breaches::get($late);
    ok(in_array((int) $cat['Özlük'], array_map('intval', array_column($b['categories'], 'id')), true) && count($b['subjects']) === 1);
});
test('öğrenilme zamanı ve kod değiştirilemez (tetikleyici)', function () use ($late) {
    throws(fn () => Db::exec('UPDATE breaches SET detected_at = NOW() WHERE code = ?', [$late]));
    throws(fn () => Db::exec("UPDATE breaches SET code = 'IHL-1999-0001' WHERE code = ?", [$late]));
});
test('ihlal kaydı silinemez', fn () => throws(fn () => Db::exec('DELETE FROM breaches WHERE code = ?', [$late])));
test('Kurul bildirimi olmadan kapatılamaz', fn () => throws(fn () => Breaches::close(Breaches::get($late),
    ['ended_at' => $hAgo(2), 'root_cause' => 'x', 'lessons' => 'y', 'subjects_skip_reason' => 'z']), 'Kurul'));
test('72 saat aşıldıysa gecikme gerekçesi zorunlu', function () use ($late, $hAgo) {
    throws(fn () => Breaches::notifyBoard(Breaches::get($late), ['board_notified_at' => $hAgo(2)]), 'gerekçe');
    throws(fn () => Db::exec('UPDATE breaches SET board_notified_at = NOW() WHERE code = ?', [$late]));
});
test('Kurul bildirim zamanı gelecekte olamaz (tetikleyici)', fn () => throws(fn () => Db::exec(
    "UPDATE breaches SET board_notified_at = NOW() + INTERVAL 2 DAY, late_reason = 'x' WHERE code = ?", [$late])));
Breaches::notifyBoard(Breaches::get($late), ['board_notified_at' => $hAgo(2), 'late_reason' => 'Olayın kişisel veri içerdiği geç anlaşıldı.', 'board_ref' => 'VİB-1']);
test('geç bildirim saati ve gerekçesi kaydedilir', fn () => ok(Breaches::hoursToNotify(Breaches::get($late)) === 78 && Breaches::get($late)['late_reason'] !== null));
test('Kurul bildirim zamanı sonradan değiştirilemez', fn () => throws(fn () => Db::exec(
    'UPDATE breaches SET board_notified_at = NOW() - INTERVAL 1 HOUR WHERE code = ?', [$late])));
test('kişilere bildirim ya da gerekçe olmadan kapatılamaz', fn () => throws(fn () => Breaches::close(Breaches::get($late),
    ['ended_at' => $hAgo(2), 'root_cause' => 'x', 'lessons' => 'y'])));
test('kök neden ve alınan ders olmadan kapatılamaz', fn () => throws(fn () => Breaches::close(Breaches::get($late),
    ['ended_at' => $hAgo(2), 'subjects_skip_reason' => 'Cihaz şifreliydi; veriye erişilemez.'])));
Breaches::close(Breaches::get($late), ['ended_at' => $hAgo(70), 'root_cause' => 'Disk şifreleme yoktu.', 'lessons' => 'Tüm cihazlarda disk şifreleme açıldı.',
    'subjects_skip_reason' => 'Cihaz bulunup incelendi; verilere erişilmediği görüldü.']);
test('kapatılan ihlal değiştirilemez ve yeniden açılamaz', function () use ($late) {
    throws(fn () => Db::exec("UPDATE breaches SET title = 'x' WHERE code = ?", [$late]));
    throws(fn () => Db::exec("UPDATE breaches SET status = 'open' WHERE code = ?", [$late]));
    throws(fn () => Breaches::note(Breaches::get($late), 'not', null), 'Kapatılmış');
});
test('kapatılan ihlale kategori eklenemez, zaman çizelgesi silinemez', function () use ($late, $cat) {
    throws(fn () => Db::exec('INSERT INTO breach_categories (breach_id, category_id) VALUES (?, ?)', [Breaches::get($late)['id'], $cat['Finans']]));
    throws(fn () => Db::exec('DELETE FROM breach_events WHERE breach_id = ?', [Breaches::get($late)['id']]));
});
$fresh = $ihl();
test('ihlal kaydı açılınca ekibe e-posta kaydı düşer (gönderim kapalı)', fn () => ok((int) Db::value(
    "SELECT COUNT(*) FROM mail_log WHERE kind = 'breach' AND ref = ? AND status = 'skipped'", [$fresh]) >= 1));
test('süre uyarısı her eşik için bir kez gider (24 → 6 → 0)', function () use ($fresh) {
    $base = time();
    ok(Notify::breachAlerts($base) === 0, 'erken uyarı gitti');
    $n24 = (int) Db::value("SELECT COUNT(*) FROM mail_log WHERE kind = 'breach_due' AND ref = ?", ["$fresh:24"]);
    Notify::breachAlerts($base + 50 * 3600);
    Notify::breachAlerts($base + 50 * 3600);
    $after = (int) Db::value("SELECT COUNT(*) FROM mail_log WHERE kind = 'breach_due' AND ref = ?", ["$fresh:24"]);
    Notify::breachAlerts($base + 80 * 3600);
    ok($n24 === 0 && $after === count(Notify::team()) && (int) Db::value("SELECT COUNT(*) FROM mail_log WHERE ref = ?", ["$fresh:0"]) === count(Notify::team()));
});
test('gönderilemeyen süre uyarısı yalnızca o kişiye yeniden denenir', function () use ($fresh) {
    $at = time() + 80 * 3600;
    $uid = (int) Notify::team()[0]['id'];
    $n = static fn (): array => array_column(Db::all("SELECT user_id, COUNT(*) AS n FROM mail_log WHERE kind = 'breach_due' AND ref = ? GROUP BY user_id", ["$fresh:0"]), 'n', 'user_id');
    $want = $n();
    $want[$uid]++;
    Db::exec("UPDATE mail_log SET status = 'failed' WHERE kind = 'breach_due' AND ref = ? AND user_id = ?", ["$fresh:0", $uid]);
    Notify::breachAlerts($at);
    ok(count($want) > 1 && $n() == $want, 'yeniden denenmedi ya da başkasına gitti');
    Notify::breachAlerts($at);
    ok($n() == $want, 'ulaşan uyarı yinelendi');
});
test('ihlal sayaçları', fn () => ok(Breaches::stats()['pending_n'] === 1 && Breaches::stats()['open_n'] === 1));

echo "\nGüvenlik tedbirleri\n";
test('tedbir değerlendirilmeden "değerlendirilmedi" görünür', fn () => ok(Measures::get($plainMeasure)['state'] === 'unknown'));
test('uygulanan tedbir için kanıt zorunlu', fn () => throws(fn () => Measures::assess($plainMeasure, ['state' => 'implemented']), 'kanıt'));
test('kapsam dışı için gerekçe zorunlu', fn () => throws(fn () => Measures::assess($plainMeasure, ['state' => 'na']), 'kapsam'));
test('kanıtsız uygulanıyor kaydı veritabanında da reddedilir', fn () => throws(fn () => Db::exec(
    "INSERT INTO measure_reviews (measure_id, state, evidence, checked_on, user_id) VALUES (?, 'implemented', NULL, CURDATE(), ?)", [$plainMeasure, $editor['id']])));
test('değerlendirme tarihi gelecekte olamaz', fn () => throws(fn () => Measures::assess($plainMeasure,
    ['state' => 'implemented', 'evidence' => 'x', 'checked_on' => date('Y-m-d', strtotime('+3 days'))])));
Measures::assess($plainMeasure, ['state' => 'implemented', 'evidence' => 'Güvenlik duvarı kural listesi', 'checked_on' => date('Y-m-d', strtotime('-2 years'))]);
test('değerlendirme geçmişe eklenir, eskiyen değerlendirme işaretlenir', function () use ($plainMeasure) {
    $m = Measures::get($plainMeasure);
    ok($m['state'] === 'implemented' && count($m['history']) === 1 && Measures::stale($m));
});
test('değerlendirme geçmişi değiştirilemez ve silinemez', function () use ($plainMeasure) {
    throws(fn () => Db::exec("UPDATE measure_reviews SET state = 'missing' WHERE measure_id = ?", [$plainMeasure]));
    throws(fn () => Db::exec('DELETE FROM measure_reviews WHERE measure_id = ?', [$plainMeasure]));
});
test('karşılanma oranı: kısmen yarım puan, kapsam dışı sayılmaz', function () {
    $s = Measures::summary();
    $n = count(array_filter($s['rows'], static fn ($m) => $m['state'] !== 'na'));
    ok($s['pct'] === (int) round(100 / $n) && !$s['special']);
});

echo "\nÇevrim içi başvuru\n";
test('T.C. kimlik numarası denetimi', fn () => ok(Requests::validTckn('10000000146') && !Requests::validTckn('10000000145')
    && !Requests::validTckn('01234567890') && !Requests::validTckn('1000000014')));
$online = static fn (array $over = [], string $ip = '192.0.2.1'): string => Requests::createOnline($over + ['applicant_name' => 'Ece Tan',
    'applicant_id_no' => '10000000146', 'applicant_contact' => 'Moda Cad. 1 Kadıköy', 'applicant_email' => 'ece@example.test',
    'rights' => ['learn'], 'description' => 'Verilerimi öğrenmek istiyorum.', 'confirm' => '1'], $ip);
Auth::actAs(null);
test('çevrim içi başvuru kapalıyken alınmaz', fn () => throws(fn () => $online(), 'kapalı'));
Db::exec("REPLACE INTO settings (k, v) VALUES ('online_requests', '1')");
settings_reset();
test('geçersiz kimlik numarası, eksik e-posta ve onaysız başvuru reddedilir', function () use ($online) {
    throws(fn () => $online(['applicant_id_no' => '12345678901']), 'kimlik');
    throws(fn () => $online(['applicant_email' => 'yok']), 'e-posta');
    throws(fn () => $online(['confirm' => '']), 'onaylayın');
    throws(fn () => $online(['foreign' => '1', 'applicant_id_no' => 'U1234567']), 'Uyruğ');
});
$o1 = $online();
test('başvuru çevrim içi kanalla, oluşturan olmadan, kimlik doğrulanmamış kaydedilir', function () use ($o1) {
    $r = Requests::get($o1);
    ok($r['channel'] === 'online' && $r['created_by'] === null && !(int) $r['identity_verified'] && $r['applicant_id_no'] === '10000000146'
        && $r['submit_ip'] === '192.0.2.1' && $r['creator_name'] === null);
});
test('yabancı başvurucu: pasaport ve uyruk', function () use ($online) {
    $r = Requests::get($online(['foreign' => '1', 'applicant_id_no' => 'u 1234567', 'nationality' => 'Almanya'], '192.0.2.2'));
    ok($r['applicant_id_no'] === 'U1234567' && str_starts_with($r['description'], 'Uyruk: Almanya'));
});
test('aynı bağlantıdan saatte en fazla 3 başvuru', function () use ($online) {
    $online();
    $online();
    throws(fn () => $online(), 'çok sayıda');
    ok($online([], '192.0.2.3') !== '');
});
Notify::onlineRequest($o1);
test('ekibe ve başvurucuya alındı e-postası kaydı düşer', fn () => ok((int) Db::value("SELECT COUNT(*) FROM mail_log WHERE kind = 'request' AND ref = ?", [$o1]) === count(Notify::team())
    && (int) Db::value("SELECT COUNT(*) FROM mail_log WHERE kind = 'receipt' AND recipient = 'ece@example.test'") === 1));
Auth::actAs($editor);
test('kimlik numarası maskelenir', fn () => ok(Requests::maskedId('10000000146') === '•••••••0146' && Requests::maskedId(null) === '—'));
Requests::verifyIdentity(Requests::get($o1), 'Kayıtlı e-postadan doğrulama kodu');
Requests::respond(Requests::get($o1), ['outcome' => 'accepted', 'response' => 'Bilgi verildi.']);
Requests::close(Requests::get($o1));
test('başvuru kapanınca kimlik numarası silinir', fn () => ok(Requests::get($o1)['applicant_id_no'] === null && (bool) Db::value(
    "SELECT 1 FROM request_events WHERE request_id = ? AND note LIKE 'Kimlik numarası silindi%'", [Requests::get($o1)['id']])));
test('kapalı başvuruda kimlik numarası tutulamaz (CHECK)', fn () => throws(fn () => Db::exec(
    "INSERT INTO requests (code, received_at, channel, applicant_name, applicant_contact, applicant_id_no, rights, description, status, created_by)
     VALUES ('BSV-T-1', NOW(), 'kep', 'x', 'x', '10000000146', 'info', 'x', 'closed', ?)", [$editor['id']])));

echo "\nHatırlatmalar\n";
test("günlük özet: Kurul'a bildirilmemiş ihlal ekibin her üyesine", function () use ($editor, $admin, $fresh) {
    $all = Notify::digestLines();
    foreach ([$editor, $admin] as $u) {
        ok((bool) array_filter($all[(int) $u['id']] ?? [], static fn ($l) => str_contains($l, $fresh)), $u['email'] . ' özette ihlali görmüyor');
    }
});
test('özet kişi başına günde bir kez', function () {
    $first = Notify::reminders();
    $second = Notify::reminders();
    ok($first['skipped'] >= 1 && array_sum($second) === 0);
});
test('gönderilemeyen özet aynı gün yeniden denenir', function () {
    $uid = (int) Notify::team()[0]['id'];
    Db::exec("UPDATE mail_log SET status = 'failed' WHERE kind = 'digest' AND user_id = ?", [$uid]);
    ok(array_sum(Notify::reminders()) === 1 && (int) Db::value("SELECT user_id FROM mail_log WHERE kind = 'digest' ORDER BY id DESC LIMIT 1") === $uid);
    ok(array_sum(Notify::reminders()) === 0);
});

echo "\nUyum skoru\n";
$c = Compliance::compute();
test('skor 0–100 ve bileşenler hesaplanır', fn () => ok($c['score'] >= 0 && $c['score'] <= 100 && count($c['parts']) === 6));
test('bildirilmemiş standart sözleşme kritik eksik ve puan düşürür', fn () => ok(
    (bool) array_filter($c['issues'], static fn ($i) => $i['sev'] === 'crit' && str_contains($i['msg'], 'bildirilmemiş'))
    && (bool) array_filter($c['penalties'], static fn ($p) => str_contains($p['label'], 'standart sözleşme'))));
test('72 saati geçen bildirilmemiş ihlal kritik eksik ve puan düşürür', function () use ($ihl, $hAgo) {
    $code = $ihl(['detected_at' => $hAgo(100)]);
    $c = Compliance::compute();
    ok((bool) array_filter($c['issues'], static fn ($i) => $i['sev'] === 'crit' && str_contains($i['msg'], $code))
        && (bool) array_filter($c['penalties'], static fn ($p) => str_contains($p['label'], 'ihlal')));
});
test('faaliyetin dayandığı tedbir uygulanmıyorsa yüksek önemli eksik', function () use ($plainMeasure) {
    Measures::assess($plainMeasure, ['state' => 'missing']);
    ok((bool) array_filter(Compliance::compute()['issues'], static fn ($i) => $i['sev'] === 'high' && str_contains($i['msg'], 'Tedbir uygulanmıyor')));
});
test('eksikler önem sırasına göre dizilir', function () use ($c) {
    $order = ['crit' => 0, 'high' => 1, 'med' => 2, 'low' => 3];
    $seq = array_map(static fn ($i) => $order[$i['sev']], $c['issues']);
    $sorted = $seq;
    sort($sorted);
    ok($seq === $sorted);
});

echo "\nGüvenlik ve yardımcılar\n";
test('denetim izi değiştirilemez', fn () => throws(fn () => Db::exec('UPDATE audit_log SET action = ? LIMIT 1', ['x'])));
test('denetim izi silinemez', fn () => throws(fn () => Db::exec('DELETE FROM audit_log LIMIT 1')));
test('CSV formül enjeksiyonu kaçışlanır', fn () => ok(Csv::cell('=HYPERLINK("x")') === "'=HYPERLINK(\"x\")" && Csv::cell('Ali') === 'Ali'));
test('TOTP doğrulaması ve aynı kodun tekrar kullanılamaması', function () {
    $s = Totp::newSecret();
    $step = intdiv(time(), 30);
    $now = Totp::verify($s, Totp::code($s, $step));
    ok($now !== null && Totp::verify($s, Totp::code($s, $step + 20)) === null);
    ok(Totp::verify($s, Totp::code($s, $step), $now) === null, 'aynı kod ikinci kez kabul edildi');
});
test('iş günü hesabı hafta sonunu atlar', fn () => ok(Kvkk::addBusinessDays('2024-03-08', 1) === '2024-03-11'));

echo "\nSayfalar (duman testi)\n";
// Yol dosyaları kendi değişkenlerini tanımlar; testin değişkenlerini ezmesinler.
$routes = (static function (): array {
    $r = require __DIR__ . '/../src/routes.php';
    foreach (glob(__DIR__ . '/../src/routes/*.php') as $file) {
        $r = array_merge($r, require $file);
    }
    return $r;
})();
$get = static function (string $path) use ($routes): string {
    foreach ($routes as [$m, $pattern, $handler]) {
        if ($m === 'GET' && preg_match('#^' . $pattern . '$#u', $path, $match)) {
            return (string) $handler(...array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY));
        }
    }
    throw new \RuntimeException("Yol yok: $path");
};
Auth::actAs($admin);
$pages = ['/', '/activities', '/activities?status=all', "/activities/$a1", "/activities/$a1/edit", '/activities/new', '/activities/print',
    '/systems', "/systems/$sysCode", '/systems/new', '/recipients', "/recipients/$usCode", "/recipients/$usCode/edit", '/recipients/new',
    '/reference/categories', '/reference/measures', '/notices', "/notices/$n1", "/notices/$n1/edit", "/notices/$n1/v2", "/notices/$rz", '/notices/new',
    '/requests', '/requests?status=all', "/requests/$b1", "/requests/$b1/letter", '/requests/new',
    '/disposal', "/disposal/$d1", "/disposal/$d1/print", '/disposal/new', '/policy',
    '/breaches', '/breaches?show=all', '/breaches/new', "/breaches/$late", "/breaches/$late/form", "/breaches/$fresh", "/breaches/$fresh/edit",
    '/measures', "/measures/$plainMeasure", "/requests/$o1", '/basvuru', '/users', '/settings', '/setup', '/notices/new?kind=consent', '/audit', '/me/security', "/p/$n1"];
foreach ($pages as $p) {
    test("GET $p", function () use ($get, $p) {
        [$path, $q] = array_pad(explode('?', $p, 2), 2, '');
        $_GET = [];
        parse_str($q, $_GET);
        $html = $get($path);
        ok(str_contains($html, '</html>') && !str_contains($html, 'Warning:') && !str_contains($html, 'Deprecated:'), 'sayfa eksik ya da uyarı içeriyor');
    });
}
test('adım adım formlar işaretlenmiş', function () use ($get) {
    foreach (['/activities/new', '/recipients/new', '/requests/new', '/notices/new', '/setup'] as $p) {
        $html = $get($p);
        ok(str_contains($html, 'data-stepper') && substr_count($html, 'class="step') >= 3 && str_contains($html, 'data-step-submit'), "$p adım adım değil");
    }
});
test('kurulum yapılmadıysa yöneticiye panelde kurulum kartı görünür', function () use ($get) {
    Db::exec("REPLACE INTO settings (k, v) VALUES ('setup_done', '0')");
    settings_reset();
    $html = $get('/');
    Db::exec("REPLACE INTO settings (k, v) VALUES ('setup_done', '1')");
    settings_reset();
    ok(str_contains($html, 'href="/setup"') && !str_contains($get('/'), 'href="/setup"'));
});
test('kurulum sihirbazı mevcut birimleri ve kurum bilgisini doldurur', function () use ($get) {
    $html = $get('/setup');
    $dept = (string) Db::value('SELECT name FROM departments WHERE is_active = 1 ORDER BY name LIMIT 1');
    ok($dept !== '' && str_contains($html, e($dept)) && str_contains($html, 'name="org_address"'));
});
test('başvuru alındı sayfası numarayı gösterir', function () use ($get, $o1) {
    $_SESSION['basvuru_code'] = $o1;
    ok(str_contains($get('/basvuru/alindi'), $o1));
});
test('ihlal formu adım adım', fn () => ok(str_contains($get('/breaches/new'), 'data-stepper')));
test('yayımlanmamış metnin herkese açık sayfası 404', fn () => throws(fn () => $get("/p/$rz"), 'yayında değil'));
Auth::actAs($mk('viewer@test.local', 'viewer'));
test('izleyici yönetim sayfalarını açamaz', fn () => throws(fn () => $get('/users')));
test('izleyici kurulum sihirbazını açamaz', fn () => throws(fn () => $get('/setup')));
test('izleyici yeni faaliyet formunu açamaz', fn () => throws(fn () => $get('/activities/new')));

echo "\n" . ($failed ? "\033[31m$failed başarısız\033[0m, " : '') . "$passed başarılı\n";
exit($failed ? 1 : 0);
