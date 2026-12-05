<template>
  <Teleport to="body">
    <Transition name="quick-launch">
      <div v-if="isOpen" class="quick-launch-overlay" role="presentation" @click.self="close">
        <section class="quick-launch" role="dialog" aria-modal="true" aria-label="快速打开">
          <label class="search-row">
            <UIcon name="i-ri-search-line" size="18" />
            <input
              ref="searchInput"
              v-model.trim="query"
              type="search"
              placeholder="搜索页面、菜谱或食材"
              @keydown="handleKeydown"
            >
            <kbd>Esc</kbd>
          </label>

          <div class="result-scroll" aria-live="polite">
            <template v-for="group in resultGroups" :key="group.label">
              <p class="group-label">{{ group.label }}</p>
              <button
                v-for="item in group.items"
                :key="item.to"
                type="button"
                class="result-item"
                :class="{ active: item.index === activeIndex }"
                @mouseenter="activeIndex = item.index"
                @click="goTo(item.to)"
              >
                <span class="result-icon"><UIcon :name="item.icon" size="18" /></span>
                <span class="result-copy">
                  <strong>{{ item.name }}</strong>
                  <small>{{ item.meta }}</small>
                </span>
                <UIcon name="i-ri-arrow-right-up-line" size="15" />
              </button>
            </template>

            <div v-if="catalogLoading && query && !flatResults.length" class="empty-state">
              <p>正在加载菜谱与食材…</p>
            </div>

            <div v-else-if="!flatResults.length" class="empty-state">
              <p>没有匹配的页面、菜谱或食材。</p>
            </div>
          </div>

          <footer class="launcher-foot">
            <span><kbd>↑</kbd><kbd>↓</kbd> 选择</span>
            <span><kbd>Enter</kbd> 打开</span>
            <span><kbd>Ctrl</kbd><kbd>K</kbd> 呼出</span>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
interface LauncherPage {
  to: string
  icon: string
  name: string
  meta: string
}

interface LauncherRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
  summary: string
}

interface LauncherIngredient {
  id: string
  name: string
  category: string
  categoryName: string
  season?: string
}

interface LauncherItem {
  to: string
  icon: string
  name: string
  meta: string
}

interface LauncherResult extends LauncherItem {
  index: number
}

const pages: LauncherPage[] = [
  { to: '/', icon: 'i-ri-home-5-line', name: '首页', meta: '今日推荐与饭桌灵感' },
  { to: '/recipes', icon: 'i-ri-book-open-line', name: '菜谱', meta: '搜索、筛选全部菜谱' },
  { to: '/ingredients', icon: 'i-ri-leaf-line', name: '食材', meta: '按食材查找可做的菜' },
  { to: '/favorites', icon: 'i-ri-heart-3-line', name: '收藏', meta: '查看已收藏菜谱' },
  { to: '/explore', icon: 'i-ri-compass-3-line', name: '探索', meta: '校园餐桌玩法' },
  { to: '/health', icon: 'i-ri-heart-pulse-line', name: '健康饮食', meta: '生成平衡饭单' },
  { to: '/planner', icon: 'i-ri-calendar-2-line', name: '一周饭单', meta: '排餐并汇总购物清单' },
  { to: '/canteens', icon: 'i-ri-store-3-line', name: '食堂窗口', meta: '营业时间与排队情况' },
  { to: '/meetups', icon: 'i-ri-group-line', name: '拼饭广场', meta: '发起或加入校园饭局' },
  { to: '/fridge', icon: 'i-ri-fridge-line', name: '冰箱模式', meta: '看看现有食材能做什么' },
  { to: '/submit', icon: 'i-ri-quill-pen-line', name: '投稿菜谱', meta: '贡献拿手菜' },
  { to: '/account', icon: 'i-ri-user-3-line', name: '我的账号', meta: '资料、偏好与健康档案' },
]

const route = useRoute()
const router = useRouter()
const { isOpen, close } = useQuickLauncher()
const { fetchRecipeList, fetchIngredientList } = useCatalogFallback()
const catalogRecipes = useState<LauncherRecipe[]>('quick-launcher-recipes', () => [])
const catalogIngredients = useState<LauncherIngredient[]>('quick-launcher-ingredients', () => [])
const catalogReady = useState('quick-launcher-catalog-ready', () => false)
const query = ref('')
const activeIndex = ref(0)
const searchInput = ref<HTMLInputElement | null>(null)
const catalogLoading = ref(false)

const filteredPages = computed(() => {
  const word = query.value.toLowerCase()
  if (!word) return pages
  return pages.filter(page => `${page.name}${page.meta}`.toLowerCase().includes(word))
})

const recipeResults = computed(() => {
  const word = query.value.toLowerCase()
  if (!word) return []

  return catalogRecipes.value
    .filter(recipe => `${recipe.name}${recipe.taste}${recipe.categoryName}${recipe.summary}`
      .toLowerCase()
      .includes(word))
    .slice(0, 6)
    .map(recipe => ({
      to: `/recipes/${recipe.id}`,
      icon: 'i-ri-restaurant-2-line',
      name: recipe.name,
      meta: `${recipe.categoryName} · ${recipe.time} 分钟 · ${recipe.taste}`,
    }))
})

const ingredientResults = computed(() => {
  const word = query.value.toLowerCase()
  if (!word) return []

  return catalogIngredients.value
    .filter(ingredient => `${ingredient.name}${ingredient.categoryName}`
      .toLowerCase()
      .includes(word))
    .slice(0, 5)
    .map(ingredient => ({
      to: `/ingredients?id=${ingredient.id}`,
      icon: 'i-ri-seedling-line',
      name: ingredient.name,
      meta: `${ingredient.categoryName}${ingredient.season ? ` · ${ingredient.season}` : ''}`,
    }))
})

const flatResults = computed<LauncherResult[]>(() => {
  const groups: Array<{ label: string, items: LauncherItem[] }> = [
    { label: '页面', items: filteredPages.value },
    { label: '菜谱', items: recipeResults.value },
    { label: '食材', items: ingredientResults.value },
  ].filter(group => group.items.length)

  let index = 0
  return groups.flatMap(group => group.items.map(item => ({ ...item, index: index++ })))
})

const resultGroups = computed(() => {
  const groups: Array<{ label: string, items: LauncherItem[] }> = [
    { label: '页面', items: filteredPages.value },
    { label: '菜谱', items: recipeResults.value },
    { label: '食材', items: ingredientResults.value },
  ].filter(group => group.items.length)

  let index = 0
  return groups.map(group => ({
    ...group,
    items: group.items.map(item => ({ ...item, index: index++ })),
  }))
})

watch(flatResults, () => {
  activeIndex.value = 0
})

async function ensureCatalog() {
  if (catalogReady.value || catalogLoading.value) return

  catalogLoading.value = true
  let loaded = false
  const [recipeResponse, ingredientResponse] = await Promise.allSettled([
    fetchRecipeList<{ categories: Array<{ id: string, name: string }>, data: LauncherRecipe[] }>(),
    fetchIngredientList<{ categories: Array<{ id: string, name: string }>, data: LauncherIngredient[] }>(),
  ])

  if (recipeResponse.status === 'fulfilled') {
    const categories = Object.fromEntries(
      recipeResponse.value.categories.map(category => [category.id, category.name]),
    )
    catalogRecipes.value = recipeResponse.value.data.map(recipe => ({
      ...recipe,
      categoryName: categories[recipe.category] ?? recipe.category,
    }))
    loaded = true
  }

  if (ingredientResponse.status === 'fulfilled') {
    const categories = Object.fromEntries(
      ingredientResponse.value.categories.map(category => [category.id, category.name]),
    )
    catalogIngredients.value = ingredientResponse.value.data.map(ingredient => ({
      ...ingredient,
      categoryName: categories[ingredient.category] ?? ingredient.category,
    }))
    loaded = true
  }

  catalogReady.value = loaded
  catalogLoading.value = false
}

watch(isOpen, (open: boolean) => {
  if (!open) return

  query.value = ''
  activeIndex.value = 0
  void ensureCatalog()
  nextTick(() => searchInput.value?.focus())
})

function goTo(target: string) {
  close()
  if (route.fullPath !== target) router.push(target)
}

function handleKeydown(event: KeyboardEvent) {
  if (!flatResults.value.length) return

  if (event.key === 'ArrowDown') {
    event.preventDefault()
    activeIndex.value = (activeIndex.value + 1) % flatResults.value.length
    return
  }

  if (event.key === 'ArrowUp') {
    event.preventDefault()
    activeIndex.value = (activeIndex.value - 1 + flatResults.value.length) % flatResults.value.length
    return
  }

  if (event.key === 'Enter') {
    const target = flatResults.value[activeIndex.value]
    if (target) goTo(target.to)
  }
}

function handleGlobalKeydown(event: KeyboardEvent) {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    if (isOpen.value) close()
    else isOpen.value = true
    return
  }

  if (isOpen.value && event.key === 'Escape') close()
}

onMounted(() => {
  document.addEventListener('keydown', handleGlobalKeydown)
  void ensureCatalog()
})
onBeforeUnmount(() => document.removeEventListener('keydown', handleGlobalKeydown))
</script>

<style scoped>
.quick-launch-overlay {
  position: fixed;
  z-index: 90;
  inset: 0;
  padding: 12vh 20px 20px;
  background: var(--overlay);
  backdrop-filter: blur(16px);
}

.quick-launch {
  display: flex;
  flex-direction: column;
  width: min(680px, 100%);
  max-height: min(620px, 72vh);
  margin: 0 auto;
  overflow: hidden;
  border: 1px solid var(--line-strong);
  border-radius: 24px;
  background: var(--bg-elevated);
  box-shadow: 0 28px 80px var(--shadow);
}

.search-row {
  display: flex;
  flex: none;
  align-items: center;
  gap: 11px;
  padding: 17px 18px;
  border-bottom: 1px solid var(--line);
  color: var(--muted);
}

.search-row input {
  flex: 1;
  min-width: 0;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 16px;
}

.search-row input::placeholder {
  color: var(--placeholder);
}

.search-row kbd {
  padding: 3px 7px;
  border: 1px solid var(--line-strong);
  border-radius: 7px;
  background: var(--surface);
  color: var(--muted);
  font: 600 12px/1 Inter, sans-serif;
}

.result-scroll {
  overflow: auto;
  padding: 8px;
}

.group-label {
  margin: 9px 12px 5px;
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.result-item {
  display: grid;
  grid-template-columns: 34px minmax(0, 1fr) 20px;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 10px 12px;
  border: 1px solid transparent;
  border-radius: 14px;
  background: transparent;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition: background 0.18s ease, border-color 0.18s ease, transform 0.18s ease;
}

.result-item:hover,
.result-item.active {
  border-color: color-mix(in srgb, var(--accent) 28%, var(--line));
  background: color-mix(in srgb, var(--accent) 7%, transparent);
  transform: translateX(2px);
}

.result-icon {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border-radius: 11px;
  background: var(--surface);
  color: var(--accent);
}

.result-copy {
  min-width: 0;
}

.result-copy strong {
  display: block;
  overflow: hidden;
  font-size: 14px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.result-copy small {
  display: block;
  margin-top: 3px;
  overflow: hidden;
  color: var(--muted);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.empty-state {
  padding: 40px 16px;
  color: var(--muted);
  font-size: 13px;
  text-align: center;
}

.launcher-foot {
  display: flex;
  justify-content: flex-end;
  gap: 16px;
  flex: none;
  padding: 11px 18px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 12px;
}

.launcher-foot span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.launcher-foot kbd {
  padding: 2px 5px;
  border: 1px solid var(--line-strong);
  border-radius: 6px;
  background: var(--surface);
  font: 600 12px/1 Inter, sans-serif;
}

.quick-launch-enter-active,
.quick-launch-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.quick-launch-enter-from,
.quick-launch-leave-to {
  opacity: 0;
}

.quick-launch-enter-from .quick-launch,
.quick-launch-leave-to .quick-launch {
  transform: translateY(-14px) scale(0.98);
}

@media (prefers-reduced-motion: reduce) {
  .quick-launch-enter-active,
  .quick-launch-leave-active,
  .result-item {
    transition: none;
  }
}
</style>
