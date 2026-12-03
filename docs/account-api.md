# 账号 API

账号接口位于 `backend/public/api/auth/`，请求和响应均为 JSON。前端通过同源 `/api/auth/**` 调用，由 Nitro 代理到 PHP。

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

### `POST /api/auth/login.php`

```json
{
  "username": "xiaoming",
  "password": "campus1234"
}
```

- 成功返回 `200`，并通过 `sszq_session` Cookie 建立登录状态。
- 用户名或密码错误统一返回 `401`，不区分具体原因。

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
  }
}
```

- 头像表情和配色由前端预设选项提供，后端使用白名单校验。
- `taste` 支持：空字符串、酸甜、香辣、清爽、鲜香。
- `maxTime` 支持：`null`、20、30、45。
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

## 存储与安全

- 用户数据：`backend/storage/users/users.json`，文件由 `flock()` 加锁读写。
- 收藏数据：`backend/storage/favorites/<userId>.json`，同样加锁 + 原子写。
- Session 文件：`backend/storage/sessions/`。
- 以上目录均被 Git 忽略，不应把真实账号数据提交到仓库。
- 密码使用 PHP `password_hash()` 和 `password_verify()`。
- 当前版本面向比赛演示，尚未加入邮箱验证、找回密码、登录限流、CSRF Token 和多设备会话管理。
