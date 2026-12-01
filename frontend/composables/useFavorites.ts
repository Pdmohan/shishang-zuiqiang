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
}

const STORAGE_KEY = 'shishang-zuiqiang:favorites:v1'

function text(value: unknown, fallback = ''): string {
  return typeof value === 'string' ? value : fallback
}

function count(value: unknown): number {
  const number = Number(value)
  return Number.isFinite(number) ? number : 0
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
  }
}

export function useFavorites() {
  const favorites = useState<FavoriteRecipe[]>('favorite-recipes', () => [])
  const ready = useState('favorite-recipes-ready', () => false)

  function persist() {
    if (typeof window === 'undefined') return

    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(favorites.value))
    } catch {
      // 隐私模式或存储已满时，收藏仅在当前页面会话内生效
    }
  }

  function load() {
    if (ready.value || typeof window === 'undefined') return

    try {
      const raw = window.localStorage.getItem(STORAGE_KEY)
      const parsed: unknown = raw ? JSON.parse(raw) : []

      if (Array.isArray(parsed)) {
        const seen = new Set<string>()

        favorites.value = parsed
          .map(normalizeFavorite)
          .filter((item): item is FavoriteRecipe => Boolean(item))
          .filter((item) => {
            if (seen.has(item.id)) return false
            seen.add(item.id)
            return true
          })
      }
    } catch {
      favorites.value = []
    } finally {
      ready.value = true
    }
  }

  onMounted(load)

  function isFavorite(id: string): boolean {
    return favorites.value.some(item => item.id === id)
  }

  function toggleFavorite(recipe: FavoriteRecipe) {
    const index = favorites.value.findIndex(item => item.id === recipe.id)

    if (index >= 0) {
      favorites.value.splice(index, 1)
    } else {
      favorites.value.unshift(recipe)
    }

    persist()
  }

  function removeFavorite(id: string) {
    const index = favorites.value.findIndex(item => item.id === id)
    if (index < 0) return

    favorites.value.splice(index, 1)
    persist()
  }

  return {
    favorites,
    ready,
    isFavorite,
    toggleFavorite,
    removeFavorite,
  }
}
