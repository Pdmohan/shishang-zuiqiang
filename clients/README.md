# 食上最强 · 客户端（小程序 + APK）

这个目录存放两个独立客户端工程，都与主站解耦，互不影响。

```
clients/
├── miniprogram/     微信小程序（web-view 套壳）
└── android/         安卓 APK（WebView 套壳）
```

两端共用同一套后端接口（`backend/` 里那 19 条 Slim 路由），不复制业务逻辑。

---

## 一、共同前提：站点先能访问

两个客户端都只是「容器」，真正的页面还是 Nuxt 那份。所以先让站点跑起来：

```bash
# 终端 1：后端
cd backend
php -S 127.0.0.1:8000 -t public public/router.php

# 终端 2：前端
cd frontend
npm run dev -- --host 0.0.0.0 --port 3000
```

本机自测：<http://127.0.0.1:3000>

---

## 二、微信小程序

### 目录

```
miniprogram/
├── app.js / app.json / app.wxss
├── pages/index/        唯一页面：全屏 web-view + 地址配置兜底
├── sitemap.json
└── project.config.json
```

### 怎么跑

1. 装 [微信开发者工具](https://developers.weixin.qq.com/miniprogram/dev/devtools/download.html)（本机目前没装）。
2. 导入 `clients/miniprogram` 目录，AppID 可以先选「测试号」。
3. 首次打开会自动尝试加载站点地址，连不上就落到配置界面，手动填地址即可。

### 地址怎么配

- **本地调试**：填 `http://127.0.0.1:3000`，并在开发者工具「详情 → 本地设置」勾选 **不校验合法域名**。
  - 注意：模拟器里 `127.0.0.1` 指的是电脑本身，能通；真机不行，真机必须用电脑的局域网 IP（如 `http://192.168.1.8:3000`），且手机与电脑同网。
- **正式发布**：必须是 **https** 域名，并在小程序后台「开发管理 → 开发设置 → 服务器域名」里把它加进 **request 合法域名** 和 **业务域名**（web-view 专用）。
  - 业务域名需要把一个校验文件放到站点根目录供微信抓取。

### 已知限制（平台规则，绕不开）

| 限制 | 影响 |
|---|---|
| web-view 域名白名单 | 域名必须备案 + https + 配置业务域名 |
| 网页内不能调微信 JS-SDK 之外的原生能力 | 支付、扫码等需要额外接入 |
| 个人主体小程序不能用 web-view 承载部分类目 | 审核可能被拒，需企业主体 |
| 分享卡片只能到首页 | 无法直接分享到某个菜谱详情 |

如果后面要「真原生体验」，得用 uni-app / Taro 重写页面，那是另一条路。

### 自检

```bash
cd clients/miniprogram
node scripts/check.js        # 10 项结构校验，不需要开发者工具
```

---

## 三、安卓 APK

### 目录

```
android/
├── settings.gradle / build.gradle
├── gradle/wrapper/
├── local.properties           SDK 路径（本机已指向 D:\Android\Sdk）
└── app/
    ├── build.gradle
    └── src/main/
        ├── AndroidManifest.xml
        ├── java/com/shishang/app/MainActivity.java
        └── res/               图标、颜色、主题
```

### 特性

- 纯平台 API，**不依赖 androidx**，包体小（25 KB）、离线可编译。
- 返回键逐层回退：Nuxt 用 `pushState` 切页，WebView 的 `canGoBack()` 永远 false，
  所以注入脚本自己数路由深度，深度 > 0 时先回退页面，到首页才退出 App。
- 投稿页「成品照片」可正常调起系统相册（实现了 `onShowFileChooser`）。
- 加载失败有兜底页 + 重新加载按钮。
- 注入 `window.__APP_SHELL__` 与 `window.__appShellTheme`，前端据此：
  - 隐藏浏览器专属入口；
  - 默认使用深色主题（独立 App 没有「白天网页」的语境，且状态栏是深色的）；
  - 把主题回报给原生，状态栏 / 导航栏颜色跟着变，不会出现深色页面顶一条浅色状态栏。

### 调试

debug 包开启了 `WebView.setWebContentsDebuggingEnabled(true)`，可以接过 Chrome DevTools：

```bash
adb forward tcp:9222 localabstract:webview_devtools_remote_$(adb shell pidof com.shishang.app | tr -d '\r')
# 然后浏览器打开 http://127.0.0.1:9222
```

### 怎么打包

```bash
cd clients/android

# 一键打包（会用本机已装好的便携 JDK 17 + SDK）
bash build.sh
```

或者手动：

```bash
export JAVA_HOME="D:/下载/_cache/jdk/jdk-17.0.21.1+2"
export ANDROID_HOME="D:/Android/Sdk"
export GRADLE_USER_HOME="D:/下载/_cache/gradle-home"

./gradlew assembleDebug
# 产物：build/app/outputs/apk/debug/app-debug.apk
```

当前已构建：`dist/shishang-1.0.0-debug.apk`（25 KB，debug 签名）。

### 站点地址的三种场景

| 场景 | START_URL 应填 | 说明 |
|---|---|---|
| 安卓模拟器 | `http://10.0.2.2:3000` | 模拟器里 127.0.0.1 是它自己，10.0.2.2 才是宿主机 |
| 真机同 WiFi | `http://192.168.x.x:3000` | 后端也要监听 0.0.0.0 |
| 线上 | `https://你的域名` | 正式发布 |

`START_URL` 和 `HOME_HOST_MARK` 必须一起改，后者决定「哪些链接算站内」。

### 签名

当前用 debug 签名，可以直接安装测试。正式发布要生成自己的 keystore 并在 `app/build.gradle` 里配置 `signingConfigs.release`。

---

## 四、环境依赖（本机已就绪）

| 依赖 | 状态 |
|---|---|
| JDK 17 | `D:\下载\_cache\jdk\jdk-17.0.21.1+2`（便携版，不占 C 盘） |
| Android SDK | `D:\Android\Sdk`（platform-tools / android-34 / build-tools 34.0.0） |
| Gradle 缓存 | `D:\下载\_cache\gradle-home` |
| 微信开发者工具 | **未安装**，需自行下载 |

所有缓存与 SDK 都在 D 盘，C 盘不新增占用。
