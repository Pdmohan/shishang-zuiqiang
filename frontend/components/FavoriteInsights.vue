<template>
  <section class="favorite-insights reveal">
    <div class="insight-copy">
      <p class="panel-kicker">Collection pulse</p>
      <h2>你的收藏画像</h2>
      <p class="insight-lead">看看最近偏爱的菜系，或者直接从收藏里抽一道。</p>

      <div class="insight-facts">
        <div>
          <strong>{{ favorites.length }}</strong>
          <span>道收藏</span>
        </div>
        <div>
          <strong>{{ categoryStats.length }}</strong>
          <span>个分类</span>
        </div>
        <div>
          <strong>{{ quickest?.time ?? '—' }}</strong>
          <span>分钟最快</span>
        </div>
      </div>

      <div class="insight-actions">
        <button type="button" class="lucky-button" @click="openRandom">
          <UIcon name="i-ri-shuffle-line" size="16" />
          今晚吃这道
        </button>
        <NuxtLink v-if="quickest" :to="`/recipes/${quickest.id}`" class="quickest-link">
          快手首选：{{ quickest.name }}
        </NuxtLink>
      </div>
    </div>

    <div class="insight-bars">
      <p class="bars-title">收藏分类分布</p>
      <div v-for="stat in categoryStats" :key="stat.name" class="bar-row">
        <div class="bar-label">
          <span>{{ stat.name }}</span>
          <em>{{ stat.count }}</em>
        </div>
        <span class="bar-track">
          <i :style="{ width: `${stat.width}%` }" />
        </span>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { FavoriteRecipe } from '~/composables/useFavorites'

const props = defineProps<{
  favorites: FavoriteRecipe[]
}>()

const router = useRouter()

const categoryStats = computed(() => {
  const counts = new Map<string, number>()

  props.favorites.forEach((recipe) => {
    const name = recipe.categoryName || '其他'
    counts.set(name, (counts.get(name) ?? 0) + 1)
  })

  const max = Math.max(1, ...counts.values())

  return [...counts.entries()]
    .map(([name, count]) => ({
      name,
      count,
      width: Math.max(10, Math.round((count / max) * 100)),
    }))
    .sort((a, b) => b.count - a.count)
})

const quickest = computed(() =>
  props.favorites.reduce<FavoriteRecipe | null>(
    (fastest, recipe) => (!fastest || recipe.time < fastest.time ? recipe : fastest),
    null,
  ),
)

function openRandom() {
  if (!props.favorites.length) return

  const recipe = props.favorites[Math.floor(Math.random() * props.favorites.length)]
  if (recipe) router.push(`/recipes/${recipe.id}`)
}
</script>

<style scoped>
.favorite-insights {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(280px, 1.1fr);
  gap: 34px;
  margin-bottom: 26px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(340px 220px at 0% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.insight-copy h2 {
  margin: 0;
  font-size: 28px;
  letter-spacing: -0.035em;
}

.insight-lead {
  margin: 9px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.insight-facts {
  display: flex;
  flex-wrap: wrap;
  gap: 18px 30px;
  margin-top: 22px;
}

.insight-facts div {
  display: flex;
  align-items: baseline;
  gap: 6px;
}

.insight-facts strong {
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 26px;
  font-style: italic;
  font-weight: 400;
}

.insight-facts span {
  color: var(--faint);
  font-size: 11px;
}

.insight-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
  margin-top: 20px;
}

.lucky-button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 36px;
  padding: 0 13px;
  border: 1px solid var(--gold);
  border-radius: 999px;
  background: var(--gold-soft);
  color: var(--gold);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.2s ease;
}

.lucky-button:hover {
  background: color-mix(in srgb, var(--gold) 15%, transparent);
  transform: translateY(-1px);
}

.quickest-link {
  color: var(--muted);
  font-size: 11px;
  text-decoration: none;
  transition: color 0.2s ease;
}

.quickest-link:hover {
  color: var(--accent);
}

.insight-bars {
  padding-left: 32px;
  border-left: 1px solid var(--line);
}

.bars-title {
  margin: 0 0 18px;
  color: var(--faint);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.bar-row + .bar-row {
  margin-top: 14px;
}

.bar-label {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 6px;
  color: var(--muted);
  font-size: 11px;
}

.bar-label em {
  color: var(--faint);
  font-style: normal;
}

.bar-track {
  display: block;
  height: 5px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--line);
}

.bar-track i {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--gold), var(--accent));
  transition: width 0.6s cubic-bezier(0.2, 0.7, 0.2, 1);
}

@media (max-width: 760px) {
  .favorite-insights {
    grid-template-columns: 1fr;
    gap: 24px;
  }

  .insight-bars {
    padding: 20px 0 0;
    border-top: 1px solid var(--line);
    border-left: 0;
  }
}

@media (max-width: 560px) {
  .favorite-insights {
    padding: 18px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .bar-track i,
  .lucky-button {
    transition: none;
  }
}
</style>
