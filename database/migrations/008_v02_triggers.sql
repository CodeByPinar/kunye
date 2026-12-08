-- delimiter //
-- Künye 0.2 iş kuralları: veri ihlalleri ve tedbir değerlendirmeleri.

-- ------------------------------------------------------------------ Veri ihlalleri

CREATE TRIGGER trg_br_bi BEFORE INSERT ON breaches FOR EACH ROW
BEGIN
    IF NEW.status <> 'open' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İhlal kaydı açık olarak başlar.';
    END IF;
    IF NEW.detected_at > NOW() + INTERVAL 5 MINUTE THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İhlalin öğrenildiği zaman ileride olamaz.';
    END IF;
END
//

CREATE TRIGGER trg_br_bu BEFORE UPDATE ON breaches FOR EACH ROW
BEGIN
    IF OLD.status = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlal kaydı değiştirilemez.';
    END IF;
    IF NEW.code <> OLD.code OR NOT (NEW.detected_at <=> OLD.detected_at) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İhlalin kodu ve öğrenildiği zaman değiştirilemez (72 saat buna göre işler).';
    END IF;
    IF OLD.board_notified_at IS NOT NULL AND NOT (NEW.board_notified_at <=> OLD.board_notified_at) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kurul''a yapılan bildirimin zamanı değiştirilemez; ek bilgileri zaman çizelgesine yazın.';
    END IF;
    IF NEW.board_notified_at IS NOT NULL AND NEW.board_notified_at > NOW() + INTERVAL 5 MINUTE THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bildirim zamanı ileride olamaz.';
    END IF;
    IF NEW.board_notified_at IS NOT NULL AND NEW.board_notified_at > NEW.detected_at + INTERVAL 72 HOUR
       AND (NEW.late_reason IS NULL OR TRIM(NEW.late_reason) = '') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bildirim 72 saati aştı; gecikmenin gerekçesini yazın (Kurul''un 2019/10 sayılı kararı).';
    END IF;
    IF OLD.subjects_notified_at IS NOT NULL AND NOT (NEW.subjects_notified_at <=> OLD.subjects_notified_at) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İlgili kişilere yapılan bildirimin zamanı değiştirilemez.';
    END IF;
    IF NEW.status = 'closed' AND OLD.status = 'open' THEN
        IF NEW.board_notified_at IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kurul''a bildirilmemiş ihlal kapatılamaz.';
        END IF;
        IF NEW.subjects_notified_at IS NULL AND (NEW.subjects_skip_reason IS NULL OR TRIM(NEW.subjects_skip_reason) = '') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İlgili kişilere bildirim yapılmadıysa nedenini yazın.';
        END IF;
        IF NEW.ended_at IS NULL OR NEW.root_cause IS NULL OR TRIM(NEW.root_cause) = '' OR NEW.lessons IS NULL OR TRIM(NEW.lessons) = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatmak için ihlalin bittiği zamanı, kök nedeni ve alınan önlemleri yazın.';
        END IF;
        IF NEW.closed_at IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapanış zamanı belli olmalı.';
        END IF;
    END IF;
    IF NEW.status = 'open' AND OLD.status = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlal yeniden açılamaz.';
    END IF;
END
//

CREATE TRIGGER trg_br_bd BEFORE DELETE ON breaches FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İhlal kayıtları silinemez (Kurul incelemesine hazır tutulmalı).';
END
//

CREATE TRIGGER trg_be_bi BEFORE INSERT ON breach_events FOR EACH ROW
BEGIN
    IF (SELECT status FROM breaches WHERE id = NEW.breach_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlale not eklenemez.';
    END IF;
    IF NEW.at > NOW() + INTERVAL 5 MINUTE THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Notun zamanı ileride olamaz.';
    END IF;
END
//

CREATE TRIGGER trg_be_bu BEFORE UPDATE ON breach_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İhlal zaman çizelgesi değiştirilemez.';
END
//

CREATE TRIGGER trg_be_bd BEFORE DELETE ON breach_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İhlal zaman çizelgesi silinemez.';
END
//

CREATE TRIGGER trg_bc_bi BEFORE INSERT ON breach_categories FOR EACH ROW
BEGIN
    IF (SELECT status FROM breaches WHERE id = NEW.breach_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlal kaydı değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_bc_bd BEFORE DELETE ON breach_categories FOR EACH ROW
BEGIN
    IF (SELECT status FROM breaches WHERE id = OLD.breach_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlal kaydı değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_bs_bi BEFORE INSERT ON breach_subjects FOR EACH ROW
BEGIN
    IF (SELECT status FROM breaches WHERE id = NEW.breach_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlal kaydı değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_bs_bd BEFORE DELETE ON breach_subjects FOR EACH ROW
BEGIN
    IF (SELECT status FROM breaches WHERE id = OLD.breach_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlal kaydı değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_bx_bi BEFORE INSERT ON breach_activities FOR EACH ROW
BEGIN
    IF (SELECT status FROM breaches WHERE id = NEW.breach_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlal kaydı değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_bx_bd BEFORE DELETE ON breach_activities FOR EACH ROW
BEGIN
    IF (SELECT status FROM breaches WHERE id = OLD.breach_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış ihlal kaydı değiştirilemez.';
    END IF;
END
//

-- ------------------------------------------------------------------ Tedbir değerlendirmeleri

CREATE TRIGGER trg_mr_bi BEFORE INSERT ON measure_reviews FOR EACH ROW
BEGIN
    IF NEW.checked_on > CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Değerlendirme tarihi ileride olamaz.';
    END IF;
    IF NEW.state IN ('implemented','partial') AND (NEW.evidence IS NULL OR TRIM(NEW.evidence) = '') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Uygulanan tedbir için kanıtı yazın (belge, ayar, kayıt).';
    END IF;
END
//

CREATE TRIGGER trg_mr_bu BEFORE UPDATE ON measure_reviews FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tedbir değerlendirme geçmişi değiştirilemez.';
END
//

CREATE TRIGGER trg_mr_bd BEFORE DELETE ON measure_reviews FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tedbir değerlendirme geçmişi silinemez.';
END
//
