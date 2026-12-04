<?php
declare(strict_types=1);

namespace Kunye;

/** Başvuru listeleri: veri kategorileri, ilgili kişi grupları, tedbirler, birimler. */
final class Reference
{
    /** Tablo → [başlık, ek alanlar]. */
    public const LISTS = [
        'categories'  => ['table' => 'data_categories', 'title' => 'Veri kategorileri'],
        'subjects'    => ['table' => 'subject_groups',  'title' => 'İlgili kişi grupları'],
        'measures'    => ['table' => 'measures',        'title' => 'İdari ve teknik tedbirler'],
        'departments' => ['table' => 'departments',     'title' => 'Birimler'],
    ];

    public static function categories(bool $activeOnly = true): array
    {
        return Db::all('SELECT * FROM data_categories' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY special, sort_key, name');
    }

    public static function subjects(bool $activeOnly = true): array
    {
        return Db::all('SELECT * FROM subject_groups' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_key, name');
    }

    public static function measures(bool $activeOnly = true): array
    {
        return Db::all('SELECT * FROM measures' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY special, kind DESC, sort_key, name');
    }

    public static function departments(bool $activeOnly = true): array
    {
        return Db::all('SELECT * FROM departments' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY name');
    }

    /** Bir listedeki kayıtları kullanım sayısıyla döner. */
    public static function withUsage(string $list): array
    {
        return match ($list) {
            'categories'  => Db::all('SELECT c.*, (SELECT COUNT(*) FROM activity_data d WHERE d.category_id = c.id) AS used
                                        FROM data_categories c ORDER BY c.special, c.sort_key, c.name'),
            'subjects'    => Db::all('SELECT g.*, (SELECT COUNT(*) FROM activity_subjects s WHERE s.subject_group_id = g.id) AS used
                                        FROM subject_groups g ORDER BY g.sort_key, g.name'),
            'measures'    => Db::all('SELECT m.*, (SELECT COUNT(*) FROM activity_measures a WHERE a.measure_id = m.id) AS used
                                        FROM measures m ORDER BY m.special, m.kind DESC, m.sort_key, m.name'),
            'departments' => Db::all('SELECT d.*, (SELECT COUNT(*) FROM activities a WHERE a.department_id = d.id) AS used
                                        FROM departments d ORDER BY d.name'),
            default       => throw new HttpError(404),
        };
    }

    public static function add(string $list, array $in): void
    {
        $name = str_or_null($in['name'] ?? '', 250) ?? throw new \DomainException('Ad boş olamaz.');
        $id = match ($list) {
            'categories'  => Db::insert('INSERT INTO data_categories (name, special, examples, sort_key) VALUES (?, ?, ?, 500)',
                                [mb_substr($name, 0, 120), !empty($in['special']) ? 1 : 0, str_or_null($in['examples'] ?? '', 500)]),
            'subjects'    => Db::insert('INSERT INTO subject_groups (name, sort_key) VALUES (?, 500)', [mb_substr($name, 0, 120)]),
            'measures'    => Db::insert('INSERT INTO measures (kind, name, special, sort_key) VALUES (?, ?, ?, 500)',
                                [($in['kind'] ?? '') === 'technical' ? 'technical' : 'administrative', $name, !empty($in['special']) ? 1 : 0]),
            'departments' => Db::insert('INSERT INTO departments (name) VALUES (?)', [mb_substr($name, 0, 120)]),
            default       => throw new HttpError(404),
        };
        Audit::log('reference.add', $list, (string) $id, ['name' => $name]);
    }

    public static function toggle(string $list, int $id): void
    {
        $table = self::LISTS[$list]['table'] ?? throw new HttpError(404);
        if (Db::exec("UPDATE $table SET is_active = 1 - is_active WHERE id = ?", [$id]) === 0) {
            throw new HttpError(404);
        }
        Audit::log('reference.toggle', $list, (string) $id);
    }
}
