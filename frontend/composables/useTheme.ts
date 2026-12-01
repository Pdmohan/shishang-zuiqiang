export type ThemeMode = 'auto' | 'light' | 'dark'
export type ResolvedTheme = 'light' | 'dark'

const STORAGE_KEY = 'sszq-theme'

function isNightHour(hour: number): boolean {
  return hour >= 20 || hour < 8
}

export function useTheme() {
  const mode = useState<ThemeMode>('theme-mode', () => 'auto')
  const hour = useState('theme-hour', () => new Date().getHours())
  const initialized = useState('theme-initialized', () => false)

  const resolvedTheme = computed<ResolvedTheme>(() =>
    mode.value === 'auto'
      ? (isNightHour(hour.value) ? 'dark' : 'light')
      : mode.value,
  )

  const modeLabel = computed(() => {
    if (mode.value === 'auto') return '跟随时间'
    return mode.value === 'dark' ? '深色' : '浅色'
  })

  const autoDescription = computed(() => {
    if (mode.value !== 'auto') {
      return '当前为手动选择，可随时切回跟随时间。'
    }

    return isNightHour(hour.value)
      ? '当前为 20:00–07:59，自动使用深色。'
      : '当前为 08:00–19:59，自动使用浅色。'
  })

  function applyTheme() {
    if (typeof document === 'undefined') return

    document.documentElement.dataset.theme = resolvedTheme.value
    document.documentElement.style.colorScheme = resolvedTheme.value
  }

  function readPreference() {
    if (typeof window === 'undefined') return

    try {
      const saved = window.localStorage.getItem(STORAGE_KEY)
      if (saved === 'auto' || saved === 'light' || saved === 'dark') {
        mode.value = saved
      }
    } catch {
      // localStorage 不可用时仅使用当前会话内的自动主题
    }

    hour.value = new Date().getHours()
  }

  onMounted(() => {
    if (initialized.value) {
      applyTheme()
      return
    }

    initialized.value = true
    readPreference()
    applyTheme()

    window.setInterval(() => {
      hour.value = new Date().getHours()
      if (mode.value === 'auto') applyTheme()
    }, 60_000)
  })

  watch(resolvedTheme, applyTheme)

  function setMode(nextMode: ThemeMode) {
    mode.value = nextMode
    hour.value = new Date().getHours()

    if (typeof window !== 'undefined') {
      try {
        window.localStorage.setItem(STORAGE_KEY, nextMode)
      } catch {
        // localStorage 不可用时保持当前会话主题
      }
    }

    applyTheme()
  }

  return {
    mode,
    modeLabel,
    autoDescription,
    resolvedTheme,
    isDark: computed(() => resolvedTheme.value === 'dark'),
    setMode,
  }
}
