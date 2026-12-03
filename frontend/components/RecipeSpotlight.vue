<template>
  <section
    v-if="featured"
    class="recipe-spotlight reveal"
    :style="recipeToneStyle(featured.category)"
    aria-live="polite"
  >
    <span class="spotlight-orbit orbit-one" aria-hidden="true" />
    <span class="spotlight-orbit orbit-two" aria-hidden="true" />
    <span class="spotlight-glow" aria-hidden="true" />

    <div class="spotlight-copy">
      <p class="spotlight-kicker">Editor's pick</p>
      <span class="spotlight-category">{{ featured.categoryName }}</span>

      <Transition name="spotlight-swap" mode="out-in">
        <div :key="featured.id" class="spotlight-content">
          <h2>{{ featured.name }}</h2>
          <p>{{ featured.summary }}</p>
        </div>
      </Transition>

      <div class="spotlight-meta">
        <span>{{ difficultyText[featured.difficulty] ?? featured.difficulty }}</span>
        <span>{{ featured.time }} 分钟</span>
        <span>{{ featured.servings }} 人份</span>
        <span>{{ featured.taste }}</span>
      </div>

      <div class="spotlight-actions">
        <NuxtLink :to="`/recipes/${featured.id}`" class="spotlight-primary">
          查看做法
          <UIcon name="i-ri-arrow-right-line" size="16" />
        </NuxtLink>
        <button type="button" class="spotlight-secondary" @click="nextRecipe">
          <UIcon name="i-ri-shuffle-line" size="15" />
          换一道
        </button>
      </div>
    </div>

    <div class="spotlight-art" aria-hidden="true">
      <span class="art-index">{{ String(activeIndex + 1).padStart(2, '0') }}</span>
      <span class="art-category">{{ featured.categoryName }}</span>
      <span class="art-plate">
        <span class="plate-ring plate-ring-outer" />
        <span class="plate-ring plate-ring-inner" />
        <UIcon name="i-ri-restaurant-2-line" size="34" />
      </span>
      <span class="art-caption">Campus recipe<br>collection</span>
    </div>

    <div class="spotlight-foot">
      <span>本轮推荐 · {{ activeIndex + 1 }} / {{ recipes.length }}</span>
      <span>所有菜谱均来自校园菜谱库</span>
    </div>
  </section>
</template>

<script setup lang="ts">
import { recipeToneStyle } from '~/utils/recipeTheme'

interface SpotlightRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
}

const props = defineProps<{
  recipes: SpotlightRecipe[]
}>()

const activeIndex = ref(0)

const featured = computed(() => props.recipes[activeIndex.value] ?? null)

const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

function nextRecipe() {
  if (props.recipes.length <= 1) return

  let nextIndex = Math.floor(Math.random() * props.recipes.length)
  if (nextIndex === activeIndex.value) {
    nextIndex = (nextIndex + 1) % props.recipes.length
  }

  activeIndex.value = nextIndex
}

watch(
  () => props.recipes.map(recipe => recipe.id).join('|'),
  () => {
    activeIndex.value = 0
  },
)
</script>

<style scoped>
.recipe-spotlight {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(280px, 0.9fr);
  gap: 34px;
  overflow: hidden;
  margin-bottom: 24px;
  padding: 34px 38px 28px;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 22%, transparent);
  border-radius: 28px;
  background:
    radial-gradient(520px 280px at 95% 0%, color-mix(in srgb, var(--tone-glow) 22%, transparent), transparent 72%),
    linear-gradient(132deg, var(--tone-start), var(--tone-end));
  color: #f7f2e7;
  box-shadow: 0 30px 70px color-mix(in srgb, var(--tone-start) 22%, transparent);
}

.spotlight-orbit {
  position: absolute;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 24%, transparent);
  border-radius: 50%;
  pointer-events: none;
}

.orbit-one {
  top: -130px;
  right: -70px;
  width: 460px;
  height: 460px;
}

.orbit-two {
  right: 120px;
  bottom: -210px;
  width: 360px;
  height: 360px;
}

.spotlight-glow {
  position: absolute;
  right: 8%;
  bottom: -40%;
  width: 420px;
  height: 320px;
  border-radius: 50%;
  background: color-mix(in srgb, var(--tone-glow) 20%, transparent);
  filter: blur(70px);
  pointer-events: none;
}

.spotlight-copy {
  position: relative;
  z-index: 1;
}

.spotlight-kicker {
  margin: 0 0 8px;
  color: color-mix(in srgb, var(--tone-glow) 84%, white);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.1em;
}

.spotlight-category {
  display: inline-flex;
  padding: 5px 10px;
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 999px;
  background: rgba(7, 8, 6, 0.16);
  color: rgba(255, 255, 255, 0.72);
  font-size: 11px;
  letter-spacing: 0.08em;
}

.spotlight-content h2 {
  margin: 18px 0 0;
  font-size: clamp(36px, 4.2vw, 55px);
  line-height: 1.08;
  letter-spacing: -0.045em;
}

.spotlight-content p {
  max-width: 560px;
  margin: 13px 0 0;
  color: rgba(255, 255, 255, 0.68);
  font-size: 13px;
  line-height: 1.75;
}

.spotlight-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 18px;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
  color: rgba(255, 255, 255, 0.62);
  font-size: 11px;
}

.spotlight-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 9px;
  margin-top: 22px;
}

.spotlight-primary,
.spotlight-secondary {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 37px;
  padding: 0 14px;
  border-radius: 999px;
  font: inherit;
  font-size: 11px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
}

.spotlight-primary {
  border: 1px solid color-mix(in srgb, var(--tone-glow) 72%, white);
  background: color-mix(in srgb, var(--tone-glow) 84%, white);
  color: #17130d;
}

.spotlight-secondary {
  border: 1px solid rgba(255, 255, 255, 0.18);
  background: rgba(255, 255, 255, 0.06);
  color: rgba(255, 255, 255, 0.76);
}

.spotlight-primary:hover,
.spotlight-secondary:hover {
  transform: translateY(-2px);
}

.spotlight-secondary:hover {
  border-color: rgba(255, 255, 255, 0.34);
  background: rgba(255, 255, 255, 0.1);
}

.spotlight-art {
  position: relative;
  display: grid;
  min-height: 260px;
  place-items: center;
}

.art-index {
  position: absolute;
  top: 0;
  left: 0;
  color: rgba(255, 255, 255, 0.28);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 56px;
  font-style: italic;
  line-height: 1;
}

.art-category {
  position: absolute;
  top: 36px;
  right: 0;
  max-width: 230px;
  color: rgba(255, 255, 255, 0.1);
  font-size: clamp(42px, 5vw, 74px);
  font-weight: 700;
  line-height: 0.92;
  letter-spacing: -0.06em;
  text-align: right;
}

.art-plate {
  position: relative;
  display: grid;
  width: 166px;
  height: 166px;
  place-items: center;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 38%, transparent);
  border-radius: 50%;
  background: radial-gradient(circle, color-mix(in srgb, var(--tone-glow) 12%, transparent), transparent 68%);
  color: color-mix(in srgb, var(--tone-glow) 88%, white);
}

.plate-ring {
  position: absolute;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 24%, transparent);
  border-radius: 50%;
}

.plate-ring-outer {
  inset: -28px;
}

.plate-ring-inner {
  inset: 18px;
}

.art-caption {
  position: absolute;
  right: 0;
  bottom: 2px;
  color: rgba(255, 255, 255, 0.34);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 11px;
  font-style: italic;
  line-height: 1.5;
  text-align: right;
}

.spotlight-foot {
  position: relative;
  z-index: 1;
  display: flex;
  grid-column: 1 / -1;
  justify-content: space-between;
  gap: 16px;
  margin-top: 6px;
  padding-top: 17px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  color: rgba(255, 255, 255, 0.36);
  font-size: 10px;
  letter-spacing: 0.06em;
}

.spotlight-swap-enter-active,
.spotlight-swap-leave-active {
  transition: opacity 0.24s ease, transform 0.24s ease;
}

.spotlight-swap-enter-from,
.spotlight-swap-leave-to {
  opacity: 0;
  transform: translateY(8px);
}

@media (max-width: 820px) {
  .recipe-spotlight {
    grid-template-columns: 1fr;
    padding: 28px;
  }

  .spotlight-art {
    display: none;
  }
}

@media (max-width: 560px) {
  .recipe-spotlight {
    padding: 23px;
  }

  .spotlight-foot {
    flex-direction: column;
    gap: 4px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .spotlight-primary,
  .spotlight-secondary,
  .spotlight-swap-enter-active,
  .spotlight-swap-leave-active {
    transition: none;
  }
}
</style>
