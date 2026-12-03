<template>
  <section v-if="items.length" class="seasonal-harvest reveal">
    <div class="harvest-copy">
      <p class="panel-kicker">Four seasons pantry</p>
      <h2>顺着季节，逛一圈菜场</h2>
      <p>按春夏秋冬看看当下更值得买的食材，点一下就能查看挑选和储存建议。</p>

      <div class="season-tabs" role="group" aria-label="选择季节">
        <button
          v-for="season in seasons"
          :key="season.id"
          type="button"
          class="season-tab"
          :class="{ active: activeSeason === season.id }"
          :aria-pressed="activeSeason === season.id"
          @click="selectSeason(season.id)"
        >
          <UIcon :name="season.icon" size="15" />
          <span>{{ season.label }}</span>
          <em>{{ seasonCount(season.id) }}</em>
        </button>
      </div>

      <p class="season-note">{{ currentSeason.note }}</p>
    </div>

    <div class="harvest-board">
      <div class="harvest-head">
        <span>{{ currentSeason.label }}季食材</span>
        <button type="button" @click="refresh">
          <UIcon name="i-ri-shuffle-line" size="14" />
          换一批
        </button>
      </div>

      <TransitionGroup name="harvest-card" tag="div" class="harvest-grid">
        <NuxtLink
          v-for="item in picks"
          :key="item.id"
          :to="{ path: '/ingredients', query: { id: item.id } }"
          class="harvest-item"
        >
          <span class="harvest-icon">
            <UIcon :name="iconFor(item.category)" size="16" />
          </span>
          <div>
            <strong>{{ item.name }}</strong>
            <small>{{ categoryName(item.category) }} · {{ item.season }}</small>
          </div>
          <UIcon name="i-ri-arrow-right-up-line" size="14" class="harvest-open" />
        </NuxtLink>
      </TransitionGroup>

      <div class="harvest-foot">
        <span>{{ filtered.length }} 种当季或全年可买</span>
        <NuxtLink to="/ingredients">看看全部食材 →</NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
interface SeasonalIngredient {
  id: string
  name: string
  category: string
  season: string
}

const props = defineProps<{
  items: SeasonalIngredient[]
  categories: Array<{ id: string, name: string }>
}>()

const seasons = [
  {
    id: 'spring',
    label: '春',
    icon: 'i-ri-seedling-line',
    match: '春',
    note: '春日的菜场适合从嫩叶和清甜开始，买少量、吃新鲜。',
  },
  {
    id: 'summer',
    label: '夏',
    icon: 'i-ri-sun-line',
    match: '夏',
    note: '夏天多挑水分足、口感脆的食材，凉拌和快炒都轻松。',
  },
  {
    id: 'autumn',
    label: '秋',
    icon: 'i-ri-leaf-line',
    match: '秋',
    note: '秋天适合根茎、菌菇和带一点甜味的食材，慢慢炖一锅。',
  },
  {
    id: 'winter',
    label: '冬',
    icon: 'i-ri-moon-clear-line',
    match: '冬',
    note: '冬天可以多备耐放的根茎和暖汤食材，让厨房一直有热气。',
  },
]

function currentSeasonId(): string {
  const month = new Date().getMonth() + 1
  if (month >= 3 && month <= 5) return 'spring'
  if (month >= 6 && month <= 8) return 'summer'
  if (month >= 9 && month <= 11) return 'autumn'
  return 'winter'
}

const activeSeason = ref(currentSeasonId())
const seed = ref(0)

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

const currentSeason = computed(() =>
  seasons.find(season => season.id === activeSeason.value) ?? seasons[0]!,
)

const filtered = computed(() => {
  const seasonal = props.items.filter(item => item.season.includes(currentSeason.value.match))
  const yearRound = props.items.filter(item =>
    item.season.includes('全年') && !item.season.includes(currentSeason.value.match),
  )

  return [...seasonal, ...yearRound]
})

const picks = computed(() => {
  if (!filtered.value.length) return []

  const offset = (seed.value * 3) % filtered.value.length
  const ordered = [...filtered.value.slice(offset), ...filtered.value.slice(0, offset)]
  const picked: SeasonalIngredient[] = []
  const usedCategories = new Set<string>()

  for (const item of ordered) {
    if (usedCategories.has(item.category)) continue

    picked.push(item)
    usedCategories.add(item.category)
    if (picked.length === 6) return picked
  }

  for (const item of ordered) {
    if (picked.some(pickedItem => pickedItem.id === item.id)) continue

    picked.push(item)
    if (picked.length === 6) break
  }

  return picked
})

function seasonCount(id: string): number {
  const season = seasons.find(item => item.id === id)
  if (!season) return 0

  return props.items.filter(item =>
    item.season.includes(season.match) || item.season.includes('全年'),
  ).length
}

function selectSeason(id: string) {
  activeSeason.value = id
  seed.value = 0
}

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
.seasonal-harvest {
  display: grid;
  grid-template-columns: minmax(240px, 0.64fr) minmax(0, 1.36fr);
  gap: 28px;
  align-items: stretch;
  margin-bottom: 24px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(420px 240px at 0% 0%, var(--gold-soft), transparent 72%),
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

.harvest-copy h2 {
  margin: 0;
  font-size: 26px;
  letter-spacing: -0.035em;
}

.harvest-copy > p:not(.panel-kicker) {
  max-width: 420px;
  margin: 9px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.season-tabs {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 5px;
  margin-top: 20px;
}

.season-tab {
  display: grid;
  grid-template-columns: 15px auto;
  gap: 3px 5px;
  align-items: center;
  padding: 9px;
  border: 1px solid var(--line);
  border-radius: 11px;
  background: var(--surface);
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.season-tab:hover,
.season-tab.active {
  border-color: color-mix(in srgb, var(--gold) 52%, var(--line));
  background: color-mix(in srgb, var(--gold) 8%, var(--surface));
  color: var(--text);
  transform: translateY(-1px);
}

.season-tab :deep(.iconify) {
  color: var(--gold);
}

.season-tab em {
  grid-column: 2;
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
}

.season-tab.active span,
.season-tab.active em {
  color: var(--gold);
}

.season-note {
  margin: 14px 0 0;
  padding-top: 13px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 12px;
  line-height: 1.7;
}

.harvest-board {
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background: var(--surface);
}

.harvest-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 13px;
}

.harvest-head > span {
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.harvest-head button {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.harvest-head button:hover {
  color: var(--gold);
}

.harvest-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 7px;
}

.harvest-item {
  display: grid;
  grid-template-columns: 30px minmax(0, 1fr) 14px;
  gap: 9px;
  align-items: center;
  min-width: 0;
  padding: 11px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--surface-soft);
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.harvest-item:hover {
  border-color: color-mix(in srgb, var(--gold) 50%, var(--line));
  background: var(--surface-hover);
  transform: translateY(-2px);
}

.harvest-icon {
  display: grid;
  width: 30px;
  height: 30px;
  place-items: center;
  border-radius: 9px;
  background: var(--gold-soft);
  color: var(--gold);
}

.harvest-item strong {
  display: block;
  overflow: hidden;
  font-size: 13px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.harvest-item small {
  display: block;
  margin-top: 2px;
  overflow: hidden;
  color: var(--faint);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.harvest-open {
  color: var(--faint);
}

.harvest-foot {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-top: auto;
  padding-top: 13px;
  color: var(--faint);
  font-size: 12px;
}

.harvest-foot a {
  color: var(--accent);
  text-decoration: none;
}

.harvest-card-enter-active,
.harvest-card-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.harvest-card-enter-from,
.harvest-card-leave-to {
  opacity: 0;
  transform: translateY(6px);
}

@media (max-width: 900px) {
  .seasonal-harvest {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .seasonal-harvest {
    padding: 18px;
  }

  .harvest-grid {
    grid-template-columns: 1fr;
  }

  .harvest-foot {
    flex-direction: column;
    gap: 5px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .season-tab,
  .harvest-item,
  .harvest-card-enter-active,
  .harvest-card-leave-active {
    transition: none;
  }
}
</style>
