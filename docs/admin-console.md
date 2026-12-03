# 后台数据管理

后台用于维护菜谱与食材数据，直接读写 `backend/data/` 下的 JSON 文件，保存后前台刷新即可看到变化。

- 页面入口：`/admin`
- 界面样式：后台单独使用 [Tabler](https://www.bootmb.com/themes/tabler/)（Bootstrap 5 后台模板，MIT）的 `tabler.min.css`，文件放在 `frontend/public/vendor/tabler/`，仅在 `/admin` 页面通过 `useHead` 挂载，前台页面不受影响
- 深浅色：由 `composables/useAdminTheme.ts` 管理，顶栏右上角的太阳/月亮按钮可切换「跟随系统 / 浅色 / 深色」，默认跟随系统（`prefers-color-scheme`），系统切换时无需刷新立即生效；手动选择写入 `localStorage` 的 `sszq-admin-theme`，与前台「跟随时间」的主题偏好互不影响
- 接口入口：`GET/POST /api/admin.php?action=xxx`，由 `backend/src/Http/Controllers/AdminController.php` 分发到 `Admin/` 下的页面、内容、账号、审核四个控制器
- 数据读写：`App\Services\FoodRepository`（写）与 `App\Services\FoodCatalog`（前台只读）

## 访问控制

后台沿用前台账号体系，必须先登录（同源 Cookie `sszq_session`）。

- 未登录访问后台接口返回 `401`。
- 登录了但**不是管理员**返回 `403`，页面上会显示「没有后台权限」，并提示去用户管理里授权。
- 管理员的判定有两种，按优先级：

| 方式 | 怎么设置 | 说明 |
| --- | --- | --- |
| 账号角色 | 用户记录里的 `role: admin` | 默认方式，可在后台「用户管理」里直接改 |
| 用户名白名单 | 环境变量 `ADMIN_USERNAMES` | 设置后**只**认名单，角色字段只作展示 |

```bash
ADMIN_USERNAMES=admin01,teacher php -S 127.0.0.1:8000 -t public
```

- 历史数据没有 `role` 字段时，**首次进入后台会自动把最早注册的账号提升为管理员**，避免升级后没人能进。
- 不允许取消自己的管理权限，也不允许把最后一个管理员降级或删除（都返回 `409`）。
- 注册入口默认开放，设置 `ALLOW_REGISTRATION=0` 关闭；同一 IP 每小时最多注册 10 个账号。
- 登录失败按「账号 5 次 / IP 20 次（15 分钟内）」限流，超限返回 `429` 并带 `Retry-After`。

### 本地首次进入

账号数据存在 `backend/storage/users/users.json`，属于本地运行产物（已被 `.gitignore` 忽略）。首次验证时先注册一个账号，再登录进后台：

```bash
curl -X POST http://127.0.0.1:8000/api/auth/register.php \
  -H "Content-Type: application/json" \
  -d '{"username":"admin01","password":"admin123456","displayName":"管理员"}'
```

注册后打开 http://localhost:3000/admin ，用同一账号登录即可。清空 `users.json` 相当于重置所有账号。

## 功能模块

| 模块 | 路由参数 | 能做什么 |
| --- | --- | --- |
| 数据总览 | `?module=overview` | 查看菜谱/食材/分类数量、分类分布、数据体检结果 |
| 菜谱管理 | `?module=recipes` | 按分类与关键词筛选、新增、编辑、删除菜谱 |
| 食材管理 | `?module=ingredients` | 按分类与关键词筛选、新增、编辑、删除食材 |
| 用户管理 | `?module=users` | 查看账号、角色、在线状态、收藏数与菜单数，新增、改昵称/用户名/角色、重置密码、删除 |
| 操作日志 | `?module=logs` | 查看谁在什么时候改了哪条菜谱/食材/账号，支持按类别、时间、关键词筛选 |
| 投稿审核 | `?module=submissions` | 查看用户投稿、通过并写入菜谱库，或填写原因退回 |

页面还支持深链直接打开编辑面板，便于排查：`/admin?edit=<菜谱id>`、`/admin?editIngredient=<食材id>`。

## 用户管理

账号数据来自 `backend/storage/users/users.json`，字段与前台注册完全一致，因此后台新增的账号可以立刻在前台登录。

- **在线判定**：扫描 `backend/storage/sessions/`，读取每个会话文件里的 `user_id` 与修改时间；
  **30 分钟内有活动视为在线**。纯只读，不修改任何会话。
- **最近活动**：取该账号所有会话文件的最近修改时间，格式化为「刚刚 / N 分钟前 / N 小时前 / N 天前」。
- **当前账号**：表格中标记「本人」，删除按钮禁用——不能删掉自己正在用的号。
- **删除账号**会同时销毁该账号的全部会话文件，使其立即掉线，不会留下可用的登录态。
- **重置密码**通过 `password_hash` 重新生成哈希，不存明文。
- **收藏数**（本版新增）：收藏已从浏览器 `localStorage` 迁移到账号级存储
  `backend/storage/favorites/<userId>.json`，用户表直接显示服务端真实数量。
  未登录时点的心形仍只存访客本地，登录后由前端调用 `merge` 自动并入账号。
- 删除账号时会一并清掉该账号的收藏文件、菜单文件与全部会话。
- **菜单数**（本版新增）：用户在前台「收藏页 → 保存菜单」保存的搭配，
  存在 `backend/storage/menus/<userId>.json`，后台直接显示数量，方便判断功能使用情况。
- 用户名唯一性在写入时校验（不区分大小写），冲突返回 `409`。

## 操作日志

后台的每一次写操作都会留下一条记录，用于两个人共同维护数据时追溯改动。

- 存储：`backend/storage/audit/YYYY-MM.jsonl`（按月一个文件，一行一条 JSON）。
- 记录内容：时间（UTC，前端按本地时区显示）、操作人（id / 用户名 / 昵称）、动作、对象、变更字段、IP。
- 已覆盖的动作：`recipe.create/update/delete`、`ingredient.create/update/delete`、
  `user.create/update/password/delete`、`system.login`、`system.login_failed`。
- 「修改」会对比保存前后的字段，只记变化项（如「食材、步骤」），不保存正文快照，因此日志很小。
- 保留最近 **12 个月**，写入时自动清理更早的月份文件。
- 删除账号的记录会带上被清理的会话、收藏、菜单数量，便于事后核对。
- 日志写失败不会影响业务本身（`record()` 返回 `false`，不抛错）。

`system.login_failed` 由 `auth/login.php` 写入，操作人显示为「访客」，不计入操作人统计。

## 接口

所有接口都需要登录态，`action` 通过查询参数传入。

### 读取

| action | 说明 |
| --- | --- |
| `overview` | 总数、分类分布、问题数量、当前账号 |
| `recipes` | 菜谱列表，支持 `category`、`keyword` 过滤 |
| `recipe` | 单个菜谱详情，附带分类与食材库（需 `id`） |
| `ingredients` | 食材列表，支持 `category`、`keyword` 过滤，附带被引用次数 |
| `ingredient` | 单个食材详情，附带使用它的菜谱（需 `id`） |
| `audit` | 数据一致性体检 |
| `audit-log` | 操作日志分页列表，支持 `category`（recipe/ingredient/user/system）、`keyword`、`days`、`actor`、`limit`、`offset` |
| `users` | 账号列表（含角色、在线状态、最近活动、是否本人），支持 `keyword` 过滤（传「在线」/「离线」按状态筛） |
| `submissions` | 全部用户投稿与待审核数量 |
| `data-cleanup` | 仅 POST：清理收藏与菜单里指向已删除菜谱的失效引用 |

### 写入（POST JSON）

| action | 关键字段 |
| --- | --- |
| `recipe-save` | `id`、`originalId`、`name`、`category`、`difficulty`、`time`、`servings`、`taste`、`summary`、`ingredients[]`、`steps[]`、`tips[]` |
| `recipe-delete` | `id` |
| `ingredient-save` | `id`、`originalId`、`name`、`category`、`season`、`storage`、`pick` |
| `ingredient-delete` | `id`、可选 `force` |
| `user-save` | `id`（为空则新建）、`username`、`displayName`、`role`（`admin` / `user`）、`password`（仅新建时必填） |
| `user-password` | `id`、`password`（8–72 字符） |
| `user-delete` | `id`（不能是当前登录账号，否则 `409`） |
| `submission-approve` | `id`、可选 `force`（同分类已有同名菜谱时必填）；校验通过后生成唯一菜谱 id 写入菜谱库 |
| `submission-reject` | `id`、`note`（会显示给投稿人） |

`originalId` 用于修改场景；为空表示新增。修改 `id` 时会同步迁移记录。

## 校验与约束

- 菜谱 / 食材 `id`：2–64 位小写字母、数字或连字符。
- 菜名 ≤ 40 字符，食材名 ≤ 30 字符（按字符而非字节计算，中文不会被误判）。
- 难度仅接受 `easy` / `medium` / `hard`；耗时 1–600 分钟；人份 1–20。
- 菜谱至少 1 个步骤、1 种食材；食材引用必须存在于食材库，且需填写用量。
- 删除仍被菜谱引用的食材会被拒绝（`409`），并返回引用列表。
- 菜谱 id 重复返回 `409`。
- 用户名：3–24 位字母、数字或下划线，不区分大小写唯一；昵称 2–20 字符（按字符计）。
- 账号密码：8–72 字符；删除当前登录账号返回 `409`。
- `role` 只接受 `admin` / `user`；不能取消自己的管理权限，也不能降级/删除最后一个管理员，均返回 `409`。
- 删除菜谱会级联清理所有账号收藏与菜单里指向它的 id，统计与用户看到的数量始终一致。

## 数据安全

- 写入采用「临时文件 + rename」的原子替换，避免并发写入产生半个文件。
- 写入统一使用 **LF 换行与仓库原有排版**，因此保存后 `git diff` 为空，不会给协作者制造格式冲突。
- 新增记录追加到列表末尾，不重排既有顺序。
- 未捕获异常统一返回 JSON（含 `requestId`），不会把 PHP 堆栈和绝对路径返回给前端；详情只写 `storage/logs/php-YYYY-MM-DD.log`。
- 所有写操作会写入两层日志：
  - `backend/storage/logs/app-YYYY-MM-DD.log`：运行流水（`LocalLogger`，排查报错用）；
  - `backend/storage/audit/YYYY-MM.jsonl`：可读的操作日志（后台「操作日志」模块展示）。

## 投稿审核

- 投稿保存在 `backend/storage/community/community.json`，状态为 `pending` / `approved` / `rejected`。
- 后台只允许处理 `pending` 投稿，重复操作返回 `409`。
- 通过时自动生成 `user-<hash>` 形式的菜谱 id，并检查与现有菜谱不冲突。
- **收录前会按当前数据重新校验**：投稿是几天前提交的，期间分类可能被删、食材可能下架。校验不通过返回 `422`，并在 `errors` 里说明是哪一项，此时应该退回让作者修正，而不是硬写进菜谱库；已下架但仍有其他有效食材时，会剔除该食材并在响应 `data.droppedIngredients` 里列出。
- **同名菜谱会被拦一次**：同分类下已有同名菜，默认 `409` 并返回 `data.duplicateRecipeId`；确认要再收录一份时带 `force: true` 重发。
- 收录与退回都会在投稿里记录 `reviewedBy`（审核人昵称）与 `updatedAt`，界面显示「收录人 / 退回人」。
- 退回时保留审核备注，投稿人可在 `/submit` 查看并重新投稿。
- 删除账号会同时清掉该账号的投稿（已收录成菜谱的内容不受影响）。
- 审核操作会写入本地审计日志，不记录投稿正文。

## 界面说明

- 左侧为模块导航，顶部显示当前账号与「查看前台」。
- 列表支持分类标签与关键词搜索（输入防抖）。
- 编辑使用右侧抽屉：表单在左，食材/步骤/贴士可增删行。
- 食材编辑会显示「正被 N 道菜谱使用」及具体引用，删除前有提示。
- 用户管理顶部汇总「账号总数 / 管理员数 / 当前在线 / 活动会话」，可按全部、在线、离线筛选并搜索用户名或昵称；角色以徽标显示在昵称旁，编辑抽屉里可切换。
- 操作日志按类别与时间范围筛选，顶部汇总范围内条数、今日条数与操作人数；列表按时间倒序，支持「加载更多」。
- 数据总览的「数据体检」下方有「立即清理」，用于一次性清掉失效引用。
- 全站浅色/深色主题自适应，并支持减少动效偏好。
