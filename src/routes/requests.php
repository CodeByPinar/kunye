<?php
declare(strict_types=1);

use Kunye\Activities;
use Kunye\Auth;
use Kunye\Db;
use Kunye\Disposal;
use Kunye\HttpError;
use Kunye\Reference;
use Kunye\Registers;
use Kunye\Requests;
use Kunye\View;

$BSV = '(?<code>BSV-\d{4}-\d{4,})';
$IMH = '(?<code>IMH-\d{4}-\d{4,})';

$request = static fn (string $code): array => Requests::get($code) ?? throw new HttpError(404, "Başvuru bulunamadı: $code");
$run = static fn (string $code): array => Disposal::get($code) ?? throw new HttpError(404, "İmha kaydı bulunamadı: $code");

/** Başvuru işlemi: yetki, çalıştır, mesaj, başvuru sayfasına dön. */
$onRequest = static function (string $code, callable $fn, string $ok) use ($request): never {
    Auth::require('edit');
    $r = $request($code);
    guard(static function () use ($r, $fn, $ok) {
        $fn($r);
        flash('ok', $ok);
    }, "/requests/$code");
};

return [
    // ---------------------------------------------------------------- Başvurular
    ['GET', '/requests', static function () {
        Auth::require('view');
        $f = ['status' => query('status', 'open'), 'q' => query('q')];
        return View::render('requests', [
            'title' => 'İlgili kişi başvuruları',
            'f'     => $f,
            'rows'  => Requests::list($f),
            'stats' => Requests::stats(),
        ]);
    }],

    ['GET', '/requests/new', static function () {
        Auth::require('edit');
        return View::render('request_form', ['title' => 'Yeni başvuru', 'subjects' => Reference::subjects()]);
    }],

    ['POST', '/requests', static function () {
        Auth::require('edit');
        guard(static function () {
            $code = Requests::create($_POST);
            flash('ok', "$code kaydedildi. Yanıt için son gün başvuru sayfasında.");
            return "/requests/$code";
        }, '/requests/new');
    }],

    ['GET', "/requests/$BSV", static function (string $code) use ($request) {
        Auth::require('view');
        $r = $request($code);
        return View::render('request', ['title' => $r['code'], 'r' => $r, 'left' => Requests::daysLeft($r)]);
    }],

    ['GET', "/requests/$BSV/letter", static function (string $code) use ($request) {
        Auth::require('view');
        $r = $request($code);
        if ($r['responded_at'] === null) {
            redirect("/requests/$code");
        }
        return View::render('request_letter', ['title' => "$code yanıt yazısı", 'r' => $r, 'back' => "/requests/$code"], 'layout_print');
    }],

    ['POST', "/requests/$BSV/identity", static function (string $code) use ($onRequest) {
        $onRequest($code, static fn ($r) => Requests::verifyIdentity($r, post('method')), 'Kimlik doğrulaması kaydedildi.');
    }],

    ['POST', "/requests/$BSV/assign", static function (string $code) use ($onRequest) {
        $onRequest($code, static fn ($r) => Requests::assign($r, id_or_null(post('handler_user_id')), post('note')), 'Sorumlu atandı.');
    }],

    ['POST', "/requests/$BSV/note", static function (string $code) use ($onRequest) {
        $onRequest($code, static fn ($r) => Requests::note($r, post('note')), 'Not eklendi.');
    }],

    ['POST', "/requests/$BSV/respond", static function (string $code) use ($onRequest) {
        $onRequest($code, static fn ($r) => Requests::respond($r, $_POST), 'Yanıt kaydedildi.');
    }],

    ['POST', "/requests/$BSV/close", static function (string $code) use ($onRequest) {
        $onRequest($code, static fn ($r) => Requests::close($r), 'Başvuru kapatıldı.');
    }],

    // ---------------------------------------------------------------- İmha
    ['GET', '/disposal', static function () {
        Auth::require('view');
        $st = query('status');
        return View::render('disposals', [
            'title'    => 'İmha kayıtları',
            'status'   => $st,
            'rows'     => Disposal::list(['status' => $st]),
            'schedule' => Disposal::schedule(),
        ]);
    }],

    ['GET', '/disposal/new', static function () {
        Auth::require('edit');
        $sch = Disposal::schedule();
        $last = $sch['last'] ? substr($sch['last']['performed_at'], 0, 10) : null;
        return View::render('disposal_form', [
            'title'    => 'Yeni imha işlemi',
            'kind'     => query('kind', 'periodic'),
            'request'  => query('request'),
            'schedule' => $sch,
            'defaults' => [
                'planned_date' => $sch['due'] && $sch['due'] > date('Y-m-d') ? $sch['due'] : date('Y-m-d', strtotime('+7 days')),
                'period_start' => $last ? date('Y-m-d', strtotime("$last +1 day")) : date('Y-m-d', strtotime('-6 months')),
                'period_end'   => date('Y-m-d'),
            ],
        ]);
    }],

    ['POST', '/disposal', static function () {
        Auth::require('edit');
        guard(static function () {
            $code = Disposal::create($_POST);
            flash('ok', "$code planlandı. İmha edilecek kayıtları ekleyin.");
            return "/disposal/$code";
        }, '/disposal/new?kind=' . rawurlencode(post('kind')));
    }],

    ['GET', "/disposal/$IMH", static function (string $code) use ($run) {
        Auth::require('view');
        $d = $run($code);
        // Periyodik imhada saklama süresi dolmuş olabilecek faaliyetler öneri olarak gösterilir.
        $acts = Db::all("SELECT a.id, a.code, a.name, a.retention_months, a.retention_trigger, a.disposal_method
                           FROM activities a WHERE a.status <> 'draft' AND a.retention_months IS NOT NULL ORDER BY a.name");
        return View::render('disposal', [
            'title'      => $d['code'],
            'd'          => $d,
            'acts'       => $acts,
            'categories' => Reference::categories(false),
            'systems'    => Registers::systems(),
        ]);
    }],

    ['GET', "/disposal/$IMH/print", static function (string $code) use ($run) {
        Auth::require('view');
        $d = $run($code);
        return View::render('disposal_print', ['title' => "$code imha tutanağı", 'd' => $d, 'back' => "/disposal/$code"], 'layout_print');
    }],

    ['POST', "/disposal/$IMH/items", static function (string $code) use ($run) {
        Auth::require('edit');
        $d = $run($code);
        guard(static function () use ($d) {
            Disposal::addItem($d, $_POST);
            flash('ok', 'Kayıt eklendi.');
        }, "/disposal/$code");
    }],

    ['POST', "/disposal/$IMH/items/(?<id>\d+)/delete", static function (string $code, string $id) use ($run) {
        Auth::require('edit');
        $d = $run($code);
        guard(static function () use ($d, $id) {
            Disposal::removeItem($d, (int) $id);
            flash('ok', 'Kayıt çıkarıldı.');
        }, "/disposal/$code");
    }],

    ['POST', "/disposal/$IMH/complete", static function (string $code) use ($run) {
        Auth::require('edit');
        $d = $run($code);
        guard(static function () use ($d) {
            Disposal::complete($d, $_POST);
            flash('ok', 'İmha tamamlandı. Kayıt artık değiştirilemez ve en az 3 yıl saklanır.');
        }, "/disposal/$code");
    }],

    ['POST', "/disposal/$IMH/cancel", static function (string $code) use ($run) {
        Auth::require('edit');
        $d = $run($code);
        guard(static function () use ($d) {
            Disposal::cancel($d, post('reason'));
            flash('ok', 'İmha işlemi iptal edildi.');
        }, "/disposal/$code");
    }],

    // Kişisel veri saklama ve imha politikası (Yönetmelik m.5): envanterden üretilir.
    ['GET', '/policy', static function () {
        Auth::require('view');
        $acts = array_map(static fn ($r) => Activities::get($r['code']),
            Db::all("SELECT code FROM activities WHERE status = 'active' ORDER BY department_id, name"));
        return View::render('policy_print', [
            'title'    => 'Kişisel veri saklama ve imha politikası',
            'acts'     => $acts,
            'systems'  => Registers::systems(true),
            'measures' => Reference::measures(),
            'schedule' => Disposal::schedule(),
            'back'     => '/disposal',
        ], 'layout_print');
    }],
];
