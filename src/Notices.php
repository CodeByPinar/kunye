<?php
declare(strict_types=1);

namespace Kunye;

/**
 * Aydınlatma (KVKK m.10) ve açık rıza metinleri. Metin, onaya sunulurken
 * envanterden üretilir ve dondurulur; onaylı sürüm değiştirilemez.
 */
final class Notices
{
    public static function list(): array
    {
        return Db::all(
            "SELECT n.*, g.name AS group_name,
                    (SELECT COUNT(*) FROM notice_activities x WHERE x.notice_id = n.id) AS activity_n,
                    av.version_no AS approved_no, av.approved_at,
                    ov.version_no AS open_no, ov.status AS open_status,
                    (SELECT MAX(a.content_changed_at) FROM notice_activities x JOIN activities a ON a.id = x.activity_id WHERE x.notice_id = n.id) AS changed_at
               FROM notices n JOIN subject_groups g ON g.id = n.subject_group_id
          LEFT JOIN notice_versions av ON av.notice_id = n.id AND av.status = 'approved'
          LEFT JOIN notice_versions ov ON ov.notice_id = n.id AND ov.open_flag = 1
           ORDER BY n.retired_at IS NOT NULL, n.kind, n.code"
        );
    }

    public static function get(string $code): ?array
    {
        $n = Db::one('SELECT n.*, g.name AS group_name, u.name AS creator_name FROM notices n
                        JOIN subject_groups g ON g.id = n.subject_group_id JOIN users u ON u.id = n.created_by WHERE n.code = ?', [$code]);
        if (!$n) {
            return null;
        }
        $n['activities'] = Db::all(
            'SELECT a.*, d.name AS dept_name,
                    (SELECT COUNT(*) FROM activity_subjects s WHERE s.activity_id = a.id AND s.subject_group_id = ?) AS has_group,
                    (SELECT COUNT(*) FROM activity_data x WHERE x.activity_id = a.id AND x.legal_basis IN (\'5_1\',\'6_3a\')) AS consent_n
               FROM notice_activities na JOIN activities a ON a.id = na.activity_id JOIN departments d ON d.id = a.department_id
              WHERE na.notice_id = ? ORDER BY a.name',
            [$n['subject_group_id'], $n['id']]
        );
        $n['versions'] = Db::all(
            'SELECT v.*, c.name AS creator_name, s.name AS submitter_name, ap.name AS approver_name
               FROM notice_versions v JOIN users c ON c.id = v.created_by
          LEFT JOIN users s ON s.id = v.submitted_by LEFT JOIN users ap ON ap.id = v.approved_by
              WHERE v.notice_id = ? ORDER BY v.version_no DESC',
            [$n['id']]
        );
        $n['approved'] = null;
        $n['open'] = null;
        foreach ($n['versions'] as $v) {
            if ($v['status'] === 'approved') {
                $n['approved'] = $v;
            }
            if (in_array($v['status'], ['draft', 'in_review'], true)) {
                $n['open'] = $v;
            }
        }
        return $n;
    }

    public static function create(array $in): string
    {
        $kind = $in['kind'] ?? '';
        if (!isset(Kvkk::NOTICE_KINDS[$kind])) {
            throw new \DomainException('Metin türünü seçin.');
        }
        $title = str_or_null($in['title'] ?? '', 200) ?? throw new \DomainException('Başlık boş olamaz.');
        $group = id_or_null($in['subject_group_id'] ?? null) ?? throw new \DomainException('İlgili kişi grubunu seçin.');
        return Db::tx(static function () use ($in, $kind, $title, $group): string {
            $code = Seq::next($kind === 'consent' ? 'RZA' : 'AYD');
            $id = Db::insert('INSERT INTO notices (code, kind, title, subject_group_id, channel, is_public, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$code, $kind, $title, $group, str_or_null($in['channel'] ?? '', 200), !empty($in['is_public']) ? 1 : 0, Auth::id()]);
            foreach (id_list($in['activities'] ?? []) as $aid) {
                Db::exec('INSERT INTO notice_activities (notice_id, activity_id) VALUES (?, ?)', [$id, $aid]);
            }
            Db::insert('INSERT INTO notice_versions (notice_id, version_no, intro, outro, created_by) VALUES (?, 1, ?, ?, ?)',
                [$id, str_or_null($in['intro'] ?? ''), str_or_null($in['outro'] ?? ''), Auth::id()]);
            Audit::log('notice.create', 'notice', $code, ['kind' => $kind, 'title' => $title]);
            return $code;
        });
    }

    /** Başlık, kanal ve kapsanan faaliyetler: bir sonraki onaya sunuşta metne yansır. */
    public static function updateMeta(array $n, array $in): void
    {
        if ($n['retired_at']) {
            throw new \DomainException('Yayından kaldırılmış metin değiştirilemez.');
        }
        $title = str_or_null($in['title'] ?? '', 200) ?? throw new \DomainException('Başlık boş olamaz.');
        Db::tx(static function () use ($n, $in, $title): void {
            Db::exec('UPDATE notices SET title = ?, channel = ?, is_public = ? WHERE id = ?',
                [$title, str_or_null($in['channel'] ?? '', 200), !empty($in['is_public']) ? 1 : 0, $n['id']]);
            Db::exec('DELETE FROM notice_activities WHERE notice_id = ?', [$n['id']]);
            foreach (id_list($in['activities'] ?? []) as $aid) {
                Db::exec('INSERT INTO notice_activities (notice_id, activity_id) VALUES (?, ?)', [$n['id'], $aid]);
            }
            Audit::log('notice.update', 'notice', $n['code'], ['title' => $title, 'activities' => count(id_list($in['activities'] ?? []))]);
        });
    }

    public static function saveDraft(array $n, array $in): void
    {
        $v = $n['open'] ?? throw new \DomainException('Açık taslak yok; yeni sürüm açın.');
        if ($v['status'] !== 'draft') {
            throw new \DomainException('Yalnızca taslak düzenlenebilir.');
        }
        Db::exec('UPDATE notice_versions SET intro = ?, outro = ? WHERE id = ?', [str_or_null($in['intro'] ?? ''), str_or_null($in['outro'] ?? ''), $v['id']]);
        Audit::log('notice.draft', 'notice', $n['code'], ['version' => (int) $v['version_no']]);
    }

    /** Metni onaya sunmadan önce denetler: [hata mesajları]. */
    public static function validate(array $n): array
    {
        $err = [];
        if (!$n['activities']) {
            $err[] = 'Metne en az bir işleme faaliyeti bağlanmalı.';
        }
        foreach ($n['activities'] as $a) {
            if ($a['status'] !== 'active') {
                $err[] = "{$a['code']} yürürlükte değil.";
            }
            if (!(int) $a['has_group']) {
                $err[] = "{$a['code']} bu metnin ilgili kişi grubunu ({$n['group_name']}) içermiyor.";
            }
            if ($n['kind'] === 'consent' && !(int) $a['consent_n']) {
                $err[] = "{$a['code']} açık rızaya dayanmıyor; başka bir hukuki sebep varken rıza istemek ilgili kişiyi yanıltır.";
            }
        }
        foreach (['org_name' => 'Veri sorumlusu unvanı', 'org_address' => 'Adres'] as $k => $l) {
            if (trim(setting($k)) === '' || setting($k) === 'Kurum adı') {
                $err[] = "Ayarlar sayfasında \"$l\" doldurulmalı.";
            }
        }
        return $err;
    }

    public static function submit(array $n): void
    {
        $v = $n['open'] ?? throw new \DomainException('Onaya sunulacak taslak yok.');
        if ($v['status'] !== 'draft') {
            throw new \DomainException('Bu sürüm zaten onayda.');
        }
        if ($err = self::validate($n)) {
            throw new \DomainException(implode(' ', $err));
        }
        $body = self::generate($n, $v);
        Db::exec("UPDATE notice_versions SET status = 'in_review', body = ?, submitted_by = ?, submitted_at = NOW() WHERE id = ?",
            [$body, Auth::id(), $v['id']]);
        Audit::log('notice.submit', 'notice', $n['code'], ['version' => (int) $v['version_no']]);
    }

    public static function approve(array $n): void
    {
        $v = $n['open'] ?? throw new \DomainException('Onaylanacak sürüm yok.');
        if ($v['status'] !== 'in_review') {
            throw new \DomainException('Yalnızca onaydaki sürüm onaylanabilir.');
        }
        Db::tx(static function () use ($n, $v): void {
            Db::exec("UPDATE notice_versions SET status = 'superseded' WHERE notice_id = ? AND status = 'approved'", [$n['id']]);
            Db::exec("UPDATE notice_versions SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?", [Auth::id(), $v['id']]);
            $sha = Db::value('SELECT body_sha256 FROM notice_versions WHERE id = ?', [$v['id']]);
            Audit::log('notice.approve', 'notice', $n['code'], ['version' => (int) $v['version_no'], 'sha256' => $sha]);
        });
    }

    public static function reject(array $n, string $note): void
    {
        $v = $n['open'] ?? throw new \DomainException('Geri çevrilecek sürüm yok.');
        if ($v['status'] !== 'in_review') {
            throw new \DomainException('Yalnızca onaydaki sürüm geri çevrilebilir.');
        }
        $note = str_or_null($note, 1000) ?? throw new \DomainException('Geri çevirme gerekçesini yazın.');
        // Metin taslakta kalır; bir sonraki onaya sunuşta envanterden yeniden üretilir.
        Db::exec("UPDATE notice_versions SET status = 'draft', review_note = ? WHERE id = ?", [$note, $v['id']]);
        Audit::log('notice.reject', 'notice', $n['code'], ['version' => (int) $v['version_no'], 'note' => $note]);
    }

    public static function newVersion(array $n): void
    {
        if ($n['open']) {
            throw new \DomainException('Zaten açık bir sürüm var (v' . $n['open']['version_no'] . ').');
        }
        if ($n['retired_at']) {
            throw new \DomainException('Yayından kaldırılmış metne sürüm açılamaz.');
        }
        $last = $n['versions'][0] ?? null;
        Db::insert('INSERT INTO notice_versions (notice_id, version_no, intro, outro, created_by) VALUES (?, ?, ?, ?, ?)',
            [$n['id'], ((int) ($last['version_no'] ?? 0)) + 1, $last['intro'] ?? null, $last['outro'] ?? null, Auth::id()]);
        Audit::log('notice.new_version', 'notice', $n['code'], ['version' => ((int) ($last['version_no'] ?? 0)) + 1]);
    }

    public static function deleteDraft(array $n): void
    {
        $v = $n['open'] ?? throw new \DomainException('Silinecek taslak yok.');
        if ((int) $v['version_no'] === 1) {
            throw new \DomainException('İlk sürüm silinemez; metni yayından kaldırabilirsiniz.');
        }
        Db::exec('DELETE FROM notice_versions WHERE id = ?', [$v['id']]);
        Audit::log('notice.delete_draft', 'notice', $n['code'], ['version' => (int) $v['version_no']]);
    }

    public static function retire(array $n): void
    {
        Db::exec('UPDATE notices SET retired_at = NOW() WHERE id = ? AND retired_at IS NULL', [$n['id']]);
        Audit::log('notice.retire', 'notice', $n['code']);
    }

    /** Herkese açık sayfa için: yayında olan metnin onaylı son sürümü. */
    public static function published(string $code): ?array
    {
        return Db::one(
            "SELECT n.code, n.kind, n.title, v.version_no, v.body, v.body_sha256, v.approved_at
               FROM notices n JOIN notice_versions v ON v.notice_id = n.id AND v.status = 'approved'
              WHERE n.code = ? AND n.is_public = 1 AND n.retired_at IS NULL",
            [$code]
        );
    }

    // ------------------------------------------------------------------ Metin üretimi

    /** Envanterden metni üretir (önizleme ve onaya sunuş için). */
    public static function generate(array $n, array $v): string
    {
        $ids = array_map(static fn ($a) => $a['code'], $n['activities']);
        $acts = array_values(array_filter(array_map([Activities::class, 'get'], $ids)));
        return $n['kind'] === 'consent' ? self::consentText($n, $v, $acts) : self::noticeText($n, $v, $acts);
    }

    private static function org(): string
    {
        $o = setting('org_name');
        return $o !== '' ? $o : 'Veri sorumlusu';
    }

    private static function identityBlock(): string
    {
        $lines = [self::org()];
        foreach (['org_address' => 'Adres', 'org_mersis' => 'MERSİS no', 'org_kep' => 'KEP adresi', 'org_email' => 'E-posta',
                  'org_phone' => 'Telefon', 'org_web' => 'Web sitesi'] as $k => $label) {
            if (($val = trim(setting($k))) !== '') {
                $lines[] = "- $label: $val";
            }
        }
        if (($rep = trim(setting('org_contact'))) !== '') {
            $lines[] = "- Kişisel veri irtibat kişisi: $rep";
        }
        return implode("\n", $lines);
    }

    private static function joinTr(array $items): string
    {
        $items = array_values(array_unique(array_filter($items)));
        if (count($items) <= 1) {
            return $items[0] ?? '';
        }
        $last = array_pop($items);
        return implode(', ', $items) . ' ve ' . $last;
    }

    private static function noticeText(array $n, array $v, array $acts): string
    {
        $org = self::org();
        $group = mb_strtolower($n['group_name']);
        $out = ['# ' . $n['title'], ''];
        $out[] = $v['intro'] ?? "$org olarak, 6698 sayılı Kişisel Verilerin Korunması Kanunu (\"KVKK\") kapsamında veri sorumlusu sıfatıyla, "
            . "$group olarak kişisel verilerinizi bu metinde açıklanan amaçlar, hukuki sebepler ve yöntemlerle işliyoruz. "
            . 'Bu metin, KVKK m.10 ve Aydınlatma Yükümlülüğünün Yerine Getirilmesinde Uyulacak Usul ve Esaslar Hakkında Tebliğ uyarınca hazırlanmıştır.';
        $out[] = '';
        $out[] = '## 1. Veri sorumlusu';
        $out[] = self::identityBlock();
        $out[] = '';
        $out[] = '## 2. İşlenen kişisel veriler, işleme amaçları ve hukuki sebepler';
        foreach ($acts as $a) {
            $out[] = '';
            $out[] = '### ' . $a['name'];
            $out[] = 'Amaç: ' . preg_replace('/\s+/u', ' ', trim($a['purpose']));
            $byBasis = [];
            foreach ($a['data'] as $d) {
                $byBasis[$d['legal_basis']][] = $d['name'] . ((int) $d['special'] ? ' (özel nitelikli)' : '');
            }
            foreach ($byBasis as $basis => $cats) {
                $out[] = '- ' . self::joinTr($cats) . ' verileriniz, ' . (Kvkk::BASES_SHORT[$basis] ?? Kvkk::baseLabel($basis))
                    . (in_array($basis, Kvkk::CONSENT_BASES, true) ? ' hâlinde' : ' hukuki sebebine dayanılarak') . ' işlenir.';
            }
        }
        $out[] = '';
        $out[] = '## 3. Kişisel verilerin toplanma yöntemi';
        foreach ($acts as $a) {
            $ch = array_map(static fn ($c) => mb_strtolower(Kvkk::CHANNELS[$c] ?? $c), set_list($a['channels']));
            $out[] = '- ' . $a['name'] . ': ' . self::joinTr($ch) . ' yoluyla' . ($a['collection_note'] ? ' (' . $a['collection_note'] . ')' : '')
                . ', otomatik ya da kısmen otomatik yollarla ya da bir veri kayıt sisteminin parçası olarak.';
        }
        $out[] = '';
        $out[] = '## 4. Kişisel verilerin aktarılması';
        $groups = [];
        $abroad = [];
        foreach ($acts as $a) {
            foreach ($a['recipients'] as $r) {
                $groups[$r['recipient_group']][] = $r['transfer_purpose'];
                if ($r['country'] !== 'TR') {
                    $abroad[] = '- ' . $r['recipient_group'] . ' (' . Kvkk::country($r['country']) . '): '
                        . $r['transfer_purpose'] . ' amacıyla, ' . mb_strtolower(Kvkk::MECHANISMS[$r['transfer_mechanism']] ?? '') . ' kapsamında.';
                }
            }
        }
        if (!$groups) {
            $out[] = 'Kişisel verileriniz üçüncü kişilere aktarılmamaktadır.';
        } else {
            $out[] = 'Kişisel verileriniz, KVKK m.8 ve m.9\'da belirtilen şartlar çerçevesinde aşağıdaki alıcı gruplarına aktarılabilir:';
            foreach ($groups as $g => $purposes) {
                $out[] = '- ' . $g . ': ' . self::joinTr($purposes) . ' amacıyla.';
            }
            if ($abroad) {
                $out[] = '';
                $out[] = 'Yurt dışına aktarım:';
                array_push($out, ...array_values(array_unique($abroad)));
            }
        }
        if (array_filter($acts, static fn ($a) => (int) $a['automated_decision'] === 1)) {
            $out[] = '';
            $out[] = '## 5. Otomatik sistemlerle analiz';
            $out[] = 'Bazı işlemlerde kişisel verileriniz münhasıran otomatik sistemler vasıtasıyla analiz edilmektedir. '
                . 'Bu analiz sonucunda aleyhinize bir sonuç ortaya çıktığında itiraz etme hakkınız vardır.';
        }
        $out[] = '';
        $out[] = '## ' . (array_filter($acts, static fn ($a) => (int) $a['automated_decision'] === 1) ? '6' : '5') . '. KVKK m.11 kapsamındaki haklarınız';
        $out[] = 'Veri sorumlusuna başvurarak:';
        foreach (Kvkk::RIGHTS as $k => $label) {
            $out[] = '- ' . $label . ',';
        }
        $out[] = 'haklarına sahipsiniz.';
        $out[] = '';
        $out[] = '## Başvuru';
        $apply = trim(setting('apply_note'));
        $out[] = $apply !== '' ? $apply : self::defaultApply();
        if ($v['outro']) {
            $out[] = '';
            $out[] = $v['outro'];
        }
        return implode("\n", $out) . "\n";
    }

    public static function defaultApply(): string
    {
        $parts = [];
        if (($addr = trim(setting('org_address'))) !== '') {
            $parts[] = "$addr adresine yazılı olarak";
        }
        if (($kep = trim(setting('org_kep'))) !== '') {
            $parts[] = "$kep kayıtlı elektronik posta (KEP) adresine";
        }
        if (($mail = trim(setting('org_email'))) !== '') {
            $parts[] = "tarafımıza daha önce bildirdiğiniz ve sistemimizde kayıtlı e-posta adresinizden $mail adresine";
        }
        return 'Haklarınıza ilişkin taleplerinizi, Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ\'e uygun olarak '
            . ($parts ? self::joinTr($parts) . ' ' : '') . 'iletebilirsiniz. Başvurunuz, niteliğine göre en kısa sürede ve en geç otuz gün içinde '
            . 'ücretsiz olarak sonuçlandırılır; işlemin ayrıca bir maliyet gerektirmesi hâlinde Kişisel Verileri Koruma Kurulunca belirlenen tarifedeki ücret alınabilir.';
    }

    private static function consentText(array $n, array $v, array $acts): string
    {
        $org = self::org();
        $out = ['# ' . $n['title'], ''];
        $out[] = $v['intro'] ?? "$org tarafından, aşağıda belirtilen işleme faaliyetleri için 6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında "
            . 'açık rızanız talep edilmektedir. Her faaliyet için ayrı ayrı karar verebilirsiniz. Açık rıza vermemeniz, bu faaliyetler dışındaki '
            . 'ürün ve hizmetlerden yararlanmanızı etkilemez. Verdiğiniz rızayı dilediğiniz zaman geri alabilirsiniz; geri alma, geri almadan önceki işlemeleri etkilemez.';
        $out[] = '';
        $out[] = 'Veri sorumlusu: ' . $org . '. Kişisel verilerinizin işlenmesine ilişkin ayrıntılı bilgi aydınlatma metnimizde yer almaktadır.';
        $i = 0;
        foreach ($acts as $a) {
            $cats = [];
            foreach ($a['data'] as $d) {
                if (in_array($d['legal_basis'], Kvkk::CONSENT_BASES, true)) {
                    $cats[] = $d['name'] . ((int) $d['special'] ? ' (özel nitelikli)' : '');
                }
            }
            $out[] = '';
            $out[] = '## ' . (++$i) . '. ' . $a['name'];
            $out[] = 'Amaç: ' . preg_replace('/\s+/u', ' ', trim($a['purpose']));
            $out[] = '- Rızanıza dayanılarak işlenecek veriler: ' . self::joinTr($cats);
            $abroad = array_filter($a['recipients'], static fn ($r) => $r['country'] !== 'TR');
            if ($a['recipients']) {
                $out[] = '- Aktarılabileceği alıcı grupları: ' . self::joinTr(array_map(static fn ($r) => $r['recipient_group'], $a['recipients']));
            }
            if ($abroad) {
                $out[] = '- Yurt dışına aktarım: ' . self::joinTr(array_map(static fn ($r) => Kvkk::country($r['country']), $abroad));
            }
            $out[] = '[ ] Açık rıza veriyorum    [ ] Açık rıza vermiyorum';
        }
        if ($v['outro']) {
            $out[] = '';
            $out[] = $v['outro'];
        }
        $out[] = '';
        $out[] = 'Ad soyad: ____________________    Tarih: ____________    İmza: ____________';
        return implode("\n", $out) . "\n";
    }

    /** Üretilen düz metni güvenli HTML'e çevirir (başlık, liste, paragraf, onay kutusu satırı). */
    public static function html(string $body): string
    {
        $html = '';
        $inList = false;
        $para = [];
        $flush = static function () use (&$para, &$html): void {
            if ($para) {
                $html .= '<p>' . implode('<br>', array_map('e', $para)) . '</p>';
                $para = [];
            }
        };
        foreach (explode("\n", str_replace("\r", '', $body)) as $line) {
            $isItem = str_starts_with($line, '- ');
            if ($inList && !$isItem) {
                $html .= '</ul>';
                $inList = false;
            }
            if ($line === '') {
                $flush();
            } elseif (preg_match('/^(#{1,3}) (.*)$/u', $line, $m)) {
                $flush();
                $lvl = strlen($m[1]);
                $html .= "<h$lvl>" . e($m[2]) . "</h$lvl>";
            } elseif ($isItem) {
                $flush();
                if (!$inList) {
                    $html .= '<ul>';
                    $inList = true;
                }
                $html .= '<li>' . e(substr($line, 2)) . '</li>';
            } elseif (str_starts_with($line, '[ ] ')) {
                $flush();
                $html .= '<p class="consent-box">' . preg_replace('/\[ \] ([^\[]+)/u', '<span class="cb">☐</span> $1',
                    e($line)) . '</p>';
            } else {
                $para[] = $line;
            }
        }
        $flush();
        if ($inList) {
            $html .= '</ul>';
        }
        return $html;
    }
}
