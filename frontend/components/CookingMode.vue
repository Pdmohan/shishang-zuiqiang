<template>
  <button type="button" class="cook-mode-trigger" @click="startCooking">
    <UIcon name="i-ri-play-circle-line" size="17" />
    进入做饭模式
  </button>

  <Teleport to="body">
    <Transition name="cook-mode">
      <div v-if="open" class="cook-mode-overlay" role="dialog" aria-modal="true" :aria-label="`${recipeName} 做饭模式`">
        <div class="cook-mode-shell">
          <header class="cook-mode-head">
            <div>
              <p>Step cooking</p>
              <h2>{{ recipeName }}</h2>
            </div>
            <div class="cook-mode-timer">
              <UIcon name="i-ri-timer-line" size="15" />
              {{ elapsedText }}
            </div>
            <button type="button" class="cook-close" aria-label="退出做饭模式" @click="close">
              <UIcon name="i-ri-close-line" size="20" />
            </button>
          </header>

          <div class="cook-progress" aria-hidden="true">
            <span :style="{ width: `${progress}%` }" />
          </div>

          <main class="cook-stage">
            <div class="cook-step-meta">
              <span>Step {{ String(current + 1).padStart(2, '0') }}</span>
              <em>{{ current + 1 }} / {{ steps.length }}</em>
            </div>
            <Transition name="cook-step" mode="out-in">
              <p :key="current" class="cook-step-text">{{ steps[current] }}</p>
            </Transition>
            <p class="cook-hint">准备好就点下一步，整个流程会保留在当前页面。</p>
          </main>

          <footer class="cook-mode-foot">
            <button type="button" class="cook-secondary" :disabled="current === 0" @click="previous">
              <UIcon name="i-ri-arrow-left-line" size="18" />
              上一步
            </button>

            <div class="cook-dots" aria-hidden="true">
              <button
                v-for="(_, index) in steps"
                :key="index"
                type="button"
                :class="{ active: index === current, done: index < current }"
                @click="current = index"
              />
            </div>

            <button
              v-if="current < steps.length - 1"
              type="button"
              class="cook-primary"
              @click="next"
            >
              下一步
              <UIcon name="i-ri-arrow-right-line" size="18" />
            </button>
            <button v-else type="button" class="cook-primary done" @click="complete">
              <UIcon name="i-ri-check-double-line" size="18" />
              完成并记录
            </button>
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
const props = defineProps<{
  recipeName: string
  steps: string[]
}>()

const emit = defineEmits<{
  complete: []
}>()

const open = ref(false)
const current = ref(0)
const elapsed = ref(0)
let timer: ReturnType<typeof setInterval> | undefined

const progress = computed(() =>
  props.steps.length <= 1 ? 100 : Math.round((current.value / (props.steps.length - 1)) * 100),
)

const elapsedText = computed(() => {
  const minutes = Math.floor(elapsed.value / 60)
  const seconds = elapsed.value % 60
  return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`
})

function resetTimer() {
  if (timer) clearInterval(timer)
  timer = undefined
  elapsed.value = 0
}

function startCooking() {
  if (!props.steps.length) return

  current.value = 0
  open.value = true
  resetTimer()
  timer = setInterval(() => {
    elapsed.value += 1
  }, 1000)
}

function close() {
  open.value = false
  resetTimer()
}

function previous() {
  if (current.value > 0) current.value -= 1
}

function next() {
  if (current.value < props.steps.length - 1) current.value += 1
}

function complete() {
  emit('complete')
  close()
}

function handleKey(event: KeyboardEvent) {
  if (!open.value) return

  if (event.key === 'Escape') close()
  if (event.key === 'ArrowLeft') previous()
  if (event.key === 'ArrowRight' || event.key === ' ') {
    event.preventDefault()
    next()
  }
}

watch(open, (value: boolean) => {
  if (typeof document === 'undefined') return
  document.body.style.overflow = value ? 'hidden' : ''
})

onMounted(() => window.addEventListener('keydown', handleKey))

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKey)
  if (timer) clearInterval(timer)
  if (typeof document !== 'undefined') document.body.style.overflow = ''
})
</script>

<style scoped>
.cook-mode-trigger {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 12px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
  transition: filter 0.2s ease, transform 0.2s ease;
}

.cook-mode-trigger:hover {
  filter: brightness(1.08);
  transform: translateY(-1px);
}

.cook-mode-overlay {
  position: fixed;
  inset: 0;
  z-index: 90;
  display: grid;
  place-items: center;
  padding: 20px;
  background: rgba(7, 8, 6, 0.88);
  backdrop-filter: blur(18px);
}

.cook-mode-shell {
  display: flex;
  flex-direction: column;
  width: min(760px, 100%);
  min-height: min(680px, calc(100vh - 40px));
  overflow: hidden;
  border: 1px solid var(--line-strong);
  border-radius: 28px;
  background:
    radial-gradient(500px 300px at 100% 0%, color-mix(in srgb, var(--accent) 8%, transparent), transparent 72%),
    var(--bg-elevated);
  color: var(--text);
  box-shadow: 0 40px 100px rgba(0, 0, 0, 0.6);
}

.cook-mode-head {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto 34px;
  gap: 16px;
  align-items: center;
  padding: 24px 26px;
  border-bottom: 1px solid var(--line);
}

.cook-mode-head p {
  margin: 0 0 4px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 10px;
  font-style: italic;
  letter-spacing: 0.12em;
}

.cook-mode-head h2 {
  margin: 0;
  font-size: 23px;
  letter-spacing: -0.03em;
}

.cook-mode-timer {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 10px;
  border: 1px solid var(--line);
  border-radius: 999px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 13px;
  font-style: italic;
}

.cook-close {
  display: grid;
  width: 34px;
  height: 34px;
  padding: 0;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 50%;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
}

.cook-close:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.cook-progress {
  height: 4px;
  background: var(--line);
}

.cook-progress span {
  display: block;
  height: 100%;
  background: linear-gradient(90deg, var(--gold), var(--accent));
  transition: width 0.35s ease;
}

.cook-stage {
  display: flex;
  flex: 1;
  flex-direction: column;
  justify-content: center;
  padding: 46px clamp(28px, 7vw, 74px);
}

.cook-step-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  color: var(--accent);
}

.cook-step-meta span {
  font-family: Georgia, "Times New Roman", serif;
  font-size: 13px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.cook-step-meta em {
  color: var(--faint);
  font-size: 10px;
  font-style: normal;
}

.cook-step-text {
  margin: 34px 0 0;
  font-size: clamp(28px, 4.8vw, 48px);
  font-weight: 650;
  line-height: 1.35;
  letter-spacing: -0.04em;
}

.cook-hint {
  margin: 30px 0 0;
  color: var(--faint);
  font-size: 11px;
}

.cook-mode-foot {
  display: flex;
  align-items: center;
  gap: 18px;
  padding: 20px 26px;
  border-top: 1px solid var(--line);
}

.cook-primary,
.cook-secondary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  height: 43px;
  padding: 0 18px;
  border-radius: 999px;
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.cook-primary {
  margin-left: auto;
  border: 1px solid var(--accent);
  background: var(--accent);
  color: var(--on-accent);
}

.cook-primary.done {
  border-color: var(--gold);
  background: var(--gold);
  color: #17130d;
}

.cook-secondary {
  border: 1px solid var(--line-strong);
  background: transparent;
  color: var(--muted);
}

.cook-secondary:disabled {
  opacity: 0.35;
  cursor: default;
}

.cook-dots {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 5px;
}

.cook-dots button {
  width: 6px;
  height: 6px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: var(--line-strong);
  cursor: pointer;
  transition: width 0.2s ease, background 0.2s ease;
}

.cook-dots button.done {
  background: color-mix(in srgb, var(--accent) 55%, var(--line-strong));
}

.cook-dots button.active {
  width: 20px;
  border-radius: 999px;
  background: var(--accent);
}

.cook-mode-enter-active,
.cook-mode-leave-active {
  transition: opacity 0.22s ease;
}

.cook-mode-enter-from,
.cook-mode-leave-to {
  opacity: 0;
}

.cook-mode-enter-active .cook-mode-shell,
.cook-mode-leave-active .cook-mode-shell {
  transition: transform 0.26s ease;
}

.cook-mode-enter-from .cook-mode-shell,
.cook-mode-leave-to .cook-mode-shell {
  transform: translateY(12px) scale(0.985);
}

.cook-step-enter-active,
.cook-step-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.cook-step-enter-from {
  opacity: 0;
  transform: translateY(10px);
}

.cook-step-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}

@media (max-width: 640px) {
  .cook-mode-overlay {
    padding: 0;
  }

  .cook-mode-shell {
    width: 100%;
    min-height: 100dvh;
    border-radius: 0;
  }

  .cook-mode-head {
    padding: 18px 18px 16px;
  }

  .cook-mode-timer {
    display: none;
  }

  .cook-stage {
    padding: 30px 22px;
  }

  .cook-mode-foot {
    flex-wrap: wrap;
    padding: 16px 18px 22px;
  }

  .cook-dots {
    order: 3;
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .cook-mode-trigger,
  .cook-progress span,
  .cook-mode-enter-active,
  .cook-mode-leave-active,
  .cook-step-enter-active,
  .cook-step-leave-active {
    transition: none;
  }
}
</style>
