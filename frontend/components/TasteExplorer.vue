<template>
  <div class="taste-grid">
    <NuxtLink
      v-for="(taste, index) in tastes"
      :key="taste.id"
      :to="{ path: '/recipes', query: { q: taste.query } }"
      class="taste-card reveal"
      :style="{ '--tone': taste.tone, '--reveal-delay': `${index * 70}ms` }"
    >
      <span class="taste-glyph" aria-hidden="true">{{ taste.label.slice(0, 1) }}</span>

      <div class="taste-head">
        <span class="taste-count">
          <template v-if="available">{{ taste.count }}</template>
          <template v-else>—</template>
          道
        </span>
        <UIcon :name="taste.icon" size="22" />
      </div>

      <h3>{{ taste.label }}</h3>
      <p>{{ taste.description }}</p>

      <div class="taste-examples">
        <span v-for="example in taste.examples" :key="example">{{ example }}</span>
      </div>

      <span class="taste-link">
        去尝尝
        <UIcon name="i-ri-arrow-right-line" size="16" />
      </span>
    </NuxtLink>
  </div>
</template>

<script setup lang="ts">
export interface TasteTile {
  id: string
  label: string
  description: string
  query: string
  count: number
  examples: string[]
  icon: string
  tone: string
}

defineProps<{
  tastes: TasteTile[]
  available: boolean
}>()
</script>

<style scoped>
.taste-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.taste-card {
  --tone: var(--accent);
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 270px;
  overflow: hidden;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(250px 190px at 100% 0%, color-mix(in srgb, var(--tone) 15%, transparent), transparent 72%),
    linear-gradient(170deg, var(--surface), var(--surface-soft));
  color: var(--text);
  text-decoration: none;
  transition: transform 0.3s ease, border-color 0.3s ease, background 0.3s ease;
}

.taste-card:hover {
  transform: translateY(-6px);
  border-color: color-mix(in srgb, var(--tone) 58%, var(--line));
}

.taste-glyph {
  position: absolute;
  right: 10px;
  bottom: -28px;
  color: var(--tone);
  font-size: 132px;
  font-weight: 800;
  line-height: 1;
  opacity: 0.07;
  transform: rotate(-8deg);
  transition: transform 0.45s ease, opacity 0.45s ease;
  pointer-events: none;
}

.taste-card:hover .taste-glyph {
  opacity: 0.13;
  transform: rotate(0deg) scale(1.06);
}

.taste-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  color: var(--tone);
}

.taste-count {
  font-family: Georgia, "Times New Roman", serif;
  font-size: 15px;
  font-style: italic;
}

.taste-card h3 {
  margin: 28px 0 8px;
  font-size: 30px;
  letter-spacing: -0.035em;
}

.taste-card p {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.7;
}

.taste-examples {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: auto;
  padding-top: 22px;
}

.taste-examples span {
  max-width: 100%;
  overflow: hidden;
  padding: 4px 8px;
  border: 1px solid var(--line);
  border-radius: 999px;
  color: var(--faint);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.taste-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: 18px;
  color: var(--tone);
  font-size: 12px;
  font-weight: 600;
}

.taste-link :deep(svg) {
  transition: transform 0.2s ease;
}

.taste-card:hover .taste-link :deep(svg) {
  transform: translateX(3px);
}

@media (max-width: 960px) {
  .taste-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 560px) {
  .taste-grid {
    grid-template-columns: 1fr;
  }

  .taste-card {
    min-height: 240px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .taste-card,
  .taste-glyph,
  .taste-link :deep(svg) {
    transition: none;
  }
}
</style>
