export interface AdminCategory {
  id: string
  name: string
  description?: string
}

export interface AdminRecipeSummary {
  id: string
  name: string
  category: string
  categoryName: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
  ingredientCount: number
  stepCount: number
}

export interface AdminRecipeIngredient {
  id: string
  amount: string
  role: 'main' | 'seasoning'
}

export interface AdminRecipe {
  id: string
  name: string
  category: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
  ingredients: AdminRecipeIngredient[]
  steps: string[]
  tips: string[]
  image?: string | null
}

export interface AdminIngredient {
  id: string
  name: string
  category: string
  season: string
  storage: string
  pick: string
  usedBy?: number
}

export interface AdminOverview {
  recipes: number
  ingredients: number
  categories: number
  ingredientCategories: number
  issues: number
  auditOk: boolean
  recipesPerCategory: Array<{ id: string, name: string, count: number }>
  ingredientsPerCategory: Array<{ id: string, name: string, count: number }>
  adminRestricted: boolean
  todayActions?: number
}

export interface AdminUser {
  id: string
  username: string
  displayName: string
  role: 'admin' | 'user'
  createdAt: string
  avatarEmoji: string
  avatarColor: string
  bio: string
  preferences: {
    taste: string
    maxTime: number | null
  }
  online: boolean
  lastSeenAt: string | null
  favorites: number
  menus: number
  isSelf: boolean
}

export interface AdminUserSummary {
  total: number
  online: number
  sessions: number
  admins: number
  roleSource: 'role' | 'whitelist'
}

export type AdminAuditCategory = 'recipe' | 'ingredient' | 'user' | 'system'

export interface AdminAuditEntry {
  id: string
  at: string
  action: string
  actionLabel: string
  category: AdminAuditCategory
  categoryLabel: string
  actor: {
    id: string
    username: string
    displayName: string
  }
  target: {
    type: string
    id: string
    name: string
  }
  summary: string
  changes: string[]
  ip: string
}

export interface AdminAuditPage {
  items: AdminAuditEntry[]
  total: number
  limit: number
  offset: number
  hasMore: boolean
  facets: {
    categories: Array<{ id: AdminAuditCategory, label: string, count: number }>
    actors: Array<{ id: string, displayName: string, count: number }>
  }
  summary: {
    total: number
    today: number
    week: number
    actors: number
  }
}

export interface AdminSubmission {
  id: string
  userId: string
  authorName: string
  status: 'pending' | 'approved' | 'rejected'
  createdAt: string
  updatedAt: string
  reviewNote?: string
  reviewedBy?: string
  recipeId?: string
  recipe: {
    name: string
    category: string
    difficulty: string
    time: number
    servings: number
    taste: string
    summary: string
    image?: string
    ingredients: Array<{ id: string, amount: string, role: string }>
    steps: string[]
    tips: string[]
  }
}

interface ApiEnvelope<T> {
  status: string
  data: T
  message?: string
  errors?: Record<string, string>
}

/**
 * 后台管理的数据访问层。
 * 统一走同源 /api 代理，复用前台登录态（Cookie）。
 */
export function useAdminApi() {
  const config = useRuntimeConfig()
  const base = `${config.public.apiBase}/api/admin.php`

  function endpoint(action: string, query: Record<string, string> = {}) {
    const search = new URLSearchParams({ action, ...query })
    return `${base}?${search.toString()}`
  }

  async function get<T>(action: string, query: Record<string, string> = {}): Promise<T> {
    const response = await $fetch<ApiEnvelope<T>>(endpoint(action, query), {
      credentials: 'include',
    })
    return response.data
  }

  async function post<T>(action: string, body: Record<string, unknown>): Promise<ApiEnvelope<T>> {
    return await $fetch<ApiEnvelope<T>>(endpoint(action), {
      method: 'POST',
      body,
      credentials: 'include',
    })
  }

  return {
    overview: () => get<AdminOverview>('overview'),
    recipes: (query: Record<string, string> = {}) => $fetch<ApiEnvelope<AdminRecipeSummary[]> & { categories: AdminCategory[] }>(
      endpoint('recipes', query),
      { credentials: 'include' },
    ),
    recipe: (id: string) => $fetch<ApiEnvelope<AdminRecipe> & { categories: AdminCategory[], ingredients: Array<{ id: string, name: string, category: string }> }>(
      endpoint('recipe', { id }),
      { credentials: 'include' },
    ),
    ingredients: (query: Record<string, string> = {}) => $fetch<ApiEnvelope<AdminIngredient[]> & { categories: AdminCategory[] }>(
      endpoint('ingredients', query),
      { credentials: 'include' },
    ),
    ingredient: (id: string) => $fetch<ApiEnvelope<AdminIngredient> & { categories: AdminCategory[], usedBy: Array<{ id: string, name: string, amount: string, role: string }> }>(
      endpoint('ingredient', { id }),
      { credentials: 'include' },
    ),
    audit: () => get<{ ok: boolean, issues: Array<{ level: string, message: string, target: string }> }>('audit'),
    saveRecipe: (body: Record<string, unknown>) => post<{ id: string }>('recipe-save', body),
    deleteRecipe: (id: string) => post<null>('recipe-delete', { id }),
    saveIngredient: (body: Record<string, unknown>) => post<{ id: string }>('ingredient-save', body),
    deleteIngredient: (id: string, force = false) => post<null>('ingredient-delete', { id, force }),
    users: (query: Record<string, string> = {}) => $fetch<ApiEnvelope<AdminUser[]> & { summary: AdminUserSummary }>(
      endpoint('users', query),
      { credentials: 'include' },
    ),
    saveUser: (body: Record<string, unknown>) => post<AdminUser>('user-save', body),
    resetUserPassword: (id: string, password: string) => post<null>('user-password', { id, password }),
    deleteUser: (id: string) => post<null>('user-delete', { id }),
    auditLog: (query: Record<string, string> = {}) => $fetch<ApiEnvelope<AdminAuditPage> & { categories: Record<string, string> }>(
      endpoint('audit-log', query),
      { credentials: 'include' },
    ),
    cleanupData: () => post<{ favorites: { users: number, items: number }, menus: { users: number, plans: number, items: number } }>('data-cleanup', {}),
    submissions: () => $fetch<ApiEnvelope<AdminSubmission[]> & { pending: number }>(
      endpoint('submissions'),
      { credentials: 'include' },
    ),
    approveSubmission: (id: string, force = false) => post<{ recipeId: string, droppedIngredients: string[] }>('submission-approve', { id, force }),
    rejectSubmission: (id: string, note: string) => post<null>('submission-reject', { id, note }),
  }
}
