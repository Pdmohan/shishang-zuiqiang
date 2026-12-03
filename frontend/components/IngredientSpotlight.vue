<template>
  <section v-if="items.length" class="ingredient-spotlight reveal">
    <div class="spotlight-head">
      <div>
        <p class="panel-kicker">Seasonal radar</p>
        <h2>当季食材灵感</h2>
        <p>不用从一百多种食材里翻，先看看今天适合买什么。</p>
      </div>
      <button type="button" class="spotlight-shuffle" @click="refresh">
        <UIcon name="i-ri-shuffle-line" size="16" />
        换一批
      </button>
    </div>

    <TransitionGroup name="spotlight-card" tag="div" class="spotlight-grid">
      <NuxtLink
        v-for="item in picks"
        :key="item.id"
        :to="{ path: '/ingredients', query: { id: item.id } }"
        class="spotlight-item"
      >
        <div class="spotlight-top">
          <span class="season-tag">{{ item.season }}</span>
          <UIcon :name="iconFor(item.category)" size="18" />
        </div>
        <small>{{ categoryName(item.category) }}</small>
        <strong>{{ item.name }}</strong>
        <p>{{ item.pick }}</p>
        <span class="spotlight-link">查看挑选与储存 →</span>
      </NuxtLink>
    </TransitionGroup>
  </section>
</template>

<script setup lang="ts">
export interface SpotlightIngredient {
  id: string
  name: string
  category: string
  season: string
  pick: string
}

const props = defineProps<{
  items: SpotlightIngredient[]
  categories: Array<{ id: string, name: string }>
}>()

const picks = ref<SpotlightIngredient[]>([])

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

function iconFor(category: string): string {
  return iconMap[category] ?? 'i-ri-bowl-line'
}

function categoryName(id: string): string {
  return props.categories.find(category => category.id === id)?.name ?? id
}

function setInitialPicks() {
  picks.value = props.items.slice(0, 3)
}

function refresh() {
  const pool = [...props.items]

  for (let index = pool.length - 1; index > 0; index -= 1) {
    const swapIndex = Math.floor(Math.random() * (index + 1))
    ;[pool[index], pool[swapIndex]] = [pool[swapIndex]!, pool[index]!]
  }

  picks.value = pool.slice(0, 3)
}

watch(
  () => props.items.map(item => item.id).join('|'),
  setInitialPicks,
  { immediate: true },
)
</script>

<style scoped>
.ingredient-spotlight {
  margin-bottom: 24px;
  padding: 23px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(360px 220px at 100% 0%, color-mix(in srgb, var(--accent) 8%, transparent), transparent 72%),
    var(--surface-soft);
}

.spotlight-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 18px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.spotlight-head h2 {
  margin: 0;
  font-size: 26px;
  letter-spacing: -0.03em;
}

.spotlight-head p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.spotlight-shuffle {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 12px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
  transition: color 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}

.spotlight-shuffle:hover {
  border-color: var(--accent);
  background: var(--surface);
  color: var(--accent);
}

.spotlight-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 9px;
}

.spotlight-item {
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 150px;
  padding: 15px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface);
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.22s ease, transform 0.22s ease, background 0.22s ease;
}

.spotlight-item:hover {
  border-color: color-mix(in srgb, var(--accent) 55%, var(--line));
  background: var(--surface-hover);
  transform: translateY(-3px);
}

.spotlight-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  color: var(--accent);
}

.season-tag {
  color: var(--gold);
  font-size: 11px;
  letter-spacing: 0.06em;
}

.spotlight-item small {
  margin-top: 14px;
  color: var(--faint);
  font-size: 11px;
}

.spotlight-item strong {
  margin-top: 3px;
  font-size: 18px;
  letter-spacing: -0.02em;
}

.spotlight-item p {
  display: -webkit-box;
  overflow: hidden;
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 11px;
  line-height: 1.65;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.spotlight-link {
  margin-top: auto;
  padding-top: 12px;
  color: var(--accent);
  font-size: 11px;
}

.spotlight-card-enter-active,
.spotlight-card-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.spotlight-card-enter-from,
.spotlight-card-leave-to {
  opacity: 0;
  transform: translateY(6px);
}

.spotlight-card-leave-active {
  position: absolute;
  width: calc((100% - 18px) / 3);
}

@media (max-width: 760px) {
  .spotlight-grid {
    grid-template-columns: 1fr;
  }

  .spotlight-card-leave-active {
    width: 100%;
  }

  .spotlight-item {
    min-height: 120px;
  }
}

@media (max-width: 560px) {
  .ingredient-spotlight {
    padding: 18px;
  }

  .spotlight-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 10px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .spotlight-item,
  .spotlight-card-enter-active,
  .spotlight-card-leave-active {
    transition: none;
  }
}
</style>
