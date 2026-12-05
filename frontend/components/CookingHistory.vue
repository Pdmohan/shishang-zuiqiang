<template>
  <section class="cooking-history reveal">
    <div class="history-head">
      <div>
        <p class="panel-kicker">Cooking log</p>
        <h2>最近做过</h2>
        <p>每次完成做饭模式都会留下记录，慢慢长成你的厨房档案。</p>
      </div>
      <div class="history-stats">
        <span><strong>{{ totalCooks }}</strong> 次开火</span>
        <span><strong>{{ uniqueRecipes }}</strong> 道菜</span>
      </div>
    </div>

    <div v-if="!recentRecords.length" class="history-empty">
      <UIcon name="i-ri-fire-line" size="22" />
      <div>
        <strong>还没有做饭记录</strong>
        <p>打开任意菜谱，进入做饭模式并完成，就会记录在这里。</p>
      </div>
      <NuxtLink to="/recipes">去找一道菜 →</NuxtLink>
    </div>

    <div v-else class="history-grid">
      <NuxtLink
        v-for="record in recentRecords"
        :key="record.id"
        :to="`/recipes/${record.recipeId}`"
        class="history-item"
      >
        <span class="history-icon">
          <UIcon name="i-ri-restaurant-2-line" size="17" />
        </span>
        <div>
          <strong>{{ record.name }}</strong>
          <small>{{ record.categoryName || '菜谱' }} · {{ record.servings }} 人份</small>
        </div>
        <time :datetime="record.cookedAt">{{ timeText(record.cookedAt) }}</time>
      </NuxtLink>
    </div>
  </section>
</template>

<script setup lang="ts">
const { recentRecords, totalCooks, uniqueRecipes } = useCookingHistory()

function timeText(value: string): string {
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return ''

  const diffMinutes = Math.floor((Date.now() - date.getTime()) / 60000)
  if (diffMinutes < 1) return '刚刚'
  if (diffMinutes < 60) return `${diffMinutes} 分钟前`
  if (diffMinutes < 1440) return `${Math.floor(diffMinutes / 60)} 小时前`
  if (diffMinutes < 10080) return `${Math.floor(diffMinutes / 1440)} 天前`

  return new Intl.DateTimeFormat('zh-CN', { month: 'short', day: 'numeric' }).format(date)
}
</script>

<style scoped>
.cooking-history {
  margin-top: 24px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(380px 220px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.history-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 16px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.history-head h2 {
  margin: 0;
  font-size: 25px;
  letter-spacing: -0.035em;
}

.history-head p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.history-stats {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 18px;
  color: var(--faint);
  font-size: 12px;
}

.history-stats strong {
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 16px;
  font-style: italic;
  font-weight: 400;
}

.history-empty {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 14px;
  padding: 18px;
  border: 1px dashed var(--line-strong);
  border-radius: 16px;
  color: var(--muted);
}

.history-empty > :deep(.iconify) {
  color: var(--gold);
}

.history-empty strong {
  color: var(--text);
  font-size: 13px;
}

.history-empty p {
  margin: 4px 0 0;
  font-size: 12px;
}

.history-empty a {
  margin-left: auto;
  color: var(--accent);
  font-size: 12px;
  text-decoration: none;
}

.history-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 7px;
}

.history-item {
  display: grid;
  grid-template-columns: 34px minmax(0, 1fr) auto;
  gap: 9px;
  align-items: center;
  min-width: 0;
  padding: 11px;
  border: 1px solid var(--line);
  border-radius: 13px;
  background: var(--surface);
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.history-item:hover {
  border-color: color-mix(in srgb, var(--gold) 48%, var(--line));
  background: var(--surface-hover);
  transform: translateY(-2px);
}

.history-icon {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border-radius: 10px;
  background: var(--gold-soft);
  color: var(--gold);
}

.history-item strong {
  display: block;
  overflow: hidden;
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.history-item small {
  display: block;
  margin-top: 3px;
  color: var(--faint);
  font-size: 12px;
}

.history-item time {
  color: var(--faint);
  font-size: 12px;
  white-space: nowrap;
}

@media (max-width: 760px) {
  .history-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .cooking-history {
    padding: 18px;
  }

  .history-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 10px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .history-item {
    transition: none;
  }
}
</style>
