type StaticMap<T> = Record<string, T>

const staticCache = new Map<string, Promise<unknown>>()

export function useCatalogFallback() {
  const config = useRuntimeConfig()
  const asset = useAssetPath()

  function loadStatic<T>(file: string): Promise<T> {
    const path = asset(`/data/${file}`)
    if (!staticCache.has(path)) staticCache.set(path, $fetch<T>(path))
    return staticCache.get(path) as Promise<T>
  }

  async function fetchWithFallback<T>(apiPath: string, file: string): Promise<T> {
    try {
      return await $fetch<T>(`${config.public.apiBase}${apiPath}`)
    } catch {
      return loadStatic<T>(file)
    }
  }

  async function fetchRecipeDetail<T>(id: string): Promise<T> {
    try {
      return await $fetch<T>(`${config.public.apiBase}/api/recipe.php`, { query: { id } })
    } catch {
      const details = await loadStatic<StaticMap<T>>('recipe-details.json')
      const detail = details[id]
      if (!detail) throw new Error('Recipe not found in static demo data.')
      return detail
    }
  }

  async function fetchIngredientDetail<T>(id: string): Promise<T> {
    try {
      return await $fetch<T>(`${config.public.apiBase}/api/ingredient.php`, { query: { id } })
    } catch {
      const details = await loadStatic<StaticMap<T>>('ingredient-details.json')
      const detail = details[id]
      if (!detail) throw new Error('Ingredient not found in static demo data.')
      return detail
    }
  }

  async function fetchRecipeListByCategory<T>(category: string): Promise<T> {
    try {
      return await $fetch<T>(`${config.public.apiBase}/api/recipes.php`, {
        query: { category },
      })
    } catch {
      const list = await loadStatic<{ data?: Array<{ category: string }> }>('recipes.json')
      return {
        ...list,
        data: (list.data ?? []).filter(recipe => recipe.category === category),
      } as T
    }
  }

  async function fetchRecipeBatch<T>(ids: string[]): Promise<T> {
    try {
      return await $fetch<T>(`${config.public.apiBase}/api/recipe-batch.php`, {
        query: { ids: ids.join(',') },
      })
    } catch {
      const details = await loadStatic<StaticMap<{ data?: unknown }>>('recipe-details.json')
      return {
        status: 'ok',
        data: ids.map(id => details[id]?.data).filter(Boolean),
      } as T
    }
  }

  async function fetchFridgeMatches<T>(ids: string[]): Promise<T> {
    try {
      return await $fetch<T>(`${config.public.apiBase}/api/fridge.php`, {
        query: { ids: ids.join(',') },
      })
    } catch {
      const selected = new Set(ids)
      const details = await loadStatic<StaticMap<{
        data?: {
          id: string
          name: string
          category: string
          categoryName: string
          difficulty: string
          time: number
          servings: number
          taste: string
          summary: string
          ingredients: Array<{ id: string, name: string, amount: string, role: string }>
        }
      }>>('recipe-details.json')

      const data = Object.values(details)
        .map(entry => entry.data)
        .filter((recipe): recipe is NonNullable<typeof recipe> => Boolean(recipe))
        .map((recipe) => {
          const matched = recipe.ingredients.filter(ingredient => selected.has(ingredient.id))
          const missing = recipe.ingredients.filter(ingredient => !selected.has(ingredient.id))
          const matchedMain = matched.filter(ingredient => ingredient.role === 'main').length
          const missingMain = missing.filter(ingredient => ingredient.role === 'main').length
          const coverage = recipe.ingredients.length
            ? Math.round((matched.length / recipe.ingredients.length) * 100)
            : 0

          return {
            ...recipe,
            matched,
            missing,
            matchedCount: matched.length,
            totalCount: recipe.ingredients.length,
            coverage,
            matchedMain,
            missingMain,
            score: matchedMain * 8 + coverage - missingMain * 3,
          }
        })
        .filter(recipe => recipe.matched.length > 0)
        .sort((left, right) => right.score - left.score)

      return { status: 'ok', selected: ids, data } as T
    }
  }

  return {
    fetchRecipeList: <T>() => fetchWithFallback<T>('/api/recipes.php', 'recipes.json'),
    fetchRecipeListByCategory,
    fetchRecipeBatch,
    fetchFridgeMatches,
    fetchIngredientList: <T>() => fetchWithFallback<T>('/api/ingredients.php', 'ingredients.json'),
    fetchCanteenList: <T>() => fetchWithFallback<T>('/api/canteens.php', 'canteens.json'),
    fetchRecipeDetail,
    fetchIngredientDetail,
  }
}
