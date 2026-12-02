<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell favorites-main">
      <p class="site-eyebrow">Saved recipes</p>
      <h1 class="site-title">我的收藏</h1>
      <p class="site-lead">收藏喜欢的菜，下次不知道吃什么时，从这里开始。</p>

      <div v-if="!ready" class="site-state">正在读取收藏…</div>

      <div v-else-if="!favorites.length" class="empty">
        <p>还没有收藏菜谱。</p>
        <p class="site-muted">在菜谱列表或详情页点击心形按钮，就会出现在这里。</p>
        <NuxtLink to="/recipes" class="site-chip">去逛菜谱</NuxtLink>
      </div>

      <template v-else>
        <p class="favorite-count">已收藏 {{ favorites.length }} 道菜谱</p>
        <div class="grid">
          <article
            v-for="(recipe, index) in favorites"
            :key="recipe.id"
            class="favorite-card reveal"
            :style="{ '--reveal-delay': `${Math.min(index * 60, 300)}ms` }"
          >
            <NuxtLink :to="`/recipes/${recipe.id}`" class="site-card">
              <span class="card-category">{{ recipe.categoryName }}</span>
              <h2 class="card-title">{{ recipe.name }}</h2>
              <p class="card-summary">{{ recipe.summary }}</p>
              <div class="site-meta">
                <span>{{ difficultyText[recipe.difficulty] || recipe.difficulty }}</span>
                <span>{{ recipe.time }} 分钟</span>
                <span>{{ recipe.servings }} 人份</span>
                <span>{{ recipe.taste }}</span>
              </div>
            </NuxtLink>
            <FavoriteButton :recipe="recipe" floating />
          </article>
        </div>
      </template>
    </main>
  </div>
</template>

<script setup lang="ts">
const { favorites, ready } = useFavorites()

const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

useHead({ title: '我的收藏 · 食上最强' })
</script>

<style scoped>
.favorites-main {
  padding-top: 72px;
  padding-bottom: 120px;
}

.favorite-count {
  margin: 40px 0 20px;
  color: var(--muted);
  font-size: 13px;
  letter-spacing: 0.04em;
}

.grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.favorite-card {
  position: relative;
  display: flex;
  min-width: 0;
}

.favorite-card > .site-card {
  flex: 1;
}

.card-category {
  color: var(--accent);
  font-size: 12px;
  letter-spacing: 0.1em;
}

.card-title {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
}

.card-summary {
  flex: 1;
  margin: 0;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.75;
}

.empty {
  display: grid;
  justify-items: start;
  gap: 12px;
  margin-top: 56px;
  padding: 44px;
  border: 1px solid var(--line);
  border-radius: 20px;
  background: var(--surface-soft);
}

.empty p {
  margin: 0;
  font-size: 18px;
}

.empty .site-muted {
  font-size: 14px;
}

@media (max-width: 960px) {
  .grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .favorites-main {
    padding-top: 48px;
    padding-bottom: 80px;
  }

  .grid {
    grid-template-columns: 1fr;
  }

  .empty {
    padding: 28px;
  }
}
</style>
