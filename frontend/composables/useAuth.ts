export interface HealthProfile {
  height: number | null
  weight: number | null
  age: number | null
  sex: 'female' | 'male' | 'other'
  activity: 'low' | 'light' | 'moderate' | 'high'
  goal: 'balanced' | 'lose' | 'gain'
  diet: string[]
}

export interface AuthUser {
  id: string
  username: string
  displayName: string
  /** 角色：只有 admin 能进后台；游客/普通用户为 user */
  role?: 'admin' | 'user'
  createdAt: string
  avatarEmoji: string
  avatarColor: string
  bio: string
  preferences: {
    taste: string
    maxTime: number | null
  }
  health: HealthProfile
}

export interface ProfileUpdate {
  displayName: string
  bio: string
  avatarEmoji: string
  avatarColor: string
  preferences: {
    taste: string
    maxTime: number | null
  }
  health?: HealthProfile
}

interface AuthResponse {
  status: string
  data: {
    user: AuthUser | null
  }
}

interface ApiError {
  data?: {
    message?: string
  }
}

function apiMessage(error: unknown, fallback: string): string {
  const payload = (error as ApiError)?.data
  return typeof payload?.message === 'string' ? payload.message : fallback
}

export function useAuth() {
  const config = useRuntimeConfig()
  const apiBase = `${config.public.apiBase}/api/auth`
  const user = useState<AuthUser | null>('auth-user', () => null)
  const ready = useState('auth-ready', () => false)
  const pending = useState('auth-pending', () => false)
  const error = useState<string | null>('auth-error', () => null)
  const profilePending = useState('auth-profile-pending', () => false)
  const profileError = useState<string | null>('auth-profile-error', () => null)

  async function refresh() {
    if (ready.value || pending.value) return

    pending.value = true
    error.value = null

    try {
      const response = await $fetch<AuthResponse>(`${apiBase}/me.php`, {
        credentials: 'include',
      })
      user.value = response.data.user
    } catch {
      user.value = null
      error.value = '无法连接账号服务，请确认后端已启动。'
    } finally {
      pending.value = false
      ready.value = true
    }
  }

  onMounted(refresh)

  async function login(username: string, password: string): Promise<boolean> {
    pending.value = true
    error.value = null

    try {
      const response = await $fetch<AuthResponse>(`${apiBase}/login.php`, {
        method: 'POST',
        body: { username, password },
        credentials: 'include',
      })
      user.value = response.data.user
      ready.value = true
      return true
    } catch (cause) {
      error.value = apiMessage(cause, '登录失败，请稍后再试。')
      return false
    } finally {
      pending.value = false
    }
  }

  async function register(displayName: string, username: string, password: string): Promise<boolean> {
    pending.value = true
    error.value = null

    try {
      const response = await $fetch<AuthResponse>(`${apiBase}/register.php`, {
        method: 'POST',
        body: { displayName, username, password },
        credentials: 'include',
      })
      user.value = response.data.user
      ready.value = true
      return true
    } catch (cause) {
      error.value = apiMessage(cause, '注册失败，请稍后再试。')
      return false
    } finally {
      pending.value = false
    }
  }

  async function logout(): Promise<void> {
    pending.value = true
    error.value = null

    try {
      await $fetch(`${apiBase}/logout.php`, {
        method: 'POST',
        body: {},
        credentials: 'include',
      })
      user.value = null
    } catch (cause) {
      error.value = apiMessage(cause, '退出登录失败，请稍后再试。')
    } finally {
      pending.value = false
    }
  }

  async function updateProfile(profile: ProfileUpdate): Promise<boolean> {
    profilePending.value = true
    profileError.value = null

    try {
      const response = await $fetch<AuthResponse>(`${apiBase}/profile.php`, {
        method: 'POST',
        body: profile,
        credentials: 'include',
      })
      user.value = response.data.user
      return true
    } catch (cause) {
      profileError.value = apiMessage(cause, '个人设置保存失败，请稍后再试。')
      return false
    } finally {
      profilePending.value = false
    }
  }

  function clearError() {
    error.value = null
  }

  function clearProfileError() {
    profileError.value = null
  }

  return {
    user,
    ready,
    pending,
    error,
    profilePending,
    profileError,
    isLoggedIn: computed(() => user.value !== null),
    login,
    register,
    logout,
    updateProfile,
    refresh,
    clearError,
    clearProfileError,
  }
}
