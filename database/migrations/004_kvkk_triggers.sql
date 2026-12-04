-- delimiter //
-- KVKK iş kuralları. Hata mesajları SQLSTATE 45000 ile döner; uygulama
-- bunları kullanıcıya olduğu gibi gösterir.

-- ------------------------------------------------------------------ Hukuki sebep ↔ veri kategorisi

CREATE TRIGGER trg_ad_bi BEFORE INSERT ON activity_data FOR EACH ROW
BEGIN
    DECLARE sp TINYINT;
    SELECT special INTO sp FROM data_categories WHERE id = NEW.category_id;
    IF sp = 1 AND NEW.legal_basis NOT LIKE '6\_%' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Özel nitelikli kişisel veri yalnızca KVKK m.6/3 hukuki sebeplerine dayanabilir.';
    END IF;
    IF sp = 0 AND NEW.legal_basis LIKE '6\_%' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bu kategori özel nitelikli değil; KVKK m.5 hukuki sebeplerinden birini seçin.';
    END IF;
    IF (SELECT status FROM activities WHERE id = NEW.activity_id) = 'retired' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sona erdirilmiş faaliyet değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_ad_bu BEFORE UPDATE ON activity_data FOR EACH ROW
BEGIN
    DECLARE sp TINYINT;
    SELECT special INTO sp FROM data_categories WHERE id = NEW.category_id;
    IF sp = 1 AND NEW.legal_basis NOT LIKE '6\_%' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Özel nitelikli kişisel veri yalnızca KVKK m.6/3 hukuki sebeplerine dayanabilir.';
    END IF;
    IF sp = 0 AND NEW.legal_basis LIKE '6\_%' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bu kategori özel nitelikli değil; KVKK m.5 hukuki sebeplerinden birini seçin.';
    END IF;
END
//

-- Bir kategorinin özel nitelikli olup olmadığı, kullanılıyorken değiştirilemez.
CREATE TRIGGER trg_cat_bu BEFORE UPDATE ON data_categories FOR EACH ROW
BEGIN
    IF NEW.special <> OLD.special AND EXISTS (SELECT 1 FROM activity_data WHERE category_id = OLD.id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Envanterde kullanılan bir kategorinin özel nitelik durumu değiştirilemez.';
    END IF;
END
//

-- ------------------------------------------------------------------ Faaliyetler

CREATE TRIGGER trg_act_bu BEFORE UPDATE ON activities FOR EACH ROW
BEGIN
    IF OLD.status = 'retired' AND NEW.status = 'retired' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sona erdirilmiş faaliyet değiştirilemez; önce yeniden yürürlüğe alın.';
    END IF;
    IF NEW.code <> OLD.code THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Faaliyet kodu değiştirilemez.';
    END IF;
    -- Yürürlüğe alma: envanter satırı eksiksiz olmalı.
    IF NEW.status = 'active' AND OLD.status <> 'active' THEN
        IF TRIM(COALESCE(NEW.purpose, '')) = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yürürlüğe almak için işleme amacı yazılmalı.';
        END IF;
        IF NOT EXISTS (SELECT 1 FROM activity_data WHERE activity_id = OLD.id) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yürürlüğe almak için en az bir veri kategorisi ve hukuki sebebi girilmeli.';
        END IF;
        IF NOT EXISTS (SELECT 1 FROM activity_subjects WHERE activity_id = OLD.id) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yürürlüğe almak için en az bir ilgili kişi grubu seçilmeli.';
        END IF;
        IF NEW.retention_months IS NULL OR NEW.disposal_method IS NULL OR TRIM(COALESCE(NEW.retention_basis, '')) = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yürürlüğe almak için azami saklama süresi, dayanağı ve imha yöntemi girilmeli.';
        END IF;
        IF NEW.channels = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yürürlüğe almak için verinin toplanma yöntemi (kanal) seçilmeli.';
        END IF;
    END IF;
END
//

CREATE TRIGGER trg_act_bd BEFORE DELETE ON activities FOR EACH ROW
BEGIN
    IF OLD.status <> 'draft' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yalnızca taslak faaliyet silinebilir; yürürlükteki faaliyeti sona erdirin.';
    END IF;
    IF EXISTS (SELECT 1 FROM notice_activities WHERE activity_id = OLD.id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bir aydınlatma ya da rıza metnine bağlı faaliyet silinemez.';
    END IF;
END
//

-- ------------------------------------------------------------------ Aydınlatma / açık rıza metin sürümleri

CREATE TRIGGER trg_nv_bi BEFORE INSERT ON notice_versions FOR EACH ROW
BEGIN
    IF NEW.status <> 'draft' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yeni metin sürümü yalnızca taslak olarak açılabilir.';
    END IF;
END
//

CREATE TRIGGER trg_nv_bu BEFORE UPDATE ON notice_versions FOR EACH ROW
BEGIN
    IF NEW.notice_id <> OLD.notice_id OR NEW.version_no <> OLD.version_no THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sürümün metni ya da numarası değiştirilemez.';
    END IF;

    IF OLD.status = 'superseded' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yerini yeni sürüme bırakmış metin değiştirilemez.';
    END IF;

    -- Onaylı sürümde değişebilecek tek şey: yerini yenisine bırakması.
    IF OLD.status = 'approved' THEN
        IF NEW.status <> 'superseded'
           OR NOT (NEW.body <=> OLD.body) OR NOT (NEW.body_sha256 <=> OLD.body_sha256)
           OR NOT (NEW.intro <=> OLD.intro) OR NOT (NEW.outro <=> OLD.outro)
           OR NOT (NEW.approved_by <=> OLD.approved_by) OR NOT (NEW.approved_at <=> OLD.approved_at)
           OR NOT (NEW.submitted_by <=> OLD.submitted_by) OR NOT (NEW.submitted_at <=> OLD.submitted_at) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı metin değiştirilemez; yeni sürüm açın.';
        END IF;
    END IF;

    IF OLD.status = 'draft' AND NEW.status NOT IN ('draft','in_review') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Taslak metin önce onaya sunulmalı.';
    END IF;

    -- Onaya sunma: metin dondurulur ve özeti veritabanında hesaplanır.
    IF OLD.status = 'draft' AND NEW.status = 'in_review' THEN
        IF NEW.body IS NULL OR TRIM(NEW.body) = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Boş metin onaya sunulamaz.';
        END IF;
        SET NEW.body_sha256 = SHA2(NEW.body, 256);
    END IF;

    IF OLD.status = 'in_review' THEN
        IF NOT (NEW.body <=> OLD.body) OR NOT (NEW.intro <=> OLD.intro) OR NOT (NEW.outro <=> OLD.outro) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İncelemedeki metin değiştirilemez; önce geri çevirin.';
        END IF;
        IF NEW.status = 'approved' THEN
            IF NEW.approved_by IS NULL OR NEW.approved_by = OLD.submitted_by THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Görevler ayrılığı: metni onaya sunan kişi aynı metni onaylayamaz.';
            END IF;
            IF NEW.body_sha256 <> SHA2(NEW.body, 256) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Metin özeti tutmuyor; onay reddedildi.';
            END IF;
        ELSEIF NEW.status = 'draft' THEN
            SET NEW.body_sha256 = NULL, NEW.submitted_by = NULL, NEW.submitted_at = NULL;
        ELSEIF NEW.status <> 'in_review' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İncelemedeki metin yalnızca onaylanabilir ya da geri çevrilebilir.';
        END IF;
    END IF;
END
//

CREATE TRIGGER trg_nv_bd BEFORE DELETE ON notice_versions FOR EACH ROW
BEGIN
    IF OLD.status <> 'draft' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yalnızca taslak metin sürümü silinebilir.';
    END IF;
END
//

CREATE TRIGGER trg_ntc_bd BEFORE DELETE ON notices FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Metinler silinemez; yayından kaldırın.';
END
//

-- ------------------------------------------------------------------ Başvurular

CREATE TRIGGER trg_req_bu BEFORE UPDATE ON requests FOR EACH ROW
BEGIN
    IF OLD.status = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış başvuru değiştirilemez.';
    END IF;
    IF NOT (NEW.received_at <=> OLD.received_at) OR NEW.code <> OLD.code THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Başvurunun kodu ve alınma zamanı değiştirilemez (30 günlük süre buna göre işler).';
    END IF;
    IF OLD.status = 'responded' AND NEW.status IN ('received','in_progress') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yanıtlanmış başvuru yeniden açılamaz; yeni başvuru kaydedin.';
    END IF;
    IF OLD.status = 'responded' AND (NOT (NEW.response <=> OLD.response) OR NOT (NEW.outcome <=> OLD.outcome)
        OR NOT (NEW.responded_at <=> OLD.responded_at) OR NOT (NEW.rejection_reason <=> OLD.rejection_reason)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gönderilmiş yanıt değiştirilemez.';
    END IF;
    IF NEW.status = 'closed' AND OLD.status <> 'responded' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Başvuru yanıtlanmadan kapatılamaz.';
    END IF;
    IF NEW.status = 'responded' AND OLD.status <> 'responded' AND NEW.identity_verified = 0 AND NEW.outcome <> 'rejected' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kimliği doğrulanmamış başvurucuya veri içeren yanıt verilemez; kimliği doğrulayın ya da talebi reddedin.';
    END IF;
END
//

CREATE TRIGGER trg_req_bd BEFORE DELETE ON requests FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Başvuru kayıtları silinemez.';
END
//

CREATE TRIGGER trg_re_bu BEFORE UPDATE ON request_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Başvuru zaman çizelgesi değiştirilemez.';
END
//

CREATE TRIGGER trg_re_bd BEFORE DELETE ON request_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Başvuru zaman çizelgesi silinemez.';
END
//

-- ------------------------------------------------------------------ İmha

CREATE TRIGGER trg_dr_bu BEFORE UPDATE ON disposal_runs FOR EACH ROW
BEGIN
    IF OLD.status IN ('completed','cancelled') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlanmış ya da iptal edilmiş imha kaydı değiştirilemez.';
    END IF;
    IF NEW.status = 'completed' AND NOT EXISTS (SELECT 1 FROM disposal_items WHERE run_id = OLD.id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İmha edilen veri satırı girilmeden işlem tamamlanamaz.';
    END IF;
    IF NEW.status = 'completed' AND NEW.performed_at > NOW() + INTERVAL 5 MINUTE THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İmha zamanı gelecekte olamaz.';
    END IF;
END
//

CREATE TRIGGER trg_dr_bd BEFORE DELETE ON disposal_runs FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'İmha kayıtları silinemez (Yönetmelik m.7/3: en az üç yıl saklanır).';
END
//

CREATE TRIGGER trg_di_bi BEFORE INSERT ON disposal_items FOR EACH ROW
BEGIN
    IF (SELECT status FROM disposal_runs WHERE id = NEW.run_id) <> 'planned' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlanmış ya da iptal edilmiş imha işlemine satır eklenemez.';
    END IF;
END
//

CREATE TRIGGER trg_di_bu BEFORE UPDATE ON disposal_items FOR EACH ROW
BEGIN
    IF (SELECT status FROM disposal_runs WHERE id = OLD.run_id) <> 'planned' OR NEW.run_id <> OLD.run_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlanmış imha işleminin satırları değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_di_bd BEFORE DELETE ON disposal_items FOR EACH ROW
BEGIN
    IF (SELECT status FROM disposal_runs WHERE id = OLD.run_id) <> 'planned' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlanmış imha işleminin satırları silinemez.';
    END IF;
END
//
