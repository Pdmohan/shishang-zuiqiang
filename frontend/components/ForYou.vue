<template>
  <TransitionGroup name="foryou-card" tag="div" class="foryou-grid">
    <NuxtLink
      v-for="(item, index) in recommendations"
      :key="item.id"
      :to="`/recipes/${item.id}`"
      class="foryou-card"
      :style="recipeToneStyle(item.category)"
    >
      <span class="foryou-rank">{{ String(index + 1).padStart(2, '0') }}</span>
      <span class="foryou-category">{{ item.categoryName }}</span>
      <h3>{{ item.name }}</h3>
      <p>{{ item.summary }}</p>
      <div class="foryou-reasons">
        <span v-for="reason in item.reasons" :key="reason">{{ reason }}</span>
      </div>
      <footer>
        <span>{{ item.time }} 分钟 · {{ item.taste }}</span>
        <UIcon name="i-ri-arrow-right-up-line" size="16" />
      </footer>
    </NuxtLink>
  </TransitionGroup>
</template>

<script setup lang="ts">
import { recipeToneStyle } from '~/utils/recipeTheme'
import type { FavoriteRecipe } from '~/composables/useFavorites'

interface ForYouRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
  servings?: number
  difficulty?: string
  summary?: string
}

interface RecommendedRecipe extends ForYouRecipe {
  reasons: string[]
}

const props = defineProps<{
  recipes: ForYouRecipe[]
}>()

const { user } = useAuth()
const { favorites } = useFavorites()
const { records } = useCookingHistory()

const topCategory = computed(() => {
  const counts = new Map<string, number>()

  favorites.value.forEach((recipe: FavoriteRecipe) => {
    const key = recipe.category
    if (key) counts.set(key, (counts.get(key) ?? 0) + 1)
  })

  return [...counts.entries()].sort((a, b) => b[1] - a[1])[0]?.[0] ?? ''
})

const recentlyCooked = computed(() => new Set(records.value.slice(0, 12).map(record => record.recipeId)))

const recommendations = computed<RecommendedRecipe[]>(() => {
  if (!props.recipes.length) return []

  const taste = user.value?.preferences.taste ?? ''
  const maxTime = user.value?.preferences.maxTime
  const favoriteCategory = topCategory.value
  const daySeed = Math.floor(Date.now() / 86_400_000)

  const scored = props.recipes.map((recipe, index) => {
    const reasons: string[] = []
    let score = ((recipe.id.charCodeAt(0) * 7 + index * 13 + daySeed) % 17) / 10

    if (taste && recipe.taste.includes(taste)) {
      score += 9
      reasons.push(`你喜欢的${taste}`)
    }

    if (favoriteCategory && recipe.category === favoriteCategory) {
      score += 6
      reasons.push('收藏里的常客')
    }

    if (maxTime && recipe.time <= maxTime) {
      score += 4
      reasons.push(`${maxTime} 分钟内`)
    }

    if (!recentlyCooked.value.has(recipe.id)) {
      score += 2
      if (records.value.length) reasons.push('最近没做过')
    } else {
      score -= 2
    }

    if (!reasons.length) reasons.push(index % 2 ? '今天换换口味' : '本周值得一试')

    return { ...recipe, reasons: reasons.slice(0, 2), score }
  })

  scored.sort((a, b) => b.score - a.score)
  const picked: RecommendedRecipe[] = []
  const usedCategories = new Set<string>()

  for (const recipe of scored) {
    if (usedCategories.has(recipe.category)) continue
    picked.push(recipe)
    usedCategories.add(recipe.category)
    if (picked.length === 3) break
  }

  for (const recipe of scored) {
    if (picked.length === 3) break
    if (!picked.some(item => item.id === recipe.id)) picked.push(recipe)
  }

  return picked
})
</script>

<style scoped>
.foryou-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.foryou-card {
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 210px;
  overflow: hidden;
  padding: 20px;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 20%, transparent);
  border-radius: 20px;
  background:
    radial-gradient(250px 160px at 100% 0%, color-mix(in srgb, var(--tone-glow) 22%, transparent), transparent 72%),
    linear-gradient(145deg, var(--tone-start), var(--tone-end));
  color: #f7f2e7;
  text-decoration: none;
  transition: transform 0.24s ease, border-color 0.24s ease, filter 0.24s ease;
}

.foryou-card:hover {
  border-color: color-mix(in srgb, var(--tone-glow) 64%, transparent);
  filter: brightness(1.06);
  transform: translateY(-4px);
}

.foryou-card::after {
  content: "";
  position: absolute;
  right: -34px;
  bottom: -60px;
  width: 150px;
  height: 150px;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 30%, transparent);
  border-radius: 50%;
  pointer-events: none;
}

.foryou-rank {
  position: absolute;
  top: 15px;
  right: 16px;
  color: rgba(255, 255, 255, 0.26);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 28px;
  font-style: italic;
}

.foryou-category {
  color: color-mix(in srgb, var(--tone-glow) 82%, white);
  font-size: 12px;
  letter-spacing: 0.08em;
}

.foryou-card h3 {
  margin: 16px 0 0;
  font-size: 24px;
  letter-spacing: -0.035em;
}

.foryou-card p {
  display: -webkit-box;
  overflow: hidden;
  margin: 8px 0 0;
  color: rgba(255, 255, 255, 0.62);
  font-size: 12px;
  line-height: 1.65;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.foryou-reasons {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: auto;
  padding-top: 16px;
}

.foryou-reasons span {
  padding: 4px 7px;
  border: 1px solid rgba(255, 255, 255, 0.15);
  border-radius: 999px;
  background: rgba(8, 9, 7, 0.18);
  color: rgba(255, 255, 255, 0.68);
  font-size: 12px;
}

.foryou-card footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 12px;
  padding-top: 10px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  color: rgba(255, 255, 255, 0.48);
  font-size: 12px;
}

.foryou-card-enter-active,
.foryou-card-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.foryou-card-enter-from,
.foryou-card-leave-to {
  opacity: 0;
  transform: translateY(7px);
}

@media (max-width: 900px) {
  .foryou-grid {
    grid-template-columns: 1fr;
  }

  .foryou-card {
    min-height: 170px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .foryou-card,
  .foryou-card-enter-active,
  .foryou-card-leave-active {
    transition: none;
  }
}
</style>
