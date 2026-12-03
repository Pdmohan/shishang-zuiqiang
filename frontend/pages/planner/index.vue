<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell planner-main">
      <PageHero
        eyebrow="Meal planner"
        title="一周饭单"
        lead="把午饭和晚饭排进七天，人数可以单独调整。食材会自动汇总成一张购物清单，存在当前浏览器里。"
        icon="i-ri-calendar-2-line"
        :stats="[
          { value: filledCount, label: '顿已安排' },
          { value: meals.length ? totalPlanTime : '—', label: '分钟总计' },
          { value: shoppingItems.length, label: '样待购买' },
        ]"
      >
        <template #actions>
          <MenuShareButton
            title="我的本周饭单"
            :subtitle="`${filledCount} 顿饭 · ${shoppingItems.length} 样食材`"
            :items="shareItems"
            footer="按人数换算后的购物清单会一起附上"
            label="分享饭单"
          />
          <button v-if="filledCount" type="button" class="hero-action" @click="clearPlan">
            清空饭单
          </button>
        </template>
      </PageHero>

      <div class="planner-layout">
        <section class="week-planner reveal">
          <div class="planner-head">
            <div>
              <p class="panel-kicker">Seven days</p>
              <h2>从周一到周日</h2>
            </div>
            <span>{{ filledCount }} / 14 顿</span>
          </div>

          <div class="week-grid">
            <article
              v-for="(day, dayIndex) in dayOptions"
              :key="day.id"
              class="day-card"
              :class="{ active: day.id === activeDay, today: day.id === todayId }"
            >
              <header>
                <span>{{ day.short }}</span>
                <strong>{{ day.label }}</strong>
                <em>{{ weekDate(dayIndex) }}</em>
              </header>

              <div v-for="slot in slotOptions" :key="slot.id" class="slot-wrap">
                <button
                  type="button"
                  class="meal-slot"
                  :class="{
                    filled: Boolean(getMeal(day.id, slot.id)),
                    active: day.id === activeDay && slot.id === activeSlot,
                  }"
                  @click="selectSlot(day.id, slot.id)"
                >
                  <span class="slot-label">
                    <UIcon :name="slot.icon" size="13" />
                    {{ slot.label }}
                  </span>
                  <template v-if="getMeal(day.id, slot.id)">
                    <strong>{{ getMeal(day.id, slot.id)?.recipe.name }}</strong>
                    <small>{{ getMeal(day.id, slot.id)?.servings }} 人份 · {{ getMeal(day.id, slot.id)?.recipe.time }} 分钟</small>
                  </template>
                  <span v-else class="slot-empty">+ 选一道菜</span>
                </button>

                <button
                  v-if="getMeal(day.id, slot.id)"
                  type="button"
                  class="slot-remove"
                  :aria-label="`移除${day.label}${slot.label}`"
                  @click="removeMeal(day.id, slot.id)"
                >
                  <UIcon name="i-ri-close-line" size="11" />
                </button>
              </div>
            </article>
          </div>
        </section>

        <aside id="recipe-picker" class="recipe-picker reveal">
          <div class="picker-head">
            <div>
              <p class="panel-kicker">Add a recipe</p>
              <h2>{{ activeDayLabel }} · {{ activeSlotLabel }}</h2>
            </div>
            <span>{{ pickerRecipes.length }} 道可选</span>
          </div>

          <label class="picker-search">
            <UIcon name="i-ri-search-line" size="15" />
            <input v-model.trim="pickerKeyword" type="search" placeholder="搜索菜名或口味">
          </label>

          <div class="picker-categories">
            <button type="button" :class="{ active: pickerCategory === '' }" @click="pickerCategory = ''">全部</button>
            <button
              v-for="item in categories"
              :key="item.id"
              type="button"
              :class="{ active: pickerCategory === item.id }"
              @click="pickerCategory = item.id"
            >
              {{ item.name }}
            </button>
          </div>

          <div class="picker-list">
            <button
              v-for="recipe in pickerRecipes"
              :key="recipe.id"
              type="button"
              class="picker-item"
              @click="addRecipe(recipe)"
            >
              <span class="picker-dot" :style="{ background: recipeTone(recipe.category).end }" />
              <div>
                <strong>{{ recipe.name }}</strong>
                <small>{{ recipe.categoryName }} · {{ recipe.time }} 分钟 · {{ recipe.taste }}</small>
              </div>
              <UIcon name="i-ri-add-line" size="14" />
            </button>
          </div>
        </aside>
      </div>

      <section class="shopping-section reveal">
        <div class="shopping-head">
          <div>
            <p class="panel-kicker">Shopping list</p>
            <h2>这一周要买什么</h2>
            <p>已按每顿饭的人数换算，调味料里的“适量 / 少许”保留原样。</p>
          </div>
          <button type="button" :disabled="!shoppingItems.length" @click="copyShoppingList">
            <UIcon :name="copied ? 'i-ri-check-line' : 'i-ri-file-copy-line'" size="14" />
            {{ copied ? '已复制' : '复制清单' }}
          </button>
        </div>

        <div v-if="detailsLoading" class="shopping-empty">正在汇总食材…</div>
        <div v-else-if="!meals.length" class="shopping-empty">
          先排一顿饭，购物清单会自动出现。
        </div>
        <div v-else-if="!shoppingItems.length" class="shopping-empty">
          暂时没有可汇总的食材。
        </div>

        <div v-else class="shopping-grid">
          <button
            v-for="item in shoppingItems"
            :key="item.id"
            type="button"
            class="shopping-item"
            :class="{ checked: isShoppingChecked(item.id) }"
            :aria-pressed="isShoppingChecked(item.id)"
            @click="toggleShoppingItem(item.id)"
          >
            <span class="shopping-check">
              <UIcon v-if="isShoppingChecked(item.id)" name="i-ri-check-line" size="12" />
            </span>
            <div>
              <strong>{{ item.name }}</strong>
              <small>{{ item.parts.join(' · ') }}</small>
            </div>
            <em>{{ item.display }}</em>
          </button>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
import { parseIngredientAmount, scaleIngredientAmount } from '~/utils/ingredientAmount'
import { recipeTone } from '~/utils/recipeTheme'
import type { PlanDay, PlanSlot, PlannedRecipe } from '~/composables/useMealPlan'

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
  categories: Array<{ id: string, name: string }>
  data: RecipeSummary[]
}

interface RecipeIngredient {
  id: string
  name: string
  category: string | null
  amount: string
  role: string
}

interface RecipeDetail extends RecipeSummary {
  categoryName: string
  ingredients: RecipeIngredient[]
}

interface BatchResponse {
  status: string
  data: RecipeDetail[]
}

interface ShoppingEntry {
  id: string
  name: string
  quantity: number
  unit: string
  suffix: string
  staticTexts: Set<string>
  parts: Set<string>
}

interface ShoppingDisplayItem {
  id: string
  name: string
  display: string
  parts: string[]
}

const config = useRuntimeConfig()
const {
  meals,
  plannedRecipes,
  filledCount,
  getMeal,
  setMeal,
  removeMeal,
  clearPlan,
} = useMealPlan()

const activeDay = ref<PlanDay>('mon')
const activeSlot = ref<PlanSlot>('lunch')
const pickerKeyword = ref('')
const pickerCategory = ref('')
const details = ref<Record<string, RecipeDetail>>({})
const detailsLoading = ref(false)
const shoppingChecked = ref<string[]>([])
const copied = ref(false)
let copyTimer: ReturnType<typeof setTimeout> | undefined

const dayOptions = [
  { id: 'mon' as PlanDay, short: 'MON', label: '周一' },
  { id: 'tue' as PlanDay, short: 'TUE', label: '周二' },
  { id: 'wed' as PlanDay, short: 'WED', label: '周三' },
  { id: 'thu' as PlanDay, short: 'THU', label: '周四' },
  { id: 'fri' as PlanDay, short: 'FRI', label: '周五' },
  { id: 'sat' as PlanDay, short: 'SAT', label: '周六' },
  { id: 'sun' as PlanDay, short: 'SUN', label: '周日' },
]

const slotOptions = [
  { id: 'lunch' as PlanSlot, label: '午饭', icon: 'i-ri-sun-line' },
  { id: 'dinner' as PlanSlot, label: '晚饭', icon: 'i-ri-moon-clear-line' },
]

const todayId = computed<PlanDay>(() => {
  const today = new Date().getDay()
  return dayOptions[today === 0 ? 6 : today - 1]?.id ?? 'mon'
})

const { data: recipeData } = await useAsyncData(
  'planner-recipes',
  () => $fetch<RecipeList>(`${config.public.apiBase}/api/recipes.php`),
)

const categories = computed(() => recipeData.value?.categories ?? [])

const pickerRecipes = computed<PlannedRecipe[]>(() => {
  const word = pickerKeyword.value.toLowerCase()

  return (recipeData.value?.data ?? [])
    .filter((recipe: RecipeSummary) =>
      (pickerCategory.value === '' || recipe.category === pickerCategory.value)
      && (word === '' || [recipe.name, recipe.taste, recipe.summary].join(' ').toLowerCase().includes(word)),
    )
    .map((recipe: RecipeSummary) => ({
      ...recipe,
      categoryName: categories.value.find((item: { id: string, name: string }) => item.id === recipe.category)?.name ?? recipe.category,
    }))
})

const activeDayLabel = computed(() =>
  dayOptions.find(day => day.id === activeDay.value)?.label ?? '周一',
)

const activeSlotLabel = computed(() =>
  slotOptions.find(slot => slot.id === activeSlot.value)?.label ?? '午饭',
)

const totalPlanTime = computed(() =>
  meals.value.reduce((sum, meal) => sum + meal.recipe.time, 0),
)

function weekDate(index: number): string {
  const now = new Date()
  const day = now.getDay()
  const mondayOffset = day === 0 ? -6 : 1 - day
  const date = new Date(now)
  date.setDate(now.getDate() + mondayOffset + index)

  return new Intl.DateTimeFormat('zh-CN', { month: 'numeric', day: 'numeric' }).format(date)
}

function selectSlot(day: PlanDay, slot: PlanSlot) {
  activeDay.value = day
  activeSlot.value = slot
  if (typeof document !== 'undefined') {
    document.getElementById('recipe-picker')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

function addRecipe(recipe: PlannedRecipe) {
  setMeal(activeDay.value, activeSlot.value, recipe, recipe.servings)
}

const detailSignature = computed(() =>
  plannedRecipes.value.map((recipe: PlannedRecipe) => recipe.id).sort().join(','),
)

watch(detailSignature, async (signature: string) => {
  if (!signature) {
    details.value = {}
    return
  }

  detailsLoading.value = true

  try {
    const response = await $fetch<BatchResponse>(`${config.public.apiBase}/api/recipe-batch.php`, {
      query: { ids: signature },
    })
    details.value = Object.fromEntries(response.data.map(recipe => [recipe.id, recipe]))
  } catch {
    details.value = {}
  } finally {
    detailsLoading.value = false
  }
}, { immediate: true })

const shoppingItems = computed<ShoppingDisplayItem[]>(() => {
  const entries = new Map<string, ShoppingEntry>()

  meals.value.forEach((meal) => {
    const detail = details.value[meal.recipe.id]
    if (!detail) return

    const ratio = detail.servings > 0 ? meal.servings / detail.servings : 1
    const partName = `${dayOptions.find(day => day.id === meal.day)?.label ?? ''}${meal.slot === 'lunch' ? '午饭' : '晚饭'}`

    detail.ingredients.forEach((ingredient: RecipeIngredient) => {
      const scaled = scaleIngredientAmount(ingredient.amount, ratio)
      const parsed = parseIngredientAmount(scaled.text)
      const key = parsed.quantity === null
        ? `${ingredient.id}|text|${scaled.text}`
        : `${ingredient.id}|${parsed.unit}|${parsed.suffix}`
      const entry = entries.get(key) ?? {
        id: key,
        name: ingredient.name,
        quantity: 0,
        unit: parsed.unit,
        suffix: parsed.suffix,
        staticTexts: new Set<string>(),
        parts: new Set<string>(),
      }

      if (parsed.quantity === null) {
        entry.staticTexts.add(scaled.text)
      } else {
        entry.quantity += parsed.quantity
      }

      entry.parts.add(partName)
      entries.set(key, entry)
    })
  })

  return [...entries.values()]
    .map(entry => ({
      ...entry,
      display: entry.staticTexts.size
        ? [...entry.staticTexts].join(' / ')
        : `${Number(entry.quantity.toFixed(2))}${entry.unit ? ` ${entry.unit}` : ''}${entry.suffix}`,
      parts: [...entry.parts],
    }))
    .sort((a, b) => a.name.localeCompare(b.name, 'zh-CN'))
})

const shareItems = computed(() =>
  [...meals.value]
    .sort((a, b) => {
      const dayDiff = dayOptions.findIndex(day => day.id === a.day) - dayOptions.findIndex(day => day.id === b.day)
      return dayDiff || (a.slot === 'lunch' ? -1 : 1)
    })
    .map(meal => ({
      name: meal.recipe.name,
      meta: `${dayOptions.find(day => day.id === meal.day)?.label ?? ''}${meal.slot === 'lunch' ? '午饭' : '晚饭'} · ${meal.servings} 人份`,
    })),
)

function isShoppingChecked(id: string): boolean {
  return shoppingChecked.value.includes(id)
}

function toggleShoppingItem(id: string) {
  shoppingChecked.value = isShoppingChecked(id)
    ? shoppingChecked.value.filter((item: string) => item !== id)
    : [...shoppingChecked.value, id]
}

async function copyShoppingList() {
  if (!shoppingItems.value.length) return

  const text = [
    '食上最强 · 本周购物清单',
    ...shoppingItems.value.map((item: ShoppingDisplayItem) => `- ${item.name}：${item.display}`),
    '',
    `共 ${shoppingItems.value.length} 样`,
  ].join('\n')

  try {
    await navigator.clipboard.writeText(text)
    copied.value = true
    if (copyTimer) clearTimeout(copyTimer)
    copyTimer = setTimeout(() => {
      copied.value = false
    }, 2200)
  } catch {
    // 剪贴板不可用时保留清单在页面里
  }
}

onMounted(() => {
  activeDay.value = todayId.value
})

onBeforeUnmount(() => {
  if (copyTimer) clearTimeout(copyTimer)
})

useHead({ title: '一周饭单 · 食上最强' })
</script>

<style scoped>
.planner-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.hero-action {
  display: inline-flex;
  align-items: center;
  height: 40px;
  padding: 0 15px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
}

.hero-action:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.planner-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(300px, 0.65fr);
  gap: 18px;
  align-items: start;
}

.week-planner,
.recipe-picker,
.shopping-section {
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background: var(--surface-soft);
}

.planner-head,
.picker-head,
.shopping-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 14px;
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 11px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.planner-head h2,
.picker-head h2,
.shopping-head h2 {
  margin: 0;
  font-size: 23px;
  letter-spacing: -0.03em;
}

.planner-head > span,
.picker-head > span {
  color: var(--faint);
  font-size: 11px;
}

.week-grid {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 5px;
}

.day-card {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
  padding: 9px;
  border: 1px solid var(--line);
  border-radius: 13px;
  background: var(--surface);
  transition: border-color 0.2s ease, background 0.2s ease;
}

.day-card.active {
  border-color: color-mix(in srgb, var(--accent) 46%, var(--line));
  background: color-mix(in srgb, var(--accent) 6%, var(--surface));
}

.day-card.today::before {
  content: "今天";
  position: absolute;
  top: -7px;
  right: 7px;
  padding: 1px 5px;
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font-size: 10px;
}

.day-card header {
  display: flex;
  align-items: baseline;
  gap: 4px;
  padding-bottom: 6px;
  border-bottom: 1px solid var(--line);
}

.day-card header span {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 10px;
  font-style: italic;
}

.day-card header strong {
  font-size: 11px;
}

.day-card header em {
  margin-left: auto;
  color: var(--faint);
  font-size: 10px;
  font-style: normal;
}

.meal-slot {
  display: flex;
  flex-direction: column;
  min-height: 63px;
  padding: 6px;
  border: 1px dashed var(--line);
  border-radius: 8px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.slot-wrap {
  position: relative;
}

.meal-slot.filled {
  border-style: solid;
  background: var(--surface-soft);
}

.meal-slot.active {
  border-color: var(--accent);
}

.slot-label {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  color: var(--faint);
  font-size: 10px;
}

.meal-slot strong {
  display: -webkit-box;
  overflow: hidden;
  margin-top: 5px;
  color: var(--text);
  font-size: 11px;
  line-height: 1.35;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.meal-slot small {
  margin-top: 3px;
  color: var(--faint);
  font-size: 10px;
}

.slot-empty {
  display: block;
  margin-top: 13px;
  color: var(--faint);
  font-size: 10px;
}

.slot-remove {
  position: absolute;
  right: 5px;
  bottom: 5px;
  display: none;
  width: 18px;
  height: 18px;
  padding: 0;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 50%;
  background: var(--surface);
  color: var(--faint);
  cursor: pointer;
}

.day-card:hover .slot-remove {
  display: grid;
}

.recipe-picker {
  position: sticky;
  top: 92px;
  max-height: calc(100vh - 112px);
  overflow-y: auto;
}

.picker-search {
  display: flex;
  align-items: center;
  gap: 7px;
  height: 34px;
  padding: 0 10px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
  color: var(--muted);
}

.picker-search input {
  width: 100%;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
}

.picker-search input::placeholder {
  color: var(--placeholder);
}

.picker-categories {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 10px;
}

.picker-categories button {
  padding: 4px 7px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--faint);
  font: inherit;
  font-size: 10px;
  cursor: pointer;
}

.picker-categories button.active {
  border-color: var(--accent);
  color: var(--accent);
}

.picker-list {
  display: grid;
  gap: 4px;
  margin-top: 12px;
}

.picker-item {
  display: grid;
  grid-template-columns: 8px minmax(0, 1fr) 14px;
  gap: 8px;
  align-items: center;
  padding: 8px;
  border: 1px solid var(--line);
  border-radius: 9px;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.2s ease, transform 0.2s ease;
}

.picker-item:hover {
  border-color: var(--accent);
  transform: translateX(2px);
}

.picker-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.picker-item strong {
  display: block;
  overflow: hidden;
  font-size: 11px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.picker-item small {
  display: block;
  margin-top: 2px;
  color: var(--faint);
  font-size: 10px;
}

.picker-item :deep(.iconify) {
  color: var(--accent);
}

.shopping-section {
  margin-top: 18px;
}

.shopping-head button {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 31px;
  padding: 0 10px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
}

.shopping-head button:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.shopping-head button:disabled {
  opacity: 0.4;
  cursor: default;
}

.shopping-head p:not(.panel-kicker) {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 11px;
}

.shopping-empty {
  padding: 20px;
  border: 1px dashed var(--line-strong);
  border-radius: 14px;
  color: var(--faint);
  font-size: 11px;
}

.shopping-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 6px;
}

.shopping-item {
  display: grid;
  grid-template-columns: 18px minmax(0, 1fr) auto;
  gap: 8px;
  align-items: center;
  padding: 9px;
  border: 1px solid var(--line);
  border-radius: 11px;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.shopping-item.checked {
  opacity: 0.5;
  text-decoration: line-through;
}

.shopping-check {
  display: grid;
  width: 18px;
  height: 18px;
  place-items: center;
  border: 1px solid var(--line-strong);
  border-radius: 6px;
  color: var(--accent);
}

.shopping-item strong {
  display: block;
  font-size: 11px;
}

.shopping-item small {
  display: block;
  margin-top: 2px;
  overflow: hidden;
  color: var(--faint);
  font-size: 10px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shopping-item em {
  color: var(--gold);
  font-size: 10px;
  font-style: normal;
  white-space: nowrap;
}

@media (max-width: 1100px) {
  .planner-layout {
    grid-template-columns: 1fr;
  }

  .recipe-picker {
    position: static;
    max-height: none;
  }
}

@media (max-width: 940px) {
  .week-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }

  .shopping-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 560px) {
  .planner-main {
    padding-bottom: 80px;
  }

  .week-planner,
  .recipe-picker,
  .shopping-section {
    padding: 15px;
  }

  .week-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .shopping-grid {
    grid-template-columns: 1fr;
  }

  .shopping-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
  }
}
</style>
