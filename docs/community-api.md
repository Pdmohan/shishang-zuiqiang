# 社区与个性化 API

这些接口由 `backend/src/Http/Controllers/` 下的控制器实现，路由统一登记在 `backend/src/Routes/api.php`，开发期通过 Nuxt 同源 `/api/**` 代理访问。除公开读取外，写操作需要有效登录 Session。

## 收藏同步

### `GET /api/favorites.php`

返回当前账号的收藏列表。

### `POST /api/favorites.php`

```json
{
  "action": "merge",
  "ids": ["xihongshi-chao-jidan"]
}
```

- `action=add` / `remove` / `toggle`：加入、移除或切换一道菜谱。
- `action=merge`：把访客本地收藏的菜谱 id 合并进账号。
- 收藏只保存菜谱 id 和收藏时间，读取时从菜谱目录补全最新标题与分类。
- 登录后前端会先调用 `merge`，再以服务端结果为准；后续写操作先本地反馈、失败会回滚。

## 冰箱模式

### `GET /api/fridge.php?ids=fanqie,jidan`

返回能做的菜谱、匹配食材、缺少食材和覆盖率。排序优先考虑主料缺少更少、覆盖率更高的菜谱。

## 批量菜谱

### `GET /api/recipe-batch.php?ids=<逗号分隔>`

最多返回 24 条菜谱详情，供一周饭单汇总购物清单使用。

## 评价

### `GET /api/reviews.php?recipeId=<id>`

返回菜谱评价列表、平均分和 1–5 星分布。

### `POST /api/reviews.php`

```json
{
  "recipeId": "xihongshi-chao-jidan",
  "rating": 5,
  "comment": "番茄味很足。"
}
```

- 评分 1–5 星，评价最多 300 个字符。
- 同一账号对同一道菜只保留一条评价，再次提交会更新。

## 拼饭

### `GET /api/meetups.php`

返回拼饭邀请、参与者和状态。

### `POST /api/meetups.php`

- `action=create`：创建邀请。
- `action=join`：加入。
- `action=leave`：退出（发起人不能直接退出）。
- `action=cancel`：发起人取消。

## 投稿

### `GET /api/submissions.php`

返回当前账号的投稿记录与审核状态。

### `POST /api/submissions.php`

提交菜名、分类、难度、耗时、份量、简介、食材、步骤和小贴士。后台审核通过后会写入菜谱库。

- 服务端会按当前食材库与分类表重新清洗：不存在的食材 id 直接丢弃，食材不足两种、步骤不足两步返回 `422`。
- 同一账号同时挂着 5 篇待审投稿后，继续提交返回 `429`（带 `Retry-After`），避免把审核列表刷满。

## 榜单与浏览

- `GET /api/rankings.php`：按浏览、收藏、评价数和平均分生成本周榜单。
- `POST /api/recipe-view.php`：记录一次菜谱浏览。

## 后台审核

- `GET /api/admin.php?action=submissions`：投稿列表（含 `pending` 数量）。
- `POST /api/admin.php?action=submission-approve`：通过并收录。收录前按当前食材库/分类表重新校验，失效返回 `422` 与逐项原因；同分类已有同名菜谱返回 `409`，确认重复收录时带 `force: true`。
- `POST /api/admin.php?action=submission-reject`：退回并附审核备注。

删除账号时，该账号的投稿会一并删除；已经收录成菜谱的内容保留（菜谱自身是独立数据）。

社区内容当前写入 `backend/storage/community/community.json`，账号收藏按用户写入 `backend/storage/favorites/<userId>.json`，均使用 `flock()` 串行写入；正式部署应迁移到数据库。
