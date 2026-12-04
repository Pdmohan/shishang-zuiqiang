export function useAssetPath() {
  const baseURL = useRuntimeConfig().app.baseURL || '/'
  const basePath = baseURL.replace(/\/+$/, '')

  return (path: string) => {
    const normalized = path.replace(/^\/+/, '')
    return normalized ? `${basePath}/${normalized}` : `${basePath}/`
  }
}
