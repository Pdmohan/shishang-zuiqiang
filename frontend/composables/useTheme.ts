export type ThemeMode = 'auto' | 'light' | 'dark'
export type ResolvedTheme = 'light' | 'dark'

const STORAGE_KEY = 'sszq-theme'

function isNightHour(hour: number): boolean {
  return hour >= 20 || hour < 8
}

/** 是否运行在 App 外壳（安卓 WebView）里 */
function isInAppShell(): boolean {
  if (typeof window === 'undefined') return false
  return Boolean((window as unknown as { __APP_SHELL__?: unknown }).__APP_SHELL__)
}

/** 用户是否手动选过主题，选过就尊重选择，不被外壳默认值覆盖 */
function hasSavedPreference(): boolean {
  if (typeof window === 'undefined') return false
  try {
    const saved = window.localStorage.getItem(STORAGE_KEY)
    return saved === 'auto' || saved === 'light' || saved === 'dark'
  } catch {
    return false
  }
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

    // 在 App 外壳（安卓 WebView）里，把主题告诉原生层，让它同步状态栏颜色，
    // 否则深色页面顶部会露出一条浅色状态栏，看起来很割裂。
    const shell = (window as unknown as { __appShellTheme?: (t: string) => void }).__appShellTheme
    if (typeof shell === 'function') {
      try {
        shell(resolvedTheme.value)
      } catch {
        // 原生层不可用时忽略
      }
    }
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

    // 在 App 外壳里默认用深色：独立 App 没有「白天页面」的语境，
    // 且状态栏与导航栏都是深色，浅色页面会显得突兀。
    // 用户手动选过就以选择为准（上面已覆盖）。
    if (!hasSavedPreference() && isInAppShell()) {
      mode.value = 'dark'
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
