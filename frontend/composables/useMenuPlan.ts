import type { FavoriteRecipe } from '~/composables/useFavorites'

export interface MenuPlanItem {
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

export interface MenuPlan {
  id: string
  name: string
  note: string
  items: MenuPlanItem[]
  totalTime: number
  createdAt: string
  updatedAt: string
}

interface MenuResponse {
  status: string
  data: MenuPlan[] | MenuPlan
  count?: number
  message?: string
}

interface MenuError {
  data?: {
    message?: string
    errors?: Record<string, string>
  }
}

/** 载入编排器的请求：token 变化即触发一次，允许重复载入同一份菜单。 */
export interface MenuDraft {
  ids: string[]
  token: number
}

function apiMessage(error: unknown, fallback: string): string {
  const payload = (error as MenuError)?.data
  return typeof payload?.message === 'string' ? payload.message : fallback
}

export function useMenuPlan() {
  const config = useRuntimeConfig()
  const apiBase = `${config.public.apiBase}/api/menus.php`
  const { user, isLoggedIn } = useAuth()

  const plans = useState<MenuPlan[]>('menu-plans', () => [])
  const loading = useState('menu-plans-loading', () => false)
  const loaded = useState('menu-plans-loaded', () => false)
  const saving = useState('menu-plans-saving', () => false)
  const error = useState<string | null>('menu-plans-error', () => null)
  const draft = useState<MenuDraft>('menu-plan-draft', () => ({ ids: [], token: 0 }))

  async function refresh(force = false): Promise<void> {
    if (typeof window === 'undefined' || !isLoggedIn.value) return
    if (loading.value) return
    if (loaded.value && !force) return

    loading.value = true
    error.value = null

    try {
      const response = await $fetch<MenuResponse>(apiBase, { credentials: 'include' })
      plans.value = Array.isArray(response.data) ? response.data : []
      loaded.value = true
    } catch (cause) {
      error.value = apiMessage(cause, '读取我的菜单失败。')
    } finally {
      loading.value = false
    }
  }

  /**
   * 保存一份菜单：不带 id 是新建，带 id 是更新。
   * 成功返回保存后的菜单，失败返回 null 并写入 error。
   */
  async function save(payload: { id?: string, name?: string, note?: string, items: string[] }): Promise<MenuPlan | null> {
    if (!isLoggedIn.value) {
      error.value = '登录后才能保存菜单。'
      return null
    }

    if (!payload.items.length) {
      error.value = '至少选一道菜再保存。'
      return null
    }

    saving.value = true
    error.value = null

    try {
      const response = await $fetch<MenuResponse>(apiBase, {
        method: 'POST',
        body: {
          action: 'save',
          id: payload.id ?? '',
          name: payload.name ?? '',
          note: payload.note ?? '',
          items: payload.items,
        },
        credentials: 'include',
      })

      const saved = Array.isArray(response.data) ? response.data[0] : response.data

      if (saved) {
        // 更新时替换原条目，新建时放在最前面，和列表排序一致。
        const rest = plans.value.filter(plan => plan.id !== saved.id)
        plans.value = [saved, ...rest]
        loaded.value = true
      }

      return saved ?? null
    } catch (cause) {
      error.value = apiMessage(cause, '菜单保存失败，请稍后重试。')
      return null
    } finally {
      saving.value = false
    }
  }

  async function remove(id: string): Promise<boolean> {
    if (!isLoggedIn.value) return false

    error.value = null

    try {
      await $fetch(`${apiBase}?action=delete`, {
        method: 'POST',
        body: { id },
        credentials: 'include',
      })

      plans.value = plans.value.filter(plan => plan.id !== id)
      return true
    } catch (cause) {
      error.value = apiMessage(cause, '删除菜单失败，请稍后重试。')
      return false
    }
  }

  /** 把已保存的菜单送回编排器继续改。 */
  function editPlan(plan: MenuPlan) {
    draft.value = {
      ids: plan.items.map(item => item.id),
      token: Date.now(),
    }
  }

  // 登录后自动拉取；退登后清空，避免别人看到上一个账号的菜单。
  watch(() => user.value?.id ?? null, (id: string | null) => {
    if (typeof window === 'undefined') return

    if (id) {
      loaded.value = false
      void refresh(true)
      return
    }

    plans.value = []
    loaded.value = false
  })

  function clearError() {
    error.value = null
  }

  return {
    plans,
    loading,
    loaded,
    saving,
    error,
    draft,
    isLoggedIn,
    refresh,
    save,
    remove,
    editPlan,
    clearError,
  }
}
