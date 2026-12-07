<?php
declare(strict_types=1);

namespace Kunye;

/** Kayıt ortamları ve alıcılar (veri işleyenler, bağımsız alıcılar, kamu kurumları). */
final class Registers
{
    // ------------------------------------------------------------------ Kayıt ortamları

    public static function systems(bool $activeOnly = false): array
    {
        return Db::all(
            'SELECT s.*, u.name AS owner_name,
                    (SELECT COUNT(*) FROM activity_systems x JOIN activities a ON a.id = x.activity_id
                      WHERE x.system_id = s.id AND a.status = \'active\') AS activity_n
               FROM systems s LEFT JOIN users u ON u.id = s.owner_user_id'
            . ($activeOnly ? ' WHERE s.is_active = 1' : '') . ' ORDER BY s.is_active DESC, s.name'
        );
    }

    public static function system(string $code): ?array
    {
        return Db::one('SELECT s.*, u.name AS owner_name FROM systems s LEFT JOIN users u ON u.id = s.owner_user_id WHERE s.code = ?', [$code]);
    }

    public static function saveSystem(array $in, ?array $existing = null): string
    {
        $name = str_or_null($in['name'] ?? '', 160) ?? throw new \DomainException('Ortam adı boş olamaz.');
        $medium = $in['medium'] ?? '';
        if (!isset(Kvkk::MEDIA[$medium])) {
            throw new \DomainException('Ortam türünü seçin.');
        }
        $asset = str_or_null(mb_strtoupper((string) ($in['asset_code'] ?? '')), 20);
        if ($asset !== null && !preg_match('/^VRL-\d{4}-\d{4,}$/', $asset)) {
            throw new \DomainException('Beyan varlık kodu VRL-2026-0001 biçiminde olmalı.');
        }
        $vals = [$name, $medium, str_or_null($in['location'] ?? '', 200), id_or_null($in['owner_user_id'] ?? null), $asset,
            str_or_null($in['description'] ?? ''), empty($in['is_active']) && $existing ? 0 : 1];
        if ($existing) {
            Db::exec('UPDATE systems SET name = ?, medium = ?, location = ?, owner_user_id = ?, asset_code = ?, description = ?, is_active = ? WHERE id = ?',
                [...$vals, $existing['id']]);
            Audit::log('system.update', 'system', $existing['code'], ['name' => $name]);
            return $existing['code'];
        }
        $code = Seq::next('ORT');
        Db::insert('INSERT INTO systems (code, name, medium, location, owner_user_id, asset_code, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$code, ...$vals]);
        Audit::log('system.create', 'system', $code, ['name' => $name]);
        return $code;
    }

    // ------------------------------------------------------------------ Alıcılar

    public static function recipients(bool $activeOnly = false): array
    {
        return Db::all(
            "SELECT r.*,
                    (SELECT COUNT(*) FROM activity_recipients x JOIN activities a ON a.id = x.activity_id
                      WHERE x.recipient_id = r.id AND a.status = 'active') AS activity_n
               FROM recipients r" . ($activeOnly ? ' WHERE r.is_active = 1' : '') . ' ORDER BY r.is_active DESC, r.name'
        );
    }

    public static function recipient(string $code): ?array
    {
        return Db::one('SELECT * FROM recipients WHERE code = ?', [$code]);
    }

    public static function saveRecipient(array $in, ?array $existing = null): string
    {
        $name = str_or_null($in['name'] ?? '', 200) ?? throw new \DomainException('Alıcı adı boş olamaz.');
        $role = $in['role'] ?? '';
        if (!isset(Kvkk::RECIPIENT_ROLES[$role])) {
            throw new \DomainException('Alıcının rolünü seçin.');
        }
        $group = str_or_null($in['recipient_group'] ?? '', 120) ?? throw new \DomainException('Alıcı grubunu yazın (VERBİS\'te görünen ad).');
        $country = mb_strtoupper(trim((string) ($in['country'] ?? 'TR')));
        if (!preg_match('/^[A-Z]{2}$/', $country)) {
            throw new \DomainException('Ülke iki harfli ISO kodu olmalı (TR, DE, US…).');
        }
        $mech = $country === 'TR' ? null : ($in['transfer_mechanism'] ?? '');
        if ($country !== 'TR' && !isset(Kvkk::MECHANISMS[$mech])) {
            throw new \DomainException('Yurt dışındaki alıcıya aktarımın KVKK m.9 dayanağını seçin.');
        }
        $sccSigned = $mech === 'scc' ? date_or_null($in['scc_signed_at'] ?? '', 'Sözleşme imza tarihi') : null;
        $sccNotified = $mech === 'scc' ? date_or_null($in['scc_notified_at'] ?? '', 'Kuruma bildirim tarihi') : null;
        if ($sccNotified !== null && $sccSigned === null) {
            throw new \DomainException('Bildirim tarihi için önce sözleşmenin imza tarihini girin.');
        }
        $supplier = str_or_null(mb_strtoupper((string) ($in['supplier_code'] ?? '')), 20);
        if ($supplier !== null && !preg_match('/^TED-\d{4}-\d{4,}$/', $supplier)) {
            throw new \DomainException('Beyan tedarikçi kodu TED-2026-0001 biçiminde olmalı.');
        }
        $vals = [$name, $role, $group, $country, $mech, $sccSigned, $sccNotified,
            date_or_null($in['dpa_signed_at'] ?? '', 'Veri işleme sözleşmesi tarihi'), str_or_null($in['contact'] ?? '', 200),
            $supplier, str_or_null($in['notes'] ?? ''), empty($in['is_active']) && $existing ? 0 : 1];
        if ($existing) {
            Db::exec('UPDATE recipients SET name = ?, role = ?, recipient_group = ?, country = ?, transfer_mechanism = ?, scc_signed_at = ?,
                             scc_notified_at = ?, dpa_signed_at = ?, contact = ?, supplier_code = ?, notes = ?, is_active = ? WHERE id = ?',
                [...$vals, $existing['id']]);
            // Alıcı bilgisi aydınlatma metinlerini etkiler.
            Db::exec('UPDATE activities a JOIN activity_recipients x ON x.activity_id = a.id SET a.content_changed_at = NOW()
                       WHERE x.recipient_id = ? AND a.status <> \'retired\' AND (? <> ? OR ? <> ? OR ? <> ?)',
                [$existing['id'], $existing['recipient_group'], $group, $existing['country'], $country, $existing['name'], $name]);
            Audit::log('recipient.update', 'recipient', $existing['code'], ['name' => $name, 'country' => $country, 'mechanism' => $mech]);
            return $existing['code'];
        }
        $code = Seq::next('ALC');
        Db::insert('INSERT INTO recipients (code, name, role, recipient_group, country, transfer_mechanism, scc_signed_at, scc_notified_at,
                           dpa_signed_at, contact, supplier_code, notes, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$code, ...$vals]);
        Audit::log('recipient.create', 'recipient', $code, ['name' => $name, 'country' => $country, 'mechanism' => $mech]);
        return $code;
    }

    /**
     * Standart sözleşmenin Kurum'a bildirim son günü (imzadan itibaren 5 iş günü, resmî tatiller tatil takviminden düşülür).
     */
    public static function sccDeadline(array $r): ?string
    {
        return $r['transfer_mechanism'] === 'scc' && $r['scc_signed_at'] ? Kvkk::addBusinessDays($r['scc_signed_at'], 5) : null;
    }

    /** Alıcının eksikleri: [ton, mesaj] listesi. */
    public static function recipientIssues(array $r): array
    {
        $out = [];
        if ($r['role'] === 'processor' && !$r['dpa_signed_at']) {
            $out[] = ['high', 'Veri işleyenle veri güvenliği hükümlerini içeren sözleşme kaydı yok (m.12).'];
        }
        if ($r['transfer_mechanism'] === 'scc') {
            $dl = self::sccDeadline($r);
            if (!$r['scc_signed_at']) {
                $out[] = ['crit', 'Standart sözleşme dayanağı seçilmiş ama sözleşmenin imza tarihi girilmemiş.'];
            } elseif (!$r['scc_notified_at'] && $dl < date('Y-m-d')) {
                $out[] = ['crit', 'Standart sözleşme imzadan itibaren 5 iş günü içinde Kuruma bildirilmemiş (son gün ' . fmt_date($dl) . ').'];
            } elseif (!$r['scc_notified_at']) {
                $out[] = ['high', 'Standart sözleşme Kuruma bildirilmeli: son gün ' . fmt_date($dl) . '.'];
            } elseif ($r['scc_notified_at'] > $dl) {
                $out[] = ['med', 'Standart sözleşme Kuruma süresinden sonra bildirilmiş (' . fmt_date($r['scc_notified_at']) . ').'];
            }
            if ($dl && (!$r['scc_notified_at'] || $r['scc_notified_at'] > $dl) && ($gap = Kvkk::uncoveredYears($r['scc_signed_at'], $dl))) {
                $out[] = ['med', 'Tatil takvimi ' . implode(', ', $gap) . ' yılını kapsamıyor; bildirim son günü yalnızca hafta sonları düşülerek hesaplandı.'];
            }
        }
        if ($r['transfer_mechanism'] === 'incidental') {
            $out[] = ['med', 'Arızi aktarım yalnızca arızi (düzenli olmayan) aktarımlarda kullanılabilir; sürekli aktarımda uygun güvence gerekir.'];
        }
        return $out;
    }
}
