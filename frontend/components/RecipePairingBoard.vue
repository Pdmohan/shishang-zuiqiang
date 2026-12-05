<template>
  <section v-if="currentSet.length" class="pairing-board reveal" :style="recipeToneStyle(baseRecipe.category)">
    <div class="pairing-head">
      <div>
        <p class="panel-kicker">Complete the table</p>
        <h2>一桌更完整</h2>
        <p>从菜谱库里自动配好主食、汤羹和小菜，主菜不用换。</p>
      </div>
      <button type="button" class="pairing-shuffle" @click="nextSet">
        <UIcon name="i-ri-shuffle-line" size="15" />
        换一套
      </button>
    </div>

    <div class="pairing-body">
      <article class="base-dish">
        <span class="base-kicker">你的主菜</span>
        <span class="base-stamp">MAIN</span>
        <h3>{{ baseRecipe.name }}</h3>
        <p>{{ baseRecipe.categoryName }} · {{ baseRecipe.taste }}</p>
        <div class="base-meta">
          <span>{{ baseRecipe.time }} 分钟</span>
          <span>{{ difficultyText[baseRecipe.difficulty] ?? baseRecipe.difficulty }}</span>
        </div>
      </article>

      <TransitionGroup name="pairing-card" tag="div" class="pairing-grid">
        <NuxtLink
          v-for="item in currentSet"
          :key="`${item.roleLabel}-${item.id}`"
          :to="`/recipes/${item.id}`"
          class="pairing-card"
          :style="recipeToneStyle(item.category)"
        >
          <span class="pairing-role">
            <UIcon :name="item.roleIcon" size="14" />
            {{ item.roleLabel }}
          </span>
          <small>{{ item.categoryName }}</small>
          <strong>{{ item.name }}</strong>
          <p>{{ item.taste }} · {{ item.time }} 分钟</p>
          <span class="pairing-open">
            查看做法
            <UIcon name="i-ri-arrow-right-up-line" size="14" />
          </span>
        </NuxtLink>
      </TransitionGroup>
    </div>

    <div class="pairing-foot">
      <span>主菜 + {{ currentSet.length }} 道搭配</span>
      <span>预计 {{ totalTime }} 分钟一起完成</span>
    </div>
  </section>
</template>

<script setup lang="ts">
import { recipeToneStyle } from '~/utils/recipeTheme'

interface PairBaseRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  difficulty: string
  time: number
  taste: string
}

interface PairRecipe {
  id: string
  name: string
  category: string
  difficulty: string
  time: number
  taste: string
}

interface PairRecipeResponse {
  status: string
  categories: Array<{ id: string, name: string }>
  data: PairRecipe[]
}

interface PairingItem extends PairRecipe {
  categoryName: string
  roleLabel: string
  roleIcon: string
}

const props = defineProps<{
  baseRecipe: PairBaseRecipe
}>()

const config = useRuntimeConfig()
const { fetchRecipeList } = useCatalogFallback()
const activeSet = ref(0)

const { data } = await useAsyncData(
  'recipe-pairing-pool',
  () => fetchRecipeList<PairRecipeResponse>(),
)

const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

const roleIcons: Record<string, string> = {
  staple: 'i-ri-bread-line',
  soup: 'i-ri-restaurant-2-line',
  veg: 'i-ri-leaf-line',
  cold: 'i-ri-leaf-line',
  dessert: 'i-ri-cake-3-line',
  home: 'i-ri-restaurant-line',
  breakfast: 'i-ri-sun-line',
  meat: 'i-ri-restaurant-line',
}

const rolePlans: Record<string, Array<[string, string]>> = {
  soup: [['staple', '配主食'], ['home', '加热菜'], ['cold', '来点小菜']],
  staple: [['soup', '配碗汤'], ['veg', '添份素菜'], ['dessert', '饭后收尾']],
  breakfast: [['dessert', '配点甜'], ['soup', '来碗热汤'], ['staple', '再加主食']],
  dessert: [['cold', '清爽一下'], ['breakfast', '轻食搭配'], ['staple', '补点主食']],
  veg: [['staple', '配主食'], ['soup', '来碗汤'], ['home', '加道热菜']],
  cold: [['staple', '配主食'], ['soup', '来碗汤'], ['meat', '加道热菜']],
  meat: [['staple', '配主食'], ['soup', '来碗汤'], ['veg', '添份素菜']],
  seafood: [['staple', '配主食'], ['soup', '来碗汤'], ['veg', '添份素菜']],
  home: [['staple', '配主食'], ['soup', '来碗汤'], ['veg', '添份素菜']],
}

const pool = computed<PairRecipe[]>(() => data.value?.data ?? [])

const categoryNames = computed(() => Object.fromEntries(
  (data.value?.categories ?? []).map(category => [category.id, category.name]),
))

function rotate<T>(items: T[], offset: number): T[] {
  if (!items.length) return []

  const safeOffset = offset % items.length
  return [...items.slice(safeOffset), ...items.slice(0, safeOffset)]
}

const variants = computed<PairingItem[][]>(() => {
  const plan = rolePlans[props.baseRecipe.category] ?? rolePlans.home ?? []
  if (!pool.value.length || !plan.length) return []

  return [0, 1, 2].map((variantIndex) => plan
    .map(([category, roleLabel], roleIndex): PairingItem | null => {
      const candidates = pool.value.filter((recipe: PairRecipe) =>
        recipe.category === category && recipe.id !== props.baseRecipe.id,
      )

      if (!candidates.length) return null

      const recipe = rotate<PairRecipe>(candidates, variantIndex * 2 + roleIndex)[0]
      if (!recipe) return null

      return {
        id: recipe.id,
        name: recipe.name,
        category: recipe.category,
        difficulty: recipe.difficulty,
        time: recipe.time,
        taste: recipe.taste,
        categoryName: categoryNames.value[category] ?? category,
        roleLabel,
        roleIcon: roleIcons[category] ?? 'i-ri-bowl-line',
      }
    })
    .filter((item): item is PairingItem => item !== null),
  ).filter(set => set.length)
})

const currentSet = computed<PairingItem[]>(() => {
  if (!variants.value.length) return []
  return variants.value[activeSet.value % variants.value.length] ?? []
})

const totalTime = computed<number>(() =>
  props.baseRecipe.time + currentSet.value.reduce((sum: number, item: PairingItem) => sum + item.time, 0),
)

function nextSet() {
  if (variants.value.length <= 1) return
  activeSet.value = (activeSet.value + 1) % variants.value.length
}

watch(
  () => props.baseRecipe.id,
  () => {
    activeSet.value = 0
  },
)
</script>

<style scoped>
.pairing-board {
  margin-top: 24px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(440px 220px at 100% 0%, color-mix(in srgb, var(--tone-glow) 8%, transparent), transparent 72%),
    var(--surface-soft);
}

.pairing-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 18px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.pairing-head h2 {
  margin: 0;
  font-size: 26px;
  letter-spacing: -0.035em;
}

.pairing-head p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.pairing-shuffle {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  height: 33px;
  padding: 0 12px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.pairing-shuffle:hover {
  border-color: var(--accent);
  background: var(--surface);
  color: var(--accent);
}

.pairing-body {
  display: grid;
  grid-template-columns: minmax(200px, 0.55fr) minmax(0, 1.45fr);
  gap: 12px;
}

.base-dish {
  position: relative;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  min-height: 194px;
  padding: 20px;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 24%, transparent);
  border-radius: 18px;
  background:
    radial-gradient(220px 160px at 100% 0%, color-mix(in srgb, var(--tone-glow) 22%, transparent), transparent 74%),
    linear-gradient(145deg, var(--tone-start), var(--tone-end));
  color: #f7f2e7;
}

.base-dish::after {
  content: "";
  position: absolute;
  right: -38px;
  bottom: -70px;
  width: 170px;
  height: 170px;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 30%, transparent);
  border-radius: 50%;
}

.base-kicker {
  color: rgba(255, 255, 255, 0.56);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.base-stamp {
  position: absolute;
  top: 16px;
  right: 16px;
  color: rgba(255, 255, 255, 0.26);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.1em;
}

.base-dish h3 {
  margin: 30px 0 0;
  font-size: 25px;
  letter-spacing: -0.035em;
}

.base-dish p {
  margin: 7px 0 0;
  color: rgba(255, 255, 255, 0.64);
  font-size: 12px;
}

.base-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: auto;
  padding-top: 20px;
  color: rgba(255, 255, 255, 0.5);
  font-size: 12px;
}

.pairing-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}

.pairing-card {
  display: flex;
  flex-direction: column;
  min-height: 194px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 17px;
  background:
    linear-gradient(165deg, var(--surface), color-mix(in srgb, var(--tone-end) 7%, var(--surface)));
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.22s ease, transform 0.22s ease, background 0.22s ease;
}

.pairing-card:hover {
  border-color: color-mix(in srgb, var(--tone-glow) 56%, var(--line));
  background:
    linear-gradient(165deg, var(--surface-hover), color-mix(in srgb, var(--tone-end) 10%, var(--surface-hover)));
  transform: translateY(-3px);
}

.pairing-role {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 4px;
  padding: 4px 8px;
  border-radius: 999px;
  background: color-mix(in srgb, var(--tone-glow) 12%, transparent);
  color: var(--tone-glow);
  font-size: 12px;
}

.pairing-card small {
  margin-top: 15px;
  color: var(--faint);
  font-size: 12px;
}

.pairing-card strong {
  margin-top: 4px;
  font-size: 18px;
  line-height: 1.3;
  letter-spacing: -0.025em;
}

.pairing-card p {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.pairing-open {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-top: auto;
  padding-top: 15px;
  color: var(--tone-glow);
  font-size: 12px;
}

.pairing-foot {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  margin-top: 13px;
  padding-top: 12px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 12px;
}

.pairing-card-enter-active,
.pairing-card-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.pairing-card-enter-from,
.pairing-card-leave-to {
  opacity: 0;
  transform: translateY(7px);
}

@media (max-width: 900px) {
  .pairing-body {
    grid-template-columns: 1fr;
  }

  .base-dish {
    min-height: 150px;
  }
}

@media (max-width: 620px) {
  .pairing-board {
    padding: 18px;
  }

  .pairing-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 11px;
  }

  .pairing-grid {
    grid-template-columns: 1fr;
  }

  .pairing-card {
    min-height: 150px;
  }

  .pairing-foot {
    flex-direction: column;
    gap: 5px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .pairing-card,
  .pairing-shuffle,
  .pairing-card-enter-active,
  .pairing-card-leave-active {
    transition: none;
  }
}
</style>
