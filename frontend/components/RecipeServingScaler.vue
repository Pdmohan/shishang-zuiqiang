<template>
  <section class="serving-scaler reveal" :class="{ adjusted: servings !== recommended }">
    <span class="scaler-icon">
      <UIcon name="i-ri-team-line" size="22" />
    </span>

    <div class="scaler-copy">
      <p class="panel-kicker">Portion planner</p>
      <h2>按今天的饭量备料</h2>
      <p>
        推荐 {{ recommended }} 人份，当前 {{ servings }} 人份。
        数字用量会自动换算，“适量 / 少许”保持原样。
      </p>
    </div>

    <div class="scaler-control" role="group" aria-label="调整就餐人数">
      <button
        type="button"
        aria-label="减少一人份"
        :disabled="servings <= min"
        @click="step(-1)"
      >
        <UIcon name="i-ri-subtract-line" size="16" />
      </button>
      <label class="serving-input">
        <input
          :value="servings"
          type="number"
          inputmode="numeric"
          :min="min"
          :max="max"
          aria-label="自定义就餐人数"
          @change="applyInput"
          @blur="sanitizeInput"
        >
        <span>人份</span>
      </label>
      <button
        type="button"
        aria-label="增加一人份"
        :disabled="servings >= max"
        @click="step(1)"
      >
        <UIcon name="i-ri-add-line" size="16" />
      </button>
    </div>

    <div class="scaler-side">
      <div class="preset-row" role="group" aria-label="快捷人数">
        <button
          v-for="count in presets"
          :key="count"
          type="button"
          :class="{ active: servings === count }"
          :aria-pressed="servings === count"
          @click="setServings(count)"
        >
          {{ count }} 人
        </button>
        <button
          v-if="servings !== recommended"
          type="button"
          class="restore"
          @click="setServings(recommended)"
        >
          恢复推荐
        </button>
      </div>

      <div class="ratio-line">
        <span>用量系数</span>
        <strong>{{ ratioLabel }}</strong>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{
  recommended: number
  min?: number
  max?: number
}>(), {
  min: 1,
  max: 20,
})

const servings = defineModel<number>({ required: true })

const presets = computed(() => {
  const values = [1, 2, 3, 4, 6]
    .filter(value => value >= props.min && value <= props.max)

  if (!values.includes(props.recommended) && props.recommended <= props.max) {
    values.push(props.recommended)
  }

  return [...new Set(values)].sort((a, b) => a - b)
})

const ratioLabel = computed(() => {
  if (!props.recommended) return '原配方'

  const ratio = servings.value / props.recommended
  return Math.abs(ratio - 1) < 0.001
    ? '原配方'
    : `× ${Number(ratio.toFixed(2))}`
})

function clamp(value: number): number {
  return Math.min(props.max, Math.max(props.min, Math.round(value)))
}

function setServings(value: number) {
  servings.value = clamp(value)
}

function step(direction: number) {
  setServings(servings.value + direction)
}

function applyInput(event: Event) {
  const value = Number((event.target as HTMLInputElement).value)
  if (Number.isFinite(value)) setServings(value)
}

function sanitizeInput(event: Event) {
  const input = event.target as HTMLInputElement
  const value = Number(input.value)
  setServings(Number.isFinite(value) ? value : props.recommended)
  input.value = String(servings.value)
}
</script>

<style scoped>
.serving-scaler {
  display: grid;
  grid-template-columns: 44px minmax(0, 1fr) auto minmax(200px, 0.5fr);
  gap: 18px;
  align-items: center;
  margin-top: 22px;
  padding: 18px 20px;
  border: 1px solid var(--line);
  border-radius: 20px;
  background:
    radial-gradient(300px 160px at 0% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
  transition: border-color 0.25s ease, background 0.25s ease;
}

.serving-scaler.adjusted {
  border-color: color-mix(in srgb, var(--gold) 38%, var(--line));
  background:
    radial-gradient(320px 180px at 0% 0%, color-mix(in srgb, var(--gold) 12%, transparent), transparent 72%),
    var(--surface-soft);
}

.scaler-icon {
  display: grid;
  width: 44px;
  height: 44px;
  place-items: center;
  border-radius: 13px;
  background: var(--gold-soft);
  color: var(--gold);
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.scaler-copy h2 {
  margin: 0;
  font-size: 20px;
  letter-spacing: -0.025em;
}

.scaler-copy p:not(.panel-kicker) {
  margin: 5px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}

.scaler-control {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 4px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
}

.scaler-control > button {
  display: grid;
  width: 30px;
  height: 30px;
  padding: 0;
  place-items: center;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
}

.scaler-control > button:hover:not(:disabled) {
  background: var(--gold-soft);
  color: var(--gold);
}

.scaler-control > button:disabled {
  opacity: 0.32;
  cursor: default;
}

.serving-input {
  display: flex;
  align-items: baseline;
  gap: 4px;
  min-width: 76px;
  padding: 0 7px;
}

.serving-input input {
  width: 36px;
  padding: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 22px;
  font-style: italic;
  text-align: right;
  appearance: textfield;
}

.serving-input input::-webkit-outer-spin-button,
.serving-input input::-webkit-inner-spin-button {
  margin: 0;
  appearance: none;
}

.serving-input span {
  color: var(--faint);
  font-size: 12px;
}

.scaler-side {
  display: grid;
  gap: 9px;
  justify-items: end;
}

.preset-row {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 4px;
}

.preset-row button {
  height: 25px;
  padding: 0 8px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--faint);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.preset-row button:hover,
.preset-row button.active {
  border-color: var(--gold);
  color: var(--gold);
}

.preset-row button.active {
  background: var(--gold-soft);
}

.preset-row button.restore {
  border-color: transparent;
  color: var(--accent);
}

.ratio-line {
  display: flex;
  align-items: baseline;
  gap: 7px;
}

.ratio-line span {
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.08em;
}

.ratio-line strong {
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 15px;
  font-style: italic;
  font-weight: 400;
}

@media (max-width: 960px) {
  .serving-scaler {
    grid-template-columns: 44px minmax(0, 1fr) auto;
  }

  .scaler-side {
    grid-column: 2 / -1;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    justify-items: start;
  }

  .preset-row {
    justify-content: flex-start;
  }
}

@media (max-width: 620px) {
  .serving-scaler {
    grid-template-columns: 40px minmax(0, 1fr);
    gap: 13px;
    padding: 16px;
  }

  .scaler-icon {
    width: 40px;
    height: 40px;
  }

  .scaler-control {
    grid-column: 1 / -1;
    justify-self: start;
  }

  .scaler-side {
    grid-column: 1 / -1;
    grid-template-columns: 1fr;
    gap: 6px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .serving-scaler,
  .scaler-control > button,
  .preset-row button {
    transition: none;
  }
}
</style>
