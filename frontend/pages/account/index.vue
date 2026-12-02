<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell account-main">
      <p class="site-eyebrow">Account</p>
      <h1 class="site-title">我的账号</h1>
      <p class="site-lead">登录后可以识别你的身份，也为后续收藏同步、评价和拼饭功能打好基础。</p>

      <div v-if="!ready" class="site-state">正在读取账号状态…</div>

      <section v-else-if="user" class="profile reveal">
        <div class="profile-card">
          <div class="avatar" aria-hidden="true">{{ initial }}</div>
          <p class="profile-kicker">Signed in</p>
          <h2>{{ user.displayName }}</h2>
          <p class="username">@{{ user.username }}</p>

          <dl class="profile-facts">
            <div>
              <dt>加入时间</dt>
              <dd>{{ joinedAt }}</dd>
            </div>
            <div>
              <dt>收藏菜谱</dt>
              <dd>{{ favorites.length }} 道</dd>
            </div>
            <div>
              <dt>账号状态</dt>
              <dd>已登录 · 本地会话</dd>
            </div>
          </dl>

          <div class="profile-actions">
            <NuxtLink to="/favorites" class="primary-button">
              <UIcon name="i-ri-heart-3-line" size="17" />
              查看收藏
            </NuxtLink>
            <button type="button" class="secondary-button" :disabled="pending" @click="handleLogout">
              <UIcon name="i-ri-logout-box-r-line" size="17" />
              {{ pending ? '正在退出…' : '退出登录' }}
            </button>
          </div>

          <p v-if="error" class="form-message is-error">{{ error }}</p>
        </div>

        <aside class="account-note">
          <UIcon name="i-ri-shield-check-line" size="26" />
          <h3>账号安全</h3>
          <p>密码使用 PHP `password_hash` 加密保存，不会以明文写入文件。当前会话通过 HttpOnly Cookie 维持。</p>
          <p>这是比赛演示阶段的轻量账号系统，正式部署前应改用数据库、HTTPS、登录限流和 CSRF 防护。</p>
        </aside>
      </section>

      <section v-else class="auth-layout reveal">
        <aside class="auth-intro">
          <div class="intro-icon">
            <UIcon :name="mode === 'login' ? 'i-ri-login-box-line' : 'i-ri-user-add-line'" size="30" />
          </div>
          <p class="site-eyebrow">{{ mode === 'login' ? 'Welcome back' : 'New account' }}</p>
          <h2>{{ mode === 'login' ? '欢迎回来' : '加入食上最强' }}</h2>
          <p class="site-muted">
            {{ mode === 'login'
              ? '用注册时的用户名和密码登录，继续管理你的账号。'
              : '创建一个校园账号，昵称会显示在导航和账号页中。' }}
          </p>
          <ul class="benefits">
            <li><UIcon name="i-ri-shield-check-line" size="16" /> 密码加密保存</li>
            <li><UIcon name="i-ri-user-3-line" size="16" /> 会话自动保持</li>
            <li><UIcon name="i-ri-heart-3-line" size="16" /> 为收藏同步做准备</li>
          </ul>
        </aside>

        <div class="auth-card">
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
        </div>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
const { user, ready, pending, error, login, register, logout, clearError } = useAuth()
const { favorites } = useFavorites()

const mode = ref<'login' | 'register'>('login')
const showPassword = ref(false)
const localError = ref('')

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

const initial = computed(() => user.value?.displayName.slice(0, 1).toUpperCase() ?? '食')

const joinedAt = computed(() => {
  if (!user.value?.createdAt) return '刚刚加入'

  const date = new Date(user.value.createdAt)

  return Number.isNaN(date.getTime())
    ? '刚刚加入'
    : new Intl.DateTimeFormat('zh-CN', { dateStyle: 'long' }).format(date)
})

function switchMode(nextMode: 'login' | 'register') {
  mode.value = nextMode
  localError.value = ''
  showPassword.value = false
  clearError()
}

async function handleLogin() {
  localError.value = ''
  clearError()

  if (!loginForm.username || !loginForm.password) {
    localError.value = '请输入用户名和密码。'
    return
  }

  await login(loginForm.username, loginForm.password)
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

  await register(registerForm.displayName, registerForm.username, registerForm.password)
}

async function handleLogout() {
  await logout()
  mode.value = 'login'
  showPassword.value = false
}

useHead({ title: '我的账号 · 食上最强' })
</script>

<style scoped>
.account-main {
  padding-top: 72px;
  padding-bottom: 120px;
}

.auth-layout,
.profile {
  display: grid;
  grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
  gap: 32px;
  margin-top: 48px;
  align-items: stretch;
}

.auth-intro,
.account-note {
  padding: 36px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(420px 260px at 0% 0%, color-mix(in srgb, var(--accent) 8%, transparent), transparent 70%),
    var(--surface-soft);
}

.intro-icon {
  display: grid;
  width: 58px;
  height: 58px;
  margin-bottom: 28px;
  place-items: center;
  border-radius: 16px;
  background: var(--accent);
  color: var(--bg);
}

.auth-intro h2 {
  margin: 0 0 14px;
  font-size: clamp(28px, 3vw, 38px);
  line-height: 1.2;
  letter-spacing: -0.03em;
}

.auth-intro .site-muted {
  margin: 0;
  font-size: 15px;
  line-height: 1.8;
}

.benefits {
  display: grid;
  gap: 12px;
  margin: 32px 0 0;
  padding: 24px 0 0;
  border-top: 1px solid var(--line);
  list-style: none;
}

.benefits li {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--muted);
  font-size: 14px;
}

.benefits li :deep(.iconify) {
  color: var(--accent);
}

.auth-card {
  align-self: start;
  padding: 28px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background: var(--surface-strong);
  box-shadow: 0 30px 70px var(--shadow);
}

.mode-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  margin-bottom: 26px;
  padding: 5px;
  border: 1px solid var(--line);
  border-radius: 999px;
}

.mode-tabs button {
  height: 38px;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 14px;
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
}

.mode-tabs button.active {
  background: var(--accent);
  color: var(--on-accent);
  font-weight: 700;
}

.auth-form {
  display: grid;
  gap: 18px;
}

.auth-form label {
  display: grid;
  gap: 8px;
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
  height: 46px;
  padding: 0 14px;
  border: 1px solid var(--line);
  border-radius: 12px;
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
  padding: 11px 13px;
  border-radius: 10px;
  font-size: 13px;
  line-height: 1.6;
}

.form-message.is-error {
  border: 1px solid var(--danger-border);
  background: var(--danger-bg);
  color: var(--danger);
}

.submit-button,
.primary-button,
.secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  height: 46px;
  padding: 0 20px;
  border-radius: 999px;
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
}

.submit-button,
.primary-button {
  border: 1px solid var(--accent);
  background: var(--accent);
  color: var(--on-accent);
}

.submit-button:hover:not(:disabled),
.primary-button:hover {
  filter: brightness(1.08);
  transform: translateY(-1px);
}

.submit-button:disabled,
.secondary-button:disabled {
  opacity: 0.55;
  cursor: default;
}

.secondary-button {
  border: 1px solid var(--line-strong);
  background: transparent;
  color: var(--text);
}

.secondary-button:hover:not(:disabled) {
  border-color: var(--accent);
  color: var(--accent);
}

.profile {
  grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.75fr);
}

.profile-card {
  padding: 40px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(500px 300px at 0% 0%, color-mix(in srgb, var(--accent) 9%, transparent), transparent 70%),
    var(--surface-soft);
}

.avatar {
  display: grid;
  width: 76px;
  height: 76px;
  margin-bottom: 26px;
  place-items: center;
  border-radius: 22px;
  background: var(--accent);
  color: var(--on-accent);
  font-size: 34px;
  font-weight: 800;
}

.profile-kicker {
  margin: 0 0 10px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 14px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.profile-card h2 {
  margin: 0;
  font-size: clamp(32px, 4vw, 46px);
  letter-spacing: -0.03em;
}

.username {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 14px;
}

.profile-facts {
  display: grid;
  gap: 0;
  margin: 32px 0 0;
  padding: 0;
  border-top: 1px solid var(--line);
}

.profile-facts div {
  display: flex;
  justify-content: space-between;
  gap: 24px;
  padding: 16px 0;
  border-bottom: 1px solid var(--line);
}

.profile-facts dt {
  color: var(--muted);
  font-size: 13px;
}

.profile-facts dd {
  margin: 0;
  font-size: 14px;
}

.profile-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 28px;
}

.account-note h3 {
  margin: 20px 0 12px;
  font-size: 20px;
}

.account-note p {
  margin: 0 0 14px;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.75;
}

.account-note > :deep(.iconify) {
  color: var(--accent);
}

@media (max-width: 900px) {
  .auth-layout,
  .profile {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .account-main {
    padding-top: 48px;
    padding-bottom: 80px;
  }

  .auth-intro,
  .account-note,
  .profile-card {
    padding: 28px;
  }

  .auth-card {
    padding: 22px;
  }
}
</style>
