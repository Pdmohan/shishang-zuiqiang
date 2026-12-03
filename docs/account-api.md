# 账号 API

账号接口在 `backend/src/Http/Controllers/AuthController.php`，路由登记在 `backend/src/Routes/api.php`，请求和响应均为 JSON。前端通过同源 `/api/auth/**` 调用，由 Nitro 代理到 PHP；对外路径保持 `/api/auth/login.php` 这种带后缀的形式，由中间件统一去掉后缀。

## 接口

### `POST /api/auth/register.php`

```json
{
  "displayName": "小明",
  "username": "xiaoming",
  "password": "campus1234"
}
```

- 用户名：3–24 位字母、数字或下划线，不区分大小写。
- 昵称：2–20 个字符。
- 密码：8–72 个字符。
- 成功返回 `201` 和当前用户；用户名重复返回 `409`。
- 注册出来的账号角色固定为 `user`，进不了后台。
- 设置环境变量 `ALLOW_REGISTRATION=0` 可关闭注册（返回 `403`）；同一 IP 每小时最多注册 10 个（返回 `429`）。

### `POST /api/auth/login.php`

```json
{
  "username": "xiaoming",
  "password": "campus1234"
}
```

- 成功返回 `200`，并通过 `sszq_session` Cookie 建立登录状态。
- 用户名或密码错误统一返回 `401`，不区分具体原因。
- 失败限流：同一账号 15 分钟内错 5 次、同一 IP 错 20 次，锁定 10 分钟；此时返回 `429` 并带 `Retry-After`（秒）。
- 登录成功后清除该账号的失败计数。

### `GET /api/auth/me.php`

返回当前 Session 对应的用户；未登录时 `data.user` 为 `null`。

```json
{
  "status": "ok",
  "data": {
    "user": {
      "id": "用户 ID",
      "username": "xiaoming",
      "displayName": "小明",
      "createdAt": "2026-12-01T12:00:00+00:00",
      "avatarEmoji": "🍜",
      "avatarColor": "amber",
      "bio": "今天也要认真吃饭。",
      "preferences": {
        "taste": "香辣",
        "maxTime": 30
      },
      "health": {
        "height": 170,
        "weight": 60,
        "age": 20,
        "sex": "female",
        "activity": "light",
        "goal": "balanced",
        "diet": ["low-oil", "low-sugar"]
      }
    }
  }
}
```

### `POST /api/auth/profile.php`

登录后可更新个人资料与偏好：

```json
{
  "displayName": "小明",
  "bio": "今天也要认真吃饭。",
  "avatarEmoji": "🍜",
  "avatarColor": "amber",
  "preferences": {
    "taste": "香辣",
    "maxTime": 30
  },
  "health": {
    "height": 170,
    "weight": 60,
    "age": 20,
    "sex": "female",
    "activity": "light",
    "goal": "balanced",
    "diet": ["low-oil", "low-sugar"]
  }
}
```

- 头像表情和配色由前端预设选项提供，后端使用白名单校验。
- `taste` 支持：空字符串、酸甜、香辣、清爽、鲜香。
- `maxTime` 支持：`null`、20、30、45。
- `health` 可省略；省略时保留账号原有健康档案，兼容旧版个人设置表单。
- `height`：`null` 或 120–230 厘米；`weight`：`null` 或 30–200 千克；`age`：`null` 或 12–100 岁。
- `sex`：`female` / `male` / `other`；`activity`：`low` / `light` / `moderate` / `high`；`goal`：`balanced` / `lose` / `gain`。
- `diet` 支持：`low-oil`、`low-sugar`、`low-salt`、`no-spicy`、`no-seafood`。
- 更新成功后返回最新 `user`；未登录返回 `401`，字段不合法返回 `422`。

### `POST /api/auth/logout.php`

清除 Session 和登录 Cookie，返回 `{"status":"ok"}`。

## 收藏 API

收藏按账号保存在服务端，未登录访问一律返回 `401`。接口统一为 `GET|POST /api/favorites.php`，写操作通过 `?action=` 指定。

| 操作 | 请求 | 说明 |
| --- | --- | --- |
| 读取 | `GET /api/favorites.php` | 返回当前账号的收藏，按收藏时间倒序 |
| 加入 | `POST ?action=add` `{"id":"xihongshi-chao-jidan"}` | 重复加入不报错，保持原位置 |
| 移除 | `POST ?action=remove` `{"id":"..."}` | 幂等；菜谱已删除时也能清理 |
| 切换 | `POST ?action=toggle` `{"id":"..."}` | 已收藏则移除，否则加入 |
| 合并 | `POST ?action=merge` `{"ids":["...","..."]}` | 登录时把访客本地收藏并入账号 |

成功统一返回：

```json
{
  "status": "ok",
  "data": [
    {
      "id": "xihongshi-chao-jidan",
      "name": "西红柿炒鸡蛋",
      "category": "home",
      "categoryName": "家常热菜",
      "difficulty": "easy",
      "time": 15,
      "servings": 2,
      "taste": "酸甜",
      "summary": "…",
      "image": null,
      "addedAt": "2026-12-03T00:05:42+00:00"
    }
  ],
  "count": 1
}
```

- 只存「菜谱 id + 收藏时间」，名称、分类等字段在读取时从菜谱目录现取，菜谱改名后收藏列表会同步更新。
- 加入不存在的菜谱返回 `404`；id 非法返回 `400`；单账号上限 200 条。
- 读取时自动略过已被删除的菜谱，不会出现点进去 404 的收藏。

前端行为：未登录时收藏只写 `localStorage`（游客模式）；登录后自动调用 `merge` 把本地收藏并入账号，并以服务端结果为准；退出登录后回到游客自己的本地列表。

## 我的菜单 API

收藏是「存菜」，菜单是「用菜」：把几道菜编成一顿，按账号存下来，下次直接打开。
同样要求登录，未登录返回 `401`。接口为 `GET|POST /api/menus.php`。

| 操作 | 请求 | 说明 |
| --- | --- | --- |
| 列表 | `GET /api/menus.php` | 按更新时间倒序，附带每道菜的展示字段与总耗时 |
| 保存 | `POST ?action=save` `{"name":"…","note":"…","items":["id1","id2"]}` | 不带 `id` 为新建，返回 `201` |
| 更新 | `POST ?action=save` `{"id":"…","name":"…","items":[…]}` | id 必须属于当前账号，`createdAt` 保留 |
| 删除 | `POST ?action=delete` `{"id":"…"}` | 幂等地删掉，重复删返回 `404` |

返回结构：

```json
{
  "status": "ok",
  "data": {
    "id": "f410e7e0d01c62e0",
    "name": "周三晚餐",
    "note": "两个人，快手为主",
    "items": [{ "id": "gongbao-jiding", "name": "宫保鸡丁", "time": 30, "…": "…" }],
    "totalTime": 60,
    "createdAt": "2026-12-03T00:23:48+00:00",
    "updatedAt": "2026-12-03T00:24:11+00:00"
  }
}
```

- 单账号最多 **50 份**菜单，单份最多 **12 道**菜，超出返回 `409`。
- 名称为空时由服务端补默认名；名称上限 30 字、备注 200 字，超长返回 `422`。
- 只存菜谱 id，菜谱修改后菜单列表自动跟随；菜谱被删除后该项自动略过，整份菜单都被删空则不展示。
- 前端在收藏页的菜单编排器上提供「保存菜单」，保存后可在「我的菜单」里载入回编排器继续改。

## 存储与安全

- 用户数据：`backend/storage/users/users.json`，文件由 `flock()` 加锁读写。
- 收藏数据：`backend/storage/favorites/<userId>.json`，同样加锁 + 原子写。
- 菜单数据：`backend/storage/menus/<userId>.json`，同样加锁 + 原子写。
- Session 文件：`backend/storage/sessions/`。
- 以上目录均被 Git 忽略，不应把真实账号数据提交到仓库。
- 密码使用 PHP `password_hash()` 和 `password_verify()`。
- 当前版本面向比赛演示，尚未加入邮箱验证、找回密码、CSRF Token 和多设备会话管理；账号仍存在 JSON 文件里，等数据库申请下来整体替换 `UserStore` 即可。
- 角色字段 `role`（`admin` / `user`）随用户对象一起返回，后台据此控制访问。
