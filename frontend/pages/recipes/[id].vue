<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell detail-main">
      <NuxtLink to="/recipes" class="site-link back">← 返回菜谱</NuxtLink>

      <div v-if="pending" class="site-state">加载中…</div>
      <div v-else-if="!recipe" class="site-state">没有找到这道菜谱。</div>

      <article v-else class="reveal">
        <p class="site-eyebrow">{{ categoryName }}</p>
        <div class="title-row">
          <h1 class="site-title">{{ recipe.name }}</h1>
          <FavoriteButton v-if="favoriteRecipe" :recipe="favoriteRecipe" show-label />
        </div>
        <p class="site-lead">{{ recipe.summary }}</p>

        <div class="site-meta facts">
          <span>{{ difficultyText[recipe.difficulty] || recipe.difficulty }}</span>
          <span>{{ recipe.time }} 分钟</span>
          <span>{{ recipe.servings }} 人份</span>
          <span>{{ recipe.taste }}</span>
        </div>

        <div class="layout">
          <section class="panel">
            <h2 class="panel-title">食材</h2>
            <div class="ingredient-group">
              <h3 class="group-label">主料</h3>
              <ul class="ingredient-list">
                <li v-for="item in mainIngredients" :key="item.id">
                  <NuxtLink :to="`/ingredients?id=${item.id}`" class="site-link">{{ item.name }}</NuxtLink>
                  <span class="site-muted">{{ item.amount }}</span>
                </li>
              </ul>
            </div>
            <div class="ingredient-group">
              <h3 class="group-label">辅料与调味</h3>
              <ul class="ingredient-list">
                <li v-for="item in seasoningIngredients" :key="item.id">
                  <NuxtLink :to="`/ingredients?id=${item.id}`" class="site-link">{{ item.name }}</NuxtLink>
                  <span class="site-muted">{{ item.amount }}</span>
                </li>
              </ul>
            </div>
          </section>

          <section class="panel">
            <h2 class="panel-title">做法</h2>
            <ol class="steps">
              <li v-for="(step, index) in recipe.steps" :key="index">
                <span class="step-no">{{ String(index + 1).padStart(2, '0') }}</span>
                <p>{{ step }}</p>
              </li>
            </ol>

            <template v-if="recipe.tips?.length">
              <h2 class="panel-title tips-title">小贴士</h2>
              <ul class="tips">
                <li v-for="tip in recipe.tips" :key="tip">{{ tip }}</li>
              </ul>
            </template>
          </section>
        </div>
      </article>
    </main>
  </div>
</template>

<script setup lang="ts">
import type { FavoriteRecipe } from '~/composables/useFavorites'

interface RecipeIngredient {
  id: string
  name: string
  category: string | null
  amount: string
  role: 'main' | 'seasoning'
}

interface RecipeDetail {
  id: string
  name: string
  category: string
  categoryName: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
  steps: string[]
  tips: string[]
  ingredients: RecipeIngredient[]
}

interface RecipeResponse {
  status: string
  data: RecipeDetail
}

const route = useRoute()
const config = useRuntimeConfig()
const id = computed(() => String(route.params.id))

const { data, pending } = await useAsyncData(
  () => `recipe-${id.value}`,
  () => $fetch<RecipeResponse>(`${config.public.apiBase}/api/recipe.php`, { query: { id: id.value } })
    .then(res => res.data)
    .catch(() => null),
  { watch: [id] },
)

const recipe = computed<RecipeDetail | null>(() => data.value ?? null)
const mainIngredients = computed(() => recipe.value?.ingredients.filter((item: RecipeIngredient) => item.role === 'main') ?? [])
const seasoningIngredients = computed(() => recipe.value?.ingredients.filter((item: RecipeIngredient) => item.role !== 'main') ?? [])

const categoryName = computed(() => recipe.value?.categoryName ?? '')
const favoriteRecipe = computed<FavoriteRecipe | null>(() => recipe.value
  ? {
      id: recipe.value.id,
      name: recipe.value.name,
      category: recipe.value.category,
      categoryName: recipe.value.categoryName,
      difficulty: recipe.value.difficulty,
      time: recipe.value.time,
      servings: recipe.value.servings,
      taste: recipe.value.taste,
      summary: recipe.value.summary,
    }
  : null)

const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

useHead({ title: () => `${recipe.value?.name ?? '菜谱'} · 食上最强` })
</script>

<style scoped>
.detail-main {
  padding-top: 40px;
  padding-bottom: 120px;
}

.back {
  display: inline-block;
  font-size: 14px;
}

.title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
}

.facts {
  margin-top: 28px;
  padding-bottom: 32px;
  border-bottom: 1px solid var(--line);
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr);
  gap: 48px;
  margin-top: 48px;
}

.panel-title {
  margin: 0 0 20px;
  font-size: 20px;
  font-weight: 800;
}

.tips-title {
  margin-top: 40px;
}

.ingredient-group + .ingredient-group {
  margin-top: 28px;
}

.group-label {
  margin: 0 0 12px;
  color: var(--muted);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.1em;
}

.ingredient-list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.ingredient-list li {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  padding: 12px 0;
  border-bottom: 1px solid var(--line);
  font-size: 15px;
}

.steps {
  margin: 0;
  padding: 0;
  list-style: none;
}

.steps li {
  display: flex;
  gap: 20px;
  padding: 0 0 24px;
}

.step-no {
  flex: none;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-style: italic;
  font-size: 18px;
}

.steps p {
  margin: 0;
  color: var(--text-soft);
  font-size: 15px;
  line-height: 1.8;
}

.tips {
  margin: 0;
  padding-left: 20px;
  color: var(--muted);
  line-height: 1.8;
}

@media (max-width: 800px) {
  .layout {
    grid-template-columns: 1fr;
    gap: 40px;
  }
}
</style>
