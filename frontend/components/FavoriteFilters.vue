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
      <div class="sort-field">
        <span id="favorite-sort-label">排序</span>
        <div ref="sortRoot" class="sort-select">
          <button
            type="button"
            class="sort-trigger"
            aria-haspopup="listbox"
            :aria-label="`排序：${sortLabel}`"
            :aria-expanded="sortOpen"
            @click="sortOpen = !sortOpen"
            @keydown.down.prevent="sortOpen = true"
            @keydown.esc="sortOpen = false"
          >
            {{ sortLabel }}
            <UIcon name="i-ri-arrow-down-s-line" size="15" />
          </button>
          <Transition name="sort-menu">
            <div
              v-if="sortOpen"
              class="sort-menu"
              role="listbox"
              aria-label="排序选项"
              @keydown.esc="sortOpen = false"
            >
              <button
                v-for="option in sortOptions"
                :key="option.value"
                type="button"
                role="option"
                class="sort-option"
                :class="{ active: sort === option.value }"
                :aria-selected="sort === option.value"
                @click="chooseSort(option.value)"
              >
                <span>{{ option.label }}</span>
                <UIcon v-if="sort === option.value" name="i-ri-check-line" size="13" />
              </button>
            </div>
          </Transition>
        </div>
      </div>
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
const sortOpen = ref(false)
const sortRoot = ref<HTMLElement | null>(null)

const sortOptions = [
  { value: 'default', label: '默认顺序' },
  { value: 'fastest', label: '最快优先' },
  { value: 'name', label: '按名称' },
]

const sortLabel = computed(() =>
  sortOptions.find(option => option.value === sort.value)?.label ?? '默认顺序',
)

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

function chooseSort(value: string) {
  sort.value = value
  sortOpen.value = false
}

function handleOutsidePointer(event: PointerEvent) {
  if (!sortRoot.value?.contains(event.target as Node)) sortOpen.value = false
}

onMounted(() => document.addEventListener('pointerdown', handleOutsidePointer))
onBeforeUnmount(() => document.removeEventListener('pointerdown', handleOutsidePointer))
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

.sort-select {
  position: relative;
}

.sort-trigger {
  display: inline-flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-width: 118px;
  height: 32px;
  padding: 0 9px 0 11px;
  border: 1px solid var(--line);
  border-radius: 10px;
  outline: none;
  background: var(--bg-elevated);
  color: var(--text);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.sort-trigger:hover,
.sort-trigger[aria-expanded="true"] {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 10%, transparent);
}

.sort-trigger :deep(.iconify) {
  color: var(--faint);
  transition: transform 0.2s ease;
}

.sort-trigger[aria-expanded="true"] :deep(.iconify) {
  transform: rotate(180deg);
}

.sort-menu {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  z-index: 40;
  display: grid;
  min-width: 154px;
  padding: 5px;
  border: 1px solid var(--line-strong);
  border-radius: 12px;
  background: var(--bg-elevated);
  box-shadow: 0 18px 44px var(--shadow);
}

.sort-option {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  width: 100%;
  padding: 8px 9px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
  text-align: left;
  cursor: pointer;
  transition: background 0.18s ease, color 0.18s ease;
}

.sort-option:hover {
  background: var(--surface-hover);
}

.sort-option.active {
  background: color-mix(in srgb, var(--accent) 13%, var(--surface));
  color: var(--accent);
  font-weight: 700;
}

.sort-option :deep(.iconify) {
  color: var(--accent);
}

.sort-menu-enter-active,
.sort-menu-leave-active {
  transition: opacity 0.16s ease, transform 0.16s ease;
}

.sort-menu-enter-from,
.sort-menu-leave-to {
  opacity: 0;
  transform: translateY(-4px);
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
