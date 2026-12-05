// 食上最强 小程序入口
//
// 关键约束（微信平台规则，无法绕过）：
// 1. web-view 只能加载「已在小程序后台配置的业务域名」，且必须是 https。
// 2. 开发者工具里可以勾选「不校验合法域名」临时跑通 http 本地地址。
// 3. 因此这里把站点地址做成可配置项，本地调试与线上发布共用一份代码。

const SITE_URL_KEY = 'sszq_site_url'

App({
  globalData: {
    // 线上正式地址：上线前改成你自己的 https 域名，并在小程序后台配置业务域名
    defaultSiteUrl: 'https://shishang-zuiqiang.example.com',
    siteUrl: '',
  },

  onLaunch() {
    const saved = wx.getStorageSync(SITE_URL_KEY)
    this.globalData.siteUrl = saved || this.globalData.defaultSiteUrl
  },

  setSiteUrl(url) {
    const clean = String(url || '').trim().replace(/\/+$/, '')
    this.globalData.siteUrl = clean
    wx.setStorageSync(SITE_URL_KEY, clean)
  },

  getSiteUrl() {
    return this.globalData.siteUrl || this.globalData.defaultSiteUrl
  },
})
