<?php
declare(strict_types=1);

namespace Kunye;

/**
 * Teknik ve idari tedbirlerin değerlendirmesi (KVKK m.12/1; Kurul'un Kişisel
 * Veri Güvenliği Rehberi). Her tedbir için güncel durum tedbirin kendisinde,
 * her değerlendirme ayrıca measure_reviews tablosunda (yalnızca eklenir) tutulur.
 */
final class Measures
{
    public static function all(): array
    {
        return Db::all(
            "SELECT m.*, u.name AS owner_name, c.name AS checker_name,
                    (SELECT COUNT(*) FROM activity_measures am JOIN activities a ON a.id = am.activity_id AND a.status = 'active'
                      WHERE am.measure_id = m.id) AS used
               FROM measures m LEFT JOIN users u ON u.id = m.owner_user_id LEFT JOIN users c ON c.id = m.checked_by
              WHERE m.is_active = 1 ORDER BY m.special, m.kind DESC, m.sort_key, m.name"
        );
    }

    public static function get(int $id): ?array
    {
        $m = Db::one('SELECT m.*, u.name AS owner_name, c.name AS checker_name FROM measures m
                        LEFT JOIN users u ON u.id = m.owner_user_id LEFT JOIN users c ON c.id = m.checked_by WHERE m.id = ?', [$id]);
        if ($m) {
            $m['history'] = Db::all('SELECT r.*, u.name AS user_name FROM measure_reviews r JOIN users u ON u.id = r.user_id
                                      WHERE r.measure_id = ? ORDER BY r.id DESC', [$id]);
            $m['activities'] = Db::all("SELECT a.code, a.name FROM activity_measures am JOIN activities a ON a.id = am.activity_id
                                         WHERE am.measure_id = ? AND a.status = 'active' ORDER BY a.code", [$id]);
        }
        return $m;
    }

    public static function assess(int $id, array $in): void
    {
        $m = self::get($id) ?? throw new HttpError(404);
        $state = $in['state'] ?? '';
        if (!isset(Kvkk::MEASURE_STATES[$state]) || $state === 'unknown') {
            throw new \DomainException('Tedbirin durumunu seçin.');
        }
        $evidence = str_or_null($in['evidence'] ?? '', 3000);
        if (in_array($state, ['implemented', 'partial'], true) && $evidence === null) {
            throw new \DomainException('Uygulanan tedbir için kanıtı yazın: hangi belge, ayar ya da kayıt gösteriyor?');
        }
        if ($state === 'na' && $evidence === null) {
            throw new \DomainException('Tedbirin neden kapsam dışı olduğunu yazın.');
        }
        $on = date_or_null($in['checked_on'] ?? '', 'Değerlendirme tarihi') ?? date('Y-m-d');
        $owner = id_or_null($in['owner_user_id'] ?? null);
        Db::tx(static function () use ($m, $state, $evidence, $on, $owner): void {
            Db::insert('INSERT INTO measure_reviews (measure_id, state, evidence, checked_on, user_id) VALUES (?, ?, ?, ?, ?)',
                [$m['id'], $state, $evidence, $on, Auth::id()]);
            Db::exec('UPDATE measures SET state = ?, evidence = ?, checked_on = ?, checked_by = ?, owner_user_id = ? WHERE id = ?',
                [$state, $evidence, $on, Auth::id(), $owner, $m['id']]);
            Audit::log('measure.assess', 'measure', (string) $m['id'], ['state' => $state]);
        });
    }

    /** Değerlendirmesi süresi geçmiş mi? */
    public static function stale(array $m): bool
    {
        if ($m['checked_on'] === null) {
            return false;
        }
        $months = max(1, (int) setting('measure_review_months', '12'));
        return $m['checked_on'] < date('Y-m-d', strtotime("-$months months"));
    }

    public static function due(array $m): ?string
    {
        if ($m['checked_on'] === null) {
            return null;
        }
        $months = max(1, (int) setting('measure_review_months', '12'));
        return date('Y-m-d', strtotime($m['checked_on'] . " +$months months"));
    }

    /**
     * Uyum skoru için: kapsamdaki tedbirlerin puanı (uygulanıyor 1, kısmen 0,5).
     * Özel nitelikli veri için ek tedbirler yalnızca özel nitelikli veri işleniyorsa sayılır.
     */
    public static function summary(): array
    {
        $special = (bool) Db::value("SELECT 1 FROM activity_data x JOIN data_categories c ON c.id = x.category_id AND c.special = 1
                                       JOIN activities a ON a.id = x.activity_id AND a.status = 'active' LIMIT 1");
        $n = ['implemented' => 0, 'partial' => 0, 'missing' => 0, 'unknown' => 0, 'na' => 0, 'stale' => 0];
        $score = 0.0;
        $total = 0;
        $rows = [];
        foreach (self::all() as $m) {
            if ((int) $m['special'] === 1 && !$special) {
                continue;
            }
            $rows[] = $m;
            $n[$m['state']]++;
            if (self::stale($m)) {
                $n['stale']++;
            }
            if ($m['state'] === 'na') {
                continue;
            }
            $total++;
            $score += ['implemented' => 1, 'partial' => .5][$m['state']] ?? 0;
        }
        return ['counts' => $n, 'pct' => $total ? (int) round(100 * $score / $total) : 0, 'rows' => $rows, 'special' => $special];
    }
}
