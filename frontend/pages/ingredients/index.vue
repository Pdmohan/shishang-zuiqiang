<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell ingredients-main">
      <p class="site-eyebrow">Ingredients</p>
      <h1 class="site-title">食材</h1>
      <p class="site-lead">选择一种食材，查看它的挑选与储存要点，以及能做出哪些菜。</p>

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

      <div class="layout reveal">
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

        <section class="detail" aria-live="polite">
          <div v-if="!selectedId" class="site-state">从左侧选择一种食材。</div>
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
          </template>
        </section>
      </div>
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

const category = ref(typeof route.query.category === 'string' ? route.query.category : '')
const keyword = ref('')
const selectedId = computed(() => (typeof route.query.id === 'string' ? route.query.id : ''))

const { data: list, pending: listPending, error: listError } = await useAsyncData(
  'ingredient-list',
  () => $fetch<IngredientList>(`${config.public.apiBase}/api/ingredients.php`),
)

const { data: detailData, pending: detailPending } = await useAsyncData(
  () => `ingredient-${selectedId.value}`,
  () => (selectedId.value
    ? $fetch<IngredientResponse>(`${config.public.apiBase}/api/ingredient.php`, { query: { id: selectedId.value } })
      .then(res => res.data)
      .catch(() => null)
    : Promise.resolve(null)),
  { watch: [selectedId] },
)

const categories = computed<Category[]>(() => list.value?.categories ?? [])
const categoryName = (id: string) => categories.value.find((item: Category) => item.id === id)?.name ?? id

const filtered = computed<IngredientItem[]>(() => {
  const items = list.value?.data ?? []
  const word = keyword.value.toLowerCase()

  return items.filter(item =>
    (category.value === '' || item.category === category.value)
    && (word === '' || item.name.toLowerCase().includes(word)),
  )
})

const detail = computed<IngredientDetail | null>(() => detailData.value ?? null)
const mainRecipes = computed(() => detail.value?.recipes.filter((item: IngredientRecipe) => item.role === 'main') ?? [])
const seasoningRecipes = computed(() => detail.value?.recipes.filter((item: IngredientRecipe) => item.role !== 'main') ?? [])

useHead({ title: '食材 · 食上最强' })
</script>

<style scoped>
.ingredients-main {
  padding-top: 72px;
  padding-bottom: 120px;
}

.toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin: 40px 0 32px;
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
  gap: 48px;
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
}

@media (max-width: 560px) {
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
