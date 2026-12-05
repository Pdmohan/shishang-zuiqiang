# 食材营养详情接口

食材详情页会调用后端代理的 UApi 营养详情接口，展示每 100g 的热量、蛋白质、脂肪、碳水、膳食纤维、钠和健康提示。

## 接口

```text
GET /api/ingredient-nutrition.php?name=番茄
GET /api/ingredient-nutrition.php?code=fc5803bb
```

`name` 与 `code` 二选一。前端的本地食材只有名称，因此默认按名称查询。

## 上游服务

```text
GET https://uapis.cn/api/v1/food/ingredient/detail
```

UApi 的匿名额度按调用方 IP 计算，并且浏览器直连没有 CORS 头，因此请求必须由 PHP 后端发起。

## 缓存与环境

- 成功结果缓存在 `backend/storage/cache/nutrition/`，默认 7 天。
- PHP 需要启用 `curl`（建议同时配置 CA 证书）。
- 如果服务器缺少 cURL，会退回 `file_get_contents`，此时需要启用 `openssl` 和 `allow_url_fopen`。

## 前端位置

`frontend/components/IngredientNutrition.vue` 会在食材详情中渲染营养卡片。后端不可用时卡片自动隐藏，不影响食材和菜谱浏览。
