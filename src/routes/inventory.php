<?php
declare(strict_types=1);

use Kunye\Activities;
use Kunye\Auth;
use Kunye\Csv;
use Kunye\Db;
use Kunye\HttpError;
use Kunye\Kvkk;
use Kunye\Reference;
use Kunye\Registers;
use Kunye\View;

$ACT = '(?<code>ISL-\d{4}-\d{4,})';
$ORT = '(?<code>ORT-\d{4}-\d{4,})';
$ALC = '(?<code>ALC-\d{4}-\d{4,})';
$LIST = '(?<list>categories|subjects|measures|departments)';

$activity = static fn (string $code): array => Activities::get($code) ?? throw new HttpError(404, "Faaliyet bulunamadı: $code");

/** Faaliyet formu için seçenek listeleri. */
$formLists = static fn (): array => [
    'depts'      => Reference::departments(),
    'categories' => Reference::categories(),
    'subjects'   => Reference::subjects(),
    'measures'   => Reference::measures(),
    'systems'    => Registers::systems(true),
    'recipients' => Registers::recipients(true),
];

/** Faaliyet kaydını form alanlarına çevirir; doğrulama hatasından dönüşte son girilenler kullanılır. */
$toInput = static function (?array $a): array {
    $old = $_SESSION['old_activity'] ?? null;
    unset($_SESSION['old_activity']);
    if (is_array($old) && ($old['_code'] ?? '') === ($a['code'] ?? '')) {
        return $old;
    }
    if ($a === null) {
        return ['channels' => [], 'data' => [], 'data_note' => [], 'subjects' => [], 'systems' => [], 'measures' => [], 'recipients' => [], 'recipient_purpose' => []];
    }
    $m = (int) $a['retention_months'];
    return [
        'name' => $a['name'], 'department_id' => $a['department_id'], 'owner_user_id' => $a['owner_user_id'], 'purpose' => $a['purpose'],
        'description' => $a['description'], 'channels' => set_list($a['channels']), 'collection_note' => $a['collection_note'],
        'automated_decision' => (int) $a['automated_decision'] ? '1' : '', 'retention_years' => $m ? intdiv($m, 12) : '',
        'retention_months' => $m ? $m % 12 : '', 'retention_trigger' => $a['retention_trigger'], 'retention_basis' => $a['retention_basis'],
        'disposal_method' => $a['disposal_method'],
        'data' => array_column($a['data'], 'legal_basis', 'category_id'),
        'data_note' => array_column($a['data'], 'note', 'category_id'),
        'subjects' => array_column($a['subjects'], 'id'), 'systems' => array_column($a['systems'], 'id'),
        'measures' => array_column($a['measures'], 'id'), 'recipients' => array_column($a['recipients'], 'id'),
        'recipient_purpose' => array_column($a['recipients'], 'transfer_purpose', 'id'),
    ];
};

$filters = static fn (): array => [
    'status'   => query('status', 'current'),
    'dept'     => query('dept'),
    'category' => query('category'),
    'subject'  => query('subject'),
    'special'  => query('special'),
    'abroad'   => query('abroad'),
    'q'        => query('q'),
];

return [
    // ---------------------------------------------------------------- Faaliyetler
    ['GET', '/activities', static function () use ($filters) {
        Auth::require('view');
        $f = $filters();
        return View::render('activities', [
            'title'      => 'İşleme envanteri',
            'f'          => $f,
            'rows'       => Activities::list($f),
            'depts'      => Reference::departments(false),
            'categories' => Reference::categories(false),
            'subjects'   => Reference::subjects(false),
        ]);
    }],

    // VERBİS'e girişte kullanılan düzen: her satır bir faaliyet × veri kategorisi.
    ['GET', '/activities\.csv', static function () {
        Auth::require('view');
        $rows = [];
        foreach (Db::all("SELECT code FROM activities WHERE status = 'active' ORDER BY code") as $r) {
            $a = Activities::get($r['code']);
            $subjects = implode(', ', array_column($a['subjects'], 'name'));
            $groups = implode(', ', array_unique(array_column($a['recipients'], 'recipient_group')));
            $abroad = implode(', ', array_map(static fn ($x) => $x['recipient_group'] . ' (' . Kvkk::country($x['country']) . ')',
                array_filter($a['recipients'], static fn ($x) => $x['country'] !== 'TR')));
            $tech = implode(', ', array_column(array_filter($a['measures'], static fn ($m) => $m['kind'] === 'technical'), 'name'));
            $adm = implode(', ', array_column(array_filter($a['measures'], static fn ($m) => $m['kind'] === 'administrative'), 'name'));
            foreach ($a['data'] as $d) {
                $rows[] = [$a['code'], $a['name'], $a['dept_name'], $a['purpose'], $d['name'], (int) $d['special'] ? 'Evet' : 'Hayır',
                    Kvkk::baseLabel($d['legal_basis']), $subjects, $groups, $abroad, fmt_months((int) $a['retention_months']),
                    $a['retention_basis'], Kvkk::DISPOSAL_METHODS[$a['disposal_method']] ?? '', $tech, $adm];
            }
        }
        Csv::send('isleme-envanteri-' . date('Ymd') . '.csv', ['Kod', 'Faaliyet', 'Birim', 'Amaç', 'Veri kategorisi', 'Özel nitelikli',
            'Hukuki sebep', 'İlgili kişi grupları', 'Alıcı grupları', 'Yurt dışı aktarım', 'Azami saklama süresi', 'Saklama dayanağı',
            'İmha yöntemi', 'Teknik tedbirler', 'İdari tedbirler'], $rows);
    }],

    ['GET', '/activities/print', static function () {
        Auth::require('view');
        $acts = array_map(static fn ($r) => Activities::get($r['code']),
            Db::all("SELECT code FROM activities WHERE status = 'active' ORDER BY department_id, name"));
        return View::render('inventory_print', ['title' => 'Kişisel veri işleme envanteri', 'acts' => $acts, 'back' => '/activities'], 'layout_print');
    }],

    ['GET', '/activities/new', static function () use ($formLists, $toInput) {
        Auth::require('edit');
        return View::render('activity_form', ['title' => 'Yeni işleme faaliyeti', 'a' => null, 'in' => $toInput(null)] + $formLists());
    }],

    ['POST', '/activities', static function () {
        Auth::require('edit');
        $_SESSION['old_activity'] = $_POST + ['_code' => ''];
        guard(static function () {
            $code = Activities::save($_POST);
            unset($_SESSION['old_activity']);
            flash('ok', "$code taslak olarak kaydedildi. Eksikleri tamamlayıp yürürlüğe alın.");
            return "/activities/$code";
        }, '/activities/new');
    }],

    ['GET', "/activities/$ACT", static function (string $code) use ($activity) {
        Auth::require('view');
        $a = $activity($code);
        return View::render('activity', [
            'title'     => $a['code'] . ' ' . $a['name'],
            'a'         => $a,
            'issues'    => Activities::issues($a),
            'disposals' => Db::all('SELECT d.code, d.kind, d.status, d.performed_at, d.planned_date, SUM(i.record_count) AS records
                                      FROM disposal_items i JOIN disposal_runs d ON d.id = i.run_id WHERE i.activity_id = ?
                                  GROUP BY d.id ORDER BY d.id DESC LIMIT 10', [$a['id']]),
        ]);
    }],

    ['GET', "/activities/$ACT/edit", static function (string $code) use ($activity, $formLists, $toInput) {
        Auth::require('edit');
        $a = $activity($code);
        if ($a['status'] === 'retired') {
            flash('error', 'Sona ermiş faaliyet değiştirilemez.');
            redirect("/activities/$code");
        }
        return View::render('activity_form', ['title' => "$code düzenle", 'a' => $a, 'in' => $toInput($a)] + $formLists());
    }],

    ['POST', "/activities/$ACT", static function (string $code) use ($activity) {
        Auth::require('edit');
        $a = $activity($code);
        $_SESSION['old_activity'] = $_POST + ['_code' => $a['code']];
        guard(static function () use ($a) {
            Activities::save($_POST, $a);
            unset($_SESSION['old_activity']);
            flash('ok', 'Faaliyet güncellendi.');
            return "/activities/{$a['code']}";
        }, "/activities/$code/edit");
    }],

    ['POST', "/activities/$ACT/status", static function (string $code) use ($activity) {
        Auth::require('edit');
        $a = $activity($code);
        guard(static function () use ($a) {
            $to = post('status');
            Activities::setStatus($a, $to);
            flash('ok', $to === 'active' ? 'Faaliyet yürürlüğe alındı.' : ($to === 'retired' ? 'Faaliyet sona erdirildi.' : 'Faaliyet taslağa alındı.'));
        }, "/activities/$code");
    }],

    ['POST', "/activities/$ACT/review", static function (string $code) use ($activity) {
        Auth::require('edit');
        $a = $activity($code);
        guard(static function () use ($a) {
            Activities::review($a);
            flash('ok', 'Gözden geçirme kaydedildi.');
        }, "/activities/$code");
    }],

    ['POST', "/activities/$ACT/delete", static function (string $code) use ($activity) {
        Auth::require('edit');
        $a = $activity($code);
        guard(static function () use ($a) {
            Activities::delete($a);
            flash('ok', "{$a['code']} silindi.");
            return '/activities?status=draft';
        }, "/activities/$code");
    }],

    // ---------------------------------------------------------------- Kayıt ortamları
    ['GET', '/systems', static function () {
        Auth::require('view');
        return View::render('systems', ['title' => 'Kayıt ortamları', 'rows' => Registers::systems()]);
    }],

    ['GET', '/systems/new', static function () {
        Auth::require('edit');
        return View::render('system_form', ['title' => 'Yeni kayıt ortamı', 's' => null, 'acts' => []]);
    }],

    ['POST', '/systems', static function () {
        Auth::require('edit');
        guard(static function () {
            $code = Registers::saveSystem($_POST);
            flash('ok', "$code eklendi.");
            return '/systems';
        }, '/systems/new');
    }],

    ['GET', "/systems/$ORT", static function (string $code) {
        Auth::require('view');
        $s = Registers::system($code) ?? throw new HttpError(404);
        $acts = Db::all('SELECT a.code, a.name, a.status FROM activity_systems x JOIN activities a ON a.id = x.activity_id
                          WHERE x.system_id = ? ORDER BY a.status, a.name', [$s['id']]);
        return View::render('system_form', ['title' => $s['code'] . ' ' . $s['name'], 's' => $s, 'acts' => $acts]);
    }],

    ['POST', "/systems/$ORT", static function (string $code) {
        Auth::require('edit');
        $s = Registers::system($code) ?? throw new HttpError(404);
        guard(static function () use ($s) {
            Registers::saveSystem($_POST, $s);
            flash('ok', 'Kayıt ortamı güncellendi.');
            return '/systems';
        }, "/systems/$code");
    }],

    // ---------------------------------------------------------------- Alıcılar
    ['GET', '/recipients', static function () {
        Auth::require('view');
        return View::render('recipients', ['title' => 'Alıcılar ve aktarımlar', 'rows' => Registers::recipients()]);
    }],

    ['GET', '/recipients/new', static function () {
        Auth::require('edit');
        return View::render('recipient_form', ['title' => 'Yeni alıcı', 'r' => null]);
    }],

    ['POST', '/recipients', static function () {
        Auth::require('edit');
        guard(static function () {
            $code = Registers::saveRecipient($_POST);
            flash('ok', "$code eklendi.");
            return "/recipients/$code";
        }, '/recipients/new');
    }],

    ['GET', "/recipients/$ALC", static function (string $code) {
        Auth::require('view');
        $r = Registers::recipient($code) ?? throw new HttpError(404);
        return View::render('recipient', [
            'title'  => $r['code'] . ' ' . $r['name'],
            'r'      => $r,
            'issues' => Registers::recipientIssues($r),
            'acts'   => Db::all('SELECT a.code, a.name, a.status, x.purpose FROM activity_recipients x JOIN activities a ON a.id = x.activity_id
                                  WHERE x.recipient_id = ? ORDER BY a.status, a.name', [$r['id']]),
        ]);
    }],

    ['GET', "/recipients/$ALC/edit", static function (string $code) {
        Auth::require('edit');
        $r = Registers::recipient($code) ?? throw new HttpError(404);
        return View::render('recipient_form', ['title' => "$code düzenle", 'r' => $r]);
    }],

    ['POST', "/recipients/$ALC", static function (string $code) {
        Auth::require('edit');
        $r = Registers::recipient($code) ?? throw new HttpError(404);
        guard(static function () use ($r) {
            Registers::saveRecipient($_POST, $r);
            flash('ok', 'Alıcı güncellendi.');
            return "/recipients/{$r['code']}";
        }, "/recipients/$code/edit");
    }],

    // ---------------------------------------------------------------- Başvuru listeleri
    ['GET', "/reference/$LIST", static function (string $list) {
        Auth::require('view');
        return View::render('reference', [
            'title' => Reference::LISTS[$list]['title'],
            'list'  => $list,
            'rows'  => Reference::withUsage($list),
        ]);
    }],

    ['POST', "/reference/$LIST", static function (string $list) {
        Auth::require('admin');
        guard(static function () use ($list) {
            Reference::add($list, $_POST);
            flash('ok', 'Eklendi.');
        }, "/reference/$list");
    }],

    ['POST', "/reference/$LIST/(?<id>\d+)/toggle", static function (string $list, string $id) {
        Auth::require('admin');
        guard(static function () use ($list, $id) {
            Reference::toggle($list, (int) $id);
            flash('ok', 'Güncellendi.');
        }, "/reference/$list");
    }],
];
