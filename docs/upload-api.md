# 投稿配图接口

投稿菜谱支持上传一张成品照片。图片在**选图时立即上传**，表单提交时只带返回的地址，
这样大文件不会混在投稿请求里，失败也能当场重试。

## POST /api/upload

需要登录（Session）。表单编码为 `multipart/form-data`，字段名固定为 `file`。

```bash
curl -b cookie.txt -X POST \
  -F "file=@dish.jpg" \
  http://127.0.0.1:8000/api/upload.php
```

成功返回 `201`：

```json
{
  "status": "ok",
  "data": {
    "url": "/uploads/2026/12/3f2a…c1.jpg",
    "thumb": "/uploads/2026/12/3f2a…c1-thumb.jpg",
    "width": 1600,
    "height": 1200,
    "bytes": 44780
  }
}
```

### 校验规则

| 项目 | 规则 |
| --- | --- |
| 登录 | 未登录返回 `401` |
| 大小 | ≤ 8MB（与 `upload_max_filesize` 一致） |
| 类型 | 只接受 `image/jpeg`、`image/png`、`image/webp`，以 `finfo` 嗅探的真实 MIME 为准，不看扩展名 |
| 真实性 | 再用 `getimagesize` 解一次，解不出即为伪造文件 |
| 尺寸 | 最长边 ≤ 6000px，总像素 ≤ 2400 万（防解压炸弹） |
| 文件名 | 一律重新生成（16 字节随机串），不使用用户原始文件名 |

失败返回 `422`，`message` 为可直接展示给用户的中文提示。

## GET /uploads/{path}

按原样输出 `backend/storage/uploads/` 下的文件，带 `Cache-Control: public, max-age=31536000, immutable`
与 `X-Content-Type-Options: nosniff`。

路径会做前缀与 `realpath` 双重校验，`../`、URL 编码变体、不存在的文件统一 `404`。

> 生产环境建议由 Nginx 直接把 `/uploads/` 指向 `backend/storage/uploads`，不经过 PHP：
>
> ```nginx
> location /uploads/ {
>     alias /path/to/backend/storage/uploads/;
>     add_header Cache-Control "public, max-age=31536000, immutable";
>     add_header X-Content-Type-Options nosniff;
> }
> ```

## 与投稿、菜谱的关系

1. 投稿时把 `url` 放进 `POST /api/submissions` 的 `image` 字段。
2. 后端用 `UploadService::locate()` 确认该地址确实指向本站已上传的文件，
   非法地址会以 `errors.image` 拒绝，不会写进投稿数据。
3. 审核通过转成菜谱时，`image` 进入菜谱数据；上传文件已被清理的情况下只丢图，不阻断收录。
4. 菜谱列表接口返回 `image`，前端卡片改用缩略图（`utils/media.ts` 的 `thumbUrl()`），
   详情页用主图。`/images/` 下的静态素材没有缩略图变体，`thumbUrl` 会原样返回。

## 存储布局

```text
backend/storage/uploads/
└── 2026/12/
    ├── 3f2a….jpg         主图，最长边 1600px
    └── 3f2a…-thumb.jpg   缩略图，最长边 480px
```

- 按年月分目录，避免单目录文件过多。
- 命名规则固定为 `<随机串>.<ext>` 与 `<随机串>-thumb.<ext>`，前端据此后缀推导缩略图。
- 目录已被 `.gitignore` 忽略（`uploads/`、`backend/storage/*`），不会进版本库。
- JPEG 质量 85，PNG 压缩级别 6；透明区域统一压白底，避免转存后出现黑块。
- 手机照片按 EXIF `Orientation` 自动旋转摆正。
