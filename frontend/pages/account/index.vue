<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell account-main">
      <p class="site-eyebrow">Account</p>
      <h1 class="site-title">我的账号</h1>
      <p class="site-lead">登录后可以识别你的身份，也为收藏同步、评价和拼饭功能打好基础。</p>

      <div v-if="!ready" class="site-state">正在读取账号状态…</div>

      <template v-else-if="user">
        <section class="profile reveal">
          <div class="profile-card">
          <UserAvatar :emoji="user.avatarEmoji" :color="user.avatarColor" :size="76" />
          <p class="profile-kicker">Signed in</p>
          <h2>{{ user.displayName }}</h2>
          <p class="username">@{{ user.username }}</p>
          <p class="bio">{{ user.bio || '还没有写个性签名，可以在右侧设置。' }}</p>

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
              <dt>口味偏好</dt>
              <dd>{{ user.preferences.taste || '未设置' }}</dd>
            </div>
            <div>
              <dt>常用耗时</dt>
              <dd>{{ user.preferences.maxTime ? `${user.preferences.maxTime} 分钟内` : '不限' }}</dd>
            </div>
            <div>
              <dt>健康档案</dt>
              <dd>{{ user.health.height && user.health.weight ? '已设置' : '待补充' }}</dd>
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
            <NuxtLink to="/health" class="secondary-button">
              <UIcon name="i-ri-heart-pulse-line" size="17" />
              健康规划
            </NuxtLink>
            <button type="button" class="secondary-button" :disabled="pending" @click="handleLogout">
              <UIcon name="i-ri-logout-box-r-line" size="17" />
              {{ pending ? '正在退出…' : '退出登录' }}
            </button>
          </div>

          <p v-if="error" class="form-message is-error">{{ error }}</p>
        </div>

          <ProfileSettings :user="user" />
        </section>

        <AccountProfilePulse :user="user" :favorites="favorites" />
        <KitchenPersona :user="user" :favorites="favorites" />
        <CookingHistory />
        <AccountBadges :user="user" :favorites="favorites" />
      </template>

      <section v-else class="profile reveal">
        <div class="guest-card">
          <div class="guest-icon">
            <UIcon name="i-ri-user-3-line" size="30" />
          </div>
          <p class="profile-kicker">Account required</p>
          <h2>登录后，账号会记住你</h2>
          <p class="guest-text">
            登录或注册会在当前页面弹窗完成，不会打断你正在浏览的内容。
          </p>

          <ul class="benefits">
            <li><UIcon name="i-ri-shield-check-line" size="16" /> 密码加密保存</li>
            <li><UIcon name="i-ri-user-3-line" size="16" /> 登录状态自动保持</li>
            <li><UIcon name="i-ri-heart-3-line" size="16" /> 为收藏与拼饭功能做准备</li>
          </ul>

          <div class="profile-actions">
            <button type="button" class="primary-button" @click="openAuthModal('login')">
              <UIcon name="i-ri-login-box-line" size="17" />
              登录
            </button>
            <button type="button" class="secondary-button" @click="openAuthModal('register')">
              <UIcon name="i-ri-user-add-line" size="17" />
              注册
            </button>
          </div>
        </div>

        <aside class="account-note">
          <UIcon name="i-ri-lightbulb-flash-line" size="26" />
          <h3>弹窗登录</h3>
          <p>导航栏右上角的“登录 / 注册”也会直接打开同一个弹窗，浏览菜谱时不用离开当前页面。</p>
          <p>登录成功后，导航栏会显示你的昵称，账号页也会切换为个人资料。</p>
        </aside>
      </section>

      <AccountStarterTrail v-if="ready && !user" />
    </main>
  </div>
</template>

<script setup lang="ts">
const { user, ready, pending, error, logout } = useAuth()
const { favorites } = useFavorites()
const { openAuthModal } = useAuthModal()

const joinedAt = computed(() => {
  if (!user.value?.createdAt) return '刚刚加入'

  const date = new Date(user.value.createdAt)

  return Number.isNaN(date.getTime())
    ? '刚刚加入'
    : new Intl.DateTimeFormat('zh-CN', { dateStyle: 'long' }).format(date)
})

async function handleLogout() {
  await logout()
}

useHead({ title: '我的账号 · 食上最强' })
</script>

<style scoped>
.account-main {
  --page-tone: var(--tone-violet);
  padding-top: 72px;
  padding-bottom: 120px;
}

.account-main .site-eyebrow {
  color: var(--page-tone);
}

.account-main .site-title {
  background: linear-gradient(100deg, var(--text) 0%, var(--text) 48%, var(--page-tone) 100%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.profile {
  display: grid;
  grid-template-columns: minmax(0, 0.78fr) minmax(0, 1.22fr);
  gap: 24px;
  margin-top: 48px;
  align-items: start;
}

.profile-card,
.guest-card {
  padding: 40px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(500px 300px at 0% 0%, color-mix(in srgb, var(--tone-mint) 9%, transparent), transparent 70%),
    radial-gradient(380px 240px at 100% 100%, color-mix(in srgb, var(--tone-rose) 7%, transparent), transparent 72%),
    var(--surface-soft);
}

.profile-card {
  position: sticky;
  top: 92px;
}

.guest-icon {
  display: grid;
  width: 76px;
  height: 76px;
  margin-bottom: 26px;
  place-items: center;
  border-radius: 22px;
  background: linear-gradient(135deg, var(--tone-mint), var(--tone-sky) 55%, var(--tone-amber));
  color: var(--on-accent);
}

.profile-kicker {
  margin: 0 0 10px;
  color: var(--page-tone);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 14px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.profile-card h2,
.guest-card h2 {
  margin: 0;
  font-size: clamp(32px, 4vw, 46px);
  letter-spacing: -0.03em;
}

.username {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 14px;
}

.bio {
  margin: 14px 0 0;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.7;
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

.guest-text {
  max-width: 460px;
  margin: 18px 0 0;
  color: var(--muted);
  font-size: 15px;
  line-height: 1.8;
}

.benefits {
  display: grid;
  gap: 11px;
  margin: 28px 0 0;
  padding: 22px 0 0;
  border-top: 1px solid var(--line);
  list-style: none;
}

.benefits li {
  display: flex;
  align-items: center;
  gap: 9px;
  color: var(--muted);
  font-size: 14px;
}

.benefits li :deep(.iconify) {
  color: var(--tone-mint);
}
.benefits li:nth-child(2) :deep(.iconify) { color: var(--tone-amber); }
.benefits li:nth-child(3) :deep(.iconify) { color: var(--tone-rose); }

.profile-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 28px;
}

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

.primary-button {
  border: 1px solid var(--accent);
  background: linear-gradient(100deg, var(--accent), var(--tone-mint) 58%, var(--tone-amber));
  color: var(--on-accent);
  box-shadow: 0 10px 30px color-mix(in srgb, var(--tone-mint) 16%, transparent);
}

.primary-button:hover {
  filter: brightness(1.08);
  transform: translateY(-1px);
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

.secondary-button:disabled {
  opacity: 0.55;
  cursor: default;
}

.form-message {
  margin: 18px 0 0;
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

.account-note {
  padding: 36px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(420px 260px at 0% 0%, color-mix(in srgb, var(--tone-amber) 8%, transparent), transparent 70%),
    radial-gradient(360px 220px at 100% 100%, color-mix(in srgb, var(--tone-rose) 6%, transparent), transparent 72%),
    var(--surface-soft);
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
  color: var(--tone-amber);
}

@media (max-width: 900px) {
  .profile {
    grid-template-columns: 1fr;
  }

  .profile-card {
    position: static;
  }
}

@media (max-width: 640px) {
  .account-main {
    padding-top: 48px;
    padding-bottom: 80px;
  }

  .profile-card,
  .guest-card,
  .account-note {
    padding: 28px;
  }
}
</style>
