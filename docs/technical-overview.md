# 技术结构与本地开发

## 当前决定

- 前端：Nuxt 3（Vue 3）与 Nuxt UI 3。
- 后端：PHP 8.2+，以无第三方依赖的 JSON API 起步。
- 账号：PHP Session 维持登录状态，用户数据写入 `backend/storage/users/users.json`，密码只保存 `password_hash` 结果。
- 本地运行数据：`backend/storage/cache/`、`backend/storage/logs/`、`backend/storage/users/` 与 `backend/storage/sessions/`。目录会按需创建，内容由 Git 忽略。
- 数据库、正式部署和缓存方案仍待团队确认。

当前克隆下来的仓库没有发现额外的“框架书”或其它需求附件；本文件仅记录现有已确认的信息，不替团队推定未确认的决定。

## 目录

```text
backend/
├── public/api/health.php       # API 健康检查
├── public/api/auth/            # 注册、登录、当前用户与退出
├── src/Http/JsonApi.php        # JSON、CORS 与请求方法处理
├── src/Services/UserStore.php  # JSON 用户存储
├── src/Support/AuthSession.php # PHP Session 配置
├── src/Support/                # 本地缓存与日志工具
└── storage/                    # 本地运行数据（Git 忽略）
frontend/
├── assets/css/main.css         # Nuxt UI / Tailwind 样式入口
├── composables/useAuth.ts      # 前端账号状态与请求
├── composables/useAuthModal.ts # 登录/注册弹窗状态
├── composables/useTheme.ts     # 主题模式与自动切换
├── utils/avatar.ts             # 头像表情与配色预设
├── components/AuthModal.vue     # 左图右表单登录弹窗
├── components/ProfileSettings.vue # 头像、签名与偏好设置
├── components/UserAvatar.vue      # 通用账号头像
├── components/MealPlanner.vue      # 菜谱页配餐助手
├── components/IngredientSpotlight.vue # 食材页当季灵感
├── components/FavoriteInsights.vue # 收藏页画像
├── components/AccountProfilePulse.vue # 账号页资料完整度
├── components/RelatedRecipes.vue   # 菜谱详情同菜系推荐
├── components/PageHero.vue      # 子页面视觉页头与照片拼贴
├── components/ThemeToggle.vue  # 导航栏主题切换菜单
├── components/BackToTop.vue    # 全站回到顶部按钮
├── components/TasteExplorer.vue    # 首页口味坐标
├── components/IngredientRadar.vue  # 首页食材分类
├── components/DailyNote.vue        # 首页轮播小贴士
├── pages/account/index.vue     # 登录、注册与账号资料
├── pages/index.vue             # 校园美食首页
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

打开 Nuxt 输出的本地地址。前端请求同源 `/api/**`，由 Nitro 代理到 `http://127.0.0.1:8000`；这样账号 Session Cookie 不会受到 `localhost` 与 `127.0.0.1` 跨站限制。

### 可选环境变量

- `NUXT_API_PROXY_TARGET`：Nitro 代理的 PHP 后端地址，默认 `http://127.0.0.1:8000`。
- `NUXT_PUBLIC_API_BASE`：可选的前端 API 直连地址；默认留空并使用同源代理。
- `CORS_ALLOWED_ORIGINS`：后端允许的逗号分隔 Origin，默认允许 `http://localhost:3000,http://127.0.0.1:3000`。

### 账号与 Session

- 注册、登录、退出和当前用户接口说明见 [账号 API](account-api.md)。
- 密码使用 `password_hash()` 生成哈希，不保存明文；登录成功后调用 `session_regenerate_id(true)` 防止会话固定。
- Session Cookie 使用 `HttpOnly`、`SameSite=Lax`，本地开发通过同源代理访问后端。
- 当前 JSON 文件存储适用于比赛演示。正式上线前应替换为数据库，并增加 HTTPS、登录限流、CSRF Token 和审计日志。

### 主题与图标

- 主题支持 `auto`、`light`、`dark` 三种模式，选择保存在 `localStorage` 的 `sszq-theme`。
- 自动模式按客户端本地时间切换：20:00–07:59 深色，08:00–19:59 浅色，每分钟重新检查一次。
- `nuxt.config.ts` 会在页面绘制前注入一段主题初始化脚本，避免刷新时先闪深色再切浅色。
- 图标使用 [Remix Icon](https://remixicon.com/) 的 Iconify 集合 `@iconify-json/ri`，通过 Nuxt UI 的 `UIcon` 以本地 SVG 渲染。

### 动效

- `app.vue` 为页面切换提供 `page` 过渡，减少页面跳转时的生硬感。
- 带 `.reveal` 类的内容由根组件统一使用 `IntersectionObserver` 在进入视口时显示，并通过 `--reveal-delay` 做卡片错峰。
- 首页口味卡、食材卡、三餐卡和小纸条均有独立悬停/轮播动画。
- `prefers-reduced-motion: reduce` 下会关闭入场与轮播动画。

### 本地缓存与日志

`App\Support\LocalFileCache` 将 JSON 缓存写入 `backend/storage/cache/`，通过过期时间控制 TTL，并使用哈希文件名避免把缓存键直接作为路径。`App\Support\LocalLogger` 将 JSON Lines 写入 `backend/storage/logs/`。健康检查请求会写入一条不包含个人信息或请求正文的日志。

部署环境应为 `backend/storage/` 配置可写权限，并在部署方案确定后替换或扩展本地文件存储。
