CREATE TABLE IF NOT EXISTS users (
  id CHAR(24) NOT NULL PRIMARY KEY,
  username VARCHAR(64) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(16) NOT NULL DEFAULT 'user',
  created_at DATETIME NOT NULL,
  avatar_emoji VARCHAR(16) NOT NULL DEFAULT '食',
  avatar_color VARCHAR(32) NOT NULL DEFAULT 'sage',
  bio VARCHAR(300) NOT NULL DEFAULT '',
  preferences JSON NOT NULL,
  health JSON NOT NULL,
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_role (role),
  KEY idx_users_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorites (
  user_id CHAR(24) NOT NULL,
  recipe_id VARCHAR(80) NOT NULL,
  added_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, recipe_id),
  KEY idx_favorites_recipe (recipe_id),
  KEY idx_favorites_added (user_id, added_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_plans (
  id CHAR(16) NOT NULL PRIMARY KEY,
  user_id CHAR(24) NOT NULL,
  name VARCHAR(40) NOT NULL,
  note VARCHAR(220) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_menu_plans_user (user_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_plan_items (
  plan_id CHAR(16) NOT NULL,
  recipe_id VARCHAR(80) NOT NULL,
  position_index SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (plan_id, recipe_id),
  UNIQUE KEY uq_menu_plan_position (plan_id, position_index),
  KEY idx_menu_plan_items_recipe (recipe_id),
  CONSTRAINT fk_menu_plan_items_plan
    FOREIGN KEY (plan_id) REFERENCES menu_plans (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
  id CHAR(16) NOT NULL PRIMARY KEY,
  recipe_id VARCHAR(80) NOT NULL,
  user_id CHAR(24) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  avatar_emoji VARCHAR(16) NOT NULL DEFAULT '食',
  avatar_color VARCHAR(32) NOT NULL DEFAULT 'sage',
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(320) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_reviews_recipe_user (recipe_id, user_id),
  KEY idx_reviews_recipe_updated (recipe_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meetups (
  id CHAR(16) NOT NULL PRIMARY KEY,
  host_id CHAR(24) NOT NULL,
  host_name VARCHAR(80) NOT NULL,
  title VARCHAR(60) NOT NULL,
  place VARCHAR(80) NOT NULL,
  event_at DATETIME NULL,
  max_people TINYINT UNSIGNED NOT NULL DEFAULT 4,
  taste VARCHAR(60) NOT NULL DEFAULT '',
  note VARCHAR(180) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  participants JSON NOT NULL,
  payload JSON NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_meetups_event (event_at),
  KEY idx_meetups_host (host_id),
  KEY idx_meetups_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS submissions (
  id CHAR(16) NOT NULL PRIMARY KEY,
  user_id CHAR(24) NOT NULL,
  author_name VARCHAR(80) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  recipe_id VARCHAR(80) NULL,
  review_note VARCHAR(240) NOT NULL DEFAULT '',
  reviewed_by VARCHAR(80) NOT NULL DEFAULT '',
  recipe JSON NOT NULL,
  payload JSON NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_submissions_user (user_id, created_at),
  KEY idx_submissions_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recipe_views (
  recipe_id VARCHAR(80) NOT NULL PRIMARY KEY,
  view_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  key_hash CHAR(64) NOT NULL PRIMARY KEY,
  failure_count INT UNSIGNED NOT NULL DEFAULT 0,
  first_at BIGINT NOT NULL,
  last_at BIGINT NOT NULL,
  locked_until BIGINT NOT NULL DEFAULT 0,
  KEY idx_login_attempts_last (last_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
