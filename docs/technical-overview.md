# 技术结构与本地开发

## 当前决定

- 前端：Nuxt 3（Vue 3）与 Nuxt UI 3。
- 后端：PHP 8.2+，以无第三方依赖的 JSON API 起步。
- 本地运行数据：`backend/storage/cache/` 与 `backend/storage/logs/`。目录会按需创建，内容由 Git 忽略，不进入提交。
- 数据库、认证、部署和正式缓存方案仍待团队确认。

当前克隆下来的仓库没有发现额外的“框架书”或其它需求附件；本文件仅记录现有已确认的信息，不替团队推定未确认的决定。

## 目录

```text
backend/
├── public/api/health.php       # API 健康检查
├── src/Support/                # 本地缓存与日志工具
└── storage/                    # 本地运行数据（Git 忽略）
frontend/
├── assets/css/main.css         # Nuxt UI / Tailwind 样式入口
├── pages/index.vue             # 初始校园美食首页
├── app.vue
└── nuxt.config.ts
```

## 启动

需要 Node.js 20+、npm、PHP 8.2+。在两个终端分别运行：

```bash
cd frontend
npm install
npm run dev
```

```bash
cd backend
php -S 127.0.0.1:8000 -t public
```

打开 Nuxt 输出的本地地址。首页会请求 `http://127.0.0.1:8000/api/health.php` 检查 API 连接。

### 可选环境变量

- `NUXT_PUBLIC_API_BASE`：前端 API 基础地址，默认 `http://127.0.0.1:8000`。
- `CORS_ALLOWED_ORIGINS`：后端允许的逗号分隔 Origin，默认允许 `http://localhost:3000,http://127.0.0.1:3000`。

### 本地缓存与日志

`App\Support\LocalFileCache` 将 JSON 缓存写入 `backend/storage/cache/`，通过过期时间控制 TTL，并使用哈希文件名避免把缓存键直接作为路径。`App\Support\LocalLogger` 将 JSON Lines 写入 `backend/storage/logs/`。健康检查请求会写入一条不包含个人信息或请求正文的日志。

部署环境应为 `backend/storage/` 配置可写权限，并在部署方案确定后替换或扩展本地文件存储。
