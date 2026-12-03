export interface CookingRecord {
  id: string
  recipeId: string
  name: string
  category: string
  categoryName: string
  servings: number
  cookedAt: string
}

const STORAGE_KEY = 'shishang-zuiqiang:cooking-history:v1'

function normalizeRecord(value: unknown): CookingRecord | null {
  if (!value || typeof value !== 'object') return null

  const item = value as Record<string, unknown>
  const recipeId = typeof item.recipeId === 'string' ? item.recipeId : ''
  const name = typeof item.name === 'string' ? item.name : ''
  const cookedAt = typeof item.cookedAt === 'string' ? item.cookedAt : ''

  if (!recipeId || !name || !cookedAt) return null

  return {
    id: typeof item.id === 'string' ? item.id : `${recipeId}-${cookedAt}`,
    recipeId,
    name,
    category: typeof item.category === 'string' ? item.category : '',
    categoryName: typeof item.categoryName === 'string' ? item.categoryName : '',
    servings: Number(item.servings) || 1,
    cookedAt,
  }
}

export function useCookingHistory() {
  const records = useState<CookingRecord[]>('cooking-history', () => [])
  const ready = useState('cooking-history-ready', () => false)

  function persist() {
    if (typeof window === 'undefined') return

    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(records.value))
    } catch {
      // 本地存储不可用时只保留当前会话记录
    }
  }

  function load() {
    if (ready.value || typeof window === 'undefined') return

    try {
      const raw = window.localStorage.getItem(STORAGE_KEY)
      const parsed: unknown = raw ? JSON.parse(raw) : []
      records.value = Array.isArray(parsed)
        ? parsed
            .map(normalizeRecord)
            .filter((item): item is CookingRecord => Boolean(item))
            .slice(0, 100)
        : []
    } catch {
      records.value = []
    } finally {
      ready.value = true
    }
  }

  onMounted(load)

  function recordCook(recipe: Omit<CookingRecord, 'id' | 'cookedAt' | 'servings'>, servings: number) {
    const cookedAt = new Date().toISOString()
    records.value = [
      {
        ...recipe,
        servings,
        id: `${recipe.recipeId}-${cookedAt}-${Math.random().toString(36).slice(2, 7)}`,
        cookedAt,
      },
      ...records.value,
    ].slice(0, 100)
    persist()
  }

  function countFor(recipeId: string): number {
    return records.value.filter(record => record.recipeId === recipeId).length
  }

  function lastFor(recipeId: string): CookingRecord | null {
    return records.value.find(record => record.recipeId === recipeId) ?? null
  }

  const totalCooks = computed(() => records.value.length)
  const uniqueRecipes = computed(() => new Set(records.value.map(record => record.recipeId)).size)
  const recentRecords = computed(() => records.value.slice(0, 8))

  return {
    records,
    ready,
    recentRecords,
    totalCooks,
    uniqueRecipes,
    recordCook,
    countFor,
    lastFor,
  }
}
