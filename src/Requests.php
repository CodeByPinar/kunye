<?php
declare(strict_types=1);

namespace Kunye;

/** İlgili kişi başvuruları (KVKK m.11, m.13): 30 günlük süre, kimlik doğrulama, yanıt. */
final class Requests
{
    public static function list(array $f = []): array
    {
        $where = ['1=1'];
        $p = [];
        $st = $f['status'] ?? '';
        if ($st === '' || $st === 'open') {
            $where[] = "r.status IN ('received','in_progress')";
        } elseif (isset(Kvkk::REQUEST_STATUSES[$st])) {
            $where[] = 'r.status = ?';
            $p[] = $st;
        }
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $where[] = '(r.code LIKE ? OR r.applicant_name LIKE ?)';
            array_push($p, "%$q%", "%$q%");
        }
        return Db::all(
            'SELECT r.*, u.name AS handler_name, g.name AS group_name
               FROM requests r LEFT JOIN users u ON u.id = r.handler_user_id LEFT JOIN subject_groups g ON g.id = r.subject_group_id
              WHERE ' . implode(' AND ', $where) . ' ORDER BY r.status IN (\'responded\',\'closed\'), r.due_date, r.id',
            $p
        );
    }

    public static function get(string $code): ?array
    {
        $r = Db::one(
            'SELECT r.*, u.name AS handler_name, g.name AS group_name, c.name AS creator_name
               FROM requests r LEFT JOIN users u ON u.id = r.handler_user_id LEFT JOIN subject_groups g ON g.id = r.subject_group_id
               LEFT JOIN users c ON c.id = r.created_by WHERE r.code = ?',
            [$code]
        );
        if ($r) {
            $r['events'] = Db::all('SELECT e.*, u.name AS user_name FROM request_events e LEFT JOIN users u ON u.id = e.user_id
                                     WHERE e.request_id = ? ORDER BY e.id', [$r['id']]);
            $r['disposals'] = Db::all('SELECT * FROM disposal_runs WHERE request_id = ? ORDER BY id', [$r['id']]);
        }
        return $r;
    }

    private static function rights(array $in): string
    {
        $rights = array_values(array_intersect(array_keys(Kvkk::RIGHTS), is_array($in['rights'] ?? null) ? $in['rights'] : []));
        if (!$rights) {
            throw new \DomainException('Başvurunun hangi hak(lar)a ilişkin olduğunu seçin.');
        }
        return implode(',', $rights);
    }

    public static function create(array $in): string
    {
        $received = datetime_or_null($in['received_at'] ?? '') ?? throw new \DomainException('Başvurunun alındığı zamanı girin.');
        if ($received > date('Y-m-d H:i:s', time() + 300)) {
            throw new \DomainException('Alınma zamanı gelecekte olamaz.');
        }
        $channel = $in['channel'] ?? '';
        if (!isset(Kvkk::REQUEST_CHANNELS[$channel])) {
            throw new \DomainException('Başvuru kanalını seçin.');
        }
        $name = str_or_null($in['applicant_name'] ?? '', 160) ?? throw new \DomainException('Başvuru sahibinin adını yazın.');
        $contact = str_or_null($in['applicant_contact'] ?? '', 200) ?? throw new \DomainException('Yanıtın gönderileceği adresi yazın.');
        $desc = str_or_null($in['description'] ?? '') ?? throw new \DomainException('Talebi özetleyin.');
        $rights = self::rights($in);
        return Db::tx(static function () use ($in, $received, $channel, $name, $contact, $desc, $rights): string {
            $code = Seq::next('BSV', 4, (int) substr($received, 0, 4));
            $id = Db::insert('INSERT INTO requests (code, received_at, channel, applicant_name, applicant_contact, subject_group_id, rights, description,
                                     handler_user_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $received, $channel, $name, $contact, id_or_null($in['subject_group_id'] ?? null), $rights, $desc,
                    id_or_null($in['handler_user_id'] ?? null), Auth::id()]);
            self::event($id, 'received', 'Başvuru kaydedildi (' . Kvkk::REQUEST_CHANNELS[$channel] . ').');
            Audit::log('request.create', 'request', $code, ['channel' => $channel, 'rights' => $rights]);
            return $code;
        });
    }

    /** Çevrim içi formda saatte ve günde aynı adresten kabul edilen en fazla başvuru. */
    public const ONLINE_PER_HOUR = 3;
    public const ONLINE_PER_DAY = 10;

    /** T.C. kimlik numarası denetimi (11 hane, ilk hane 0 değil, iki kontrol hanesi). */
    public static function validTckn(string $n): bool
    {
        if (!preg_match('/^[1-9]\d{10}$/', $n)) {
            return false;
        }
        $d = array_map('intval', str_split($n));
        $odd = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
        $even = $d[1] + $d[3] + $d[5] + $d[7];
        return (($odd * 7 - $even) % 10 + 10) % 10 === $d[9] && array_sum(array_slice($d, 0, 10)) % 10 === $d[10];
    }

    /**
     * Herkese açık formdan gelen başvuru (Veri Sorumlusuna Başvuru Usul ve Esasları
     * Hakkında Tebliğ m.5: ad soyad, T.C. kimlik numarası ya da yabancılar için uyruk
     * ve pasaport numarası, tebligat adresi, varsa e-posta ve telefon, talep konusu).
     */
    public static function createOnline(array $in, string $ip): string
    {
        if (setting('online_requests', '0') !== '1') {
            throw new HttpError(404, 'Çevrim içi başvuru kapalı.');
        }
        if ((int) Db::value('SELECT COUNT(*) FROM requests WHERE submit_ip = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$ip]) >= self::ONLINE_PER_HOUR
            || (int) Db::value('SELECT COUNT(*) FROM requests WHERE submit_ip = ? AND created_at > NOW() - INTERVAL 1 DAY', [$ip]) >= self::ONLINE_PER_DAY) {
            throw new \DomainException('Bu bağlantıdan çok sayıda başvuru yapıldı. Lütfen daha sonra yeniden deneyin ya da yazılı başvurun.');
        }
        $name = str_or_null($in['applicant_name'] ?? '', 160) ?? throw new \DomainException('Adınızı ve soyadınızı yazın.');
        $idNo = preg_replace('/\s+/', '', (string) ($in['applicant_id_no'] ?? ''));
        $foreign = !empty($in['foreign']);
        if ($foreign ? !preg_match('/^[A-Za-z0-9]{5,20}$/', $idNo) : !self::validTckn($idNo)) {
            throw new \DomainException($foreign ? 'Pasaport numaranızı yazın.' : 'T.C. kimlik numaranızı kontrol edin.');
        }
        $nationality = $foreign ? (str_or_null($in['nationality'] ?? '', 60) ?? throw new \DomainException('Uyruğunuzu yazın.')) : null;
        $address = str_or_null($in['applicant_contact'] ?? '', 200) ?? throw new \DomainException('Tebligat adresinizi yazın.');
        $email = mb_strtolower(trim((string) ($in['applicant_email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            throw new \DomainException('Geçerli bir e-posta adresi yazın; başvurunuzun alındığı bu adrese bildirilir.');
        }
        $phone = str_or_null(preg_replace('/[^0-9+ ]/', '', (string) ($in['applicant_phone'] ?? '')), 40);
        $desc = str_or_null($in['description'] ?? '', 5000) ?? throw new \DomainException('Talebinizi yazın.');
        $rights = self::rights($in);
        if (empty($in['confirm'])) {
            throw new \DomainException('Bilgilerin doğru olduğunu onaylayın.');
        }
        return Db::tx(static function () use ($name, $idNo, $nationality, $address, $email, $phone, $desc, $rights, $ip, $foreign): string {
            $code = Seq::next('BSV', 4);
            if ($nationality !== null) {
                $desc = 'Uyruk: ' . $nationality . "\n\n" . $desc;
            }
            $id = Db::insert("INSERT INTO requests (code, received_at, channel, applicant_name, applicant_contact, applicant_id_no, applicant_email, applicant_phone,
                                     rights, description, submit_ip) VALUES (?, NOW(), 'online', ?, ?, ?, ?, ?, ?, ?, ?)",
                [$code, $name, $address, $foreign ? mb_strtoupper($idNo) : $idNo, $email, $phone, $rights, $desc, $ip]);
            self::event($id, 'received', 'Çevrim içi başvuru formundan geldi. Kimlik doğrulanmadı.');
            Audit::log('request.online', 'request', $code, ['rights' => $rights]);
            return $code;
        });
    }

    /** Kimlik numarasının yalnızca son dört hanesi. */
    public static function maskedId(?string $n): string
    {
        return $n === null || $n === '' ? '—' : str_repeat('•', max(0, mb_strlen($n) - 4)) . mb_substr($n, -4);
    }

    public static function event(int $requestId, string $kind, ?string $note): void
    {
        Db::exec('INSERT INTO request_events (request_id, user_id, kind, note) VALUES (?, ?, ?, ?)', [$requestId, Auth::id(), $kind, $note]);
    }

    public static function verifyIdentity(array $r, string $method): void
    {
        $method = str_or_null($method, 200) ?? throw new \DomainException('Kimliğin nasıl doğrulandığını yazın.');
        Db::tx(static function () use ($r, $method): void {
            Db::exec("UPDATE requests SET identity_verified = 1, identity_method = ?, status = IF(status = 'received', 'in_progress', status) WHERE id = ?",
                [$method, $r['id']]);
            self::event((int) $r['id'], 'identity', "Kimlik doğrulandı: $method");
            Audit::log('request.identity', 'request', $r['code']);
        });
    }

    public static function assign(array $r, ?int $handler, string $note): void
    {
        Db::tx(static function () use ($r, $handler, $note): void {
            Db::exec("UPDATE requests SET handler_user_id = ?, status = IF(status = 'received', 'in_progress', status) WHERE id = ?", [$handler, $r['id']]);
            $name = $handler ? Db::value('SELECT name FROM users WHERE id = ?', [$handler]) : '—';
            self::event((int) $r['id'], 'assign', "Sorumlu: $name" . (trim($note) !== '' ? " · $note" : ''));
            Audit::log('request.assign', 'request', $r['code'], ['handler' => $handler]);
        });
    }

    public static function note(array $r, string $note): void
    {
        $note = str_or_null($note, 2000) ?? throw new \DomainException('Not boş olamaz.');
        if ($r['status'] === 'closed') {
            throw new \DomainException('Kapatılmış başvuruya not eklenemez.');
        }
        self::event((int) $r['id'], 'note', $note);
        Audit::log('request.note', 'request', $r['code']);
    }

    public static function respond(array $r, array $in): void
    {
        $outcome = $in['outcome'] ?? '';
        if (!isset(Kvkk::OUTCOMES[$outcome])) {
            throw new \DomainException('Sonucu seçin.');
        }
        $response = str_or_null($in['response'] ?? '') ?? throw new \DomainException('Başvuru sahibine verilen yanıtı yazın.');
        $reason = str_or_null($in['rejection_reason'] ?? '');
        if ($outcome !== 'accepted' && $reason === null) {
            throw new \DomainException('Ret ya da kısmi kabulün gerekçesini yazın (KVKK m.13/3).');
        }
        $at = datetime_or_null($in['responded_at'] ?? '') ?? date('Y-m-d H:i:s');
        $fee = trim((string) ($in['fee'] ?? ''));
        if ($fee !== '' && !is_numeric(str_replace(',', '.', $fee))) {
            throw new \DomainException('Ücret sayı olmalı.');
        }
        Db::tx(static function () use ($r, $outcome, $response, $reason, $at, $in, $fee): void {
            Db::exec("UPDATE requests SET status = 'responded', outcome = ?, response = ?, rejection_reason = ?, responded_at = ?, response_channel = ?, fee = ?
                       WHERE id = ?",
                [$outcome, $response, $reason, $at, str_or_null($in['response_channel'] ?? '', 100), $fee === '' ? null : (float) str_replace(',', '.', $fee), $r['id']]);
            $late = substr($at, 0, 10) > $r['due_date'];
            self::event((int) $r['id'], 'responded', Kvkk::OUTCOMES[$outcome] . ($late ? ' · 30 günlük süre aşıldı' : ''));
            Audit::log('request.respond', 'request', $r['code'], ['outcome' => $outcome, 'late' => $late]);
        });
    }

    public static function close(array $r): void
    {
        Db::tx(static function () use ($r): void {
            Db::exec("UPDATE requests SET status = 'closed', applicant_id_no = NULL WHERE id = ?", [$r['id']]);
            self::event((int) $r['id'], 'closed', $r['applicant_id_no'] ? 'Kimlik numarası silindi.' : null);
            Audit::log('request.close', 'request', $r['code']);
        });
    }

    /** Açık başvurunun kalan günü (negatif = gecikmiş). */
    public static function daysLeft(array $r): ?int
    {
        return in_array($r['status'], ['received', 'in_progress'], true) ? days_until($r['due_date']) : null;
    }

    /** Son 12 ayda yanıtlanan başvuruların süresinde yanıtlanma oranı ve açık/gecikmiş sayıları. */
    public static function stats(): array
    {
        $s = Db::one(
            "SELECT SUM(status IN ('received','in_progress')) AS open_n,
                    SUM(status IN ('received','in_progress') AND due_date < CURDATE()) AS overdue_n,
                    SUM(status IN ('received','in_progress') AND due_date >= CURDATE() AND due_date <= CURDATE() + INTERVAL ? DAY) AS soon_n,
                    SUM(responded_at IS NOT NULL AND responded_at >= NOW() - INTERVAL 12 MONTH) AS done_n,
                    SUM(responded_at IS NOT NULL AND responded_at >= NOW() - INTERVAL 12 MONTH AND DATE(responded_at) <= due_date) AS ontime_n
               FROM requests",
            [(int) setting('request_warn_days', '7')]
        );
        $s = array_map('intval', $s ?? []);
        $s['ontime_pct'] = $s['done_n'] ? (int) round(100 * $s['ontime_n'] / $s['done_n']) : null;
        return $s;
    }
}
