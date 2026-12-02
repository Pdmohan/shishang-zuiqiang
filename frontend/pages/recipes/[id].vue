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
          <section class="panel ingredient-panel">
            <div class="panel-heading">
              <div>
                <p class="panel-kicker">Mise en place</p>
                <h2 class="panel-title">备料清单</h2>
              </div>
              <button
                type="button"
                class="prep-toggle"
                :disabled="!totalIngredients"
                @click="toggleAllPrep"
              >
                <UIcon :name="allChecked ? 'i-ri-refresh-line' : 'i-ri-check-double-line'" size="15" />
                {{ allChecked ? '重置' : '全部备齐' }}
              </button>
            </div>

            <p class="prep-summary" aria-live="polite">
              已备好 <strong>{{ checkedCount }}</strong> / {{ totalIngredients }} 种食材
            </p>
            <div class="prep-progress" aria-hidden="true">
              <span :style="{ width: `${prepProgress}%` }" />
            </div>

            <div class="ingredient-group">
              <div class="group-head">
                <h3>主料</h3>
                <span>{{ mainIngredients.length }} 种</span>
              </div>
              <div class="ingredient-list" role="list">
                <div
                  v-for="(item, index) in mainIngredients"
                  :key="item.id"
                  class="ingredient-row"
                  :class="{ checked: isChecked(item.id) }"
                  :style="{ '--row-delay': `${Math.min(index * 35, 280)}ms` }"
                  role="listitem"
                >
                  <button
                    type="button"
                    class="ingredient-toggle"
                    :aria-pressed="isChecked(item.id)"
                    @click="toggleIngredient(item.id)"
                  >
                    <span class="ingredient-check">
                      <UIcon v-if="isChecked(item.id)" name="i-ri-check-line" size="13" />
                    </span>
                    <span class="ingredient-icon">
                      <UIcon :name="categoryInfo(item.category).icon" size="16" />
                    </span>
                    <span class="ingredient-copy">
                      <strong>{{ item.name }}</strong>
                      <small>{{ categoryInfo(item.category).name }}</small>
                    </span>
                    <span class="ingredient-amount">{{ item.amount }}</span>
                  </button>
                  <NuxtLink
                    :to="`/ingredients?id=${item.id}`"
                    class="ingredient-detail"
                    :aria-label="`查看${item.name}食材详情`"
                  >
                    <UIcon name="i-ri-arrow-right-up-line" size="15" />
                  </NuxtLink>
                </div>
              </div>
            </div>

            <div class="ingredient-group">
              <div class="group-head">
                <h3>辅料与调味</h3>
                <span>{{ seasoningIngredients.length }} 种</span>
              </div>
              <div class="ingredient-list" role="list">
                <div
                  v-for="(item, index) in seasoningIngredients"
                  :key="item.id"
                  class="ingredient-row"
                  :class="{ checked: isChecked(item.id) }"
                  :style="{ '--row-delay': `${Math.min((mainIngredients.length + index) * 35, 480)}ms` }"
                  role="listitem"
                >
                  <button
                    type="button"
                    class="ingredient-toggle"
                    :aria-pressed="isChecked(item.id)"
                    @click="toggleIngredient(item.id)"
                  >
                    <span class="ingredient-check">
                      <UIcon v-if="isChecked(item.id)" name="i-ri-check-line" size="13" />
                    </span>
                    <span class="ingredient-icon">
                      <UIcon :name="categoryInfo(item.category).icon" size="16" />
                    </span>
                    <span class="ingredient-copy">
                      <strong>{{ item.name }}</strong>
                      <small>{{ categoryInfo(item.category).name }}</small>
                    </span>
                    <span class="ingredient-amount">{{ item.amount }}</span>
                  </button>
                  <NuxtLink
                    :to="`/ingredients?id=${item.id}`"
                    class="ingredient-detail"
                    :aria-label="`查看${item.name}食材详情`"
                  >
                    <UIcon name="i-ri-arrow-right-up-line" size="15" />
                  </NuxtLink>
                </div>
              </div>
            </div>
          </section>

          <section class="panel">
            <div class="panel-heading">
              <div>
                <p class="panel-kicker">Method</p>
                <h2 class="panel-title">做法</h2>
              </div>
              <span class="step-count">{{ recipe.steps.length }} 步</span>
            </div>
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
const checkedIngredients = ref<string[]>([])

const totalIngredients = computed(() => recipe.value?.ingredients.length ?? 0)
const checkedCount = computed(() =>
  recipe.value?.ingredients.filter((item: RecipeIngredient) => checkedIngredients.value.includes(item.id)).length ?? 0,
)
const allChecked = computed(() => totalIngredients.value > 0 && checkedCount.value === totalIngredients.value)
const prepProgress = computed(() =>
  totalIngredients.value === 0 ? 0 : Math.round((checkedCount.value / totalIngredients.value) * 100),
)

const ingredientCategoryMap: Record<string, { name: string, icon: string }> = {
  meat: { name: '肉类', icon: 'i-ri-restaurant-line' },
  seafood: { name: '水产', icon: 'i-ri-water-flash-line' },
  veg: { name: '蔬菜', icon: 'i-ri-leaf-line' },
  fungi: { name: '菌菇', icon: 'i-ri-plant-line' },
  soy: { name: '豆蛋奶', icon: 'i-ri-seedling-line' },
  grain: { name: '谷物主食', icon: 'i-ri-bread-line' },
  fruit: { name: '水果', icon: 'i-ri-apple-line' },
  dry: { name: '干货', icon: 'i-ri-archive-line' },
  season: { name: '调味料', icon: 'i-ri-flask-line' },
  sweet: { name: '糖与烘焙', icon: 'i-ri-cake-3-line' },
}

function categoryInfo(category: string | null) {
  return category && ingredientCategoryMap[category]
    ? ingredientCategoryMap[category]
    : { name: '食材', icon: 'i-ri-bowl-line' }
}

function isChecked(id: string): boolean {
  return checkedIngredients.value.includes(id)
}

function toggleIngredient(id: string) {
  checkedIngredients.value = isChecked(id)
    ? checkedIngredients.value.filter((itemId: string) => itemId !== id)
    : [...checkedIngredients.value, id]
}

function toggleAllPrep() {
  checkedIngredients.value = allChecked.value
    ? []
    : recipe.value?.ingredients.map((item: RecipeIngredient) => item.id) ?? []
}

watch(id, () => {
  checkedIngredients.value = []
})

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
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.42fr);
  gap: 24px;
  margin-top: 40px;
  align-items: start;
}

.panel {
  padding: 28px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background: var(--surface-soft);
}

.ingredient-panel {
  position: sticky;
  top: 92px;
  max-height: calc(100vh - 112px);
  overflow-y: auto;
  background:
    radial-gradient(320px 220px at 0% 0%, color-mix(in srgb, var(--accent) 7%, transparent), transparent 72%),
    var(--surface-soft);
  scrollbar-width: thin;
  scrollbar-color: var(--line-strong) transparent;
}

.panel-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
  margin-bottom: 16px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.panel-title {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  letter-spacing: -0.02em;
}

.tips-title {
  margin-top: 40px;
  margin-bottom: 16px;
}

.prep-toggle {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  height: 32px;
  padding: 0 11px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
  color: var(--muted);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
  transition: color 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}

.prep-toggle:hover:not(:disabled) {
  border-color: var(--accent);
  color: var(--accent);
}

.prep-toggle:disabled {
  opacity: 0.45;
  cursor: default;
}

.prep-summary {
  margin: 0 0 9px;
  color: var(--muted);
  font-size: 12px;
}

.prep-summary strong {
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 16px;
  font-style: italic;
  font-weight: 400;
}

.prep-progress {
  height: 4px;
  margin-bottom: 24px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--line);
}

.prep-progress span {
  display: block;
  width: 0;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--accent-deep), var(--accent));
  transition: width 0.38s cubic-bezier(0.2, 0.7, 0.2, 1);
}

.ingredient-group + .ingredient-group {
  margin-top: 26px;
}

.group-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 10px;
}

.group-head h3 {
  margin: 0;
  color: var(--text);
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.group-head span {
  color: var(--muted);
  font-size: 10px;
}

.ingredient-list {
  display: grid;
  gap: 7px;
}

.ingredient-row {
  display: flex;
  align-items: stretch;
  overflow: hidden;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--surface);
  transition:
    border-color 0.22s ease,
    background 0.22s ease,
    transform 0.22s ease;
  animation: ingredient-row-in 0.45s cubic-bezier(0.2, 0.7, 0.2, 1) both;
  animation-delay: var(--row-delay, 0ms);
}

.ingredient-row:hover {
  border-color: color-mix(in srgb, var(--accent) 45%, var(--line));
  transform: translateX(2px);
}

.ingredient-row.checked {
  border-color: color-mix(in srgb, var(--accent) 36%, var(--line));
  background: color-mix(in srgb, var(--accent) 8%, var(--surface));
}

.ingredient-toggle {
  display: grid;
  flex: 1;
  grid-template-columns: 22px 30px minmax(0, 1fr) auto;
  align-items: center;
  gap: 9px;
  min-width: 0;
  padding: 10px 8px 10px 10px;
  border: 0;
  background: transparent;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.ingredient-toggle:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: -2px;
}

.ingredient-check {
  display: grid;
  width: 21px;
  height: 21px;
  place-items: center;
  border: 1px solid var(--line-strong);
  border-radius: 50%;
  background: transparent;
  color: var(--on-accent);
  transition: background 0.22s ease, border-color 0.22s ease, transform 0.22s ease;
}

.ingredient-row.checked .ingredient-check {
  border-color: var(--accent);
  background: var(--accent);
  transform: scale(1.04);
}

.ingredient-icon {
  display: grid;
  width: 30px;
  height: 30px;
  place-items: center;
  border-radius: 9px;
  background: var(--surface-soft);
  color: var(--accent);
  transition: opacity 0.22s ease;
}

.ingredient-row.checked .ingredient-icon {
  opacity: 0.58;
}

.ingredient-copy {
  display: grid;
  min-width: 0;
}

.ingredient-copy strong {
  overflow: hidden;
  font-size: 14px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
  transition: color 0.22s ease, text-decoration-color 0.22s ease;
}

.ingredient-copy small {
  margin-top: 2px;
  overflow: hidden;
  color: var(--muted);
  font-size: 10px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ingredient-row.checked .ingredient-copy strong {
  color: var(--muted);
  text-decoration: line-through;
  text-decoration-color: color-mix(in srgb, var(--accent) 70%, transparent);
}

.ingredient-amount {
  color: var(--muted);
  font-size: 11px;
  white-space: nowrap;
}

.ingredient-detail {
  display: grid;
  width: 34px;
  flex: none;
  place-items: center;
  border-left: 1px solid var(--line);
  color: var(--faint);
  text-decoration: none;
  transition: color 0.2s ease, background 0.2s ease;
}

.ingredient-detail:hover {
  background: var(--surface-soft);
  color: var(--accent);
}

.step-count {
  padding: 5px 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  color: var(--muted);
  font-size: 11px;
  white-space: nowrap;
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

@keyframes ingredient-row-in {
  from {
    opacity: 0;
    transform: translateY(7px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@media (max-width: 900px) {
  .layout {
    grid-template-columns: 1fr;
    gap: 20px;
  }

  .ingredient-panel {
    position: static;
    max-height: none;
    overflow: visible;
  }
}

@media (max-width: 560px) {
  .panel {
    padding: 20px;
  }

  .panel-heading {
    align-items: flex-start;
  }

  .ingredient-toggle {
    grid-template-columns: 21px 28px minmax(0, 1fr) auto;
    gap: 7px;
    padding-left: 8px;
  }

  .ingredient-copy strong {
    font-size: 13px;
  }

  .ingredient-detail {
    width: 30px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .ingredient-row,
  .prep-progress span,
  .ingredient-check,
  .ingredient-copy strong {
    animation: none;
    transition: none;
  }
}
</style>
