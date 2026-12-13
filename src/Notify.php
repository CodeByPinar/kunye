<?php
declare(strict_types=1);

namespace Kunye;

/**
 * E-posta bildirimleri.
 *
 * Hemen gidenler: veri ihlali kaydedildiğinde ve çevrim içi başvuru geldiğinde
 * yöneticilere ve düzenleyicilere; başvuru sahibine alındı bilgisi.
 *
 * Saatlik iş (bin/notify.php): Kurul'a bildirilmemiş ihlallerde 72 saatin
 * dolmasına 24 ve 6 saat kala ve süre geçince uyarı (her eşik bir kez; gönderilemezse yeniden).
 *
 * Günlük özet: her kullanıcıya günde en çok bir e-posta. Bir kayıt özete son
 * tarihine "reminder_days" ayarındaki gün sayısı kaldığında (ör. 14, 7, 1) ve
 * tarihi geçmişse her pazartesi girer.
 */
final class Notify
{
    /** Kurul'a bildirime kalan süre eşikleri (saat). 0 = süre doldu. */
    public const BREACH_ALERTS = [24, 6, 0];

    /** İhlal ve başvuru uyarılarını alacak kişiler: etkin yöneticiler ve düzenleyiciler. */
    public static function team(): array
    {
        return Db::all("SELECT id, name, email FROM users WHERE role IN ('admin', 'editor') AND is_active = 1 ORDER BY id");
    }

    public static function breachOpened(string $code): void
    {
        $b = Breaches::get($code);
        if ($b === null) {
            return;
        }
        $deadline = fmt_date(Breaches::deadline($b), true);
        $body = "Künye'de bir kişisel veri ihlali kaydedildi.\n\n"
            . "{$b['code']} {$b['title']}\n"
            . 'Tür: ' . Kvkk::BREACH_KINDS[$b['kind']] . "\n"
            . 'Öğrenildiği zaman: ' . fmt_date($b['detected_at'], true) . "\n"
            . "Kurul'a bildirim için son an: $deadline (72 saat)\n\n"
            . self::url('/breaches/' . $b['code']) . "\n\n"
            . "İhlal öğrenildikten sonra gecikmeksizin ve en geç 72 saat içinde Kurul'a bildirilmelidir. "
            . "Bilgilerin tamamı bu sürede toplanamıyorsa eldekilerle bildirim yapılır, kalanı sonradan eklenir.\n";
        foreach (self::recipients(self::team(), $b['handler_user_id']) as $u) {
            self::send('breach', $u, "Künye: veri ihlali {$b['code']}. Kurul'a bildirim için son an $deadline", $body, $b['code']);
        }
    }

    /** Kurul'a bildirilmemiş ihlaller için eşik uyarıları. Dönüş: gönderilen e-posta sayısı. */
    public static function breachAlerts(?int $now = null): int
    {
        $now ??= time();
        $n = 0;
        foreach (Db::all("SELECT code FROM breaches WHERE status = 'open' AND board_notified_at IS NULL ORDER BY detected_at") as $row) {
            $b = Breaches::get($row['code']);
            $left = Breaches::hoursLeft($b, $now);
            // En küçük, geçilmiş eşik: 24 → 6 → 0. Her eşik için bir kez gönderilir.
            $hit = null;
            foreach (self::BREACH_ALERTS as $t) {
                if ($left <= $t) {
                    $hit = $t;
                }
            }
            if ($hit === null) {
                continue;
            }
            $ref = "{$b['code']}:$hit";
            $deadline = fmt_date(Breaches::deadline($b), true);
            $subject = $hit === 0
                ? "Künye: {$b['code']} 72 saat içinde Kurul'a bildirilmedi"
                : "Künye: {$b['code']} için Kurul'a bildirime " . Breaches::fmtHours($left) . ' kaldı';
            $body = "{$b['code']} {$b['title']}\n\n"
                . ($hit === 0
                    ? "72 saatlik süre $deadline itibarıyla doldu ve Kurul'a bildirim kaydı yok. Bildirimi hemen yapın ve gecikmenin gerekçesini bildirimde belirtin.\n"
                    : "Kurul'a bildirim için son an: $deadline. Bildirim yapıldıysa Künye'de kaydedin.\n")
                . "\n" . self::url('/breaches/' . $b['code']) . "\n";
            foreach (self::recipients(self::team(), $b['handler_user_id']) as $u) {
                // Gönderimi başarısız olan ('failed') uyarı sonraki saatlik çalışmada yeniden denenir.
                if (Db::value("SELECT 1 FROM mail_log WHERE kind = 'breach_due' AND ref = ? AND user_id = ? AND status <> 'failed' LIMIT 1", [$ref, $u['id']])) {
                    continue;
                }
                if (self::send('breach_due', $u, $subject, $body, $ref) === 'sent') {
                    $n++;
                }
            }
        }
        return $n;
    }

    /** Çevrim içi başvuru: ekibe haber, başvuru sahibine alındı bilgisi. */
    public static function onlineRequest(string $code): void
    {
        $r = Requests::get($code);
        if ($r === null) {
            return;
        }
        $body = "Çevrim içi başvuru formundan yeni bir başvuru geldi.\n\n{$r['code']} · son gün " . fmt_date($r['due_date'])
            . "\n\n" . self::url('/requests/' . $r['code']) . "\n\nBaşvuruyu yanıtlamadan önce başvuranın kimliğini doğrulayın.\n";
        foreach (self::team() as $u) {
            self::send('request', $u, "Künye: yeni çevrim içi başvuru {$r['code']}", $body, $r['code']);
        }
        if ($r['applicant_email']) {
            $org = setting('org_name');
            $body = "Sayın {$r['applicant_name']},\n\n$org'ye yaptığınız başvuru alındı.\n\n"
                . "Başvuru numarası: {$r['code']}\nAlındığı tarih: " . fmt_date($r['received_at'], true) . "\n\n"
                . "6698 sayılı Kanun'un 13. maddesi uyarınca başvurunuz en geç 30 gün içinde sonuçlandırılır. "
                . "Kimliğinizi doğrulamak için sizinle iletişime geçilebilir. Yazışmalarda başvuru numaranızı belirtin.\n";
            self::send('receipt', ['id' => null, 'name' => $r['applicant_name'], 'email' => $r['applicant_email']],
                "$org: başvurunuz alındı ({$r['code']})", $body, $r['code']);
        }
    }

    /** Bugün hatırlatılacak mı? */
    public static function due(?string $date, ?string $today = null): bool
    {
        if (!$date) {
            return false;
        }
        $today ??= date('Y-m-d');
        $left = (int) (new \DateTimeImmutable($today))->diff(new \DateTimeImmutable(substr($date, 0, 10)))->format('%r%a');
        if ($left < 0) {
            return self::monday($today);
        }
        $days = array_map('intval', array_filter(explode(',', setting('reminder_days', '14,7,1')), static fn ($x) => trim($x) !== ''));
        return in_array($left, $days, true);
    }

    private static function monday(?string $today): bool
    {
        return date('N', strtotime($today ?? date('Y-m-d'))) === '1';
    }

    /** Kullanıcı başına hatırlatma satırları: [user id => [satır, ...]]. */
    public static function digestLines(?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $lines = [];
        $add = static function (?int $uid, string $line) use (&$lines): void {
            if ($uid) {
                $lines[$uid][] = $line;
            }
        };
        $left = static function (string $date) use ($today): string {
            $n = (int) (new \DateTimeImmutable($today))->diff(new \DateTimeImmutable(substr($date, 0, 10)))->format('%r%a');
            return $n < 0 ? (-$n) . ' gün gecikti' : ($n === 0 ? 'bugün' : "$n gün kaldı");
        };
        $team = array_map('intval', array_column(self::team(), 'id'));
        $toTeam = static function (string $line) use ($team, $add): void {
            foreach ($team as $uid) {
                $add($uid, $line);
            }
        };

        // İhlaller: Kurul'a bildirilmemiş her açık ihlal her gün.
        foreach (Db::all("SELECT code, title, detected_at, handler_user_id FROM breaches WHERE status = 'open' AND board_notified_at IS NULL") as $b) {
            $line = "Veri ihlali Kurul'a bildirilmedi: {$b['code']} {$b['title']} (son an " . fmt_date(Breaches::deadline($b), true) . ")\n  " . self::url('/breaches/' . $b['code']);
            foreach (array_unique(array_filter([...$team, (int) $b['handler_user_id']])) as $uid) {
                $add($uid, $line);
            }
        }
        // Başvurular: sorumlusuna; sorumlu yoksa ekibe.
        foreach (Db::all("SELECT code, applicant_name, due_date, handler_user_id FROM requests WHERE status IN ('received','in_progress')") as $r) {
            if (self::due($r['due_date'], $today)) {
                $line = "Başvuru: {$r['code']} {$r['applicant_name']} (son gün " . fmt_date($r['due_date']) . ', ' . $left($r['due_date']) . ")\n  " . self::url('/requests/' . $r['code']);
                $r['handler_user_id'] ? $add((int) $r['handler_user_id'], $line) : $toTeam($line);
            }
        }
        // Faaliyetlerin gözden geçirilmesi: sahibine.
        $months = max(1, (int) setting('review_months', '12'));
        foreach (Db::all("SELECT code, name, owner_user_id, reviewed_at FROM activities WHERE status = 'active' AND owner_user_id IS NOT NULL AND reviewed_at IS NOT NULL") as $a) {
            $due = date('Y-m-d', strtotime($a['reviewed_at'] . " +$months months"));
            if (self::due($due, $today)) {
                $add((int) $a['owner_user_id'], "Faaliyeti gözden geçirin: {$a['code']} {$a['name']} (" . fmt_date($due) . ', ' . $left($due) . ")\n  " . self::url('/activities/' . $a['code']));
            }
        }
        // Tedbirlerin yeniden değerlendirilmesi: sorumlusuna.
        foreach (Db::all("SELECT id, name, owner_user_id, checked_on, state FROM measures WHERE is_active = 1 AND owner_user_id IS NOT NULL AND checked_on IS NOT NULL") as $m) {
            $due = Measures::due($m);
            if (self::due($due, $today)) {
                $add((int) $m['owner_user_id'], "Tedbiri yeniden değerlendirin: {$m['name']} (" . fmt_date($due) . ', ' . $left($due) . ")\n  " . self::url('/measures#t' . $m['id']));
            }
        }
        // Periyodik imha: ekibe.
        $sch = Disposal::schedule();
        if ($sch['due'] && self::due($sch['due'], $today)) {
            $toTeam('Periyodik imha (son gün ' . fmt_date($sch['due']) . ', ' . $left($sch['due']) . ")\n  " . self::url('/disposal'));
        }
        // Standart sözleşmenin 5 iş günü içinde Kurul'a bildirimi: ekibe.
        foreach (Db::all("SELECT * FROM recipients WHERE is_active = 1 AND transfer_mechanism = 'scc' AND scc_signed_at IS NOT NULL AND scc_notified_at IS NULL") as $r) {
            $due = Registers::sccDeadline($r);
            if ($due && ($due >= $today || self::monday($today))) {
                $toTeam("Standart sözleşmeyi Kurul'a bildirin: {$r['code']} {$r['name']} (son gün " . fmt_date($due) . ', ' . $left($due) . ")\n  " . self::url('/recipients/' . $r['code']));
            }
        }
        // Onay bekleyen metinler: pazartesileri onaylayıcılara.
        if (self::monday($today)) {
            $approvers = array_map('intval', array_column(Db::all("SELECT id FROM users WHERE role IN ('admin', 'approver') AND is_active = 1"), 'id'));
            foreach (Db::all("SELECT n.code, n.title FROM notices n JOIN notice_versions v ON v.notice_id = n.id AND v.status = 'in_review' WHERE n.retired_at IS NULL") as $n) {
                foreach ($approvers as $uid) {
                    $add($uid, "Onayınızı bekleyen metin: {$n['code']} {$n['title']}\n  " . self::url('/notices/' . $n['code']));
                }
            }
        }
        return $lines;
    }

    /** Günlük özetleri gönderir. Dönüş: ['sent','failed','skipped']. */
    public static function reminders(?string $today = null): array
    {
        $out = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
        foreach (self::digestLines($today) as $uid => $lines) {
            $u = Db::one('SELECT id, name, email FROM users WHERE id = ? AND is_active = 1', [$uid]);
            if ($u === null || Db::value("SELECT 1 FROM mail_log WHERE kind = 'digest' AND user_id = ? AND sent_on = CURDATE() AND status <> 'failed'", [$uid])) {
                continue;
            }
            $lines = array_values(array_unique($lines));
            $body = "Merhaba {$u['name']},\n\nKVKK tarafında sizi bekleyenler:\n\n- " . implode("\n- ", $lines) . "\n";
            $out[self::send('digest', $u, 'Künye: ' . count($lines) . ' hatırlatma', $body)]++;
        }
        return $out;
    }

    /** Aynı kişiye iki kez gitmesin: ekip + (varsa) sorumlu. */
    private static function recipients(array $team, mixed $extraUserId): array
    {
        $out = [];
        foreach ($team as $u) {
            $out[(int) $u['id']] = $u;
        }
        $x = id_or_null($extraUserId);
        if ($x && !isset($out[$x]) && ($u = Db::one('SELECT id, name, email FROM users WHERE id = ? AND is_active = 1', [$x]))) {
            $out[$x] = $u;
        }
        return array_values($out);
    }

    /** Gönderir ve kaydeder. Dönüş: sent | failed | skipped. */
    public static function send(string $kind, array $user, string $subject, string $body, ?string $ref = null): string
    {
        $body .= "\n--\nKünye · " . setting('org_name') . "\nBu ileti otomatik gönderildi.\n";
        $status = 'sent';
        $err = null;
        if (Mailer::transport() === 'off') {
            $status = 'skipped';
        } else {
            try {
                Mailer::send($user['email'], $subject, $body);
            } catch (\Throwable $e) {
                $status = 'failed';
                $err = mb_substr($e->getMessage(), 0, 500);
                error_log('[kunye] e-posta gönderilemedi: ' . $e->getMessage());
            }
        }
        Db::insert('INSERT INTO mail_log (kind, ref, recipient, user_id, subject, status, error, sent_on) VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())',
            [$kind, $ref, $user['email'], $user['id'] ?? null, mb_substr($subject, 0, 255), $status, $err]);
        return $status;
    }

    public static function url(string $path): string
    {
        $base = rtrim((string) Config::get('app_url', ''), '/');
        return ($base !== '' ? $base : 'https://' . (gethostname() ?: 'localhost')) . $path;
    }
}
