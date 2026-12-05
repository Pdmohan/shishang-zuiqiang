<template>
  <section class="weekly-rankings reveal">
    <div class="ranking-head">
      <div>
        <p class="panel-kicker">Weekly pulse</p>
        <h2>本周餐桌风向</h2>
        <p>{{ fallback ? '还没有形成人气榜，先看看本周编辑推荐。' : '按收藏、浏览和真实评价综合排序。' }}</p>
      </div>
      <span class="ranking-week">{{ weekLabel }}</span>
    </div>

    <div v-if="pending" class="ranking-state">正在整理本周榜单…</div>
    <div v-else-if="!rankings.length" class="ranking-state">榜单暂时无法读取。</div>

    <div v-else class="ranking-list">
      <NuxtLink
        v-for="(item, index) in rankings.slice(0, 5)"
        :key="item.id"
        :to="`/recipes/${item.id}`"
        class="ranking-row"
      >
        <span class="ranking-no" :class="{ top: index < 3 }">{{ String(index + 1).padStart(2, '0') }}</span>
        <div>
          <span class="ranking-category">{{ item.categoryName }}</span>
          <strong>{{ item.name }}</strong>
        </div>
        <div class="ranking-stats">
          <span>{{ item.favorites }} 收藏</span>
          <span>{{ item.reviews }} 评价</span>
          <span>{{ item.views }} 浏览</span>
        </div>
        <span class="ranking-score">{{ item.score }}</span>
        <UIcon name="i-ri-arrow-right-up-line" size="15" />
      </NuxtLink>
    </div>
  </section>
</template>

<script setup lang="ts">
interface RankingItem {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
  score: number
  favorites: number
  reviews: number
  rating: number
  views: number
}

interface RankingResponse {
  status: string
  fallback: boolean
  data: RankingItem[]
}

const config = useRuntimeConfig()
const { data, pending } = await useAsyncData(
  'weekly-rankings',
  () => $fetch<RankingResponse>(`${config.public.apiBase}/api/rankings.php`).catch(() => ({
    status: 'error',
    fallback: true,
    data: [],
  })),
)

const rankings = computed(() => data.value?.data ?? [])
const fallback = computed(() => data.value?.fallback ?? true)
const weekLabel = new Intl.DateTimeFormat('zh-CN', { month: 'short', day: 'numeric' }).format(new Date())
</script>

<style scoped>
.weekly-rankings {
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(320px 200px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.ranking-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 15px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.ranking-head h2 {
  margin: 0;
  font-size: 24px;
  letter-spacing: -0.035em;
}

.ranking-head p:not(.panel-kicker) {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.ranking-week {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
}

.ranking-state {
  padding: 20px 0;
  color: var(--faint);
  font-size: 12px;
}

.ranking-list {
  display: grid;
  gap: 4px;
}

.ranking-row {
  display: grid;
  grid-template-columns: 30px minmax(0, 1fr) auto 42px 15px;
  gap: 10px;
  align-items: center;
  min-width: 0;
  padding: 9px 8px;
  border: 1px solid transparent;
  border-radius: 11px;
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.ranking-row:hover {
  border-color: color-mix(in srgb, var(--gold) 38%, var(--line));
  background: var(--surface);
  transform: translateX(2px);
}

.ranking-no {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 14px;
  font-style: italic;
}

.ranking-no.top {
  color: var(--gold);
}

.ranking-category {
  display: block;
  color: var(--faint);
  font-size: 12px;
}

.ranking-row strong {
  display: block;
  overflow: hidden;
  margin-top: 2px;
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ranking-stats {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  color: var(--faint);
  font-size: 12px;
}

.ranking-score {
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  text-align: right;
}

.ranking-row :deep(.iconify) {
  color: var(--faint);
}

@media (max-width: 680px) {
  .ranking-row {
    grid-template-columns: 25px minmax(0, 1fr) 35px 15px;
  }

  .ranking-stats {
    display: none;
  }
}

@media (max-width: 560px) {
  .weekly-rankings {
    padding: 18px;
  }

  .ranking-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 6px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .ranking-row {
    transition: none;
  }
}
</style>
