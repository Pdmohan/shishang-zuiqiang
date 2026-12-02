<template>
  <div class="pantry-grid">
    <NuxtLink
      v-for="(category, index) in categories"
      :key="category.id"
      :to="{ path: '/ingredients', query: { category: category.id } }"
      class="pantry-tile reveal"
      :style="{ '--fill': `${fillPercent(category.count)}%`, '--reveal-delay': `${index * 45}ms` }"
    >
      <div class="tile-head">
        <UIcon :name="iconFor(category.id)" size="20" />
        <strong>{{ category.count }}</strong>
      </div>
      <span class="tile-name">{{ category.name }}</span>
      <span class="tile-bar" aria-hidden="true"><i /></span>
    </NuxtLink>
  </div>
</template>

<script setup lang="ts">
export interface IngredientCategoryTile {
  id: string
  name: string
  count: number
}

const props = defineProps<{
  categories: IngredientCategoryTile[]
}>()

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

const maxCount = computed(() => Math.max(1, ...props.categories.map(item => item.count)))

function iconFor(id: string): string {
  return iconMap[id] ?? 'i-ri-bowl-line'
}

function fillPercent(count: number): number {
  return Math.max(8, Math.round((count / maxCount.value) * 100))
}
</script>

<style scoped>
.pantry-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 10px;
}

.pantry-tile {
  position: relative;
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface-soft);
  color: var(--text);
  text-decoration: none;
  transition: transform 0.25s ease, border-color 0.25s ease, background 0.25s ease;
}

.pantry-tile:hover {
  border-color: var(--accent);
  background: var(--surface-hover);
  transform: translateY(-4px);
}

.tile-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  color: var(--accent);
}

.tile-head strong {
  color: var(--text);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 22px;
  font-style: italic;
  font-weight: 400;
}

.tile-name {
  margin-top: 18px;
  overflow: hidden;
  color: var(--muted);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.tile-bar {
  display: block;
  height: 3px;
  margin-top: 14px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--line);
}

.tile-bar i {
  display: block;
  width: var(--fill);
  height: 100%;
  border-radius: inherit;
  background: var(--accent);
  transform-origin: left;
  transition: width 0.7s cubic-bezier(0.2, 0.7, 0.2, 1);
}

@media (max-width: 960px) {
  .pantry-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 560px) {
  .pantry-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (prefers-reduced-motion: reduce) {
  .pantry-tile,
  .tile-bar i {
    transition: none;
  }
}
</style>
