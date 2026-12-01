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

      <div v-if="pending" class="site-state">加载中…</div>
      <div v-else-if="error" class="site-state">菜谱暂时无法加载，请确认后端服务已启动。</div>
      <div v-else-if="!recipes.length" class="site-state">这个分类暂时没有菜谱。</div>

      <div v-else class="grid">
        <NuxtLink
          v-for="recipe in recipes"
          :key="recipe.id"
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

const { data, pending, error } = await useAsyncData(
  'recipe-list',
  () => $fetch<RecipeList>(`${config.public.apiBase}/api/recipes.php`, {
    query: category.value ? { category: category.value } : {},
  }),
  { watch: [category] },
)

const categories = computed(() => data.value?.categories ?? [])
const recipes = computed(() => data.value?.data ?? [])

const categoryName = (id: string) => categories.value.find(item => item.id === id)?.name ?? id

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
  margin: 40px 0 48px;
}

.grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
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
}
</style>
