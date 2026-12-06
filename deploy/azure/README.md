# Azure 单机部署

一台 Ubuntu 24.04 虚拟机承载完整项目：

- `Nginx`：80/443 入口，静态资源与反向代理
- `Nuxt 3`：前端 SSR，监听 `127.0.0.1:3000`
- `PHP-FPM 8.3`：Slim API，`/api` 与 `/uploads`
- `MySQL 8.0`：账号、收藏、评价、拼饭等业务数据
- `Certbot`：Let's Encrypt 自动签发与续期

## 1. 开放端口

在 Azure 门户依次进入 **虚拟机 → 网络 → 入站端口规则**，添加：

| 端口 | 协议 | 来源 | 用途 |
| --- | --- | --- | --- |
| 22 | TCP | 你的 IP 或 Any | SSH |
| 80 | TCP | Any | HTTP 与证书校验 |
| 443 | TCP | Any | HTTPS |

同时确认 VM 内 `ufw` 已放行：`sudo ufw status`。

## 2. 准备域名

没有域名时可用 `sslip.io` 免注册域名，把公网 IP 写成连字符形式：

```text
23.100.95.168 -> 23-100-95-168.sslip.io
```

绑定自有域名时，把 A 记录指向 VM 公网 IP。

也可以直接用 Azure 自带 DNS 名称标签，无需购买域名：

1. Azure 门户 → **公共 IP 地址** → 选择 VM 的公网 IP → **配置**
2. 设置 **DNS 名称标签**，例如 `shishang-zuiqiang`
3. 得到 `shishang-zuiqiang.<区域>.cloudapp.azure.com`（例如 East Asia 为 `eastasia`）
4. 把该域名作为 `DOMAIN` 重新运行部署脚本，或执行 `certbot --nginx -d <域名>` 签发证书

Let's Encrypt 不签发裸 IP 证书。没有域名时只能通过 HTTP 使用裸 IP；本脚本会把 `http://<公网IP>` 301 到 `https://<DOMAIN>`，因此建议始终配置一个域名。

## 3. 首次部署

```bash
ssh azureuser@<公网IP>
sudo apt-get update && sudo apt-get install -y git
sudo git clone --depth 1 https://github.com/Pdmohan/shishang-zuiqiang.git /tmp/shishang-deploy
sudo DOMAIN=23-100-95-168.sslip.io PUBLIC_IP=<公网IP> \
  bash /tmp/shishang-deploy/deploy/azure/deploy.sh
```

脚本可重复执行：数据库使用 `CREATE IF NOT EXISTS`，业务数据不会被清空；每次会重新生成数据库密码并同步写入 `/etc/shishang/backend.env`。

## 4. 更新上线

```bash
sudo bash /var/www/shishang/deploy/azure/update.sh
```

脚本会拉取最新 `main`、重新构建前端、执行数据库迁移并平滑重启服务。

## 5. 常用排查

```bash
sudo systemctl status shishang-frontend
sudo journalctl -u shishang-frontend -n 100 --no-pager
sudo tail -n 100 /var/log/nginx/error.log
curl -s http://127.0.0.1/api/health.php
sudo certbot certificates
```

- 首页 502：检查 `shishang-frontend` 是否运行、端口 3000 是否监听。
- API 500：检查 PHP-FPM 日志与 `/etc/shishang/backend.env`。
- 证书申请超时：Azure NSG 未放行 80 端口，或域名未解析到该 IP。
- 上传失败：确认 `backend/storage/uploads` 属主为 `www-data`。

## 6. 数据与密钥

- 数据库连接串：`/etc/shishang/backend.env`（`root:www-data`，`640`）
- 上传文件：`/var/www/shishang/backend/storage/uploads`
- 会话文件：`/var/www/shishang/backend/storage/sessions`
- 备份示例：`mysqldump -u shishang -p shishang_zuiqiang > backup.sql`
