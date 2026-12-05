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
        <button
          type="button"
          class="quick-launch-trigger"
          aria-label="打开快速搜索（Ctrl K）"
          title="快速搜索（Ctrl K）"
          @click="openLauncher()"
        >
          <UIcon name="i-ri-search-line" size="16" />
          <span class="quick-label">搜索</span>
          <kbd>Ctrl K</kbd>
        </button>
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
const { open: openLauncher } = useQuickLauncher()

const isActive = (prefix: string) => route.path === prefix || route.path.startsWith(`${prefix}/`)
</script>

<style scoped>
.header-actions {
  display: flex;
  align-items: center;
  gap: 14px;
  min-width: 0;
}

.quick-launch-trigger {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 7px;
  height: 34px;
  padding: 0 11px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface-soft);
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.quick-launch-trigger:hover {
  border-color: var(--accent);
  background: var(--surface);
  color: var(--accent);
}

.quick-launch-trigger kbd {
  padding: 2px 5px;
  border: 1px solid var(--line-strong);
  border-radius: 6px;
  background: var(--surface);
  color: var(--faint);
  font: 600 12px/1 Inter, sans-serif;
}

.quick-label {
  color: inherit;
}

.nav-count {
  display: inline-grid;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  place-items: center;
  border-radius: 999px;
  background: var(--accent);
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

  .quick-label,
  .quick-launch-trigger kbd {
    display: none;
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
