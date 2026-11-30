# 食上最强

> 学校软件设计大赛参赛项目 · 校园美食发现与拼饭协作平台

## 项目简介

「食上最强」希望解决校园生活中三个高频问题：**今天吃什么、去哪里吃、和谁一起吃**。项目将围绕食堂与周边商家信息、真实评价、个性化推荐和拼饭组队展开，具体功能以团队评审后的需求文档为准。

当前仓库处于项目启动阶段，用于承载产品文档、设计稿、源代码和协作记录。

## 项目目标

- 帮助同学更快找到符合口味、预算和距离要求的餐食
- 汇集可信的校园餐饮评价，减少“踩雷”
- 支持同学之间发起拼饭、共享优惠和约饭
- 形成完整、可演示、可答辩的软件作品

## 功能规划

以下内容为第一版功能草案，将在需求评审后拆分优先级：

- 食堂、档口和周边商家浏览
- 菜品搜索、筛选与收藏
- 评分、评价与图片分享
- 基于口味、预算和场景的推荐
- 拼饭组队与约饭信息
- 个人主页与美食记录

## 技术栈

当前已确定的基础技术方案：

- 前端：Nuxt 3（Vue.js）+ Nuxt UI
- 后端：PHP 8.2+，先以轻量 JSON API 起步
- 缓存与日志：开发期写入仓库内 `backend/storage/cache/` 和 `backend/storage/logs/`，运行数据由 Git 忽略
- 数据库、登录鉴权、图片存储与部署方式：待团队评审

## 目录结构

```text
.
├─ backend/              # PHP JSON API 与本地缓存/日志
├─ frontend/             # Nuxt 3 + Nuxt UI
├─ docs/                 # 需求、设计、接口和会议记录
├─ .github/              # Issue 与 Pull Request 模板
├─ README.md             # 项目说明
└─ CONTRIBUTING.md       # 团队协作规范
```

## 本地开发

环境要求：Node.js 20+、npm、PHP 8.2+。当前项目尚无外部 PHP 依赖。

```bash
# 前端
cd frontend
npm install
npm run dev

# 另开终端启动后端
cd backend
php -S 127.0.0.1:8000 -t public
```

前端默认访问 `http://127.0.0.1:8000/api/health.php`。可用 `NUXT_PUBLIC_API_BASE` 修改后端地址；后端跨域白名单可用 `CORS_ALLOWED_ORIGINS` 设置。具体说明见 [技术结构与本地开发](docs/technical-overview.md)。

请勿把真实密码、API Key、数据库连接串或其他密钥提交到仓库。

## 团队协作

1. 从 `main` 创建功能分支，例如 `feature/food-search`。
2. 开发完成后提交 Pull Request，并填写变更说明和测试情况。
3. 至少一名队友审查通过后再合并。
4. 合并后删除功能分支，并同步最新 `main`。

详细规则见 [CONTRIBUTING.md](CONTRIBUTING.md)。

## 文档索引

- [产品需求草案](docs/product-brief.md)
- [技术结构与本地开发](docs/technical-overview.md)
- [团队协作规范](CONTRIBUTING.md)

## 参赛信息

- 项目名称：食上最强
- 项目类型：学校软件设计大赛
- 团队成员：待补充
- 指导教师：待补充

