<template>
  <section class="week-board reveal">
    <div class="week-head">
      <div>
        <p class="panel-kicker"><span class="week-no">05</span> Seven day table</p>
        <h2>把下一周，先吃得明白</h2>
        <p>选一天看看早饭、午饭和晚饭，再换一组灵感，不用每天临时纠结。</p>
      </div>
      <button type="button" class="week-shuffle" @click="shuffle">
        <UIcon name="i-ri-shuffle-line" size="16" />
        换一组
      </button>
    </div>

    <div class="week-days" role="group" aria-label="选择星期">
      <button
        v-for="(day, index) in days"
        :key="day.name"
        type="button"
        class="day-button"
        :class="{ active: activeDay === index }"
        :aria-pressed="activeDay === index"
        @click="activeDay = index"
      >
        <span>{{ day.short }}</span>
        <strong>{{ day.name }}</strong>
        <small>{{ day.mood }}</small>
      </button>
    </div>

    <div class="week-body">
      <Transition name="week-swap" mode="out-in">
        <div :key="`${activeDay}-${seed}`" class="meal-pair">
          <NuxtLink
            v-for="(meal, index) in meals"
            :key="meal.id"
            :to="`/recipes/${meal.id}`"
            class="meal-card"
            :style="{ ...recipeToneStyle(meal.category), '--meal-weight': mealWeights[index] }"
          >
            <span class="meal-slot">
              <UIcon :name="meal.slotIcon" size="15" />
              {{ meal.slot }}
            </span>
            <small>{{ meal.categoryName }}</small>
            <h3>{{ meal.name }}</h3>
            <p>{{ meal.taste }}</p>
            <div class="meal-foot">
              <span>{{ meal.time }} 分钟</span>
              <UIcon name="i-ri-arrow-right-up-line" size="16" />
            </div>
          </NuxtLink>
        </div>
      </Transition>

      <aside class="week-summary">
        <span class="summary-label">{{ activeDayLabel }}的小安排</span>
        <strong>{{ totalTime }}<small>分钟</small></strong>
        <p>{{ summaryText }}</p>
        <ul>
          <li>
            <UIcon name="i-ri-restaurant-line" size="14" />
            {{ meals.length }} 道菜 · 一日三餐
          </li>
          <li>
            <UIcon name="i-ri-plant-line" size="14" />
            覆盖 {{ categoryCount }} 个菜系
          </li>
          <li>
            <UIcon name="i-ri-time-line" size="14" />
            一顿刚刚好的节奏
          </li>
        </ul>
        <NuxtLink to="/recipes" class="summary-link">
          去菜谱库继续挑
          <UIcon name="i-ri-arrow-right-line" size="14" />
        </NuxtLink>
      </aside>
    </div>
  </section>
</template>

<script setup lang="ts">
import { recipeToneStyle } from '~/utils/recipeTheme'

interface WeekRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
}

const props = defineProps<{
  recipes: WeekRecipe[]
}>()

const days = [
  { short: 'MON', name: '周一', mood: '轻启动' },
  { short: 'TUE', name: '周二', mood: '补能量' },
  { short: 'WED', name: '周三', mood: '过半程' },
  { short: 'THU', name: '周四', mood: '吃点鲜' },
  { short: 'FRI', name: '周五', mood: '犒劳自己' },
  { short: 'SAT', name: '周六', mood: '慢慢做' },
  { short: 'SUN', name: '周日', mood: '收个尾' },
]

const activeDay = ref(0)
const seed = ref(0)

const orderedRecipes = computed<WeekRecipe[]>(() => {
  if (!props.recipes.length) return []

  const offset = (activeDay.value * 3 + seed.value * 5) % props.recipes.length

  return [...props.recipes.slice(offset), ...props.recipes.slice(0, offset)]
})

const breakfast = computed(() =>
  orderedRecipes.value.find((recipe: WeekRecipe) => recipe.category === 'breakfast') ?? null,
)

const lunch = computed(() =>
  orderedRecipes.value.find((recipe: WeekRecipe) =>
    recipe.id !== breakfast.value?.id && recipe.category !== 'breakfast',
  ) ?? null,
)

const dinner = computed(() => {
  if (!lunch.value) return null

  return orderedRecipes.value.find((recipe: WeekRecipe, index: number) =>
    index > 0
    && recipe.id !== breakfast.value?.id
    && recipe.id !== lunch.value?.id
    && recipe.category !== lunch.value?.category,
  ) ?? orderedRecipes.value.find((recipe: WeekRecipe) =>
    recipe.id !== breakfast.value?.id && recipe.id !== lunch.value?.id,
  ) ?? null
})

const meals = computed<Array<WeekRecipe & { slot: string, slotIcon: string }>>(() => [
  breakfast.value
    ? { ...breakfast.value, slot: '早餐', slotIcon: 'i-ri-sun-line' }
    : null,
  lunch.value
    ? { ...lunch.value, slot: '午餐', slotIcon: 'i-ri-restaurant-2-line' }
    : null,
  dinner.value
    ? { ...dinner.value, slot: '晚餐', slotIcon: 'i-ri-moon-clear-line' }
    : null,
].filter((meal): meal is WeekRecipe & { slot: string, slotIcon: string } => Boolean(meal)))

const activeDayLabel = computed(() => days[activeDay.value]?.name ?? '今天')
const totalTime = computed<number>(() =>
  meals.value.reduce((sum: number, meal: WeekRecipe & { slot: string, slotIcon: string }) => sum + meal.time, 0),
)
const mealWeights = computed<number[]>(() => {
  return meals.value.map((meal: WeekRecipe & { slot: string, slotIcon: string }) => {
    if (meal.time <= 15) return 1
    if (meal.time <= 30) return 1.18
    if (meal.time <= 45) return 1.34
    if (meal.time <= 60) return 1.5
    if (meal.time <= 90) return 1.68
    return 1.85
  })
})
const categoryCount = computed<number>(() =>
  new Set(meals.value.map((meal: WeekRecipe & { slot: string, slotIcon: string }) => meal.categoryName)).size,
)
const summaryText = computed(() => {
  if (!meals.value.length) return '菜谱加载后，这里会给出一份三餐安排。'

  return `把${activeDayLabel.value}的早饭、午饭和晚饭先定下来，剩下的时间留给好好吃饭。`
})

function shuffle() {
  if (!props.recipes.length) return
  seed.value += 1
}

onMounted(() => {
  const today = new Date().getDay()
  activeDay.value = today === 0 ? 6 : today - 1
})

watch(
  () => props.recipes.map(recipe => recipe.id).join('|'),
  () => {
    seed.value = 0
  },
)
</script>

<style scoped>
.week-board {
  margin-top: 22px;
  padding: 26px;
  border: 1px solid var(--line);
  border-radius: 26px;
  background:
    radial-gradient(440px 240px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.week-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 20px;
}

.panel-kicker {
  display: flex;
  align-items: center;
  gap: 9px;
  margin: 0 0 5px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.week-no {
  color: var(--faint);
  font-family: "PingFang SC", "Microsoft YaHei", sans-serif;
  font-size: 12px;
  font-style: normal;
  letter-spacing: 0.12em;
}

.week-no::after {
  content: "";
  display: inline-block;
  width: 24px;
  height: 1px;
  margin-left: 8px;
  background: var(--gold);
  opacity: 0.5;
  vertical-align: middle;
}

.week-head h2 {
  margin: 0;
  font-size: clamp(24px, 2.6vw, 32px);
  letter-spacing: -0.035em;
}

.week-head p:not(.panel-kicker) {
  margin: 9px 0 0;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.65;
}

.week-shuffle {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 13px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.week-shuffle:hover {
  border-color: var(--gold);
  background: var(--gold-soft);
  color: var(--gold);
}

.week-days {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 6px;
  margin-bottom: 12px;
}

.day-button {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 3px;
  min-width: 0;
  padding: 11px 12px;
  border: 1px solid var(--line);
  border-radius: 13px;
  background: var(--surface);
  color: var(--muted);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.day-button:hover,
.day-button.active {
  border-color: color-mix(in srgb, var(--gold) 50%, var(--line));
  background: color-mix(in srgb, var(--gold) 8%, var(--surface));
  color: var(--text);
  transform: translateY(-1px);
}

.day-button span {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.day-button strong {
  font-size: 13px;
}

.day-button small {
  overflow: hidden;
  color: var(--faint);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.day-button.active span,
.day-button.active small {
  color: var(--gold);
}

.week-body {
  display: grid;
  grid-template-columns: minmax(0, 1.55fr) minmax(220px, 0.55fr);
  gap: 12px;
}

.meal-pair {
  display: flex;
  align-items: stretch;
  gap: 10px;
}

.meal-card {
  position: relative;
  display: flex;
  flex: var(--meal-weight, 1) 1 0;
  flex-direction: column;
  min-width: 0;
  min-height: 192px;
  overflow: hidden;
  padding: 20px;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 22%, transparent);
  border-radius: 19px;
  background:
    radial-gradient(230px 150px at 100% 0%, color-mix(in srgb, var(--tone-glow) 24%, transparent), transparent 70%),
    linear-gradient(145deg, var(--tone-start), var(--tone-end));
  color: #f7f2e7;
  text-decoration: none;
  transition: transform 0.24s ease, border-color 0.24s ease, filter 0.24s ease;
}

.meal-card::after {
  content: "";
  position: absolute;
  right: -34px;
  bottom: -56px;
  width: 150px;
  height: 150px;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 36%, transparent);
  border-radius: 50%;
  pointer-events: none;
}

.meal-card:hover {
  border-color: color-mix(in srgb, var(--tone-glow) 70%, transparent);
  filter: brightness(1.06);
  transform: translateY(-3px);
}

.meal-slot {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 5px;
  padding: 5px 9px;
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 999px;
  background: rgba(8, 9, 7, 0.18);
  color: rgba(255, 255, 255, 0.78);
  font-size: 12px;
  letter-spacing: 0.08em;
}

.meal-card small {
  margin-top: 16px;
  color: rgba(255, 255, 255, 0.58);
  font-size: 12px;
}

.meal-card h3 {
  margin: 4px 0 0;
  font-size: 22px;
  letter-spacing: -0.03em;
}

.meal-card p {
  margin: 7px 0 0;
  color: rgba(255, 255, 255, 0.66);
  font-size: 12px;
}

.meal-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: auto;
  padding-top: 18px;
  color: rgba(255, 255, 255, 0.76);
  font-size: 12px;
}

.week-summary {
  display: flex;
  flex-direction: column;
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: 19px;
  background: var(--surface);
}

.summary-label {
  color: var(--gold);
  font-size: 12px;
  letter-spacing: 0.08em;
}

.week-summary > strong {
  margin-top: 12px;
  color: var(--text);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 38px;
  font-style: italic;
  font-weight: 400;
  line-height: 1;
}

.week-summary > strong small {
  margin-left: 5px;
  color: var(--faint);
  font-family: inherit;
  font-size: 12px;
  font-style: normal;
}

.week-summary > p {
  margin: 12px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.week-summary ul {
  display: grid;
  gap: 8px;
  margin: 16px 0 0;
  padding: 15px 0 0;
  border-top: 1px solid var(--line);
  list-style: none;
}

.week-summary li {
  display: flex;
  align-items: center;
  gap: 7px;
  color: var(--muted);
  font-size: 12px;
}

.week-summary li :deep(.iconify) {
  color: var(--gold);
}

.summary-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: auto;
  padding-top: 16px;
  color: var(--accent);
  font-size: 12px;
  text-decoration: none;
}

.summary-link:hover {
  color: var(--gold);
}

.week-swap-enter-active,
.week-swap-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.week-swap-enter-from,
.week-swap-leave-to {
  opacity: 0;
  transform: translateY(7px);
}

@media (max-width: 1000px) {
  .week-body {
    grid-template-columns: 1fr;
  }

  .week-summary {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    gap: 0 20px;
    align-items: center;
  }

  .week-summary > strong {
    margin-top: 0;
  }

  .week-summary > p {
    margin-top: 0;
  }

  .week-summary ul {
    grid-column: 2;
    grid-row: 2;
    padding-top: 10px;
  }

  .summary-link {
    grid-column: 3;
    grid-row: 1 / span 2;
    margin-top: 0;
    padding-top: 0;
  }
}

@media (max-width: 760px) {
  .week-board {
    padding: 20px;
  }

  .week-days {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }

  .week-body,
  .meal-pair {
    grid-template-columns: 1fr;
  }

  .meal-pair {
    flex-direction: column;
  }

  .meal-card {
    flex: none;
    min-height: 165px;
  }

  .week-summary {
    display: flex;
  }

  .week-summary > strong,
  .week-summary > p {
    margin-top: 10px;
  }

  .week-summary ul {
    padding-top: 13px;
  }

  .summary-link {
    padding-top: 14px;
  }
}

@media (max-width: 560px) {
  .week-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 12px;
  }

  .week-days {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (prefers-reduced-motion: reduce) {
  .day-button,
  .meal-card,
  .week-shuffle,
  .week-swap-enter-active,
  .week-swap-leave-active {
    transition: none;
  }
}
</style>
