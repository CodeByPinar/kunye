-- Künye 0.2: veri ihlalleri, tedbir değerlendirmesi, çevrim içi başvuru, e-posta.

-- ------------------------------------------------------------------ Veri ihlalleri (KVKK m.12/5; Kurul'un 2019/10 sayılı kararı)

-- 72 saat ihlalin öğrenildiği andan (detected_at) sayılır. Kurul'a bildirim
-- geç yapılırsa gecikmenin gerekçesi zorunludur. Kayıtlar silinmez.
CREATE TABLE breaches (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code                    VARCHAR(20)  NOT NULL UNIQUE,
    title                   VARCHAR(200) NOT NULL,
    kind                    ENUM('cyber','unauthorized','lost','misdelivery','disposal','other') NOT NULL,
    detected_at             DATETIME NOT NULL,
    deadline_at             DATETIME AS (detected_at + INTERVAL 72 HOUR) PERSISTENT,
    started_at              DATETIME NULL,
    ended_at                DATETIME NULL,
    description             TEXT NOT NULL,
    how_detected            VARCHAR(500) NULL,
    people_count            INT UNSIGNED NULL,
    record_count            INT UNSIGNED NULL,
    consequences            TEXT NULL,
    measures_taken          TEXT NULL,
    processor_recipient_id  INT UNSIGNED NULL,
    handler_user_id         INT UNSIGNED NULL,
    board_notified_at       DATETIME NULL,
    board_ref               VARCHAR(100) NULL,
    late_reason             TEXT NULL,
    subjects_notified_at    DATETIME NULL,
    subjects_method         VARCHAR(200) NULL,
    subjects_skip_reason    TEXT NULL,
    root_cause              TEXT NULL,
    lessons                 TEXT NULL,
    status                  ENUM('open','closed') NOT NULL DEFAULT 'open',
    closed_at               DATETIME NULL,
    created_by              INT UNSIGNED NOT NULL,
    created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_br_processor FOREIGN KEY (processor_recipient_id) REFERENCES recipients(id),
    CONSTRAINT fk_br_handler   FOREIGN KEY (handler_user_id) REFERENCES users(id),
    CONSTRAINT fk_br_creator   FOREIGN KEY (created_by) REFERENCES users(id),
    CONSTRAINT chk_br_order    CHECK (started_at IS NULL OR ended_at IS NULL OR ended_at >= started_at),
    CONSTRAINT chk_br_board    CHECK (board_notified_at IS NULL OR board_notified_at >= detected_at),
    CONSTRAINT chk_br_subjects CHECK (subjects_notified_at IS NULL OR subjects_method IS NOT NULL),
    KEY idx_br_status (status, detected_at)
) ENGINE=InnoDB;

CREATE TABLE breach_categories (
    breach_id    INT UNSIGNED NOT NULL,
    category_id  SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (breach_id, category_id),
    CONSTRAINT fk_bc_breach   FOREIGN KEY (breach_id)   REFERENCES breaches(id),
    CONSTRAINT fk_bc_category FOREIGN KEY (category_id) REFERENCES data_categories(id)
) ENGINE=InnoDB;

CREATE TABLE breach_subjects (
    breach_id         INT UNSIGNED NOT NULL,
    subject_group_id  SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (breach_id, subject_group_id),
    CONSTRAINT fk_bs_breach FOREIGN KEY (breach_id)        REFERENCES breaches(id),
    CONSTRAINT fk_bs_group  FOREIGN KEY (subject_group_id) REFERENCES subject_groups(id)
) ENGINE=InnoDB;

CREATE TABLE breach_activities (
    breach_id    INT UNSIGNED NOT NULL,
    activity_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (breach_id, activity_id),
    CONSTRAINT fk_ba_breach   FOREIGN KEY (breach_id)   REFERENCES breaches(id),
    CONSTRAINT fk_ba_activity FOREIGN KEY (activity_id) REFERENCES activities(id)
) ENGINE=InnoDB;

-- İhlal zaman çizelgesi (yalnızca eklenebilir).
CREATE TABLE breach_events (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    breach_id   INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NULL,
    kind        VARCHAR(32) NOT NULL,
    note        TEXT NULL,
    at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_be_breach FOREIGN KEY (breach_id) REFERENCES breaches(id),
    CONSTRAINT fk_be_user   FOREIGN KEY (user_id)   REFERENCES users(id),
    KEY idx_be_breach (breach_id, at, id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Teknik ve idari tedbirlerin değerlendirmesi

ALTER TABLE measures
    ADD COLUMN state         ENUM('unknown','implemented','partial','missing','na') NOT NULL DEFAULT 'unknown' AFTER special,
    ADD COLUMN owner_user_id INT UNSIGNED NULL AFTER state,
    ADD COLUMN evidence      TEXT NULL AFTER owner_user_id,
    ADD COLUMN checked_on    DATE NULL AFTER evidence,
    ADD COLUMN checked_by    INT UNSIGNED NULL AFTER checked_on,
    ADD CONSTRAINT fk_ms_owner   FOREIGN KEY (owner_user_id) REFERENCES users(id),
    ADD CONSTRAINT fk_ms_checker FOREIGN KEY (checked_by) REFERENCES users(id),
    ADD CONSTRAINT chk_ms_checked CHECK ((checked_on IS NULL) = (checked_by IS NULL)),
    ADD CONSTRAINT chk_ms_state CHECK (state = 'unknown' OR checked_on IS NOT NULL);

-- Her değerlendirme ayrı satır (yalnızca eklenebilir): denetçi geçmişi görür.
CREATE TABLE measure_reviews (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    measure_id  SMALLINT UNSIGNED NOT NULL,
    state       ENUM('implemented','partial','missing','na') NOT NULL,
    evidence    TEXT NULL,
    checked_on  DATE NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mr_measure FOREIGN KEY (measure_id) REFERENCES measures(id),
    CONSTRAINT fk_mr_user    FOREIGN KEY (user_id)    REFERENCES users(id),
    KEY idx_mr_measure (measure_id, id)
) ENGINE=InnoDB;

-- Kurul'un Kişisel Veri Güvenliği Rehberi'nden ek tedbirler.
INSERT IGNORE INTO measures (kind, name, special, sort_key) VALUES
  ('technical', 'Erişim kayıtları düzenli olarak incelenmekte, olağan dışı erişimler takip edilmektedir', 0, 45),
  ('technical', 'Kişisel veriler mümkün olan yerlerde maskelenmekte ya da takma adla işlenmektedir', 0, 95),
  ('technical', 'İşletim sistemi ve yazılım güncellemeleri düzenli olarak uygulanmaktadır', 0, 115),
  ('administrative', 'Kişisel veri işleme envanteri hazırlanmış ve güncel tutulmaktadır', 0, 195),
  ('administrative', 'Veri ihlali müdahale planı hazırlanmıştır; ihlaller 72 saat içinde Kurul''a bildirilmektedir', 0, 285),
  ('administrative', 'Kişisel veri saklama ve imha politikası hazırlanmıştır', 0, 290);

-- ------------------------------------------------------------------ Çevrim içi başvuru

-- Çevrim içi formdan gelen başvurunun kaydeden kullanıcısı yoktur. Kimlik
-- numarası yalnızca kimlik doğrulaması için tutulur; başvuru kapatılınca silinir.
ALTER TABLE requests
    MODIFY channel ENUM('written','kep','registered_email','form','online','other') NOT NULL,
    MODIFY created_by INT UNSIGNED NULL,
    ADD COLUMN applicant_id_no VARCHAR(20)  NULL AFTER applicant_contact,
    ADD COLUMN applicant_email VARCHAR(190) NULL AFTER applicant_id_no,
    ADD COLUMN applicant_phone VARCHAR(40)  NULL AFTER applicant_email,
    ADD COLUMN submit_ip       VARCHAR(45)  NULL AFTER created_by,
    ADD CONSTRAINT chk_req_creator CHECK (channel = 'online' OR created_by IS NOT NULL),
    ADD CONSTRAINT chk_req_idno CHECK (status <> 'closed' OR applicant_id_no IS NULL),
    ADD KEY idx_req_ip (submit_ip, created_at);

-- ------------------------------------------------------------------ E-posta

CREATE TABLE mail_log (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind        VARCHAR(32) NOT NULL,
    ref         VARCHAR(40) NULL,
    recipient   VARCHAR(190) NOT NULL,
    user_id     INT UNSIGNED NULL,
    subject     VARCHAR(255) NOT NULL,
    status      ENUM('sent','failed','skipped') NOT NULL,
    error       VARCHAR(500) NULL,
    sent_on     DATE NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mail_dedupe (kind, user_id, sent_on),
    KEY idx_mail_ref (kind, ref)
) ENGINE=InnoDB;

INSERT IGNORE INTO settings (k, v) VALUES ('reminder_days', '14,7,1'), ('online_requests', '0'), ('measure_review_months', '12');
