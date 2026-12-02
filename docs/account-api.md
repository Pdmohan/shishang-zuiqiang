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

## 存储与安全

- 用户数据：`backend/storage/users/users.json`，文件由 `flock()` 加锁读写。
- Session 文件：`backend/storage/sessions/`。
- 以上目录均被 Git 忽略，不应把真实账号数据提交到仓库。
- 密码使用 PHP `password_hash()` 和 `password_verify()`。
- 当前版本面向比赛演示，尚未加入邮箱验证、找回密码、登录限流、CSRF Token 和多设备会话管理。
