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
use Kunye\Compliance;
use Kunye\Csv;
use Kunye\Db;
use Kunye\Disposal;
use Kunye\Kvkk;
use Kunye\Notices;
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
test('12 ilgili kişi grubu, 25 tedbir (5 özel)', fn () => ok((int) Db::value('SELECT COUNT(*) FROM subject_groups') === 12
    && (int) Db::value('SELECT COUNT(*) FROM measures') === 25 && (int) Db::value('SELECT COUNT(*) FROM measures WHERE special = 1') === 5));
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
Kvkk::resetHolidays();
test('5 iş günü bayramı atlar, arife iş günü sayılır (Kurban 2026)', fn () => ok(Kvkk::addBusinessDays('2026-05-22', 5) === '2026-06-03'));
test('5 iş günü Ramazan Bayramını atlar (2026)', fn () => ok(Kvkk::addBusinessDays('2026-03-17', 5) === '2026-03-25'));
test('yılbaşı tatili yıl geçişinde düşülür', fn () => ok(Kvkk::addBusinessDays('2026-12-31', 5) === '2027-01-08'));
test('takvimin kapsamadığı yıl bildirilir', fn () => ok(Kvkk::uncoveredYears('2024-03-01', '2024-03-08') === [2024]
    && Kvkk::uncoveredYears('2026-12-31', '2027-01-08') === []));
test('kapsanmayan yıla taşan, bildirilmemiş standart sözleşmede uyarı çıkar', fn () => ok((bool) array_filter(Registers::recipientIssues(['role' => 'processor',
    'dpa_signed_at' => '2024-01-02', 'transfer_mechanism' => 'scc', 'scc_signed_at' => '2024-01-02', 'scc_notified_at' => null]),
    static fn ($i) => str_contains($i[1], 'Tatil takvimi 2024'))));
test('m.6/3-f etiketi kanun metniyle uyumlu', fn () => ok(str_contains(Kvkk::BASES_SPECIAL['6_3f'], 'sosyal hizmetler ve sosyal yardım')));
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

echo "\nUyum skoru\n";
$c = Compliance::compute();
test('skor 0–100 ve bileşenler hesaplanır', fn () => ok($c['score'] >= 0 && $c['score'] <= 100 && count($c['parts']) === 5));
test('bildirilmemiş standart sözleşme kritik eksik ve puan düşürür', fn () => ok(
    (bool) array_filter($c['issues'], static fn ($i) => $i['sev'] === 'crit' && str_contains($i['msg'], 'bildirilmemiş'))
    && (bool) array_filter($c['penalties'], static fn ($p) => str_contains($p['label'], 'standart sözleşme'))));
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
    '/disposal', "/disposal/$d1", "/disposal/$d1/print", '/disposal/new', '/policy', '/users', '/settings', '/setup', '/notices/new?kind=consent', '/audit', '/me/security', "/p/$n1"];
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
test('yayımlanmamış metnin herkese açık sayfası 404', fn () => throws(fn () => $get("/p/$rz"), 'yayında değil'));
Auth::actAs($mk('viewer@test.local', 'viewer'));
test('izleyici yönetim sayfalarını açamaz', fn () => throws(fn () => $get('/users')));
test('izleyici kurulum sihirbazını açamaz', fn () => throws(fn () => $get('/setup')));
test('izleyici yeni faaliyet formunu açamaz', fn () => throws(fn () => $get('/activities/new')));

echo "\n" . ($failed ? "\033[31m$failed başarısız\033[0m, " : '') . "$passed başarılı\n";
exit($failed ? 1 : 0);
