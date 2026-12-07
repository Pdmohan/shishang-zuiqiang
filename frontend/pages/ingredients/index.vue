<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell ingredients-main">
      <PageHero
        eyebrow="Ingredients"
        title="食材"
        lead="选择一种食材，查看它的挑选与储存要点，以及能做出哪些菜。"
        icon="i-ri-leaf-line"
        :images="[asset('/images/food-chicken.jpg'), asset('/images/food-dessert.jpg'), asset('/images/food-noodle.jpg')]"
        :stats="heroStats"
      />

      <IngredientSpotlight :items="filtered" :categories="categories" />

      <SeasonalHarvest :items="ingredientPool" :categories="categories" />

      <section class="browser-shell reveal">
        <div class="browse-head">
          <div>
            <p class="panel-kicker">Seasonal pantry</p>
            <h2>按食材逛一逛</h2>
          </div>
          <span class="result-note">{{ filtered.length }} 种食材</span>
        </div>

        <PantryOverview
          :categories="categoryStats"
          :active-category="category"
          @select="selectCategory"
        />

        <div class="toolbar">
          <div class="chips" role="group" aria-label="食材分类">
            <button
              type="button"
              class="site-chip"
              :aria-pressed="category === ''"
              @click="category = ''"
            >
              全部
            </button>
            <button
              v-for="item in categories"
              :key="item.id"
              type="button"
              class="site-chip"
              :aria-pressed="category === item.id"
              @click="category = item.id"
            >
              {{ item.name }}
            </button>
          </div>
          <input
            v-model.trim="keyword"
            type="search"
            class="search"
            placeholder="搜索食材"
            aria-label="搜索食材"
          >
        </div>

        <div class="layout">
        <aside class="list" aria-label="食材列表">
          <div v-if="listPending" class="site-state">加载中…</div>
          <div v-else-if="listError" class="site-state">食材暂时无法加载，请确认后端服务已启动。</div>
          <div v-else-if="!filtered.length" class="site-state">没有匹配的食材。</div>
          <template v-else>
            <NuxtLink
              v-for="item in filtered"
              :key="item.id"
              :to="{ path: '/ingredients', query: { id: item.id } }"
              class="item"
              :aria-current="item.id === selectedId ? 'true' : undefined"
            >
              <span class="item-name">{{ item.name }}</span>
              <span class="item-cat">{{ categoryName(item.category) }}</span>
            </NuxtLink>
          </template>
        </aside>

        <section
          ref="detailPanel"
          class="detail"
          :class="{ 'detail-focus': detailFocus }"
          aria-live="polite"
        >
          <div v-if="!selectedId" class="detail-empty">
            <span class="detail-empty-icon">
              <UIcon name="i-ri-leaf-line" size="28" />
            </span>
            <p class="panel-kicker">Start from an ingredient</p>
            <h2>从左侧挑一种食材</h2>
            <p class="site-muted">查看当季、储存和挑选建议，以及它能变成哪些菜。</p>
            <div class="quick-picks">
              <NuxtLink
                v-for="item in filtered.slice(0, 4)"
                :key="item.id"
                :to="{ path: '/ingredients', query: { id: item.id } }"
                class="site-chip"
              >
                {{ item.name }}
              </NuxtLink>
            </div>
          </div>
          <div v-else-if="detailPending" class="site-state">加载中…</div>
          <div v-else-if="!detail" class="site-state">没有找到这种食材。</div>

          <template v-else>
            <p class="site-eyebrow">{{ categoryName(detail.category) }}</p>
            <h2 class="detail-title">{{ detail.name }}</h2>

            <dl class="facts">
              <div>
                <dt>当季</dt>
                <dd>{{ detail.season }}</dd>
              </div>
              <div>
                <dt>储存</dt>
                <dd>{{ detail.storage }}</dd>
              </div>
              <div>
                <dt>挑选</dt>
                <dd>{{ detail.pick }}</dd>
              </div>
            </dl>

            <IngredientNutrition :name="detail.name" />

            <IngredientSubstitutes :items="[detail]" compact />

            <h3 class="recipes-title">能做的菜 <span class="site-muted">· {{ detail.recipes.length }} 道</span></h3>

            <p v-if="!detail.recipes.length" class="site-muted">暂时没有收录使用这种食材的菜谱。</p>

            <template v-else>
              <div v-if="mainRecipes.length" class="recipe-group">
                <h4 class="group-label">以它为主料</h4>
                <NuxtLink v-for="recipe in mainRecipes" :key="recipe.id" :to="`/recipes/${recipe.id}`" class="recipe-row">
                  <span class="recipe-name">{{ recipe.name }}</span>
                  <span class="site-muted">{{ recipe.summary }}</span>
                </NuxtLink>
              </div>
              <div v-if="seasoningRecipes.length" class="recipe-group">
                <h4 class="group-label">作为辅料或调味</h4>
                <NuxtLink v-for="recipe in seasoningRecipes" :key="recipe.id" :to="`/recipes/${recipe.id}`" class="recipe-row">
                  <span class="recipe-name">{{ recipe.name }}</span>
                  <span class="site-muted">{{ recipe.summary }}</span>
                </NuxtLink>
              </div>
            </template>

            <IngredientPairingLab
              :ingredient="detail"
              :pool="ingredientPool"
              :categories="categories"
            />
          </template>
        </section>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
interface Category {
  id: string
  name: string
  description: string
}

interface IngredientItem {
  id: string
  name: string
  category: string
  season: string
  storage: string
  pick: string
}

interface IngredientList {
  status: string
  categories: Category[]
  data: IngredientItem[]
}

interface IngredientRecipe {
  id: string
  name: string
  summary: string
  role: 'main' | 'seasoning'
}

interface IngredientDetail extends IngredientItem {
  recipes: IngredientRecipe[]
}

interface IngredientResponse {
  status: string
  data: IngredientDetail
}

const route = useRoute()
const config = useRuntimeConfig()
const asset = useAssetPath()
const { fetchIngredientList, fetchIngredientDetail } = useCatalogFallback()

const category = ref(typeof route.query.category === 'string' ? route.query.category : '')
const keyword = ref('')
const selectedId = computed(() => (typeof route.query.id === 'string' ? route.query.id : ''))
const detailPanel = ref<HTMLElement | null>(null)
const detailFocus = ref(false)
let detailFocusTimer: ReturnType<typeof setTimeout> | undefined

const { data: list, pending: listPending, error: listError } = await useAsyncData(
  'ingredient-list',
  () => fetchIngredientList<IngredientList>(),
)

// 与菜谱详情同理：useAsyncData 的回调不能返回 null，否则会被判定为没拿到数据，
// 客户端重复请求并可能引发水合不一致。统一用可序列化的占位对象代替。
const MISSING = { __missing: true } as unknown as IngredientDetail

const { data: detailData, pending: detailPending } = await useAsyncData(
  () => `ingredient-${selectedId.value}`,
  () => (selectedId.value
    ? fetchIngredientDetail<IngredientResponse>(selectedId.value)
      .then(res => res.data)
      .catch(() => MISSING)
    : Promise.resolve(MISSING)),
  { watch: [selectedId] },
)

const categories = computed<Category[]>(() => list.value?.categories ?? [])
const ingredientPool = computed<IngredientItem[]>(() => list.value?.data ?? [])
const categoryName = (id: string) => categories.value.find((item: Category) => item.id === id)?.name ?? id

const categoryStats = computed(() => {
  const counts = new Map<string, number>()

  list.value?.data.forEach((item) => {
    counts.set(item.category, (counts.get(item.category) ?? 0) + 1)
  })

  return categories.value.map((category: Category) => ({
    id: category.id,
    name: category.name,
    count: counts.get(category.id) ?? 0,
  }))
})

const filtered = computed<IngredientItem[]>(() => {
  const items = list.value?.data ?? []
  const word = keyword.value.toLowerCase()

  return items.filter(item =>
    (category.value === '' || item.category === category.value)
    && (word === '' || item.name.toLowerCase().includes(word)),
  )
})

const heroStats = computed(() => [
  { value: list.value?.data.length || '—', label: '种食材' },
  { value: categories.value.length || '—', label: '个分类' },
  { value: filtered.value.length || '—', label: '当前匹配' },
])

const detail = computed<IngredientDetail | null>(() => {
  const value = detailData.value as IngredientDetail & { __missing?: boolean }
  return value && !value.__missing ? value : null
})
const mainRecipes = computed(() => detail.value?.recipes.filter((item: IngredientRecipe) => item.role === 'main') ?? [])
const seasoningRecipes = computed(() => detail.value?.recipes.filter((item: IngredientRecipe) => item.role !== 'main') ?? [])

function selectCategory(value: string) {
  category.value = value
}

async function revealDetail(id: string, previous: string) {
  if (!id || id === previous) return

  await nextTick()
  const panel = detailPanel.value
  if (!panel) return

  const rect = panel.getBoundingClientRect()
  if (rect.top < 88 || rect.top > window.innerHeight * 0.82) {
    panel.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }

  detailFocus.value = false
  await nextTick()
  detailFocus.value = true
  clearTimeout(detailFocusTimer)
  detailFocusTimer = setTimeout(() => {
    detailFocus.value = false
  }, 1400)
}

watch(selectedId, revealDetail)
onUnmounted(() => clearTimeout(detailFocusTimer))

useHead({ title: '食材 · 食上最强' })
</script>

<style scoped>
.ingredients-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.browser-shell {
  padding: 26px;
  border: 1px solid var(--line);
  border-radius: 26px;
  background:
    radial-gradient(420px 220px at 100% 0%, color-mix(in srgb, var(--accent) 6%, transparent), transparent 75%),
    var(--surface-soft);
}

.browse-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 22px;
  padding-bottom: 18px;
  border-bottom: 1px solid var(--line);
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.browse-head h2 {
  margin: 0;
  font-size: 26px;
  letter-spacing: -0.025em;
}

.result-note {
  color: var(--muted);
  font-size: 12px;
  white-space: nowrap;
}

.toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
}

.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.search {
  width: 200px;
  height: 36px;
  padding: 0 14px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 14px;
  outline: none;
}

.search:focus {
  border-color: var(--accent);
}

.search::placeholder {
  color: var(--placeholder);
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr);
  gap: 38px;
  align-items: start;
}

.list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
  max-height: 640px;
  overflow-y: auto;
  padding-right: 4px;
}

.item {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 12px 14px;
  border: 1px solid var(--line);
  border-radius: 12px;
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.2s ease, background 0.2s ease;
}

.item:hover {
  border-color: var(--accent);
}

.item[aria-current="true"] {
  border-color: var(--accent);
  background: var(--surface);
}

.item-name {
  font-size: 15px;
  font-weight: 600;
}

.item-cat {
  color: var(--muted);
  font-size: 12px;
}

.detail {
  min-height: 320px;
  padding: 36px;
  border: 1px solid var(--line);
  border-radius: 20px;
  background: var(--surface-soft);
  scroll-margin-top: 96px;
}

.detail-focus {
  animation: detail-focus-ring 1.2s ease;
}

@keyframes detail-focus-ring {
  0% {
    box-shadow: 0 0 0 0 color-mix(in srgb, var(--accent) 42%, transparent);
  }
  45% {
    box-shadow: 0 0 0 7px color-mix(in srgb, var(--accent) 18%, transparent);
  }
  100% {
    box-shadow: 0 0 0 0 transparent;
  }
}

.detail-empty {
  display: grid;
  min-height: 320px;
  align-content: center;
  justify-items: start;
  gap: 10px;
  padding: 18px;
}

.detail-empty-icon {
  display: grid;
  width: 58px;
  height: 58px;
  margin-bottom: 8px;
  place-items: center;
  border-radius: 17px;
  background: var(--accent);
  color: var(--on-accent);
}

.detail-empty h2 {
  margin: 0;
  font-size: 28px;
  letter-spacing: -0.03em;
}

.detail-empty p {
  margin: 0;
  max-width: 420px;
  line-height: 1.7;
}

.quick-picks {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 10px;
}

.detail-title {
  margin: 0;
  font-size: 36px;
  font-weight: 800;
}

.facts {
  display: grid;
  gap: 16px;
  margin: 28px 0 0;
  padding: 0 0 28px;
  border-bottom: 1px solid var(--line);
}

.facts dt {
  color: var(--muted);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.facts dd {
  margin: 4px 0 0;
  font-size: 15px;
  line-height: 1.7;
}

.recipes-title {
  margin: 32px 0 16px;
  font-size: 18px;
  font-weight: 800;
}

.recipe-group + .recipe-group {
  margin-top: 24px;
}

.group-label {
  margin: 0 0 8px;
  color: var(--muted);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.1em;
}

.recipe-row {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 14px 0;
  border-bottom: 1px solid var(--line);
  color: var(--text);
  text-decoration: none;
  transition: color 0.2s ease;
}

.recipe-row:hover .recipe-name {
  color: var(--accent);
}

.recipe-name {
  font-size: 16px;
  font-weight: 700;
  transition: color 0.2s ease;
}

.recipe-row .site-muted {
  font-size: 14px;
  line-height: 1.7;
}

@media (max-width: 900px) {
  .layout {
    grid-template-columns: 1fr;
    gap: 32px;
  }

  .list {
    max-height: none;
  }

  .browser-shell {
    padding: 22px;
  }
}

@media (max-width: 560px) {
  .browse-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
  }

  .browser-shell {
    padding: 18px;
  }

  .detail {
    padding: 24px;
  }

  .detail-title {
    font-size: 28px;
  }

  .search {
    width: 100%;
  }
}
</style>
