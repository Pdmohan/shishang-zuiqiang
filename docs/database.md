# MySQL 与数据迁移

账号、收藏、菜单、评价、拼饭、投稿、浏览量和登录限流已经迁移到 MySQL。菜谱与食材正文仍保存在 `backend/data/` JSON 中，后台编辑流程不变。

## 环境变量

```text
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=shishang_zuiqiang
DB_USER=shishang
DB_PASSWORD=请替换为强密码
```

也可以直接设置 `DB_DSN`，例如：

```text
DB_DSN=mysql:host=127.0.0.1;port=3306;dbname=shishang_zuiqiang;charset=utf8mb4
```

PHP 需要启用 `pdo_mysql` 扩展。

## 初始化

先创建数据库：

```sql
CREATE DATABASE shishang_zuiqiang
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

再执行表结构迁移：

```bash
cd backend
php bin/db-migrate.php
```

## 导入旧 JSON

如果服务器上已有旧版数据，执行：

```bash
cd backend
php bin/import-json.php
```

脚本会读取：

- `storage/users/users.json`
- `storage/favorites/*.json`
- `storage/menus/*.json`
- `storage/community/community.json`
- `storage/security/attempts.json`

导入使用 upsert / `INSERT IGNORE`，可以重复执行。原 JSON 文件不会删除，建议确认迁移结果后再离线备份。

## 表结构

- `users`：账号、密码哈希、角色、头像、偏好与健康档案
- `favorites`：用户收藏关系
- `menu_plans` / `menu_plan_items`：用户自建菜单及菜谱顺序
- `reviews`：菜谱评价
- `meetups`：拼饭邀请与参加成员 JSON
- `submissions`：投稿及审核状态
- `recipe_views`：菜谱浏览量
- `login_attempts`：登录/注册限流计数

数据库定义见 `backend/database/schema.sql`。

## 部署注意

- 为 `DB_USER` 只授予该数据库的 `SELECT / INSERT / UPDATE / DELETE` 权限，不要使用 root 对外服务。
- 生产环境使用独立强密码，并通过 PHP-FPM、容器 Secret 或服务器环境变量注入，不要提交到 Git。
- `backend/storage/sessions/`、`storage/audit/`、`storage/logs/` 与 `storage/cache/` 仍需可写。
- 单机部署可直接使用 MySQL 或 MariaDB；后续多实例部署时增加连接池、备份与只读副本。
- 定期用 `mysqldump` 备份 `users`、`favorites`、`menu_plans`、`menu_plan_items`、`reviews`、`meetups`、`submissions`、`recipe_views` 等业务表。
