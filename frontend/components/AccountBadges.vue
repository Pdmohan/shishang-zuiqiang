<template>
  <section class="account-badges reveal">
    <div class="badges-head">
      <div>
        <p class="panel-kicker">Achievements</p>
        <h2>账号徽章</h2>
      </div>
      <span>{{ unlockedCount }} / {{ badges.length }} 已点亮</span>
    </div>

    <div class="badge-grid">
      <div
        v-for="badge in badges"
        :key="badge.id"
        class="badge"
        :class="{ unlocked: badge.unlocked }"
      >
        <span class="badge-icon">
          <UIcon :name="badge.icon" size="18" />
        </span>
        <div>
          <strong>{{ badge.label }}</strong>
          <p>{{ badge.description }}</p>
        </div>
        <UIcon :name="badge.unlocked ? 'i-ri-check-line' : 'i-ri-lock-line'" size="14" class="badge-state" />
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

const { totalCooks } = useCookingHistory()

const badges = computed(() => {
  const categories = new Set(props.favorites.map(recipe => recipe.categoryName))
  const customAvatar = props.user.avatarEmoji !== '食' || props.user.avatarColor !== 'sage'

  return [
    {
      id: 'avatar',
      label: '专属头像',
      description: '换一个属于自己的头像',
      icon: 'i-ri-user-smile-line',
      unlocked: customAvatar,
    },
    {
      id: 'bio',
      label: '有签名的人',
      description: '写一句个性签名',
      icon: 'i-ri-edit-2-line',
      unlocked: Boolean(props.user.bio),
    },
    {
      id: 'taste',
      label: '口味明确',
      description: '设置最常用的口味',
      icon: 'i-ri-heart-3-line',
      unlocked: Boolean(props.user.preferences.taste),
    },
    {
      id: 'quick',
      label: '快手生活',
      description: '偏好 30 分钟内菜谱',
      icon: 'i-ri-timer-line',
      unlocked: props.user.preferences.maxTime !== null && props.user.preferences.maxTime <= 30,
    },
    {
      id: 'collector',
      label: '收藏家',
      description: '收藏至少 3 道菜',
      icon: 'i-ri-bookmark-3-line',
      unlocked: props.favorites.length >= 3,
    },
    {
      id: 'explorer',
      label: '跨菜系探索',
      description: '收藏至少 2 个分类',
      icon: 'i-ri-compass-3-line',
      unlocked: categories.size >= 2,
    },
    {
      id: 'first-cook',
      label: '第一次开火',
      description: '完成一次做饭模式',
      icon: 'i-ri-fire-line',
      unlocked: totalCooks.value >= 1,
    },
    {
      id: 'kitchen-regular',
      label: '厨房常客',
      description: '累计完成 5 次做饭',
      icon: 'i-ri-restaurant-2-line',
      unlocked: totalCooks.value >= 5,
    },
  ]
})

const unlockedCount = computed(() =>
  badges.value.filter((badge: { unlocked: boolean }) => badge.unlocked).length,
)
</script>

<style scoped>
.account-badges {
  margin-top: 24px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background: var(--surface-soft);
}

.badges-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 16px;
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.badges-head h2 {
  margin: 0;
  font-size: 24px;
  letter-spacing: -0.03em;
}

.badges-head > span {
  color: var(--muted);
  font-size: 12px;
}

.badge-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}

.badge {
  display: grid;
  grid-template-columns: 32px minmax(0, 1fr) 15px;
  gap: 9px;
  align-items: center;
  min-width: 0;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--surface);
  opacity: 0.48;
  transition: opacity 0.25s ease, border-color 0.25s ease, transform 0.25s ease;
}

.badge.unlocked {
  border-color: color-mix(in srgb, var(--gold) 30%, var(--line));
  background: color-mix(in srgb, var(--gold) 6%, var(--surface));
  opacity: 1;
}

.badge.unlocked:hover {
  transform: translateY(-2px);
}

.badge-icon {
  display: grid;
  width: 32px;
  height: 32px;
  place-items: center;
  border-radius: 9px;
  background: var(--surface-soft);
  color: var(--muted);
}

.badge.unlocked .badge-icon {
  background: var(--gold-soft);
  color: var(--gold);
}

.badge strong {
  display: block;
  font-size: 12px;
}

.badge p {
  margin: 3px 0 0;
  overflow: hidden;
  color: var(--faint);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.badge-state {
  color: var(--faint);
}

.badge.unlocked .badge-state {
  color: var(--gold);
}

@media (max-width: 900px) {
  .badge-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 560px) {
  .account-badges {
    padding: 18px;
  }

  .badge-grid {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .badge {
    transition: none;
  }
}
</style>
