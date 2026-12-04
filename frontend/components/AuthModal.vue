<template>
  <Teleport to="body">
    <Transition name="auth-modal">
      <div
        v-if="isOpen"
        class="auth-modal"
        role="presentation"
        @click.self="close"
      >
        <section
          ref="dialog"
          class="auth-dialog"
          role="dialog"
          aria-modal="true"
          aria-labelledby="auth-dialog-title"
          tabindex="-1"
        >
          <div class="auth-visual" aria-hidden="true">
            <img :src="asset('/images/hero-dining.jpg')" alt="">
            <span class="auth-visual-shade" />
            <div class="auth-visual-brand">
              <span class="visual-icon">
                <UIcon name="i-ri-restaurant-2-line" size="22" />
              </span>
              <p class="visual-name">食上最强</p>
              <p class="visual-tagline">发现 · 记录 · 一起吃饭</p>
            </div>
          </div>

          <div class="auth-content">
            <button type="button" class="modal-close" aria-label="关闭登录弹窗" @click="close">
              <UIcon name="i-ri-close-line" size="20" />
            </button>

            <p class="modal-kicker">{{ mode === 'login' ? 'Welcome back' : 'Join us' }}</p>
            <h2 id="auth-dialog-title">{{ mode === 'login' ? '欢迎回来' : '创建账号' }}</h2>

            <p class="modal-lead">
              {{ mode === 'login'
                ? '登录后继续管理收藏、评价和饭搭子邀请。'
                : '创建一个校园账号，昵称会显示在导航和账号页中。' }}
            </p>

          <div class="mode-tabs" role="tablist" aria-label="登录或注册">
            <button
              type="button"
              role="tab"
              :aria-selected="mode === 'login'"
              :class="{ active: mode === 'login' }"
              @click="switchMode('login')"
            >
              登录
            </button>
            <button
              type="button"
              role="tab"
              :aria-selected="mode === 'register'"
              :class="{ active: mode === 'register' }"
              @click="switchMode('register')"
            >
              注册
            </button>
          </div>

          <form v-if="mode === 'login'" class="auth-form" @submit.prevent="handleLogin">
            <label>
              <span>用户名</span>
              <div class="input-shell">
                <UIcon name="i-ri-user-3-line" size="18" />
                <input
                  ref="firstInput"
                  v-model.trim="loginForm.username"
                  type="text"
                  autocomplete="username"
                  placeholder="输入用户名"
                  required
                >
              </div>
            </label>

            <label>
              <span>密码</span>
              <div class="input-shell">
                <UIcon name="i-ri-lock-password-line" size="18" />
                <input
                  v-model="loginForm.password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="current-password"
                  placeholder="输入密码"
                  required
                >
                <button
                  type="button"
                  class="icon-button"
                  :aria-label="showPassword ? '隐藏密码' : '显示密码'"
                  @click="showPassword = !showPassword"
                >
                  <UIcon :name="showPassword ? 'i-ri-eye-off-line' : 'i-ri-eye-line'" size="17" />
                </button>
              </div>
            </label>

            <p v-if="localError || error" class="form-message is-error">
              {{ localError || error }}
            </p>

            <button type="submit" class="submit-button" :disabled="pending">
              <UIcon name="i-ri-login-box-line" size="18" />
              {{ pending ? '正在登录…' : '登录账号' }}
            </button>
          </form>

          <form v-else class="auth-form" @submit.prevent="handleRegister">
            <label>
              <span>昵称</span>
              <div class="input-shell">
                <UIcon name="i-ri-user-smile-line" size="18" />
                <input
                  ref="firstInput"
                  v-model.trim="registerForm.displayName"
                  type="text"
                  autocomplete="nickname"
                  placeholder="2–20 个字符"
                  required
                >
              </div>
            </label>

            <label>
              <span>用户名</span>
              <div class="input-shell">
                <UIcon name="i-ri-at-line" size="18" />
                <input
                  v-model.trim="registerForm.username"
                  type="text"
                  autocomplete="username"
                  placeholder="3–24 位字母、数字或下划线"
                  required
                >
              </div>
            </label>

            <label>
              <span>密码</span>
              <div class="input-shell">
                <UIcon name="i-ri-lock-password-line" size="18" />
                <input
                  v-model="registerForm.password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="至少 8 个字符"
                  required
                >
                <button
                  type="button"
                  class="icon-button"
                  :aria-label="showPassword ? '隐藏密码' : '显示密码'"
                  @click="showPassword = !showPassword"
                >
                  <UIcon :name="showPassword ? 'i-ri-eye-off-line' : 'i-ri-eye-line'" size="17" />
                </button>
              </div>
            </label>

            <label>
              <span>确认密码</span>
              <div class="input-shell">
                <UIcon name="i-ri-shield-keyhole-line" size="18" />
                <input
                  v-model="registerForm.confirmPassword"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="再次输入密码"
                  required
                >
              </div>
            </label>

            <p v-if="localError || error" class="form-message is-error">
              {{ localError || error }}
            </p>

            <button type="submit" class="submit-button" :disabled="pending">
              <UIcon name="i-ri-user-add-line" size="18" />
              {{ pending ? '正在注册…' : '创建账号' }}
            </button>
          </form>

            <p class="modal-footnote">
              <UIcon name="i-ri-shield-check-line" size="15" />
              密码加密保存，本地演示环境使用 HttpOnly Session。
            </p>

            <p class="modal-switch">
              {{ mode === 'login' ? '还没有账号？' : '已经有账号？' }}
              <button type="button" @click="switchMode(mode === 'login' ? 'register' : 'login')">
                {{ mode === 'login' ? '立即注册' : '立即登录' }}
              </button>
            </p>
          </div>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
const { isOpen, mode, closeAuthModal } = useAuthModal()
const { pending, error, login, register, clearError } = useAuth()
const asset = useAssetPath()

const dialog = ref<HTMLElement | null>(null)
const firstInput = ref<HTMLInputElement | null>(null)
const showPassword = ref(false)
const localError = ref('')
let previousOverflow = ''

const loginForm = reactive({
  username: '',
  password: '',
})

const registerForm = reactive({
  displayName: '',
  username: '',
  password: '',
  confirmPassword: '',
})

function close() {
  closeAuthModal()
}

function switchMode(nextMode: 'login' | 'register') {
  mode.value = nextMode
  localError.value = ''
  showPassword.value = false
  clearError()
  nextTick(() => firstInput.value?.focus())
}

async function handleLogin() {
  localError.value = ''
  clearError()

  if (!loginForm.username || !loginForm.password) {
    localError.value = '请输入用户名和密码。'
    return
  }

  const success = await login(loginForm.username, loginForm.password)
  if (success) close()
}

async function handleRegister() {
  localError.value = ''
  clearError()

  if (!/^[A-Za-z0-9_]{3,24}$/.test(registerForm.username)) {
    localError.value = '用户名需为 3–24 位字母、数字或下划线。'
    return
  }

  if (registerForm.displayName.length < 2) {
    localError.value = '昵称至少需要 2 个字符。'
    return
  }

  if (registerForm.password.length < 8) {
    localError.value = '密码至少需要 8 个字符。'
    return
  }

  if (registerForm.password !== registerForm.confirmPassword) {
    localError.value = '两次输入的密码不一致。'
    return
  }

  const success = await register(registerForm.displayName, registerForm.username, registerForm.password)
  if (success) close()
}

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape' && isOpen.value) close()
}

watch(isOpen, (open: boolean) => {
  if (typeof document === 'undefined') return

  if (open) {
    previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    localError.value = ''
    showPassword.value = false
    clearError()
    nextTick(() => {
      firstInput.value?.focus()
      dialog.value?.scrollTo({ top: 0 })
    })
  } else {
    document.body.style.overflow = previousOverflow
    clearError()
  }
})

onMounted(() => document.addEventListener('keydown', onKeydown))

onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeydown)
  if (typeof document !== 'undefined') document.body.style.overflow = previousOverflow
})
</script>

<style scoped>
.auth-modal {
  position: fixed;
  inset: 0;
  z-index: 80;
  display: grid;
  overflow-y: auto;
  padding: 28px 18px;
  place-items: center;
  background: rgba(5, 6, 4, 0.62);
  backdrop-filter: blur(10px);
}

.auth-dialog {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
  width: min(100%, 940px);
  max-height: calc(100vh - 56px);
  overflow: hidden;
  border: 1px solid var(--line-strong);
  border-radius: 26px;
  background: var(--bg-elevated);
  color: var(--text);
  box-shadow: 0 40px 100px rgba(0, 0, 0, 0.35);
  outline: none;
}

.auth-visual {
  position: relative;
  min-height: 640px;
  overflow: hidden;
  background: #12140f;
}

.auth-visual img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
  animation: auth-visual-drift 18s ease-in-out infinite alternate;
}

.auth-visual-shade {
  position: absolute;
  inset: 0;
  background:
    linear-gradient(180deg, rgba(5, 6, 4, 0.08) 0%, rgba(5, 6, 4, 0.12) 45%, rgba(5, 6, 4, 0.78) 100%),
    linear-gradient(90deg, rgba(5, 6, 4, 0.24), transparent 45%);
}

.auth-visual-brand {
  position: absolute;
  right: 32px;
  bottom: 34px;
  left: 32px;
  color: #fff;
}

.visual-icon {
  display: grid;
  width: 44px;
  height: 44px;
  margin-bottom: 18px;
  place-items: center;
  border: 1px solid rgba(255, 255, 255, 0.4);
  border-radius: 13px;
  background: rgba(255, 255, 255, 0.18);
  backdrop-filter: blur(10px);
}

.visual-name {
  margin: 0;
  font-size: 30px;
  font-weight: 700;
  letter-spacing: 0.02em;
  text-shadow: 0 2px 20px rgba(0, 0, 0, 0.35);
}

.visual-tagline {
  margin: 7px 0 0;
  color: rgba(255, 255, 255, 0.72);
  font-size: 12px;
  letter-spacing: 0.12em;
}

.auth-content {
  position: relative;
  overflow-y: auto;
  padding: 38px 40px 32px;
  background:
    radial-gradient(420px 240px at 100% 0%, color-mix(in srgb, var(--accent) 10%, transparent), transparent 70%),
    var(--bg-elevated);
}

.modal-close {
  position: absolute;
  top: 18px;
  right: 18px;
  display: grid;
  width: 34px;
  height: 34px;
  padding: 0;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 50%;
  background: var(--surface-soft);
  color: var(--muted);
  cursor: pointer;
  transition: color 0.2s ease, border-color 0.2s ease;
}

.modal-close:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.modal-kicker {
  margin: 4px 0 3px;
  padding-right: 46px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 13px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.auth-content h2 {
  margin: 0;
  font-size: 32px;
  letter-spacing: -0.03em;
}

.modal-lead {
  margin: 14px 0 22px;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.7;
}

.mode-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 5px;
  margin-bottom: 22px;
  padding: 4px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface-soft);
}

.mode-tabs button {
  height: 36px;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: color 0.2s ease, background 0.2s ease;
}

.mode-tabs button.active {
  background: var(--accent);
  color: var(--on-accent);
  font-weight: 700;
}

.auth-form {
  display: grid;
  gap: 16px;
}

.auth-form label {
  display: grid;
  gap: 7px;
}

.auth-form label > span {
  color: var(--muted);
  font-size: 12px;
  letter-spacing: 0.08em;
}

.input-shell {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 44px;
  padding: 0 13px;
  border: 1px solid var(--line);
  border-radius: 11px;
  background: var(--surface-soft);
  color: var(--muted);
  transition: border-color 0.2s ease;
}

.input-shell:focus-within {
  border-color: var(--accent);
}

.input-shell input {
  width: 100%;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 14px;
}

.input-shell input::placeholder {
  color: var(--placeholder);
}

.icon-button {
  display: grid;
  flex: none;
  width: 28px;
  height: 28px;
  padding: 0;
  place-items: center;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
}

.icon-button:hover {
  color: var(--text);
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

.submit-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  height: 46px;
  margin-top: 2px;
  padding: 0 20px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: filter 0.2s ease, transform 0.2s ease;
}

.submit-button:hover:not(:disabled) {
  filter: brightness(1.08);
  transform: translateY(-1px);
}

.submit-button:disabled {
  opacity: 0.55;
  cursor: default;
}

.modal-footnote {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 20px 0 0;
  padding-top: 16px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 12px;
  line-height: 1.5;
}

.modal-switch {
  margin: 14px 0 0;
  color: var(--muted);
  font-size: 12px;
  text-align: center;
}

.modal-switch button {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.modal-switch button:hover {
  text-decoration: underline;
}

@keyframes auth-visual-drift {
  from { transform: scale(1); }
  to { transform: scale(1.055) translateY(-1%); }
}

.auth-modal-enter-active,
.auth-modal-leave-active {
  transition: opacity 0.24s ease;
}

.auth-modal-enter-active .auth-dialog,
.auth-modal-leave-active .auth-dialog {
  transition: transform 0.24s ease, opacity 0.24s ease;
}

.auth-modal-enter-from,
.auth-modal-leave-to {
  opacity: 0;
}

.auth-modal-enter-from .auth-dialog,
.auth-modal-leave-to .auth-dialog {
  opacity: 0;
  transform: translateY(14px) scale(0.97);
}

@media (max-width: 820px) {
  .auth-dialog {
    grid-template-columns: 1fr;
    overflow-y: auto;
  }

  .auth-visual {
    height: 205px;
    min-height: 0;
  }

  .auth-visual-brand {
    right: 24px;
    bottom: 22px;
    left: 24px;
  }

  .visual-icon {
    display: none;
  }

  .visual-name {
    font-size: 24px;
  }

  .auth-content {
    overflow: visible;
    padding: 28px 24px 32px;
  }
}

@media (max-width: 560px) {
  .auth-modal {
    padding: 16px;
  }

  .auth-dialog {
    max-height: calc(100vh - 32px);
    border-radius: 22px;
  }

  .auth-content {
    padding: 25px 20px 28px;
  }

  .auth-content h2 {
    font-size: 24px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .auth-modal-enter-active,
  .auth-modal-leave-active,
  .auth-modal-enter-active .auth-dialog,
  .auth-modal-leave-active .auth-dialog {
    transition: none;
  }

  .auth-visual img {
    animation: none;
  }
}
</style>
