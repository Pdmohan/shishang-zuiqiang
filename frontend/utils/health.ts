import type { HealthProfile } from '~/composables/useAuth'

export const healthSexOptions = [
  { value: 'female' as const, label: '女' },
  { value: 'male' as const, label: '男' },
  { value: 'other' as const, label: '不设置' },
]

export const healthActivityOptions = [
  { value: 'low' as const, label: '久坐为主', note: '大部分时间在教室或宿舍' },
  { value: 'light' as const, label: '轻度活动', note: '偶尔散步或每周运动 1–2 次' },
  { value: 'moderate' as const, label: '中等活动', note: '每周运动 3–4 次' },
  { value: 'high' as const, label: '高强度', note: '每周运动 5 次以上或体力活动较多' },
]

export const healthGoalOptions = [
  { value: 'balanced' as const, label: '保持均衡' },
  { value: 'lose' as const, label: '清爽轻负担' },
  { value: 'gain' as const, label: '补充能量' },
]

export const healthDietOptions = [
  { value: 'low-oil', label: '少油' },
  { value: 'low-sugar', label: '少糖' },
  { value: 'low-salt', label: '少盐' },
  { value: 'no-spicy', label: '少辣' },
  { value: 'no-seafood', label: '不吃海鲜' },
]

export function bmiFor(health: HealthProfile): number | null {
  if (!health.height || !health.weight) return null
  return health.weight / ((health.height / 100) ** 2)
}

export function bmiText(bmi: number | null): string {
  if (bmi === null) return '待补充'
  if (bmi < 18.5) return '偏轻'
  if (bmi < 24) return '健康区间'
  if (bmi < 28) return '偏高'
  return '偏高较多'
}

export function dailyEnergyFor(health: HealthProfile): number | null {
  if (!health.height || !health.weight || !health.age) return null

  const sexOffset = health.sex === 'male' ? 5 : health.sex === 'female' ? -161 : -78
  const bmr = 10 * health.weight + 6.25 * health.height - 5 * health.age + sexOffset
  const activityFactor = {
    low: 1.2,
    light: 1.375,
    moderate: 1.55,
    high: 1.725,
  }[health.activity]
  const goalOffset = health.goal === 'lose' ? -300 : health.goal === 'gain' ? 300 : 0

  return Math.round(Math.min(3400, Math.max(1200, bmr * activityFactor + goalOffset)) / 50) * 50
}

export function healthDietLabel(value: string): string {
  return healthDietOptions.find(option => option.value === value)?.label ?? value
}
