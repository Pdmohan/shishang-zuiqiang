<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell fridge-main">
      <PageHero
        eyebrow="Fridge mode"
        title="冰箱里有什么，就做什么"
        lead="勾选现在手头有的食材，系统会按主料匹配度找出能做的菜，并告诉你还差哪几样。"
        icon="i-ri-fridge-line"
        :stats="[
          { value: selectedIds.length, label: '样在手' },
          { value: results.length, label: '道可做' },
          { value: quickIngredients.length, label: '个常用' },
        ]"
      />

      <div class="fridge-layout">
        <aside class="fridge-panel reveal">
          <div class="panel-head">
            <div>
              <p class="panel-kicker">My fridge</p>
              <h2>选一选现有食材</h2>
            </div>
            <button v-if="selectedIds.length" type="button" @click="clearSelection">清空</button>
          </div>

          <div class="selected-box">
            <span class="selected-label">已选 {{ selectedIds.length }} 样</span>
            <div v-if="selectedIngredients.length" class="selected-chips">
              <button
                v-for="item in selectedIngredients"
                :key="item.id"
                type="button"
                @click="toggleIngredient(item.id)"
              >
                {{ item.name }}
                <UIcon name="i-ri-close-line" size="12" />
              </button>
            </div>
            <p v-else>先勾几样食材，结果会自动出现。</p>
          </div>

          <div class="quick-row">
            <span>常用食材</span>
            <div>
              <button
                v-for="item in quickIngredients"
                :key="item.id"
                type="button"
                :class="{ active: isSelected(item.id) }"
                @click="toggleIngredient(item.id)"
              >
                {{ item.name }}
              </button>
            </div>
          </div>

          <label class="fridge-search">
            <UIcon name="i-ri-search-line" size="16" />
            <input v-model.trim="keyword" type="search" placeholder="搜索食材">
          </label>

          <div class="category-row">
            <button type="button" :class="{ active: category === '' }" @click="category = ''">全部</button>
            <button
              v-for="item in categories"
              :key="item.id"
              type="button"
              :class="{ active: category === item.id }"
              @click="category = item.id"
            >
              {{ item.name }}
            </button>
          </div>

          <div class="ingredient-grid">
            <button
              v-for="item in filteredIngredients"
              :key="item.id"
              type="button"
              class="ingredient-chip"
              :class="{ active: isSelected(item.id) }"
              :aria-pressed="isSelected(item.id)"
              @click="toggleIngredient(item.id)"
            >
              <UIcon :name="iconFor(item.category)" size="14" />
              {{ item.name }}
              <UIcon :name="isSelected(item.id) ? 'i-ri-check-line' : 'i-ri-add-line'" size="12" />
            </button>
          </div>
        </aside>

        <section class="fridge-results" aria-live="polite">
          <div class="results-head">
            <div>
              <p class="panel-kicker">What can I cook</p>
              <h2>{{ selectedIds.length ? '现在能做的菜' : '等你的冰箱清单' }}</h2>
            </div>
            <span v-if="results.length">按匹配度排序</span>
          </div>

          <div v-if="!selectedIds.length" class="results-empty">
            <span class="empty-icon"><UIcon name="i-ri-fridge-line" size="28" /></span>
            <h3>先从冰箱里拿几样出来</h3>
            <p>只要有一样主料匹配，我们就会给出能做的菜和缺少的食材。</p>
            <div>
              <button
                v-for="item in quickIngredients.slice(0, 5)"
                :key="item.id"
                type="button"
                @click="toggleIngredient(item.id)"
              >
                {{ item.name }}
              </button>
            </div>
          </div>

          <div v-else-if="loading" class="results-empty">
            <span class="empty-icon"><UIcon name="i-ri-loader-4-line" size="28" /></span>
            <h3>正在翻菜谱库…</h3>
          </div>

          <div v-else-if="error" class="results-empty">
            <span class="empty-icon"><UIcon name="i-ri-cloud-off-line" size="28" /></span>
            <h3>匹配暂时不可用</h3>
            <p>请确认后端已启动，或者稍后再试。</p>
          </div>

          <div v-else-if="!results.length" class="results-empty">
            <span class="empty-icon"><UIcon name="i-ri-emotion-sad-line" size="28" /></span>
            <h3>暂时没找到能做的菜</h3>
            <p>再加一样主料试试，比如鸡蛋、番茄、土豆或豆腐。</p>
          </div>

          <div v-else class="result-grid">
            <article
              v-for="item in results"
              :key="item.id"
              class="result-card reveal"
              :style="recipeToneStyle(item.category)"
            >
              <div class="card-top">
                <span class="coverage-ring" :style="{ '--coverage': `${item.coverage * 3.6}deg` }">
                  <strong>{{ item.coverage }}%</strong>
                </span>
                <div>
                  <span class="card-category">{{ item.categoryName }}</span>
                  <h3>{{ item.name }}</h3>
                  <p>{{ item.time }} 分钟 · {{ item.taste }}</p>
                </div>
              </div>

              <p class="card-summary">{{ item.summary }}</p>

              <div class="match-block">
                <span>已有 {{ item.matchedCount }} 样</span>
                <div class="match-chips">
                  <span v-for="ingredient in item.matched.slice(0, 4)" :key="ingredient.id">
                    {{ ingredient.name }}
                  </span>
                </div>
              </div>

              <div class="missing-block" :class="{ ready: !item.missing.length }">
                <UIcon :name="item.missing.length ? 'i-ri-shopping-basket-line' : 'i-ri-check-double-line'" size="14" />
                <template v-if="item.missing.length">
                  还差 {{ item.missing.length }} 样：
                  {{ missingNames(item) }}
                  <span v-if="item.missing.length > 3">…</span>
                </template>
                <template v-else>食材已经齐了，可以直接开做</template>
              </div>

              <NuxtLink :to="`/recipes/${item.id}`" class="result-link">
                看这道菜
                <UIcon name="i-ri-arrow-right-line" size="14" />
              </NuxtLink>
            </article>
          </div>
        </section>
      </div>
    </main>
  </div>
</template>

<script setup lang="ts">
import { recipeToneStyle } from '~/utils/recipeTheme'

interface Category {
  id: string
  name: string
}

interface IngredientItem {
  id: string
  name: string
  category: string
  season: string
}

interface IngredientList {
  status: string
  categories: Category[]
  data: IngredientItem[]
}

interface FridgeIngredient {
  id: string
  name: string
  amount: string
  role: string
}

interface FridgeRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
  summary: string
  matched: FridgeIngredient[]
  missing: FridgeIngredient[]
  matchedCount: number
  totalCount: number
  coverage: number
}

interface FridgeResponse {
  status: string
  data: FridgeRecipe[]
}

const config = useRuntimeConfig()
const category = ref('')
const keyword = ref('')
const selectedIds = ref<string[]>([])
const results = ref<FridgeRecipe[]>([])
const loading = ref(false)
const error = ref(false)
const storageKey = 'shishang-zuiqiang:fridge:v1'
let requestSequence = 0

const { data } = await useAsyncData(
  'fridge-ingredients',
  () => $fetch<IngredientList>(`${config.public.apiBase}/api/ingredients.php`),
)

const categories = computed<Category[]>(() => data.value?.categories ?? [])
const ingredients = computed<IngredientItem[]>(() => data.value?.data ?? [])

const quickIds = ['fanqie', 'jidan', 'tudou', 'qingjiao', 'doufu', 'xianggu', 'jitui', 'mian', 'dacong', 'suan']

const quickIngredients = computed(() => quickIds
  .map((id: string) => ingredients.value.find((item: IngredientItem) => item.id === id))
  .filter((item): item is IngredientItem => Boolean(item))
  .slice(0, 8),
)

const selectedIngredients = computed(() => selectedIds.value
  .map((id: string) => ingredients.value.find((item: IngredientItem) => item.id === id))
  .filter((item: IngredientItem | undefined): item is IngredientItem => Boolean(item)),
)

const filteredIngredients = computed(() => {
  const word = keyword.value.toLowerCase()

  return ingredients.value.filter((item: IngredientItem) =>
    (category.value === '' || item.category === category.value)
    && (word === '' || item.name.toLowerCase().includes(word)),
  )
})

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

function iconFor(categoryId: string): string {
  return iconMap[categoryId] ?? 'i-ri-bowl-line'
}

function missingNames(item: FridgeRecipe): string {
  return item.missing
    .slice(0, 3)
    .map((ingredient: FridgeIngredient) => ingredient.name)
    .join('、')
}

function isSelected(id: string): boolean {
  return selectedIds.value.includes(id)
}

function toggleIngredient(id: string) {
  selectedIds.value = isSelected(id)
    ? selectedIds.value.filter((item: string) => item !== id)
    : [...selectedIds.value, id]
  persistSelection()
}

function clearSelection() {
  selectedIds.value = []
  persistSelection()
}

function persistSelection() {
  if (typeof window === 'undefined') return

  try {
    window.localStorage.setItem(storageKey, JSON.stringify(selectedIds.value))
  } catch {
    // 忽略隐私模式下的存储失败
  }
}

async function loadMatches() {
  const sequence = ++requestSequence

  if (!selectedIds.value.length) {
    results.value = []
    loading.value = false
    error.value = false
    return
  }

  loading.value = true
  error.value = false

  try {
    const response = await $fetch<FridgeResponse>(`${config.public.apiBase}/api/fridge.php`, {
      query: { ids: selectedIds.value.join(',') },
    })

    if (sequence === requestSequence) results.value = response.data
  } catch {
    if (sequence === requestSequence) {
      results.value = []
      error.value = true
    }
  } finally {
    if (sequence === requestSequence) loading.value = false
  }
}

onMounted(() => {
  try {
    const saved = window.localStorage.getItem(storageKey)
    const parsed: unknown = saved ? JSON.parse(saved) : []
    if (Array.isArray(parsed)) {
      selectedIds.value = parsed.filter((id): id is string => typeof id === 'string').slice(0, 30)
    }
  } catch {
    selectedIds.value = []
  }

  if (selectedIds.value.length) void loadMatches()
})

watch(
  () => selectedIds.value.join(','),
  () => {
    void loadMatches()
  },
)

useHead({ title: '冰箱模式 · 食上最强' })
</script>

<style scoped>
.fridge-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.fridge-layout {
  display: grid;
  grid-template-columns: minmax(310px, 0.65fr) minmax(0, 1.35fr);
  gap: 20px;
  align-items: start;
}

.fridge-panel {
  position: sticky;
  top: 92px;
  max-height: calc(100vh - 112px);
  overflow-y: auto;
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(300px 200px at 0% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 11px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.panel-head h2,
.results-head h2 {
  margin: 0;
  font-size: 22px;
  letter-spacing: -0.03em;
}

.panel-head > button {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
}

.selected-box {
  margin-top: 14px;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 13px;
  background: var(--surface);
}

.selected-label {
  color: var(--faint);
  font-size: 11px;
}

.selected-box p {
  margin: 6px 0 0;
  color: var(--faint);
  font-size: 11px;
}

.selected-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 8px;
}

.selected-chips button {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 7px;
  border: 1px solid color-mix(in srgb, var(--gold) 38%, var(--line));
  border-radius: 999px;
  background: var(--gold-soft);
  color: var(--gold);
  font: inherit;
  font-size: 10px;
  cursor: pointer;
}

.quick-row {
  margin-top: 14px;
}

.quick-row > span {
  color: var(--faint);
  font-size: 10px;
  letter-spacing: 0.08em;
}

.quick-row > div {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 7px;
}

.quick-row button,
.category-row button {
  padding: 4px 7px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--faint);
  font: inherit;
  font-size: 10px;
  cursor: pointer;
}

.quick-row button.active,
.category-row button.active {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 8%, transparent);
  color: var(--accent);
}

.fridge-search {
  display: flex;
  align-items: center;
  gap: 7px;
  height: 34px;
  margin-top: 16px;
  padding: 0 11px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
  color: var(--muted);
}

.fridge-search:focus-within {
  border-color: var(--accent);
}

.fridge-search input {
  width: 100%;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
}

.fridge-search input::placeholder {
  color: var(--placeholder);
}

.category-row {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 10px;
}

.ingredient-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 5px;
  max-height: 360px;
  margin-top: 12px;
  overflow-y: auto;
  padding-right: 3px;
}

.ingredient-chip {
  display: grid;
  grid-template-columns: 14px minmax(0, 1fr) 12px;
  gap: 5px;
  align-items: center;
  min-width: 0;
  padding: 8px;
  border: 1px solid var(--line);
  border-radius: 9px;
  background: var(--surface);
  color: var(--muted);
  font: inherit;
  font-size: 11px;
  text-align: left;
  cursor: pointer;
}

.ingredient-chip:hover,
.ingredient-chip.active {
  border-color: var(--accent);
  color: var(--text);
}

.ingredient-chip.active {
  background: color-mix(in srgb, var(--accent) 8%, var(--surface));
}

.ingredient-chip > span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ingredient-chip :deep(.iconify) {
  color: var(--accent);
}

.fridge-results {
  min-width: 0;
}

.results-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 14px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--line);
}

.results-head > span {
  color: var(--faint);
  font-size: 11px;
}

.results-empty {
  display: grid;
  justify-items: start;
  gap: 8px;
  padding: 38px;
  border: 1px solid var(--line);
  border-radius: 20px;
  background: var(--surface-soft);
}

.empty-icon {
  display: grid;
  width: 54px;
  height: 54px;
  margin-bottom: 6px;
  place-items: center;
  border-radius: 16px;
  background: var(--gold-soft);
  color: var(--gold);
}

.results-empty h3 {
  margin: 0;
  font-size: 21px;
}

.results-empty p {
  max-width: 480px;
  margin: 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.results-empty > div {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin-top: 7px;
}

.results-empty button {
  padding: 6px 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
}

.result-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 9px;
}

.result-card {
  display: flex;
  flex-direction: column;
  padding: 17px;
  border: 1px solid var(--line);
  border-radius: 17px;
  background:
    radial-gradient(200px 130px at 100% 0%, color-mix(in srgb, var(--tone-glow) 9%, transparent), transparent 72%),
    var(--surface-soft);
}

.card-top {
  display: grid;
  grid-template-columns: 54px minmax(0, 1fr);
  gap: 11px;
  align-items: center;
}

.coverage-ring {
  position: relative;
  display: grid;
  width: 54px;
  height: 54px;
  place-items: center;
  border-radius: 50%;
  background: conic-gradient(var(--tone-glow) var(--coverage), var(--line) 0);
}

.coverage-ring::before {
  content: "";
  position: absolute;
  inset: 6px;
  border-radius: 50%;
  background: var(--bg);
}

.coverage-ring strong {
  position: relative;
  color: var(--tone-glow);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 13px;
  font-style: italic;
  font-weight: 400;
}

.card-category {
  color: var(--tone-glow);
  font-size: 10px;
}

.card-top h3 {
  margin: 3px 0 0;
  font-size: 19px;
  letter-spacing: -0.025em;
}

.card-top p {
  margin: 4px 0 0;
  color: var(--faint);
  font-size: 10px;
}

.card-summary {
  display: -webkit-box;
  overflow: hidden;
  margin: 12px 0 0;
  color: var(--muted);
  font-size: 11px;
  line-height: 1.6;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.match-block {
  margin-top: 12px;
  padding-top: 10px;
  border-top: 1px solid var(--line);
}

.match-block > span {
  color: var(--faint);
  font-size: 10px;
}

.match-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 3px;
  margin-top: 6px;
}

.match-chips span {
  padding: 3px 6px;
  border-radius: 999px;
  background: color-mix(in srgb, var(--accent) 8%, transparent);
  color: var(--accent);
  font-size: 10px;
}

.missing-block {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 5px;
  margin-top: 9px;
  padding: 8px;
  border-radius: 9px;
  background: var(--gold-soft);
  color: var(--gold);
  font-size: 10px;
}

.missing-block.ready {
  background: color-mix(in srgb, var(--accent) 9%, transparent);
  color: var(--accent);
}

.result-link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-top: auto;
  padding-top: 12px;
  color: var(--tone-glow);
  font-size: 11px;
  text-decoration: none;
}

@media (max-width: 1000px) {
  .fridge-layout {
    grid-template-columns: 1fr;
  }

  .fridge-panel {
    position: static;
    max-height: none;
  }
}

@media (max-width: 680px) {
  .result-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .fridge-main {
    padding-bottom: 80px;
  }

  .fridge-panel,
  .results-empty {
    padding: 16px;
  }
}
</style>
