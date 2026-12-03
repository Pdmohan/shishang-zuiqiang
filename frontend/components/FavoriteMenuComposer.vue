<template>
  <section class="menu-composer reveal">
    <div class="composer-head">
      <div>
        <p class="panel-kicker">Build a short menu</p>
        <h2>把收藏编成一张菜单</h2>
        <p>挑 2–4 道菜，自动算出总耗时，也可以直接复制成今晚的点菜单。</p>
      </div>
      <span class="composer-count">已选 {{ selected.length }} / 4</span>
    </div>

    <div class="composer-body">
      <div class="composer-picker">
        <div class="favorite-chips" role="group" aria-label="选择收藏菜谱">
          <button
            v-for="recipe in favorites"
            :key="recipe.id"
            type="button"
            class="favorite-chip"
            :class="{
              active: isSelected(recipe.id),
              locked: !isSelected(recipe.id) && selected.length >= 4,
            }"
            :aria-pressed="isSelected(recipe.id)"
            @click="toggleRecipe(recipe.id)"
          >
            <span class="chip-dot" :style="{ background: toneFor(recipe.category) }" />
            <span>{{ recipe.name }}</span>
            <UIcon
              :name="isSelected(recipe.id) ? 'i-ri-check-line' : 'i-ri-add-line'"
              size="13"
            />
          </button>
        </div>

        <div class="composer-actions">
          <button type="button" class="composer-primary" @click="randomize">
            <UIcon name="i-ri-shuffle-line" size="14" />
            随机配一桌
          </button>
          <button type="button" class="composer-secondary" @click="clearSelection">
            清空
          </button>
          <span v-if="note" class="composer-note">{{ note }}</span>
        </div>
      </div>

      <div class="menu-sheet">
        <div class="sheet-head">
          <span>今日小菜单</span>
          <em>{{ selected.length }} 道</em>
        </div>

        <TransitionGroup tag="ol" name="sheet-line" class="sheet-list">
          <li v-for="(recipe, index) in selected" :key="recipe.id">
            <span class="sheet-no">{{ String(index + 1).padStart(2, '0') }}</span>
            <NuxtLink :to="`/recipes/${recipe.id}`">{{ recipe.name }}</NuxtLink>
            <small>{{ recipe.time }} 分钟</small>
          </li>
        </TransitionGroup>

        <p v-if="!selected.length" class="sheet-empty">从左侧点几道菜，菜单会出现在这里。</p>

        <div class="sheet-foot">
          <span>共 {{ totalTime }} 分钟</span>
          <div class="sheet-foot-actions">
            <button type="button" class="sheet-save" :disabled="!selected.length || saveState === 'saving'" @click="saveMenu">
              <UIcon :name="saveState === 'done' ? 'i-ri-check-line' : 'i-ri-bookmark-line'" size="13" />
              {{ saveState === 'saving' ? '保存中…' : saveState === 'done' ? '已保存' : '保存菜单' }}
            </button>
            <button type="button" :disabled="!selected.length" @click="copyMenu">
              <UIcon :name="copyState === 'done' ? 'i-ri-check-line' : 'i-ri-file-copy-line'" size="13" />
              {{ copyState === 'done' ? '已复制' : copyState === 'error' ? '复制失败' : '复制菜单' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { FavoriteRecipe } from '~/composables/useFavorites'
import { recipeTone } from '~/utils/recipeTheme'

const props = defineProps<{
  favorites: FavoriteRecipe[]
}>()

const selectedIds = ref<string[]>([])
const note = ref('')
const copyState = ref<'idle' | 'done' | 'error'>('idle')
const saveState = ref<'idle' | 'saving' | 'done'>('idle')

const { save: savePlan, draft, isLoggedIn } = useMenuPlan()

let saveTimer: ReturnType<typeof setTimeout> | undefined

let noteTimer: ReturnType<typeof setTimeout> | undefined
let copyTimer: ReturnType<typeof setTimeout> | undefined

const selected = computed<FavoriteRecipe[]>(() =>
  selectedIds.value
    .map((id: string) => props.favorites.find((recipe: FavoriteRecipe) => recipe.id === id))
    .filter((recipe: FavoriteRecipe | undefined): recipe is FavoriteRecipe => Boolean(recipe)),
)

const totalTime = computed<number>(() =>
  selected.value.reduce((sum: number, recipe: FavoriteRecipe) => sum + recipe.time, 0),
)

function toneFor(category: string): string {
  return recipeTone(category).end
}

function isSelected(id: string): boolean {
  return selectedIds.value.includes(id)
}

function showNote(message: string) {
  note.value = message
  if (noteTimer) clearTimeout(noteTimer)
  noteTimer = setTimeout(() => {
    note.value = ''
  }, 2200)
}

function toggleRecipe(id: string) {
  if (isSelected(id)) {
    selectedIds.value = selectedIds.value.filter((item: string) => item !== id)
    return
  }

  if (selectedIds.value.length >= 4) {
    showNote('一张小菜单最多放 4 道菜。')
    return
  }

  selectedIds.value = [...selectedIds.value, id]
}

function randomize() {
  const shuffled = [...props.favorites]

  for (let index = shuffled.length - 1; index > 0; index -= 1) {
    const swapIndex = Math.floor(Math.random() * (index + 1))
    ;[shuffled[index], shuffled[swapIndex]] = [shuffled[swapIndex]!, shuffled[index]!]
  }

  selectedIds.value = shuffled.slice(0, Math.min(3, shuffled.length)).map(recipe => recipe.id)
  copyState.value = 'idle'
}

function clearSelection() {
  selectedIds.value = []
  copyState.value = 'idle'
}

function fallbackCopy(text: string): boolean {
  const textarea = document.createElement('textarea')
  textarea.value = text
  textarea.style.position = 'fixed'
  textarea.style.opacity = '0'
  document.body.appendChild(textarea)
  textarea.select()

  const copied = document.execCommand('copy')
  textarea.remove()
  return copied
}

async function copyMenu() {
  if (!selected.value.length) return

  const text = [
    '食上最强 · 我的收藏菜单',
    ...selected.value.map((recipe: FavoriteRecipe, index: number) => `${index + 1}. ${recipe.name} · ${recipe.time} 分钟`),
    '',
    `共 ${selected.value.length} 道 · 预计 ${totalTime.value} 分钟`,
  ].join('\n')

  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(text)
      copyState.value = 'done'
    } else {
      copyState.value = fallbackCopy(text) ? 'done' : 'error'
    }
  } catch {
    copyState.value = fallbackCopy(text) ? 'done' : 'error'
  }

  if (copyTimer) clearTimeout(copyTimer)
  copyTimer = setTimeout(() => {
    copyState.value = 'idle'
  }, 2200)
}

async function saveMenu() {
  if (!selected.value.length) return

  if (!isLoggedIn.value) {
    showNote('登录后才能把菜单保存到账号里。')
    return
  }

  saveState.value = 'saving'

  // 默认名称用浏览器本地时间，避免服务器时区（UTC）和用户看到的差 8 小时。
  const now = new Date()
  const stamp = `${now.getMonth() + 1}月${now.getDate()}日 ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`

  const saved = await savePlan({
    name: `我的菜单 · ${stamp}`,
    items: selected.value.map((recipe: FavoriteRecipe) => recipe.id),
  })

  if (!saved) {
    saveState.value = 'idle'
    showNote('保存失败，请稍后重试。')
    return
  }

  saveState.value = 'done'
  showNote('已保存到「我的菜单」。')

  if (saveTimer) clearTimeout(saveTimer)
  saveTimer = setTimeout(() => {
    saveState.value = 'idle'
  }, 2200)
}

// 从「我的菜单」点「载入编排」时，把菜谱送回这里继续编辑。
watch(
  () => draft.value.token,
  () => {
    const ids = draft.value.ids
    const valid = new Set(props.favorites.map((recipe: FavoriteRecipe) => recipe.id))
    const usable = ids.filter((id: string) => valid.has(id))

    if (!usable.length) {
      showNote('这些菜不在收藏里，没法载入编排。')
      return
    }

    selectedIds.value = usable.slice(0, 4)
    saveState.value = 'idle'
  },
)

watch(
  () => props.favorites.map((recipe: FavoriteRecipe) => recipe.id).join('|'),
  () => {
    const validIds = new Set(props.favorites.map((recipe: FavoriteRecipe) => recipe.id))
    selectedIds.value = selectedIds.value.filter((id: string) => validIds.has(id))

    if (!selectedIds.value.length) {
      selectedIds.value = props.favorites
        .slice(0, Math.min(3, props.favorites.length))
        .map((recipe: FavoriteRecipe) => recipe.id)
    }
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  if (noteTimer) clearTimeout(noteTimer)
  if (copyTimer) clearTimeout(copyTimer)
  if (saveTimer) clearTimeout(saveTimer)
})
</script>

<style scoped>
.menu-composer {
  margin-bottom: 24px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(420px 220px at 100% 0%, color-mix(in srgb, var(--accent) 6%, transparent), transparent 72%),
    var(--surface-soft);
}

.composer-head {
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

.composer-head h2 {
  margin: 0;
  font-size: 27px;
  letter-spacing: -0.035em;
}

.composer-head p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.composer-count {
  flex: none;
  color: var(--faint);
  font-size: 12px;
}

.composer-body {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(270px, 0.65fr);
  gap: 12px;
}

.composer-picker {
  display: flex;
  flex-direction: column;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background: var(--surface);
}

.favorite-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.favorite-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  min-height: 31px;
  padding: 0 10px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.favorite-chip:hover {
  border-color: var(--accent);
  color: var(--text);
  transform: translateY(-1px);
}

.favorite-chip.active {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 10%, transparent);
  color: var(--text);
}

.favorite-chip.locked {
  opacity: 0.48;
}

.chip-dot {
  width: 7px;
  height: 7px;
  flex: none;
  border-radius: 50%;
}

.favorite-chip :deep(.iconify) {
  color: var(--accent);
}

.composer-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: auto;
  padding-top: 18px;
}

.composer-primary,
.composer-secondary {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 32px;
  padding: 0 11px;
  border-radius: 999px;
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.composer-primary {
  border: 1px solid var(--accent);
  background: var(--accent);
  color: var(--on-accent);
}

.composer-secondary {
  border: 1px solid var(--line-strong);
  background: transparent;
  color: var(--muted);
}

.composer-primary:hover {
  filter: brightness(1.08);
}

.composer-secondary:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.composer-note {
  color: var(--gold);
  font-size: 12px;
}

.menu-sheet {
  display: flex;
  flex-direction: column;
  min-height: 210px;
  padding: 18px;
  border: 1px solid color-mix(in srgb, var(--gold) 26%, var(--line));
  border-radius: 18px;
  background:
    radial-gradient(220px 140px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface);
}

.sheet-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 11px;
  border-bottom: 1px solid var(--line);
  color: var(--gold);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.sheet-head em {
  color: var(--faint);
  font-family: Georgia, "Times New Roman", serif;
  font-style: italic;
}

.sheet-list {
  display: grid;
  gap: 7px;
  margin: 12px 0 0;
  padding: 0;
  list-style: none;
}

.sheet-list li {
  display: grid;
  grid-template-columns: 20px minmax(0, 1fr) auto;
  gap: 7px;
  align-items: baseline;
}

.sheet-no {
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
}

.sheet-list a {
  overflow: hidden;
  color: var(--text);
  font-size: 12px;
  text-decoration: none;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sheet-list a:hover {
  color: var(--accent);
}

.sheet-list small {
  color: var(--faint);
  font-size: 12px;
}

.sheet-empty {
  margin: 16px 0 0;
  color: var(--faint);
  font-size: 12px;
  line-height: 1.6;
}

.sheet-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: auto;
  padding-top: 14px;
  color: var(--faint);
  font-size: 12px;
}

.sheet-foot-actions {
  display: inline-flex;
  align-items: center;
  gap: 12px;
}

/* 「保存菜单」是这一栏的主操作，用底色和「复制」区分开。 */
.sheet-foot .sheet-save {
  padding: 4px 10px;
  border-radius: 999px;
  background: color-mix(in srgb, var(--accent) 12%, transparent);
  color: var(--accent);
}

.sheet-foot .sheet-save:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.sheet-foot button {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.sheet-foot button:disabled {
  opacity: 0.4;
  cursor: default;
}

.sheet-line-enter-active,
.sheet-line-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.sheet-line-enter-from,
.sheet-line-leave-to {
  opacity: 0;
  transform: translateX(5px);
}

@media (max-width: 820px) {
  .composer-body {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .menu-composer {
    padding: 18px;
  }

  .composer-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
  }

  .composer-picker,
  .menu-sheet {
    padding: 15px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .favorite-chip,
  .composer-primary,
  .composer-secondary,
  .sheet-line-enter-active,
  .sheet-line-leave-active {
    transition: none;
  }
}
</style>
