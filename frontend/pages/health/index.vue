<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell health-main">
      <PageHero
        eyebrow="Healthy eating"
        title="健康饮食"
        lead="设置身体档案、活动量和饮食目标，再结合最近做饭记录，生成一份更平衡的校园饭单。"
        icon="i-ri-heart-pulse-line"
        :stats="heroStats"
      />

      <div v-if="!ready" class="site-state">正在读取健康档案…</div>

      <section v-else-if="!user" class="login-panel reveal">
        <span class="login-icon">
          <UIcon name="i-ri-heart-pulse-line" size="29" />
        </span>
        <p class="panel-kicker">Personal health plan</p>
        <h2>登录后生成你的健康饭单</h2>
        <p>健康档案保存在账号中，饭单会跟着你的身体情况、饮食目标和最近做饭记录一起调整。</p>
        <button type="button" @click="openAuthModal('login')">登录 / 注册</button>
      </section>

      <template v-else>
        <HealthProfileForm :user="user" />
        <HealthPlanBoard :recipes="healthRecipes" />
      </template>
    </main>
  </div>
</template>

<script setup lang="ts">
import type { HealthProfile } from '~/composables/useAuth'
import { bmiFor, bmiText, dailyEnergyFor } from '~/utils/health'

interface RecipeSummary {
  id: string
  name: string
  category: string
  categoryName: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
}

interface RecipeList {
  status: string
  categories: Array<{ id: string, name: string }>
  data: Array<{
    id: string
    name: string
    category: string
    difficulty: string
    time: number
    servings: number
    taste: string
    summary: string
  }>
}

const config = useRuntimeConfig()
const { fetchRecipeList } = useCatalogFallback()
const { user, ready } = useAuth()
const { openAuthModal } = useAuthModal()
const { records } = useCookingHistory()

const { data } = await useAsyncData(
  'health-recipes',
  () => fetchRecipeList<RecipeList>(),
)

const healthRecipes = computed<RecipeSummary[]>(() => {
  const categories = data.value?.categories ?? []
  const categoryNames = Object.fromEntries(categories.map(category => [category.id, category.name]))

  return (data.value?.data ?? []).map(recipe => ({
    ...recipe,
    categoryName: categoryNames[recipe.category] ?? recipe.category,
  }))
})

const health = computed<HealthProfile>(() => user.value?.health ?? {
  height: null,
  weight: null,
  age: null,
  sex: 'other',
  activity: 'light',
  goal: 'balanced',
  diet: [],
})

const bmi = computed(() => bmiFor(health.value))
const energy = computed(() => dailyEnergyFor(health.value))

const heroStats = computed(() => [
  {
    value: bmi.value ? bmi.value.toFixed(1) : '—',
    label: bmi.value ? `BMI · ${bmiText(bmi.value)}` : 'BMI 待补充',
  },
  {
    value: energy.value ?? '—',
    label: energy.value ? '参考 kcal' : '参考能量',
  },
  {
    value: records.value.length,
    label: '次做饭记录',
  },
])

useHead({ title: '健康饮食 · 食上最强' })
</script>

<style scoped>
.health-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.login-panel {
  display: grid;
  justify-items: start;
  gap: 10px;
  padding: 38px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(380px 240px at 0% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.login-icon {
  display: grid;
  width: 58px;
  height: 58px;
  margin-bottom: 8px;
  place-items: center;
  border-radius: 18px;
  background: var(--gold-soft);
  color: var(--gold);
}

.login-panel h2 {
  margin: 0;
  font-size: 29px;
  letter-spacing: -0.035em;
}

.login-panel p:not(.panel-kicker) {
  max-width: 520px;
  margin: 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.login-panel button {
  height: 36px;
  margin-top: 8px;
  padding: 0 13px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

@media (max-width: 560px) {
  .health-main {
    padding-bottom: 80px;
  }

  .login-panel {
    padding: 24px;
  }
}
</style>
