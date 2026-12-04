<?php
declare(strict_types=1);

namespace Kunye;

/** Kişisel veri işleme envanteri: faaliyetler ve bağlı kayıtları. */
final class Activities
{
    public static function list(array $f = []): array
    {
        $where = ['1=1'];
        $p = [];
        $st = $f['status'] ?? '';
        if ($st === '' || $st === 'current') {
            $where[] = "a.status <> 'retired'";
        } elseif (isset(Kvkk::ACTIVITY_STATUSES[$st])) {
            $where[] = 'a.status = ?';
            $p[] = $st;
        }
        if ($d = id_or_null($f['dept'] ?? null)) {
            $where[] = 'a.department_id = ?';
            $p[] = $d;
        }
        if ($c = id_or_null($f['category'] ?? null)) {
            $where[] = 'EXISTS (SELECT 1 FROM activity_data x WHERE x.activity_id = a.id AND x.category_id = ?)';
            $p[] = $c;
        }
        if ($g = id_or_null($f['subject'] ?? null)) {
            $where[] = 'EXISTS (SELECT 1 FROM activity_subjects x WHERE x.activity_id = a.id AND x.subject_group_id = ?)';
            $p[] = $g;
        }
        if (($f['special'] ?? '') === '1') {
            $where[] = 'EXISTS (SELECT 1 FROM activity_data x JOIN data_categories c ON c.id = x.category_id WHERE x.activity_id = a.id AND c.special = 1)';
        }
        if (($f['abroad'] ?? '') === '1') {
            $where[] = "EXISTS (SELECT 1 FROM activity_recipients x JOIN recipients r ON r.id = x.recipient_id WHERE x.activity_id = a.id AND r.country <> 'TR')";
        }
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $where[] = '(a.code LIKE ? OR a.name LIKE ? OR a.purpose LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        return Db::all(
            "SELECT a.*, d.name AS dept_name, u.name AS owner_name,
                    (SELECT GROUP_CONCAT(c.name ORDER BY c.special, c.sort_key SEPARATOR ', ') FROM activity_data x JOIN data_categories c ON c.id = x.category_id WHERE x.activity_id = a.id) AS categories,
                    (SELECT COUNT(*) FROM activity_data x JOIN data_categories c ON c.id = x.category_id WHERE x.activity_id = a.id AND c.special = 1) AS special_n,
                    (SELECT GROUP_CONCAT(g.name ORDER BY g.sort_key SEPARATOR ', ') FROM activity_subjects x JOIN subject_groups g ON g.id = x.subject_group_id WHERE x.activity_id = a.id) AS subjects,
                    (SELECT COUNT(*) FROM activity_recipients x JOIN recipients r ON r.id = x.recipient_id WHERE x.activity_id = a.id AND r.country <> 'TR') AS abroad_n,
                    (SELECT COUNT(*) FROM activity_data x WHERE x.activity_id = a.id AND x.legal_basis IN ('5_1','6_3a')) AS consent_n
               FROM activities a JOIN departments d ON d.id = a.department_id LEFT JOIN users u ON u.id = a.owner_user_id
              WHERE " . implode(' AND ', $where) . '
           ORDER BY FIELD(a.status, \'draft\', \'active\', \'retired\'), d.name, a.name',
            $p
        );
    }

    public static function get(string $code): ?array
    {
        $a = Db::one(
            'SELECT a.*, d.name AS dept_name, u.name AS owner_name, rv.name AS reviewer_name, cr.name AS creator_name
               FROM activities a JOIN departments d ON d.id = a.department_id
               LEFT JOIN users u ON u.id = a.owner_user_id LEFT JOIN users rv ON rv.id = a.reviewed_by
               JOIN users cr ON cr.id = a.created_by
              WHERE a.code = ?',
            [$code]
        );
        if (!$a) {
            return null;
        }
        $id = (int) $a['id'];
        $a['data'] = Db::all('SELECT x.*, c.name, c.special FROM activity_data x JOIN data_categories c ON c.id = x.category_id
                               WHERE x.activity_id = ? ORDER BY c.special, c.sort_key', [$id]);
        $a['subjects'] = Db::all('SELECT g.* FROM activity_subjects x JOIN subject_groups g ON g.id = x.subject_group_id
                                   WHERE x.activity_id = ? ORDER BY g.sort_key', [$id]);
        $a['recipients'] = Db::all('SELECT r.*, x.purpose AS transfer_purpose FROM activity_recipients x JOIN recipients r ON r.id = x.recipient_id
                                     WHERE x.activity_id = ? ORDER BY r.country <> \'TR\', r.name', [$id]);
        $a['systems'] = Db::all('SELECT s.* FROM activity_systems x JOIN systems s ON s.id = x.system_id WHERE x.activity_id = ? ORDER BY s.name', [$id]);
        $a['measures'] = Db::all('SELECT m.* FROM activity_measures x JOIN measures m ON m.id = x.measure_id
                                   WHERE x.activity_id = ? ORDER BY m.special, m.kind DESC, m.sort_key', [$id]);
        $a['notices'] = Db::all(
            "SELECT n.*, (SELECT MAX(v.approved_at) FROM notice_versions v WHERE v.notice_id = n.id AND v.status = 'approved') AS approved_at
               FROM notice_activities x JOIN notices n ON n.id = x.notice_id
              WHERE x.activity_id = ? AND n.retired_at IS NULL ORDER BY n.kind, n.code",
            [$id]
        );
        return $a;
    }

    /** Aydınlatma metnini etkileyen içeriğin parmak izi. */
    private static function fingerprint(int $id): string
    {
        $a = Db::one('SELECT name, purpose, channels, collection_note FROM activities WHERE id = ?', [$id]);
        return sha1(json_encode([
            $a,
            Db::all('SELECT category_id, legal_basis FROM activity_data WHERE activity_id = ? ORDER BY category_id', [$id]),
            Db::all('SELECT subject_group_id FROM activity_subjects WHERE activity_id = ? ORDER BY subject_group_id', [$id]),
            Db::all('SELECT recipient_id, purpose FROM activity_recipients WHERE activity_id = ? ORDER BY recipient_id', [$id]),
        ]));
    }

    /**
     * Faaliyeti ve bağlı kayıtlarını kaydeder. Dönüş: faaliyet kodu.
     * Girdi: form alanları; data[kategori_id] = hukuki sebep kodu (boş = işlenmiyor).
     */
    public static function save(array $in, ?array $existing = null): string
    {
        $name = str_or_null($in['name'] ?? '', 200) ?? throw new \DomainException('Faaliyet adı boş olamaz.');
        $dept = id_or_null($in['department_id'] ?? null) ?? throw new \DomainException('Birimi seçin.');
        $purpose = str_or_null($in['purpose'] ?? '') ?? throw new \DomainException('İşleme amacını yazın.');
        $channels = array_values(array_intersect(array_keys(Kvkk::CHANNELS), is_array($in['channels'] ?? null) ? $in['channels'] : []));
        $years = (int) ($in['retention_years'] ?? 0);
        $months = (int) ($in['retention_months'] ?? 0);
        $retention = $years * 12 + $months;
        if ($years < 0 || $months < 0 || $retention > 1200) {
            throw new \DomainException('Saklama süresi 0–100 yıl arasında olmalı.');
        }
        $method = $in['disposal_method'] ?? '';
        $method = isset(Kvkk::DISPOSAL_METHODS[$method]) ? $method : null;

        $bases = Kvkk::bases();
        $data = [];
        foreach ((array) ($in['data'] ?? []) as $cat => $basis) {
            if ($basis !== '' && $basis !== null) {
                if (!isset($bases[$basis]) || !ctype_digit((string) $cat)) {
                    throw new \DomainException('Geçersiz hukuki sebep.');
                }
                $data[(int) $cat] = [$basis, str_or_null($in['data_note'][$cat] ?? '', 300)];
            }
        }
        $recipients = [];
        foreach (id_list($in['recipients'] ?? []) as $rid) {
            $p = str_or_null($in['recipient_purpose'][$rid] ?? '', 500);
            if ($p === null) {
                throw new \DomainException('Seçilen her alıcı için aktarım amacını yazın.');
            }
            $recipients[$rid] = $p;
        }

        return Db::tx(static function () use ($in, $existing, $name, $dept, $purpose, $channels, $retention, $method, $data, $recipients): string {
            $vals = [$name, $dept, id_or_null($in['owner_user_id'] ?? null), $purpose, str_or_null($in['description'] ?? ''),
                implode(',', $channels), str_or_null($in['collection_note'] ?? '', 500), !empty($in['automated_decision']) ? 1 : 0,
                $retention ?: null, str_or_null($in['retention_trigger'] ?? '', 200), str_or_null($in['retention_basis'] ?? '', 500), $method];
            if ($existing) {
                $id = (int) $existing['id'];
                $before = self::fingerprint($id);
                Db::exec('UPDATE activities SET name = ?, department_id = ?, owner_user_id = ?, purpose = ?, description = ?, channels = ?,
                                 collection_note = ?, automated_decision = ?, retention_months = ?, retention_trigger = ?, retention_basis = ?,
                                 disposal_method = ? WHERE id = ?', [...$vals, $id]);
                $code = $existing['code'];
            } else {
                $code = Seq::next('ISL');
                $id = Db::insert('INSERT INTO activities (code, name, department_id, owner_user_id, purpose, description, channels, collection_note,
                                         automated_decision, retention_months, retention_trigger, retention_basis, disposal_method, created_by)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$code, ...$vals, Auth::id()]);
                $before = null;
            }

            // Bağlı kayıtlar: farkı uygula (tetikleyiciler eklenen satırları denetler).
            $old = [];
            foreach (Db::all('SELECT category_id, legal_basis, note FROM activity_data WHERE activity_id = ?', [$id]) as $r) {
                $old[(int) $r['category_id']] = [$r['legal_basis'], $r['note']];
            }
            foreach (array_diff_key($old, $data) as $cat => $_) {
                Db::exec('DELETE FROM activity_data WHERE activity_id = ? AND category_id = ?', [$id, $cat]);
            }
            foreach ($data as $cat => [$basis, $note]) {
                if (!isset($old[$cat])) {
                    Db::exec('INSERT INTO activity_data (activity_id, category_id, legal_basis, note) VALUES (?, ?, ?, ?)', [$id, $cat, $basis, $note]);
                } elseif ($old[$cat] !== [$basis, $note]) {
                    Db::exec('UPDATE activity_data SET legal_basis = ?, note = ? WHERE activity_id = ? AND category_id = ?', [$basis, $note, $id, $cat]);
                }
            }
            self::replaceIds('activity_subjects', 'subject_group_id', $id, id_list($in['subjects'] ?? []));
            self::replaceIds('activity_systems', 'system_id', $id, id_list($in['systems'] ?? []));
            self::replaceIds('activity_measures', 'measure_id', $id, id_list($in['measures'] ?? []));
            Db::exec('DELETE FROM activity_recipients WHERE activity_id = ?', [$id]);
            foreach ($recipients as $rid => $p) {
                Db::exec('INSERT INTO activity_recipients (activity_id, recipient_id, purpose) VALUES (?, ?, ?)', [$id, $rid, $p]);
            }

            if ($before !== null && $before !== self::fingerprint($id)) {
                Db::exec('UPDATE activities SET content_changed_at = NOW() WHERE id = ?', [$id]);
            }
            Audit::log($existing ? 'activity.update' : 'activity.create', 'activity', $code,
                ['name' => $name, 'categories' => count($data), 'recipients' => count($recipients)]);
            return $code;
        });
    }

    private static function replaceIds(string $table, string $col, int $id, array $ids): void
    {
        Db::exec("DELETE FROM $table WHERE activity_id = ?", [$id]);
        foreach ($ids as $x) {
            Db::exec("INSERT INTO $table (activity_id, $col) VALUES (?, ?)", [$id, $x]);
        }
    }

    public static function setStatus(array $a, string $status): void
    {
        if (!isset(Kvkk::ACTIVITY_STATUSES[$status]) || $status === 'draft') {
            throw new \DomainException('Geçersiz durum.');
        }
        if ($a['status'] === $status) {
            return;
        }
        Db::exec('UPDATE activities SET status = ?, content_changed_at = NOW() WHERE id = ?', [$status, $a['id']]);
        Audit::log('activity.status', 'activity', $a['code'], ['from' => $a['status'], 'to' => $status]);
    }

    public static function review(array $a): void
    {
        if ($a['status'] !== 'active') {
            throw new \DomainException('Yalnızca yürürlükteki faaliyet gözden geçirilmiş olarak işaretlenir.');
        }
        Db::exec('UPDATE activities SET reviewed_at = CURDATE(), reviewed_by = ? WHERE id = ?', [Auth::id(), $a['id']]);
        Audit::log('activity.review', 'activity', $a['code']);
    }

    public static function delete(array $a): void
    {
        Db::exec('DELETE FROM activities WHERE id = ?', [$a['id']]);
        Audit::log('activity.delete', 'activity', $a['code'], ['name' => $a['name']]);
    }

    /**
     * Faaliyetin eksikleri: [ton, mesaj] listesi. Yalnızca get() ile alınmış tam kayıtta çalışır.
     */
    public static function issues(array $a): array
    {
        $out = [];
        if (!$a['data']) {
            $out[] = ['crit', 'Hangi verilerin hangi dayanakla kullanıldığı girilmemiş.'];
        }
        if (!$a['subjects']) {
            $out[] = ['crit', 'Verisi işlenen kişi grubu seçilmemiş.'];
        }
        if ($a['retention_months'] === null || !$a['retention_basis'] || !$a['disposal_method']) {
            $out[] = ['high', 'Saklama süresi, sürenin dayanağı ya da süre dolunca ne yapılacağı eksik.'];
        }
        if ($a['channels'] === '') {
            $out[] = ['high', 'Verinin nereden geldiği seçilmemiş.'];
        }
        if (!$a['systems']) {
            $out[] = ['med', 'Verinin nerede tutulduğu (kayıt ortamı) seçilmemiş.'];
        }
        if (!$a['measures']) {
            $out[] = ['med', 'Verilerin nasıl korunduğu (tedbirler) seçilmemiş.'];
        }
        $special = array_filter($a['data'], static fn ($d) => (int) $d['special'] === 1);
        if ($special && !array_filter($a['measures'], static fn ($m) => (int) $m['special'] === 1)) {
            $out[] = ['high', 'Özel nitelikli veri (sağlık, biyometrik…) kullanılıyor ama bunlara yönelik ek tedbir seçilmemiş (Kurul 2018/10).'];
        }
        if ($a['automated_decision'] && !in_array(true, array_map(static fn ($n) => $n['kind'] === 'notice', $a['notices']), true)) {
            $out[] = ['med', 'Otomatik karar veriliyor; kişinin buna itiraz hakkı aydınlatma metninde yer almalı.'];
        }
        foreach ($a['recipients'] as $r) {
            foreach (Registers::recipientIssues($r) as [$sev, $msg]) {
                $out[] = [$sev, $r['name'] . ': ' . $msg];
            }
        }
        if ($a['status'] === 'active') {
            $kinds = [];
            foreach ($a['notices'] as $n) {
                if ($n['approved_at']) {
                    $kinds[$n['kind']] = max($kinds[$n['kind']] ?? '', $n['approved_at']);
                }
            }
            if (!isset($kinds['notice'])) {
                $out[] = ['high', 'Onaylı bir aydınlatma metninde yer almıyor (m.10).'];
            } elseif ($kinds['notice'] < $a['content_changed_at']) {
                $out[] = ['high', 'Faaliyet, aydınlatma metni onaylandıktan sonra değişti; metni güncelleyin.'];
            }
            $consent = array_filter($a['data'], static fn ($d) => in_array($d['legal_basis'], Kvkk::CONSENT_BASES, true));
            if ($consent && !isset($kinds['consent'])) {
                $out[] = ['high', 'Açık rızaya dayanıyor ama onaylı bir açık rıza metninde yer almıyor.'];
            }
            $months = (int) setting('review_months', '12');
            if (!$a['reviewed_at'] || $a['reviewed_at'] < date('Y-m-d', strtotime("-$months months"))) {
                $out[] = ['low', "Son $months ayda gözden geçirilmemiş."];
            }
        }
        return $out;
    }
}
