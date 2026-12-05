// 小程序主页面：全屏 web-view 承载站点，附带一个地址配置兜底界面
const app = getApp()

Page({
  data: {
    url: '',
    loading: true,
    failed: false,
    showSetup: false,
    draftUrl: '',
    errorMsg: '',
    statusBarHeight: 20,
    // 本地开发用 127.0.0.1 在真机上无效，这里给个提示用的常用内网示例
    placeholder: 'https://your-domain.com',
  },

  onLoad() {
    const sys = wx.getSystemInfoSync()
    this.setData({
      statusBarHeight: sys.statusBarHeight || 20,
      draftUrl: app.getSiteUrl(),
    })
    this.openSite()
  },

  openSite() {
    const url = app.getSiteUrl()
    if (!/^https?:\/\//i.test(url)) {
      this.setData({
        showSetup: true,
        loading: false,
        errorMsg: '站点地址需要以 http:// 或 https:// 开头。',
      })
      return
    }
    this.setData({ url, loading: true, failed: false, showSetup: false })
    this.checkReachable(url)
  },

  // web-view 自己不会抛错误，所以先探一次，能连上再渲染，避免一片空白
  checkReachable(url) {
    const that = this
    wx.request({
      url: url.replace(/\/+$/, '') + '/api/health.php',
      method: 'GET',
      timeout: 8000,
      success(res) {
        const ok = res.statusCode >= 200 && res.statusCode < 400
        that.setData({
          loading: false,
          failed: !ok,
          showSetup: !ok,
          errorMsg: ok ? '' : `服务返回 ${res.statusCode}，请确认后端是否正常。`,
        })
      },
      fail(err) {
        that.setData({
          loading: false,
          failed: true,
          showSetup: true,
          errorMsg: '连不上服务器：' + (err.errMsg || '未知错误') +
            '。若使用本地地址，请在开发者工具里勾选「不校验合法域名」，真机需用可访问的域名。',
        })
      },
    })
  },

  onWebviewError(e) {
    this.setData({
      failed: true,
      showSetup: true,
      errorMsg: '页面加载失败：' + (e.detail && e.detail.errMsg ? e.detail.errMsg : '未知原因'),
    })
  },

  onWebviewLoad() {
    this.setData({ loading: false })
  },

  onInputUrl(e) {
    this.setData({ draftUrl: e.detail.value })
  },

  onSave() {
    const url = String(this.data.draftUrl || '').trim()
    if (!/^https?:\/\//i.test(url)) {
      this.setData({ errorMsg: '请填写完整地址，例如 https://shishang.example.com' })
      return
    }
    app.setSiteUrl(url)
    this.setData({ errorMsg: '' })
    this.openSite()
  },

  onRetry() {
    this.openSite()
  },

  // 探测失败但用户确定地址没问题时（例如只开放了 web-view 没开放 request 域名），
  // 允许绕过健康检查直接渲染，避免卡在配置界面进不去。
  onForceOpen() {
    let url = String(this.data.draftUrl || '').trim()
    if (!/^https?:\/\//i.test(url)) {
      url = app.getSiteUrl()
    }
    if (!/^https?:\/\//i.test(url)) {
      this.setData({ errorMsg: '请先填写以 http:// 或 https:// 开头的地址。' })
      return
    }
    app.setSiteUrl(url)
    this.setData({
      url,
      loading: true,
      failed: false,
      showSetup: false,
      errorMsg: '',
    })
  },

  onOpenSetup() {
    this.setData({ showSetup: true, draftUrl: app.getSiteUrl() })
  },

  onCloseSetup() {
    if (this.data.url) {
      this.setData({ showSetup: false, errorMsg: '' })
    }
  },

  // 转发给朋友
  onShareAppMessage() {
    return {
      title: '食上最强 · 今天这顿，吃点好的',
      path: '/pages/index/index',
    }
  },

  onShareTimeline() {
    return { title: '食上最强 · 校园美食指南' }
  },
})
