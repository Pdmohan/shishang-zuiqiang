export default defineNuxtPlugin(() => {
  if (!import.meta.env.PROD || !('serviceWorker' in navigator)) return

  const baseURL = useRuntimeConfig().app.baseURL || '/'
  const register = () => {
    navigator.serviceWorker
      .register(`${baseURL}sw.js`, { updateViaCache: 'none' })
      .then(registration => registration.update())
      .catch(() => {
        // 离线缓存失败时不影响在线使用
      })
  }

  if (document.readyState === 'complete') {
    register()
  } else {
    window.addEventListener('load', register, { once: true })
  }
})
