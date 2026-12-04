<?php
declare(strict_types=1);

namespace Kunye;

/**
 * İmha işlemleri (Kişisel Verilerin Silinmesi, Yok Edilmesi veya Anonim Hale
 * Getirilmesi Hakkında Yönetmelik). Periyodik imha aralığı en fazla 6 aydır
 * (m.11); işlem kayıtları en az 3 yıl saklanır (m.7/3) ve silinemez.
 */
final class Disposal
{
    public static function list(array $f = []): array
    {
        $where = ['1=1'];
        $p = [];
        if (isset(Kvkk::DISPOSAL_STATUSES[$f['status'] ?? ''])) {
            $where[] = 'd.status = ?';
            $p[] = $f['status'];
        }
        return Db::all(
            'SELECT d.*, u.name AS performer_name, r.code AS request_code,
                    (SELECT COUNT(*) FROM disposal_items i WHERE i.run_id = d.id) AS item_n,
                    (SELECT SUM(i.record_count) FROM disposal_items i WHERE i.run_id = d.id) AS record_n
               FROM disposal_runs d LEFT JOIN users u ON u.id = d.performed_by LEFT JOIN requests r ON r.id = d.request_id
              WHERE ' . implode(' AND ', $where) . ' ORDER BY d.status = \'planned\' DESC, COALESCE(d.performed_at, d.planned_date) DESC',
            $p
        );
    }

    public static function get(string $code): ?array
    {
        $d = Db::one(
            'SELECT d.*, u.name AS performer_name, c.name AS creator_name, r.code AS request_code, r.applicant_name
               FROM disposal_runs d LEFT JOIN users u ON u.id = d.performed_by JOIN users c ON c.id = d.created_by
               LEFT JOIN requests r ON r.id = d.request_id WHERE d.code = ?',
            [$code]
        );
        if ($d) {
            $d['items'] = Db::all(
                'SELECT i.*, a.code AS activity_code, a.name AS activity_name, c.name AS category_name, s.name AS system_name
                   FROM disposal_items i LEFT JOIN activities a ON a.id = i.activity_id
                   LEFT JOIN data_categories c ON c.id = i.category_id LEFT JOIN systems s ON s.id = i.system_id
                  WHERE i.run_id = ? ORDER BY i.id',
                [$d['id']]
            );
        }
        return $d;
    }

    public static function create(array $in): string
    {
        $kind = $in['kind'] ?? '';
        if (!isset(Kvkk::DISPOSAL_KINDS[$kind])) {
            throw new \DomainException('İmha türünü seçin.');
        }
        $planned = date_or_null($in['planned_date'] ?? '', 'Planlanan tarih') ?? throw new \DomainException('Planlanan tarihi girin.');
        $start = $end = null;
        if ($kind === 'periodic') {
            $start = date_or_null($in['period_start'] ?? '', 'Dönem başı') ?? throw new \DomainException('Periyodik imhanın kapsadığı dönemi girin.');
            $end = date_or_null($in['period_end'] ?? '', 'Dönem sonu') ?? throw new \DomainException('Periyodik imhanın kapsadığı dönemi girin.');
            if ($end < $start) {
                throw new \DomainException('Dönem sonu dönem başından önce olamaz.');
            }
        }
        $req = null;
        if ($kind === 'request') {
            $code = trim((string) ($in['request_code'] ?? ''));
            $req = Db::one('SELECT id, code FROM requests WHERE code = ?', [$code]) ?? throw new \DomainException('Başvuru bulunamadı: ' . $code);
        }
        return Db::tx(static function () use ($kind, $planned, $start, $end, $req, $in): string {
            $code = Seq::next('IMH');
            Db::insert('INSERT INTO disposal_runs (code, kind, planned_date, period_start, period_end, request_id, note, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $kind, $planned, $start, $end, $req['id'] ?? null, str_or_null($in['note'] ?? ''), Auth::id()]);
            if ($req) {
                Requests::event((int) $req['id'], 'disposal', "İmha işlemi planlandı: $code");
            }
            Audit::log('disposal.create', 'disposal', $code, ['kind' => $kind, 'planned' => $planned]);
            return $code;
        });
    }

    public static function addItem(array $d, array $in): void
    {
        $method = $in['method'] ?? '';
        if (!isset(Kvkk::DISPOSAL_METHODS[$method])) {
            throw new \DomainException('İmha yöntemini seçin.');
        }
        $technique = str_or_null($in['technique'] ?? '', 200) ?? throw new \DomainException('Uygulanan tekniği yazın (ör. veritabanından kalıcı silme, kâğıt imha makinesi).');
        $desc = str_or_null($in['description'] ?? '', 500) ?? throw new \DomainException('İmha edilen veriyi tanımlayın.');
        $count = trim((string) ($in['record_count'] ?? ''));
        if ($count !== '' && !ctype_digit($count)) {
            throw new \DomainException('Kayıt sayısı tam sayı olmalı.');
        }
        Db::insert('INSERT INTO disposal_items (run_id, activity_id, category_id, system_id, method, technique, record_count, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['id'], id_or_null($in['activity_id'] ?? null), id_or_null($in['category_id'] ?? null), id_or_null($in['system_id'] ?? null),
                $method, $technique, $count === '' ? null : (int) $count, $desc]);
        Audit::log('disposal.item_add', 'disposal', $d['code'], ['method' => $method, 'records' => $count]);
    }

    public static function removeItem(array $d, int $itemId): void
    {
        Db::exec('DELETE FROM disposal_items WHERE id = ? AND run_id = ?', [$itemId, $d['id']]);
        Audit::log('disposal.item_remove', 'disposal', $d['code'], ['item' => $itemId]);
    }

    public static function complete(array $d, array $in): void
    {
        $at = datetime_or_null($in['performed_at'] ?? '') ?? date('Y-m-d H:i:s');
        Db::tx(static function () use ($d, $in, $at): void {
            Db::exec("UPDATE disposal_runs SET status = 'completed', performed_at = ?, performed_by = ?, witness = ? WHERE id = ?",
                [$at, Auth::id(), str_or_null($in['witness'] ?? '', 200), $d['id']]);
            if ($d['request_id']) {
                Requests::event((int) $d['request_id'], 'disposal', "İmha tamamlandı: {$d['code']}");
            }
            Audit::log('disposal.complete', 'disposal', $d['code'], ['at' => $at, 'items' => count($d['items'])]);
        });
    }

    public static function cancel(array $d, string $reason): void
    {
        $reason = str_or_null($reason, 500) ?? throw new \DomainException('İptal gerekçesini yazın.');
        Db::exec("UPDATE disposal_runs SET status = 'cancelled', cancel_reason = ? WHERE id = ?", [$reason, $d['id']]);
        Audit::log('disposal.cancel', 'disposal', $d['code'], ['reason' => $reason]);
    }

    /** Periyodik imha takvimi: son tamamlanan, bir sonraki son tarih, gecikme. */
    public static function schedule(): array
    {
        $interval = max(1, min(6, (int) setting('disposal_interval_months', '6')));
        $last = Db::one("SELECT code, performed_at FROM disposal_runs WHERE kind = 'periodic' AND status = 'completed' ORDER BY performed_at DESC LIMIT 1");
        $next = Db::one("SELECT code, planned_date FROM disposal_runs WHERE kind = 'periodic' AND status = 'planned' ORDER BY planned_date LIMIT 1");
        $due = $last ? date('Y-m-d', strtotime(substr($last['performed_at'], 0, 10) . " +$interval months")) : null;
        return [
            'interval' => $interval,
            'last'     => $last,
            'planned'  => $next,
            'due'      => $due,
            'overdue'  => $due === null || $due < date('Y-m-d'),
            'days'     => days_until($due),
        ];
    }
}
