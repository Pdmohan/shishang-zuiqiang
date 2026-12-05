<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell favorites-main">
      <PageHero
        eyebrow="Saved recipes"
        title="我的收藏"
        lead="收藏喜欢的菜，下次不知道吃什么时，从这里开始。"
        icon="i-ri-heart-3-line"
        :images="[asset('/images/food-dessert.jpg'), asset('/images/food-noodle.jpg'), asset('/images/food-chicken.jpg')]"
        :stats="heroStats"
      >
        <template #actions>
          <NuxtLink to="/recipes" class="hero-action secondary">
            <UIcon name="i-ri-book-open-line" size="17" />
            继续逛菜谱
          </NuxtLink>
        </template>
      </PageHero>

      <div v-if="!ready" class="site-state">正在读取收藏…</div>

      <div v-else-if="!favorites.length" class="empty">
        <span class="empty-icon">
          <UIcon name="i-ri-heart-3-line" size="30" />
        </span>
        <p>还没有收藏菜谱。</p>
        <p class="site-muted">在菜谱列表或详情页点击心形按钮，就会出现在这里。</p>
        <NuxtLink to="/recipes" class="site-chip">去逛菜谱</NuxtLink>
        <FavoriteStarter />
      </div>

      <template v-else>
        <FavoriteInsights :favorites="favorites" />
        <FavoriteMenuComposer :favorites="favorites" />
        <SavedMenus />
        <FavoriteFilters
          v-model:keyword="favoriteKeyword"
          v-model:category="favoriteCategory"
          v-model:taste="favoriteTaste"
          v-model:sort="favoriteSort"
          :favorites="favorites"
        />
        <div class="collection-bar">
          <div>
            <p class="panel-kicker">Your shortlist</p>
            <h2>随时可以开饭</h2>
          </div>
          <div class="collection-meta">
            <span>已收藏 {{ favorites.length }} 道菜谱</span>
            <span class="sync-state" :class="syncState" :title="syncError || ''">
              <UIcon :name="syncIcon" size="12" />
              {{ syncLabel }}
            </span>
          </div>
        </div>
        <div v-if="!visibleFavorites.length" class="site-state">
          没有符合当前条件的收藏。
          <button type="button" class="site-chip" @click="clearFavoriteFilters">清除筛选</button>
        </div>
        <div v-else class="grid">
          <article
            v-for="(recipe, index) in visibleFavorites"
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
const { favorites, ready, syncing, error } = useFavorites()
const { user } = useAuth()
const asset = useAssetPath()

const syncState = computed(() => {
  if (syncing.value) return 'syncing'
  if (error.value) return 'error'
  return user.value ? 'synced' : 'idle'
})
const syncError = computed(() => error.value ?? '')

const syncLabel = computed(() => {
  if (syncState.value === 'syncing') return '正在同步账号'
  if (syncState.value === 'synced') return '账号已同步'
  if (syncState.value === 'error') return '本地收藏'
  return '当前浏览器'
})

const syncIcon = computed(() => {
  if (syncState.value === 'syncing') return 'i-ri-loader-4-line'
  if (syncState.value === 'synced') return 'i-ri-cloud-line'
  if (syncState.value === 'error') return 'i-ri-cloud-off-line'
  return 'i-ri-hard-drive-2-line'
})

const favoriteKeyword = ref('')
const favoriteCategory = ref('')
const favoriteTaste = ref('')
const favoriteSort = ref('default')

const visibleFavorites = computed(() => {
  const word = favoriteKeyword.value.toLowerCase()
  const filtered = favorites.value.filter((recipe) => {
    const searchable = [recipe.name, recipe.summary, recipe.taste, recipe.categoryName]
      .join(' ')
      .toLowerCase()

    return (favoriteCategory.value === '' || recipe.categoryName === favoriteCategory.value)
      && (favoriteTaste.value === '' || recipe.taste.includes(favoriteTaste.value))
      && (word === '' || searchable.includes(word))
  })

  if (favoriteSort.value === 'fastest') {
    return [...filtered].sort((a, b) => a.time - b.time)
  }

  if (favoriteSort.value === 'name') {
    return [...filtered].sort((a, b) => a.name.localeCompare(b.name, 'zh-CN'))
  }

  return filtered
})

function clearFavoriteFilters() {
  favoriteKeyword.value = ''
  favoriteCategory.value = ''
  favoriteTaste.value = ''
  favoriteSort.value = 'default'
}

const heroStats = computed(() => {
  const categoryCount = new Set(favorites.value.map(recipe => recipe.categoryName)).size
  const quickest = favorites.value.length
    ? Math.min(...favorites.value.map(recipe => recipe.time))
    : '—'

  return [
    { value: favorites.value.length || '—', label: '道收藏' },
    { value: categoryCount || '—', label: '个分类' },
    { value: quickest, label: '分钟最快' },
  ]
})

const difficultyText: Record<string, string> = {
  easy: '新手友好',
  medium: '需要些功夫',
  hard: '挑战进阶',
}

useHead({ title: '我的收藏 · 食上最强' })
</script>

<style scoped>
.favorites-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.hero-action {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  height: 40px;
  padding: 0 16px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  transition: border-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
}

.hero-action:hover {
  border-color: var(--accent);
  color: var(--accent);
  transform: translateY(-1px);
}

.collection-bar {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--line);
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.collection-bar h2 {
  margin: 0;
  font-size: 26px;
  letter-spacing: -0.025em;
}

.collection-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  color: var(--muted);
  font-size: 12px;
}

.sync-state {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 8px;
  border: 1px solid var(--line);
  border-radius: 999px;
  color: var(--faint);
  font-size: 12px;
  white-space: nowrap;
}

.sync-state.synced {
  border-color: color-mix(in srgb, var(--accent) 30%, var(--line));
  color: var(--accent);
}

.sync-state.syncing {
  color: var(--gold);
}

.sync-state.syncing :deep(.iconify) {
  animation: sync-spin 0.9s linear infinite;
}

@keyframes sync-spin {
  to { transform: rotate(360deg); }
}

.collection-bar > span {
  color: var(--muted);
  font-size: 12px;
  white-space: nowrap;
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
  margin-top: 10px;
  padding: 44px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(320px 200px at 0% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.empty-icon {
  display: grid;
  width: 58px;
  height: 58px;
  margin-bottom: 8px;
  place-items: center;
  border-radius: 17px;
  background: var(--accent);
  color: var(--on-accent);
}

.empty p {
  margin: 0;
  font-size: 18px;
}

.empty .site-muted {
  font-size: 14px;
}

.empty :deep(.favorite-starter) {
  width: 100%;
}

@media (max-width: 960px) {
  .grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .favorites-main {
    padding-bottom: 80px;
  }

  .grid {
    grid-template-columns: 1fr;
  }

  .empty {
    padding: 28px;
  }

  .collection-bar {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
  }

  .collection-meta {
    justify-content: flex-start;
  }
}

@media (prefers-reduced-motion: reduce) {
  .sync-state.syncing :deep(.iconify) {
    animation: none;
  }
}
</style>
