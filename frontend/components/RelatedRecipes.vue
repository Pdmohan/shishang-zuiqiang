<template>
  <section v-if="picks.length" class="related-recipes">
    <div class="related-head">
      <div>
        <p class="panel-kicker">Keep exploring</p>
        <h2>同一菜系，再多看几道</h2>
        <p>从「{{ categoryName }}」里继续找下一顿灵感。</p>
      </div>
      <button type="button" class="related-shuffle" @click="shuffle">
        <UIcon name="i-ri-shuffle-line" size="16" />
        换一批
      </button>
    </div>

    <TransitionGroup name="related-card" tag="div" class="related-grid">
      <NuxtLink
        v-for="recipe in picks"
        :key="recipe.id"
        :to="`/recipes/${recipe.id}`"
        class="related-card"
      >
        <span>{{ recipe.taste }}</span>
        <h3>{{ recipe.name }}</h3>
        <p>{{ recipe.summary }}</p>
        <div class="related-meta">
          <small>{{ difficultyText[recipe.difficulty] || recipe.difficulty }}</small>
          <small>{{ recipe.time }} 分钟</small>
          <UIcon name="i-ri-arrow-right-up-line" size="15" />
        </div>
      </NuxtLink>
    </TransitionGroup>
  </section>
</template>

<script setup lang="ts">
interface RelatedRecipe {
  id: string
  name: string
  category: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
}

interface RelatedResponse {
  status: string
  data: RelatedRecipe[]
}

const props = defineProps<{
  category: string
  categoryName: string
  currentId: string
}>()

const config = useRuntimeConfig()
const { fetchRecipeListByCategory } = useCatalogFallback()
const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

const { data } = await useAsyncData(
  'related-recipes',
  () => fetchRecipeListByCategory<RelatedResponse>(props.category),
  { watch: [() => props.category] },
)

const pool = computed(() =>
  (data.value?.data ?? []).filter((recipe: RelatedRecipe) => recipe.id !== props.currentId),
)

const picks = ref<RelatedRecipe[]>([])

function setInitialPicks() {
  picks.value = pool.value.slice(0, 3)
}

function shuffle() {
  const shuffled = [...pool.value]

  for (let index = shuffled.length - 1; index > 0; index -= 1) {
    const swapIndex = Math.floor(Math.random() * (index + 1))
    ;[shuffled[index], shuffled[swapIndex]] = [shuffled[swapIndex]!, shuffled[index]!]
  }

  picks.value = shuffled.slice(0, 3)
}

watch(
  () => pool.value.map((recipe: RelatedRecipe) => recipe.id).join('|'),
  setInitialPicks,
  { immediate: true },
)
</script>

<style scoped>
.related-recipes {
  margin-top: 54px;
  padding-top: 30px;
  border-top: 1px solid var(--line);
}

.related-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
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

.related-head h2 {
  margin: 0;
  font-size: 28px;
  letter-spacing: -0.035em;
}

.related-head p:not(.panel-kicker) {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.related-shuffle {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 12px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: color 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}

.related-shuffle:hover {
  border-color: var(--accent);
  background: var(--surface);
  color: var(--accent);
}

.related-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.related-card {
  display: flex;
  flex-direction: column;
  min-height: 190px;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background: var(--surface-soft);
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.22s ease, transform 0.22s ease, background 0.22s ease;
}

.related-card:hover {
  border-color: var(--accent);
  background: var(--surface-hover);
  transform: translateY(-3px);
}

.related-card > span {
  color: var(--accent);
  font-size: 12px;
  letter-spacing: 0.08em;
}

.related-card h3 {
  margin: 12px 0 8px;
  font-size: 20px;
  letter-spacing: -0.02em;
}

.related-card p {
  display: -webkit-box;
  overflow: hidden;
  margin: 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
}

.related-meta {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: auto;
  padding-top: 16px;
  color: var(--faint);
}

.related-meta small {
  font-size: 12px;
}

.related-meta :deep(.iconify) {
  margin-left: auto;
  color: var(--accent);
}

.related-card-enter-active,
.related-card-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.related-card-enter-from,
.related-card-leave-to {
  opacity: 0;
  transform: translateY(6px);
}

.related-card-leave-active {
  position: absolute;
  width: calc((100% - 20px) / 3);
}

@media (max-width: 760px) {
  .related-grid {
    grid-template-columns: 1fr;
  }

  .related-card-leave-active {
    width: 100%;
  }

  .related-card {
    min-height: 155px;
  }
}

@media (max-width: 560px) {
  .related-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 10px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .related-card,
  .related-card-enter-active,
  .related-card-leave-active {
    transition: none;
  }
}
</style>
