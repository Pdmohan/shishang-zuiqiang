<template>
  <div class="favorite-filters">
    <label class="favorite-search">
      <UIcon name="i-ri-search-line" size="16" />
      <input v-model.trim="keyword" type="search" placeholder="搜索收藏菜谱" aria-label="搜索收藏菜谱">
      <button v-if="keyword" type="button" aria-label="清空搜索" @click="keyword = ''">
        <UIcon name="i-ri-close-line" size="15" />
      </button>
    </label>

    <div class="filter-row">
      <span>分类</span>
      <div class="chip-row">
        <button
          type="button"
          class="filter-chip"
          :class="{ active: category === '' }"
          :aria-pressed="category === ''"
          @click="category = ''"
        >
          全部
        </button>
        <button
          v-for="name in categoryOptions"
          :key="name"
          type="button"
          class="filter-chip"
          :class="{ active: category === name }"
          :aria-pressed="category === name"
          @click="category = category === name ? '' : name"
        >
          {{ name }}
        </button>
      </div>
    </div>

    <div class="filter-row">
      <span>口味</span>
      <div class="chip-row">
        <button
          v-for="option in tasteOptions"
          :key="option.value"
          type="button"
          class="filter-chip"
          :class="{ active: taste === option.value }"
          :aria-pressed="taste === option.value"
          @click="taste = taste === option.value ? '' : option.value"
        >
          {{ option.label }}
        </button>
      </div>
    </div>

    <div class="filter-bottom">
      <label class="sort-field">
        <span>排序</span>
        <select v-model="sort">
          <option value="default">默认顺序</option>
          <option value="fastest">最快优先</option>
          <option value="name">按名称</option>
        </select>
      </label>
      <button v-if="hasFilters" type="button" class="reset-link" @click="reset">
        重置筛选
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { FavoriteRecipe } from '~/composables/useFavorites'

const props = defineProps<{
  favorites: FavoriteRecipe[]
}>()

const keyword = defineModel<string>('keyword', { default: '' })
const category = defineModel<string>('category', { default: '' })
const taste = defineModel<string>('taste', { default: '' })
const sort = defineModel<string>('sort', { default: 'default' })

const categoryOptions = computed(() =>
  [...new Set(props.favorites.map(recipe => recipe.categoryName).filter(Boolean))],
)

const tasteOptions = [
  { value: '酸甜', label: '酸甜' },
  { value: '辣', label: '香辣' },
  { value: '清', label: '清爽' },
  { value: '鲜', label: '鲜香' },
]

const hasFilters = computed(() =>
  keyword.value !== ''
  || category.value !== ''
  || taste.value !== ''
  || sort.value !== 'default',
)

function reset() {
  keyword.value = ''
  category.value = ''
  taste.value = ''
  sort.value = 'default'
}
</script>

<style scoped>
.favorite-filters {
  display: grid;
  gap: 12px;
  margin-bottom: 20px;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background: var(--surface-soft);
}

.favorite-search {
  display: flex;
  align-items: center;
  gap: 9px;
  max-width: 360px;
  height: 38px;
  padding: 0 13px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
  color: var(--muted);
  transition: border-color 0.2s ease;
}

.favorite-search:focus-within {
  border-color: var(--accent);
}

.favorite-search input {
  width: 100%;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
}

.favorite-search input::placeholder {
  color: var(--placeholder);
}

.favorite-search button {
  display: grid;
  width: 22px;
  height: 22px;
  padding: 0;
  place-items: center;
  border: 0;
  border-radius: 50%;
  background: var(--surface);
  color: var(--muted);
  cursor: pointer;
}

.filter-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 9px;
}

.filter-row > span,
.sort-field > span {
  color: var(--faint);
  font-size: 11px;
  letter-spacing: 0.08em;
}

.chip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.filter-chip {
  height: 27px;
  padding: 0 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.filter-chip:hover,
.filter-chip.active {
  border-color: var(--accent);
  color: var(--accent);
}

.filter-chip.active {
  background: color-mix(in srgb, var(--accent) 8%, transparent);
}

.filter-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 10px;
  border-top: 1px solid var(--line);
}

.sort-field {
  display: flex;
  align-items: center;
  gap: 8px;
}

.sort-field select {
  height: 28px;
  padding: 0 8px;
  border: 1px solid var(--line);
  border-radius: 8px;
  outline: none;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: 11px;
}

.reset-link {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
}

@media (max-width: 560px) {
  .favorite-filters {
    padding: 15px;
  }

  .favorite-search {
    max-width: none;
  }
}
</style>
