<template>
  <section class="dessert-board reveal">
    <div class="dessert-head">
      <div class="dessert-copy">
        <p class="panel-kicker"><span class="dessert-no">04</span> Sugar finale</p>
        <h2>饭后来一点甜</h2>
        <p>不赶时间的时候，给自己留一份甜品。清爽、软糯或热乎，今天想甜哪一口？</p>
      </div>

      <div class="dessert-actions">
        <button type="button" class="dessert-shuffle" @click="shuffle">
          <UIcon name="i-ri-shuffle-line" size="15" />
          换一组甜的
        </button>
        <NuxtLink to="/recipes?category=dessert" class="dessert-all">
          全部甜品
          <UIcon name="i-ri-arrow-right-line" size="14" />
        </NuxtLink>
      </div>
    </div>

    <div class="dessert-toolbar">
      <div class="dessert-moods" role="group" aria-label="筛选甜品味型">
        <button
          v-for="mood in moods"
          :key="mood.id"
          type="button"
          class="mood-chip"
          :class="{ active: activeMood === mood.id }"
          :aria-pressed="activeMood === mood.id"
          @click="activeMood = mood.id"
        >
          {{ mood.label }}
        </button>
      </div>
      <span class="dessert-count">从 {{ desserts.length }} 道甜品里挑 {{ visibleDesserts.length }} 道灵感</span>
    </div>

    <TransitionGroup v-if="visibleDesserts.length" name="dessert-card" tag="div" class="dessert-grid">
      <NuxtLink
        v-for="(dessert, index) in visibleDesserts"
        :key="dessert.id"
        :to="`/recipes/${dessert.id}`"
        class="dessert-card"
        :style="dessertToneStyle(dessert)"
      >
        <span class="dessert-rank">{{ String(index + 1).padStart(2, '0') }}</span>
        <span class="dessert-icon">
          <UIcon :name="dessertIcon(dessert)" size="21" />
        </span>
        <small>{{ dessert.categoryName || '甜品饮品' }} · {{ dessert.time }} 分钟</small>
        <h3>{{ dessert.name }}</h3>
        <p>{{ dessert.summary || '给今天留一口甜，慢慢吃完。' }}</p>
        <div class="dessert-tags">
          <span>{{ dessert.taste }}</span>
          <span>{{ difficultyText(dessert.difficulty) }}</span>
          <span>{{ dessertHint(dessert) }}</span>
        </div>
        <span class="dessert-link">
          去看做法
          <UIcon name="i-ri-arrow-right-up-line" size="15" />
        </span>
        <span class="dessert-orbit" aria-hidden="true" />
      </NuxtLink>
    </TransitionGroup>

    <div v-else class="dessert-empty">
      <UIcon name="i-ri-cake-3-line" size="24" />
      <p>甜品还在准备中，先去菜谱库看看吧。</p>
      <NuxtLink to="/recipes?category=dessert">打开甜品分类</NuxtLink>
    </div>

    <div class="dessert-foot">
      <span>
        <UIcon name="i-ri-heart-3-line" size="14" />
        甜品是收尾，不是任务
      </span>
      <span>建议饭后半小时，慢慢吃</span>
    </div>
  </section>
</template>

<script setup lang="ts">
interface DessertRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
  summary?: string
  difficulty?: string
}

interface DessertTone {
  start: string
  end: string
  glow: string
}

interface MoodOption {
  id: string
  label: string
  match: (recipe: DessertRecipe) => boolean
}

const props = defineProps<{
  recipes: DessertRecipe[]
}>()

const fallbackDesserts: DessertRecipe[] = [
  {
    id: 'mangguo-ximi-lu',
    name: '芒果西米露',
    category: 'dessert',
    categoryName: '甜品饮品',
    time: 25,
    taste: '香甜清爽',
    summary: '芒果、椰奶与西米的组合，冰镇后清清凉凉，甜度可以自己控制。',
    difficulty: 'easy',
  },
  {
    id: 'hongdou-sha',
    name: '红豆沙',
    category: 'dessert',
    categoryName: '甜品饮品',
    time: 90,
    taste: '甜糯',
    summary: '红豆煮到开花、捣成细沙，甜而不腻，适合慢慢喝完的一碗。',
    difficulty: 'medium',
  },
  {
    id: 'nailao-shuangpi-nai',
    name: '双皮奶',
    category: 'dessert',
    categoryName: '甜品饮品',
    time: 30,
    taste: '奶香顺滑',
    summary: '牛奶蒸出两层奶皮，口感细滑，是岭南甜品里的经典一口。',
    difficulty: 'medium',
  },
]

const moods: MoodOption[] = [
  { id: 'all', label: '都想尝', match: () => true },
  { id: 'fresh', label: '清爽', match: (recipe: DessertRecipe) => /清爽|酸甜|清甜/.test(`${recipe.taste} ${recipe.summary}`) },
  { id: 'soft', label: '软糯', match: (recipe: DessertRecipe) => /软糯|甜糯|顺滑|奶香/.test(`${recipe.taste} ${recipe.summary}`) },
  { id: 'warm', label: '暖甜', match: (recipe: DessertRecipe) => /暖|姜|热/.test(`${recipe.taste} ${recipe.summary}`) },
]

const dessertTones: Record<string, DessertTone> = {
  'hongdou-sha': { start: '#4d211d', end: '#9c4f3a', glow: '#f0b19a' },
  'mangguo-ximi-lu': { start: '#634311', end: '#d49b32', glow: '#ffe28e' },
  'suannai-shuiguo-bei': { start: '#402a4b', end: '#9b729f', glow: '#edc7ef' },
  'yiner-lianzi-geng': { start: '#4b4034', end: '#a78c70', glow: '#edd8bd' },
  'jiang-zhuang-nai': { start: '#5b371b', end: '#bf813c', glow: '#f6d294' },
  'jiaotang-bu-ding': { start: '#5b3019', end: '#a9662d', glow: '#f3ba70' },
  'nailao-shuangpi-nai': { start: '#4a3428', end: '#9e795c', glow: '#e8ceb0' },
  'hongzao-huangtang-cha': { start: '#54201e', end: '#a13f32', glow: '#f0a086' },
  'ningmeng-dan-tian': { start: '#655315', end: '#c1aa43', glow: '#f7e991' },
  'huasheng-tang': { start: '#543b2c', end: '#a68168', glow: '#ecd0b4' },
}

const dessertIcons: Record<string, string> = {
  'hongdou-sha': 'i-ri-bowl-line',
  'mangguo-ximi-lu': 'i-ri-goblet-line',
  'suannai-shuiguo-bei': 'i-ri-cup-line',
  'yiner-lianzi-geng': 'i-ri-bowl-line',
  'jiang-zhuang-nai': 'i-ri-cup-line',
  'jiaotang-bu-ding': 'i-ri-cake-3-line',
  'nailao-shuangpi-nai': 'i-ri-bowl-line',
  'hongzao-huangtang-cha': 'i-ri-cup-line',
  'ningmeng-dan-tian': 'i-ri-cake-3-line',
  'huasheng-tang': 'i-ri-bowl-line',
}

const fallbackTone: DessertTone = { start: '#5f2c39', end: '#b06d7d', glow: '#efb2bd' }
const activeMood = ref('all')
const seed = ref(0)

const desserts = computed<DessertRecipe[]>(() => {
  const fromLibrary = props.recipes.filter((recipe: DessertRecipe) => recipe.category === 'dessert')
  return fromLibrary.length ? fromLibrary : fallbackDesserts
})

const pooledDesserts = computed<DessertRecipe[]>(() => {
  const mood = moods.find(item => item.id === activeMood.value) ?? moods[0]!
  const matched = desserts.value.filter(mood.match)
  return matched.length ? matched : desserts.value
})

const visibleDesserts = computed<DessertRecipe[]>(() => {
  const pool = pooledDesserts.value
  if (pool.length <= 3) return pool

  const offset = (seed.value * 2) % pool.length
  return [...pool.slice(offset), ...pool.slice(0, offset)].slice(0, 3)
})

watch(activeMood, () => {
  seed.value = 0
})

function shuffle() {
  seed.value += 1
}

function dessertToneStyle(recipe: DessertRecipe): Record<string, string> {
  const tone = dessertTones[recipe.id] ?? fallbackTone
  return {
    '--dessert-start': tone.start,
    '--dessert-end': tone.end,
    '--dessert-glow': tone.glow,
  }
}

function dessertIcon(recipe: DessertRecipe): string {
  return dessertIcons[recipe.id] ?? 'i-ri-cake-3-line'
}

function difficultyText(difficulty?: string): string {
  if (difficulty === 'easy') return '新手友好'
  if (difficulty === 'hard') return '慢慢挑战'
  return '有点耐心'
}

function dessertHint(recipe: DessertRecipe): string {
  const text = `${recipe.name} ${recipe.taste}`
  if (/姜茶|暖/.test(text)) return '热乎收尾'
  if (/清爽|酸甜/.test(text)) return '清爽收尾'
  if (/奶|布丁|双皮|软糯/.test(text)) return '绵密一口'
  return '甜一点收尾'
}
</script>

<style scoped>
.dessert-board {
  position: relative;
  overflow: hidden;
  padding: 26px;
  border: 1px solid var(--line);
  border-radius: 27px;
  background:
    radial-gradient(520px 260px at 100% 0%, rgba(176, 109, 125, 0.15), transparent 72%),
    radial-gradient(400px 220px at 0% 100%, rgba(232, 201, 138, 0.09), transparent 72%),
    var(--surface-soft);
}

.dessert-board::before {
  content: "";
  position: absolute;
  top: -120px;
  right: -90px;
  width: 300px;
  height: 300px;
  border: 1px solid rgba(239, 178, 189, 0.15);
  border-radius: 50%;
  pointer-events: none;
}

.dessert-head {
  position: relative;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 18px;
}

.panel-kicker {
  display: flex;
  align-items: center;
  gap: 9px;
  margin: 0 0 5px;
  color: #d59aab;
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.dessert-no {
  color: var(--faint);
  font-family: "PingFang SC", "Microsoft YaHei", sans-serif;
  font-size: 12px;
  font-style: normal;
  letter-spacing: 0.12em;
}

.dessert-no::after {
  content: "";
  display: inline-block;
  width: 24px;
  height: 1px;
  margin-left: 8px;
  background: #d59aab;
  opacity: 0.5;
  vertical-align: middle;
}

.dessert-copy h2 {
  margin: 0;
  font-size: clamp(26px, 3vw, 36px);
  letter-spacing: -0.04em;
}

.dessert-copy > p:last-child {
  max-width: 640px;
  margin: 9px 0 0;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.7;
}

.dessert-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 7px;
}

.dessert-shuffle,
.dessert-all {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 12px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: 12px;
  text-decoration: none;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.dessert-shuffle:hover,
.dessert-all:hover {
  border-color: #d59aab;
  background: rgba(213, 154, 171, 0.08);
  color: #efb2bd;
}

.dessert-toolbar {
  position: relative;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 12px;
  padding: 10px 12px;
  border: 1px solid var(--line);
  border-radius: 15px;
  background: rgba(0, 0, 0, 0.05);
}

.dessert-moods {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.mood-chip {
  padding: 5px 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease;
}

.mood-chip:hover,
.mood-chip.active {
  border-color: rgba(213, 154, 171, 0.5);
  background: rgba(213, 154, 171, 0.1);
  color: #efb2bd;
}

.dessert-count {
  color: var(--faint);
  font-size: 12px;
}

.dessert-grid {
  position: relative;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.dessert-card {
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 265px;
  overflow: hidden;
  padding: 20px;
  border: 1px solid color-mix(in srgb, var(--dessert-glow) 25%, transparent);
  border-radius: 20px;
  background:
    radial-gradient(220px 150px at 100% 0%, color-mix(in srgb, var(--dessert-glow) 24%, transparent), transparent 72%),
    linear-gradient(145deg, var(--dessert-start), var(--dessert-end));
  color: #fff8ef;
  text-decoration: none;
  transition: transform 0.25s ease, border-color 0.25s ease, filter 0.25s ease;
}

.dessert-card:hover {
  border-color: color-mix(in srgb, var(--dessert-glow) 72%, transparent);
  filter: brightness(1.06);
  transform: translateY(-4px);
}

.dessert-card::after {
  content: "";
  position: absolute;
  right: -45px;
  bottom: -65px;
  width: 170px;
  height: 170px;
  border: 1px solid color-mix(in srgb, var(--dessert-glow) 35%, transparent);
  border-radius: 50%;
  pointer-events: none;
}

.dessert-rank {
  position: absolute;
  top: 14px;
  right: 17px;
  color: rgba(255, 255, 255, 0.24);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 29px;
  font-style: italic;
}

.dessert-icon {
  display: grid;
  width: 42px;
  height: 42px;
  place-items: center;
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 13px;
  background: rgba(8, 9, 7, 0.16);
  color: var(--dessert-glow);
}

.dessert-card small {
  margin-top: 16px;
  color: rgba(255, 255, 255, 0.56);
  font-size: 12px;
}

.dessert-card h3 {
  margin: 5px 0 0;
  font-size: 25px;
  letter-spacing: -0.035em;
}

.dessert-card > p {
  display: -webkit-box;
  overflow: hidden;
  margin: 8px 0 0;
  color: rgba(255, 255, 255, 0.65);
  font-size: 12px;
  line-height: 1.65;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.dessert-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 12px;
}

.dessert-tags span {
  padding: 4px 7px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 999px;
  background: rgba(8, 9, 7, 0.14);
  color: rgba(255, 255, 255, 0.68);
  font-size: 12px;
}

.dessert-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: auto;
  padding-top: 17px;
  color: var(--dessert-glow);
  font-size: 12px;
}

.dessert-orbit {
  position: absolute;
  top: 48%;
  right: 22px;
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: var(--dessert-glow);
  box-shadow: 0 0 0 5px color-mix(in srgb, var(--dessert-glow) 12%, transparent);
  opacity: 0.65;
}

.dessert-empty {
  display: grid;
  justify-items: center;
  gap: 9px;
  padding: 42px;
  border: 1px dashed var(--line-strong);
  border-radius: 18px;
  color: var(--muted);
  text-align: center;
}

.dessert-empty p {
  margin: 0;
  font-size: 12px;
}

.dessert-empty a {
  color: #efb2bd;
  font-size: 12px;
}

.dessert-foot {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 10px;
  margin-top: 14px;
  color: var(--faint);
  font-size: 12px;
}

.dessert-foot span {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}

.dessert-foot :deep(.iconify) {
  color: #d59aab;
}

.dessert-card-enter-active,
.dessert-card-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.dessert-card-enter-from,
.dessert-card-leave-to {
  opacity: 0;
  transform: translateY(8px);
}

@media (max-width: 980px) {
  .dessert-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 12px;
  }

  .dessert-actions {
    justify-content: flex-start;
  }

  .dessert-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 620px) {
  .dessert-board {
    padding: 18px;
  }

  .dessert-grid {
    grid-template-columns: 1fr;
  }

  .dessert-card {
    min-height: 235px;
  }

  .dessert-toolbar,
  .dessert-foot {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (prefers-reduced-motion: reduce) {
  .dessert-card,
  .dessert-card-enter-active,
  .dessert-card-leave-active,
  .dessert-shuffle,
  .dessert-all,
  .mood-chip {
    transition: none;
  }
}
</style>
