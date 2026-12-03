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
├── public/api/favorites.php    # 账号收藏同步
├── public/api/fridge.php       # 按现有食材匹配菜谱
├── public/api/recipe-batch.php # 批量读取菜谱详情
├── public/api/canteens.php     # 食堂窗口数据
├── public/api/reviews.php      # 菜谱评价
├── public/api/meetups.php      # 拼饭邀请
├── public/api/submissions.php  # 用户投稿
├── public/api/rankings.php     # 本周榜单
├── public/api/recipe-view.php  # 浏览统计
├── public/api/menus.php        # 账号菜单保存
├── src/Http/JsonApi.php        # JSON、CORS 与请求方法处理
├── src/Services/UserStore.php  # JSON 用户存储
├── src/Services/FavoriteStore.php    # 账号收藏持久化
├── src/Services/MenuPlanStore.php    # 账号菜单持久化
├── src/Services/CommunityStore.php   # 评价、拼饭、投稿与浏览
├── src/Support/AuthSession.php # PHP Session 配置
├── src/Support/                # 本地缓存与日志工具
└── storage/                    # 本地运行数据（Git 忽略）
frontend/
├── assets/css/main.css         # Nuxt UI / Tailwind 样式入口
├── composables/useAuth.ts      # 前端账号状态与请求
├── composables/useAuthModal.ts # 登录/注册弹窗状态
├── composables/useTheme.ts     # 主题模式与自动切换
├── composables/useFavorites.ts # 本地 + 账号收藏同步
├── composables/useCookingHistory.ts # 做饭记录
├── composables/useMealPlan.ts  # 一周饭单本地存储
├── composables/useMenuPlan.ts  # 账号级菜单保存
├── composables/useLocalWeather.ts # 网络定位与实时天气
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
├── components/WeeklyMenuBoard.vue  # 首页一周早餐/午餐/晚餐灵感
├── components/RecipeSpotlight.vue  # 菜谱页主厨精选
├── components/RecipeFlavorProfile.vue # 菜谱详情口味坐标
├── components/RecipePairingBoard.vue  # 菜谱详情一桌搭配
├── components/RecipeServingScaler.vue # 菜谱详情人数与用量换算
├── components/SeasonalHarvest.vue  # 食材页四季菜场
├── components/IngredientPairingLab.vue # 食材详情同买搭配
├── components/FavoriteMenuComposer.vue # 收藏页小菜单编辑器
├── components/FavoriteStarter.vue  # 收藏空状态起步推荐
├── components/KitchenPersona.vue   # 账号页厨房人格
├── components/AccountStarterTrail.vue # 游客账号引导
├── components/ForYou.vue           # 首页个性化推荐
├── components/WeeklyRankings.vue   # 本周榜单
├── components/CookingMode.vue      # 全屏做饭模式
├── components/CookingHistory.vue   # 做饭记录
├── components/IngredientSubstitutes.vue # 食材替换建议
├── components/MenuShareButton.vue  # 菜单分享卡片
├── components/RecipeReviews.vue    # 评价与评分
├── components/SavedMenus.vue       # 收藏页的已保存菜单
├── components/AccountBadges.vue    # 账号徽章
├── components/HealthProfileForm.vue # 健康档案设置
├── components/HealthPlanBoard.vue  # 最近饮食复盘与健康饭单
├── components/WeatherFoodDuo.vue   # 地区风味与天气舒适餐双模块
├── components/DessertSpotlight.vue # 首页甜品收尾推荐
├── utils/recipeTheme.ts            # 菜系渐变配色
├── utils/ingredientAmount.ts       # 食材用量按人数换算
├── utils/ingredientSubstitutes.ts  # 食材替换建议
├── utils/health.ts                 # BMI、参考能量与健康选项
├── utils/weather.ts                # 天气码与舒适餐推荐
├── utils/regionalFood.ts           # 地方菜系与风味映射
├── pages/account/index.vue     # 登录、注册与账号资料
├── pages/index.vue             # 校园美食首页
├── pages/explore/index.vue     # 新功能探索入口
├── pages/fridge/index.vue      # 冰箱模式
├── pages/planner/index.vue     # 一周饭单与购物清单
├── pages/canteens/index.vue    # 食堂窗口
├── pages/meetups/index.vue     # 拼饭广场
├── pages/submit/index.vue      # 用户投稿菜谱
├── pages/health/index.vue      # 健康饮食规划
├── plugins/pwa.client.ts       # 生产环境 Service Worker 注册
├── public/manifest.webmanifest # PWA manifest
├── public/sw.js                # 离线缓存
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

### PWA 与离线

- `public/manifest.webmanifest` 提供 PWA 安装信息，`plugins/pwa.client.ts` 只在生产构建注册 `/sw.js`。
- 常用页面、菜谱/食材/食堂 API 和静态资源会写入 `sszq-shell-v1` 缓存；导航请求采用网络优先、失败回退缓存。
- 账号、后台和写操作接口不进入离线缓存，避免缓存登录态或提交结果。
- 已验证生产预览下 Service Worker 能控制页面，断网后仍可打开访问过的 `/recipes`。

### 本地数据键

- `sszq-theme`：主题模式。
- `shishang-zuiqiang:favorites:v1`：本地收藏缓存；登录后与账号云端收藏合并。
- `shishang-zuiqiang:cooking-history:v1`：做饭记录。
- `shishang-zuiqiang:meal-plan:v1`：一周饭单。
- `shishang-zuiqiang:fridge:v1`：冰箱模式已选食材。

### 动效

- `app.vue` 为页面切换提供 `page` 过渡，减少页面跳转时的生硬感。
- 带 `.reveal` 类的内容由根组件统一使用 `IntersectionObserver` 在进入视口时显示，并通过 `--reveal-delay` 做卡片错峰。
- 首页口味卡、食材卡、三餐卡和小纸条均有独立悬停/轮播动画。
- 一周便当、主厨精选、口味坐标、四季菜场、收藏菜单和厨房人格都带有独立的切换或错峰动画。
- 菜谱详情搭配模块会读取菜谱库，按主菜类型自动挑选主食、汤羹与小菜，避免使用不匹配的菜品图片。
- 菜谱详情人数步进器会在 1–20 人份之间换算数字用量，克数、毫升和勺数等会同步更新，`适量 / 少许` 保持原样。
- 全站线性进度条会在原有渐变上叠加流动斜纹；菜谱备料与做法进度按红、蓝、绿三态变化，全部完成时进入高亮脉冲状态；`prefers-reduced-motion: reduce` 下保留静态条纹并停止动画。
- `prefers-reduced-motion: reduce` 下会关闭入场与轮播动画。

### 本地缓存与日志

`App\Support\LocalFileCache` 将 JSON 缓存写入 `backend/storage/cache/`，通过过期时间控制 TTL，并使用哈希文件名避免把缓存键直接作为路径。`App\Support\LocalLogger` 将 JSON Lines 写入 `backend/storage/logs/`。健康检查请求会写入一条不包含个人信息或请求正文的日志。

部署环境应为 `backend/storage/` 配置可写权限，并在部署方案确定后替换或扩展本地文件存储。

## 后端环境要求与自检

### PHP 扩展

项目按「无第三方依赖」运行，除 `json`（默认内置）外，只强烈建议启用 `mbstring`：

- 启用 `mbstring` 时，昵称等中文字段的长度按字符计算。
- 未启用 `mbstring` 时，`JsonApi::textLength()` 会依次回退到 `iconv_strlen()` 和手写 UTF-8 计数，因此**中文昵称不会因字节数被误判超长**。
- 注意：phpStudy 等集成环境常默认注释掉 `mbstring`，需在 `php.ini` 中取消 `extension=mbstring` 的注释，并确认 `extension_dir` 指向真实 `ext` 目录。

### 接口自检清单

后端启动后（`php -S 127.0.0.1:8000 -t public`），可用下列检查确认环境正常：

| 检查项 | 期望 |
| --- | --- |
| `GET /api/health.php` | `200`，返回 `status: ok` |
| `GET /api/recipes.php` | `200`，返回 `categories` 与 83 条菜谱 |
| `GET /api/recipe.php?id=<id>` | `200`；不存在 id 返回 `404`；缺 id 返回 `400` |
| `GET /api/ingredients.php` | `200`，返回 135 条食材 |
| `GET /api/ingredient.php?id=<id>` | `200`，`recipes` 字段含主料/辅料角色 |
| `GET /api/fridge.php?ids=fanqie,jidan` | `200`，按匹配度返回可做菜谱 |
| `GET /api/recipe-batch.php?ids=<ids>` | `200`，返回菜谱详情数组 |
| `GET /api/canteens.php` | `200`，返回食堂与窗口数据 |
| `GET /api/rankings.php` | `200`，返回本周榜单 |
| `GET /api/reviews.php?recipeId=<id>` | `200`，返回评价与评分汇总 |
| 登录后 `GET/POST /api/favorites.php` | `200`，收藏可合并并写回账号 |
| 登录后 `POST /api/meetups.php` | 可创建、加入、退出或取消拼饭 |
| 登录后 `POST /api/submissions.php` | `201`，返回待审核投稿 |
| 后台 `GET /api/admin.php?action=submissions` | `200`，返回投稿列表与待审核数量 |
| `POST /api/auth/register.php` | 成功 `201`；重复用户名 `409`；非法字段 `422` |
| `POST /api/auth/login.php` | 正确 `200` 并种 `sszq_session`；错误 `401` |
| `GET /api/auth/me.php` | 已登录返回用户；未登录 `data.user` 为 `null` |
| `POST /api/auth/logout.php` | `200`，之后 `me.php` 返回 `null` |
| 方法不匹配 | `405` 且带 `Allow` 头 |
| 非法 JSON / 超长 body | `400` / `413` |
| 经 Nuxt 代理 `GET /api/recipes.php` | `200`，中文正常（同源 Cookie 可用） |

### 已验证的边界行为

- 并发注册同名用户时，`flock()` 生效，只会写入一条记录，其余返回 `409`。
- 密码只保存 `password_hash()` 结果，`backend/storage/users/users.json` 中检索不到明文。
- 日志只记录事件名与方法，不记录密码、用户名、Cookie。
- 中文昵称边界：2 字符通过、21 字符拒绝。
- CORS 不反射未授权 Origin；`auth/*` 响应额外带 `Access-Control-Allow-Credentials: true`。
- 本地文件存储为演示级方案，正式上线前仍需替换为数据库并补充限流、CSRF 与审计日志。
