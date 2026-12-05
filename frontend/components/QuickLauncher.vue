<template>
  <Teleport to="body">
    <Transition name="quick-launch">
      <div v-if="isOpen" class="quick-launch-overlay" role="presentation" @click.self="close">
        <section class="quick-launch" role="dialog" aria-modal="true" aria-label="快速打开">
          <label class="search-row">
            <UIcon name="i-ri-search-line" size="18" />
            <input
              ref="searchInput"
              v-model.trim="query"
              type="search"
              placeholder="搜索页面，快速跳转"
              @keydown="handleKeydown"
            >
            <kbd>Esc</kbd>
          </label>

          <div class="result-scroll" aria-live="polite">
            <p class="group-label">页面</p>
            <button
              v-for="(page, index) in filteredPages"
              :key="page.to"
              type="button"
              class="result-item"
              :class="{ active: index === activeIndex }"
              @mouseenter="activeIndex = index"
              @click="goTo(page.to)"
            >
              <span class="result-icon"><UIcon :name="page.icon" size="18" /></span>
              <span class="result-copy">
                <strong>{{ page.name }}</strong>
                <small>{{ page.meta }}</small>
              </span>
              <UIcon name="i-ri-arrow-right-up-line" size="15" />
            </button>

            <div v-if="!filteredPages.length" class="empty-state">
              <p>没有匹配的页面。</p>
            </div>
          </div>

          <footer class="launcher-foot">
            <span><kbd>↑</kbd><kbd>↓</kbd> 选择</span>
            <span><kbd>Enter</kbd> 打开</span>
            <span><kbd>Ctrl</kbd><kbd>K</kbd> 呼出</span>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
interface LauncherPage {
  to: string
  icon: string
  name: string
  meta: string
}

const pages: LauncherPage[] = [
  { to: '/', icon: 'i-ri-home-5-line', name: '首页', meta: '今日推荐与饭桌灵感' },
  { to: '/recipes', icon: 'i-ri-book-open-line', name: '菜谱', meta: '搜索、筛选全部菜谱' },
  { to: '/ingredients', icon: 'i-ri-leaf-line', name: '食材', meta: '按食材查找可做的菜' },
  { to: '/favorites', icon: 'i-ri-heart-3-line', name: '收藏', meta: '查看已收藏菜谱' },
  { to: '/explore', icon: 'i-ri-compass-3-line', name: '探索', meta: '校园餐桌玩法' },
  { to: '/health', icon: 'i-ri-heart-pulse-line', name: '健康饮食', meta: '生成平衡饭单' },
  { to: '/planner', icon: 'i-ri-calendar-2-line', name: '一周饭单', meta: '排餐并汇总购物清单' },
  { to: '/canteens', icon: 'i-ri-store-3-line', name: '食堂窗口', meta: '营业时间与排队情况' },
  { to: '/meetups', icon: 'i-ri-group-line', name: '拼饭广场', meta: '发起或加入校园饭局' },
  { to: '/fridge', icon: 'i-ri-fridge-line', name: '冰箱模式', meta: '看看现有食材能做什么' },
  { to: '/submit', icon: 'i-ri-quill-pen-line', name: '投稿菜谱', meta: '贡献拿手菜' },
  { to: '/account', icon: 'i-ri-user-3-line', name: '我的账号', meta: '资料、偏好与健康档案' },
]

const route = useRoute()
const router = useRouter()
const { isOpen, close } = useQuickLauncher()
const query = ref('')
const activeIndex = ref(0)
const searchInput = ref<HTMLInputElement | null>(null)

const filteredPages = computed(() => {
  const word = query.value.toLowerCase()
  if (!word) return pages
  return pages.filter(page => `${page.name}${page.meta}`.toLowerCase().includes(word))
})

watch(filteredPages, () => {
  activeIndex.value = 0
})

function openLauncher() {
  isOpen.value = true
  query.value = ''
  activeIndex.value = 0
  nextTick(() => searchInput.value?.focus())
}

function goTo(target: string) {
  close()
  if (route.fullPath !== target) router.push(target)
}

function handleKeydown(event: KeyboardEvent) {
  if (!filteredPages.value.length) return

  if (event.key === 'ArrowDown') {
    event.preventDefault()
    activeIndex.value = (activeIndex.value + 1) % filteredPages.value.length
    return
  }

  if (event.key === 'ArrowUp') {
    event.preventDefault()
    activeIndex.value = (activeIndex.value - 1 + filteredPages.value.length) % filteredPages.value.length
    return
  }

  if (event.key === 'Enter') {
    const target = filteredPages.value[activeIndex.value]
    if (target) goTo(target.to)
  }
}

function handleGlobalKeydown(event: KeyboardEvent) {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    isOpen.value ? close() : openLauncher()
    return
  }

  if (isOpen.value && event.key === 'Escape') close()
}

onMounted(() => document.addEventListener('keydown', handleGlobalKeydown))
onBeforeUnmount(() => document.removeEventListener('keydown', handleGlobalKeydown))
</script>

<style scoped>
.quick-launch-overlay {
  position: fixed;
  z-index: 90;
  inset: 0;
  padding: 12vh 20px 20px;
  background: var(--overlay);
  backdrop-filter: blur(16px);
}

.quick-launch {
  display: flex;
  flex-direction: column;
  width: min(680px, 100%);
  max-height: min(620px, 72vh);
  margin: 0 auto;
  overflow: hidden;
  border: 1px solid var(--line-strong);
  border-radius: 24px;
  background: var(--bg-elevated);
  box-shadow: 0 28px 80px var(--shadow);
}

.search-row {
  display: flex;
  flex: none;
  align-items: center;
  gap: 11px;
  padding: 17px 18px;
  border-bottom: 1px solid var(--line);
  color: var(--muted);
}

.search-row input {
  flex: 1;
  min-width: 0;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 16px;
}

.search-row input::placeholder {
  color: var(--placeholder);
}

.search-row kbd {
  padding: 3px 7px;
  border: 1px solid var(--line-strong);
  border-radius: 7px;
  background: var(--surface);
  color: var(--muted);
  font: 600 12px/1 Inter, sans-serif;
}

.result-scroll {
  overflow: auto;
  padding: 8px;
}

.group-label {
  margin: 9px 12px 5px;
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.result-item {
  display: grid;
  grid-template-columns: 34px minmax(0, 1fr) 20px;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 10px 12px;
  border: 1px solid transparent;
  border-radius: 14px;
  background: transparent;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition: background 0.18s ease, border-color 0.18s ease, transform 0.18s ease;
}

.result-item:hover,
.result-item.active {
  border-color: color-mix(in srgb, var(--accent) 28%, var(--line));
  background: color-mix(in srgb, var(--accent) 7%, transparent);
  transform: translateX(2px);
}

.result-icon {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border-radius: 11px;
  background: var(--surface);
  color: var(--accent);
}

.result-copy {
  min-width: 0;
}

.result-copy strong {
  display: block;
  overflow: hidden;
  font-size: 14px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.result-copy small {
  display: block;
  margin-top: 3px;
  overflow: hidden;
  color: var(--muted);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.empty-state {
  padding: 40px 16px;
  color: var(--muted);
  font-size: 13px;
  text-align: center;
}

.launcher-foot {
  display: flex;
  justify-content: flex-end;
  gap: 16px;
  flex: none;
  padding: 11px 18px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 12px;
}

.launcher-foot span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.launcher-foot kbd {
  padding: 2px 5px;
  border: 1px solid var(--line-strong);
  border-radius: 6px;
  background: var(--surface);
  font: 600 12px/1 Inter, sans-serif;
}

.quick-launch-enter-active,
.quick-launch-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.quick-launch-enter-from,
.quick-launch-leave-to {
  opacity: 0;
}

.quick-launch-enter-from .quick-launch,
.quick-launch-leave-to .quick-launch {
  transform: translateY(-14px) scale(0.98);
}

@media (prefers-reduced-motion: reduce) {
  .quick-launch-enter-active,
  .quick-launch-leave-active,
  .result-item {
    transition: none;
  }
}
</style>
