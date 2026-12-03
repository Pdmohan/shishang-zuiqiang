<template>
  <div class="time-pulse">
    <div class="time-pulse-head">
      <span>时长分布</span>
      <small>点击筛选</small>
    </div>

    <div class="time-bars">
      <button
        v-for="bucket in buckets"
        :key="bucket.value"
        type="button"
        class="time-bar"
        :class="{ active: activeMaxTime === bucket.value }"
        :aria-pressed="activeMaxTime === bucket.value"
        @click="$emit('select', activeMaxTime === bucket.value ? null : bucket.value)"
      >
        <span class="bar-label">{{ bucket.label }}</span>
        <span class="bar-track"><i :style="{ width: `${bucket.width}%` }" /></span>
        <em>{{ bucket.count }}</em>
      </button>
    </div>

    <p class="slow-note">另有 {{ slowCount }} 道 45 分钟以上的慢工菜</p>
  </div>
</template>

<script setup lang="ts">
interface TimedRecipe {
  time: number
}

const props = defineProps<{
  recipes: TimedRecipe[]
  activeMaxTime: number | null
}>()

defineEmits<{
  select: [value: number | null]
}>()

const total = computed(() => Math.max(1, props.recipes.length))

const buckets = computed(() => [20, 30, 45].map(value => {
  const count = props.recipes.filter(recipe => recipe.time <= value).length
  return {
    value,
    label: `≤ ${value}`,
    count,
    width: Math.max(6, Math.round((count / total.value) * 100)),
  }
}))

const slowCount = computed(() => props.recipes.filter(recipe => recipe.time > 45).length)
</script>

<style scoped>
.time-pulse {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid var(--line);
}

.time-pulse-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 10px;
}

.time-pulse-head span {
  color: var(--muted);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.time-pulse-head small {
  color: var(--faint);
  font-size: 12px;
}

.time-bars {
  display: grid;
  gap: 6px;
}

.time-bar {
  display: grid;
  grid-template-columns: 38px minmax(0, 1fr) 22px;
  gap: 8px;
  align-items: center;
  padding: 4px 6px;
  border: 1px solid transparent;
  border-radius: 8px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease;
}

.time-bar:hover,
.time-bar.active {
  border-color: color-mix(in srgb, var(--accent) 40%, var(--line));
  background: color-mix(in srgb, var(--accent) 6%, transparent);
  color: var(--text);
}

.bar-label {
  font-size: 12px;
}

.bar-track {
  height: 4px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--line);
}

.bar-track i {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--accent-deep), var(--accent));
  transition: width 0.4s ease;
}

.time-bar em {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  text-align: right;
}

.slow-note {
  margin: 9px 0 0;
  color: var(--faint);
  font-size: 12px;
}

@media (prefers-reduced-motion: reduce) {
  .time-bar,
  .bar-track i {
    transition: none;
  }
}
</style>
