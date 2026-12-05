const themeInitScript = `(function(){try{var m=localStorage.getItem('sszq-theme');var h=new Date().getHours();var d=m==='dark'||(m!=='light'&&(h>=20||h<8));document.documentElement.dataset.theme=d?'dark':'light';}catch(e){document.documentElement.dataset.theme='dark';}})();`

function normalizeBaseURL(value: string): string {
  const trimmed = value.trim() || '/'
  const withLeading = trimmed.startsWith('/') ? trimmed : `/${trimmed}`
  return withLeading.endsWith('/') ? withLeading : `${withLeading}/`
}

const baseURL = normalizeBaseURL(process.env.NUXT_APP_BASE_URL || '/')

export default defineNuxtConfig({
  compatibilityDate: '2025-06-01',
  devtools: { enabled: true },
  ssr: process.env.NUXT_SSR !== 'false',
  modules: ['@nuxt/ui'],
  css: ['~/assets/css/main.css'],
  app: {
    baseURL,
    head: {
      link: [
        { rel: 'manifest', href: `${baseURL}manifest.webmanifest` },
        { rel: 'icon', type: 'image/svg+xml', href: `${baseURL}icon.svg` },
      ],
      meta: [
        { name: 'theme-color', content: '#d5ed8b' },
      ],
      script: [
        { innerHTML: themeInitScript },
      ],
    },
  },
  icon: {
    mode: 'svg',
    serverBundle: 'local',
    clientBundle: {
      scan: true,
    },
  },
  fonts: {
    providers: {
      adobe: false,
      bunny: false,
      fontshare: false,
      fontsource: false,
      google: false,
      googleicons: false,
    },
  },
  runtimeConfig: {
    apiProxyTarget: process.env.NUXT_API_PROXY_TARGET || 'http://127.0.0.1:8000',
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || '',
    },
  },
})
