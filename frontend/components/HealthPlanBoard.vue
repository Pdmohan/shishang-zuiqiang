<template>
  <section class="health-plan-board reveal">
    <div class="board-head">
      <div>
        <p class="panel-kicker">Balanced week</p>
        <h2>你的健康饭单</h2>
        <p>先看最近吃了什么，再按身体档案和饮食目标补齐缺失的结构。</p>
      </div>
      <button type="button" class="shuffle-button" @click="seed += 1">
        <UIcon name="i-ri-shuffle-line" size="15" />
        换一套
      </button>
    </div>

    <div class="overview-grid">
      <article class="overview-card">
        <span>BMI</span>
        <strong>{{ bmi ? bmi.toFixed(1) : '—' }}</strong>
        <small>{{ bmiText(bmi) }}</small>
      </article>
      <article class="overview-card">
        <span>参考能量</span>
        <strong>{{ dailyEnergy ?? '—' }}<em v-if="dailyEnergy"> kcal</em></strong>
        <small>{{ dailyEnergy ? `${goalLabel} · 按活动量估算` : '补充身高、体重和年龄后生成' }}</small>
      </article>
      <article class="overview-card" :class="balanceTone">
        <span>最近结构</span>
        <strong>{{ balanceTitle }}</strong>
        <small>{{ balanceSubtitle }}</small>
      </article>
    </div>

    <div class="recent-panel">
      <div class="recent-head">
        <div>
          <p class="panel-kicker">Recent cooking</p>
          <h3>最近 {{ recentRecords.length }} 次开火复盘</h3>
        </div>
        <span>{{ dietSummary }}</span>
      </div>

      <div class="recent-body">
        <div class="recent-tags">
          <div v-for="item in recentTags" :key="item.label" class="recent-tag">
            <span>{{ item.label }}</span>
            <strong>{{ item.count }}</strong>
            <i><b :style="{ width: `${item.width}%` }" /></i>
          </div>
        </div>
        <p class="balance-advice">{{ balanceAdvice }}</p>
      </div>
    </div>

    <div class="plan-grid">
      <article v-for="(day, index) in weeklyPlan" :key="day.label" class="plan-day">
        <header>
          <div>
            <span>{{ day.label }}</span>
            <small>{{ day.date }}</small>
          </div>
          <em :class="{ light: day.light }">{{ day.light ? '清爽日' : '均衡日' }}</em>
        </header>

        <div v-for="meal in day.meals" :key="meal.id" class="plan-meal">
          <span class="meal-label">
            <UIcon :name="meal.icon" size="12" />
            {{ meal.label }}
          </span>
          <div class="meal-dishes">
            <NuxtLink v-for="dish in meal.dishes" :key="dish.id" :to="`/recipes/${dish.id}`">
              <span>
                <strong>{{ dish.name }}</strong>
                <small>{{ dish.categoryName }} · {{ dish.time }} 分钟</small>
              </span>
              <UIcon name="i-ri-arrow-right-up-line" size="12" />
            </NuxtLink>
          </div>
        </div>

        <footer>
          <span>约 {{ day.totalTime }} 分钟</span>
          <span>{{ day.dishCount }} 道</span>
        </footer>
      </article>
    </div>

    <p class="health-disclaimer">
      <UIcon name="i-ri-information-line" size="13" />
      本页按一般饮食结构原则生成建议，不构成医疗或营养诊断；有特殊疾病、过敏或医嘱时请优先遵循专业建议。
    </p>
  </section>
</template>

<script setup lang="ts">
import type { HealthProfile } from '~/composables/useAuth'
import type { CookingRecord } from '~/composables/useCookingHistory'
import { bmiFor, bmiText, dailyEnergyFor, healthDietLabel, healthGoalOptions } from '~/utils/health'

interface HealthRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
}

interface PlannedDish extends HealthRecipe {
  score: number
}

interface PlannedMeal {
  id: string
  label: string
  icon: string
  dishes: PlannedDish[]
}

interface PlannedDay {
  label: string
  date: string
  meals: PlannedMeal[]
  totalTime: number
  dishCount: number
  light: boolean
}

const props = defineProps<{
  recipes: HealthRecipe[]
}>()

const { user } = useAuth()
const { records } = useCookingHistory()
const seed = ref(0)

const defaultHealth: HealthProfile = {
  height: null,
  weight: null,
  age: null,
  sex: 'other',
  activity: 'light',
  goal: 'balanced',
  diet: [],
}

const health = computed<HealthProfile>(() => user.value?.health ?? defaultHealth)
const bmi = computed(() => bmiFor(health.value))
const dailyEnergy = computed(() => dailyEnergyFor(health.value))

const dayLabels = ['周一', '周二', '周三', '周四', '周五', '周六', '周日']

const recentRecords = computed(() => records.value.slice(0, 12))

const categoryCounts = computed(() => {
  const counts = {
    protein: 0,
    veg: 0,
    soup: 0,
    staple: 0,
    sweet: 0,
  }

  recentRecords.value.forEach((record: CookingRecord) => {
    if (['meat', 'seafood'].includes(record.category)) counts.protein++
    else if (['veg', 'cold'].includes(record.category)) counts.veg++
    else if (record.category === 'soup') counts.soup++
    else if (['staple', 'breakfast'].includes(record.category)) counts.staple++
    else if (record.category === 'dessert') counts.sweet++
  })

  return counts
})

const recentTags = computed(() => {
  const total = Math.max(1, recentRecords.value.length)
  const counts = categoryCounts.value

  return [
    { label: '肉类水产', count: counts.protein, width: Math.round((counts.protein / total) * 100) },
    { label: '蔬菜小菜', count: counts.veg, width: Math.round((counts.veg / total) * 100) },
    { label: '汤羹', count: counts.soup, width: Math.round((counts.soup / total) * 100) },
    { label: '主食早餐', count: counts.staple, width: Math.round((counts.staple / total) * 100) },
    { label: '甜品', count: counts.sweet, width: Math.round((counts.sweet / total) * 100) },
  ]
})

const proteinHeavy = computed(() =>
  recentRecords.value.length >= 3
  && categoryCounts.value.protein / Math.max(1, recentRecords.value.length) >= 0.4,
)

const vegLow = computed(() =>
  recentRecords.value.length >= 3 && categoryCounts.value.veg < 2,
)

const sweetHigh = computed(() => categoryCounts.value.sweet >= 2)

const balanceTitle = computed(() => {
  if (!recentRecords.value.length) return '等待记录'
  if (proteinHeavy.value) return '肉类偏多'
  if (vegLow.value) return '蔬菜偏少'
  if (sweetHigh.value) return '甜食偏多'
  return '结构均衡'
})

const balanceTone = computed(() => {
  if (!recentRecords.value.length || proteinHeavy.value || vegLow.value || sweetHigh.value) return 'attention'
  return 'balanced'
})

const balanceSubtitle = computed(() => {
  if (!recentRecords.value.length) return '完成做饭模式后会自动分析'
  if (proteinHeavy.value) return '接下来优先给蔬菜和汤羹留位置'
  if (vegLow.value) return '建议每顿至少补一份蔬菜'
  if (sweetHigh.value) return '用清甜水果替代一部分甜点'
  return '继续保持蔬菜、蛋白质和主食的平衡'
})

const balanceAdvice = computed(() => {
  if (!recentRecords.value.length) {
    return '还没有做饭记录。先记录几次，健康饭单会根据你的真实饮食自动调整。'
  }

  if (proteinHeavy.value) {
    return `最近 ${recentRecords.value.length} 次做饭里肉类水产偏多，这周饭单会增加蔬菜、菌菇、汤羹和清爽小菜，同时保留适量蛋白质，不建议完全不吃肉。`
  }

  if (vegLow.value) {
    return '最近蔬菜类偏少。饭单会把深色蔬菜、瓜茄类和汤羹穿插进午晚餐，让每顿至少有一份蔬菜。'
  }

  if (sweetHigh.value) {
    return '最近甜食出现较多。饭单会减少甜品频率，改用水果、酸奶或清淡汤羹收尾。'
  }

  return '最近饮食结构比较均衡，本周会重点保持蛋白质、蔬菜、主食和汤羹的轮换。'
})

const dietSummary = computed(() => {
  if (!health.value.diet.length) return '未设置额外忌口'
  return health.value.diet.map(healthDietLabel).join(' · ')
})

const goalLabel = computed(() =>
  healthGoalOptions.find(option => option.value === health.value.goal)?.label ?? '保持均衡',
)

function hash(value: string): number {
  let result = 0
  for (let index = 0; index < value.length; index += 1) {
    result = (result * 31 + value.charCodeAt(index)) >>> 0
  }
  return result
}

function dietPenalty(recipe: HealthRecipe): number {
  let penalty = 0
  const text = `${recipe.name} ${recipe.taste} ${recipe.summary}`
  const isLightCategory = ['veg', 'soup', 'cold', 'breakfast'].includes(recipe.category)

  if (health.value.diet.includes('low-oil')) {
    if (/炸|煎|红烧|干煸|回锅|爆炒/.test(text)) penalty -= 7
    if (isLightCategory) penalty += 2
  }

  if (health.value.diet.includes('low-sugar')) {
    if (recipe.category === 'dessert' || /甜|糖|焦糖|蜜/.test(text)) penalty -= 7
  }

  if (health.value.diet.includes('low-salt')) {
    if (/咸|酱|卤|腌|腊|豆瓣|椒盐/.test(text)) penalty -= 4
    if (recipe.category === 'soup' || recipe.category === 'veg') penalty += 1
  }

  if (health.value.diet.includes('no-spicy') && /辣|麻/.test(text)) {
    penalty -= 8
  }

  return penalty
}

function scoreRecipe(recipe: HealthRecipe, variant = 0): number {
  let score = ((hash(recipe.id) + seed.value * 17 + variant * 31) % 20) / 10
  const taste = user.value?.preferences.taste

  if (taste && recipe.taste.includes(taste)) score += 2

  if (health.value.goal === 'lose') {
    if (['veg', 'soup', 'cold'].includes(recipe.category)) score += 5
    if (recipe.category === 'dessert') score -= 6
    if (['meat', 'seafood'].includes(recipe.category)) score -= 2
    if (recipe.category === 'staple') score -= 1
  } else if (health.value.goal === 'gain') {
    if (['meat', 'seafood', 'staple'].includes(recipe.category)) score += 4
    if (['veg', 'soup'].includes(recipe.category)) score += 1
  }

  if (proteinHeavy.value && ['veg', 'cold', 'soup'].includes(recipe.category)) score += 8
  if (proteinHeavy.value && ['meat', 'seafood'].includes(recipe.category)) score -= 4
  if (vegLow.value && recipe.category === 'veg') score += 5
  if (sweetHigh.value && recipe.category === 'dessert') score -= 5
  if (sweetHigh.value && ['soup', 'veg'].includes(recipe.category)) score += 2

  return score + dietPenalty(recipe)
}

function candidatesFor(categories: string[], used: Set<string>, variant: number): HealthRecipe[] {
  return props.recipes
    .filter((recipe: HealthRecipe) => {
      if (used.has(recipe.id)) return false
      if (health.value.diet.includes('no-seafood') && recipe.category === 'seafood') return false
      return categories.includes(recipe.category)
    })
    .map((recipe: HealthRecipe) => ({ recipe, score: scoreRecipe(recipe, variant) }))
    .sort((a, b) => b.score - a.score)
    .map(item => item.recipe)
}

function pick(categories: string[], used: Set<string>, variant: number): PlannedDish | null {
  const candidates = candidatesFor(categories, used, variant)
  if (!candidates.length) return null

  const pool = candidates.slice(0, 4)
  const recipe = pool[(seed.value + variant) % pool.length]
  if (!recipe) return null

  used.add(recipe.id)
  return { ...recipe, score: scoreRecipe(recipe, variant) }
}

function meal(
  id: string,
  label: string,
  icon: string,
  categories: string[][],
  used: Set<string>,
  variant: number,
): PlannedMeal {
  const dishes = categories
    .map((group, index) => pick(group, used, variant + index))
    .filter((dish): dish is PlannedDish => Boolean(dish))

  return { id, label, icon, dishes }
}

function dateFor(index: number): string {
  const now = new Date()
  const day = now.getDay()
  const mondayOffset = day === 0 ? -6 : 1 - day
  const date = new Date(now)
  date.setDate(now.getDate() + mondayOffset + index)
  return new Intl.DateTimeFormat('zh-CN', { month: 'numeric', day: 'numeric' }).format(date)
}

const weeklyPlan = computed<PlannedDay[]>(() => {
  if (!props.recipes.length) return []

  const used = new Set<string>()

  return dayLabels.map((label, index) => {
    const variant = index + seed.value * 2
    const lunchMain = proteinHeavy.value
      ? ['home', 'veg', 'staple', 'meat']
      : ['home', 'meat', 'seafood', 'staple']
    const dinnerMain = proteinHeavy.value
      ? ['soup', 'veg', 'cold']
      : ['soup', 'home', 'veg']

    const meals = [
      meal('breakfast', '早餐', 'i-ri-sun-line', [['breakfast', 'staple']], used, variant),
      meal('lunch', '午餐', 'i-ri-restaurant-2-line', [lunchMain, ['veg', 'cold', 'soup']], used, variant + 3),
      meal('dinner', '晚餐', 'i-ri-moon-clear-line', [dinnerMain, ['staple', 'soup', 'cold']], used, variant + 6),
    ]
    const dishes = meals.flatMap(item => item.dishes)

    return {
      label,
      date: dateFor(index),
      meals,
      totalTime: dishes.reduce((sum, dish) => sum + dish.time, 0),
      dishCount: dishes.length,
      light: health.value.goal === 'lose' || proteinHeavy.value || index % 3 === 2,
    }
  })
})
</script>

<style scoped>
.health-plan-board {
  margin-top: 22px;
}

.board-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 14px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.board-head h2 {
  margin: 0;
  font-size: 28px;
  letter-spacing: -0.035em;
}

.board-head p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.shuffle-button {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 5px;
  height: 33px;
  padding: 0 12px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.shuffle-button:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.overview-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}

.overview-card {
  display: flex;
  flex-direction: column;
  min-height: 115px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface-soft);
}

.overview-card > span {
  color: var(--faint);
  font-size: 12px;
}

.overview-card strong {
  margin-top: 12px;
  color: var(--text);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 31px;
  font-style: italic;
  font-weight: 400;
}

.overview-card strong em {
  color: var(--faint);
  font-family: inherit;
  font-size: 12px;
  font-style: normal;
}

.overview-card small {
  margin-top: auto;
  padding-top: 10px;
  color: var(--faint);
  font-size: 12px;
}

.overview-card.attention {
  border-color: color-mix(in srgb, var(--gold) 32%, var(--line));
  background: var(--gold-soft);
}

.overview-card.balanced {
  border-color: color-mix(in srgb, var(--accent) 28%, var(--line));
  background: color-mix(in srgb, var(--accent) 5%, var(--surface-soft));
}

.recent-panel {
  margin-top: 10px;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background: var(--surface-soft);
}

.recent-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 13px;
}

.recent-head h3 {
  margin: 0;
  font-size: 19px;
}

.recent-head > span {
  color: var(--faint);
  font-size: 12px;
}

.recent-body {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(260px, 0.9fr);
  gap: 20px;
  align-items: center;
}

.recent-tags {
  display: grid;
  gap: 7px;
}

.recent-tag {
  display: grid;
  grid-template-columns: 60px 22px minmax(0, 1fr);
  gap: 7px;
  align-items: center;
}

.recent-tag span {
  color: var(--muted);
  font-size: 12px;
}

.recent-tag strong {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  font-weight: 400;
}

.recent-tag i {
  height: 4px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--line);
}

.recent-tag b {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--gold), var(--accent));
  transition: width 0.5s ease;
}

.balance-advice {
  margin: 0;
  padding: 14px;
  border-left: 2px solid var(--gold);
  background: var(--gold-soft);
  color: var(--muted);
  font-size: 12px;
  line-height: 1.75;
}

.plan-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
  margin-top: 14px;
}

.plan-day {
  display: flex;
  flex-direction: column;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface-soft);
}

.plan-day header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 9px;
  border-bottom: 1px solid var(--line);
}

.plan-day header span {
  font-size: 14px;
  font-weight: 600;
}

.plan-day header small {
  margin-left: 5px;
  color: var(--faint);
  font-size: 12px;
}

.plan-day header em {
  padding: 3px 6px;
  border-radius: 999px;
  background: var(--gold-soft);
  color: var(--gold);
  font-size: 12px;
  font-style: normal;
}

.plan-day header em.light {
  background: color-mix(in srgb, var(--accent) 8%, transparent);
  color: var(--accent);
}

.plan-meal {
  display: grid;
  grid-template-columns: 55px minmax(0, 1fr);
  gap: 8px;
  padding: 9px 0;
  border-bottom: 1px solid var(--line);
}

.meal-label {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--faint);
  font-size: 12px;
}

.meal-dishes {
  display: grid;
  gap: 4px;
}

.meal-dishes a {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 5px 7px;
  border-radius: 8px;
  background: var(--surface);
  color: var(--text);
  text-decoration: none;
}

.meal-dishes a:hover {
  background: var(--surface-hover);
}

.meal-dishes strong {
  display: block;
  font-size: 12px;
}

.meal-dishes small {
  display: block;
  margin-top: 2px;
  color: var(--faint);
  font-size: 12px;
}

.meal-dishes :deep(.iconify) {
  color: var(--faint);
}

.plan-day footer {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-top: auto;
  padding-top: 9px;
  color: var(--faint);
  font-size: 12px;
}

.health-disclaimer {
  display: flex;
  align-items: flex-start;
  gap: 6px;
  margin: 14px 0 0;
  color: var(--faint);
  font-size: 12px;
  line-height: 1.6;
}

.health-disclaimer :deep(.iconify) {
  flex: none;
  margin-top: 1px;
}

@media (max-width: 900px) {
  .recent-body {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 680px) {
  .overview-grid {
    grid-template-columns: 1fr;
  }

  .plan-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .board-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 10px;
  }

  .recent-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 6px;
  }

  .plan-meal {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .recent-tag b {
    transition: none;
  }
}
</style>
