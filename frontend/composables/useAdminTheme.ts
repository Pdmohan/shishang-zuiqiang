export type AdminThemeMode = 'system' | 'light' | 'dark'
export type AdminResolvedTheme = 'light' | 'dark'

const STORAGE_KEY = 'sszq-admin-theme'

function isMode(value: string | null): value is AdminThemeMode {
  return value === 'system' || value === 'light' || value === 'dark'
}

export function useAdminTheme() {
  const mode = useState<AdminThemeMode>('admin-theme-mode', () => 'system')
  // 服务端无法读系统偏好，先按浅色渲染，挂载后再跟随真实系统设置，避免水合不一致
  const systemDark = useState('admin-theme-system-dark', () => false)
  const ready = useState('admin-theme-ready', () => false)

  const resolvedTheme = computed<AdminResolvedTheme>(() => {
    if (mode.value === 'light') return 'light'
    if (mode.value === 'dark') return 'dark'
    return systemDark.value ? 'dark' : 'light'
  })

  const isDark = computed(() => resolvedTheme.value === 'dark')

  const modeLabel = computed(() => {
    if (mode.value === 'light') return '浅色'
    if (mode.value === 'dark') return '深色'
    return `跟随系统（当前${resolvedTheme.value === 'dark' ? '深色' : '浅色'}）`
  })

  const modeHint = computed(() => {
    if (mode.value === 'system') {
      return '跟随系统的外观设置：系统切到深色时后台一起变深。'
    }
    return '已手动指定，可随时切回跟随系统。'
  })

  function setMode(next: AdminThemeMode) {
    mode.value = next

    if (typeof window !== 'undefined') {
      try {
        window.localStorage.setItem(STORAGE_KEY, next)
      } catch {
        // localStorage 不可用时只在当前会话内生效
      }
    }
  }

  let media: MediaQueryList | null = null

  function onSystemChange(event: MediaQueryListEvent) {
    systemDark.value = event.matches
  }

  onMounted(() => {
    if (typeof window === 'undefined') return

    try {
      const saved = window.localStorage.getItem(STORAGE_KEY)
      if (isMode(saved)) mode.value = saved
    } catch {
      // 忽略读取失败
    }

    media = window.matchMedia('(prefers-color-scheme: dark)')
    systemDark.value = media.matches
    ready.value = true

    if (typeof media.addEventListener === 'function') {
      media.addEventListener('change', onSystemChange)
    } else if (typeof media.addListener === 'function') {
      media.addListener(onSystemChange)
    }
  })

  onBeforeUnmount(() => {
    if (!media) return

    if (typeof media.removeEventListener === 'function') {
      media.removeEventListener('change', onSystemChange)
    } else if (typeof media.removeListener === 'function') {
      media.removeListener(onSystemChange)
    }
    media = null
  })

  return { mode, modeLabel, modeHint, resolvedTheme, isDark, ready, setMode }
}
