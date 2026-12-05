<template>
  <section class="favorite-starter">
    <div class="starter-head">
      <span>Start your shortlist</span>
      <p>还没有方向的话，先从这三种「第一道收藏」开始。</p>
    </div>

    <div class="starter-grid">
      <NuxtLink
        v-for="starter in starters"
        :key="starter.category"
        :to="{ path: '/recipes', query: { category: starter.category } }"
        class="starter-card"
        :style="recipeToneStyle(starter.category)"
      >
        <span class="starter-icon">
          <UIcon :name="starter.icon" size="18" />
        </span>
        <small>{{ starter.label }}</small>
        <h3>{{ starter.title }}</h3>
        <p>{{ starter.description }}</p>
        <span class="starter-link">
          {{ starter.cta }}
          <UIcon name="i-ri-arrow-right-line" size="14" />
        </span>
      </NuxtLink>
    </div>
  </section>
</template>

<script setup lang="ts">
import { recipeToneStyle } from '~/utils/recipeTheme'

const starters = [
  {
    category: 'breakfast',
    icon: 'i-ri-sun-line',
    label: 'Morning',
    title: '收藏一份早餐',
    description: '从热乎、快手的一口开始，给早八留一点从容。',
    cta: '去看早餐',
  },
  {
    category: 'home',
    icon: 'i-ri-restaurant-2-line',
    label: 'Weeknight',
    title: '收藏一道下饭菜',
    description: '不知道吃什么的时候，家常热菜永远不会出错。',
    cta: '去看热菜',
  },
  {
    category: 'dessert',
    icon: 'i-ri-cake-3-line',
    label: 'Sweet end',
    title: '收藏一份甜收尾',
    description: '饭后、下午或深夜，给今天留一点甜甜的结尾。',
    cta: '去看甜品',
  },
]
</script>

<style scoped>
.favorite-starter {
  margin-top: 30px;
}

.starter-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 13px;
}

.starter-head span {
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.starter-head p {
  margin: 0;
  color: var(--faint);
  font-size: 12px;
}

.starter-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 9px;
}

.starter-card {
  display: flex;
  flex-direction: column;
  min-height: 175px;
  padding: 17px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background:
    linear-gradient(165deg, var(--surface), color-mix(in srgb, var(--tone-end) 8%, var(--surface)));
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.22s ease, background 0.22s ease, transform 0.22s ease;
}

.starter-card:hover {
  border-color: color-mix(in srgb, var(--tone-glow) 52%, var(--line));
  background:
    linear-gradient(165deg, var(--surface-hover), color-mix(in srgb, var(--tone-end) 12%, var(--surface-hover)));
  transform: translateY(-3px);
}

.starter-icon {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border-radius: 10px;
  background: color-mix(in srgb, var(--tone-glow) 12%, transparent);
  color: var(--tone-glow);
}

.starter-card small {
  margin-top: 14px;
  color: var(--tone-glow);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.starter-card h3 {
  margin: 4px 0 0;
  font-size: 17px;
  letter-spacing: -0.02em;
}

.starter-card p {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}

.starter-link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-top: auto;
  padding-top: 14px;
  color: var(--tone-glow);
  font-size: 12px;
}

@media (max-width: 760px) {
  .starter-grid {
    grid-template-columns: 1fr;
  }

  .starter-card {
    min-height: 140px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .starter-card {
    transition: none;
  }
}
</style>
