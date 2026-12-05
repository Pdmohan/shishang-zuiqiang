<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell recipes-main">
      <PageHero
        eyebrow="Recipes"
        title="菜谱"
        lead="按家常、荤菜、海鲜、素菜、汤羹等分类收录，每道菜都标注了用到的食材，可以从食材反查能做的菜。"
        icon="i-ri-book-open-line"
        :images="[asset('/images/food-noodle.jpg'), asset('/images/food-dessert.jpg'), asset('/images/food-chicken.jpg')]"
        :stats="heroStats"
      >
        <template #actions>
          <button type="button" class="hero-action" :disabled="!recipes.length" @click="openRandomRecipe">
            <UIcon name="i-ri-shuffle-line" size="17" />
            随便来一道
          </button>
          <NuxtLink to="/favorites" class="hero-action secondary">
            <UIcon name="i-ri-heart-3-line" size="17" />
            我的收藏
          </NuxtLink>
        </template>
      </PageHero>

      <RecipeSpotlight :recipes="spotlightRecipes" />

      <MealPlanner :recipes="plannerRecipes" />

      <div class="catalog-layout">
        <aside class="filter-panel reveal" aria-label="搜索和筛选菜谱">
          <div class="filter-panel-head">
            <div>
              <p class="panel-kicker">Filter the pantry</p>
              <h2>找到想吃的</h2>
            </div>
            <button
              v-if="hasActiveFilters"
              type="button"
              class="reset-filters"
              @click="resetFilters"
            >
              重置
            </button>
          </div>

          <label class="search-field">
            <UIcon name="i-ri-search-line" size="17" class="search-icon" />
            <input
              v-model.trim="keyword"
              type="search"
              placeholder="搜索菜名、口味或关键词"
              aria-label="搜索菜谱"
            >
            <button
              v-if="keyword"
              type="button"
              class="clear-search"
              aria-label="清空搜索"
              @click="keyword = ''"
            >
              <UIcon name="i-ri-close-line" size="16" />
            </button>
          </label>

          <div class="filter-section">
            <span class="filter-label">分类</span>
            <div class="chips" role="group" aria-label="菜谱分类">
              <button
                type="button"
                class="site-chip filter-chip"
                :aria-pressed="category === ''"
                @click="category = ''"
              >
                全部
              </button>
              <button
                v-for="item in categories"
                :key="item.id"
                type="button"
                class="site-chip filter-chip"
                :aria-pressed="category === item.id"
                @click="category = item.id"
              >
                {{ item.name }}
              </button>
            </div>
          </div>

          <div class="filter-section">
            <span class="filter-label">难度</span>
            <div class="chips" role="group" aria-label="按难度筛选">
              <button
                v-for="item in difficultyOptions"
                :key="item.value"
                type="button"
                class="site-chip filter-chip"
                :aria-pressed="difficulty === item.value"
                @click="difficulty = difficulty === item.value ? '' : item.value"
              >
                {{ item.label }}
              </button>
            </div>
          </div>

          <div class="filter-section">
            <span class="filter-label">耗时</span>
            <div class="chips" role="group" aria-label="按耗时筛选">
              <button
                v-for="item in timeOptions"
                :key="item.value"
                type="button"
                class="site-chip filter-chip"
                :aria-pressed="maxTime === item.value"
                @click="maxTime = maxTime === item.value ? null : item.value"
              >
                {{ item.label }}
              </button>
            </div>
          </div>

          <RecipeTimePulse
            :recipes="recipes"
            :active-max-time="maxTime"
            @select="selectMaxTime"
          />

          <div class="filter-summary">
            <span>当前 {{ filteredRecipes.length }} 道</span>
            <span>共 {{ recipes.length }} 道</span>
          </div>
        </aside>

        <section class="results-panel" aria-live="polite">
          <div class="results-heading">
            <div>
              <p class="panel-kicker">Recipe index</p>
              <h2>{{ category ? categoryName(category) : '全部菜谱' }}</h2>
            </div>
            <span class="result-count">共 {{ filteredRecipes.length }} 道菜谱</span>
          </div>

          <div v-if="pending" class="site-state">加载中…</div>
          <div v-else-if="error" class="site-state">菜谱暂时无法加载，请确认后端服务已启动。</div>
          <div v-else-if="!filteredRecipes.length" class="site-state empty-state">
            <p>没有找到符合条件的菜谱。</p>
            <button type="button" class="site-chip" @click="resetFilters">清除全部筛选</button>
          </div>

          <div v-else class="grid">
            <article
              v-for="(recipe, index) in filteredRecipes"
              :key="recipe.id"
              class="recipe-card reveal"
              :class="{ 'has-cover': recipe.image }"
              :style="{ '--reveal-delay': `${Math.min(index * 45, 315)}ms` }"
            >
              <NuxtLink
                :to="`/recipes/${recipe.id}`"
                class="site-card"
              >
                <img
                  v-if="recipe.image"
                  class="card-cover"
                  :src="thumbUrl(recipe.image)"
                  :alt="`${recipe.name} 成品照片`"
                  loading="lazy"
                  @error="onImageError"
                >
                <span class="card-category">{{ categoryName(recipe.category) }}</span>
                <h2 class="card-title">{{ recipe.name }}</h2>
                <p class="card-summary">{{ recipe.summary }}</p>
                <div class="site-meta">
                  <span>{{ difficultyText[recipe.difficulty] || recipe.difficulty }}</span>
                  <span>{{ recipe.time }} 分钟</span>
                  <span>{{ recipe.servings }} 人份</span>
                  <span>{{ recipe.taste }}</span>
                </div>
              </NuxtLink>
              <FavoriteButton :recipe="favoritePayload(recipe)" floating />
            </article>
          </div>
        </section>
      </div>
    </main>
  </div>
</template>

<script setup lang="ts">
import type { FavoriteRecipe } from '~/composables/useFavorites'

interface Category {
  id: string
  name: string
  description: string
}

interface RecipeSummary {
  id: string
  name: string
  category: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
  image?: string
}

interface RecipeList {
  status: string
  categories: Category[]
  data: RecipeSummary[]
}

const config = useRuntimeConfig()
const asset = useAssetPath()
const { fetchRecipeList } = useCatalogFallback()
const route = useRoute()
const router = useRouter()
const category = ref(typeof route.query.category === 'string' ? route.query.category : '')
const keyword = ref(typeof route.query.q === 'string' ? route.query.q : '')
const difficulty = ref('')
const maxTime = ref<number | null>(null)

const { data, pending, error } = await useAsyncData(
  'recipe-list',
  () => fetchRecipeList<RecipeList>(),
)

const categories = computed<Category[]>(() => data.value?.categories ?? [])
const recipes = computed<RecipeSummary[]>(() => data.value?.data ?? [])

const categoryName = (id: string) => categories.value.find((item: Category) => item.id === id)?.name ?? id

const plannerRecipes = computed(() => recipes.value.map((recipe: RecipeSummary) => ({
  id: recipe.id,
  name: recipe.name,
  category: recipe.category,
  categoryName: categoryName(recipe.category),
  time: recipe.time,
  taste: recipe.taste,
})))

const spotlightRecipes = computed(() => recipes.value.map((recipe: RecipeSummary) => ({
  ...recipe,
  categoryName: categoryName(recipe.category),
})))

const favoritePayload = (recipe: RecipeSummary): FavoriteRecipe => ({
  id: recipe.id,
  name: recipe.name,
  category: recipe.category,
  categoryName: categoryName(recipe.category),
  difficulty: recipe.difficulty,
  time: recipe.time,
  servings: recipe.servings,
  taste: recipe.taste,
  summary: recipe.summary,
})

const difficultyOptions = [
  { value: 'easy', label: '新手友好' },
  { value: 'medium', label: '需要些功夫' },
  { value: 'hard', label: '挑战进阶' },
]

const timeOptions = [
  { value: 20, label: '20 分钟内' },
  { value: 30, label: '30 分钟内' },
  { value: 45, label: '45 分钟内' },
]

const filteredRecipes = computed<RecipeSummary[]>(() => {
  const word = keyword.value.toLowerCase()

  return recipes.value.filter((recipe: RecipeSummary) => {
    const searchable = [recipe.name, recipe.summary, recipe.taste, categoryName(recipe.category)]
      .join(' ')
      .toLowerCase()

    return (category.value === '' || recipe.category === category.value)
      && (difficulty.value === '' || recipe.difficulty === difficulty.value)
      && (maxTime.value === null || recipe.time <= maxTime.value)
      && (word === '' || searchable.includes(word))
  })
})

const heroStats = computed(() => [
  { value: recipes.value.length || '—', label: '道菜谱' },
  { value: categories.value.length || '—', label: '个分类' },
  {
    value: recipes.value.length ? Math.min(...recipes.value.map((recipe: RecipeSummary) => recipe.time)) : '—',
    label: '分钟快手',
  },
])

const hasActiveFilters = computed(() =>
  category.value !== ''
  || keyword.value !== ''
  || difficulty.value !== ''
  || maxTime.value !== null,
)

function resetFilters() {
  category.value = ''
  keyword.value = ''
  difficulty.value = ''
  maxTime.value = null
}

function selectMaxTime(value: number | null) {
  maxTime.value = value
}

function openRandomRecipe() {
  if (!recipes.value.length) return

  const recipe = recipes.value[Math.floor(Math.random() * recipes.value.length)]
  if (recipe) router.push(`/recipes/${recipe.id}`)
}

const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

useHead({ title: '菜谱 · 食上最强' })
</script>

<style scoped>
.recipes-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.hero-action {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  height: 40px;
  padding: 0 16px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: filter 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.hero-action:hover:not(:disabled) {
  filter: brightness(1.08);
  transform: translateY(-1px);
}

.hero-action.secondary {
  border-color: var(--line-strong);
  background: transparent;
  color: var(--text);
}

.hero-action.secondary:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.hero-action:disabled {
  opacity: 0.5;
  cursor: default;
}

.catalog-layout {
  display: grid;
  grid-template-columns: 286px minmax(0, 1fr);
  gap: 28px;
  align-items: start;
}

.filter-panel {
  position: sticky;
  top: 96px;
  padding: 22px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(300px 180px at 0% 0%, color-mix(in srgb, var(--accent) 7%, transparent), transparent 75%),
    var(--surface-soft);
}

.filter-panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 20px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.filter-panel-head h2,
.results-heading h2 {
  margin: 0;
  font-size: 24px;
  letter-spacing: -0.025em;
}

.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
}

.search-field {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  height: 42px;
  padding: 0 14px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface-strong);
  transition: border-color 0.2s ease;
}

.search-field:focus-within {
  border-color: var(--accent);
}

.search-icon {
  flex: none;
  color: var(--muted);
}

.search-field input {
  width: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 14px;
}

.search-field input::placeholder {
  color: var(--placeholder);
}

.search-field input::-webkit-search-cancel-button {
  display: none;
}

.clear-search {
  display: grid;
  flex: none;
  width: 24px;
  height: 24px;
  padding: 0;
  place-items: center;
  border: 0;
  border-radius: 50%;
  background: var(--surface);
  color: var(--muted);
  font-size: 18px;
  line-height: 1;
  cursor: pointer;
}

.clear-search:hover {
  color: var(--text);
}

.filter-section {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid var(--line);
}

.filter-label {
  display: block;
  margin-bottom: 10px;
  color: var(--muted);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.filter-chip {
  height: 30px;
  padding: 0 11px;
  font-size: 13px;
}

.reset-filters {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.reset-filters:hover {
  text-decoration: underline;
}

.filter-summary {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-top: 22px;
  padding-top: 16px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.04em;
}

.results-panel {
  min-width: 0;
}

.results-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 18px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--line);
}

.result-count {
  margin: 0 0 4px;
  color: var(--muted);
  font-size: 13px;
  letter-spacing: 0.04em;
  white-space: nowrap;
}

.empty-state {
  display: grid;
  justify-items: center;
  gap: 16px;
  padding: 64px 0;
}

.empty-state p {
  margin: 0;
}

.grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.recipe-card {
  position: relative;
  display: flex;
  min-width: 0;
}

.recipe-card > .site-card {
  flex: 1;
}

/* 有成品照片时让封面顶到卡片边缘，内容仍按原内边距排 */
.recipe-card.has-cover > .site-card {
  padding-top: 0;
  overflow: hidden;
}

.card-cover {
  display: block;
  width: calc(100% + 48px);
  /* preflight 给 img 加了 max-width: 100%，会把负边距撑出去的宽度压回来 */
  max-width: none;
  margin: 0 -24px;
  /* 卡片 16px 圆角 + 1px 边框，封面顶部自己圆角最稳，不依赖父级裁剪 */
  border-radius: 15px 15px 0 0;
  aspect-ratio: 16 / 10;
  object-fit: cover;
  background: var(--surface);
  transition: transform 0.4s ease;
}

.recipe-card > .site-card:hover .card-cover {
  transform: scale(1.03);
}

.card-cover.is-broken {
  display: none;
}

.card-category {
  color: var(--accent);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.card-title {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
}

.card-summary {
  flex: 1;
  margin: 0;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.75;
}

@media (max-width: 960px) {
  .catalog-layout {
    grid-template-columns: 1fr;
  }

  .filter-panel {
    position: static;
  }
}

@media (max-width: 640px) {
  .grid {
    grid-template-columns: 1fr;
  }

  .filter-panel {
    padding: 18px;
  }

  .results-heading {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
  }

  .result-count {
    margin: 0;
  }
}
</style>
