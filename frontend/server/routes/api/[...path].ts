import { getRequestURL, proxyRequest } from 'h3'

export default defineEventHandler((event) => {
  const config = useRuntimeConfig(event)
  const path = getRouterParam(event, 'path') || ''
  const query = getRequestURL(event).search

  return proxyRequest(event, `${config.apiProxyTarget}/api/${path}${query}`)
})
