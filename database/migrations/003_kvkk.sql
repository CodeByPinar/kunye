-- Künye — KVKK alan şeması.
--
-- Kişisel veri işleme envanteri (VERBİS alanlarıyla uyumlu), alıcılar ve
-- yurt dışı aktarım, aydınlatma ve açık rıza metinleri (sürümlü), ilgili
-- kişi başvuruları ve imha kayıtları.

SET NAMES utf8mb4;

-- ------------------------------------------------------------------ Başvuru tabloları

CREATE TABLE departments (
    id         SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL UNIQUE,
    is_active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- VERBİS kişisel veri kategorileri. special = özel nitelikli (KVKK m.6).
CREATE TABLE data_categories (
    id         SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL UNIQUE,
    special    TINYINT(1) NOT NULL DEFAULT 0,
    examples   VARCHAR(500) NULL,
    sort_key   SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    is_active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- VERBİS ilgili kişi (veri konusu kişi) grupları.
CREATE TABLE subject_groups (
    id         SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL UNIQUE,
    sort_key   SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    is_active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- İdari ve teknik tedbirler. special = özel nitelikli veriler için ek tedbir
-- (Kurul'un 31.01.2018 tarihli ve 2018/10 sayılı kararı).
CREATE TABLE measures (
    id         SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind       ENUM('technical','administrative') NOT NULL,
    name       VARCHAR(250) NOT NULL UNIQUE,
    special    TINYINT(1) NOT NULL DEFAULT 0,
    sort_key   SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    is_active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Kayıt ortamları: verinin tutulduğu sistem, uygulama ya da fiziksel arşiv.
CREATE TABLE systems (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(20)  NOT NULL UNIQUE,
    name           VARCHAR(160) NOT NULL,
    medium         ENUM('electronic','physical','hybrid') NOT NULL,
    location       VARCHAR(200) NULL,
    owner_user_id  INT UNSIGNED NULL,
    asset_code     VARCHAR(20)  NULL,
    description    TEXT NULL,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sys_owner FOREIGN KEY (owner_user_id) REFERENCES users(id),
    -- Beyan varlık envanterine bağlantı (isteğe bağlı).
    CONSTRAINT chk_sys_asset CHECK (asset_code IS NULL OR asset_code REGEXP '^VRL-[0-9]{4}-[0-9]{4,}$')
) ENGINE=InnoDB;

-- Alıcılar: veri işleyenler, bağımsız veri sorumluları, yetkili kurumlar.
CREATE TABLE recipients (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code                VARCHAR(20)  NOT NULL UNIQUE,
    name                VARCHAR(200) NOT NULL,
    role                ENUM('processor','controller','authority','group','other') NOT NULL,
    recipient_group     VARCHAR(120) NOT NULL,
    country             CHAR(2) NOT NULL DEFAULT 'TR',
    transfer_mechanism  ENUM('adequacy','agreement','bcr','scc','undertaking','incidental') NULL,
    scc_signed_at       DATE NULL,
    scc_notified_at     DATE NULL,
    dpa_signed_at       DATE NULL,
    contact             VARCHAR(200) NULL,
    supplier_code       VARCHAR(20)  NULL,
    notes               TEXT NULL,
    is_active           TINYINT(1) NOT NULL DEFAULT 1,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_rcp_country CHECK (country REGEXP '^[A-Z]{2}$'),
    -- Yurt dışındaki alıcıya aktarımın KVKK m.9 dayanağı olmalı; yurt içindekinin olamaz.
    CONSTRAINT chk_rcp_mechanism CHECK ((country = 'TR') = (transfer_mechanism IS NULL)),
    -- Standart sözleşme tarihleri yalnızca standart sözleşmede; bildirim imzadan önce olamaz.
    CONSTRAINT chk_rcp_scc CHECK (
        (transfer_mechanism = 'scc' OR (scc_signed_at IS NULL AND scc_notified_at IS NULL))
        AND (scc_notified_at IS NULL OR (scc_signed_at IS NOT NULL AND scc_notified_at >= scc_signed_at))
    ),
    -- Beyan tedarikçi kaydına bağlantı (isteğe bağlı).
    CONSTRAINT chk_rcp_supplier CHECK (supplier_code IS NULL OR supplier_code REGEXP '^TED-[0-9]{4}-[0-9]{4,}$')
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Envanter

-- Kişisel veri işleme faaliyeti: envanterin bir satırı (bir süreç, bir amaç).
CREATE TABLE activities (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code                 VARCHAR(20)  NOT NULL UNIQUE,
    name                 VARCHAR(200) NOT NULL,
    department_id        SMALLINT UNSIGNED NOT NULL,
    owner_user_id        INT UNSIGNED NULL,
    purpose              TEXT NOT NULL,
    description          TEXT NULL,
    channels             SET('paper','web','email','phone','mobile','camera','contract','third_party','system','in_person') NOT NULL DEFAULT '',
    collection_note      VARCHAR(500) NULL,
    automated_decision   TINYINT(1) NOT NULL DEFAULT 0,
    retention_months     SMALLINT UNSIGNED NULL,
    retention_trigger    VARCHAR(200) NULL,
    retention_basis      VARCHAR(500) NULL,
    disposal_method      ENUM('delete','destroy','anonymize') NULL,
    status               ENUM('draft','active','retired') NOT NULL DEFAULT 'draft',
    reviewed_at          DATE NULL,
    reviewed_by          INT UNSIGNED NULL,
    -- Aydınlatma metnini etkileyen son değişiklik: metin bundan eskiyse güncel değildir.
    content_changed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by           INT UNSIGNED NOT NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_act_dept     FOREIGN KEY (department_id) REFERENCES departments(id),
    CONSTRAINT fk_act_owner    FOREIGN KEY (owner_user_id) REFERENCES users(id),
    CONSTRAINT fk_act_reviewer FOREIGN KEY (reviewed_by)   REFERENCES users(id),
    CONSTRAINT fk_act_creator  FOREIGN KEY (created_by)    REFERENCES users(id),
    CONSTRAINT chk_act_retention CHECK (retention_months IS NULL OR retention_months BETWEEN 1 AND 1200),
    CONSTRAINT chk_act_review CHECK ((reviewed_at IS NULL) = (reviewed_by IS NULL)),
    KEY idx_act_status (status)
) ENGINE=InnoDB;

-- Faaliyette işlenen veri kategorisi ve dayandığı hukuki sebep.
-- Özel nitelikli kategori yalnızca m.6/3, diğerleri yalnızca m.5 sebebine dayanabilir (004 tetikleyicileri).
CREATE TABLE activity_data (
    activity_id   INT UNSIGNED NOT NULL,
    category_id   SMALLINT UNSIGNED NOT NULL,
    legal_basis   VARCHAR(8) NOT NULL,
    note          VARCHAR(300) NULL,
    PRIMARY KEY (activity_id, category_id),
    CONSTRAINT fk_ad_activity FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_ad_category FOREIGN KEY (category_id) REFERENCES data_categories(id),
    CONSTRAINT chk_ad_basis CHECK (legal_basis IN (
        '5_1','5_2a','5_2b','5_2c','5_2cc','5_2d','5_2e','5_2f',
        '6_3a','6_3b','6_3c','6_3cc','6_3d','6_3e','6_3f','6_3g'))
) ENGINE=InnoDB;

CREATE TABLE activity_subjects (
    activity_id       INT UNSIGNED NOT NULL,
    subject_group_id  SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (activity_id, subject_group_id),
    CONSTRAINT fk_as_activity FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_as_group    FOREIGN KEY (subject_group_id) REFERENCES subject_groups(id)
) ENGINE=InnoDB;

-- Aktarım: hangi alıcıya, hangi amaçla.
CREATE TABLE activity_recipients (
    activity_id   INT UNSIGNED NOT NULL,
    recipient_id  INT UNSIGNED NOT NULL,
    purpose       VARCHAR(500) NOT NULL,
    PRIMARY KEY (activity_id, recipient_id),
    CONSTRAINT fk_ar_activity  FOREIGN KEY (activity_id)  REFERENCES activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_ar_recipient FOREIGN KEY (recipient_id) REFERENCES recipients(id)
) ENGINE=InnoDB;

CREATE TABLE activity_systems (
    activity_id  INT UNSIGNED NOT NULL,
    system_id    INT UNSIGNED NOT NULL,
    PRIMARY KEY (activity_id, system_id),
    CONSTRAINT fk_asy_activity FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_asy_system   FOREIGN KEY (system_id)   REFERENCES systems(id)
) ENGINE=InnoDB;

CREATE TABLE activity_measures (
    activity_id  INT UNSIGNED NOT NULL,
    measure_id   SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (activity_id, measure_id),
    CONSTRAINT fk_am_activity FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_am_measure  FOREIGN KEY (measure_id)  REFERENCES measures(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Aydınlatma ve açık rıza metinleri

CREATE TABLE notices (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code              VARCHAR(20)  NOT NULL UNIQUE,
    kind              ENUM('notice','consent') NOT NULL,
    title             VARCHAR(200) NOT NULL,
    subject_group_id  SMALLINT UNSIGNED NOT NULL,
    channel           VARCHAR(200) NULL,
    is_public         TINYINT(1) NOT NULL DEFAULT 1,
    retired_at        DATETIME NULL,
    created_by        INT UNSIGNED NOT NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ntc_group   FOREIGN KEY (subject_group_id) REFERENCES subject_groups(id),
    CONSTRAINT fk_ntc_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE notice_activities (
    notice_id    INT UNSIGNED NOT NULL,
    activity_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (notice_id, activity_id),
    CONSTRAINT fk_na_notice   FOREIGN KEY (notice_id)   REFERENCES notices(id),
    CONSTRAINT fk_na_activity FOREIGN KEY (activity_id) REFERENCES activities(id)
) ENGINE=InnoDB;

-- Metin sürümleri. Onaya sunulurken metin envanterden üretilip dondurulur;
-- onaylı sürüm değiştirilemez (004 tetikleyicileri).
CREATE TABLE notice_versions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notice_id     INT UNSIGNED NOT NULL,
    version_no    SMALLINT UNSIGNED NOT NULL,
    status        ENUM('draft','in_review','approved','superseded') NOT NULL DEFAULT 'draft',
    intro         TEXT NULL,
    outro         TEXT NULL,
    body          MEDIUMTEXT NULL,
    body_sha256   CHAR(64) NULL,
    created_by    INT UNSIGNED NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submitted_by  INT UNSIGNED NULL,
    submitted_at  DATETIME NULL,
    approved_by   INT UNSIGNED NULL,
    approved_at   DATETIME NULL,
    review_note   VARCHAR(1000) NULL,
    open_flag     TINYINT AS (IF(status IN ('draft','in_review'), 1, NULL)) PERSISTENT,
    UNIQUE KEY uq_nv_no (notice_id, version_no),
    UNIQUE KEY uq_nv_open (notice_id, open_flag),
    CONSTRAINT fk_nv_notice    FOREIGN KEY (notice_id)    REFERENCES notices(id),
    CONSTRAINT fk_nv_created   FOREIGN KEY (created_by)   REFERENCES users(id),
    CONSTRAINT fk_nv_submitted FOREIGN KEY (submitted_by) REFERENCES users(id),
    CONSTRAINT fk_nv_approved  FOREIGN KEY (approved_by)  REFERENCES users(id),
    CONSTRAINT chk_nv_review CHECK (status = 'draft' OR (body IS NOT NULL AND body_sha256 IS NOT NULL AND submitted_by IS NOT NULL)),
    CONSTRAINT chk_nv_approved CHECK (status NOT IN ('approved','superseded') OR (approved_by IS NOT NULL AND approved_at IS NOT NULL))
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ İlgili kişi başvuruları (KVKK m.11, m.13)

CREATE TABLE requests (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code               VARCHAR(20)  NOT NULL UNIQUE,
    received_at        DATETIME NOT NULL,
    channel            ENUM('written','kep','registered_email','form','other') NOT NULL,
    applicant_name     VARCHAR(160) NOT NULL,
    applicant_contact  VARCHAR(200) NOT NULL,
    subject_group_id   SMALLINT UNSIGNED NULL,
    identity_verified  TINYINT(1) NOT NULL DEFAULT 0,
    identity_method    VARCHAR(200) NULL,
    rights             SET('learn','info','purpose','third_parties','rectify','erase','notify_third','object_automated','damages') NOT NULL,
    description        TEXT NOT NULL,
    handler_user_id    INT UNSIGNED NULL,
    status             ENUM('received','in_progress','responded','closed') NOT NULL DEFAULT 'received',
    -- KVKK m.13/2: talep en geç otuz gün içinde sonuçlandırılır.
    due_date           DATE AS (DATE(received_at) + INTERVAL 30 DAY) PERSISTENT,
    outcome            ENUM('accepted','partial','rejected') NULL,
    responded_at       DATETIME NULL,
    response           TEXT NULL,
    rejection_reason   TEXT NULL,
    response_channel   VARCHAR(100) NULL,
    fee                DECIMAL(10,2) NULL,
    created_by         INT UNSIGNED NOT NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_req_group   FOREIGN KEY (subject_group_id) REFERENCES subject_groups(id),
    CONSTRAINT fk_req_handler FOREIGN KEY (handler_user_id) REFERENCES users(id),
    CONSTRAINT fk_req_creator FOREIGN KEY (created_by) REFERENCES users(id),
    CONSTRAINT chk_req_rights CHECK (rights <> ''),
    CONSTRAINT chk_req_identity CHECK (identity_verified = 0 OR identity_method IS NOT NULL),
    CONSTRAINT chk_req_responded CHECK (status IN ('received','in_progress')
        OR (outcome IS NOT NULL AND responded_at IS NOT NULL AND response IS NOT NULL)),
    CONSTRAINT chk_req_reason CHECK (outcome IS NULL OR outcome = 'accepted' OR rejection_reason IS NOT NULL),
    CONSTRAINT chk_req_order CHECK (responded_at IS NULL OR responded_at >= received_at),
    CONSTRAINT chk_req_fee CHECK (fee IS NULL OR fee >= 0),
    KEY idx_req_status (status, received_at)
) ENGINE=InnoDB;

-- Başvuru zaman çizelgesi (yalnızca eklenebilir).
CREATE TABLE request_events (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NULL,
    kind        VARCHAR(32) NOT NULL,
    note        TEXT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_re_request FOREIGN KEY (request_id) REFERENCES requests(id),
    CONSTRAINT fk_re_user    FOREIGN KEY (user_id)    REFERENCES users(id),
    KEY idx_re_request (request_id, id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ İmha (Silme, Yok Etme veya Anonim Hale Getirme Yönetmeliği)

-- Bir imha işlemi: periyodik, başvuru üzerine ya da tek seferlik.
-- Kayıtlar en az üç yıl saklanır (Yönetmelik m.7/3); bu nedenle hiç silinmez.
CREATE TABLE disposal_runs (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(20) NOT NULL UNIQUE,
    kind          ENUM('periodic','request','ad_hoc') NOT NULL,
    planned_date  DATE NOT NULL,
    period_start  DATE NULL,
    period_end    DATE NULL,
    request_id    INT UNSIGNED NULL,
    status        ENUM('planned','completed','cancelled') NOT NULL DEFAULT 'planned',
    performed_at  DATETIME NULL,
    performed_by  INT UNSIGNED NULL,
    witness       VARCHAR(200) NULL,
    note          TEXT NULL,
    cancel_reason VARCHAR(500) NULL,
    created_by    INT UNSIGNED NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dr_request   FOREIGN KEY (request_id)   REFERENCES requests(id),
    CONSTRAINT fk_dr_performer FOREIGN KEY (performed_by) REFERENCES users(id),
    CONSTRAINT fk_dr_creator   FOREIGN KEY (created_by)   REFERENCES users(id),
    CONSTRAINT chk_dr_request  CHECK ((kind = 'request') = (request_id IS NOT NULL)),
    CONSTRAINT chk_dr_period   CHECK (kind <> 'periodic' OR (period_start IS NOT NULL AND period_end IS NOT NULL AND period_end >= period_start)),
    CONSTRAINT chk_dr_done     CHECK (status <> 'completed' OR (performed_at IS NOT NULL AND performed_by IS NOT NULL)),
    CONSTRAINT chk_dr_cancel   CHECK (status <> 'cancelled' OR cancel_reason IS NOT NULL)
) ENGINE=InnoDB;

CREATE TABLE disposal_items (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    run_id        INT UNSIGNED NOT NULL,
    activity_id   INT UNSIGNED NULL,
    category_id   SMALLINT UNSIGNED NULL,
    system_id     INT UNSIGNED NULL,
    method        ENUM('delete','destroy','anonymize') NOT NULL,
    technique     VARCHAR(200) NOT NULL,
    record_count  INT UNSIGNED NULL,
    description   VARCHAR(500) NOT NULL,
    CONSTRAINT fk_di_run      FOREIGN KEY (run_id)      REFERENCES disposal_runs(id),
    CONSTRAINT fk_di_activity FOREIGN KEY (activity_id) REFERENCES activities(id),
    CONSTRAINT fk_di_category FOREIGN KEY (category_id) REFERENCES data_categories(id),
    CONSTRAINT fk_di_system   FOREIGN KEY (system_id)   REFERENCES systems(id)
) ENGINE=InnoDB;
