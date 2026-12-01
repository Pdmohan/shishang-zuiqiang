<template>
  <header class="site-header">
    <div class="site-shell">
      <NuxtLink to="/" class="site-brand">食上最强</NuxtLink>
      <nav class="site-nav" aria-label="主导航">
        <NuxtLink to="/recipes" :aria-current="isActive('/recipes') ? 'page' : undefined">菜谱</NuxtLink>
        <NuxtLink to="/ingredients" :aria-current="isActive('/ingredients') ? 'page' : undefined">食材</NuxtLink>
        <NuxtLink to="/">首页</NuxtLink>
      </nav>
    </div>
  </header>
</template>

<script setup lang="ts">
const route = useRoute()

const isActive = (prefix: string) => route.path === prefix || route.path.startsWith(`${prefix}/`)
</script>
