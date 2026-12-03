<template>
  <section v-if="companions.length" class="pairing-lab">
    <div class="lab-head">
      <div>
        <p class="panel-kicker">Buy it together</p>
        <h3>和它一起买</h3>
        <p>从其他分类里挑几样，刚好凑成一锅或一盘。</p>
      </div>
      <button type="button" @click="refresh">
        <UIcon name="i-ri-refresh-line" size="14" />
        换一组
      </button>
    </div>

    <TransitionGroup name="lab-card" tag="div" class="lab-grid">
      <NuxtLink
        v-for="item in companions"
        :key="item.id"
        :to="{ path: '/ingredients', query: { id: item.id } }"
        class="lab-card"
      >
        <span class="lab-icon">
          <UIcon :name="iconFor(item.category)" size="17" />
        </span>
        <span class="lab-role">{{ item.role }}</span>
        <strong>{{ item.name }}</strong>
        <small>{{ categoryName(item.category) }}</small>
      </NuxtLink>
    </TransitionGroup>
  </section>
</template>

<script setup lang="ts">
interface LabIngredient {
  id: string
  name: string
  category: string
}

const props = defineProps<{
  ingredient: LabIngredient
  pool: LabIngredient[]
  categories: Array<{ id: string, name: string }>
}>()

const seed = ref(0)

const categoryPlans: Record<string, Array<[string, string]>> = {
  meat: [['veg', '添清爽'], ['fungi', '加鲜味'], ['season', '定风味']],
  seafood: [['veg', '添清爽'], ['grain', '配主食'], ['season', '去腥提鲜']],
  veg: [['meat', '补蛋白'], ['soy', '添口感'], ['fungi', '加鲜味']],
  fungi: [['meat', '补蛋白'], ['veg', '添清爽'], ['soy', '添口感']],
  soy: [['veg', '添清爽'], ['meat', '补蛋白'], ['grain', '配主食']],
  grain: [['meat', '补蛋白'], ['veg', '添清爽'], ['season', '定风味']],
  fruit: [['sweet', '做甜品'], ['soy', '配奶香'], ['grain', '做主食']],
  dry: [['meat', '一起炖'], ['veg', '添清爽'], ['grain', '煮一锅']],
  season: [['meat', '做主菜'], ['veg', '炒一盘'], ['fungi', '加鲜味']],
  sweet: [['fruit', '添果香'], ['soy', '配奶香'], ['grain', '做点心']],
}

const iconMap: Record<string, string> = {
  meat: 'i-ri-restaurant-line',
  seafood: 'i-ri-water-flash-line',
  veg: 'i-ri-leaf-line',
  fungi: 'i-ri-plant-line',
  soy: 'i-ri-seedling-line',
  grain: 'i-ri-bread-line',
  fruit: 'i-ri-apple-line',
  dry: 'i-ri-archive-line',
  season: 'i-ri-flask-line',
  sweet: 'i-ri-cake-3-line',
}

const companions = computed(() => {
  const plan = categoryPlans[props.ingredient.category] ?? []
  if (!plan.length || !props.pool.length) return []

  return plan
    .map(([category, role], index) => {
      const candidates = props.pool.filter(item =>
        item.category === category && item.id !== props.ingredient.id,
      )

      if (!candidates.length) return null

      const offset = (seed.value + index * 2) % candidates.length
      const item = candidates[offset]
      if (!item) return null

      return { ...item, role }
    })
    .filter((item): item is LabIngredient & { role: string } => item !== null)
})

function refresh() {
  seed.value += 1
}

function iconFor(category: string): string {
  return iconMap[category] ?? 'i-ri-bowl-line'
}

function categoryName(id: string): string {
  return props.categories.find(category => category.id === id)?.name ?? id
}
</script>

<style scoped>
.pairing-lab {
  margin-top: 26px;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 17px;
  background:
    radial-gradient(260px 160px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface);
}

.lab-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 13px;
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 11px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.lab-head h3 {
  margin: 0;
  font-size: 19px;
  letter-spacing: -0.025em;
}

.lab-head p:not(.panel-kicker) {
  margin: 6px 0 0;
  color: var(--muted);
  font-size: 11px;
}

.lab-head button {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 4px;
  height: 29px;
  padding: 0 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 10px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease;
}

.lab-head button:hover {
  border-color: var(--gold);
  color: var(--gold);
}

.lab-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 7px;
}

.lab-card {
  display: grid;
  grid-template-columns: 32px minmax(0, 1fr);
  gap: 8px;
  align-items: center;
  min-width: 0;
  padding: 10px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--surface-soft);
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.lab-card:hover {
  border-color: color-mix(in srgb, var(--gold) 50%, var(--line));
  background: var(--surface-hover);
  transform: translateY(-2px);
}

.lab-icon {
  display: grid;
  grid-row: 1 / span 3;
  width: 32px;
  height: 32px;
  place-items: center;
  border-radius: 9px;
  background: var(--gold-soft);
  color: var(--gold);
}

.lab-role {
  color: var(--gold);
  font-size: 10px;
  letter-spacing: 0.06em;
}

.lab-card strong {
  overflow: hidden;
  font-size: 13px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.lab-card small {
  color: var(--faint);
  font-size: 10px;
}

.lab-card-enter-active,
.lab-card-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.lab-card-enter-from,
.lab-card-leave-to {
  opacity: 0;
  transform: translateY(5px);
}

@media (max-width: 700px) {
  .lab-grid {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .lab-card,
  .lab-head button,
  .lab-card-enter-active,
  .lab-card-leave-active {
    transition: none;
  }
}
</style>
