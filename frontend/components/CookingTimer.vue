<template>
  <section class="cooking-timer reveal" :class="{ running, completed }">
    <div class="timer-copy">
      <p class="panel-kicker">Cook timer</p>
      <h3>厨房计时器</h3>
      <p>{{ completed ? '时间到，检查一下火候。' : `按 ${defaultMinutes} 分钟参考时长倒计时。` }}</p>

      <div class="timer-actions">
        <button type="button" class="timer-primary" @click="toggleTimer">
          <UIcon :name="running ? 'i-ri-pause-line' : 'i-ri-play-line'" size="15" />
          {{ running ? '暂停' : '开始计时' }}
        </button>
        <button type="button" class="timer-secondary" @click="resetTimer">重置</button>
        <button type="button" class="timer-secondary" @click="addMinute">+1 分钟</button>
      </div>
    </div>

    <div class="timer-dial">
      <svg viewBox="0 0 120 120" aria-hidden="true">
        <circle class="dial-track" cx="60" cy="60" r="50" />
        <circle
          class="dial-progress"
          cx="60"
          cy="60"
          r="50"
          :stroke-dasharray="circumference"
          :stroke-dashoffset="dashOffset"
        />
      </svg>
      <div class="dial-copy">
        <strong>{{ displayTime }}</strong>
        <span>{{ completed ? '完成' : running ? '计时中' : '待开始' }}</span>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const props = defineProps<{
  defaultMinutes: number
}>()

const circumference = 2 * Math.PI * 50
const totalSeconds = computed(() => Math.max(60, Math.round(props.defaultMinutes * 60)))
const remainingSeconds = ref(totalSeconds.value)
const running = ref(false)
const completed = ref(false)

let timer: ReturnType<typeof setInterval> | undefined

const displayTime = computed(() => {
  const minutes = Math.floor(remainingSeconds.value / 60)
  const seconds = remainingSeconds.value % 60
  return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`
})

const progress = computed(() => remainingSeconds.value / totalSeconds.value)
const dashOffset = computed(() => circumference * (1 - progress.value))

function stopTimer() {
  if (timer) {
    clearInterval(timer)
    timer = undefined
  }
}

function startTimer() {
  stopTimer()

  if (completed.value) {
    remainingSeconds.value = totalSeconds.value
    completed.value = false
  }

  running.value = true
  timer = setInterval(() => {
    if (remainingSeconds.value <= 1) {
      remainingSeconds.value = 0
      running.value = false
      completed.value = true
      stopTimer()
      return
    }

    remainingSeconds.value -= 1
  }, 1000)
}

function toggleTimer() {
  if (running.value) {
    running.value = false
    stopTimer()
  } else {
    startTimer()
  }
}

function resetTimer() {
  stopTimer()
  running.value = false
  completed.value = false
  remainingSeconds.value = totalSeconds.value
}

function addMinute() {
  stopTimer()
  completed.value = false
  running.value = false
  remainingSeconds.value += 60
}

watch(totalSeconds, resetTimer)

onBeforeUnmount(stopTimer)
</script>

<style scoped>
.cooking-timer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 22px;
  margin-top: 18px;
  padding: 18px;
  border: 1px solid color-mix(in srgb, var(--gold) 28%, var(--line));
  border-radius: 18px;
  background:
    radial-gradient(240px 150px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface);
  transition: border-color 0.3s ease, background 0.3s ease;
}

.cooking-timer.running {
  border-color: color-mix(in srgb, var(--accent) 55%, var(--line));
}

.cooking-timer.completed {
  background:
    radial-gradient(240px 150px at 100% 0%, color-mix(in srgb, var(--accent) 14%, transparent), transparent 72%),
    var(--surface);
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.timer-copy h3 {
  margin: 0;
  font-size: 18px;
  letter-spacing: -0.02em;
}

.timer-copy p:not(.panel-kicker) {
  margin: 6px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}

.timer-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
  margin-top: 13px;
}

.timer-primary,
.timer-secondary {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 30px;
  padding: 0 10px;
  border-radius: 999px;
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.timer-primary {
  border: 1px solid var(--accent);
  background: var(--accent);
  color: var(--on-accent);
}

.timer-secondary {
  border: 1px solid var(--line-strong);
  background: transparent;
  color: var(--muted);
}

.timer-primary:hover,
.timer-secondary:hover {
  filter: brightness(1.08);
}

.timer-dial {
  position: relative;
  display: grid;
  width: 116px;
  height: 116px;
  flex: none;
  place-items: center;
}

.timer-dial svg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  transform: rotate(-90deg);
}

.timer-dial circle {
  fill: none;
  stroke-width: 5;
}

.dial-track {
  stroke: var(--line);
}

.dial-progress {
  stroke: var(--gold);
  stroke-linecap: round;
  transition: stroke-dashoffset 0.35s linear, stroke 0.3s ease;
}

.running .dial-progress {
  stroke: var(--accent);
}

.dial-copy {
  display: grid;
  justify-items: center;
  gap: 3px;
}

.dial-copy strong {
  color: var(--text);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 23px;
  font-style: italic;
  font-weight: 400;
}

.dial-copy span {
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.06em;
}

.running .dial-copy span {
  color: var(--accent);
}

@media (max-width: 520px) {
  .cooking-timer {
    align-items: flex-start;
    flex-direction: column;
  }

  .timer-dial {
    align-self: center;
  }
}

@media (prefers-reduced-motion: reduce) {
  .cooking-timer,
  .dial-progress,
  .timer-primary,
  .timer-secondary {
    transition: none;
  }
}
</style>
