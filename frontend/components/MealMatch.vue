<template>
  <section class="meal-match">
    <div class="match-copy">
      <p class="panel-kicker">Decision helper</p>
      <h2>还是选不出来？让我来</h2>
      <p>告诉我今天有多少时间、想吃什么味道，直接从菜谱库里挑一道。</p>
    </div>

    <div class="match-controls">
      <div class="choice-group">
        <span>我有多少时间</span>
        <div class="choice-row">
          <button
            v-for="option in timeOptions"
            :key="option.label"
            type="button"
            class="choice-chip"
            :class="{ active: maxTime === option.value }"
            :aria-pressed="maxTime === option.value"
            @click="maxTime = option.value"
          >
            {{ option.label }}
          </button>
        </div>
      </div>

      <div class="choice-group">
        <span>今天想吃什么味</span>
        <div class="choice-row">
          <button
            v-for="option in tasteOptions"
            :key="option.label"
            type="button"
            class="choice-chip"
            :class="{ active: taste === option.value }"
            :aria-pressed="taste === option.value"
            @click="taste = option.value"
          >
            {{ option.label }}
          </button>
        </div>
      </div>

      <button type="button" class="match-button" @click="matchRecipe">
        <UIcon name="i-ri-sparkling-line" size="17" />
        帮我决定
      </button>
    </div>

    <Transition name="match-result" mode="out-in">
      <div v-if="noMatch" key="empty" class="match-empty">
        <UIcon name="i-ri-emotion-sad-line" size="22" />
        这个组合暂时没有菜，放宽一点条件试试。
      </div>
      <NuxtLink
        v-else-if="result"
        :key="result.id"
        :to="`/recipes/${result.id}`"
        class="match-result"
      >
        <span>{{ result.categoryName }}</span>
        <strong>{{ result.name }}</strong>
        <small>{{ result.time }} 分钟 · {{ result.taste }}</small>
        <UIcon name="i-ri-arrow-right-up-line" size="18" />
      </NuxtLink>
      <div v-else key="idle" class="match-idle">
        <span class="idle-icon"><UIcon name="i-ri-restaurant-2-line" size="19" /></span>
        选好条件后点“帮我决定”
      </div>
    </Transition>
  </section>
</template>

<script setup lang="ts">
interface MatchRecipe {
  id: string
  name: string
  categoryName: string
  time: number
  taste: string
}

const props = defineProps<{
  recipes: MatchRecipe[]
}>()

const maxTime = ref<number | null>(null)
const taste = ref('')
const result = ref<MatchRecipe | null>(null)
const noMatch = ref(false)

const timeOptions = [
  { value: null, label: '不限' },
  { value: 20, label: '20 分钟' },
  { value: 30, label: '30 分钟' },
  { value: 45, label: '45 分钟' },
]

const tasteOptions = [
  { value: '', label: '不限' },
  { value: '酸甜', label: '酸甜' },
  { value: '辣', label: '香辣' },
  { value: '清', label: '清爽' },
  { value: '鲜', label: '鲜香' },
]

function matchRecipe() {
  const pool = props.recipes.filter(recipe =>
    (maxTime.value === null || recipe.time <= maxTime.value)
    && (taste.value === '' || recipe.taste.includes(taste.value)),
  )

  if (!pool.length) {
    result.value = null
    noMatch.value = true
    return
  }

  noMatch.value = false
  result.value = pool[Math.floor(Math.random() * pool.length)] ?? null
}
</script>

<style scoped>
.meal-match {
  display: grid;
  grid-template-columns: minmax(220px, 0.63fr) minmax(0, 1.1fr) minmax(210px, 0.55fr);
  gap: 24px;
  align-items: center;
  margin-top: 20px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(320px 180px at 0% 0%, color-mix(in srgb, var(--accent) 8%, transparent), transparent 72%),
    var(--surface-soft);
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.match-copy h2 {
  margin: 0;
  font-size: 25px;
  line-height: 1.25;
  letter-spacing: -0.03em;
}

.match-copy p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.match-controls {
  display: grid;
  gap: 12px;
}

.choice-group > span {
  display: block;
  margin-bottom: 7px;
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.08em;
}

.choice-row {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.choice-chip {
  height: 27px;
  padding: 0 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.choice-chip:hover,
.choice-chip.active {
  border-color: var(--accent);
  color: var(--accent);
}

.choice-chip.active {
  background: color-mix(in srgb, var(--accent) 8%, transparent);
}

.match-button {
  justify-self: start;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 13px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: filter 0.2s ease, transform 0.2s ease;
}

.match-button:hover {
  filter: brightness(1.08);
  transform: translateY(-1px);
}

.match-result,
.match-idle,
.match-empty {
  min-height: 88px;
  border-radius: 16px;
}

.match-result {
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 15px;
  border: 1px solid color-mix(in srgb, var(--accent) 38%, var(--line));
  background: color-mix(in srgb, var(--accent) 7%, var(--surface));
  color: var(--text);
  text-decoration: none;
  transition: transform 0.2s ease, border-color 0.2s ease;
}

.match-result:hover {
  border-color: var(--accent);
  transform: translateY(-2px);
}

.match-result > span {
  color: var(--accent);
  font-size: 12px;
}

.match-result strong {
  margin-top: 5px;
  font-size: 18px;
  letter-spacing: -0.02em;
}

.match-result small {
  margin-top: 4px;
  color: var(--muted);
  font-size: 12px;
}

.match-result :deep(.iconify) {
  position: absolute;
  right: 13px;
  bottom: 13px;
  color: var(--accent);
}

.match-idle,
.match-empty {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 14px;
  border: 1px dashed var(--line-strong);
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}

.idle-icon {
  display: grid;
  width: 32px;
  height: 32px;
  flex: none;
  place-items: center;
  border-radius: 9px;
  background: var(--surface);
  color: var(--accent);
}

.match-result-enter-active,
.match-result-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.match-result-enter-from,
.match-result-leave-to {
  opacity: 0;
  transform: translateY(5px);
}

@media (max-width: 1000px) {
  .meal-match {
    grid-template-columns: 1fr 1fr;
  }

  .match-result,
  .match-idle,
  .match-empty {
    grid-column: 1 / -1;
  }
}

@media (max-width: 680px) {
  .meal-match {
    grid-template-columns: 1fr;
    padding: 18px;
  }
}
</style>
