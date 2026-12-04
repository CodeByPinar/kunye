<?php
declare(strict_types=1);

use Kunye\Auth;
use Kunye\Db;
use Kunye\HttpError;
use Kunye\Notices;
use Kunye\Reference;
use Kunye\View;

$NTC = '(?<code>(?:AYD|RZA)-\d{4}-\d{4,})';

$notice = static fn (string $code): array => Notices::get($code) ?? throw new HttpError(404, "Metin bulunamadı: $code");

/** Metne bağlanabilecek faaliyetler (taslak ve yürürlükte olanlar). */
$candidates = static fn (): array => Db::all(
    "SELECT a.id, a.code, a.name, a.status,
            (SELECT GROUP_CONCAT(x.subject_group_id) FROM activity_subjects x WHERE x.activity_id = a.id) AS group_ids,
            (SELECT COUNT(*) FROM activity_data x WHERE x.activity_id = a.id AND x.legal_basis IN ('5_1','6_3a')) AS consent_n
       FROM activities a WHERE a.status <> 'retired' ORDER BY a.name"
);

/** Bir sürüm işlemini çalıştırıp metin sayfasına döner. */
$act = static function (string $code, string $ability, callable $fn, string $ok) use ($notice): never {
    Auth::require($ability);
    $n = $notice($code);
    guard(static function () use ($n, $fn, $ok) {
        $fn($n);
        flash('ok', $ok);
    }, "/notices/$code");
};

return [
    ['GET', '/notices', static function () {
        Auth::require('view');
        return View::render('notices', ['title' => 'Aydınlatma ve açık rıza metinleri', 'rows' => Notices::list()]);
    }],

    ['GET', '/notices/new', static function () use ($candidates) {
        Auth::require('edit');
        return View::render('notice_form', [
            'title'      => 'Yeni metin',
            'n'          => null,
            'kind'       => query('kind') === 'consent' ? 'consent' : 'notice',
            'subjects'   => Reference::subjects(),
            'candidates' => $candidates(),
        ]);
    }],

    ['POST', '/notices', static function () {
        Auth::require('edit');
        guard(static function () {
            $code = Notices::create($_POST);
            flash('ok', "$code oluşturuldu. Önizlemeyi kontrol edip onaya sunun.");
            return "/notices/$code";
        }, '/notices/new');
    }],

    ['GET', "/notices/$NTC", static function (string $code) use ($notice) {
        Auth::require('view');
        $n = $notice($code);
        $open = $n['open'];
        // Taslak: metin her açılışta envanterden yeniden üretilir. Onaydaki sürüm: dondurulmuş metin.
        $preview = null;
        if ($open && $open['status'] === 'draft' && $n['activities']) {
            $preview = Notices::generate($n, $open);
        } elseif ($open && $open['status'] === 'in_review') {
            $preview = $open['body'];
        }
        return View::render('notice', [
            'title'   => $n['code'] . ' ' . $n['title'],
            'n'       => $n,
            'preview' => $preview,
            'errors'  => $open && $open['status'] === 'draft' ? Notices::validate($n) : [],
            'stale'   => $n['approved'] ? Db::all(
                'SELECT a.code, a.name, a.content_changed_at FROM notice_activities x JOIN activities a ON a.id = x.activity_id
                  WHERE x.notice_id = ? AND a.content_changed_at > ?', [$n['id'], $n['approved']['approved_at']]) : [],
        ]);
    }],

    ['GET', "/notices/$NTC/edit", static function (string $code) use ($notice, $candidates) {
        Auth::require('edit');
        $n = $notice($code);
        return View::render('notice_form', [
            'title'      => "$code ayarları",
            'n'          => $n,
            'kind'       => $n['kind'],
            'subjects'   => Reference::subjects(false),
            'candidates' => $candidates(),
        ]);
    }],

    ['POST', "/notices/$NTC/meta", static function (string $code) use ($act) {
        $act($code, 'edit', static fn ($n) => Notices::updateMeta($n, $_POST), 'Metin ayarları kaydedildi.');
    }],

    ['POST', "/notices/$NTC/draft", static function (string $code) use ($act) {
        $act($code, 'edit', static fn ($n) => Notices::saveDraft($n, $_POST), 'Taslak kaydedildi.');
    }],

    ['POST', "/notices/$NTC/submit", static function (string $code) use ($act) {
        $act($code, 'edit', static fn ($n) => Notices::submit($n), 'Metin envanterden üretildi ve onaya sunuldu.');
    }],

    ['POST', "/notices/$NTC/approve", static function (string $code) use ($act) {
        $act($code, 'approve', static fn ($n) => Notices::approve($n), 'Sürüm onaylandı ve yayında.');
    }],

    ['POST', "/notices/$NTC/reject", static function (string $code) use ($act) {
        $act($code, 'approve', static fn ($n) => Notices::reject($n, post('note')), 'Sürüm taslağa geri çevrildi.');
    }],

    ['POST', "/notices/$NTC/new-version", static function (string $code) use ($act) {
        $act($code, 'edit', static fn ($n) => Notices::newVersion($n), 'Yeni sürüm taslağı açıldı.');
    }],

    ['POST', "/notices/$NTC/delete-draft", static function (string $code) use ($act) {
        $act($code, 'edit', static fn ($n) => Notices::deleteDraft($n), 'Taslak silindi.');
    }],

    ['POST', "/notices/$NTC/retire", static function (string $code) use ($act) {
        $act($code, 'approve', static fn ($n) => Notices::retire($n), 'Metin yayından kaldırıldı.');
    }],

    ['GET', "/notices/$NTC/v(?<no>\d+)", static function (string $code, string $no) use ($notice) {
        Auth::require('view');
        $n = $notice($code);
        $v = current(array_filter($n['versions'], static fn ($x) => (int) $x['version_no'] === (int) $no)) ?: throw new HttpError(404);
        if ($v['body'] === null) {
            redirect("/notices/$code");
        }
        return View::render('notice_version', [
            'title' => "$code v$no",
            'n'     => $n,
            'v'     => $v,
            'ok'    => hash('sha256', $v['body']) === $v['body_sha256'],
            'back'  => "/notices/$code",
        ], 'layout_print');
    }],

    // Herkese açık sayfa: oturum gerekmez; web sitesine bağlantı verilir.
    ['GET', "/p/$NTC", static function (string $code) {
        $p = Notices::published($code) ?? throw new HttpError(404, 'Bu metin yayında değil.');
        return View::render('public_notice', ['title' => $p['title'], 'p' => $p], 'layout_public');
    }],
];
