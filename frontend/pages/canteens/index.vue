<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell canteens-main">
      <PageHero
        eyebrow="Campus canteens"
        title="食堂窗口"
        lead="营业时间、人均预算、排队时间和招牌菜都放在一张卡片里。先看现在适合去哪一层，再决定吃什么。"
        icon="i-ri-store-3-line"
        :stats="[
          { value: canteens.length, label: '个食堂' },
          { value: windows.length, label: '个窗口' },
          { value: nowRecommendations.length, label: '个现在推荐' },
        ]"
      />

      <section class="now-band reveal">
        <div class="now-copy">
          <p class="panel-kicker">Right now</p>
          <h2>{{ mealNow }}，现在适合去</h2>
          <p>根据营业时间、推荐时段和当前排队情况，先给三个不费脑子的选择。</p>
        </div>
        <div class="now-list">
          <NuxtLink
            v-for="item in nowRecommendations"
            :key="item.id"
            :to="{ path: '/canteens', query: { window: item.id } }"
            class="now-item"
            :style="{ '--tone': canteenTone(item.canteenId) }"
          >
            <span>{{ item.canteenName }} · {{ item.floor }}</span>
            <strong>{{ item.name }}</strong>
            <small>{{ item.price }} · 排队约 {{ item.queueMinutes }} 分钟</small>
          </NuxtLink>
        </div>
      </section>

      <section class="canteen-strip reveal">
        <article
          v-for="canteen in canteens"
          :key="canteen.id"
          class="canteen-card"
          :style="{ '--tone': canteen.tone }"
        >
          <span class="canteen-mark">{{ canteen.name.slice(0, 1) }}</span>
          <div>
            <strong>{{ canteen.name }}</strong>
            <small>{{ canteen.location }} · {{ canteen.hours }}</small>
            <p>{{ canteen.description }}</p>
          </div>
          <span>{{ windowCount(canteen.id) }} 个窗口</span>
        </article>
      </section>

      <section class="window-browser reveal">
        <div class="browser-head">
          <div>
            <p class="panel-kicker">Window guide</p>
            <h2>按今天的需要挑一个窗口</h2>
          </div>
          <span>{{ filteredWindows.length }} 个结果</span>
        </div>

        <div class="filters">
          <div class="filter-group">
            <span>食堂</span>
            <button type="button" :class="{ active: canteenFilter === '' }" @click="canteenFilter = ''">全部</button>
            <button
              v-for="canteen in canteens"
              :key="canteen.id"
              type="button"
              :class="{ active: canteenFilter === canteen.id }"
              @click="canteenFilter = canteen.id"
            >
              {{ canteen.name }}
            </button>
          </div>
          <div class="filter-group">
            <span>预算</span>
            <button type="button" :class="{ active: budgetFilter === '' }" @click="budgetFilter = ''">不限</button>
            <button type="button" :class="{ active: budgetFilter === 'low' }" @click="budgetFilter = 'low'">¥10 内</button>
            <button type="button" :class="{ active: budgetFilter === 'mid' }" @click="budgetFilter = 'mid'">¥10–20</button>
            <button type="button" :class="{ active: budgetFilter === 'high' }" @click="budgetFilter = 'high'">¥20+</button>
          </div>
          <div class="filter-group">
            <span>排队</span>
            <button type="button" :class="{ active: crowdFilter === '' }" @click="crowdFilter = ''">不限</button>
            <button type="button" :class="{ active: crowdFilter === 'low' }" @click="crowdFilter = 'low'">人少</button>
            <button type="button" :class="{ active: crowdFilter === 'medium' }" @click="crowdFilter = 'medium'">适中</button>
            <button type="button" :class="{ active: crowdFilter === 'high' }" @click="crowdFilter = 'high'">热闹</button>
          </div>
        </div>

        <div v-if="pending" class="window-state">正在读取食堂信息…</div>
        <div v-else-if="error" class="window-state">食堂信息暂时无法读取。</div>
        <div v-else-if="!filteredWindows.length" class="window-state">没有符合当前条件的窗口。</div>

        <div v-else class="window-grid">
          <article
            v-for="item in filteredWindows"
            :id="`window-${item.id}`"
            :key="item.id"
            class="window-card"
            :class="{ highlighted: activeWindowId === item.id }"
            :style="{ '--tone': canteenTone(item.canteenId) }"
          >
            <header>
              <div>
                <span>{{ item.canteenName }} · {{ item.floor }}</span>
                <h3>{{ item.name }}</h3>
              </div>
              <span class="crowd-pill" :class="item.crowd">{{ crowdText(item.crowd) }}</span>
            </header>

            <p>{{ item.description }}</p>

            <div class="window-facts">
              <span><UIcon name="i-ri-time-line" size="13" />{{ item.hours }}</span>
              <span><UIcon name="i-ri-money-cny-circle-line" size="13" />{{ item.price }}</span>
              <span><UIcon name="i-ri-group-line" size="13" />约 {{ item.queueMinutes }} 分钟</span>
            </div>

            <div class="signature-list">
              <span>招牌</span>
              <NuxtLink
                v-for="dish in item.signatureDishes.slice(0, 3)"
                :key="dish"
                :to="{ path: '/recipes', query: { q: dish } }"
              >
                {{ dish }}
              </NuxtLink>
            </div>

            <footer>
              <div class="tag-row">
                <span v-for="tag in item.tags.slice(0, 3)" :key="tag">{{ tag }}</span>
              </div>
              <NuxtLink :to="{ path: '/recipes', query: { q: item.signatureDishes[0] } }">
                去找这道菜
                <UIcon name="i-ri-arrow-right-line" size="13" />
              </NuxtLink>
            </footer>
          </article>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
interface Canteen {
  id: string
  name: string
  location: string
  hours: string
  tone: string
  description: string
}

interface CanteenWindow {
  id: string
  name: string
  canteenId: string
  canteenName: string
  floor: string
  hours: string
  price: string
  priceLevel: number
  crowd: 'low' | 'medium' | 'high'
  queueMinutes: number
  signatureDishes: string[]
  tags: string[]
  recommendedFor: string[]
  description: string
}

interface CanteenResponse {
  status: string
  canteens: Canteen[]
  data: CanteenWindow[]
}

const config = useRuntimeConfig()
const { fetchCanteenList } = useCatalogFallback()
const route = useRoute()
const canteenFilter = ref('')
const budgetFilter = ref('')
const crowdFilter = ref('')
const currentHour = ref(12)
const activeWindowId = computed(() => typeof route.query.window === 'string' ? route.query.window : '')

const { data, pending, error } = await useAsyncData(
  'canteens',
  () => fetchCanteenList<CanteenResponse>(),
)

const canteens = computed<Canteen[]>(() => data.value?.canteens ?? [])
const windows = computed<CanteenWindow[]>(() => data.value?.data ?? [])

const mealNow = computed(() => {
  if (currentHour.value < 10) return '早餐'
  if (currentHour.value < 14) return '午餐'
  if (currentHour.value < 17) return '下午茶'
  if (currentHour.value < 21) return '晚餐'
  return '夜宵'
})

const nowRecommendations = computed(() => {
  const preferred = windows.value
    .filter((item: CanteenWindow) => item.recommendedFor.includes(mealNow.value))
    .sort((a: CanteenWindow, b: CanteenWindow) => a.queueMinutes - b.queueMinutes)
  const preferredIds = new Set(preferred.map((item: CanteenWindow) => item.id))
  const fillers = windows.value
    .filter((item: CanteenWindow) => !preferredIds.has(item.id))
    .sort((a: CanteenWindow, b: CanteenWindow) => a.queueMinutes - b.queueMinutes)

  return [...preferred, ...fillers].slice(0, 3)
})

const filteredWindows = computed(() => windows.value.filter((item: CanteenWindow) => {
  const budgetOk = budgetFilter.value === ''
    || (budgetFilter.value === 'low' && item.priceLevel <= 1)
    || (budgetFilter.value === 'mid' && item.priceLevel === 2)
    || (budgetFilter.value === 'high' && item.priceLevel >= 3)

  return (canteenFilter.value === '' || item.canteenId === canteenFilter.value)
    && (crowdFilter.value === '' || item.crowd === crowdFilter.value)
    && budgetOk
}))

function canteenTone(id: string): string {
  return canteens.value.find((canteen: Canteen) => canteen.id === id)?.tone ?? 'var(--accent)'
}

function windowCount(canteenId: string): number {
  return windows.value.filter((item: CanteenWindow) => item.canteenId === canteenId).length
}

function crowdText(crowd: string): string {
  if (crowd === 'low') return '现在人少'
  if (crowd === 'high') return '饭点热闹'
  return '排队适中'
}

onMounted(() => {
  currentHour.value = new Date().getHours()

  if (activeWindowId.value) {
    document.getElementById(`window-${activeWindowId.value}`)?.scrollIntoView({
      behavior: 'smooth',
      block: 'center',
    })
  }
})

watch(activeWindowId, (id: string) => {
  if (!id) return

  nextTick(() => {
    document.getElementById(`window-${id}`)?.scrollIntoView({
      behavior: 'smooth',
      block: 'center',
    })
  })
})

useHead({ title: '食堂窗口 · 食上最强' })
</script>

<style scoped>
.canteens-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.now-band {
  display: grid;
  grid-template-columns: minmax(220px, 0.55fr) minmax(0, 1.45fr);
  gap: 24px;
  align-items: center;
  margin-bottom: 18px;
  padding: 22px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(360px 200px at 0% 0%, var(--gold-soft), transparent 72%),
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

.now-copy h2 {
  margin: 0;
  font-size: 25px;
  letter-spacing: -0.035em;
}

.now-copy p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.now-list {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 6px;
}

.now-item {
  display: flex;
  flex-direction: column;
  min-height: 105px;
  padding: 12px;
  border: 1px solid color-mix(in srgb, var(--tone) 26%, var(--line));
  border-radius: 13px;
  background: color-mix(in srgb, var(--tone) 6%, var(--surface));
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.2s ease, transform 0.2s ease;
}

.now-item:hover {
  border-color: var(--tone);
  transform: translateY(-2px);
}

.now-item > span {
  color: var(--faint);
  font-size: 12px;
}

.now-item strong {
  margin-top: 10px;
  font-size: 14px;
}

.now-item small {
  margin-top: auto;
  color: var(--muted);
  font-size: 12px;
}

.canteen-strip {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
  margin-bottom: 18px;
}

.canteen-card {
  display: grid;
  grid-template-columns: 36px minmax(0, 1fr) auto;
  gap: 10px;
  align-items: center;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background:
    radial-gradient(180px 100px at 100% 0%, color-mix(in srgb, var(--tone) 10%, transparent), transparent 72%),
    var(--surface-soft);
}

.canteen-mark {
  display: grid;
  width: 36px;
  height: 36px;
  place-items: center;
  border-radius: 11px;
  background: color-mix(in srgb, var(--tone) 14%, transparent);
  color: var(--tone);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 17px;
  font-style: italic;
}

.canteen-card strong {
  display: block;
  font-size: 13px;
}

.canteen-card small {
  display: block;
  margin-top: 2px;
  color: var(--faint);
  font-size: 12px;
}

.canteen-card p {
  display: none;
  margin: 5px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.canteen-card > span:last-child {
  color: var(--faint);
  font-size: 12px;
  white-space: nowrap;
}

.window-browser {
  padding: 22px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background: var(--surface-soft);
}

.browser-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 14px;
}

.browser-head h2 {
  margin: 0;
  font-size: 24px;
  letter-spacing: -0.03em;
}

.browser-head > span {
  color: var(--faint);
  font-size: 12px;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 16px;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 13px;
  background: var(--surface);
}

.filter-group {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px;
}

.filter-group > span {
  margin-right: 3px;
  color: var(--faint);
  font-size: 12px;
}

.filter-group button {
  padding: 4px 7px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--faint);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.filter-group button.active {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 8%, transparent);
  color: var(--accent);
}

.window-state {
  padding: 30px;
  border: 1px dashed var(--line-strong);
  border-radius: 14px;
  color: var(--faint);
  font-size: 12px;
  text-align: center;
}

.window-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 9px;
}

.window-card {
  display: flex;
  flex-direction: column;
  padding: 17px;
  border: 1px solid var(--line);
  border-radius: 17px;
  background:
    radial-gradient(220px 140px at 100% 0%, color-mix(in srgb, var(--tone) 9%, transparent), transparent 72%),
    var(--surface-soft);
  transition: border-color 0.25s ease, box-shadow 0.25s ease;
}

.window-card.highlighted {
  border-color: var(--tone);
  box-shadow: 0 0 0 2px color-mix(in srgb, var(--tone) 16%, transparent);
}

.window-card header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
}

.window-card header span:first-child {
  color: var(--faint);
  font-size: 12px;
}

.window-card h3 {
  margin: 4px 0 0;
  font-size: 22px;
  letter-spacing: -0.03em;
}

.crowd-pill {
  flex: none;
  padding: 4px 7px;
  border-radius: 999px;
  font-size: 12px;
}

.crowd-pill.low {
  background: color-mix(in srgb, var(--accent) 12%, transparent);
  color: var(--accent);
}

.crowd-pill.medium {
  background: var(--gold-soft);
  color: var(--gold);
}

.crowd-pill.high {
  background: color-mix(in srgb, #e8855f 12%, transparent);
  color: #e8855f;
}

.window-card > p {
  margin: 11px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.window-facts {
  display: flex;
  flex-wrap: wrap;
  gap: 7px 13px;
  margin-top: 13px;
  padding-top: 11px;
  border-top: 1px solid var(--line);
}

.window-facts span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--faint);
  font-size: 12px;
}

.signature-list {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px;
  margin-top: 11px;
}

.signature-list > span {
  color: var(--faint);
  font-size: 12px;
}

.signature-list a {
  padding: 4px 7px;
  border: 1px solid var(--line);
  border-radius: 999px;
  color: var(--muted);
  font-size: 12px;
  text-decoration: none;
}

.signature-list a:hover {
  border-color: var(--tone);
  color: var(--tone);
}

.window-card footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: auto;
  padding-top: 13px;
}

.tag-row {
  display: flex;
  flex-wrap: wrap;
  gap: 3px;
}

.tag-row span {
  padding: 3px 6px;
  border-radius: 999px;
  background: var(--surface);
  color: var(--faint);
  font-size: 12px;
}

.window-card footer a {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  color: var(--tone);
  font-size: 12px;
  text-decoration: none;
  white-space: nowrap;
}

@media (max-width: 1000px) {
  .now-band {
    grid-template-columns: 1fr;
  }

  .canteen-strip {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 760px) {
  .window-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .canteens-main {
    padding-bottom: 80px;
  }

  .now-band,
  .window-browser {
    padding: 16px;
  }

  .now-list {
    grid-template-columns: 1fr;
  }

  .browser-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 6px;
  }
}
</style>
