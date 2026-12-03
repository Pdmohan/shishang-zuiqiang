export type PlanDay = 'mon' | 'tue' | 'wed' | 'thu' | 'fri' | 'sat' | 'sun'
export type PlanSlot = 'lunch' | 'dinner'

export interface PlannedRecipe {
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

export interface PlannedMeal {
  day: PlanDay
  slot: PlanSlot
  recipe: PlannedRecipe
  servings: number
}

const STORAGE_KEY = 'shishang-zuiqiang:meal-plan:v1'
const days: PlanDay[] = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
const slots: PlanSlot[] = ['lunch', 'dinner']

function validKey(day: unknown, slot: unknown): boolean {
  return days.includes(day as PlanDay) && slots.includes(slot as PlanSlot)
}

function normalizeMeal(value: unknown): PlannedMeal | null {
  if (!value || typeof value !== 'object') return null

  const item = value as Record<string, unknown>
  const recipeValue = item.recipe
  if (!validKey(item.day, item.slot) || !recipeValue || typeof recipeValue !== 'object') return null

  const recipe = recipeValue as Record<string, unknown>
  const id = typeof recipe.id === 'string' ? recipe.id : ''
  const name = typeof recipe.name === 'string' ? recipe.name : ''

  if (!id || !name) return null

  return {
    day: item.day as PlanDay,
    slot: item.slot as PlanSlot,
    servings: Math.max(1, Number(item.servings) || Number(recipe.servings) || 1),
    recipe: {
      id,
      name,
      category: typeof recipe.category === 'string' ? recipe.category : '',
      categoryName: typeof recipe.categoryName === 'string' ? recipe.categoryName : '',
      difficulty: typeof recipe.difficulty === 'string' ? recipe.difficulty : '',
      time: Number(recipe.time) || 0,
      servings: Number(recipe.servings) || 1,
      taste: typeof recipe.taste === 'string' ? recipe.taste : '',
      summary: typeof recipe.summary === 'string' ? recipe.summary : '',
    },
  }
}

export function useMealPlan() {
  const meals = useState<PlannedMeal[]>('meal-plan', () => [])
  const ready = useState('meal-plan-ready', () => false)

  function persist() {
    if (typeof window === 'undefined') return

    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(meals.value))
    } catch {
      // 本地存储不可用时仅保留当前会话
    }
  }

  function load() {
    if (ready.value || typeof window === 'undefined') return

    try {
      const raw = window.localStorage.getItem(STORAGE_KEY)
      const parsed: unknown = raw ? JSON.parse(raw) : []
      meals.value = Array.isArray(parsed)
        ? parsed.map(normalizeMeal).filter((item): item is PlannedMeal => Boolean(item))
        : []
    } catch {
      meals.value = []
    } finally {
      ready.value = true
    }
  }

  onMounted(load)

  function getMeal(day: PlanDay, slot: PlanSlot): PlannedMeal | null {
    return meals.value.find(meal => meal.day === day && meal.slot === slot) ?? null
  }

  function setMeal(day: PlanDay, slot: PlanSlot, recipe: PlannedRecipe, servings?: number) {
    const next: PlannedMeal = {
      day,
      slot,
      recipe,
      servings: Math.max(1, servings ?? recipe.servings ?? 1),
    }
    meals.value = [
      ...meals.value.filter(meal => meal.day !== day || meal.slot !== slot),
      next,
    ]
    persist()
  }

  function setMealServings(day: PlanDay, slot: PlanSlot, servings: number) {
    meals.value = meals.value.map(meal =>
      meal.day === day && meal.slot === slot
        ? { ...meal, servings: Math.max(1, Math.min(20, servings)) }
        : meal,
    )
    persist()
  }

  function removeMeal(day: PlanDay, slot: PlanSlot) {
    meals.value = meals.value.filter(meal => meal.day !== day || meal.slot !== slot)
    persist()
  }

  function clearPlan() {
    meals.value = []
    persist()
  }

  const plannedRecipes = computed(() => {
    const seen = new Set<string>()
    return meals.value
      .map(meal => meal.recipe)
      .filter((recipe) => {
        if (seen.has(recipe.id)) return false
        seen.add(recipe.id)
        return true
      })
  })

  return {
    meals,
    ready,
    days,
    slots,
    plannedRecipes,
    filledCount: computed(() => meals.value.length),
    getMeal,
    setMeal,
    setMealServings,
    removeMeal,
    clearPlan,
  }
}
