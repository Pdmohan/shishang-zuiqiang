<template>
  <section class="account-pulse reveal">
    <div class="pulse-ring" :style="{ '--score': `${completion}%` }">
      <span>{{ completion }}%</span>
    </div>

    <div class="pulse-copy">
      <p class="panel-kicker">Account pulse</p>
      <h2>账号画像</h2>
      <p>{{ completionText }}</p>
      <a href="#profile-settings" class="pulse-link">去完善个人设置 →</a>
    </div>

    <div class="pulse-facts">
      <div>
        <span>口味偏好</span>
        <strong>{{ user.preferences.taste || '未设置' }}</strong>
      </div>
      <div>
        <span>常用耗时</span>
        <strong>{{ user.preferences.maxTime ? `${user.preferences.maxTime} 分钟内` : '不限' }}</strong>
      </div>
      <div>
        <span>收藏最多</span>
        <strong>{{ topFavoriteCategory }}</strong>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { AuthUser } from '~/composables/useAuth'
import type { FavoriteRecipe } from '~/composables/useFavorites'

const props = defineProps<{
  user: AuthUser
  favorites: FavoriteRecipe[]
}>()

const completedChecks = computed(() => [
  Boolean(props.user.avatarEmoji && (props.user.avatarEmoji !== '食' || props.user.avatarColor !== 'sage')),
  Boolean(props.user.bio),
  Boolean(props.user.preferences.taste),
  props.user.preferences.maxTime !== null,
])

const completion = computed(() => {
  const done = completedChecks.value.filter(Boolean).length
  return Math.round((done / completedChecks.value.length) * 100)
})

const completionText = computed(() => {
  if (completion.value === 100) return '资料已经很完整，导航和推荐都会更懂你。'
  if (completion.value >= 50) return '再补几项资料，就能得到更贴合口味的体验。'
  return '设置头像、签名和偏好，让账号更像你自己。'
})

const topFavoriteCategory = computed(() => {
  const counts = new Map<string, number>()

  props.favorites.forEach((recipe) => {
    const name = recipe.categoryName || '其他'
    counts.set(name, (counts.get(name) ?? 0) + 1)
  })

  return [...counts.entries()].sort((a, b) => b[1] - a[1])[0]?.[0] ?? '还没有收藏'
})
</script>

<style scoped>
.account-pulse {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) minmax(300px, 0.9fr);
  gap: 28px;
  align-items: center;
  margin-top: 24px;
  padding: 24px 28px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(360px 200px at 100% 0%, color-mix(in srgb, var(--accent) 8%, transparent), transparent 72%),
    var(--surface-soft);
}

.pulse-ring {
  position: relative;
  display: grid;
  width: 78px;
  height: 78px;
  place-items: center;
  border-radius: 50%;
  background: conic-gradient(var(--accent) var(--score), var(--line) 0);
}

.pulse-ring::before {
  content: "";
  position: absolute;
  inset: 7px;
  border-radius: 50%;
  background: var(--bg);
}

.pulse-ring span {
  position: relative;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 18px;
  font-style: italic;
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.pulse-copy h2 {
  margin: 0;
  font-size: 24px;
  letter-spacing: -0.03em;
}

.pulse-copy p:not(.panel-kicker) {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}

.pulse-link {
  display: inline-block;
  margin-top: 9px;
  color: var(--accent);
  font-size: 12px;
  text-decoration: none;
}

.pulse-facts {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.pulse-facts div {
  min-width: 0;
  padding-left: 14px;
  border-left: 1px solid var(--line);
}

.pulse-facts span {
  color: var(--faint);
  font-size: 12px;
}

.pulse-facts strong {
  display: block;
  margin-top: 6px;
  overflow: hidden;
  color: var(--text);
  font-size: 13px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

@media (max-width: 1000px) {
  .account-pulse {
    grid-template-columns: auto 1fr;
  }

  .pulse-facts {
    grid-column: 1 / -1;
    padding-top: 18px;
    border-top: 1px solid var(--line);
  }
}

@media (max-width: 560px) {
  .account-pulse {
    grid-template-columns: 1fr;
    padding: 20px;
  }

  .pulse-facts {
    grid-template-columns: 1fr;
  }

  .pulse-facts div {
    padding: 10px 0 0;
    border-top: 1px solid var(--line);
    border-left: 0;
  }
}
</style>
