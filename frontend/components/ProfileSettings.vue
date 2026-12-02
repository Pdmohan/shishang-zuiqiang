<template>
  <aside id="profile-settings" class="settings-card">
    <div class="settings-head">
      <div>
        <p class="panel-kicker">Customize</p>
        <h2>个人设置</h2>
      </div>
      <span class="settings-badge">账号资料</span>
    </div>

    <form class="settings-form" @submit.prevent="saveSettings">
      <section class="setting-section">
        <div class="setting-label">
          <span>头像</span>
          <p>选择一个表情和配色，导航栏会同步更新。</p>
        </div>

        <div class="avatar-editor">
          <UserAvatar :emoji="form.avatarEmoji" :color="form.avatarColor" :size="68" />
          <div class="avatar-controls">
            <div class="emoji-grid" role="group" aria-label="头像表情">
              <button
                v-for="emoji in avatarEmojiOptions"
                :key="emoji"
                type="button"
                class="emoji-option"
                :class="{ active: form.avatarEmoji === emoji }"
                :aria-pressed="form.avatarEmoji === emoji"
                @click="form.avatarEmoji = emoji"
              >
                {{ emoji }}
              </button>
            </div>

            <div class="color-grid" role="group" aria-label="头像配色">
              <button
                v-for="color in avatarColorOptions"
                :key="color.id"
                type="button"
                class="color-option"
                :class="{ active: form.avatarColor === color.id }"
                :style="{ background: color.value }"
                :aria-label="color.label"
                :aria-pressed="form.avatarColor === color.id"
                @click="form.avatarColor = color.id"
              >
                <UIcon v-if="form.avatarColor === color.id" name="i-ri-check-line" size="13" />
              </button>
            </div>
          </div>
        </div>
      </section>

      <section class="setting-section">
        <div class="setting-label">
          <span>基本资料</span>
          <p>昵称会显示在导航和账号页中。</p>
        </div>

        <label class="field">
          <span>昵称</span>
          <input v-model.trim="form.displayName" type="text" maxlength="20" autocomplete="nickname">
        </label>

        <label class="field">
          <span>个性签名 <em>{{ form.bio.length }}/60</em></span>
          <textarea
            v-model.trim="form.bio"
            rows="2"
            maxlength="60"
            placeholder="写一句和吃有关的小心情"
          />
        </label>
      </section>

      <section class="setting-section">
        <div class="setting-label">
          <span>口味偏好</span>
          <p>保存后可用于之后的菜谱推荐。</p>
        </div>
        <div class="choice-row" role="group" aria-label="口味偏好">
          <button
            v-for="option in tasteOptions"
            :key="option.value || 'none'"
            type="button"
            class="choice-chip"
            :class="{ active: form.taste === option.value }"
            :aria-pressed="form.taste === option.value"
            @click="form.taste = option.value"
          >
            {{ option.label }}
          </button>
        </div>

        <div class="setting-label compact">
          <span>常用耗时</span>
          <p>用于筛选更符合日常节奏的菜谱。</p>
        </div>
        <div class="choice-row" role="group" aria-label="常用耗时">
          <button
            v-for="option in timeOptions"
            :key="option.label"
            type="button"
            class="choice-chip"
            :class="{ active: form.maxTime === option.value }"
            :aria-pressed="form.maxTime === option.value"
            @click="form.maxTime = option.value"
          >
            {{ option.label }}
          </button>
        </div>
      </section>

      <section class="setting-section">
        <div class="setting-label">
          <span>外观主题</span>
          <p>只保存在当前浏览器，不影响账号资料。</p>
        </div>
        <div class="theme-choices" role="group" aria-label="外观主题">
          <button
            v-for="option in themeOptions"
            :key="option.value"
            type="button"
            class="theme-option"
            :class="{ active: mode === option.value }"
            :aria-pressed="mode === option.value"
            @click="setMode(option.value)"
          >
            <UIcon :name="option.icon" size="16" />
            {{ option.label }}
          </button>
        </div>
      </section>

      <p v-if="localError || profileError" class="form-message is-error">
        {{ localError || profileError }}
      </p>
      <p v-if="savedMessage" class="form-message is-success">{{ savedMessage }}</p>

      <div class="settings-actions">
        <button type="submit" class="save-button" :disabled="profilePending">
          <UIcon name="i-ri-save-3-line" size="17" />
          {{ profilePending ? '正在保存…' : '保存个人设置' }}
        </button>
        <button type="button" class="reset-button" :disabled="profilePending" @click="resetForm">
          恢复当前资料
        </button>
      </div>

      <p class="security-note">
        <UIcon name="i-ri-shield-check-line" size="15" />
        密码仍由 PHP `password_hash` 加密保存，头像与偏好写入账号存储。
      </p>
    </form>
  </aside>
</template>

<script setup lang="ts">
import type { AuthUser } from '~/composables/useAuth'
import { avatarColorOptions, avatarEmojiOptions } from '~/utils/avatar'
import type { ThemeMode } from '~/composables/useTheme'

const props = defineProps<{
  user: AuthUser
}>()

const { profilePending, profileError, updateProfile, clearProfileError } = useAuth()
const { mode, setMode } = useTheme()

const localError = ref('')
const savedMessage = ref('')
const form = reactive({
  displayName: '',
  bio: '',
  avatarEmoji: '食',
  avatarColor: 'sage',
  taste: '',
  maxTime: null as number | null,
})

const tasteOptions = [
  { value: '', label: '不限' },
  { value: '酸甜', label: '酸甜' },
  { value: '香辣', label: '香辣' },
  { value: '清爽', label: '清爽' },
  { value: '鲜香', label: '鲜香' },
]

const timeOptions: Array<{ value: number | null, label: string }> = [
  { value: null, label: '不限' },
  { value: 20, label: '20 分钟' },
  { value: 30, label: '30 分钟' },
  { value: 45, label: '45 分钟' },
]

const themeOptions: Array<{ value: ThemeMode, label: string, icon: string }> = [
  { value: 'auto', label: '跟随时间', icon: 'i-ri-time-line' },
  { value: 'light', label: '浅色', icon: 'i-ri-sun-line' },
  { value: 'dark', label: '深色', icon: 'i-ri-moon-line' },
]

function syncFromUser(user: AuthUser) {
  form.displayName = user.displayName
  form.bio = user.bio ?? ''
  form.avatarEmoji = user.avatarEmoji || '食'
  form.avatarColor = user.avatarColor || 'sage'
  form.taste = user.preferences?.taste ?? ''
  form.maxTime = user.preferences?.maxTime ?? null
}

watch(() => props.user, (nextUser: AuthUser) => {
  syncFromUser(nextUser)
}, { immediate: true })

async function saveSettings() {
  localError.value = ''
  savedMessage.value = ''
  clearProfileError()

  if (form.displayName.length < 2) {
    localError.value = '昵称至少需要 2 个字符。'
    return
  }

  const success = await updateProfile({
    displayName: form.displayName,
    bio: form.bio,
    avatarEmoji: form.avatarEmoji,
    avatarColor: form.avatarColor,
    preferences: {
      taste: form.taste,
      maxTime: form.maxTime,
    },
  })

  if (success) savedMessage.value = '个人设置已保存。'
}

function resetForm() {
  syncFromUser(props.user)
  localError.value = ''
  savedMessage.value = ''
  clearProfileError()
}
</script>

<style scoped>
.settings-card {
  padding: 28px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background: var(--surface-soft);
}

.settings-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 22px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.settings-head h2 {
  margin: 0;
  font-size: 26px;
  letter-spacing: -0.03em;
}

.settings-badge {
  padding: 5px 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  color: var(--muted);
  font-size: 10px;
}

.settings-form {
  display: grid;
  gap: 0;
}

.setting-section {
  display: grid;
  gap: 12px;
  padding: 20px 0;
  border-top: 1px solid var(--line);
}

.setting-section:first-child {
  padding-top: 0;
  border-top: 0;
}

.setting-label span,
.field > span {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  color: var(--text);
  font-size: 13px;
  font-weight: 600;
}

.setting-label p {
  margin: 4px 0 0;
  color: var(--muted);
  font-size: 11px;
  line-height: 1.6;
}

.setting-label em,
.field em {
  color: var(--faint);
  font-size: 10px;
  font-style: normal;
  font-weight: 400;
}

.setting-label.compact {
  margin-top: 6px;
}

.avatar-editor {
  display: flex;
  align-items: center;
  gap: 16px;
}

.avatar-controls {
  display: grid;
  gap: 9px;
  min-width: 0;
}

.emoji-grid {
  display: grid;
  grid-template-columns: repeat(5, 32px);
  gap: 6px;
}

.emoji-option {
  display: grid;
  width: 32px;
  height: 32px;
  padding: 0;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--surface);
  font-size: 17px;
  cursor: pointer;
  transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.emoji-option:hover,
.emoji-option.active {
  border-color: var(--accent);
  transform: translateY(-1px);
}

.emoji-option.active {
  background: color-mix(in srgb, var(--accent) 12%, var(--surface));
}

.color-grid {
  display: flex;
  gap: 7px;
}

.color-option {
  display: grid;
  width: 22px;
  height: 22px;
  padding: 0;
  place-items: center;
  border: 2px solid transparent;
  border-radius: 50%;
  color: #fff;
  cursor: pointer;
  transition: transform 0.2s ease, border-color 0.2s ease;
}

.color-option:hover,
.color-option.active {
  border-color: var(--text);
  transform: scale(1.1);
}

.field {
  display: grid;
  gap: 7px;
}

.field input,
.field textarea {
  width: 100%;
  box-sizing: border-box;
  padding: 10px 12px;
  border: 1px solid var(--line);
  border-radius: 11px;
  outline: none;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: 13px;
  resize: vertical;
  transition: border-color 0.2s ease;
}

.field input:focus,
.field textarea:focus {
  border-color: var(--accent);
}

.field textarea::placeholder {
  color: var(--placeholder);
}

.choice-row {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
}

.choice-chip {
  height: 30px;
  padding: 0 11px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.choice-chip:hover,
.choice-chip.active {
  border-color: var(--accent);
  color: var(--accent);
}

.choice-chip.active {
  background: color-mix(in srgb, var(--accent) 8%, transparent);
}

.theme-choices {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 7px;
}

.theme-option {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  height: 36px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.theme-option:hover,
.theme-option.active {
  border-color: var(--accent);
  color: var(--accent);
}

.theme-option.active {
  background: color-mix(in srgb, var(--accent) 8%, transparent);
}

.form-message {
  margin: 0;
  padding: 10px 12px;
  border-radius: 9px;
  font-size: 12px;
  line-height: 1.6;
}

.form-message.is-error {
  border: 1px solid var(--danger-border);
  background: var(--danger-bg);
  color: var(--danger);
}

.form-message.is-success {
  border: 1px solid color-mix(in srgb, var(--accent) 35%, var(--line));
  background: color-mix(in srgb, var(--accent) 8%, transparent);
  color: var(--accent);
}

.settings-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 18px;
}

.save-button,
.reset-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  height: 42px;
  padding: 0 17px;
  border-radius: 999px;
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: filter 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.save-button {
  border: 1px solid var(--accent);
  background: var(--accent);
  color: var(--on-accent);
}

.save-button:hover:not(:disabled) {
  filter: brightness(1.08);
  transform: translateY(-1px);
}

.reset-button {
  border: 1px solid var(--line-strong);
  background: transparent;
  color: var(--text);
}

.reset-button:hover:not(:disabled) {
  border-color: var(--accent);
  color: var(--accent);
}

.save-button:disabled,
.reset-button:disabled {
  opacity: 0.55;
  cursor: default;
}

.security-note {
  display: flex;
  align-items: flex-start;
  gap: 6px;
  margin: 20px 0 0;
  padding-top: 16px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 10px;
  line-height: 1.6;
}

@media (max-width: 560px) {
  .settings-card {
    padding: 20px;
  }

  .emoji-grid {
    grid-template-columns: repeat(5, 30px);
  }

  .emoji-option {
    width: 30px;
    height: 30px;
    font-size: 15px;
  }

  .theme-choices {
    grid-template-columns: 1fr;
  }
}
</style>
