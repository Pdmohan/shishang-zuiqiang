<template>
  <header class="site-header">
    <div class="site-shell">
      <NuxtLink to="/" class="site-brand">食上最强</NuxtLink>
      <nav class="site-nav" aria-label="主导航">
        <NuxtLink to="/" class="nav-home">首页</NuxtLink>
        <NuxtLink to="/recipes" :aria-current="isActive('/recipes') ? 'page' : undefined">菜谱</NuxtLink>
        <NuxtLink to="/ingredients" :aria-current="isActive('/ingredients') ? 'page' : undefined">食材</NuxtLink>
        <NuxtLink to="/favorites" :aria-current="isActive('/favorites') ? 'page' : undefined">
          我的收藏
          <span v-if="favorites.length" class="nav-count">{{ favorites.length }}</span>
        </NuxtLink>
      </nav>
    </div>
  </header>
</template>

<script setup lang="ts">
const route = useRoute()
const { favorites } = useFavorites()

const isActive = (prefix: string) => route.path === prefix || route.path.startsWith(`${prefix}/`)
</script>

<style scoped>
.site-nav a {
  display: inline-flex;
  align-items: center;
  gap: 6px;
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

@media (max-width: 480px) {
  .nav-home {
    display: none;
  }
}
</style>
