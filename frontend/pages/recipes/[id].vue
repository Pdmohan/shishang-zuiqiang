<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell detail-main">
      <NuxtLink v-if="!recipe" to="/recipes" class="site-link back">← 返回菜谱</NuxtLink>

      <div v-if="pending" class="site-state">加载中…</div>
      <div v-else-if="!recipe" class="site-state">没有找到这道菜谱。</div>

      <article v-else class="reveal">
        <section class="recipe-hero" :class="{ 'has-photo': recipe.image }" :style="heroThemeVars">
          <img
            v-if="recipe.image"
            class="hero-cover"
            :src="recipe.image"
            alt=""
            @error="onImageError"
          >
          <span v-if="recipe.image" class="hero-cover-tint" aria-hidden="true" />
          <span class="hero-orb hero-orb-one" aria-hidden="true" />
          <span class="hero-orb hero-orb-two" aria-hidden="true" />
          <span class="recipe-hero-shade" />
          <span class="hero-watermark" aria-hidden="true">{{ categoryName }}</span>

          <div class="recipe-hero-content">
            <NuxtLink to="/recipes" class="hero-back">
              <UIcon name="i-ri-arrow-left-line" size="16" />
              返回菜谱
            </NuxtLink>

            <div class="hero-kicker-row">
              <span class="hero-category">{{ categoryName }}</span>
              <span class="hero-archive">Campus recipe archive</span>
            </div>

            <div class="hero-title-row">
              <h1 class="hero-title">{{ recipe.name }}</h1>
              <FavoriteButton v-if="favoriteRecipe" :recipe="favoriteRecipe" show-label />
              <MenuShareButton
                :title="recipe.name"
                :subtitle="`${currentServings} 人份 · ${recipe.time} 分钟 · ${recipe.taste}`"
                :items="shareIngredients"
                label="分享"
              />
            </div>

            <p class="hero-lead">{{ recipe.summary }}</p>

            <div class="hero-meta">
              <span>
                <UIcon name="i-ri-restaurant-line" size="15" />
                {{ difficultyText[recipe.difficulty] || recipe.difficulty }}
              </span>
              <span>
                <UIcon name="i-ri-time-line" size="15" />
                {{ recipe.time }} 分钟
              </span>
              <span>
                <UIcon name="i-ri-user-3-line" size="15" />
                推荐 {{ recipe.servings }} 人份
              </span>
              <span>
                <UIcon name="i-ri-sparkling-line" size="15" />
                {{ recipe.taste }}
              </span>
            </div>
          </div>
        </section>

        <RecipeFlavorProfile
          :taste="recipe.taste"
          :category="recipe.category"
          :time="recipe.time"
          :difficulty="recipe.difficulty"
          :servings="currentServings"
        />

        <RecipeServingScaler
          v-model="customServings"
          :recommended="recipe.servings"
        />

        <div class="layout">
          <section class="panel ingredient-panel" :class="{ 'panel-complete': allChecked }">
            <div class="panel-heading">
              <div>
                <p class="panel-kicker">Mise en place</p>
                <div class="panel-title-row">
                  <h2 class="panel-title">备料清单</h2>
                  <span class="panel-serving-badge">{{ currentServings }} 人份</span>
                </div>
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

            <div class="progress-block" :class="`tone-${prepTone}`">
              <p class="prep-summary" aria-live="polite">
                <span class="summary-copy">
                  已备好 <strong>{{ checkedCount }}</strong> / {{ totalIngredients }} 种食材
                  <span
                    class="prep-scale-copy"
                    :class="{ adjusted: currentServings !== recipe.servings }"
                  >
                    按 {{ currentServings }} 人份换算
                  </span>
                </span>
                <span class="progress-status">
                  <UIcon :name="allChecked ? 'i-ri-check-line' : 'i-ri-time-line'" size="12" />
                  {{ prepStatusText }} · {{ prepProgress }}%
                </span>
              </p>
              <div
                class="prep-progress"
                role="progressbar"
                aria-label="备料进度"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-valuenow="prepProgress"
              >
                <span :style="{ width: `${prepProgress}%` }" />
              </div>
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
                    <span
                      class="ingredient-amount"
                      :class="{ adjusted: isAmountAdjusted(item) }"
                      :title="amountTitle(item)"
                    >
                      <Transition name="amount-swap" mode="out-in">
                        <span :key="`${item.id}-${currentServings}`">
                          {{ scaledIngredientAmounts.get(item.id)?.text ?? item.amount }}
                        </span>
                      </Transition>
                    </span>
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
                    <span
                      class="ingredient-amount"
                      :class="{ adjusted: isAmountAdjusted(item) }"
                      :title="amountTitle(item)"
                    >
                      <Transition name="amount-swap" mode="out-in">
                        <span :key="`${item.id}-${currentServings}`">
                          {{ scaledIngredientAmounts.get(item.id)?.text ?? item.amount }}
                        </span>
                      </Transition>
                    </span>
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

          <section class="panel method-panel" :class="{ 'panel-complete': allStepsDone }">
            <div class="panel-heading">
              <div>
                <p class="panel-kicker">Method</p>
                <h2 class="panel-title">做法</h2>
              </div>
              <button
                type="button"
                class="prep-toggle"
                @click="toggleAllSteps"
              >
                <UIcon :name="allStepsDone ? 'i-ri-refresh-line' : 'i-ri-check-double-line'" size="15" />
                {{ allStepsDone ? '重置' : '全部完成' }}
              </button>
            </div>

            <div class="progress-block" :class="`tone-${stepTone}`">
              <p class="method-summary" aria-live="polite">
                <span class="summary-copy">
                  已完成 <strong>{{ completedStepCount }}</strong> / {{ recipe.steps.length }} 步
                </span>
                <span class="progress-status">
                  <UIcon :name="allStepsDone ? 'i-ri-check-line' : 'i-ri-time-line'" size="12" />
                  {{ stepStatusText }} · {{ stepProgress }}%
                </span>
              </p>
              <div
                class="method-progress"
                role="progressbar"
                aria-label="做法进度"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-valuenow="stepProgress"
              >
                <span :style="{ width: `${stepProgress}%` }" />
              </div>
            </div>

            <ol class="steps">
              <li
                v-for="(step, index) in recipe.steps"
                :key="index"
                class="step-row"
                :class="{ complete: isStepDone(index) }"
                :style="{ '--step-delay': `${Math.min(index * 55, 330)}ms` }"
              >
                <button
                  type="button"
                  class="step-toggle"
                  :aria-pressed="isStepDone(index)"
                  @click="toggleStep(index)"
                >
                  <span class="step-no">{{ String(index + 1).padStart(2, '0') }}</span>
                  <span class="step-copy">
                    <small>Step {{ String(index + 1).padStart(2, '0') }}</small>
                    <p>{{ step }}</p>
                  </span>
                  <span class="step-check">
                    <UIcon v-if="isStepDone(index)" name="i-ri-check-line" size="14" />
                  </span>
                </button>
              </li>
            </ol>

            <div class="finish-note" :class="{ done: allStepsDone }">
              <UIcon :name="allStepsDone ? 'i-ri-restaurant-2-line' : 'i-ri-fire-line'" size="20" />
              <div>
                <strong>{{ allStepsDone ? '可以上桌了' : '慢慢来，火候最重要' }}</strong>
                <p>{{ allStepsDone ? '全部步骤完成，趁热装盘，开饭。' : '每完成一步就点一下，进度会自动记录。' }}</p>
              </div>
            </div>

            <CookingTimer :default-minutes="recipe.time" />

            <div class="cooking-mode-row">
              <CookingMode
                :recipe-name="recipe.name"
                :steps="recipe.steps"
                @complete="markCooked"
              />
              <span v-if="cookCount">已经记录 {{ cookCount }} 次开火</span>
              <span v-if="cookedNotice" class="cooked-notice">{{ cookedNotice }}</span>
            </div>

            <template v-if="recipe.tips?.length">
              <div class="tips-heading">
                <div>
                  <p class="panel-kicker">Kitchen notes</p>
                  <h2 class="panel-title">小贴士</h2>
                </div>
                <span class="tip-count">{{ recipe.tips.length }} 条</span>
              </div>
              <div class="tip-grid">
                <article
                  v-for="(tip, index) in recipe.tips"
                  :key="tip"
                  class="tip-card"
                  :style="{ '--tip-delay': `${index * 70}ms` }"
                >
                  <span class="tip-icon">
                    <UIcon name="i-ri-lightbulb-flash-line" size="17" />
                  </span>
                  <p>{{ tip }}</p>
                  <small>{{ String(index + 1).padStart(2, '0') }}</small>
                </article>
              </div>
            </template>
          </section>
        </div>

        <IngredientSubstitutes :items="recipe.ingredients" />

        <RecipePairingBoard
          v-if="pairingRecipe"
          :base-recipe="pairingRecipe"
        />

        <RecipeReviews :recipe-id="recipe.id" :recipe-name="recipe.name" />

        <RelatedRecipes
          :category="recipe.category"
          :category-name="categoryName"
          :current-id="recipe.id"
        />
      </article>
    </main>
  </div>
</template>

<script setup lang="ts">
import type { FavoriteRecipe } from '~/composables/useFavorites'
import { scaleIngredientAmount } from '~/utils/ingredientAmount'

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
  image?: string
}

interface RecipeResponse {
  status: string
  data: RecipeDetail
}

const route = useRoute()
const config = useRuntimeConfig()
const id = computed(() => String(route.params.id))

// 取不到菜谱时不能返回 null：useAsyncData 视 null/undefined 为「没拿到数据」，
// 会在客户端重复请求，导致服务端渲染「没有找到」而客户端渲染「加载中」，触发水合不一致。
// 这里返回一个可被 payload 序列化的占位对象，再在 computed 里还原成 null。
const MISSING = { __missing: true } as unknown as RecipeDetail
const { data, pending } = await useAsyncData(
  () => `recipe-${id.value}`,
  () => $fetch<RecipeResponse>(`${config.public.apiBase}/api/recipe.php`, { query: { id: id.value } })
    .then(res => res.data)
    .catch(() => MISSING),

  { watch: [id] },
)

const recipe = computed<RecipeDetail | null>(() => {
  const value = data.value as RecipeDetail & { __missing?: boolean }
  return value && !value.__missing ? value : null
})
const mainIngredients = computed(() => recipe.value?.ingredients.filter((item: RecipeIngredient) => item.role === 'main') ?? [])
const seasoningIngredients = computed(() => recipe.value?.ingredients.filter((item: RecipeIngredient) => item.role !== 'main') ?? [])
const checkedIngredients = ref<string[]>([])
const completedSteps = ref<number[]>([])
const customServings = ref(1)
const cookedNotice = ref('')
const viewedRecipeIds = useState<string[]>('viewed-recipe-ids', () => [])
const { recordCook, countFor } = useCookingHistory()
let cookedTimer: ReturnType<typeof setTimeout> | undefined

const currentServings = computed(() => Math.max(1, customServings.value))
const servingsRatio = computed(() => {
  const recommended = recipe.value?.servings ?? 1
  return recommended > 0 ? currentServings.value / recommended : 1
})
const scaledIngredientAmounts = computed(() => {
  const amounts = new Map<string, ReturnType<typeof scaleIngredientAmount>>()

  recipe.value?.ingredients.forEach((item: RecipeIngredient) => {
    amounts.set(item.id, scaleIngredientAmount(item.amount, servingsRatio.value))
  })

  return amounts
})

const cookCount = computed(() => recipe.value ? countFor(recipe.value.id) : 0)

const shareIngredients = computed(() => recipe.value?.ingredients
  .slice(0, 5)
  .map((item: RecipeIngredient) => ({
    name: item.name,
    meta: scaledIngredientAmounts.value.get(item.id)?.text ?? item.amount,
  })) ?? [])

const totalIngredients = computed(() => recipe.value?.ingredients.length ?? 0)
const checkedCount = computed(() =>
  recipe.value?.ingredients.filter((item: RecipeIngredient) => checkedIngredients.value.includes(item.id)).length ?? 0,
)
const allChecked = computed(() => totalIngredients.value > 0 && checkedCount.value === totalIngredients.value)
const prepProgress = computed(() =>
  totalIngredients.value === 0 ? 0 : Math.round((checkedCount.value / totalIngredients.value) * 100),
)
const totalSteps = computed(() => recipe.value?.steps.length ?? 0)
const completedStepCount = computed(() =>
  completedSteps.value.filter((index: number) => index >= 0 && index < totalSteps.value).length,
)
const allStepsDone = computed(() => totalSteps.value > 0 && completedStepCount.value === totalSteps.value)
const stepProgress = computed(() =>
  totalSteps.value === 0 ? 0 : Math.round((completedStepCount.value / totalSteps.value) * 100),
)
const prepTone = computed(() => progressTone(prepProgress.value, allChecked.value))
const stepTone = computed(() => progressTone(stepProgress.value, allStepsDone.value))
const prepStatusText = computed(() => {
  if (allChecked.value) return '备料完成'
  return checkedCount.value ? '备料中' : '待开始'
})
const stepStatusText = computed(() => {
  if (allStepsDone.value) return '全部完成'
  return completedStepCount.value ? '进行中' : '待开始'
})

function progressTone(percent: number, complete: boolean): 'low' | 'mid' | 'done' {
  if (complete) return 'done'
  return percent >= 50 ? 'mid' : 'low'
}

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

function isAmountAdjusted(item: RecipeIngredient): boolean {
  return currentServings.value !== (recipe.value?.servings ?? currentServings.value)
    && Boolean(scaledIngredientAmounts.value.get(item.id)?.scalable)
}

function amountTitle(item: RecipeIngredient): string {
  return scaledIngredientAmounts.value.get(item.id)?.scalable
    ? `按 ${currentServings.value} 人份换算`
    : '按个人口味添加，不自动换算'
}

function markCooked() {
  if (!recipe.value) return

  recordCook({
    recipeId: recipe.value.id,
    name: recipe.value.name,
    category: recipe.value.category,
    categoryName: recipe.value.categoryName,
  }, currentServings.value)
  cookedNotice.value = '做饭记录已保存'

  if (cookedTimer) clearTimeout(cookedTimer)
  cookedTimer = setTimeout(() => {
    cookedNotice.value = ''
  }, 2200)
}

function trackView(recipeId: string) {
  if (typeof window === 'undefined' || viewedRecipeIds.value.includes(recipeId)) return

  viewedRecipeIds.value = [...viewedRecipeIds.value, recipeId]
  void $fetch(`${config.public.apiBase}/api/recipe-view.php`, {
    method: 'POST',
    body: { recipeId },
  }).catch(() => {
    // 浏览统计失败不影响页面
  })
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

function isStepDone(index: number): boolean {
  return completedSteps.value.includes(index)
}

function toggleStep(index: number) {
  completedSteps.value = isStepDone(index)
    ? completedSteps.value.filter((stepIndex: number) => stepIndex !== index)
    : [...completedSteps.value, index]
}

function toggleAllSteps() {
  completedSteps.value = allStepsDone.value
    ? []
    : Array.from({ length: totalSteps.value }, (_, index) => index)
}

watch(id, () => {
  checkedIngredients.value = []
  completedSteps.value = []
})

watch(recipe, (current: RecipeDetail | null) => {
  customServings.value = current?.servings ?? 1
  if (current) trackView(current.id)
}, { immediate: true })

onBeforeUnmount(() => {
  if (cookedTimer) clearTimeout(cookedTimer)
})

const categoryName = computed(() => recipe.value?.categoryName ?? '')

const categoryHeroThemes: Record<string, { start: string, middle: string, end: string, glow: string }> = {
  home: { start: '#2b160f', middle: '#7f3d22', end: '#c07a38', glow: '#f0b467' },
  meat: { start: '#2b120f', middle: '#762d22', end: '#a55a35', glow: '#df9560' },
  seafood: { start: '#0e242b', middle: '#225c69', end: '#4f8b91', glow: '#8ed4d2' },
  veg: { start: '#152416', middle: '#3e642d', end: '#7f9b44', glow: '#b8da77' },
  soup: { start: '#2a2013', middle: '#6f542a', end: '#ad8446', glow: '#e6c17e' },
  cold: { start: '#10251f', middle: '#2f5e50', end: '#5f9279', glow: '#9ed6bb' },
  staple: { start: '#2b1d11', middle: '#6d502c', end: '#aa7d43', glow: '#e0b875' },
  breakfast: { start: '#2f1d0c', middle: '#8a5821', end: '#cf963b', glow: '#f6cf75' },
  dessert: { start: '#311720', middle: '#813f50', end: '#ba7584', glow: '#efb2bd' },
}

const heroThemeVars = computed<Record<string, string>>(() => {
  const theme = categoryHeroThemes[recipe.value?.category ?? ''] ?? {
    start: '#1b2118',
    middle: '#465d35',
    end: '#7e9650',
    glow: '#bedf81',
  }

  return {
    '--hero-start': theme.start,
    '--hero-middle': theme.middle,
    '--hero-end': theme.end,
    '--hero-glow': theme.glow,
  }
})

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

const pairingRecipe = computed(() => recipe.value
  ? {
      id: recipe.value.id,
      name: recipe.value.name,
      category: recipe.value.category,
      categoryName: recipe.value.categoryName,
      difficulty: recipe.value.difficulty,
      time: recipe.value.time,
      taste: recipe.value.taste,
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
  padding-top: 24px;
  padding-bottom: 120px;
}

.back {
  display: inline-block;
  font-size: 14px;
}

.recipe-hero {
  --hero-start: #1b2118;
  --hero-middle: #465d35;
  --hero-end: #7e9650;
  --hero-glow: #bedf81;
  position: relative;
  display: flex;
  min-height: 440px;
  overflow: hidden;
  align-items: flex-end;
  padding: 38px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 30px;
  background:
    radial-gradient(640px 420px at 82% 16%, color-mix(in srgb, var(--hero-glow) 46%, transparent), transparent 70%),
    radial-gradient(560px 360px at 6% 88%, color-mix(in srgb, var(--hero-end) 28%, transparent), transparent 70%),
    linear-gradient(125deg, var(--hero-start) 0%, var(--hero-middle) 52%, var(--hero-end) 100%);
  background-size: 145% 145%;
  box-shadow: 0 30px 80px var(--shadow);
  isolation: isolate;
  animation: hero-gradient-flow 14s ease-in-out infinite alternate;
}

.recipe-hero::before {
  content: "";
  position: absolute;
  inset: 0;
  z-index: 1;
  opacity: 0.16;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.13) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.13) 1px, transparent 1px);
  background-size: 58px 58px;
  mask-image: linear-gradient(90deg, transparent 12%, #000 68%, #000 100%);
  pointer-events: none;
}

.recipe-hero::after {
  content: "";
  position: absolute;
  inset: 0;
  z-index: 1;
  opacity: 0.28;
  background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 .055 0'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>");
  pointer-events: none;
}

/* 有成品照片时：照片打底，再压一层品牌绿调，保证标题与元信息始终可读 */
.hero-cover {
  position: absolute;
  inset: 0;
  z-index: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.hero-cover-tint {
  position: absolute;
  inset: 0;
  z-index: 1;
  background:
    linear-gradient(125deg, rgba(20, 26, 17, 0.78) 0%, rgba(46, 62, 34, 0.46) 52%, rgba(96, 118, 60, 0.3) 100%),
    linear-gradient(0deg, rgba(6, 8, 5, 0.62) 0%, transparent 62%);
}

.recipe-hero.has-photo {
  background: #141a11;
}

.hero-cover.is-broken {
  display: none;
}

.hero-orb {
  position: absolute;
  z-index: 1;
  border-radius: 50%;
  filter: blur(2px);
  pointer-events: none;
}

.hero-orb-one {
  top: -22%;
  right: -7%;
  width: 440px;
  height: 440px;
  border: 1px solid rgba(255, 255, 255, 0.15);
  background: radial-gradient(circle at 35% 35%, color-mix(in srgb, var(--hero-glow) 32%, transparent), transparent 64%);
  animation: hero-orb-float 11s ease-in-out infinite alternate;
}

.hero-orb-two {
  right: 17%;
  bottom: -38%;
  width: 330px;
  height: 330px;
  border: 1px solid rgba(255, 255, 255, 0.09);
  background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.11), transparent 66%);
  animation: hero-orb-float 9s ease-in-out -3s infinite alternate-reverse;
}

.recipe-hero-shade {
  position: absolute;
  inset: 0;
  z-index: 1;
  background:
    linear-gradient(90deg, rgba(5, 6, 4, 0.5) 0%, rgba(5, 6, 4, 0.2) 52%, transparent 100%),
    linear-gradient(0deg, rgba(5, 6, 4, 0.58) 0%, transparent 70%);
}

.recipe-hero-content {
  position: relative;
  z-index: 2;
  width: min(100%, 820px);
}

.hero-back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 34px;
  color: rgba(255, 255, 255, 0.7);
  font-size: 13px;
  text-decoration: none;
  transition: color 0.2s ease, transform 0.2s ease;
}

.hero-back:hover {
  color: #fff;
  transform: translateX(-2px);
}

.hero-kicker-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px 14px;
}

.hero-category {
  padding: 6px 11px;
  border: 1px solid rgba(255, 255, 255, 0.24);
  border-radius: 999px;
  background: rgba(11, 12, 10, 0.36);
  color: var(--accent);
  font-size: 11px;
  letter-spacing: 0.08em;
  backdrop-filter: blur(10px);
}

.hero-archive {
  color: rgba(255, 255, 255, 0.45);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 11px;
  font-style: italic;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.hero-title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  margin: 16px 0 16px;
}

.hero-title-row :deep(.share-trigger) {
  border-color: rgba(255, 255, 255, 0.18);
  background: rgba(255, 255, 255, 0.06);
  color: rgba(255, 255, 255, 0.76);
}

.hero-title-row :deep(.share-trigger:hover) {
  border-color: rgba(255, 255, 255, 0.34);
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
}

.hero-title {
  max-width: 680px;
  margin: 0;
  color: #f7f4ec;
  font-size: clamp(42px, 6vw, 74px);
  font-weight: 700;
  line-height: 1.04;
  letter-spacing: -0.055em;
  text-shadow: 0 3px 30px rgba(0, 0, 0, 0.36);
}

.hero-lead {
  max-width: 660px;
  margin: 0;
  color: rgba(255, 255, 255, 0.72);
  font-size: 15px;
  line-height: 1.8;
}

.hero-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 24px;
}

.hero-meta span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 11px;
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 999px;
  background: rgba(11, 12, 10, 0.34);
  color: rgba(255, 255, 255, 0.78);
  font-size: 11px;
  backdrop-filter: blur(10px);
}

.hero-watermark {
  position: absolute;
  right: 2.5%;
  bottom: -0.12em;
  z-index: 1;
  color: rgba(255, 255, 255, 0.065);
  font-size: clamp(100px, 15vw, 220px);
  font-weight: 800;
  line-height: 1;
  letter-spacing: -0.06em;
  white-space: nowrap;
  pointer-events: none;
  user-select: none;
}

.recipe-hero :deep(.favorite-button) {
  border-color: rgba(255, 255, 255, 0.26);
  background: rgba(11, 12, 10, 0.38);
  color: rgba(255, 255, 255, 0.78);
  backdrop-filter: blur(12px);
}

.recipe-hero :deep(.favorite-button.is-favorite) {
  border-color: rgba(232, 201, 138, 0.5);
  background: rgba(232, 201, 138, 0.12);
  color: var(--gold);
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.42fr);
  gap: 24px;
  margin-top: 40px;
  align-items: start;
}

.panel {
  position: relative;
  padding: 28px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background: var(--surface-soft);
  transition: border-color 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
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

.panel.panel-complete {
  border-color: color-mix(in srgb, var(--accent) 52%, var(--line));
  box-shadow:
    0 0 0 1px color-mix(in srgb, var(--accent) 18%, transparent),
    0 18px 50px color-mix(in srgb, var(--accent) 11%, transparent);
}

.panel.panel-complete .panel-title {
  color: var(--accent);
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

.panel-title-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
}

.panel-serving-badge {
  display: inline-flex;
  align-items: center;
  height: 23px;
  padding: 0 8px;
  border: 1px solid color-mix(in srgb, var(--gold) 34%, var(--line));
  border-radius: 999px;
  background: var(--gold-soft);
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 10px;
  font-style: italic;
  font-weight: 400;
  letter-spacing: 0.03em;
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

.progress-block {
  --progress-color: #e9634d;
  --progress-start: #7e2420;
  --progress-end: #f47d5c;
  --progress-glow: rgba(244, 125, 92, 0.42);
  margin: 0 0 12px;
}

.progress-block.tone-mid {
  --progress-color: #4d91ff;
  --progress-start: #173f86;
  --progress-end: #68c8ff;
  --progress-glow: rgba(77, 145, 255, 0.42);
}

.progress-block.tone-done {
  --progress-color: #7edb63;
  --progress-start: #276b2c;
  --progress-end: #b7eb70;
  --progress-glow: rgba(126, 219, 99, 0.55);
}

html[data-theme="light"] .progress-block.tone-low {
  --progress-color: #b33b27;
  --progress-start: #7f2117;
  --progress-end: #e85d43;
  --progress-glow: rgba(232, 93, 67, 0.3);
}

html[data-theme="light"] .progress-block.tone-mid {
  --progress-color: #2364c5;
  --progress-start: #16498f;
  --progress-end: #4f9df3;
  --progress-glow: rgba(79, 157, 243, 0.3);
}

html[data-theme="light"] .progress-block.tone-done {
  --progress-color: #2f7c2a;
  --progress-start: #1d5c21;
  --progress-end: #72b948;
  --progress-glow: rgba(114, 185, 72, 0.34);
}

.prep-summary,
.method-summary {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 7px 12px;
  margin: 0 0 8px;
  color: var(--muted);
  font-size: 12px;
}

.summary-copy {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: baseline;
}

.prep-summary strong,
.method-summary strong {
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 16px;
  font-style: italic;
  font-weight: 400;
}

.prep-scale-copy {
  margin-left: 8px;
  color: var(--faint);
  font-size: 10px;
}

.prep-scale-copy.adjusted {
  color: var(--gold);
}

.progress-status {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 4px;
  padding: 3px 7px;
  border: 1px solid color-mix(in srgb, var(--progress-color) 38%, var(--line));
  border-radius: 999px;
  background: color-mix(in srgb, var(--progress-color) 10%, transparent);
  color: var(--progress-color);
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.02em;
  white-space: nowrap;
}

.prep-progress,
.method-progress {
  position: relative;
  height: 8px;
  overflow: hidden;
  border: 1px solid color-mix(in srgb, var(--line-strong) 45%, var(--line));
  border-radius: 999px;
  background: color-mix(in srgb, var(--text) 7%, transparent);
  box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.18);
}

.prep-progress {
  margin-bottom: 24px;
}

.method-progress {
  margin-bottom: 22px;
}

.prep-progress span,
.method-progress span {
  position: relative;
  display: block;
  width: 0;
  height: 100%;
  overflow: hidden;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--progress-start), var(--progress-end));
  box-shadow: 0 0 14px var(--progress-glow);
  transition: width 0.45s cubic-bezier(0.2, 0.7, 0.2, 1);
}

.prep-progress span::after,
.method-progress span::after {
  content: "";
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(
      45deg,
      rgba(255, 255, 255, 0.24) 25%,
      transparent 0,
      transparent 50%,
      rgba(255, 255, 255, 0.24) 0,
      rgba(255, 255, 255, 0.24) 75%,
      transparent 0,
      transparent
    );
  background-size: 0.857rem 0.857rem;
  animation: progress-bar-stripes-ltr 1s linear infinite;
}

.tone-done .prep-progress span,
.tone-done .method-progress span {
  animation: progress-complete-pulse 1.7s ease-in-out infinite;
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
  box-shadow: inset 3px 0 0 color-mix(in srgb, var(--accent) 72%, transparent);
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
  transition: color 0.25s ease;
}

.ingredient-amount.adjusted {
  color: var(--gold);
  font-weight: 600;
}

.amount-swap-enter-active,
.amount-swap-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.amount-swap-enter-from {
  opacity: 0;
  transform: translateY(4px);
}

.amount-swap-leave-to {
  opacity: 0;
  transform: translateY(-4px);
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

.steps {
  display: grid;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.step-row {
  animation: step-row-in 0.45s cubic-bezier(0.2, 0.7, 0.2, 1) both;
  animation-delay: var(--step-delay, 0ms);
}

.step-toggle {
  display: grid;
  grid-template-columns: 40px minmax(0, 1fr) 24px;
  gap: 12px;
  align-items: start;
  width: 100%;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 15px;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition:
    border-color 0.22s ease,
    background 0.22s ease,
    transform 0.22s ease;
}

.step-toggle:hover {
  border-color: color-mix(in srgb, var(--accent) 45%, var(--line));
  transform: translateX(2px);
}

.step-toggle:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: -2px;
}

.step-row.complete .step-toggle {
  border-color: color-mix(in srgb, var(--accent) 34%, var(--line));
  background: color-mix(in srgb, var(--accent) 7%, var(--surface));
  box-shadow: inset 3px 0 0 color-mix(in srgb, var(--accent) 72%, transparent);
}

.step-no {
  display: grid;
  width: 38px;
  height: 38px;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--surface-soft);
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 16px;
  font-style: italic;
  transition: background 0.22s ease, color 0.22s ease, border-color 0.22s ease;
}

.step-row.complete .step-no {
  border-color: var(--accent);
  background: var(--accent);
  color: var(--on-accent);
}

.step-copy {
  display: grid;
  min-width: 0;
}

.step-copy small {
  color: var(--faint);
  font-size: 10px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.step-copy p {
  margin: 4px 0 0;
  color: var(--text-soft);
  font-size: 14px;
  line-height: 1.75;
  transition: color 0.22s ease;
}

.step-row.complete .step-copy p {
  color: var(--muted);
}

.step-check {
  display: grid;
  width: 23px;
  height: 23px;
  margin-top: 6px;
  place-items: center;
  border: 1px solid var(--line-strong);
  border-radius: 50%;
  color: var(--on-accent);
  transition: background 0.22s ease, border-color 0.22s ease, transform 0.22s ease;
}

.step-row.complete .step-check {
  border-color: var(--accent);
  background: var(--accent);
  transform: scale(1.05);
}

.finish-note {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-top: 18px;
  padding: 15px 16px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface-soft);
  color: var(--muted);
  transition: border-color 0.25s ease, background 0.25s ease, color 0.25s ease;
}

.finish-note > :deep(.iconify) {
  flex: none;
  margin-top: 1px;
  color: var(--gold);
}

.finish-note strong {
  display: block;
  color: var(--text);
  font-size: 13px;
}

.finish-note p {
  margin: 4px 0 0;
  font-size: 12px;
  line-height: 1.6;
}

.finish-note.done {
  border-color: color-mix(in srgb, var(--accent) 38%, var(--line));
  background:
    radial-gradient(220px 100px at 0% 0%, color-mix(in srgb, var(--accent) 16%, transparent), transparent 72%),
    color-mix(in srgb, var(--accent) 8%, var(--surface-soft));
  box-shadow: 0 12px 32px color-mix(in srgb, var(--accent) 11%, transparent);
}

.finish-note.done > :deep(.iconify) {
  color: var(--accent);
}

.finish-note.done strong {
  color: var(--accent);
}

.cooking-mode-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: 14px;
}

.cooking-mode-row > span {
  color: var(--faint);
  font-size: 10px;
}

.cooked-notice {
  color: var(--accent) !important;
}

.tips-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 18px;
  margin: 36px 0 14px;
  padding-top: 24px;
  border-top: 1px solid var(--line);
}

.tip-count {
  padding: 5px 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  color: var(--muted);
  font-size: 11px;
  white-space: nowrap;
}

.tip-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 9px;
}

.tip-card {
  position: relative;
  display: grid;
  grid-template-columns: 30px minmax(0, 1fr);
  gap: 10px;
  align-items: start;
  padding: 13px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--surface);
  transition: border-color 0.22s ease, transform 0.22s ease, background 0.22s ease;
  animation: tip-card-in 0.45s cubic-bezier(0.2, 0.7, 0.2, 1) both;
  animation-delay: var(--tip-delay, 0ms);
}

.tip-card:hover {
  border-color: color-mix(in srgb, var(--gold) 45%, var(--line));
  background: var(--surface-hover);
  transform: translateY(-2px);
}

.tip-icon {
  display: grid;
  width: 30px;
  height: 30px;
  place-items: center;
  border-radius: 9px;
  background: var(--gold-soft);
  color: var(--gold);
}

.tip-card p {
  margin: 0;
  color: var(--text-soft);
  font-size: 12px;
  line-height: 1.7;
}

.tip-card small {
  position: absolute;
  right: 10px;
  bottom: 7px;
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 10px;
  font-style: italic;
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

@keyframes hero-gradient-flow {
  from {
    background-position: 0% 50%;
  }
  to {
    background-position: 100% 50%;
  }
}

@keyframes hero-orb-float {
  from {
    transform: translate3d(0, 0, 0) scale(1);
  }
  to {
    transform: translate3d(-22px, 16px, 0) scale(1.04);
  }
}

@keyframes step-row-in {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes progress-bar-stripes-ltr {
  from {
    background-position: 0.857rem 0;
  }
  to {
    background-position: 0 0;
  }
}

@keyframes progress-complete-pulse {
  0%,
  100% {
    filter: brightness(1);
  }
  50% {
    filter: brightness(1.16);
  }
}

@keyframes tip-card-in {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@media (max-width: 900px) {
  .recipe-hero {
    min-height: 380px;
    padding: 28px;
  }

  .hero-watermark {
    font-size: 120px;
  }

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
  .recipe-hero {
    min-height: 350px;
    padding: 22px;
    border-radius: 22px;
  }

  .hero-back {
    margin-bottom: 24px;
  }

  .hero-title {
    font-size: 38px;
  }

  .hero-title-row {
    flex-direction: column;
    gap: 14px;
  }

  .hero-lead {
    font-size: 13px;
  }

  .hero-watermark {
    font-size: 82px;
  }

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
  .recipe-hero,
  .hero-orb,
  .ingredient-row,
  .prep-progress span,
  .method-progress span,
  .prep-progress span::after,
  .method-progress span::after,
  .ingredient-check,
  .ingredient-copy strong,
  .step-row,
  .step-toggle,
  .step-no,
  .step-check,
  .step-copy p,
  .finish-note,
  .tip-card,
  .ingredient-amount,
  .amount-swap-enter-active,
  .amount-swap-leave-active {
    animation: none;
    transition: none;
  }
}
</style>
