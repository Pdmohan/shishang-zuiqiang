<template>
  <aside class="daily-note reveal" style="--reveal-delay: 120ms">
    <div class="note-head">
      <span>今日小纸条</span>
      <UIcon name="i-ri-lightbulb-flash-line" size="22" />
    </div>

    <div class="note-body" aria-live="polite">
      <Transition name="note" mode="out-in">
        <div :key="tips[current].id" class="note-slide">
          <p class="note-label">{{ tips[current].label }}</p>
          <p class="note-text">{{ tips[current].text }}</p>
        </div>
      </Transition>
    </div>

    <div class="note-dots" role="group" aria-label="切换小贴士">
      <button
        v-for="(tip, index) in tips"
        :key="tip.id"
        type="button"
        :class="{ active: index === current }"
        :aria-label="`第 ${index + 1} 条小贴士`"
        :aria-pressed="index === current"
        @click="showTip(index)"
      />
    </div>
  </aside>
</template>

<script setup lang="ts">
const tips = [
  { id: 'tomato', label: '火候', text: '番茄先炒出汁，再倒回鸡蛋，颜色会更红，味道也更融合。' },
  { id: 'greens', label: '顺序', text: '青菜大火快炒，盐放到出锅前，叶子不容易出水发黄。' },
  { id: 'noodles', label: '小技巧', text: '煮面时加一小勺油，面条更清爽，也不容易粘成一团。' },
  { id: 'choice', label: '选择困难', text: '实在不知道吃什么，就去收藏夹翻一翻，答案往往早就在那里。' },
]

const current = ref(0)
let timer: ReturnType<typeof setInterval> | undefined

function showTip(index: number) {
  current.value = index
}

onMounted(() => {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

  timer = setInterval(() => {
    current.value = (current.value + 1) % tips.length
  }, 6000)
})

onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})
</script>

<style scoped>
.daily-note {
  display: flex;
  flex-direction: column;
  min-height: 100%;
  padding: 26px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(320px 220px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.note-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  color: var(--gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.14em;
}

.note-body {
  display: flex;
  flex: 1;
  align-items: center;
  min-height: 156px;
  padding: 18px 0;
}

.note-slide {
  width: 100%;
}

.note-label {
  margin: 0 0 10px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 14px;
  font-style: italic;
}

.note-text {
  margin: 0;
  font-size: clamp(18px, 1.8vw, 24px);
  line-height: 1.6;
  letter-spacing: -0.02em;
}

.note-dots {
  display: flex;
  gap: 7px;
}

.note-dots button {
  width: 7px;
  height: 7px;
  padding: 0;
  border: 0;
  border-radius: 999px;
  background: var(--line-strong);
  cursor: pointer;
  transition: width 0.25s ease, background 0.25s ease;
}

.note-dots button.active {
  width: 22px;
  background: var(--gold);
}

.note-enter-active,
.note-leave-active {
  transition: opacity 0.28s ease, transform 0.28s ease;
}

.note-enter-from {
  opacity: 0;
  transform: translateY(10px);
}

.note-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}

@media (prefers-reduced-motion: reduce) {
  .note-enter-active,
  .note-leave-active,
  .note-dots button {
    transition: none;
  }
}
</style>
