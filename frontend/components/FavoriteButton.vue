<template>
  <button
    type="button"
    class="favorite-button"
    :class="{ 'favorite-button--floating': floating, 'is-favorite': active }"
    :aria-pressed="active"
    :aria-label="active ? `取消收藏${recipe.name}` : `收藏${recipe.name}`"
    :title="active ? '取消收藏' : '收藏菜谱'"
    @click.stop.prevent="toggleFavorite(recipe)"
  >
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z" />
    </svg>
    <span v-if="showLabel">{{ active ? '已收藏' : '收藏' }}</span>
  </button>
</template>

<script setup lang="ts">
import type { FavoriteRecipe } from '~/composables/useFavorites'

const props = withDefaults(defineProps<{
  recipe: FavoriteRecipe
  floating?: boolean
  showLabel?: boolean
}>(), {
  floating: false,
  showLabel: false,
})

const { isFavorite, toggleFavorite } = useFavorites()
const active = computed(() => isFavorite(props.recipe.id))
</script>

<style scoped>
.favorite-button {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  gap: 7px;
  height: 36px;
  padding: 0 13px;
  border: 1px solid rgba(242, 239, 231, 0.16);
  border-radius: 999px;
  background: rgba(11, 12, 10, 0.5);
  color: var(--muted);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
  backdrop-filter: blur(8px);
  transition: color 0.2s ease, border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.favorite-button:hover {
  border-color: rgba(213, 237, 139, 0.5);
  color: var(--accent);
  transform: translateY(-1px);
}

.favorite-button svg {
  width: 17px;
  height: 17px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.7;
  transition: fill 0.2s ease;
}

.favorite-button.is-favorite {
  border-color: rgba(232, 201, 138, 0.5);
  background: rgba(232, 201, 138, 0.08);
  color: #e8c98a;
}

.favorite-button.is-favorite svg {
  fill: currentColor;
}

.favorite-button--floating {
  position: absolute;
  z-index: 2;
  top: 15px;
  right: 15px;
  width: 35px;
  height: 35px;
  padding: 0;
}

@media (prefers-reduced-motion: reduce) {
  .favorite-button {
    transition: none;
  }
}
</style>
