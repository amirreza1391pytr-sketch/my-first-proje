-- ============================================================================
--  Study Nest — MySQL schema  (v1.0)
--  سازگار با MySQL 5.7+ / MariaDB 10.2+ و هاست اشتراکی (بدون CREATE DATABASE)
--  • کاملاً idempotent: فقط CREATE TABLE IF NOT EXISTS — هیچ DROP/ALTER/TRUNCATE ندارد
--  • واردکردن: phpMyAdmin → انتخاب دیتابیس → Import → این فایل (یا تب SQL → Paste → Go)
--  • پیشوند جداول: sn_   (اگر تغییر دادی، در api/config.php هم DB_PREFIX را عوض کن)
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- ۱) کاربران
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_users (
  id              VARCHAR(32)     NOT NULL,                     -- شناسهٔ تولیدشده در کلاینت (u_xxxxxxxx)
  username        VARCHAR(64)     NOT NULL,                     -- نرمال‌شده (ی/ک فارسی، بدون اعراب)؛ یکتا
  name            VARCHAR(80)     NOT NULL,
  pass_hash       VARCHAR(255)    NOT NULL,                     -- password_hash() یا «sha256:<hex>» برای حساب‌های منتقل‌شده از حالت محلی
  grade           VARCHAR(60)     NOT NULL DEFAULT 'دوازدهم',
  school          VARCHAR(120)    NOT NULL DEFAULT '',
  city            VARCHAR(80)     NOT NULL DEFAULT '',
  email           VARCHAR(120)    NOT NULL DEFAULT '',
  phone           VARCHAR(30)     NOT NULL DEFAULT '',
  avatar_json     VARCHAR(255)    NOT NULL DEFAULT '{}',        -- {"skin":0,"hair":1,"hairColor":2,"shirt":3,"glasses":0,"phones":1}
  clock_style     ENUM('digital','analog') NOT NULL DEFAULT 'digital',
  daily_goal_min  SMALLINT UNSIGNED NOT NULL DEFAULT 180,
  is_sample       TINYINT(1)      NOT NULL DEFAULT 0,           -- فقط برای دادهٔ نمونهٔ محلی؛ روی سرور همیشه ۰
  last_day_seen   DATE            NULL,                         -- آخرین روزی که کاربر برنامه را باز کرده
  created_at      DATETIME        NOT NULL,
  last_login      DATETIME        NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۲) توکن‌های ورود (بدون ذخیرهٔ رمز خام؛ فقط هش توکن)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_auth_tokens (
  seq            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_hash     CHAR(64)        NOT NULL,                      -- sha256(token)
  user_id        VARCHAR(32)     NOT NULL,
  user_agent     VARCHAR(255)    NOT NULL DEFAULT '',
  created_at     DATETIME        NOT NULL,
  expires_at     DATETIME        NOT NULL,
  last_seen_at   DATETIME        NULL,
  PRIMARY KEY (seq),
  UNIQUE KEY uq_token_hash (token_hash),
  KEY idx_token_user (user_id),
  CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES sn_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۳) گروه‌های مطالعه
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_groups (
  id              VARCHAR(32)     NOT NULL,                     -- g_xxxxxxxx
  code            CHAR(8)         NOT NULL,                     -- SN-7K3Q9 (بدون حروف مبهم)؛ یکتا
  name            VARCHAR(80)     NOT NULL,
  description     VARCHAR(255)    NOT NULL DEFAULT '',
  manager_id      VARCHAR(32)     NOT NULL,
  min_daily_min   SMALLINT UNSIGNED NOT NULL DEFAULT 60,        -- conditions.minDailyMin
  max_break_min   SMALLINT UNSIGNED NOT NULL DEFAULT 15,        -- conditions.maxBreakMin
  chat_rules      TINYINT(1)      NOT NULL DEFAULT 1,
  focus_mode      TINYINT(1)      NOT NULL DEFAULT 0,
  created_at      DATETIME        NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_groups_code (code),
  KEY idx_groups_manager (manager_id),
  CONSTRAINT fk_groups_manager FOREIGN KEY (manager_id) REFERENCES sn_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۴) عضویت در گروه (رابطهٔ چندبه‌چند users ↔ groups)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_group_members (
  group_id        VARCHAR(32)     NOT NULL,
  user_id         VARCHAR(32)     NOT NULL,
  joined_at       DATETIME        NOT NULL,
  PRIMARY KEY (group_id, user_id),
  KEY idx_members_user (user_id),
  CONSTRAINT fk_members_group FOREIGN KEY (group_id) REFERENCES sn_groups (id) ON DELETE CASCADE,
  CONSTRAINT fk_members_user  FOREIGN KEY (user_id)  REFERENCES sn_users (id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۵) درخواست‌های پیوستن به گروه (نیازمند تأیید مدیر)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_join_requests (
  id              VARCHAR(32)     NOT NULL,                     -- j_xxxxxxxx (تولید سرور)
  group_id        VARCHAR(32)     NOT NULL,
  user_id         VARCHAR(32)     NOT NULL,
  note            VARCHAR(255)    NOT NULL DEFAULT '',
  status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at      DATETIME        NOT NULL,
  decided_at      DATETIME        NULL,
  decided_by      VARCHAR(32)     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_join_group_user (group_id, user_id),            -- فقط آخرین درخواست هر کاربر برای هر گروه
  KEY idx_join_status (status, group_id),
  CONSTRAINT fk_join_group   FOREIGN KEY (group_id)  REFERENCES sn_groups (id) ON DELETE CASCADE,
  CONSTRAINT fk_join_user    FOREIGN KEY (user_id)   REFERENCES sn_users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_join_decider FOREIGN KEY (decided_by) REFERENCES sn_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۶) پیام‌های چت گروهی (پیام‌های سیستمی user_id = NULL)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_messages (
  seq             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,      -- ترتیب دقیق ارسال
  id              VARCHAR(32)     NOT NULL,                     -- m_xxxxxxxx
  group_id        VARCHAR(32)     NOT NULL,
  user_id         VARCHAR(32)     NULL,
  is_system       TINYINT(1)      NOT NULL DEFAULT 0,
  body            VARCHAR(1000)   NOT NULL,
  created_at      DATETIME(3)     NOT NULL,                     -- UTC
  PRIMARY KEY (seq),
  UNIQUE KEY uq_messages_id (id),
  KEY idx_messages_group_time (group_id, created_at),
  CONSTRAINT fk_messages_group FOREIGN KEY (group_id) REFERENCES sn_groups (id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_user  FOREIGN KEY (user_id)  REFERENCES sn_users (id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۷) درخواست‌های استراحت (تصمیم با مدیر گروه)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_break_requests (
  id              VARCHAR(32)     NOT NULL,                     -- b_xxxxxxxx
  group_id        VARCHAR(32)     NOT NULL,
  user_id         VARCHAR(32)     NOT NULL,
  minutes         TINYINT UNSIGNED NOT NULL DEFAULT 10,
  status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at      DATETIME        NOT NULL,
  decided_at      DATETIME        NULL,
  decided_by      VARCHAR(32)     NULL,
  ended_at        DATETIME        NULL,
  PRIMARY KEY (id),
  KEY idx_break_group_status (group_id, status),
  CONSTRAINT fk_break_group   FOREIGN KEY (group_id)  REFERENCES sn_groups (id) ON DELETE CASCADE,
  CONSTRAINT fk_break_user    FOREIGN KEY (user_id)   REFERENCES sn_users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_break_decider FOREIGN KEY (decided_by) REFERENCES sn_users (id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۸) برنامهٔ هفتگی (سربرگ) — یک برنامهٔ فعال برای هر کاربر
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_plans (
  user_id         VARCHAR(32)     NOT NULL,
  strategy        VARCHAR(20)     NOT NULL DEFAULT 'auto',      -- auto|spread|front|oneday
  session_len     SMALLINT UNSIGNED NOT NULL DEFAULT 45,        -- طول هر جلسه (دقیقه)
  break_len       SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  days_count      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  meta_json       TEXT            NULL,                         -- بقیهٔ فیلدهای سطح‌بالای برنامه (exam, notes, settings, …) — بدون loss
  created_at      DATETIME        NOT NULL,
  updated_at      DATETIME        NOT NULL,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_plans_user FOREIGN KEY (user_id) REFERENCES sn_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۹) روزهای برنامه
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_plan_days (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         VARCHAR(32)     NOT NULL,
  date_key        CHAR(10)        NOT NULL,                     -- YYYY-MM-DD (تاریخ محلی کاربر)
  sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  label           VARCHAR(60)     NOT NULL DEFAULT '',
  rel_label       VARCHAR(60)     NOT NULL DEFAULT '',
  total_min       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  capacity_min    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_overflow     TINYINT(1)      NOT NULL DEFAULT 0,
  is_moved        TINYINT(1)      NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_plan_days_user_date (user_id, date_key),
  CONSTRAINT fk_plan_days_user FOREIGN KEY (user_id) REFERENCES sn_plans (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۱۰) جلسه‌های (اسلات‌های) هر روز — شناسه از کلاینت؛ sessions.task_id به آن اشاره می‌کند
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_plan_slots (
  id              VARCHAR(32)     NOT NULL,                     -- s_xxxxxxxx یا b_xxxxxxxx (استراحت)
  day_id          BIGINT UNSIGNED NOT NULL,
  sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  start_time      CHAR(5)         NOT NULL,                     -- HH:MM
  end_time        CHAR(5)         NOT NULL,
  title           VARCHAR(255)    NOT NULL DEFAULT '',
  subject         VARCHAR(80)     NOT NULL DEFAULT '',
  kind            ENUM('study','test','sample','review','break','task') NOT NULL DEFAULT 'study',
  minutes         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  priority        TINYINT UNSIGNED NOT NULL DEFAULT 2,
  is_done         TINYINT(1)      NOT NULL DEFAULT 0,
  is_overflow     TINYINT(1)      NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_slots_day (day_id, sort_order),
  CONSTRAINT fk_slots_day FOREIGN KEY (day_id) REFERENCES sn_plan_days (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۱۱) کارهای دستی امروز (بیرون از برنامهٔ هفتگی)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_tasks (
  id              VARCHAR(32)     NOT NULL,                     -- t_xxxxxxxx
  user_id         VARCHAR(32)     NOT NULL,
  title           VARCHAR(255)    NOT NULL,
  subject         VARCHAR(80)     NOT NULL DEFAULT 'عمومی',
  minutes         SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  date_key        CHAR(10)        NOT NULL,
  is_done         TINYINT(1)      NOT NULL DEFAULT 0,
  created_at      DATETIME        NOT NULL,
  PRIMARY KEY (id),
  KEY idx_tasks_user_date (user_id, date_key),
  CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES sn_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۱۲) جلسه‌های مطالعهٔ انجام‌شده
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_sessions (
  id              VARCHAR(32)     NOT NULL,                     -- s_xxxxxxxx
  user_id         VARCHAR(32)     NOT NULL,
  group_id        VARCHAR(32)     NULL,
  task_id         VARCHAR(32)     NULL,                         -- اسلات برنامه یا کار دستی (چندریختی؛ FK ندارد)
  started_at      DATETIME        NOT NULL,
  ended_at        DATETIME        NOT NULL,
  minutes         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  date_key        CHAR(10)        NOT NULL,
  PRIMARY KEY (id),
  KEY idx_sessions_user_date (user_id, date_key),
  KEY idx_sessions_group (group_id),
  CONSTRAINT fk_sessions_user  FOREIGN KEY (user_id)  REFERENCES sn_users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_sessions_group FOREIGN KEY (group_id) REFERENCES sn_groups (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۱۳) مجموع دقیقه‌های مطالعهٔ هر کاربر در هر روز (نفرات برتر)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_daily_stats (
  date_key        CHAR(10)        NOT NULL,
  user_id         VARCHAR(32)     NOT NULL,
  minutes         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at      DATETIME        NOT NULL,
  PRIMARY KEY (date_key, user_id),
  KEY idx_daily_user (user_id),
  CONSTRAINT fk_daily_user FOREIGN KEY (user_id) REFERENCES sn_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۱۴) حضور سر میز (TTL سمت سرور: ۹۰ ثانیه)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_presence (
  user_id         VARCHAR(32)     NOT NULL,
  studying_since  BIGINT UNSIGNED NULL,                         -- epoch milliseconds
  group_id        VARCHAR(32)     NULL,
  on_break        TINYINT(1)      NOT NULL DEFAULT 0,
  updated_at      DATETIME        NOT NULL,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_presence_user  FOREIGN KEY (user_id)  REFERENCES sn_users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_presence_group FOREIGN KEY (group_id) REFERENCES sn_groups (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۱۵) چیزهایی که دستیار هوشمند از کاربر یاد گرفته
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_learned (
  id              VARCHAR(32)     NOT NULL,                     -- k_xxxxxxxx
  user_id         VARCHAR(32)     NOT NULL,
  question        TEXT            NOT NULL,
  answer          TEXT            NOT NULL,
  created_at      DATETIME        NOT NULL,
  PRIMARY KEY (id),
  KEY idx_learned_user (user_id, created_at),
  CONSTRAINT fk_learned_user FOREIGN KEY (user_id) REFERENCES sn_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۱۶) جشن پایان روز (اعلام نفرات برتر ساعت ۲۴:۰۰) — یک ردیف برای هر روز
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_celebrations (
  date_key        CHAR(10)        NOT NULL,
  payload_json    TEXT            NOT NULL,                     -- [{"userId":"u_…","minutes":215}, …]
  created_at      DATETIME        NOT NULL,
  PRIMARY KEY (date_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- ۱۷) محدودیت نرخ (ضد brute-force / اسپم) — شمارندهٔ پنجره‌ای؛ اگر نباشد، کد یک‌بار خودش می‌سازد
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sn_throttle (
  bucket          VARCHAR(190)    NOT NULL,                     -- 'login:<username>' | 'loginip:<ip>' | 'regip:<ip>' | 'chat:<userId>' | 'gcreate:<userId>'
  hits            INT UNSIGNED    NOT NULL DEFAULT 1,
  window_start    INT UNSIGNED    NOT NULL,                     -- epoch ثانیه (شروع پنجره)
  PRIMARY KEY (bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
