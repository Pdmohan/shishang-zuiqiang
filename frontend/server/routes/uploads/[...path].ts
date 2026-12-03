import { getRequestURL, proxyRequest } from 'h3'

/**
 * 把 /uploads/** 转发给 PHP，让开发环境下投稿配图能直接显示。
 * 生产环境由 Nginx 直接把 /uploads/ 指到 backend/storage/uploads，不经过这里。
 */
export default defineEventHandler((event) => {
  const config = useRuntimeConfig(event)
  const path = getRouterParam(event, 'path') || ''
  const query = getRequestURL(event).search

  return proxyRequest(event, `${config.apiProxyTarget}/uploads/${path}${query}`)
})
