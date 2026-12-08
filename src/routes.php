<?php
declare(strict_types=1);

use Kunye\Audit;
use Kunye\Auth;
use Kunye\Compliance;
use Kunye\Db;
use Kunye\HttpError;
use Kunye\Totp;
use Kunye\View;

$I = '(?<id>\d+)';

/** Ayarlar sayfasındaki alanlar: anahtar → [etiket, azami uzunluk]. */
const ORG_FIELDS = [
    'org_name'    => ['Veri sorumlusunun unvanı', 200],
    'org_address' => ['Adres', 400],
    'org_mersis'  => ['MERSİS numarası', 40],
    'org_kep'     => ['KEP adresi', 120],
    'org_email'   => ['Başvuru e-posta adresi', 120],
    'org_phone'   => ['Telefon', 40],
    'org_web'     => ['Web sitesi', 200],
    'org_contact' => ['Kişisel veri irtibat kişisi', 200],
    'verbis_no'   => ['VERBİS kayıt numarası', 40],
];

/** Ayarlar ve kurulum formundan kurum bilgileri ile süreleri okur ve doğrular. */
$orgFromPost = static function (bool $requireAddress): array {
    $vals = [];
    foreach (ORG_FIELDS as $k => [$label, $max]) {
        $vals[$k] = trim(mb_substr(post($k), 0, $max));
    }
    if ($vals['org_name'] === '') {
        throw new \DomainException('Kurumun unvanını yazın.');
    }
    if ($requireAddress && $vals['org_address'] === '') {
        throw new \DomainException('Kurumun adresini yazın; aydınlatma metinleri bu adresle hazırlanır.');
    }
    if ($vals['org_email'] !== '' && !filter_var($vals['org_email'], FILTER_VALIDATE_EMAIL)) {
        throw new \DomainException('Başvuru e-posta adresi geçersiz.');
    }
    $nums = ['disposal_interval_months' => [1, 6, 'Periyodik imha aralığı 1–6 ay olmalı (Yönetmelik m.11).'],
             'review_months'            => [1, 36, 'Gözden geçirme aralığı 1–36 ay olmalı.'],
             'request_warn_days'        => [0, 30, 'Başvuru uyarı süresi 0–30 gün olmalı.'],
             'measure_review_months'    => [1, 36, 'Tedbirlerin yeniden değerlendirme aralığı 1–36 ay olmalı.']];
    foreach ($nums as $k => [$min, $max, $msg]) {
        $v = post($k, $k === 'measure_review_months' ? setting($k, '12') : '');
        if (!ctype_digit($v) || (int) $v < $min || (int) $v > $max) {
            throw new \DomainException($msg);
        }
        $vals[$k] = $v;
    }
    $vals['require_2fa'] = post('require_2fa') === '1' ? '1' : '0';
    $days = array_values(array_unique(array_filter(array_map('trim', explode(',', post('reminder_days', setting('reminder_days', '14,7,1')))),
        static fn ($d) => $d !== '')));
    foreach ($days as $d) {
        if (!ctype_digit($d) || (int) $d > 90) {
            throw new \DomainException('Hatırlatma günleri 0–90 arası sayılar olmalı, virgülle ayrılmış (ör. 14,7,1).');
        }
    }
    $vals['reminder_days'] = implode(',', $days);
    $vals['online_requests'] = post('online_requests', setting('online_requests', '0')) === '1' ? '1' : '0';
    return $vals;
};

return [
    // ---------------------------------------------------------------- Oturum
    ['GET', '/login', static function () {
        if (Auth::user()) {
            redirect('/');
        }
        return View::render('login', ['title' => 'Giriş'], 'layout_bare');
    }],

    ['POST', '/login', static function () {
        $r = Auth::attempt(post('email'), (string) ($_POST['password'] ?? ''));
        if ($r === 'ok') {
            redirect('/');
        }
        if ($r === 'totp') {
            redirect('/login/2fa');
        }
        flash('error', $r === 'locked' ? 'Çok fazla hatalı deneme. Bir süre sonra yeniden deneyin.' : 'E-posta ya da parola hatalı.');
        redirect('/login');
    }],

    ['GET', '/login/2fa', static function () {
        if (!Auth::pendingTotp()) {
            redirect('/login');
        }
        return View::render('login_2fa', ['title' => 'İki aşamalı doğrulama'], 'layout_bare');
    }],

    ['POST', '/login/2fa', static function () {
        if (Auth::attemptTotp(post('code'))) {
            redirect('/');
        }
        flash('error', Auth::pendingTotp() ? 'Kod hatalı. Uygulamadaki güncel kodu girin.' : 'Süre doldu, yeniden giriş yapın.');
        redirect(Auth::pendingTotp() ? '/login/2fa' : '/login');
    }],

    ['POST', '/logout', static function () {
        Audit::log('logout', 'user', (string) Auth::id());
        Auth::logout();
        redirect('/login');
    }],

    // ---------------------------------------------------------------- Panel
    ['GET', '/', static function () {
        Auth::require('view');
        return View::render('dashboard', [
            'title'    => 'Panel',
            'c'        => Compliance::compute(),
            'open'     => Kunye\Requests::list(['status' => 'open']),
            'byDept'   => Db::all(
                "SELECT d.name, COUNT(a.id) AS n, SUM(a.status = 'active') AS active_n, SUM(a.status = 'draft') AS draft_n
                   FROM departments d JOIN activities a ON a.department_id = d.id AND a.status <> 'retired'
               GROUP BY d.id ORDER BY n DESC, d.name"
            ),
            'byBasis'  => Db::all(
                "SELECT x.legal_basis, COUNT(*) AS n FROM activity_data x JOIN activities a ON a.id = x.activity_id AND a.status = 'active'
               GROUP BY x.legal_basis ORDER BY n DESC"
            ),
        ]);
    }],

    // ---------------------------------------------------------------- Yönetim
    ['GET', '/audit', static function () {
        Auth::require('admin');
        $page = max(1, (int) query('page', '1'));
        $per = 100;
        $rows = Db::all(
            'SELECT a.*, u.name AS user_name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
           ORDER BY a.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per)
        );
        return View::render('audit', ['title' => 'Denetim izi', 'rows' => $rows, 'page' => $page, 'more' => count($rows) === $per]);
    }],

    ['GET', '/users', static function () {
        Auth::require('admin');
        return View::render('users', [
            'title' => 'Kullanıcılar',
            'users' => Db::all('SELECT id, email, name, role, is_active, last_login_at, totp_enabled FROM users ORDER BY name'),
        ]);
    }],

    ['POST', '/users', static function () {
        Auth::require('admin');
        guard(static function () {
            $email = mb_strtolower(post('email'));
            $name = post('name');
            $role = post('role');
            $pass = (string) ($_POST['password'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || !isset(ROLES[$role])) {
                throw new \DomainException('Geçerli e-posta, ad ve rol girin.');
            }
            if (mb_strlen($pass) < 12) {
                throw new \DomainException('Parola en az 12 karakter olmalı.');
            }
            if (Db::value('SELECT 1 FROM users WHERE email = ?', [$email])) {
                throw new \DomainException('Bu e-posta zaten kayıtlı.');
            }
            $id = Db::insert('INSERT INTO users (email, name, role, password_hash) VALUES (?, ?, ?, ?)',
                [$email, mb_substr($name, 0, 120), $role, password_hash($pass, PASSWORD_DEFAULT)]);
            Audit::log('user.create', 'user', (string) $id, ['email' => $email, 'role' => $role]);
            flash('ok', "$name eklendi.");
        }, '/users');
    }],

    ['POST', "/users/$I", static function (string $id) {
        $me = Auth::require('admin');
        guard(static function () use ($id, $me) {
            $target = Db::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? throw new HttpError(404);
            $role = post('role');
            $active = post('is_active') === '1' ? 1 : 0;
            if (!isset(ROLES[$role])) {
                throw new \DomainException('Geçersiz rol.');
            }
            if ((int) $target['id'] === (int) $me['id'] && ($role !== 'admin' || !$active)) {
                throw new \DomainException('Kendi yönetici yetkinizi kaldıramazsınız.');
            }
            $pass = (string) ($_POST['password'] ?? '');
            if ($pass !== '' && mb_strlen($pass) < 12) {
                throw new \DomainException('Parola en az 12 karakter olmalı.');
            }
            Db::exec('UPDATE users SET role = ?, is_active = ? WHERE id = ?', [$role, $active, $target['id']]);
            if ($pass !== '') {
                Db::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $target['id']]);
            }
            Audit::log('user.update', 'user', (string) $target['id'], ['role' => $role, 'active' => $active, 'password_reset' => $pass !== '']);
            flash('ok', "{$target['name']} güncellendi.");
        }, '/users');
    }],

    ['GET', '/settings', static function () {
        Auth::require('admin');
        return View::render('settings', ['title' => 'Ayarlar', 'fields' => ORG_FIELDS, 'transport' => Kunye\Mailer::transport(),
            'mails' => Db::all('SELECT * FROM mail_log ORDER BY id DESC LIMIT 10')]);
    }],

    ['POST', '/settings', static function () use ($orgFromPost) {
        Auth::require('admin');
        guard(static function () use ($orgFromPost) {
            $vals = $orgFromPost(false);
            $vals['apply_note'] = mb_substr(post('apply_note'), 0, 2000);
            foreach ($vals as $k => $v) {
                Db::exec('REPLACE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
            }
            settings_reset();
            Audit::log('settings.update', 'settings', null, $vals);
            flash('ok', 'Ayarlar kaydedildi.');
        }, '/settings');
    }],

    // İlk kurulum sihirbazı: kurum bilgileri, birimler, süreler. Ayarlar sayfasıyla aynı doğrulama.
    ['GET', '/setup', static function () {
        Auth::require('admin');
        return View::render('setup', [
            'title'  => 'İlk kurulum',
            'fields' => ORG_FIELDS,
            'depts'  => array_column(Db::all('SELECT name FROM departments WHERE is_active = 1 ORDER BY name'), 'name'),
        ]);
    }],

    ['POST', '/setup', static function () use ($orgFromPost) {
        Auth::require('admin');
        guard(static function () use ($orgFromPost) {
            $vals = $orgFromPost(true) + ['setup_done' => '1'];
            $names = array_values(array_unique(array_filter(array_map(
                static fn ($l) => trim(mb_substr($l, 0, 120)), preg_split('/\r?\n/', post('departments'))))));
            Db::tx(static function () use ($vals, $names) {
                foreach ($vals as $k => $v) {
                    Db::exec('REPLACE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
                }
                foreach ($names as $n) {
                    if (Db::value('SELECT 1 FROM departments WHERE name = ?', [$n])) {
                        Db::exec('UPDATE departments SET is_active = 1 WHERE name = ?', [$n]);
                    } else {
                        Db::insert('INSERT INTO departments (name) VALUES (?)', [$n]);
                    }
                }
                settings_reset();
                Audit::log('settings.setup', 'settings', null, $vals + ['departments' => $names]);
            });
            flash('ok', 'Kurulum tamamlandı. Şimdi ilk işleme faaliyetinizi ekleyin.');
            return '/activities/new';
        }, '/setup');
    }],

    // ---------------------------------------------------------------- Hesap
    ['GET', '/me/security', static function () {
        $u = Auth::requireLogin();
        $row = Db::one('SELECT totp_enabled FROM users WHERE id = ?', [$u['id']]);
        if (!(int) $row['totp_enabled'] && empty($_SESSION['totp_setup'])) {
            $_SESSION['totp_setup'] = Totp::newSecret();
        }
        return View::render('me_security', [
            'title'   => 'Güvenlik',
            'enabled' => (int) $row['totp_enabled'] === 1,
            'secret'  => $_SESSION['totp_setup'] ?? null,
            'uri'     => isset($_SESSION['totp_setup']) ? Totp::uri($_SESSION['totp_setup'], $u['email']) : null,
        ]);
    }],

    ['POST', '/me/password', static function () {
        $u = Auth::requireLogin();
        guard(static function () use ($u) {
            $row = Db::one('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
            if (!password_verify((string) ($_POST['current'] ?? ''), $row['password_hash'])) {
                throw new \DomainException('Mevcut parola hatalı.');
            }
            $new = (string) ($_POST['new'] ?? '');
            if (mb_strlen($new) < 12) {
                throw new \DomainException('Yeni parola en az 12 karakter olmalı.');
            }
            if ($new !== (string) ($_POST['confirm'] ?? '')) {
                throw new \DomainException('Yeni parolalar eşleşmiyor.');
            }
            Db::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            Audit::log('user.password_change', 'user', (string) $u['id']);
            flash('ok', 'Parola değiştirildi.');
        }, '/me/security');
    }],

    ['POST', '/me/2fa/enable', static function () {
        $u = Auth::requireLogin();
        guard(static function () use ($u) {
            $secret = $_SESSION['totp_setup'] ?? throw new \DomainException('Kurulum süresi doldu, sayfayı yenileyin.');
            $step = Totp::verify($secret, post('code'));
            if ($step === null) {
                throw new \DomainException('Kod doğrulanamadı. Uygulamadaki güncel 6 haneli kodu girin.');
            }
            Db::exec('UPDATE users SET totp_secret = ?, totp_enabled = 1, totp_last_step = ? WHERE id = ?', [$secret, $step, $u['id']]);
            unset($_SESSION['totp_setup']);
            Audit::log('user.2fa_enable', 'user', (string) $u['id']);
            flash('ok', 'İki aşamalı doğrulama etkin.');
        }, '/me/security');
    }],

    ['POST', '/me/2fa/disable', static function () {
        $u = Auth::requireLogin();
        guard(static function () use ($u) {
            if (setting('require_2fa', '0') === '1' && in_array($u['role'], ['admin', 'approver'], true)) {
                throw new \DomainException('Kurum politikası gereği rolünüz için 2FA kapatılamaz.');
            }
            $row = Db::one('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
            if (!password_verify((string) ($_POST['current'] ?? ''), $row['password_hash'])) {
                throw new \DomainException('Parola hatalı.');
            }
            Db::exec('UPDATE users SET totp_secret = NULL, totp_enabled = 0, totp_last_step = NULL WHERE id = ?', [$u['id']]);
            Audit::log('user.2fa_disable', 'user', (string) $u['id']);
            flash('ok', 'İki aşamalı doğrulama kapatıldı.');
        }, '/me/security');
    }],
];
