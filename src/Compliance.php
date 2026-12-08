<?php
declare(strict_types=1);

namespace Kunye;

/**
 * KVKK uyum skoru (0–100) ve eksik listesi. Altı bileşenin ağırlıklı ortalaması;
 * süresi geçmiş başvurular, bildirilmemiş standart sözleşmeler ve 72 saatte
 * Kurul'a bildirilmeyen ihlaller ayrıca puan düşürür.
 */
final class Compliance
{
    public const WEIGHTS = [
        'inventory' => ['label' => 'İşleme envanteri', 'w' => 30],
        'notices'   => ['label' => 'Aydınlatma ve açık rıza', 'w' => 20],
        'transfers' => ['label' => 'Aktarımlar ve veri işleyenler', 'w' => 10],
        'requests'  => ['label' => 'İlgili kişi başvuruları', 'w' => 15],
        'disposal'  => ['label' => 'Periyodik imha', 'w' => 10],
        'measures'  => ['label' => 'Güvenlik tedbirleri', 'w' => 15],
    ];

    public static function compute(): array
    {
        $issues = [];
        $add = static function (string $sev, string $msg, string $href) use (&$issues): void {
            $issues[] = ['sev' => $sev, 'msg' => $msg, 'href' => $href];
        };

        // ---------------------------------------------------- Envanter ve aydınlatma (faaliyet bazında)
        $acts = Db::all("SELECT code FROM activities WHERE status = 'active' ORDER BY code");
        $invOk = $invTotal = 0;
        $ntcOk = $ntcTotal = 0;
        foreach ($acts as $row) {
            $a = Activities::get($row['code']);
            $list = Activities::issues($a);
            // Envanter: 7 tamlık ölçütü; aydınlatma ölçütleri ayrı sayılır.
            $invTotal += 7;
            $invFail = 0;
            $ntcFail = 0;
            $needConsent = (bool) array_filter($a['data'], static fn ($d) => in_array($d['legal_basis'], Kvkk::CONSENT_BASES, true));
            $ntcTotal += $needConsent ? 2 : 1;
            foreach ($list as [$sev, $msg]) {
                $isNotice = str_contains($msg, 'aydınlatma metni') || str_contains($msg, 'açık rıza metninde');
                $isTransfer = str_contains($msg, ': ') && (str_contains($msg, 'sözleşme') || str_contains($msg, 'aktarım'));
                if ($isTransfer) {
                    continue; // alıcı bazında aşağıda sayılır
                }
                $isNotice ? $ntcFail++ : $invFail++;
                $add($sev, "{$a['code']} {$a['name']}: $msg", "/activities/{$a['code']}");
            }
            $invOk += max(0, 7 - $invFail);
            $ntcOk += max(0, ($needConsent ? 2 : 1) - $ntcFail);
        }
        $drafts = (int) Db::value("SELECT COUNT(*) FROM activities WHERE status = 'draft'");
        if ($drafts) {
            $add('low', "$drafts faaliyet taslakta; envantere ve aydınlatma metinlerine girmiyor.", '/activities?status=draft');
        }
        if (!$acts) {
            $add('crit', 'Yürürlükte hiçbir işleme faaliyeti yok: kişisel veri işleme envanteri boş.', '/activities');
        }
        foreach (Db::all("SELECT n.code, n.title, n.kind FROM notices n
                            JOIN notice_versions v ON v.notice_id = n.id AND v.status = 'in_review' WHERE n.retired_at IS NULL") as $n) {
            $add('low', "{$n['code']} {$n['title']} onay bekliyor.", "/notices/{$n['code']}");
        }

        // ---------------------------------------------------- Aktarımlar
        $rcps = Db::all("SELECT DISTINCT r.* FROM recipients r JOIN activity_recipients x ON x.recipient_id = r.id
                           JOIN activities a ON a.id = x.activity_id AND a.status = 'active' ORDER BY r.name");
        $trOk = 0;
        $sccLate = 0;
        foreach ($rcps as $r) {
            $ri = Registers::recipientIssues($r);
            $bad = array_filter($ri, static fn ($i) => in_array($i[0], ['crit', 'high'], true));
            if (!$bad) {
                $trOk++;
            }
            foreach ($ri as [$sev, $msg]) {
                if (str_contains($msg, 'bildirilmemiş')) {
                    $sccLate++;
                }
                $add($sev, "{$r['code']} {$r['name']}: $msg", "/recipients/{$r['code']}");
            }
        }

        // ---------------------------------------------------- Başvurular
        $rs = Requests::stats();
        foreach (Db::all("SELECT code, applicant_name, due_date FROM requests WHERE status IN ('received','in_progress') ORDER BY due_date") as $r) {
            $d = days_until($r['due_date']);
            if ($d < 0) {
                $add('crit', "{$r['code']}: 30 günlük yanıt süresi " . (-$d) . ' gün önce doldu.', "/requests/{$r['code']}");
            } elseif ($d <= (int) setting('request_warn_days', '7')) {
                $add('high', "{$r['code']}: yanıt için $d gün kaldı (son gün " . fmt_date($r['due_date']) . ').', "/requests/{$r['code']}");
            }
        }
        $reqPct = $rs['ontime_pct'] ?? 100;
        if ($rs['open_n']) {
            $reqPct = (int) round($reqPct * ($rs['open_n'] - $rs['overdue_n']) / $rs['open_n']);
        }

        // ---------------------------------------------------- İmha
        $sch = Disposal::schedule();
        if ($sch['last'] === null) {
            $add('high', 'Tamamlanmış periyodik imha kaydı yok. Periyodik imha en fazla ' . $sch['interval'] . ' ayda bir yapılmalı.', '/disposal');
        } elseif ($sch['overdue']) {
            $add('high', 'Periyodik imha gecikti: son imha ' . fmt_date($sch['last']['performed_at']) . ', bir sonraki son gün ' . fmt_date($sch['due']) . '.', '/disposal');
        } elseif ($sch['days'] !== null && $sch['days'] <= 30 && !$sch['planned']) {
            $add('med', 'Periyodik imha ' . $sch['days'] . ' gün içinde yapılmalı ve henüz planlanmadı.', '/disposal');
        }

        // ---------------------------------------------------- Veri ihlalleri
        $breachLate = 0;
        foreach (Db::all("SELECT * FROM breaches WHERE status = 'open' ORDER BY detected_at") as $b) {
            $left = Breaches::hoursLeft($b);
            if ($left !== null) {
                if ($left < 0) {
                    $breachLate++;
                    $add('crit', "{$b['code']} {$b['title']}: 72 saatlik bildirim süresi " . Breaches::fmtHours($left) . " önce doldu; Kurul'a hâlâ bildirilmedi.", "/breaches/{$b['code']}");
                } else {
                    $add('crit', "{$b['code']} {$b['title']}: Kurul'a bildirim için " . Breaches::fmtHours($left) . ' kaldı.', "/breaches/{$b['code']}");
                }
            } elseif ($b['subjects_notified_at'] === null) {
                $add('med', "{$b['code']} {$b['title']}: etkilenen kişilere bildirim kaydedilmedi.", "/breaches/{$b['code']}");
            }
        }

        // ---------------------------------------------------- Güvenlik tedbirleri
        $ms = Measures::summary();
        $unknown = 0;
        $stale = 0;
        foreach ($ms['rows'] as $m) {
            if ($m['state'] === 'missing' && (int) $m['used'] > 0) {
                $add('high', "Tedbir uygulanmıyor ama {$m['used']} faaliyet ona dayanıyor: {$m['name']}.", "/measures/{$m['id']}");
            } elseif ($m['state'] === 'unknown') {
                $unknown++;
            } elseif (Measures::stale($m)) {
                $stale++;
            }
        }
        if ($unknown) {
            $add('med', "$unknown güvenlik tedbiri değerlendirilmedi: uygulanıp uygulanmadığı ve kanıtı yazılmalı.", '/measures');
        }
        if ($stale) {
            $add('low', "$stale güvenlik tedbirinin son değerlendirmesi " . (int) setting('measure_review_months', '12') . ' aydan eski.', '/measures');
        }

        // ---------------------------------------------------- Ayarlar
        if (setting('org_name') === 'Kurum adı' || trim(setting('org_address')) === '') {
            $add('med', 'Veri sorumlusunun unvanı ve adresi ayarlarda eksik; aydınlatma metinleri onaya sunulamaz.', '/settings');
        }

        $parts = [
            'inventory' => $invTotal ? (int) round(100 * $invOk / $invTotal) : 0,
            'notices'   => $ntcTotal ? (int) round(100 * $ntcOk / $ntcTotal) : 0,
            'transfers' => $rcps ? (int) round(100 * $trOk / count($rcps)) : 100,
            'requests'  => max(0, min(100, $reqPct)),
            'disposal'  => $sch['last'] === null ? 0 : ($sch['overdue'] ? 25 : 100),
            'measures'  => $ms['pct'],
        ];
        $score = 0;
        foreach (self::WEIGHTS as $k => $w) {
            $score += $parts[$k] * $w['w'] / 100;
        }
        $penalties = [];
        if ($rs['overdue_n']) {
            $penalties[] = ['label' => "{$rs['overdue_n']} başvuru 30 günlük süreyi aştı", 'points' => min(20, 10 * $rs['overdue_n'])];
        }
        if ($sccLate) {
            $penalties[] = ['label' => "$sccLate standart sözleşme süresinde bildirilmedi", 'points' => min(20, 10 * $sccLate)];
        }
        if ($breachLate) {
            $penalties[] = ['label' => "$breachLate ihlal 72 saat içinde Kurul'a bildirilmedi", 'points' => min(30, 15 * $breachLate)];
        }
        $score = max(0, (int) round($score) - array_sum(array_column($penalties, 'points')));

        $order = ['crit' => 0, 'high' => 1, 'med' => 2, 'low' => 3];
        usort($issues, static fn ($a, $b) => $order[$a['sev']] <=> $order[$b['sev']]);

        return [
            'score'     => $score,
            'grade'     => $score >= 85 ? 'İyi durumda' : ($score >= 60 ? 'Eksikler var' : 'Ciddi eksikler var'),
            'parts'     => $parts,
            'penalties' => $penalties,
            'issues'    => $issues,
            'requests'  => $rs,
            'disposal'  => $sch,
            'breaches'  => Breaches::stats(),
            'measures'  => $ms,
            'counts'    => [
                'active'    => count($acts),
                'drafts'    => $drafts,
                'recipients'=> count($rcps),
                'abroad'    => count(array_filter($rcps, static fn ($r) => $r['country'] !== 'TR')),
                'special'   => (int) Db::value("SELECT COUNT(DISTINCT x.activity_id) FROM activity_data x JOIN data_categories c ON c.id = x.category_id
                                                 JOIN activities a ON a.id = x.activity_id WHERE c.special = 1 AND a.status = 'active'"),
            ],
        ];
    }
}
