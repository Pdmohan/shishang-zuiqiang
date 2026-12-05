<template>
  <section class="flavor-profile reveal">
    <div class="flavor-copy">
      <p class="panel-kicker">Flavor map</p>
      <h2>这道菜的口味坐标</h2>
      <p>{{ description }}</p>

      <div class="flavor-tags" aria-label="口味关键词">
        <span v-for="tag in activeFlavors" :key="tag.label">
          <UIcon :name="tag.icon" size="13" />
          {{ tag.label }}
        </span>
      </div>
    </div>

    <div class="flavor-bars" aria-label="口味强度">
      <div v-for="flavor in flavors" :key="flavor.label" class="flavor-row">
        <span class="flavor-label">
          <UIcon :name="flavor.icon" size="14" />
          {{ flavor.label }}
        </span>
        <span class="flavor-track">
          <i :style="{ width: `${flavor.value}%` }" />
        </span>
        <em>{{ flavor.value }}</em>
      </div>
    </div>

    <aside class="rhythm-card">
      <span class="rhythm-kicker">Kitchen rhythm</span>
      <strong>{{ rhythm.title }}</strong>
      <p>{{ rhythm.note }}</p>
      <div class="rhythm-facts">
        <span>{{ servings }} 人份</span>
        <span>{{ difficultyText }}</span>
        <span>{{ time }} 分钟</span>
      </div>
    </aside>
  </section>
</template>

<script setup lang="ts">
const props = defineProps<{
  taste: string
  category: string
  time: number
  difficulty: string
  servings: number
}>()

interface FlavorMeter {
  label: string
  match: string
  icon: string
  offset: number
  value: number
}

const flavorConfigs = [
  { label: '甜', match: '甜', icon: 'i-ri-cake-3-line', offset: 0 },
  { label: '酸', match: '酸', icon: 'i-ri-contrast-drop-line', offset: 7 },
  { label: '辣', match: '辣', icon: 'i-ri-fire-line', offset: 3 },
  { label: '鲜', match: '鲜', icon: 'i-ri-sparkling-line', offset: 11 },
  { label: '咸香', match: '咸', icon: 'i-ri-restaurant-line', offset: 5 },
]

const flavors = computed<FlavorMeter[]>(() => flavorConfigs.map((flavor, index) => {
  const highlighted = props.taste.includes(flavor.match)
  const fallback = 14 + ((index * 13 + flavor.offset) % 19)

  return {
    ...flavor,
    value: highlighted ? 74 + ((index * 9 + flavor.offset) % 21) : fallback,
  }
}))

const activeFlavors = computed<FlavorMeter[]>(() => {
  const active = flavors.value.filter((flavor: FlavorMeter) => flavor.value >= 50)
  return active.length ? active : flavors.value.slice(0, 2)
})

const description = computed<string>(() => {
  const labels = activeFlavors.value.map((flavor: FlavorMeter) => flavor.label).join('、')
  return `从「${props.taste || '本味'}」出发，这道菜主要在${labels}之间找平衡，适合按自己的口味微调。`
})

const difficultyText = computed(() => ({
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}[props.difficulty] ?? props.difficulty))

const rhythm = computed(() => {
  if (props.time <= 15) {
    return {
      title: '十五分钟上桌',
      note: '先把配料切好，再开火，厨房里的节奏会从容很多。',
    }
  }

  if (props.time <= 30) {
    return {
      title: '半小时晚餐',
      note: '适合工作日晚餐，主菜和配菜可以同时推进。',
    }
  }

  if (props.time <= 60) {
    return {
      title: '一小时慢做',
      note: '留出一段不被打断的时间，让味道慢慢进到食材里。',
    }
  }

  return {
    title: '周末慢炖',
    note: '适合周末提前备好，等一锅香气把时间拉长。',
  }
})
</script>

<style scoped>
.flavor-profile {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(280px, 1.1fr) minmax(210px, 0.6fr);
  gap: 26px;
  align-items: center;
  margin-top: 22px;
  padding: 24px 26px;
  border: 1px solid var(--line);
  border-radius: 23px;
  background:
    radial-gradient(420px 220px at 0% 0%, var(--gold-soft), transparent 72%),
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

.flavor-copy h2 {
  margin: 0;
  font-size: 25px;
  letter-spacing: -0.035em;
}

.flavor-copy > p:not(.panel-kicker) {
  margin: 9px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.flavor-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 14px;
}

.flavor-tags span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 5px 9px;
  border: 1px solid color-mix(in srgb, var(--gold) 28%, var(--line));
  border-radius: 999px;
  background: var(--gold-soft);
  color: var(--gold);
  font-size: 12px;
}

.flavor-bars {
  display: grid;
  gap: 8px;
}

.flavor-row {
  display: grid;
  grid-template-columns: 62px minmax(0, 1fr) 25px;
  gap: 10px;
  align-items: center;
}

.flavor-label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--muted);
  font-size: 12px;
}

.flavor-label :deep(.iconify) {
  color: var(--gold);
}

.flavor-track {
  height: 6px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--line);
}

.flavor-track i {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--gold), var(--accent));
  transition: width 0.6s cubic-bezier(0.2, 0.7, 0.2, 1);
}

.flavor-row em {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  text-align: right;
}

.rhythm-card {
  padding: 17px;
  border: 1px solid var(--line);
  border-radius: 17px;
  background: var(--surface);
}

.rhythm-kicker {
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.rhythm-card strong {
  display: block;
  margin-top: 8px;
  font-size: 16px;
  letter-spacing: -0.02em;
}

.rhythm-card p {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.rhythm-facts {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 13px;
  padding-top: 11px;
  border-top: 1px solid var(--line);
}

.rhythm-facts span {
  padding: 4px 7px;
  border-radius: 999px;
  background: var(--surface-soft);
  color: var(--faint);
  font-size: 12px;
}

@media (max-width: 1050px) {
  .flavor-profile {
    grid-template-columns: 1fr 1.2fr;
  }

  .rhythm-card {
    grid-column: 1 / -1;
  }
}

@media (max-width: 700px) {
  .flavor-profile {
    grid-template-columns: 1fr;
    padding: 20px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .flavor-track i {
    transition: none;
  }
}
</style>
