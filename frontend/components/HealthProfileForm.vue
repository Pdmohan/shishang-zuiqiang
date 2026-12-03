<template>
  <section class="health-form-card reveal">
    <div class="form-head">
      <div>
        <p class="panel-kicker">Health profile</p>
        <h2>健康档案</h2>
        <p>这些信息只用于生成一般饮食结构建议，不会展示给其他同学。</p>
      </div>
      <span class="form-state">{{ saved ? '已保存' : '可随时修改' }}</span>
    </div>

    <form class="profile-form" @submit.prevent="saveProfile">
      <div class="metric-grid">
        <label>
          <span>身高 / cm</span>
          <input v-model.trim="form.height" type="number" min="120" max="230" placeholder="例如 170">
        </label>
        <label>
          <span>体重 / kg</span>
          <input v-model.trim="form.weight" type="number" min="30" max="200" placeholder="例如 60">
        </label>
        <label>
          <span>年龄</span>
          <input v-model.trim="form.age" type="number" min="12" max="100" placeholder="例如 20">
        </label>
        <div class="sex-field">
          <span>生理性别</span>
          <div class="choice-row">
            <button
              v-for="option in healthSexOptions"
              :key="option.value"
              type="button"
              :class="{ active: form.sex === option.value }"
              :aria-pressed="form.sex === option.value"
              @click="form.sex = option.value"
            >
              {{ option.label }}
            </button>
          </div>
        </div>
      </div>

      <div class="setting-block">
        <span class="block-label">平时活动量</span>
        <div class="activity-grid">
          <button
            v-for="option in healthActivityOptions"
            :key="option.value"
            type="button"
            class="activity-option"
            :class="{ active: form.activity === option.value }"
            :aria-pressed="form.activity === option.value"
            @click="form.activity = option.value"
          >
            <strong>{{ option.label }}</strong>
            <small>{{ option.note }}</small>
          </button>
        </div>
      </div>

      <div class="setting-block inline">
        <span class="block-label">当前饮食目标</span>
        <div class="choice-row">
          <button
            v-for="option in healthGoalOptions"
            :key="option.value"
            type="button"
            :class="{ active: form.goal === option.value }"
            :aria-pressed="form.goal === option.value"
            @click="form.goal = option.value"
          >
            {{ option.label }}
          </button>
        </div>
      </div>

      <div class="setting-block">
        <span class="block-label">饮食偏好</span>
        <div class="choice-row">
          <button
            v-for="option in healthDietOptions"
            :key="option.value"
            type="button"
            :class="{ active: form.diet.includes(option.value) }"
            :aria-pressed="form.diet.includes(option.value)"
            @click="toggleDiet(option.value)"
          >
            {{ option.label }}
          </button>
        </div>
      </div>

      <div class="form-foot">
        <p v-if="message" class="form-message" :class="messageType">{{ message }}</p>
        <button type="submit" class="save-button" :disabled="profilePending">
          <UIcon :name="saved ? 'i-ri-check-line' : 'i-ri-save-3-line'" size="15" />
          {{ profilePending ? '保存中…' : '保存健康档案' }}
        </button>
      </div>
    </form>
  </section>
</template>

<script setup lang="ts">
import type { AuthUser, HealthProfile } from '~/composables/useAuth'
import {
  healthActivityOptions,
  healthDietOptions,
  healthGoalOptions,
  healthSexOptions,
} from '~/utils/health'

const props = defineProps<{
  user: AuthUser
}>()

const { updateProfile, profilePending, profileError } = useAuth()
const saved = ref(false)
const message = ref('')
const messageType = ref<'ok' | 'error'>('ok')

const form = reactive({
  height: '',
  weight: '',
  age: '',
  sex: 'other' as HealthProfile['sex'],
  activity: 'light' as HealthProfile['activity'],
  goal: 'balanced' as HealthProfile['goal'],
  diet: [] as string[],
})

function syncForm(health: HealthProfile) {
  form.height = health.height ? String(health.height) : ''
  form.weight = health.weight ? String(health.weight) : ''
  form.age = health.age ? String(health.age) : ''
  form.sex = health.sex
  form.activity = health.activity
  form.goal = health.goal
  form.diet = [...health.diet]
}

function numberOrNull(value: string | number | null | undefined): number | null {
  if (value === null || value === undefined || String(value).trim() === '') return null
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : null
}

function toggleDiet(value: string) {
  form.diet = form.diet.includes(value)
    ? form.diet.filter((item: string) => item !== value)
    : [...form.diet, value]
}

function showMessage(text: string, type: 'ok' | 'error' = 'ok') {
  message.value = text
  messageType.value = type
}

async function saveProfile() {
  message.value = ''
  saved.value = false

  const health: HealthProfile = {
    height: numberOrNull(form.height),
    weight: numberOrNull(form.weight),
    age: numberOrNull(form.age),
    sex: form.sex,
    activity: form.activity,
    goal: form.goal,
    diet: form.diet,
  }

  const ok = await updateProfile({
    displayName: props.user.displayName,
    bio: props.user.bio,
    avatarEmoji: props.user.avatarEmoji,
    avatarColor: props.user.avatarColor,
    preferences: props.user.preferences,
    health,
  })

  if (ok) {
    saved.value = true
    showMessage('健康档案已更新，下面的饭单会按新设置重新计算。')
  } else {
    showMessage(profileError.value || '保存失败，请稍后再试。', 'error')
  }
}

watch(
  () => props.user.health,
  (health: HealthProfile) => syncForm(health),
  { immediate: true },
)
</script>

<style scoped>
.health-form-card {
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(420px 240px at 0% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.form-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 18px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--line);
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.form-head h2 {
  margin: 0;
  font-size: 25px;
  letter-spacing: -0.035em;
}

.form-head p:not(.panel-kicker) {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.form-state {
  color: var(--faint);
  font-size: 12px;
  white-space: nowrap;
}

.profile-form {
  display: grid;
  gap: 16px;
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 8px;
}

.metric-grid label,
.sex-field {
  display: grid;
  gap: 6px;
}

.metric-grid label > span,
.sex-field > span,
.block-label {
  color: var(--faint);
  font-size: 12px;
}

.metric-grid input {
  width: 100%;
  box-sizing: border-box;
  height: 36px;
  padding: 0 10px;
  border: 1px solid var(--line);
  border-radius: 9px;
  outline: none;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: 12px;
}

.metric-grid input:focus {
  border-color: var(--accent);
}

.choice-row {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.choice-row button {
  height: 28px;
  padding: 0 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.choice-row button:hover,
.choice-row button.active {
  border-color: var(--accent);
  color: var(--accent);
}

.choice-row button.active {
  background: color-mix(in srgb, var(--accent) 8%, transparent);
}

.setting-block {
  display: grid;
  gap: 7px;
}

.setting-block.inline {
  grid-template-columns: 92px minmax(0, 1fr);
  align-items: center;
}

.activity-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 6px;
}

.activity-option {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-height: 64px;
  padding: 9px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--surface);
  color: var(--muted);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.activity-option.active {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 7%, var(--surface));
}

.activity-option strong {
  color: var(--text);
  font-size: 12px;
}

.activity-option small {
  color: var(--faint);
  font-size: 12px;
  line-height: 1.4;
}

.activity-option.active strong {
  color: var(--accent);
}

.form-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding-top: 14px;
  border-top: 1px solid var(--line);
}

.form-message {
  margin: 0;
  color: var(--accent);
  font-size: 12px;
}

.form-message.error {
  color: var(--danger);
}

.save-button {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 5px;
  height: 35px;
  padding: 0 13px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.save-button:disabled {
  opacity: 0.55;
  cursor: default;
}

@media (max-width: 900px) {
  .metric-grid,
  .activity-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 560px) {
  .health-form-card {
    padding: 18px;
  }

  .metric-grid,
  .activity-grid {
    grid-template-columns: 1fr;
  }

  .form-head,
  .form-foot {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
  }

  .setting-block.inline {
    grid-template-columns: 1fr;
  }
}
</style>
