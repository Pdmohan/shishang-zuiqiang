<template>
  <details ref="menu" class="theme-menu">
    <summary
      class="theme-trigger"
      :aria-label="`主题：${modeLabel}，点击选择外观`"
      :title="`主题：${modeLabel}`"
    >
      <UIcon :name="isDark ? 'i-ri-moon-line' : 'i-ri-sun-line'" size="17" />
    </summary>

    <div class="theme-popover">
      <p class="theme-title">外观</p>

      <button
        v-for="option in options"
        :key="option.value"
        type="button"
        class="theme-option"
        :class="{ active: mode === option.value }"
        @click="choose(option.value)"
      >
        <UIcon :name="option.icon" size="17" />
        <span>{{ option.label }}</span>
        <UIcon v-if="mode === option.value" name="i-ri-check-line" size="16" class="check" />
      </button>

      <p class="theme-hint">{{ autoDescription }}</p>
    </div>
  </details>
</template>

<script setup lang="ts">
import type { ThemeMode } from '~/composables/useTheme'

const { mode, modeLabel, autoDescription, isDark, setMode } = useTheme()
const menu = ref<HTMLDetailsElement | null>(null)

const options: Array<{ value: ThemeMode, label: string, icon: string }> = [
  { value: 'auto', label: '跟随时间', icon: 'i-ri-time-line' },
  { value: 'light', label: '浅色', icon: 'i-ri-sun-line' },
  { value: 'dark', label: '深色', icon: 'i-ri-moon-line' },
]

function choose(nextMode: ThemeMode) {
  setMode(nextMode)
  menu.value?.removeAttribute('open')
}

function closeOnOutsideClick(event: MouseEvent) {
  if (!menu.value?.open) return
  if (event.target instanceof Node && menu.value.contains(event.target)) return
  menu.value.removeAttribute('open')
}

onMounted(() => document.addEventListener('click', closeOnOutsideClick))
onBeforeUnmount(() => document.removeEventListener('click', closeOnOutsideClick))
</script>

<style scoped>
.theme-menu {
  position: relative;
  flex: none;
}

.theme-trigger {
  display: grid;
  width: 34px;
  height: 34px;
  padding: 0;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface-soft);
  color: var(--muted);
  cursor: pointer;
  list-style: none;
  transition: color 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}

.theme-trigger::-webkit-details-marker {
  display: none;
}

.theme-trigger:hover,
.theme-menu[open] .theme-trigger {
  border-color: var(--accent);
  color: var(--accent);
}

.theme-popover {
  position: absolute;
  z-index: 40;
  top: calc(100% + 10px);
  right: 0;
  width: 220px;
  padding: 12px;
  border: 1px solid var(--line-strong);
  border-radius: 16px;
  background: var(--bg-elevated);
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.28);
}

.theme-title {
  margin: 0 0 8px;
  padding: 0 8px;
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.theme-option {
  display: grid;
  grid-template-columns: 20px 1fr 20px;
  align-items: center;
  gap: 8px;
  width: 100%;
  height: 38px;
  padding: 0 9px;
  border: 0;
  border-radius: 9px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 13px;
  text-align: left;
  cursor: pointer;
}

.theme-option:hover {
  background: var(--surface);
  color: var(--text);
}

.theme-option.active {
  color: var(--accent);
}

.theme-option .check {
  justify-self: end;
}

.theme-hint {
  margin: 8px 0 0;
  padding: 10px 8px 2px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 12px;
  line-height: 1.6;
}
</style>
