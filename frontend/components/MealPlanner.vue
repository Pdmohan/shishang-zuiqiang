<template>
  <section v-if="picks.length" class="meal-planner reveal">
    <div class="planner-copy">
      <p class="panel-kicker">Dinner planner</p>
      <h2>不想纠结？先配一桌</h2>
      <p>一荤、一素、再配一道汤或主食，今晚不用再想。</p>
      <button type="button" class="planner-shuffle" @click="shuffle">
        <UIcon name="i-ri-shuffle-line" size="16" />
        换一桌
      </button>
    </div>

    <div class="planner-main">
      <TransitionGroup name="planner-card" tag="div" class="planner-grid">
        <NuxtLink
          v-for="(recipe, index) in picks"
          :key="recipe.id"
          :to="`/recipes/${recipe.id}`"
          class="planner-item"
        >
          <span class="planner-slot">{{ slotLabels[index] }}</span>
          <strong>{{ recipe.name }}</strong>
          <p>{{ recipe.categoryName }} · {{ recipe.taste }}</p>
          <span class="planner-time">{{ recipe.time }} 分钟</span>
        </NuxtLink>
      </TransitionGroup>

      <p class="planner-foot">
        预估总耗时约 {{ totalTime }} 分钟
        <span>·</span>
        点菜名查看做法
      </p>
    </div>
  </section>
</template>

<script setup lang="ts">
export interface PlannerRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
}

const props = defineProps<{
  recipes: PlannerRecipe[]
}>()

const slotLabels = ['主菜', '配菜', '汤 / 主食']
const slotCategories = [
  ['home', 'meat', 'seafood'],
  ['veg', 'cold'],
  ['soup', 'staple'],
]

const picks = ref<PlannerRecipe[]>([])

function pickRecipe(categories: string[], used: Set<string>, random: boolean): PlannerRecipe | undefined {
  const matching = props.recipes.filter(recipe => categories.includes(recipe.category) && !used.has(recipe.id))
  const fallback = props.recipes.filter(recipe => !used.has(recipe.id))
  const pool = matching.length ? matching : fallback

  if (!pool.length) return undefined

  const recipe = random
    ? pool[Math.floor(Math.random() * pool.length)]
    : pool[0]

  if (recipe) used.add(recipe.id)
  return recipe
}

function buildPlan(random = false) {
  const used = new Set<string>()
  picks.value = slotCategories
    .map(categories => pickRecipe(categories, used, random))
    .filter((recipe): recipe is PlannerRecipe => Boolean(recipe))
}

function shuffle() {
  buildPlan(true)
}

const totalTime = computed(() =>
  picks.value.reduce((total: number, recipe: PlannerRecipe) => total + recipe.time, 0),
)

watch(() => props.recipes.length, () => buildPlan(false), { immediate: true })

onMounted(() => {
  if (!picks.value.length) buildPlan(false)
})
</script>

<style scoped>
.meal-planner {
  display: grid;
  grid-template-columns: minmax(220px, 0.62fr) minmax(0, 1.38fr);
  gap: 28px;
  margin-bottom: 28px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(360px 200px at 0% 0%, color-mix(in srgb, var(--gold) 11%, transparent), transparent 72%),
    var(--surface-soft);
}

.panel-kicker {
  margin: 0 0 6px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.planner-copy h2 {
  margin: 0;
  font-size: 28px;
  line-height: 1.2;
  letter-spacing: -0.035em;
}

.planner-copy p:not(.panel-kicker) {
  margin: 12px 0 18px;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.7;
}

.planner-shuffle {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  height: 34px;
  padding: 0 12px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.planner-shuffle:hover {
  border-color: var(--gold);
  background: var(--surface);
  color: var(--gold);
}

.planner-main {
  min-width: 0;
}

.planner-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 9px;
}

.planner-item {
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 130px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface);
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.22s ease, transform 0.22s ease, background 0.22s ease;
}

.planner-item:hover {
  border-color: color-mix(in srgb, var(--gold) 55%, var(--line));
  background: var(--surface-hover);
  transform: translateY(-3px);
}

.planner-slot {
  color: var(--gold);
  font-size: 12px;
  letter-spacing: 0.12em;
}

.planner-item strong {
  margin-top: 12px;
  font-size: 17px;
  letter-spacing: -0.02em;
}

.planner-item p {
  margin: 6px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.5;
}

.planner-time {
  margin-top: auto;
  padding-top: 12px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 14px;
  font-style: italic;
}

.planner-foot {
  margin: 12px 0 0;
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.04em;
}

.planner-foot span {
  margin: 0 5px;
}

.planner-card-enter-active,
.planner-card-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.planner-card-enter-from,
.planner-card-leave-to {
  opacity: 0;
  transform: translateY(6px);
}

.planner-card-leave-active {
  position: absolute;
  width: calc((100% - 18px) / 3);
}

@media (max-width: 960px) {
  .meal-planner {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .meal-planner {
    padding: 18px;
  }

  .planner-grid {
    grid-template-columns: 1fr;
  }

  .planner-card-leave-active {
    width: 100%;
  }

  .planner-item {
    min-height: 105px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .planner-item,
  .planner-card-enter-active,
  .planner-card-leave-active {
    transition: none;
  }
}
</style>
