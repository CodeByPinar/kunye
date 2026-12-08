<?php
declare(strict_types=1);

// Veri ihlalleri, teknik ve idari tedbirler, çevrim içi başvuru formu, e-posta denemesi.

use Kunye\Activities;
use Kunye\Audit;
use Kunye\Auth;
use Kunye\Breaches;
use Kunye\Db;
use Kunye\HttpError;
use Kunye\Mailer;
use Kunye\Measures;
use Kunye\Notify;
use Kunye\Reference;
use Kunye\Requests;
use Kunye\View;

$IHL = '(?<code>IHL-\d{4}-\d{4})';
$breach = static fn (string $code): array => Breaches::get($code) ?? throw new HttpError(404, 'İhlal kaydı bulunamadı.');
$formLists = static fn (): array => [
    'categories' => Reference::categories(),
    'subjects'   => Reference::subjects(),
    'activities' => Db::all("SELECT id, code, name FROM activities WHERE status = 'active' ORDER BY code"),
    'processors' => Db::all("SELECT id, code, name FROM recipients WHERE is_active = 1 AND role = 'processor' ORDER BY name"),
];
$onBreach = static function (string $code, callable $fn, string $msg) use ($breach): never {
    Auth::require('edit');
    $b = $breach($code);
    guard(static function () use ($b, $fn, $msg) {
        $fn($b);
        flash('ok', $msg);
    }, "/breaches/$code");
};

return [
    // ---------------------------------------------------------------- Veri ihlalleri
    ['GET', '/breaches', static function () {
        Auth::require('view');
        $show = query('show', 'open');
        $show = in_array($show, ['open', 'closed', 'all'], true) ? $show : 'open';
        return View::render('breaches', ['title' => 'Veri ihlalleri', 'rows' => Breaches::list($show), 'show' => $show, 'stats' => Breaches::stats()]);
    }],

    ['GET', '/breaches/new', static function () use ($formLists) {
        Auth::require('edit');
        return View::render('breach_form', ['title' => 'İhlal kaydet', 'b' => null] + $formLists());
    }],

    ['POST', '/breaches', static function () {
        Auth::require('edit');
        guard(static function () {
            $code = Breaches::create($_POST);
            flash('ok', "$code kaydedildi. Kurul'a bildirim için 72 saatiniz var; ekibe e-posta gitti.");
            return "/breaches/$code";
        }, '/breaches/new');
    }],

    ['GET', "/breaches/$IHL", static function (string $code) use ($breach) {
        Auth::require('view');
        return View::render('breach', ['title' => $code, 'b' => $breach($code)]);
    }],

    ['GET', "/breaches/$IHL/edit", static function (string $code) use ($breach, $formLists) {
        Auth::require('edit');
        $b = $breach($code);
        if ($b['status'] !== 'open') {
            throw new HttpError(409, 'Kapatılmış ihlal kaydı değiştirilemez.');
        }
        return View::render('breach_form', ['title' => "$code düzenle", 'b' => $b] + $formLists());
    }],

    ['POST', "/breaches/$IHL", static function (string $code) use ($breach) {
        Auth::require('edit');
        $b = $breach($code);
        guard(static function () use ($b) {
            Breaches::update($b, $_POST);
            flash('ok', 'Kaydedildi.');
            return "/breaches/{$b['code']}";
        }, "/breaches/$code/edit");
    }],

    ['POST', "/breaches/$IHL/note", static fn (string $code) => $onBreach($code,
        static fn ($b) => Breaches::note($b, post('note'), datetime_or_null(post('at'))), 'Not eklendi.')],
    ['POST', "/breaches/$IHL/board", static fn (string $code) => $onBreach($code,
        static fn ($b) => Breaches::notifyBoard($b, $_POST), "Kurul'a bildirim kaydedildi.")],
    ['POST', "/breaches/$IHL/subjects", static fn (string $code) => $onBreach($code,
        static fn ($b) => Breaches::notifySubjects($b, $_POST), 'İlgili kişilere bildirim kaydedildi.')],
    ['POST', "/breaches/$IHL/close", static fn (string $code) => $onBreach($code,
        static fn ($b) => Breaches::close($b, $_POST), 'İhlal kaydı kapatıldı.')],

    // Kurul'un çevrim içi bildirim formuna aktarılacak bilgiler, form sırasıyla.
    ['GET', "/breaches/$IHL/form", static function (string $code) use ($breach) {
        Auth::require('view');
        return View::render('breach_print', ['title' => "$code ihlal bildirimi", 'b' => $breach($code), 'back' => "/breaches/$code"], 'layout_print');
    }],

    // ---------------------------------------------------------------- Teknik ve idari tedbirler
    ['GET', '/measures', static function () {
        Auth::require('view');
        return View::render('measures', ['title' => 'Güvenlik tedbirleri', 'sum' => Measures::summary()]);
    }],

    ['GET', '/measures/(?<id>\d+)', static function (string $id) {
        Auth::require('view');
        $m = Measures::get((int) $id) ?? throw new HttpError(404, 'Tedbir bulunamadı.');
        return View::render('measure', ['title' => 'Tedbir', 'm' => $m]);
    }],

    ['POST', '/measures/(?<id>\d+)', static function (string $id) {
        Auth::require('edit');
        guard(static function () use ($id) {
            Measures::assess((int) $id, $_POST);
            flash('ok', 'Değerlendirme kaydedildi.');
            return '/measures#t' . (int) $id;
        }, "/measures/$id");
    }],

    // ---------------------------------------------------------------- Çevrim içi başvuru (herkese açık)
    ['GET', '/basvuru', static function () {
        if (setting('online_requests', '0') !== '1') {
            throw new HttpError(404, 'Çevrim içi başvuru kapalı.');
        }
        $_SESSION['basvuru_t'] = time();
        return View::render('public_request', ['title' => 'Kişisel veri başvurusu',
            'notice' => Db::one("SELECT n.code, n.title FROM notices n JOIN notice_versions v ON v.notice_id = n.id AND v.status = 'approved'
                                  WHERE n.is_public = 1 AND n.retired_at IS NULL AND n.kind = 'notice' ORDER BY n.id LIMIT 1")], 'layout_public');
    }],

    ['POST', '/basvuru', static function () {
        // Bot denetimi: boş kalması gereken alan ve en az 3 saniyelik doldurma süresi.
        $started = (int) ($_SESSION['basvuru_t'] ?? 0);
        if (post('website') !== '' || $started === 0 || time() - $started < 3) {
            flash('error', 'Başvuru alınamadı. Sayfayı yenileyip yeniden deneyin.');
            redirect('/basvuru');
        }
        try {
            $code = Requests::createOnline($_POST, client_ip());
        } catch (\DomainException $e) {
            $_SESSION['basvuru_old'] = array_intersect_key($_POST, array_flip(['applicant_name', 'applicant_contact', 'applicant_email', 'applicant_phone', 'description', 'nationality', 'foreign', 'rights']));
            flash('error', $e->getMessage());
            redirect('/basvuru');
        }
        unset($_SESSION['basvuru_t'], $_SESSION['basvuru_old']);
        try {
            Notify::onlineRequest($code);
        } catch (\Throwable $e) {
            error_log('[kunye] başvuru bildirimi: ' . $e->getMessage());
        }
        $_SESSION['basvuru_code'] = $code;
        redirect('/basvuru/alindi');
    }],

    ['GET', '/basvuru/alindi', static function () {
        $code = $_SESSION['basvuru_code'] ?? throw new HttpError(404);
        $r = Db::one('SELECT code, received_at, due_date, applicant_email FROM requests WHERE code = ?', [$code]) ?? throw new HttpError(404);
        return View::render('public_request_done', ['title' => 'Başvurunuz alındı', 'r' => $r], 'layout_public');
    }],

    // ---------------------------------------------------------------- E-posta denemesi
    ['POST', '/settings/mail-test', static function () {
        $u = Auth::require('admin');
        guard(static function () use ($u) {
            if (Mailer::transport() === 'off') {
                throw new \DomainException('E-posta kapalı. Sunucudaki /etc/kunye/config.php dosyasında mail.transport ayarını smtp yapın.');
            }
            $st = Notify::send('test', $u, 'Künye deneme e-postası', "Bu ileti Künye'nin e-posta ayarını denemek için gönderildi.\n");
            Audit::log('mail.test', 'settings', null, ['to' => $u['email'], 'status' => $st]);
            if ($st !== 'sent') {
                throw new \DomainException('Gönderilemedi. Ayrıntı aşağıdaki son e-postalar listesinde.');
            }
            flash('ok', "Deneme e-postası {$u['email']} adresine gönderildi.");
        }, '/settings#eposta');
    }],
];
