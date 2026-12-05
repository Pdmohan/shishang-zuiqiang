package com.shishang.app;

import android.annotation.SuppressLint;
import android.app.Activity;
import android.content.Intent;
import android.graphics.Color;
import android.net.Uri;
import android.net.http.SslError;
import android.os.Build;
import android.os.Bundle;
import android.view.KeyEvent;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.SslErrorHandler;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Button;
import android.graphics.Typeface;
import android.text.TextUtils;

/**
 * 食上最强 App 外壳。
 *
 * 设计取舍：
 * 1. 不引入 androidx，纯平台 View + WebView，离线也能编译，包体小。
 * 2. 用 loadUrl 而不是 asset 里的 HTML，页面始终跟网站同步更新。
 * 3. 上传选图必须实现 onShowFileChooser，否则投稿页选照片没反应。
 * 4. 返回键优先消费网页 history，退到首页再按才退出，避免一按就杀 App。
 */
public class MainActivity extends Activity {

    /**
     * 站点地址。打正式包时改成线上域名，例如 https://shishang.example.com
     *
     * 这里用 10.0.2.2 是因为安卓模拟器里 127.0.0.1 指向模拟器自己，
     * 10.0.2.2 才是宿主机的别名。真机改用电脑局域网 IP。
     */
    private static final String START_URL = "http://10.0.2.2:3000";
    private static final String HOME_HOST_MARK = "10.0.2.2:3000";

    private static final int REQ_FILE_CHOOSER = 1001;

    /**
     * 注入到页面里的桥接脚本。
     *
     * 做两件事：
     * 1. 标记自己在 App 外壳里，前端可据此隐藏浏览器专属入口。
     * 2. 把路由深度同步给原生：Nuxt 用 pushState 切页，WebView 不认为是新历史，
     *    所以要自己数。深度 > 0 时返回键先回退页面，到首页才退出 App。
     */
    private static final String SHELL_INJECT =
            "(function(){" +
            "  if (window.__SSZQ_SHELL_READY__) return;" +
            "  window.__SSZQ_SHELL_READY__ = true;" +
            "  window.__APP_SHELL__ = {name:'shishang', version:'1.0.0', platform:'android'};" +
            "  window.__appShellTheme = function(t){" +
            "    try { SSZQTheme.setTheme(String(t)); } catch(e) {}" +
            "    try {" +
            "      var meta = document.querySelector('meta[name=theme-color]');" +
            "      if (meta) meta.setAttribute('content', t === 'dark' ? '#0B1210' : '#F5F1E6');" +
            "    } catch(e) {}" +
            "  };" +
            "  var depth = 0;" +
            "  var basePath = location.pathname;" +
            "  function report(){" +
            "    try { SSZQNative.setNavDepth(depth); } catch(e) {}" +
            "  }" +
            "  function sync(){" +
            "    var p = location.pathname;" +
            "    if (p !== basePath) {" +
            "      if (depth === 0 && (basePath === '/' || basePath === '/index')) { depth = 1; }" +
            "      else if (depth > 0) { depth = 1; }" +
            "      basePath = p;" +
            "    } else {" +
            "      depth = 0;" +
            "    }" +
            "    report();" +
            "  }" +
            "  var origPush = history.pushState;" +
            "  history.pushState = function(){" +
            "    depth = depth + 1;" +
            "    var r = origPush.apply(this, arguments);" +
            "    report();" +
            "    return r;" +
            "  };" +
            "  var origReplace = history.replaceState;" +
            "  history.replaceState = function(){" +
            "    var r = origReplace.apply(this, arguments);" +
            "    sync();" +
            "    return r;" +
            "  };" +
            "  window.addEventListener('popstate', function(){ if (depth > 0) depth--; report(); });" +
            "  new MutationObserver(sync).observe(document.body, {childList:true, subtree:true});" +
            "  sync();" +
            "})();";

    private WebView webView;
    private ProgressBar progressBar;
    private LinearLayout errorView;
    private TextView errorText;
    private ValueCallback<Uri[]> fileCallback;

    /** 页面跳转深度，由注入的 JS 维护，用来实现返回键逐层回退 */
    private int navDepth = 0;

    @SuppressLint("SetJavaScriptEnabled")
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        FrameLayout root = new FrameLayout(this);
        root.setBackgroundColor(Color.parseColor("#0b1210"));

        webView = new WebView(this);
        root.addView(webView, new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        progressBar = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        progressBar.setMax(100);
        progressBar.setVisibility(View.GONE);
        FrameLayout.LayoutParams barParams = new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, dp(3));
        root.addView(progressBar, barParams);

        errorView = buildErrorView();
        errorView.setVisibility(View.GONE);
        root.addView(errorView, new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        // 让网页能把「当前路由深度」告诉原生，用于返回键判断
        webView.addJavascriptInterface(new Object() {
            @android.webkit.JavascriptInterface
            public void setNavDepth(int value) {
                navDepth = Math.max(0, value);
            }
        }, "SSZQNative");

        // 网页把主题告诉原生，状态栏 / 导航栏跟着变，避免深色页面顶一条浅色状态栏
        webView.addJavascriptInterface(new Object() {
            @android.webkit.JavascriptInterface
            public void setTheme(final String theme) {
                runOnUiThread(() -> applySystemBarTheme("dark".equals(theme)));
            }
        }, "SSZQTheme");

        setContentView(root);

        // debug 包开启 WebView 调试，方便用 CDP 检查 App 内页面的真实 DOM
        if ((getApplicationInfo().flags & android.content.pm.ApplicationInfo.FLAG_DEBUGGABLE) != 0) {
            WebView.setWebContentsDebuggingEnabled(true);
        }

        applySystemBarTheme(true);

        WebSettings s = webView.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setDatabaseEnabled(true);
        s.setLoadWithOverviewMode(true);
        s.setUseWideViewPort(true);
        s.setSupportZoom(false);
        s.setBuiltInZoomControls(false);
        s.setMediaPlaybackRequiresUserGesture(false);
        // 允许混合内容，开发期 http 与 https 混用不会白屏
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.LOLLIPOP) {
            s.setMixedContentMode(WebSettings.MIXED_CONTENT_ALWAYS_ALLOW);
        }
        // 让网页知道自己在 App 里，方便前端做差异化（导出到 window.__APP_SHELL__）
        s.setUserAgentString(s.getUserAgentString() + " ShiShangApp/1.0.0");

        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView view, int newProgress) {
                if (newProgress >= 100) {
                    progressBar.setVisibility(View.GONE);
                } else {
                    progressBar.setVisibility(View.VISIBLE);
                    progressBar.setProgress(newProgress);
                }
            }

            @Override
            public boolean onShowFileChooser(WebView view, ValueCallback<Uri[]> callback,
                                             FileChooserParams params) {
                // 投稿页「成品照片」靠这个拿系统选图
                if (fileCallback != null) {
                    fileCallback.onReceiveValue(null);
                }
                fileCallback = callback;

                Intent intent = new Intent(Intent.ACTION_GET_CONTENT);
                intent.addCategory(Intent.CATEGORY_OPENABLE);
                intent.setType("image/*");
                try {
                    startActivityForResult(Intent.createChooser(intent, "选择照片"), REQ_FILE_CHOOSER);
                } catch (Exception e) {
                    fileCallback = null;
                    return false;
                }
                return true;
            }
        });

        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri uri = request.getUrl();
                String host = uri.getHost() == null ? "" : uri.getHost();
                int port = uri.getPort();
                String authority = host + (port > 0 ? ":" + port : "");

                // 站内链接（含 hash 路由）继续在 WebView 里走
                if (HOME_HOST_MARK.equals(authority) || authority.startsWith("127.0.0.1")
                        || authority.equals("localhost:3000")) {
                    return false;
                }

                // 外链交给系统浏览器
                try {
                    startActivity(new Intent(Intent.ACTION_VIEW, uri));
                } catch (Exception ignored) {
                }
                return true;
            }

            @Override
            public void onPageFinished(WebView view, String url) {
                errorView.setVisibility(View.GONE);
                webView.setVisibility(View.VISIBLE);
                navDepth = 0;
                view.evaluateJavascript(SHELL_INJECT, null);
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                // 只处理主文档失败，子资源失败不弹全屏错误
                if (request.isForMainFrame()) {
                    showError("连不上服务器，请检查网络或确认后端已启动。");
                }
            }

            @Override
            public void onReceivedSslError(WebView view, SslErrorHandler handler, SslError error) {
                // 开发期自签证书放行；上线换成正式证书后建议删掉这段
                handler.proceed();
            }
        });

        webView.loadUrl(START_URL);
    }

    private LinearLayout buildErrorView() {
        LinearLayout box = new LinearLayout(this);
        box.setOrientation(LinearLayout.VERTICAL);
        box.setGravity(android.view.Gravity.CENTER);
        box.setBackgroundColor(Color.parseColor("#0b1210"));
        int pad = dp(32);
        box.setPadding(pad, pad, pad, pad);

        TextView title = new TextView(this);
        title.setText("暂时打不开");
        title.setTextColor(Color.parseColor("#e8f5ec"));
        title.setTextSize(20);
        title.setTypeface(Typeface.DEFAULT_BOLD);
        title.setGravity(android.view.Gravity.CENTER);
        box.addView(title);

        errorText = new TextView(this);
        errorText.setTextColor(Color.parseColor("#8fa89a"));
        errorText.setTextSize(14);
        errorText.setGravity(android.view.Gravity.CENTER);
        errorText.setPadding(0, dp(12), 0, dp(24));
        box.addView(errorText);

        Button retry = new Button(this);
        retry.setText("重新加载");
        retry.setOnClickListener(v -> {
            errorView.setVisibility(View.GONE);
            webView.setVisibility(View.VISIBLE);
            webView.loadUrl(START_URL);
        });
        box.addView(retry);

        return box;
    }

    private void showError(String message) {
        if (errorText != null) {
            errorText.setText(message);
        }
        errorView.setVisibility(View.VISIBLE);
        webView.setVisibility(View.INVISIBLE);
    }

    /**
     * 同步状态栏与导航栏配色。
     * 深色页面给深底 + 浅色图标；浅色页面给浅底 + 深色图标。
     */
    private void applySystemBarTheme(boolean isDark) {
        int barColor = isDark ? Color.parseColor("#0B1210") : Color.parseColor("#F5F1E6");
        getWindow().setStatusBarColor(barColor);
        getWindow().setNavigationBarColor(barColor);

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            View decor = getWindow().getDecorView();
            int flags = decor.getSystemUiVisibility();
            if (isDark) {
                flags &= ~View.SYSTEM_UI_FLAG_LIGHT_STATUS_BAR;
            } else {
                flags |= View.SYSTEM_UI_FLAG_LIGHT_STATUS_BAR;
            }
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                if (isDark) {
                    flags &= ~View.SYSTEM_UI_FLAG_LIGHT_NAVIGATION_BAR;
                } else {
                    flags |= View.SYSTEM_UI_FLAG_LIGHT_NAVIGATION_BAR;
                }
            }
            decor.setSystemUiVisibility(flags);
        }
    }

    private int dp(int value) {
        return Math.round(getResources().getDisplayMetrics().density * value);
    }

    @Override
    public boolean onKeyDown(int keyCode, KeyEvent event) {
        if (keyCode == KeyEvent.KEYCODE_BACK) {
            // Nuxt 是单页路由，跳转走 history.pushState，WebView 的 canGoBack()
            // 永远返回 false，所以靠页面注入的深度计数判断能不能回退。
            if (navDepth > 0 && webView != null) {
                navDepth--;
                webView.evaluateJavascript("history.back()", null);
                return true;
            }
            if (webView != null && webView.canGoBack()) {
                webView.goBack();
                return true;
            }
        }
        return super.onKeyDown(keyCode, event);
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        if (requestCode == REQ_FILE_CHOOSER) {
            if (fileCallback == null) {
                super.onActivityResult(requestCode, resultCode, data);
                return;
            }
            Uri[] results = null;
            if (resultCode == RESULT_OK && data != null) {
                if (data.getData() != null) {
                    results = new Uri[]{data.getData()};
                } else if (data.getClipData() != null) {
                    int count = data.getClipData().getItemCount();
                    results = new Uri[count];
                    for (int i = 0; i < count; i++) {
                        results[i] = data.getClipData().getItemAt(i).getUri();
                    }
                }
            }
            fileCallback.onReceiveValue(results);
            fileCallback = null;
            return;
        }
        super.onActivityResult(requestCode, resultCode, data);
    }

    @Override
    protected void onDestroy() {
        if (webView != null) {
            webView.setWebChromeClient(null);
            webView.setWebViewClient(null);
            webView.destroy();
            webView = null;
        }
        super.onDestroy();
    }
}
