# 后台数据管理

后台用于维护菜谱与食材数据，直接读写 `backend/data/` 下的 JSON 文件，保存后前台刷新即可看到变化。

- 页面入口：`/admin`
- 接口入口：`backend/public/api/admin.php`
- 数据读写：`App\Services\FoodRepository`（写）与 `App\Services\FoodCatalog`（前台只读）

## 访问控制

后台沿用前台账号体系，必须先登录（同源 Cookie `sszq_session`）。

- 未登录访问后台接口返回 `401`。
- 默认**任何已登录账号**都可进入，便于比赛现场演示。
- 如需限制管理员，设置环境变量 `ADMIN_USERNAMES`（逗号分隔的用户名），此时其他账号访问返回 `403`：

```bash
ADMIN_USERNAMES=admin01,teacher php -S 127.0.0.1:8000 -t public
```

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

页面还支持深链直接打开编辑面板，便于排查：`/admin?edit=<菜谱id>`、`/admin?editIngredient=<食材id>`。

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

### 写入（POST JSON）

| action | 关键字段 |
| --- | --- |
| `recipe-save` | `id`、`originalId`、`name`、`category`、`difficulty`、`time`、`servings`、`taste`、`summary`、`ingredients[]`、`steps[]`、`tips[]` |
| `recipe-delete` | `id` |
| `ingredient-save` | `id`、`originalId`、`name`、`category`、`season`、`storage`、`pick` |
| `ingredient-delete` | `id`、可选 `force` |

`originalId` 用于修改场景；为空表示新增。修改 `id` 时会同步迁移记录。

## 校验与约束

- 菜谱 / 食材 `id`：2–64 位小写字母、数字或连字符。
- 菜名 ≤ 40 字符，食材名 ≤ 30 字符（按字符而非字节计算，中文不会被误判）。
- 难度仅接受 `easy` / `medium` / `hard`；耗时 1–600 分钟；人份 1–20。
- 菜谱至少 1 个步骤、1 种食材；食材引用必须存在于食材库，且需填写用量。
- 删除仍被菜谱引用的食材会被拒绝（`409`），并返回引用列表。
- 菜谱 id 重复返回 `409`。

## 数据安全

- 写入采用「临时文件 + rename」的原子替换，避免并发写入产生半个文件。
- 写入统一使用 **LF 换行与仓库原有排版**，因此保存后 `git diff` 为空，不会给协作者制造格式冲突。
- 新增记录追加到列表末尾，不重排既有顺序。
- 所有写操作会写入 `backend/storage/logs/` 审计日志（只记录操作与账号，不含正文）。

## 界面说明

- 左侧为模块导航，顶部显示当前账号与「查看前台」。
- 列表支持分类标签与关键词搜索（输入防抖）。
- 编辑使用右侧抽屉：表单在左，食材/步骤/贴士可增删行。
- 食材编辑会显示「正被 N 道菜谱使用」及具体引用，删除前有提示。
- 全站浅色/深色主题自适应，并支持减少动效偏好。
