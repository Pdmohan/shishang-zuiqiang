export interface FavoriteRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
  image?: string | null
}

interface FavoriteResponse {
  status: string
  data: FavoriteRecipe[]
  count: number
}

interface ApiError {
  data?: {
    message?: string
  }
}

/**
 * 游客收藏的本地键。
 * 登录后会额外使用 `${STORAGE_KEY}:u:<id>` 作为该账号的本地缓存，
 * 两者分开存，退出登录后看到的仍然是游客自己的收藏。
 */
const STORAGE_KEY = 'shishang-zuiqiang:favorites:v1'

// 同一页面可能有多个组件调用本 composable，用一个共享 promise 避免重复同步。
let syncPromise: Promise<void> | null = null

function text(value: unknown, fallback = ''): string {
  return typeof value === 'string' ? value : fallback
}

function count(value: unknown): number {
  const number = Number(value)
  return Number.isFinite(number) ? number : 0
}

function apiMessage(error: unknown, fallback: string): string {
  const payload = (error as ApiError)?.data
  return typeof payload?.message === 'string' ? payload.message : fallback
}

function normalizeFavorite(value: unknown): FavoriteRecipe | null {
  if (!value || typeof value !== 'object') return null

  const item = value as Record<string, unknown>
  const id = text(item.id)
  const name = text(item.name)

  if (!id || !name) return null

  return {
    id,
    name,
    category: text(item.category),
    categoryName: text(item.categoryName),
    difficulty: text(item.difficulty),
    time: count(item.time),
    servings: count(item.servings),
    taste: text(item.taste),
    summary: text(item.summary),
    image: typeof item.image === 'string' ? item.image : null,
  }
}

function normalizeList(value: unknown): FavoriteRecipe[] {
  if (!Array.isArray(value)) return []

  const seen = new Set<string>()
  const result: FavoriteRecipe[] = []

  for (const entry of value) {
    const item = normalizeFavorite(entry)
    if (!item || seen.has(item.id)) continue

    seen.add(item.id)
    result.push(item)
  }

  return result
}

function readStorage(key: string): FavoriteRecipe[] {
  if (typeof window === 'undefined') return []

  try {
    const raw = window.localStorage.getItem(key)
    return raw ? normalizeList(JSON.parse(raw) as unknown) : []
  } catch {
    return []
  }
}

export function useFavorites() {
  const config = useRuntimeConfig()
  const apiBase = `${config.public.apiBase}/api/favorites.php`
  const { user } = useAuth()

  const favorites = useState<FavoriteRecipe[]>('favorite-recipes', () => [])
  const ready = useState('favorite-recipes-ready', () => false)
  const syncing = useState('favorite-recipes-syncing', () => false)
  const error = useState<string | null>('favorite-recipes-error', () => null)

  function currentStorageKey(): string {
    const id = user.value?.id
    return id ? `${STORAGE_KEY}:u:${id}` : STORAGE_KEY
  }

  function persist() {
    if (typeof window === 'undefined') return

    try {
      window.localStorage.setItem(currentStorageKey(), JSON.stringify(favorites.value))
    } catch {
      // 隐私模式或存储已满时，收藏仅在当前页面会话内生效
    }
  }

  function load() {
    if (ready.value || typeof window === 'undefined') return

    favorites.value = readStorage(currentStorageKey())
    ready.value = true
  }

  onMounted(load)

  /**
   * 登录后：把游客期间的本地收藏合并进账号，再以服务端结果为准。
   */
  async function syncWithServer(): Promise<void> {
    if (typeof window === 'undefined' || !user.value) return
    if (syncPromise) return syncPromise

    syncing.value = true
    error.value = null

    const localIds = favorites.value.map(item => item.id)

    syncPromise = (async () => {
      try {
        const response = await $fetch<FavoriteResponse>(apiBase, {
          method: 'POST',
          body: { action: 'merge', ids: localIds },
          credentials: 'include',
        })

        favorites.value = normalizeList(response.data)
        persist()
      } catch (cause) {
        error.value = apiMessage(cause, '收藏同步失败，当前改动会先存在本地。')
      } finally {
        syncing.value = false
        syncPromise = null
      }
    })()

    return syncPromise
  }

  /**
   * 写操作：先改本地（即时反馈），再推服务端并用返回结果归一；
   * 服务端失败时回滚，避免界面显示的状态和账号数据不一致。
   */
  async function push(action: 'add' | 'remove', id: string, previous: FavoriteRecipe[]) {
    if (!user.value) return

    try {
      const response = await $fetch<FavoriteResponse>(apiBase, {
        method: 'POST',
        body: { action, id },
        credentials: 'include',
      })

      favorites.value = normalizeList(response.data)
      persist()
    } catch (cause) {
      favorites.value = previous
      persist()
      error.value = apiMessage(cause, '收藏没有保存成功，请稍后重试。')
    }
  }

  // 登录 / 退出时切换数据来源，保证看到的是当前身份的收藏。
  watch(() => user.value?.id ?? null, (id: string | null, previous: string | null) => {
    if (typeof window === 'undefined') return
    if (id === previous) return

    if (id) {
      void syncWithServer()
      return
    }

    favorites.value = readStorage(STORAGE_KEY)
  })

  function isFavorite(id: string): boolean {
    return favorites.value.some(item => item.id === id)
  }

  function toggleFavorite(recipe: FavoriteRecipe) {
    const previous = [...favorites.value]
    const index = favorites.value.findIndex(item => item.id === recipe.id)

    if (index >= 0) {
      favorites.value.splice(index, 1)
    } else {
      favorites.value.unshift(recipe)
    }

    persist()
    void push(index >= 0 ? 'remove' : 'add', recipe.id, previous)
  }

  function removeFavorite(id: string) {
    const previous = [...favorites.value]
    const index = favorites.value.findIndex(item => item.id === id)
    if (index < 0) return

    favorites.value.splice(index, 1)
    persist()
    void push('remove', id, previous)
  }

  function clearError() {
    error.value = null
  }

  return {
    favorites,
    ready,
    syncing,
    error,
    isFavorite,
    toggleFavorite,
    removeFavorite,
    syncWithServer,
    clearError,
  }
}
