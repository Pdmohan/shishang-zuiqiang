<template>
  <header class="site-header">
    <div class="site-shell">
      <NuxtLink to="/" class="site-brand">
        <span class="site-brand-mark">食</span>
        <span>食上最强</span>
      </NuxtLink>
      <nav class="site-nav" aria-label="主导航">
        <NuxtLink to="/" class="nav-home" :aria-current="route.path === '/' ? 'page' : undefined">
          <UIcon name="i-ri-home-5-line" size="15" />
          首页
        </NuxtLink>
        <NuxtLink to="/recipes" :aria-current="isActive('/recipes') ? 'page' : undefined">
          <UIcon name="i-ri-book-open-line" size="15" />
          菜谱
        </NuxtLink>
        <NuxtLink to="/ingredients" :aria-current="isActive('/ingredients') ? 'page' : undefined">
          <UIcon name="i-ri-leaf-line" size="15" />
          食材
        </NuxtLink>
        <NuxtLink to="/favorites" :aria-current="isActive('/favorites') ? 'page' : undefined">
          <UIcon name="i-ri-heart-3-line" size="15" />
          收藏
          <span v-if="favorites.length" class="nav-count">{{ favorites.length }}</span>
        </NuxtLink>
        <NuxtLink to="/explore" :aria-current="isActive('/explore') ? 'page' : undefined">
          <UIcon name="i-ri-compass-3-line" size="15" />
          探索
        </NuxtLink>
      </nav>
      <div class="header-actions">
        <ThemeToggle />
        <button
          v-if="!user"
          type="button"
          class="header-account"
          aria-label="打开登录或注册弹窗"
          @click="openAuthModal('login')"
        >
          <UIcon name="i-ri-user-3-line" size="16" />
          <span class="account-label">登录 / 注册</span>
        </button>
        <NuxtLink
          v-else
          to="/account"
          class="header-account"
          :aria-current="isActive('/account') ? 'page' : undefined"
        >
          <UserAvatar :emoji="user.avatarEmoji" :color="user.avatarColor" :size="21" />
          <span class="account-label">{{ user.displayName }}</span>
        </NuxtLink>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
const route = useRoute()
const { favorites } = useFavorites()
const { user } = useAuth()
const { openAuthModal } = useAuthModal()

const isActive = (prefix: string) => route.path === prefix || route.path.startsWith(`${prefix}/`)
</script>

<style scoped>
.site-header::after {
  content: "";
  position: absolute;
  right: 0;
  bottom: -1px;
  left: 0;
  height: 2px;
  pointer-events: none;
  background: linear-gradient(
    90deg,
    transparent 0%,
    color-mix(in srgb, var(--tone-mint) 70%, transparent) 14%,
    color-mix(in srgb, var(--tone-sky) 70%, transparent) 32%,
    color-mix(in srgb, var(--tone-amber) 70%, transparent) 50%,
    color-mix(in srgb, var(--tone-rose) 70%, transparent) 68%,
    color-mix(in srgb, var(--tone-violet) 70%, transparent) 86%,
    transparent 100%
  );
  opacity: 0.62;
}

.site-brand-mark {
  background: linear-gradient(135deg, var(--tone-mint) 0%, var(--tone-sky) 48%, var(--tone-amber) 100%);
  color: var(--on-accent);
  box-shadow: 0 6px 22px color-mix(in srgb, var(--tone-mint) 18%, transparent);
}

.site-nav a:nth-child(1)[aria-current="page"] { color: var(--tone-mint); }
.site-nav a:nth-child(2)[aria-current="page"] { color: var(--tone-sky); }
.site-nav a:nth-child(3)[aria-current="page"] { color: var(--tone-amber); }
.site-nav a:nth-child(4)[aria-current="page"] { color: var(--tone-rose); }
.site-nav a:nth-child(5)[aria-current="page"] { color: var(--tone-violet); }

.header-actions {
  display: flex;
  align-items: center;
  gap: 14px;
  min-width: 0;
}

.nav-count {
  display: inline-grid;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  place-items: center;
  border-radius: 999px;
  background: var(--tone-rose);
  color: var(--on-accent);
  font-size: 12px;
  font-weight: 700;
  line-height: 1;
}

.header-account {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  gap: 7px;
  height: 34px;
  padding: 0 13px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 13px;
  text-decoration: none;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.header-account:hover,
.header-account[aria-current="page"] {
  border-color: var(--accent);
  background: var(--surface);
  color: var(--accent);
}

.account-label {
  max-width: 92px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

@media (max-width: 700px) {
  .header-actions {
    gap: 14px;
  }

  .account-label {
    display: none;
  }

  .header-account {
    width: 34px;
    padding: 0;
  }
}

@media (max-width: 480px) {
  .site-header .site-shell {
    flex-wrap: wrap;
    height: auto;
    padding-top: 12px;
    padding-bottom: 12px;
    row-gap: 10px;
  }

  .header-actions {
    margin-left: auto;
    gap: 10px;
  }

  .site-brand {
    font-size: 16px;
    letter-spacing: 0.04em;
  }

  .site-brand-mark {
    width: 30px;
    height: 30px;
    border-radius: 9px;
    font-size: 13px;
  }

  .site-nav {
    order: 3;
    width: 100%;
    justify-content: center;
    gap: 2px;
  font-size: 12px;
  }

  .site-nav a {
    gap: 3px;
    padding: 6px 4px;
    white-space: nowrap;
  }
}
</style>
