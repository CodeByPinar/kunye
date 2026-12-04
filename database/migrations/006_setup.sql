-- İlk kurulum sihirbazı. Adresi girilmiş (kullanımdaki) kurulumlar sihirbaza yönlendirilmez.
INSERT IGNORE INTO settings (k, v)
SELECT 'setup_done', IF(EXISTS (SELECT 1 FROM settings WHERE k = 'org_address' AND v <> ''), '1', '0');
