<template>
  <div class="pantry-overview">
    <div class="overview-head">
      <span>分类概览</span>
      <small>点击切换分类</small>
    </div>
    <div class="overview-grid">
      <button
        v-for="category in categories"
        :key="category.id"
        type="button"
        class="overview-item"
        :class="{ active: activeCategory === category.id }"
        :aria-pressed="activeCategory === category.id"
        @click="$emit('select', activeCategory === category.id ? '' : category.id)"
      >
        <UIcon :name="iconFor(category.id)" size="16" />
        <span>{{ category.name }}</span>
        <strong>{{ category.count }}</strong>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
export interface CategoryCount {
  id: string
  name: string
  count: number
}

defineProps<{
  categories: CategoryCount[]
  activeCategory: string
}>()

defineEmits<{
  select: [value: string]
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

function iconFor(id: string): string {
  return iconMap[id] ?? 'i-ri-bowl-line'
}
</script>

<style scoped>
.pantry-overview {
  margin-bottom: 18px;
}

.overview-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 8px;
}

.overview-head span {
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.overview-head small {
  color: var(--faint);
  font-size: 12px;
}

.overview-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 6px;
}

.overview-item {
  display: grid;
  grid-template-columns: 16px minmax(0, 1fr) auto;
  align-items: center;
  gap: 5px;
  min-width: 0;
  padding: 8px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--surface);
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.overview-item:hover,
.overview-item.active {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 8%, var(--surface));
  color: var(--text);
  transform: translateY(-1px);
}

.overview-item :deep(.iconify) {
  color: var(--accent);
}

.overview-item span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.overview-item strong {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  font-weight: 400;
}

@media (max-width: 760px) {
  .overview-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (prefers-reduced-motion: reduce) {
  .overview-item {
    transition: none;
  }
}
</style>
