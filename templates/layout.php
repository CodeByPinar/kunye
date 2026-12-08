<?php
use Kunye\Auth;
use Kunye\Db;
$me = Auth::user();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// Gruplu kenar çubuğu: [başlık => [href => [etiket, yetki, rozet-anahtarı, ikon]]]
$groups = [
    'Genel' => [
        '/' => ['Panel', 'view', null, 'home'],
    ],
    'Envanter' => [
        '/activities' => ['İşleme faaliyetleri', 'view', 'drafts', 'list'],
        '/recipients' => ['Alıcılar', 'view', 'transfers', 'truck'],
        '/systems'    => ['Kayıt ortamları', 'view', null, 'server'],
    ],
    'Kişiler' => [
        '/notices'  => ['Aydınlatma metinleri', 'view', 'review', 'doc'],
        '/requests' => ['Kişi başvuruları', 'view', 'requests', 'inbox'],
    ],
    'Güvenlik' => [
        '/breaches' => ['Veri ihlalleri', 'view', 'breaches', 'alert'],
        '/measures' => ['Güvenlik tedbirleri', 'view', 'measures', 'shield'],
    ],
    'İmha' => [
        '/disposal' => ['İmha kayıtları', 'view', 'disposal', 'trash'],
        '/policy'   => ['Saklama ve imha politikası', 'view', null, 'print'],
    ],
    'Listeler' => [
        '/reference/categories'  => ['Veri türleri', 'view', null, 'tags'],
        '/reference/subjects'    => ['Kişi grupları', 'view', null, 'users'],
        '/reference/measures'    => ['Tedbir listesi', 'view', null, 'lock'],
        '/reference/departments' => ['Birimler', 'view', null, 'folder'],
    ],
    'Yönetim' => [
        '/users'    => ['Kullanıcılar', 'admin', null, 'users'],
        '/settings' => ['Ayarlar', 'admin', null, 'sliders'],
        '/audit'    => ['Denetim izi', 'admin', null, 'history'],
    ],
];
$badges = [];
if ($me) {
    // Kenar çubuğu sayaçları: tek sorgu.
    $b = Db::one(
        "SELECT (SELECT COUNT(*) FROM activities WHERE status = 'draft') AS drafts,
                (SELECT COUNT(*) FROM requests WHERE status IN ('received','in_progress') AND due_date <= CURDATE() + INTERVAL ? DAY) AS requests,
                (SELECT COUNT(*) FROM notice_versions WHERE status = 'in_review') AS review,
                (SELECT COUNT(*) FROM disposal_runs WHERE status = 'planned' AND planned_date < CURDATE()) AS disposal,
                (SELECT COUNT(*) FROM recipients WHERE is_active = 1 AND transfer_mechanism = 'scc' AND scc_notified_at IS NULL) AS transfers,
                (SELECT COUNT(*) FROM breaches WHERE status = 'open' AND board_notified_at IS NULL) AS breaches,
                (SELECT COUNT(*) FROM measures m WHERE m.is_active = 1 AND m.state = 'missing'
                    AND EXISTS (SELECT 1 FROM activity_measures am JOIN activities a ON a.id = am.activity_id AND a.status = 'active' WHERE am.measure_id = m.id)) AS measures",
        [(int) setting('request_warn_days', '7')]
    );
    $badges = array_map('intval', $b ?? []);
}
// En uzun eşleşen bağlantı etkin sayılır.
$best = '';
foreach ($groups as $items) {
    foreach (array_keys($items) as $href) {
        $hit = $href === '/' ? $path === '/' : ($path === $href || str_starts_with($path, $href . '/') || str_starts_with($path, $href . '.'));
        if ($hit && strlen($href) > strlen($best)) {
            $best = $href;
        }
    }
}
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= e($title ?? 'Künye') ?> · Künye</title>
<script src="/assets/theme.js"></script>
<link rel="stylesheet" href="/assets/app.css">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<script src="/assets/app.js" defer></script>
</head>
<body>
<a class="skip" href="#icerik">İçeriğe geç</a>
<div class="shell<?= $me ? '' : ' no-side' ?>">
<?php if ($me): ?>
  <aside class="side" id="yan-menu">
    <a class="brand" href="/">
      <span class="brand-mark">K</span>
      <span class="brand-text"><b>Künye</b><small><?= e(setting('org_name')) ?></small></span>
    </a>
    <nav class="side-nav" aria-label="Ana menü">
      <?php foreach ($groups as $g => $items):
        $visible = array_filter($items, static fn ($i) => Auth::can($i[1]));
        if (!$visible) continue; ?>
        <div class="side-group">
          <p class="side-title"><?= e($g) ?></p>
          <?php foreach ($visible as $href => [$label, $_, $badge, $ic]): $n = $badge ? ($badges[$badge] ?? 0) : 0; ?>
            <a href="<?= e($href) ?>"<?= $best === $href ? ' class="on" aria-current="page"' : '' ?>>
              <?= icon($ic) ?>
              <span class="lbl"><?= e($label) ?></span>
              <?php if ($n): ?><span class="side-badge<?= $badge === 'drafts' ? ' soft' : '' ?>"><?= $n ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>
    <p class="side-foot">KVKK · v<?= e(KUNYE_VERSION) ?></p>
  </aside>
  <button class="scrim" type="button" data-menu aria-label="Menüyü kapat" tabindex="-1"></button>
<?php endif; ?>
  <div class="main">
    <?php if ($me): ?>
    <header class="top">
      <button class="icon-btn menu-btn" type="button" data-menu aria-controls="yan-menu" aria-label="Menü"><?= icon('menu') ?></button>
      <form class="top-search" method="get" action="/activities" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" placeholder="Faaliyet ara: kod, ad, amaç…" aria-label="Faaliyet ara" value="<?= e($path === '/activities' ? query('q') : '') ?>">
        <input type="hidden" name="status" value="all">
      </form>
      <div class="top-right">
        <button class="icon-btn theme-btn" type="button" data-theme-toggle aria-label="Açık / koyu tema" title="Açık / koyu tema"><?= icon('moon', 'only-light') ?><?= icon('sun', 'only-dark') ?></button>
        <a class="who" href="/me/security" title="Hesap ve güvenlik">
          <span class="avatar"><?= e(initials($me['name'])) ?></span>
          <span class="who-text"><b><?= e($me['name']) ?></b><small><?= e(ROLES[$me['role']]) ?><?= (int) ($me['totp_enabled'] ?? 0) ? ' · 2FA' : '' ?></small></span>
        </a>
        <form method="post" action="/logout"><?= csrf_field() ?><button class="icon-btn" aria-label="Çıkış" title="Çıkış"><?= icon('logout') ?></button></form>
      </div>
    </header>
    <?php endif; ?>
    <main class="wrap" id="icerik">
      <?php foreach (take_flashes() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= icon($f['type'] === 'ok' ? 'check' : 'alert') ?><span><?= e($f['message']) ?></span></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
    <footer class="foot muted">Künye <?= e(KUNYE_VERSION) ?> · KVKK envanter, aydınlatma, başvuru ve imha kayıtları · <?= e(setting('org_name')) ?></footer>
  </div>
</div>
</body>
</html>
