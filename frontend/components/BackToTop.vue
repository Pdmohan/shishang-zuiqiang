<template>
  <Transition name="back-top">
    <button
      v-if="visible"
      type="button"
      class="back-to-top"
      aria-label="回到顶部"
      title="回到顶部"
      @click="scrollToTop"
    >
      <svg class="progress-ring" viewBox="0 0 44 44" aria-hidden="true">
        <circle class="track" cx="22" cy="22" r="20" />
        <circle
          class="progress"
          cx="22"
          cy="22"
          r="20"
          :stroke-dasharray="circumference"
          :stroke-dashoffset="dashOffset"
        />
      </svg>
      <UIcon name="i-ri-arrow-up-line" size="20" />
    </button>
  </Transition>
</template>

<script setup lang="ts">
const visible = ref(false)
const progress = ref(0)
const circumference = 2 * Math.PI * 20
let frame = 0

const dashOffset = computed(() => circumference * (1 - progress.value))

function updateScrollState() {
  const scrollTop = window.scrollY || document.documentElement.scrollTop
  const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight)

  progress.value = Math.min(1, Math.max(0, scrollTop / maxScroll))
  visible.value = scrollTop > 480
}

function onScroll() {
  if (frame) return

  frame = window.requestAnimationFrame(() => {
    frame = 0
    updateScrollState()
  })
}

function scrollToTop() {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' })
}

onMounted(() => {
  updateScrollState()
  window.addEventListener('scroll', onScroll, { passive: true })
  window.addEventListener('resize', onScroll)
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll)
  window.removeEventListener('resize', onScroll)
  if (frame) window.cancelAnimationFrame(frame)
})
</script>

<style scoped>
.back-to-top {
  position: fixed;
  z-index: 20;
  right: max(20px, calc((100vw - 1280px) / 2));
  bottom: 26px;
  display: grid;
  width: 50px;
  height: 50px;
  padding: 0;
  place-items: center;
  border: 1px solid var(--line-strong);
  border-radius: 50%;
  background: var(--surface-strong);
  color: var(--text);
  box-shadow: 0 14px 40px var(--shadow);
  cursor: pointer;
  backdrop-filter: blur(14px);
  transition: color 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
}

.back-to-top:hover {
  border-color: var(--accent);
  color: var(--accent);
  transform: translateY(-3px);
}

.progress-ring {
  position: absolute;
  inset: -1px;
  width: calc(100% + 2px);
  height: calc(100% + 2px);
  transform: rotate(-90deg);
  pointer-events: none;
}

.progress-ring circle {
  fill: none;
  stroke-width: 2;
}

.progress-ring .track {
  stroke: var(--line);
}

.progress-ring .progress {
  stroke: var(--accent);
  stroke-linecap: round;
  transition: stroke-dashoffset 0.12s linear;
}

.back-top-enter-active,
.back-top-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.back-top-enter-from,
.back-top-leave-to {
  opacity: 0;
  transform: translateY(8px) scale(0.94);
}

@media (max-width: 640px) {
  .back-to-top {
    right: 16px;
    bottom: 18px;
    width: 46px;
    height: 46px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .back-to-top,
  .progress-ring .progress {
    transition: none;
  }
}
</style>
