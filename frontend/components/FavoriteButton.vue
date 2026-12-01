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
    <UIcon :name="active ? 'i-ri-heart-3-fill' : 'i-ri-heart-3-line'" size="17" />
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
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: var(--surface-strong);
  color: var(--muted);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
  backdrop-filter: blur(8px);
  transition: color 0.2s ease, border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.favorite-button:hover {
  border-color: var(--accent);
  color: var(--accent);
  transform: translateY(-1px);
}

.favorite-button.is-favorite {
  border-color: var(--gold);
  background: var(--gold-soft);
  color: var(--gold);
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
