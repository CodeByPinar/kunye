<?php
declare(strict_types=1);

namespace Kunye;

/**
 * Kişisel veri ihlalleri (KVKK m.12/5). Kurul'un 2019/10 sayılı kararı:
 * ihlal öğrenildikten sonra gecikmeksizin ve en geç 72 saat içinde Kurul'a,
 * en kısa makul sürede ilgili kişilere bildirilir; ihlaller, etkileri ve
 * alınan önlemler kayıt altına alınıp Kurul incelemesine hazır tutulur.
 */
final class Breaches
{
    public const HOURS = 72;

    public static function list(string $show = 'open'): array
    {
        $where = match ($show) {
            'closed' => "b.status = 'closed'",
            'all'    => '1=1',
            default  => "b.status = 'open'",
        };
        return Db::all(
            "SELECT b.*, u.name AS handler_name FROM breaches b LEFT JOIN users u ON u.id = b.handler_user_id
              WHERE $where ORDER BY b.status = 'closed', b.board_notified_at IS NOT NULL, b.detected_at DESC"
        );
    }

    public static function get(string $code): ?array
    {
        $b = Db::one(
            'SELECT b.*, u.name AS handler_name, c.name AS creator_name, r.code AS processor_code, r.name AS processor_name
               FROM breaches b LEFT JOIN users u ON u.id = b.handler_user_id JOIN users c ON c.id = b.created_by
               LEFT JOIN recipients r ON r.id = b.processor_recipient_id WHERE b.code = ?',
            [$code]
        );
        if ($b) {
            $id = (int) $b['id'];
            $b['categories'] = Db::all('SELECT c.* FROM breach_categories x JOIN data_categories c ON c.id = x.category_id
                                         WHERE x.breach_id = ? ORDER BY c.special, c.sort_key, c.name', [$id]);
            $b['subjects'] = Db::all('SELECT g.* FROM breach_subjects x JOIN subject_groups g ON g.id = x.subject_group_id
                                       WHERE x.breach_id = ? ORDER BY g.sort_key, g.name', [$id]);
            $b['activities'] = Db::all('SELECT a.id, a.code, a.name FROM breach_activities x JOIN activities a ON a.id = x.activity_id
                                         WHERE x.breach_id = ? ORDER BY a.code', [$id]);
            $b['events'] = Db::all('SELECT e.*, u.name AS user_name FROM breach_events e LEFT JOIN users u ON u.id = e.user_id
                                     WHERE e.breach_id = ? ORDER BY e.at, e.id', [$id]);
        }
        return $b;
    }

    /** Formdan ortak alanlar. */
    private static function fields(array $in): array
    {
        $title = str_or_null($in['title'] ?? '', 200) ?? throw new \DomainException('İhlale kısa bir başlık verin.');
        $kind = $in['kind'] ?? '';
        if (!isset(Kvkk::BREACH_KINDS[$kind])) {
            throw new \DomainException('İhlalin türünü seçin.');
        }
        $desc = str_or_null($in['description'] ?? '') ?? throw new \DomainException('Ne olduğunu kısaca anlatın.');
        $count = static function (string $k, string $label) use ($in): ?int {
            $v = trim((string) ($in[$k] ?? ''));
            if ($v === '') {
                return null;
            }
            if (!ctype_digit($v)) {
                throw new \DomainException("$label tam sayı olmalı (bilinmiyorsa boş bırakın).");
            }
            return (int) $v;
        };
        $started = datetime_or_null($in['started_at'] ?? '');
        $ended = datetime_or_null($in['ended_at'] ?? '');
        if ($started && $ended && $ended < $started) {
            throw new \DomainException('İhlalin bittiği zaman başladığı zamandan önce olamaz.');
        }
        return [
            'title' => $title, 'kind' => $kind, 'description' => $desc, 'started_at' => $started, 'ended_at' => $ended,
            'how_detected' => str_or_null($in['how_detected'] ?? '', 500),
            'people_count' => $count('people_count', 'Etkilenen kişi sayısı'),
            'record_count' => $count('record_count', 'Etkilenen kayıt sayısı'),
            'consequences' => str_or_null($in['consequences'] ?? '', 5000),
            'measures_taken' => str_or_null($in['measures_taken'] ?? '', 5000),
            'processor_recipient_id' => id_or_null($in['processor_recipient_id'] ?? null),
            'handler_user_id' => id_or_null($in['handler_user_id'] ?? null),
        ];
    }

    /** Seçili faaliyetlerden veri kategorilerini ve kişi gruplarını önerir. */
    public static function fromActivities(array $activityIds): array
    {
        if (!$activityIds) {
            return ['categories' => [], 'subjects' => []];
        }
        $ph = implode(',', array_fill(0, count($activityIds), '?'));
        return [
            'categories' => array_map('intval', array_column(Db::all("SELECT DISTINCT category_id FROM activity_data WHERE activity_id IN ($ph)", $activityIds), 'category_id')),
            'subjects'   => array_map('intval', array_column(Db::all("SELECT DISTINCT subject_group_id FROM activity_subjects WHERE activity_id IN ($ph)", $activityIds), 'subject_group_id')),
        ];
    }

    private static function links(int $id, array $in): void
    {
        $acts = id_list($in['activities'] ?? []);
        $cats = id_list($in['categories'] ?? []);
        $subs = id_list($in['subjects'] ?? []);
        if (!$cats && !$subs && $acts) {
            ['categories' => $cats, 'subjects' => $subs] = self::fromActivities($acts);
        }
        foreach (['breach_categories' => ['category_id', $cats], 'breach_subjects' => ['subject_group_id', $subs],
                  'breach_activities' => ['activity_id', $acts]] as $table => [$col, $ids]) {
            $have = array_map('intval', array_column(Db::all("SELECT $col FROM $table WHERE breach_id = ?", [$id]), $col));
            foreach (array_diff($have, $ids) as $x) {
                Db::exec("DELETE FROM $table WHERE breach_id = ? AND $col = ?", [$id, $x]);
            }
            foreach (array_diff($ids, $have) as $x) {
                Db::exec("INSERT INTO $table (breach_id, $col) VALUES (?, ?)", [$id, $x]);
            }
        }
    }

    public static function create(array $in): string
    {
        $f = self::fields($in);
        $detected = datetime_or_null($in['detected_at'] ?? '') ?? throw new \DomainException('İhlali ne zaman öğrendiğinizi yazın; 72 saat buradan sayılır.');
        if ($f['started_at'] && $f['started_at'] > $detected) {
            throw new \DomainException('İhlal öğrenildikten sonra başlamış olamaz; başlangıç zamanını kontrol edin.');
        }
        $code = Db::tx(static function () use ($f, $detected, $in): string {
            $code = Seq::next('IHL', 4, (int) substr($detected, 0, 4));
            $id = Db::insert(
                'INSERT INTO breaches (code, title, kind, detected_at, started_at, ended_at, description, how_detected, people_count, record_count,
                                       consequences, measures_taken, processor_recipient_id, handler_user_id, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $f['title'], $f['kind'], $detected, $f['started_at'], $f['ended_at'], $f['description'], $f['how_detected'],
                    $f['people_count'], $f['record_count'], $f['consequences'], $f['measures_taken'], $f['processor_recipient_id'],
                    $f['handler_user_id'], Auth::id()]
            );
            self::links($id, $in);
            self::event($id, 'detected', 'İhlal kaydedildi. Kurul\'a bildirim için son an: '
                . fmt_date(date('Y-m-d H:i:s', strtotime($detected) + self::HOURS * 3600), true) . '.', $detected);
            Audit::log('breach.create', 'breach', $code, ['kind' => $f['kind']]);
            return $code;
        });
        Notify::breachOpened($code);
        return $code;
    }

    public static function update(array $b, array $in): void
    {
        self::mustBeOpen($b);
        $f = self::fields($in);
        if ($f['started_at'] && $f['started_at'] > $b['detected_at']) {
            throw new \DomainException('İhlal öğrenildikten sonra başlamış olamaz; başlangıç zamanını kontrol edin.');
        }
        Db::tx(static function () use ($b, $f, $in): void {
            Db::exec(
                'UPDATE breaches SET title = ?, kind = ?, started_at = ?, ended_at = ?, description = ?, how_detected = ?, people_count = ?,
                        record_count = ?, consequences = ?, measures_taken = ?, processor_recipient_id = ?, handler_user_id = ? WHERE id = ?',
                [$f['title'], $f['kind'], $f['started_at'], $f['ended_at'], $f['description'], $f['how_detected'], $f['people_count'],
                    $f['record_count'], $f['consequences'], $f['measures_taken'], $f['processor_recipient_id'], $f['handler_user_id'], $b['id']]
            );
            self::links((int) $b['id'], $in);
            self::event((int) $b['id'], 'update', 'Bilgiler güncellendi.');
            Audit::log('breach.update', 'breach', $b['code']);
        });
    }

    public static function event(int $breachId, string $kind, ?string $note, ?string $at = null): void
    {
        Db::exec('INSERT INTO breach_events (breach_id, user_id, kind, note, at) VALUES (?, ?, ?, ?, ?)',
            [$breachId, Auth::id(), $kind, $note, $at ?? date('Y-m-d H:i:s')]);
    }

    public static function note(array $b, string $note, ?string $at): void
    {
        self::mustBeOpen($b);
        $note = str_or_null($note, 3000) ?? throw new \DomainException('Not boş olamaz.');
        self::event((int) $b['id'], 'note', $note, $at);
        Audit::log('breach.note', 'breach', $b['code']);
    }

    /** Kurul'a bildirim. Bilgiler aynı anda verilemiyorsa sonradan zaman çizelgesine "ek bildirim" yazılır. */
    public static function notifyBoard(array $b, array $in): void
    {
        self::mustBeOpen($b);
        if ($b['board_notified_at'] !== null) {
            throw new \DomainException('Kurul\'a bildirim zaten kaydedildi. Sonradan verilen bilgileri not olarak ekleyin.');
        }
        $at = datetime_or_null($in['board_notified_at'] ?? '') ?? throw new \DomainException('Bildirimin yapıldığı zamanı girin.');
        if ($at < $b['detected_at']) {
            throw new \DomainException('Bildirim, ihlalin öğrenildiği zamandan önce olamaz.');
        }
        $late = strtotime($at) > strtotime($b['detected_at']) + self::HOURS * 3600;
        $reason = str_or_null($in['late_reason'] ?? '', 3000);
        if ($late && $reason === null) {
            throw new \DomainException('Bildirim 72 saati aştı; gecikmenin gerekçesini yazın. Gerekçe Kurul\'a yapılan bildirimde de yer almalı.');
        }
        $ref = str_or_null($in['board_ref'] ?? '', 100);
        Db::tx(static function () use ($b, $at, $late, $reason, $ref): void {
            Db::exec('UPDATE breaches SET board_notified_at = ?, board_ref = ?, late_reason = ? WHERE id = ?', [$at, $ref, $late ? $reason : null, $b['id']]);
            $h = (int) floor((strtotime($at) - strtotime($b['detected_at'])) / 3600);
            self::event((int) $b['id'], 'board', "Kurul'a bildirildi ($h saatte" . ($late ? ', süre aşıldı' : '') . ')' . ($ref ? " · $ref" : '') . '.', $at);
            Audit::log('breach.board', 'breach', $b['code'], ['late' => $late, 'hours' => $h]);
        });
    }

    public static function notifySubjects(array $b, array $in): void
    {
        self::mustBeOpen($b);
        if ($b['subjects_notified_at'] !== null) {
            throw new \DomainException('İlgili kişilere bildirim zaten kaydedildi.');
        }
        $at = datetime_or_null($in['subjects_notified_at'] ?? '') ?? throw new \DomainException('Bildirimin yapıldığı zamanı girin.');
        $method = str_or_null($in['subjects_method'] ?? '', 200) ?? throw new \DomainException('Kişilere nasıl bildirildiğini yazın (e-posta, SMS, mektup, web sitesinde duyuru).');
        Db::tx(static function () use ($b, $at, $method): void {
            Db::exec('UPDATE breaches SET subjects_notified_at = ?, subjects_method = ?, subjects_skip_reason = NULL WHERE id = ?', [$at, $method, $b['id']]);
            self::event((int) $b['id'], 'subjects', "İlgili kişilere bildirildi: $method.", $at);
            Audit::log('breach.subjects', 'breach', $b['code']);
        });
    }

    public static function close(array $b, array $in): void
    {
        self::mustBeOpen($b);
        $ended = datetime_or_null($in['ended_at'] ?? '') ?? $b['ended_at'];
        $root = str_or_null($in['root_cause'] ?? '', 5000);
        $lessons = str_or_null($in['lessons'] ?? '', 5000);
        $skip = $b['subjects_notified_at'] === null ? str_or_null($in['subjects_skip_reason'] ?? '', 3000) : null;
        if ($b['board_notified_at'] === null) {
            throw new \DomainException('Önce Kurul\'a yapılan bildirimi kaydedin.');
        }
        if ($b['subjects_notified_at'] === null && $skip === null) {
            throw new \DomainException('İlgili kişilere bildirim yapılmadıysa nedenini yazın.');
        }
        if ($ended === null || $root === null || $lessons === null) {
            throw new \DomainException('Kapatmak için ihlalin bittiği zamanı, kök nedeni ve tekrarını önlemek için alınan önlemleri yazın.');
        }
        Db::tx(static function () use ($b, $ended, $root, $lessons, $skip): void {
            self::event((int) $b['id'], 'closed', 'İhlal kaydı kapatıldı.');
            Db::exec("UPDATE breaches SET ended_at = ?, root_cause = ?, lessons = ?, subjects_skip_reason = ?, status = 'closed', closed_at = NOW() WHERE id = ?",
                [$ended, $root, $lessons, $skip, $b['id']]);
            Audit::log('breach.close', 'breach', $b['code']);
        });
    }

    private static function mustBeOpen(array $b): void
    {
        if ($b['status'] !== 'open') {
            throw new \DomainException('Kapatılmış ihlal kaydı değiştirilemez.');
        }
    }

    public static function deadline(array $b): string
    {
        return date('Y-m-d H:i:s', strtotime($b['detected_at']) + self::HOURS * 3600);
    }

    /** Kurul'a bildirim için kalan saat (negatif = süre geçti); bildirildiyse null. */
    public static function hoursLeft(array $b, ?int $now = null): ?float
    {
        if ($b['board_notified_at'] !== null) {
            return null;
        }
        return round((strtotime($b['detected_at']) + self::HOURS * 3600 - ($now ?? time())) / 3600, 1);
    }

    /** Bildirime kadar geçen saat. */
    public static function hoursToNotify(array $b): ?int
    {
        return $b['board_notified_at'] === null ? null : (int) floor((strtotime($b['board_notified_at']) - strtotime($b['detected_at'])) / 3600);
    }

    public static function stats(): array
    {
        $s = Db::one(
            "SELECT SUM(status = 'open') AS open_n,
                    SUM(status = 'open' AND board_notified_at IS NULL) AS pending_n,
                    SUM(board_notified_at IS NULL AND detected_at < NOW() - INTERVAL 72 HOUR) AS late_n,
                    SUM(detected_at >= NOW() - INTERVAL 12 MONTH) AS year_n,
                    SUM(board_notified_at IS NOT NULL AND detected_at >= NOW() - INTERVAL 12 MONTH) AS notified_n,
                    SUM(board_notified_at IS NOT NULL AND detected_at >= NOW() - INTERVAL 12 MONTH
                        AND board_notified_at <= detected_at + INTERVAL 72 HOUR) AS ontime_n
               FROM breaches"
        );
        $s = array_map('intval', $s ?? []);
        $s['ontime_pct'] = $s['notified_n'] ? (int) round(100 * $s['ontime_n'] / $s['notified_n']) : null;
        return $s;
    }

    /** Saat cinsinden okunur süre: 49.5 → "2 gün 1 saat". */
    public static function fmtHours(float $h): string
    {
        $h = (int) floor(abs($h));
        $d = intdiv($h, 24);
        $r = $h % 24;
        return trim(($d ? "$d gün " : '') . ($r || !$d ? "$r saat" : ''));
    }
}
