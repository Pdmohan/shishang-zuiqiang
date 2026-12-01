<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell recipes-main">
      <p class="site-eyebrow">Recipes</p>
      <h1 class="site-title">菜谱</h1>
      <p class="site-lead">按家常、荤菜、海鲜、素菜、汤羹等分类收录，每道菜都标注了用到的食材，可以从食材反查能做的菜。</p>

      <div class="chips" role="group" aria-label="菜谱分类">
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

      <section class="browse-tools" aria-label="搜索和筛选菜谱">
        <label class="search-field">
          <svg class="search-icon" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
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
            ×
          </button>
        </label>

        <div class="filter-bar">
          <div class="filter-group" role="group" aria-label="按难度筛选">
            <span class="filter-label">难度</span>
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

          <div class="filter-group" role="group" aria-label="按耗时筛选">
            <span class="filter-label">耗时</span>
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

          <button
            v-if="hasActiveFilters"
            type="button"
            class="reset-filters"
            @click="resetFilters"
          >
            重置筛选
          </button>
        </div>
      </section>

      <div v-if="pending" class="site-state">加载中…</div>
      <div v-else-if="error" class="site-state">菜谱暂时无法加载，请确认后端服务已启动。</div>
      <div v-else-if="!filteredRecipes.length" class="site-state empty-state">
        <p>没有找到符合条件的菜谱。</p>
        <button type="button" class="site-chip" @click="resetFilters">清除全部筛选</button>
      </div>

      <div v-else class="grid">
        <p class="result-count">共 {{ filteredRecipes.length }} 道菜谱</p>
        <article
          v-for="recipe in filteredRecipes"
          :key="recipe.id"
          class="recipe-card"
        >
          <NuxtLink
            :to="`/recipes/${recipe.id}`"
            class="site-card"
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
}

interface RecipeList {
  status: string
  categories: Category[]
  data: RecipeSummary[]
}

const config = useRuntimeConfig()
const category = ref('')
const keyword = ref('')
const difficulty = ref('')
const maxTime = ref<number | null>(null)

const { data, pending, error } = await useAsyncData(
  'recipe-list',
  () => $fetch<RecipeList>(`${config.public.apiBase}/api/recipes.php`),
)

const categories = computed<Category[]>(() => data.value?.categories ?? [])
const recipes = computed<RecipeSummary[]>(() => data.value?.data ?? [])

const categoryName = (id: string) => categories.value.find((item: Category) => item.id === id)?.name ?? id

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

const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

useHead({ title: '菜谱 · 食上最强' })
</script>

<style scoped>
.recipes-main {
  padding-top: 72px;
  padding-bottom: 120px;
}

.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin: 40px 0 20px;
}

.browse-tools {
  display: grid;
  gap: 20px;
  margin-bottom: 36px;
  padding: 22px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background: rgba(242, 239, 231, 0.025);
}

.search-field {
  display: flex;
  align-items: center;
  gap: 12px;
  max-width: 460px;
  height: 44px;
  padding: 0 16px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: rgba(11, 12, 10, 0.45);
  transition: border-color 0.2s ease;
}

.search-field:focus-within {
  border-color: rgba(213, 237, 139, 0.6);
}

.search-icon {
  flex: none;
  width: 17px;
  height: 17px;
  fill: none;
  stroke: var(--muted);
  stroke-linecap: round;
  stroke-width: 1.8;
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
  color: rgba(242, 239, 231, 0.38);
}

.search-field input::-webkit-search-cancel-button {
  display: none;
}

.clear-search {
  flex: none;
  width: 24px;
  height: 24px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: rgba(242, 239, 231, 0.08);
  color: var(--muted);
  font-size: 18px;
  line-height: 1;
  cursor: pointer;
}

.clear-search:hover {
  color: var(--text);
}

.filter-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 18px 28px;
}

.filter-group {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.filter-label {
  margin-right: 2px;
  color: var(--muted);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.filter-chip {
  height: 30px;
  padding: 0 12px;
  font-size: 13px;
}

.reset-filters {
  margin-left: auto;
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

.result-count {
  grid-column: 1 / -1;
  margin: 0 0 4px;
  color: var(--muted);
  font-size: 13px;
  letter-spacing: 0.04em;
}

.empty-state {
  display: grid;
  justify-items: center;
  gap: 16px;
}

.empty-state p {
  margin: 0;
}

.grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.recipe-card {
  position: relative;
  display: flex;
  min-width: 0;
}

.recipe-card > .site-card {
  flex: 1;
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
  .grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .grid {
    grid-template-columns: 1fr;
  }

  .browse-tools {
    padding: 18px;
  }

  .search-field {
    max-width: none;
  }

  .reset-filters {
    margin-left: 0;
  }
}
</style>
