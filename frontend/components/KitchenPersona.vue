<template>
  <section class="kitchen-persona reveal" :style="recipeToneStyle(persona.category)">
    <div class="persona-emblem">
      <span class="emblem-ring ring-one" aria-hidden="true" />
      <span class="emblem-ring ring-two" aria-hidden="true" />
      <span class="emblem-icon">
        <UIcon :name="persona.icon" size="28" />
      </span>
      <small>Kitchen ID</small>
    </div>

    <div class="persona-copy">
      <p class="panel-kicker">Your kitchen persona</p>
      <span class="persona-owner">{{ user.displayName }} 的厨房人格</span>
      <h2>{{ persona.title }}</h2>
      <p class="persona-tagline">{{ persona.description }}</p>

      <div class="persona-traits">
        <span v-for="trait in traits" :key="trait.label">
          <small>{{ trait.label }}</small>
          <strong>{{ trait.value }}</strong>
        </span>
      </div>
    </div>

    <aside class="persona-action">
      <span class="action-label">下一步建议</span>
      <p>{{ nextStep }}</p>
      <NuxtLink :to="personaLink" class="persona-link">
        {{ personaCta }}
        <UIcon name="i-ri-arrow-right-line" size="14" />
      </NuxtLink>
      <button type="button" class="persona-random" @click="openRandomFavorite">
        <UIcon name="i-ri-shuffle-line" size="14" />
        随机翻一道收藏
      </button>
      <a href="#profile-settings" class="persona-settings">去完善个人设置</a>
    </aside>
  </section>
</template>

<script setup lang="ts">
import type { AuthUser } from '~/composables/useAuth'
import type { FavoriteRecipe } from '~/composables/useFavorites'
import { recipeToneStyle } from '~/utils/recipeTheme'

const props = defineProps<{
  user: AuthUser
  favorites: FavoriteRecipe[]
}>()

const router = useRouter()

const topCategory = computed(() => {
  const counts = new Map<string, number>()

  props.favorites.forEach((recipe) => {
    const name = recipe.categoryName || '其他'
    counts.set(name, (counts.get(name) ?? 0) + 1)
  })

  return [...counts.entries()].sort((a, b) => b[1] - a[1])[0]?.[0] ?? ''
})

const averageFavoriteTime = computed(() => {
  if (!props.favorites.length) return 0
  return Math.round(props.favorites.reduce((sum, recipe) => sum + recipe.time, 0) / props.favorites.length)
})

const persona = computed(() => {
  const taste = props.user.preferences.taste
  const maxTime = props.user.preferences.maxTime

  if (maxTime !== null && maxTime <= 20) {
    return {
      title: '十分钟生活家',
      description: '你更相信快手也能吃得认真。锅里一热，饭桌很快就有答案。',
      icon: 'i-ri-timer-flash-line',
      category: 'breakfast',
    }
  }

  if (taste.includes('辣')) {
    return {
      title: '无辣不欢派',
      description: '你需要的不只是吃饱，还要一点让胃口醒过来的刺激。',
      icon: 'i-ri-fire-line',
      category: 'meat',
    }
  }

  if (taste.includes('酸甜')) {
    return {
      title: '酸甜治愈系',
      description: '你喜欢把平常的一天，调成刚刚好的酸甜比例。',
      icon: 'i-ri-heart-3-line',
      category: 'dessert',
    }
  }

  if (props.favorites.length >= 6) {
    return {
      title: '收藏型美食家',
      description: '你习惯先把喜欢的菜收好，再在某个不知道吃什么的晚上翻出来。',
      icon: 'i-ri-bookmark-3-line',
      category: 'home',
    }
  }

  if (taste.includes('清')) {
    return {
      title: '清爽慢慢吃',
      description: '你更在意食材本身的味道，少一点负担，多一点清甜。',
      icon: 'i-ri-leaf-line',
      category: 'veg',
    }
  }

  return {
    title: '味觉探索者',
    description: '你的口味还没被定义，正好可以沿着菜谱库慢慢发现。',
    icon: 'i-ri-compass-3-line',
    category: 'staple',
  }
})

const traits = computed(() => [
  {
    label: '口味',
    value: props.user.preferences.taste || '开放',
  },
  {
    label: '节奏',
    value: props.user.preferences.maxTime ? `≤ ${props.user.preferences.maxTime} 分钟` : '随性',
  },
  {
    label: '收藏',
    value: `${props.favorites.length} 道`,
  },
  {
    label: '常逛',
    value: topCategory.value || '待发现',
  },
])

const personaLink = computed(() => {
  const taste = props.user.preferences.taste
  return taste
    ? { path: '/recipes', query: { q: taste } }
    : '/recipes'
})

const personaCta = computed(() => props.user.preferences.taste ? `去找${props.user.preferences.taste}的菜` : '去发现第一道菜')

const nextStep = computed(() => {
  if (!props.favorites.length) {
    return '先收藏一道今晚就想做的菜，账号画像会从这里开始长出来。'
  }

  if (!props.user.preferences.taste) {
    return '补上口味偏好，之后从导航进入菜谱时会更贴近你的习惯。'
  }

  if (props.favorites.length < 3) {
    return `再收两道菜，凑成一张更完整的小菜单。最近常看「${topCategory.value}」。`
  }

  return `收藏平均 ${averageFavoriteTime.value} 分钟，适合按这个节奏继续探索。`
})

function openRandomFavorite() {
  if (!props.favorites.length) {
    router.push('/recipes')
    return
  }

  const recipe = props.favorites[Math.floor(Math.random() * props.favorites.length)]
  if (recipe) router.push(`/recipes/${recipe.id}`)
}
</script>

<style scoped>
.kitchen-persona {
  display: grid;
  grid-template-columns: 150px minmax(0, 1fr) minmax(230px, 0.52fr);
  gap: 24px;
  align-items: center;
  margin-top: 24px;
  padding: 24px 26px;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 22%, var(--line));
  border-radius: 24px;
  background:
    radial-gradient(420px 240px at 0% 0%, color-mix(in srgb, var(--tone-glow) 10%, transparent), transparent 72%),
    var(--surface-soft);
}

.persona-emblem {
  position: relative;
  display: grid;
  min-height: 138px;
  place-items: center;
  border-radius: 20px;
  background:
    radial-gradient(circle, color-mix(in srgb, var(--tone-glow) 16%, transparent), transparent 65%),
    linear-gradient(145deg, var(--tone-start), var(--tone-end));
  color: #f7f2e7;
}

.emblem-ring {
  position: absolute;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 30%, transparent);
  border-radius: 50%;
}

.ring-one {
  inset: 18px;
}

.ring-two {
  inset: 34px;
}

.emblem-icon {
  position: relative;
  display: grid;
  width: 54px;
  height: 54px;
  place-items: center;
  border: 1px solid color-mix(in srgb, var(--tone-glow) 40%, transparent);
  border-radius: 50%;
  background: rgba(8, 9, 7, 0.2);
  color: color-mix(in srgb, var(--tone-glow) 86%, white);
}

.persona-emblem small {
  position: absolute;
  bottom: 11px;
  color: rgba(255, 255, 255, 0.36);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.12em;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--tone-glow);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.persona-owner {
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.08em;
}

.persona-copy h2 {
  margin: 5px 0 0;
  font-size: clamp(30px, 3.2vw, 42px);
  letter-spacing: -0.045em;
}

.persona-tagline {
  max-width: 520px;
  margin: 9px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.persona-traits {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 16px;
}

.persona-traits span {
  display: flex;
  align-items: baseline;
  gap: 6px;
  padding: 6px 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
}

.persona-traits small {
  color: var(--faint);
  font-size: 12px;
}

.persona-traits strong {
  color: var(--text);
  font-size: 12px;
}

.persona-action {
  display: flex;
  flex-direction: column;
  min-height: 150px;
  padding: 17px;
  border: 1px solid var(--line);
  border-radius: 17px;
  background: var(--surface);
}

.action-label {
  color: var(--faint);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.persona-action p {
  margin: 9px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.persona-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: 12px;
  color: var(--tone-glow);
  font-size: 12px;
  text-decoration: none;
}

.persona-random {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 5px;
  height: 28px;
  margin-top: 12px;
  padding: 0 9px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease;
}

.persona-random:hover {
  border-color: var(--tone-glow);
  color: var(--tone-glow);
}

.persona-settings {
  margin-top: auto;
  padding-top: 12px;
  color: var(--faint);
  font-size: 12px;
  text-decoration: none;
}

.persona-settings:hover {
  color: var(--accent);
}

@media (max-width: 980px) {
  .kitchen-persona {
    grid-template-columns: 120px minmax(0, 1fr);
  }

  .persona-action {
    grid-column: 1 / -1;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto auto;
    gap: 0 18px;
    align-items: center;
  }

  .action-label {
    grid-column: 1 / -1;
  }

  .persona-action p {
    grid-row: 2;
  }

  .persona-link {
    grid-row: 2;
    margin-top: 8px;
  }

  .persona-random {
    grid-row: 1 / span 2;
    grid-column: 3;
    margin-top: 0;
  }

  .persona-settings {
    display: none;
  }
}

@media (max-width: 640px) {
  .kitchen-persona {
    grid-template-columns: 1fr;
    padding: 20px;
  }

  .persona-emblem {
    min-height: 110px;
  }

  .persona-action {
    display: flex;
  }

  .persona-random {
    margin-top: 11px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .persona-random {
    transition: none;
  }
}
</style>
