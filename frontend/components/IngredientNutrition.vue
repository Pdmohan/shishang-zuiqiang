<template>
  <section v-if="pending || nutrition" class="nutrition-card" aria-live="polite">
    <header>
      <div>
        <p class="panel-kicker">Nutrition snapshot</p>
        <h3>营养速览</h3>
      </div>
      <span v-if="nutrition" class="nutrition-health" :class="healthClass">
        {{ healthLabel }}
      </span>
    </header>

    <div v-if="pending" class="nutrition-loading">
      正在读取营养数据…
    </div>

    <template v-else-if="nutrition">
      <p class="nutrition-note">
        {{ nutrition.name }} · 每 {{ nutrition.servingWeight || 100 }}g
        <span v-if="nutrition.name && nutrition.name !== name">（按“{{ nutrition.name }}”匹配）</span>
      </p>
      <div class="nutrition-grid">
        <div>
          <strong>{{ format(nutrition.calories) }}</strong>
          <span>千卡</span>
          <small>热量</small>
        </div>
        <div>
          <strong>{{ format(nutrition.protein) }}</strong>
          <span>g</span>
          <small>蛋白质</small>
        </div>
        <div>
          <strong>{{ format(nutrition.fat) }}</strong>
          <span>g</span>
          <small>脂肪</small>
        </div>
        <div>
          <strong>{{ format(nutrition.carbohydrate) }}</strong>
          <span>g</span>
          <small>碳水</small>
        </div>
        <div>
          <strong>{{ format(nutrition.fiber) }}</strong>
          <span>g</span>
          <small>膳食纤维</small>
        </div>
        <div>
          <strong>{{ format(nutrition.sodium) }}</strong>
          <span>mg</span>
          <small>钠</small>
        </div>
      </div>
      <footer>
        <span>数据来源 UApi</span>
        <span>{{ nutrition.cached ? '缓存结果' : '实时查询' }}</span>
      </footer>
    </template>
  </section>
</template>

<script setup lang="ts">
interface NutritionData {
  code: string
  name: string
  calories: number
  kilojoules: number
  servingWeight: number
  healthLight: number
  isLiquid: boolean
  protein: number
  fat: number
  fiber: number
  carbohydrate: number
  sodium: number
  cached: boolean
}

interface NutritionResponse {
  status: string
  data: NutritionData
}

const props = defineProps<{ name: string }>()
const config = useRuntimeConfig()
const { data, pending } = await useAsyncData(
  () => `nutrition-${props.name}`,
  () => $fetch<NutritionResponse>(`${config.public.apiBase}/api/ingredient-nutrition.php`, {
    query: { name: props.name },
  }).catch(() => null),
  { watch: [() => props.name] },
)

const nutrition = computed(() => data.value?.data ?? null)
const healthLabel = computed(() => {
  if (!nutrition.value) return ''
  if (nutrition.value.healthLight <= 1) return '日常推荐'
  if (nutrition.value.healthLight === 2) return '适量食用'
  return '注意份量'
})
const healthClass = computed(() => {
  if (!nutrition.value) return ''
  if (nutrition.value.healthLight <= 1) return 'is-good'
  if (nutrition.value.healthLight === 2) return 'is-medium'
  return 'is-watch'
})

function format(value: number): string {
  return Number.isInteger(value) ? String(value) : value.toFixed(1)
}
</script>

<style scoped>
.nutrition-card {
  margin-top: 18px;
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background:
    radial-gradient(280px 160px at 100% 0%, color-mix(in srgb, var(--tone-mint, var(--accent)) 8%, transparent), transparent 70%),
    var(--surface-soft);
}

.nutrition-card header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.nutrition-card h3 {
  margin: 3px 0 0;
  font-size: 20px;
}

.nutrition-health {
  padding: 5px 9px;
  border-radius: 999px;
  font-size: 12px;
  white-space: nowrap;
}

.nutrition-health.is-good {
  background: color-mix(in srgb, var(--tone-mint, var(--accent)) 14%, transparent);
  color: var(--tone-mint, var(--accent));
}

.nutrition-health.is-medium {
  background: color-mix(in srgb, var(--tone-amber, var(--gold)) 14%, transparent);
  color: var(--tone-amber, var(--gold));
}

.nutrition-health.is-watch {
  background: var(--danger-bg);
  color: var(--danger);
}

.nutrition-note {
  margin: 12px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}

.nutrition-loading {
  padding: 20px 0 8px;
  color: var(--muted);
  font-size: 12px;
}

.nutrition-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 8px;
  margin-top: 14px;
}

.nutrition-grid div {
  padding: 10px 8px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--surface);
  text-align: center;
}

.nutrition-grid strong {
  display: block;
  color: var(--text);
  font-size: 19px;
  line-height: 1.15;
}

.nutrition-grid span {
  margin-left: 2px;
  color: var(--muted);
  font-size: 12px;
}

.nutrition-grid small {
  display: block;
  margin-top: 5px;
  color: var(--faint);
  font-size: 12px;
}

.nutrition-card footer {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-top: 12px;
  color: var(--faint);
  font-size: 12px;
}

@media (max-width: 760px) {
  .nutrition-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
</style>
