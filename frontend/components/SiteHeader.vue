<template>
  <header class="site-header">
    <div class="site-shell">
      <NuxtLink to="/" class="site-brand">食上最强</NuxtLink>
      <div class="header-end">
        <nav class="site-nav" aria-label="主导航">
          <NuxtLink to="/" class="nav-home">首页</NuxtLink>
          <NuxtLink to="/recipes" :aria-current="isActive('/recipes') ? 'page' : undefined">菜谱</NuxtLink>
          <NuxtLink to="/ingredients" :aria-current="isActive('/ingredients') ? 'page' : undefined">食材</NuxtLink>
          <NuxtLink to="/favorites" :aria-current="isActive('/favorites') ? 'page' : undefined">
            收藏
            <span v-if="favorites.length" class="nav-count">{{ favorites.length }}</span>
          </NuxtLink>
        </nav>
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
          <UIcon name="i-ri-user-3-line" size="16" />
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
.header-end {
  display: flex;
  align-items: center;
  gap: 24px;
  min-width: 0;
}

.site-nav a {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}

.nav-count {
  display: inline-grid;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  place-items: center;
  border-radius: 999px;
  background: var(--accent);
  color: var(--bg);
  font-size: 11px;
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
  .header-end {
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

  .header-end {
    margin-left: auto;
    gap: 10px;
  }

  .site-brand {
    font-size: 17px;
    letter-spacing: 0.04em;
  }

  .site-nav {
    order: 3;
    width: 100%;
    justify-content: center;
    gap: 18px;
    font-size: 12px;
  }
}
</style>
