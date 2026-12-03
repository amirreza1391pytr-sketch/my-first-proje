-- ============================================================================
--  Study Nest — schema آینه‌ای SQLite (فقط برای تست منطق API در tests/php/api.test.php)
--  ستون‌ها/نام‌ها دقیقاً همان api/schema.sql هستند؛ tests/schema.test.mjs یکسان‌بودنشان را چک می‌کند.
--  هرگز در تولید استفاده نمی‌شود.
-- ============================================================================
PRAGMA foreign_keys = ON;

CREATE TABLE sn_users (
  id TEXT PRIMARY KEY, username TEXT NOT NULL UNIQUE, name TEXT NOT NULL, pass_hash TEXT NOT NULL,
  grade TEXT NOT NULL DEFAULT 'دوازدهم', school TEXT NOT NULL DEFAULT '', city TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '', phone TEXT NOT NULL DEFAULT '',
  avatar_json TEXT NOT NULL DEFAULT '{}', clock_style TEXT NOT NULL DEFAULT 'digital' CHECK (clock_style IN ('digital','analog')),
  daily_goal_min INTEGER NOT NULL DEFAULT 180, is_sample INTEGER NOT NULL DEFAULT 0, last_day_seen TEXT NULL,
  created_at TEXT NOT NULL, last_login TEXT NULL
);
CREATE TABLE sn_auth_tokens (
  seq INTEGER PRIMARY KEY AUTOINCREMENT, token_hash TEXT NOT NULL UNIQUE, user_id TEXT NOT NULL, user_agent TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL, expires_at TEXT NOT NULL, last_seen_at TEXT NULL,
  FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE
);
CREATE INDEX idx_token_user ON sn_auth_tokens(user_id);
CREATE TABLE sn_groups (
  id TEXT PRIMARY KEY, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', manager_id TEXT NOT NULL,
  min_daily_min INTEGER NOT NULL DEFAULT 60, max_break_min INTEGER NOT NULL DEFAULT 15, chat_rules INTEGER NOT NULL DEFAULT 1, focus_mode INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL, FOREIGN KEY (manager_id) REFERENCES sn_users(id)
);
CREATE INDEX idx_groups_manager ON sn_groups(manager_id);
CREATE TABLE sn_group_members (
  group_id TEXT NOT NULL, user_id TEXT NOT NULL, joined_at TEXT NOT NULL, PRIMARY KEY (group_id, user_id),
  FOREIGN KEY (group_id) REFERENCES sn_groups(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE
);
CREATE INDEX idx_members_user ON sn_group_members(user_id);
CREATE TABLE sn_join_requests (
  id TEXT PRIMARY KEY, group_id TEXT NOT NULL, user_id TEXT NOT NULL, note TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected')),
  created_at TEXT NOT NULL, decided_at TEXT NULL, decided_by TEXT NULL, UNIQUE (group_id, user_id),
  FOREIGN KEY (group_id) REFERENCES sn_groups(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE,
  FOREIGN KEY (decided_by) REFERENCES sn_users(id) ON DELETE SET NULL
);
CREATE INDEX idx_join_status ON sn_join_requests(status, group_id);
CREATE TABLE sn_messages (
  seq INTEGER PRIMARY KEY AUTOINCREMENT, id TEXT NOT NULL UNIQUE, group_id TEXT NOT NULL, user_id TEXT NULL, is_system INTEGER NOT NULL DEFAULT 0,
  body TEXT NOT NULL, created_at TEXT NOT NULL,
  FOREIGN KEY (group_id) REFERENCES sn_groups(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE SET NULL
);
CREATE INDEX idx_messages_group_time ON sn_messages(group_id, created_at);
CREATE TABLE sn_break_requests (
  id TEXT PRIMARY KEY, group_id TEXT NOT NULL, user_id TEXT NOT NULL, minutes INTEGER NOT NULL DEFAULT 10,
  status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected')),
  created_at TEXT NOT NULL, decided_at TEXT NULL, decided_by TEXT NULL, ended_at TEXT NULL,
  FOREIGN KEY (group_id) REFERENCES sn_groups(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE,
  FOREIGN KEY (decided_by) REFERENCES sn_users(id) ON DELETE SET NULL
);
CREATE INDEX idx_break_group_status ON sn_break_requests(group_id, status);
CREATE TABLE sn_plans (
  user_id TEXT PRIMARY KEY, strategy TEXT NOT NULL DEFAULT 'auto', session_len INTEGER NOT NULL DEFAULT 45, break_len INTEGER NOT NULL DEFAULT 10,
  days_count INTEGER NOT NULL DEFAULT 0, meta_json TEXT NULL, created_at TEXT NOT NULL, updated_at TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE
);
CREATE TABLE sn_plan_days (
  id INTEGER PRIMARY KEY AUTOINCREMENT, user_id TEXT NOT NULL, date_key TEXT NOT NULL, sort_order INTEGER NOT NULL DEFAULT 0,
  label TEXT NOT NULL DEFAULT '', rel_label TEXT NOT NULL DEFAULT '', total_min INTEGER NOT NULL DEFAULT 0, capacity_min INTEGER NOT NULL DEFAULT 0,
  is_overflow INTEGER NOT NULL DEFAULT 0, is_moved INTEGER NOT NULL DEFAULT 0, UNIQUE (user_id, date_key),
  FOREIGN KEY (user_id) REFERENCES sn_plans(user_id) ON DELETE CASCADE
);
CREATE TABLE sn_plan_slots (
  id TEXT PRIMARY KEY, day_id INTEGER NOT NULL, sort_order INTEGER NOT NULL DEFAULT 0, start_time TEXT NOT NULL, end_time TEXT NOT NULL,
  title TEXT NOT NULL DEFAULT '', subject TEXT NOT NULL DEFAULT '',
  kind TEXT NOT NULL DEFAULT 'study' CHECK (kind IN ('study','test','sample','review','break','task')),
  minutes INTEGER NOT NULL DEFAULT 0, priority INTEGER NOT NULL DEFAULT 2, is_done INTEGER NOT NULL DEFAULT 0, is_overflow INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (day_id) REFERENCES sn_plan_days(id) ON DELETE CASCADE
);
CREATE INDEX idx_slots_day ON sn_plan_slots(day_id, sort_order);
CREATE TABLE sn_tasks (
  id TEXT PRIMARY KEY, user_id TEXT NOT NULL, title TEXT NOT NULL, subject TEXT NOT NULL DEFAULT 'عمومی', minutes INTEGER NOT NULL DEFAULT 30,
  date_key TEXT NOT NULL, is_done INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE
);
CREATE INDEX idx_tasks_user_date ON sn_tasks(user_id, date_key);
CREATE TABLE sn_sessions (
  id TEXT PRIMARY KEY, user_id TEXT NOT NULL, group_id TEXT NULL, task_id TEXT NULL, started_at TEXT NOT NULL, ended_at TEXT NOT NULL,
  minutes INTEGER NOT NULL DEFAULT 1, date_key TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE, FOREIGN KEY (group_id) REFERENCES sn_groups(id) ON DELETE SET NULL
);
CREATE INDEX idx_sessions_user_date ON sn_sessions(user_id, date_key);
CREATE INDEX idx_sessions_group ON sn_sessions(group_id);
CREATE TABLE sn_daily_stats (
  date_key TEXT NOT NULL, user_id TEXT NOT NULL, minutes INTEGER NOT NULL DEFAULT 0, updated_at TEXT NOT NULL, PRIMARY KEY (date_key, user_id),
  FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE
);
CREATE INDEX idx_daily_user ON sn_daily_stats(user_id);
CREATE TABLE sn_presence (
  user_id TEXT PRIMARY KEY, studying_since INTEGER NULL, group_id TEXT NULL, on_break INTEGER NOT NULL DEFAULT 0, updated_at TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE, FOREIGN KEY (group_id) REFERENCES sn_groups(id) ON DELETE SET NULL
);
CREATE TABLE sn_learned (
  id TEXT PRIMARY KEY, user_id TEXT NOT NULL, question TEXT NOT NULL, answer TEXT NOT NULL, created_at TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES sn_users(id) ON DELETE CASCADE
);
CREATE INDEX idx_learned_user ON sn_learned(user_id, created_at);
CREATE TABLE sn_celebrations (date_key TEXT PRIMARY KEY, payload_json TEXT NOT NULL, created_at TEXT NOT NULL);
CREATE TABLE sn_throttle (bucket TEXT PRIMARY KEY, hits INTEGER NOT NULL DEFAULT 1, window_start INTEGER NOT NULL);
