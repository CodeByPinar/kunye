-- Resmî tatil takvimi: iş günü hesabı (ör. standart sözleşmenin 5 iş günü içinde bildirimi) için.

-- ------------------------------------------------------------------ Resmî tatiller
-- İş günü hesabı (ör. standart sözleşmenin 5 iş günü içinde bildirimi, Yönetmelik m.14/5)
-- hafta sonuyla birlikte bu tablodaki tam gün tatilleri atlar. Arife (yarım gün) iş günü
-- sayılır: süre bu durumda daha erken biter, yani hesap ihtiyatlı kalır.
CREATE TABLE IF NOT EXISTS holidays (
    day     DATE NOT NULL PRIMARY KEY,
    name    VARCHAR(160) NOT NULL,
    kind    ENUM('public','half_day') NOT NULL,
    source  VARCHAR(300) NOT NULL
) ENGINE=InnoDB;

-- Kapsanan yıllar: bu yıllara taşan süre hesapları tatilleri bilerek yapılır; kapsanmayan
-- yıla taşan hesapta uyarı gösterilir. Yeni yıl eklenirken bu değer de güncellenir.
INSERT IGNORE INTO settings (k, v) VALUES ('holiday_years', '2026,2027');

INSERT IGNORE INTO holidays (day, name, kind, source) VALUES
('2026-01-01', 'Yılbaşı', 'public', '2429 sayılı Kanun m.2'),
('2026-03-19', 'Ramazan Bayramı arifesi (13.00''ten sonra)', 'half_day', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-03-20', 'Ramazan Bayramı 1. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-03-21', 'Ramazan Bayramı 2. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-03-22', 'Ramazan Bayramı 3. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-04-23', 'Ulusal Egemenlik ve Çocuk Bayramı', 'public', '2429 sayılı Kanun m.2'),
('2026-05-01', 'Emek ve Dayanışma Günü', 'public', '2429 sayılı Kanun m.2'),
('2026-05-19', 'Atatürk''ü Anma, Gençlik ve Spor Bayramı', 'public', '2429 sayılı Kanun m.2'),
('2026-05-26', 'Kurban Bayramı arifesi (13.00''ten sonra)', 'half_day', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-05-27', 'Kurban Bayramı 1. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-05-28', 'Kurban Bayramı 2. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-05-29', 'Kurban Bayramı 3. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-05-30', 'Kurban Bayramı 4. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2026 dinî günler takvimi'),
('2026-07-15', 'Demokrasi ve Millî Birlik Günü', 'public', '2429 sayılı Kanun m.2'),
('2026-08-30', 'Zafer Bayramı', 'public', '2429 sayılı Kanun m.2'),
('2026-10-28', 'Cumhuriyet Bayramı arifesi (13.00''ten sonra)', 'half_day', '2429 sayılı Kanun m.2'),
('2026-10-29', 'Cumhuriyet Bayramı', 'public', '2429 sayılı Kanun m.2'),
('2027-01-01', 'Yılbaşı', 'public', '2429 sayılı Kanun m.2'),
('2027-03-08', 'Ramazan Bayramı arifesi (13.00''ten sonra)', 'half_day', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-03-09', 'Ramazan Bayramı 1. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-03-10', 'Ramazan Bayramı 2. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-03-11', 'Ramazan Bayramı 3. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-04-23', 'Ulusal Egemenlik ve Çocuk Bayramı', 'public', '2429 sayılı Kanun m.2'),
('2027-05-01', 'Emek ve Dayanışma Günü', 'public', '2429 sayılı Kanun m.2'),
('2027-05-15', 'Kurban Bayramı arifesi (13.00''ten sonra)', 'half_day', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-05-16', 'Kurban Bayramı 1. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-05-17', 'Kurban Bayramı 2. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-05-18', 'Kurban Bayramı 3. gün', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-05-19', 'Kurban Bayramı 4. gün; Atatürk''ü Anma, Gençlik ve Spor Bayramı', 'public', '2429 sayılı Kanun m.2; Diyanet İşleri Başkanlığı 2027 dinî günler takvimi'),
('2027-07-15', 'Demokrasi ve Millî Birlik Günü', 'public', '2429 sayılı Kanun m.2'),
('2027-08-30', 'Zafer Bayramı', 'public', '2429 sayılı Kanun m.2'),
('2027-10-28', 'Cumhuriyet Bayramı arifesi (13.00''ten sonra)', 'half_day', '2429 sayılı Kanun m.2'),
('2027-10-29', 'Cumhuriyet Bayramı', 'public', '2429 sayılı Kanun m.2');
