# 团队协作规范

## 分支约定

- `main`：稳定分支，只接收通过审查和测试的代码。
- `feature/<功能名>`：新功能，例如 `feature/food-search`。
- `fix/<问题名>`：缺陷修复，例如 `fix/login-error`。
- `docs/<文档名>`：文档更新，例如 `docs/api-design`。

每次开始工作前先同步 `main`：

```bash
git switch main
git pull
git switch -c feature/your-feature
```

## 提交约定

提交信息使用简短、明确的中文或英文描述，建议采用以下前缀：

- `feat:` 新功能
- `fix:` 修复问题
- `docs:` 文档更新
- `refactor:` 重构
- `style:` 格式调整
- `test:` 测试相关
- `chore:` 构建或工具配置

示例：

```text
feat: 增加菜品关键词搜索
fix: 修复登录状态刷新后丢失
docs: 补充数据库设计说明
```

## Pull Request 流程

1. 推送功能分支到 GitHub。
2. 创建 Pull Request，目标分支选择 `main`。
3. 写清楚改动内容、验证方式和需要特别说明的风险。
4. 至少一名队友完成审查。
5. 解决冲突并确认测试通过后合并。
6. 删除已合并的远程功能分支。

## 任务分工

- 在 GitHub Issue 中记录任务、负责人和验收标准。
- 开始开发前认领 Issue，避免两人同时改同一处代码。
- 任务范围较大时拆成多个小 PR，便于审查和回退。
- 每日同步一次进度：已完成、进行中、遇到什么问题。

## 代码与数据安全

- 不提交 `.env`、密钥文件、数据库备份和真实用户数据。
- 提交前检查 `git diff`，确认没有误带敏感信息。
- 示例配置写入 `.env.example`，真实配置只保存在本地或部署平台。
- 若密钥意外提交，立即作废并重新生成，不要只删除文件。

## 冲突处理

```bash
git switch main
git pull
git switch feature/your-feature
git merge main
```

解决冲突后运行测试，再继续提交。不要使用强制推送覆盖队友的远程提交。

