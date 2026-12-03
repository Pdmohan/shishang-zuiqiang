<template>
  <section class="weather-duo reveal">
    <div class="duo-head">
      <div>
        <p class="panel-kicker">Weather & table</p>
        <h2>今天的天，配今天的菜</h2>
        <p>根据当前登录位置、实时天气和最近口味，给两张不同的饭桌灵感。</p>
      </div>

      <div class="location-tools">
        <button type="button" class="locate-button" :disabled="loading" @click="useAccurateLocation">
          <UIcon name="i-ri-focus-3-line" size="14" />
          {{ loading ? '定位中…' : '精确定位' }}
        </button>
        <form class="city-search" @submit.prevent="changeCity">
          <input v-model.trim="cityQuery" type="search" placeholder="输入城市，如 上海">
          <button type="submit" :disabled="loading || !cityQuery">切换</button>
        </form>
      </div>
    </div>

    <p v-if="error" class="weather-error">
      <UIcon name="i-ri-cloud-off-line" size="13" />
      {{ error }}
    </p>

    <div class="weather-grid">
      <article class="weather-module region-module">
        <div class="weather-bar">
          <span class="weather-icon">
            <UIcon :name="weatherIcon" size="21" />
          </span>
          <div class="weather-copy">
            <strong>{{ weather ? `${weather.temperature}°` : '—' }}</strong>
            <span>{{ weather ? weather.label : loading ? '天气加载中' : '天气待获取' }}</span>
          </div>
          <div class="weather-place">
            <UIcon name="i-ri-map-pin-line" size="13" />
            {{ locationLabel }}
            <small>{{ locationSource }}</small>
          </div>
        </div>

        <div class="module-copy">
          <span class="module-kicker">Local flavour</span>
          <h3>{{ regionProfile.title }}</h3>
          <p>{{ regionProfile.description }}</p>
          <div class="module-tags">
            <span v-for="tag in regionProfile.tags" :key="tag">{{ tag }}</span>
            <span v-if="weather">体感 {{ weather.apparent }}°</span>
          </div>
        </div>

        <div class="picks">
          <NuxtLink
            v-for="(recipe, index) in regionalPicks"
            :key="recipe.id"
            :to="`/recipes/${recipe.id}`"
            class="pick-row"
          >
            <span class="pick-no">{{ String(index + 1).padStart(2, '0') }}</span>
            <div>
              <strong>{{ recipe.name }}</strong>
              <small>{{ recipe.categoryName }} · {{ recipe.taste }}</small>
            </div>
            <em>{{ regionalReason(recipe) }}</em>
            <UIcon name="i-ri-arrow-right-up-line" size="13" />
          </NuxtLink>
        </div>

        <footer>
          <span>{{ locationFooter }}</span>
          <button type="button" @click="regionalSeed += 1">
            换一组
            <UIcon name="i-ri-shuffle-line" size="12" />
          </button>
        </footer>
      </article>

      <article class="weather-module comfort-module">
        <div class="weather-bar">
          <span class="weather-icon">
            <UIcon :name="weatherIcon" size="21" />
          </span>
          <div class="weather-copy">
            <strong>{{ weather ? `${weather.temperature}°` : '—' }}</strong>
            <span>{{ weather ? weather.label : loading ? '天气加载中' : '天气待获取' }}</span>
          </div>
          <div class="weather-place">
            <UIcon name="i-ri-water-percent-line" size="13" />
            湿度 {{ weather ? `${weather.humidity}%` : '—' }}
            <small>风 {{ weather ? weather.windText : '—' }}</small>
          </div>
        </div>

        <div class="module-copy">
          <span class="module-kicker">Weather comfort</span>
          <h3>{{ weatherProfile.title }}</h3>
          <p>{{ weatherProfile.description }}</p>
          <div class="module-tags">
            <span v-for="tag in weatherProfile.tags" :key="tag">{{ tag }}</span>
          </div>
        </div>

        <div class="picks">
          <NuxtLink
            v-for="(recipe, index) in weatherPicks"
            :key="recipe.id"
            :to="`/recipes/${recipe.id}`"
            class="pick-row"
          >
            <span class="pick-no">{{ String(index + 1).padStart(2, '0') }}</span>
            <div>
              <strong>{{ recipe.name }}</strong>
              <small>{{ recipe.categoryName }} · {{ recipe.time }} 分钟</small>
            </div>
            <em>{{ weatherReason(recipe) }}</em>
            <UIcon name="i-ri-arrow-right-up-line" size="13" />
          </NuxtLink>
        </div>

        <footer>
          <span>{{ weather ? `更新于 ${updatedTime}` : '等待实时天气' }}</span>
          <button type="button" @click="weatherSeed += 1">
            换一组
            <UIcon name="i-ri-shuffle-line" size="12" />
          </button>
        </footer>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { WeatherComfortProfile } from '~/utils/weather'
import { weatherComfortProfile } from '~/utils/weather'
import { regionProfileFor } from '~/utils/regionalFood'

interface WeatherRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
  summary?: string
}

const props = defineProps<{
  recipes: WeatherRecipe[]
}>()

const { user } = useAuth()
const {
  location,
  weather,
  loading,
  error,
  ensureWeather,
  useAccurateLocation,
  searchCity,
} = useLocalWeather()

const cityQuery = ref('')
const regionalSeed = ref(0)
const weatherSeed = ref(0)

const regionProfile = computed(() =>
  regionProfileFor(location.value?.region || location.value?.city || '', location.value?.country || ''),
)

const weatherProfile = computed<WeatherComfortProfile>(() => {
  if (!weather.value) {
    return {
      kind: 'mild',
      title: '等一场实时天气',
      description: '正在读取当前天气；也可以手动切换城市后重新推荐。',
      tags: ['均衡', '时令', '家常'],
      categories: ['home', 'veg', 'soup', 'staple'],
    }
  }

  return weatherComfortProfile(
    weather.value.code,
    weather.value.temperature,
    weather.value.apparent,
    weather.value.humidity,
    weather.value.wind,
  )
})

const weatherIcon = computed(() => weather.value?.icon ?? 'i-ri-cloud-line')

const locationLabel = computed(() => {
  if (!location.value) return loading.value ? '正在定位' : '位置待获取'

  const normalized = [location.value.region, location.value.city]
    .map(item => item.replace(/[省市]$/, ''))
    .filter(Boolean)
  const parts = normalized.filter((item, index, list) =>
    item && list.findIndex(other => other.includes(item) || item.includes(other)) === index,
  )
  return parts.join(' · ') || location.value.country || '当前位置'
})

const locationFooter = computed(() => {
  if (location.value?.source === 'manual') return '手动切换的城市'
  if (location.value?.source === 'gps') return '精确定位城市'
  return user.value ? `${user.value.displayName} 的当前地区` : '当前网络地区'
})

const locationSource = computed(() => {
  if (!location.value) return '网络位置'
  if (location.value.source === 'gps') return '精确定位'
  if (location.value.source === 'manual') return '手动选择'
  return '网络位置'
})

const updatedTime = computed(() => {
  if (!weather.value) return ''
  const date = new Date(weather.value.updatedAt)
  if (Number.isNaN(date.getTime())) return ''

  return new Intl.DateTimeFormat('zh-CN', {
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
})

function hash(value: string): number {
  let result = 0
  for (let index = 0; index < value.length; index += 1) {
    result = (result * 31 + value.charCodeAt(index)) >>> 0
  }
  return result
}

function dietPenalty(recipe: WeatherRecipe): number {
  const health = user.value?.health
  if (!health) return 0

  const text = `${recipe.name} ${recipe.taste} ${recipe.summary ?? ''}`
  let penalty = 0

  if (health.diet.includes('no-spicy') && /辣|麻/.test(text)) penalty -= 8
  if (health.diet.includes('low-oil') && /炸|煎|红烧|干煸|回锅/.test(text)) penalty -= 5
  if (health.diet.includes('low-sugar') && /甜|糖|焦糖|蜜/.test(text)) penalty -= 5
  if (health.diet.includes('low-salt') && /咸|酱|卤|腌|腊|椒盐/.test(text)) penalty -= 3

  return penalty
}

function allowedByDiet(recipe: WeatherRecipe): boolean {
  const health = user.value?.health
  if (!health) return true
  return !(health.diet.includes('no-seafood') && recipe.category === 'seafood')
}

function regionalScore(recipe: WeatherRecipe): number {
  const text = `${recipe.name} ${recipe.taste} ${recipe.summary ?? ''}`
  let score = ((hash(recipe.id) + regionalSeed.value * 19) % 16) / 10

  if (regionProfile.value.dishes.some((dish: string) => recipe.name.includes(dish) || dish.includes(recipe.name))) {
    score += 20
  }

  if (regionProfile.value.categories.includes(recipe.category)) score += 4
  regionProfile.value.tags.forEach((tag: string) => {
    if (text.includes(tag)) score += 3
  })

  if (weather.value) {
    if (weatherProfile.value.categories.includes(recipe.category)) score += 2
    weatherProfile.value.tags.forEach((tag: string) => {
      if (text.includes(tag)) score += 1
    })
  }

  if (user.value?.preferences.taste && recipe.taste.includes(user.value.preferences.taste)) score += 2

  return score + dietPenalty(recipe)
}

function weatherScore(recipe: WeatherRecipe): number {
  const text = `${recipe.name} ${recipe.taste} ${recipe.summary ?? ''}`
  let score = ((hash(recipe.id) + weatherSeed.value * 23) % 16) / 10

  if (weatherProfile.value.categories.includes(recipe.category)) score += 6
  weatherProfile.value.tags.forEach((tag: string) => {
    if (text.includes(tag)) score += 4
  })

  if (weather.value?.kind === 'hot' && ['cold', 'veg', 'dessert'].includes(recipe.category)) score += 3
  if (weather.value?.kind === 'cold' && ['soup', 'meat', 'staple'].includes(recipe.category)) score += 3
  if (weather.value?.kind === 'rain' && recipe.category === 'soup') score += 4
  if (weather.value?.kind === 'humid' && recipe.category === 'veg') score += 3

  if (user.value?.preferences.taste && recipe.taste.includes(user.value.preferences.taste)) score += 2

  return score + dietPenalty(recipe)
}

function ranked(scoreFn: (recipe: WeatherRecipe) => number): WeatherRecipe[] {
  return props.recipes
    .filter(allowedByDiet)
    .map(recipe => ({ recipe, score: scoreFn(recipe) }))
    .sort((a, b) => b.score - a.score)
    .map(item => item.recipe)
}

function rotatedPicks(recipes: WeatherRecipe[], seedValue: number): WeatherRecipe[] {
  if (recipes.length <= 3) return recipes

  const pool = recipes.slice(0, 5)
  const offset = seedValue % pool.length
  return [...pool.slice(offset), ...pool.slice(0, offset)].slice(0, 3)
}

const regionalPicks = computed(() => rotatedPicks(ranked(regionalScore), regionalSeed.value))
const weatherPicks = computed(() => rotatedPicks(ranked(weatherScore), weatherSeed.value))

function regionalReason(recipe: WeatherRecipe): string {
  const localDish = regionProfile.value.dishes.find((dish: string) => recipe.name.includes(dish))
  if (localDish) return '地方代表味'
  if (regionProfile.value.categories.includes(recipe.category)) return '本地常吃'
  return weather.value ? `${weather.value.label}适配` : '地区灵感'
}

function weatherReason(recipe: WeatherRecipe): string {
  if (weatherProfile.value.categories.includes(recipe.category)) {
    return weatherProfile.value.tags[0] ?? '天气适配'
  }
  if (weather.value?.kind === 'rain' && recipe.category === 'soup') return '雨天暖胃'
  return weather.value ? `${weather.value.temperature}°适配` : '舒适搭配'
}

async function changeCity() {
  if (!cityQuery.value) return
  const ok = await searchCity(cityQuery.value)
  if (ok) cityQuery.value = ''
}

onMounted(() => {
  void ensureWeather()
})
</script>

<style scoped>
.weather-duo {
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 26px;
  background:
    radial-gradient(480px 260px at 0% 0%, color-mix(in srgb, var(--tone-amber) 7%, transparent), transparent 72%),
    radial-gradient(460px 240px at 100% 0%, color-mix(in srgb, var(--tone-sky) 7%, transparent), transparent 72%),
    var(--surface-soft);
}

.duo-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 16px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--tone-sky);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.duo-head h2 {
  margin: 0;
  font-size: clamp(25px, 3vw, 34px);
  letter-spacing: -0.04em;
}

.duo-head p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.location-tools {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 6px;
}

.locate-button {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 32px;
  padding: 0 10px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.locate-button:hover:not(:disabled) {
  border-color: var(--accent);
  color: var(--accent);
}

.locate-button:disabled {
  opacity: 0.5;
}

.city-search {
  display: flex;
  height: 32px;
  overflow: hidden;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
}

.city-search input {
  width: 118px;
  padding: 0 9px;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
}

.city-search input::placeholder {
  color: var(--placeholder);
}

.city-search button {
  padding: 0 9px;
  border: 0;
  border-left: 1px solid var(--line);
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.city-search button:disabled {
  opacity: 0.4;
}

.weather-error {
  display: flex;
  align-items: center;
  gap: 5px;
  margin: 0 0 12px;
  padding: 7px 10px;
  border-radius: 9px;
  background: var(--danger-bg);
  color: var(--danger);
  font-size: 12px;
}

.weather-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.weather-module {
  position: relative;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  padding: 17px;
  border: 1px solid color-mix(in srgb, var(--module-tone) 26%, var(--line));
  border-radius: 20px;
  background: var(--surface-soft);
}

.weather-module::before {
  content: "";
  position: absolute;
  top: 0;
  right: 18px;
  left: 18px;
  height: 2px;
  border-radius: 999px;
  background: linear-gradient(90deg, transparent, var(--module-tone), transparent);
  opacity: 0.62;
}

.region-module {
  --module-tone: var(--tone-amber);
  background:
    radial-gradient(280px 180px at 0% 0%, color-mix(in srgb, var(--module-tone) 12%, transparent), transparent 72%),
    var(--surface);
}

.comfort-module {
  --module-tone: var(--tone-sky);
  background:
    radial-gradient(280px 180px at 100% 0%, color-mix(in srgb, var(--module-tone) 12%, transparent), transparent 72%),
    var(--surface);
}

.weather-bar {
  display: flex;
  align-items: center;
  gap: 9px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--line);
}

.weather-icon {
  display: grid;
  width: 38px;
  height: 38px;
  place-items: center;
  border-radius: 12px;
  background: color-mix(in srgb, var(--module-tone) 9%, transparent);
  color: var(--module-tone);
}

.comfort-module .weather-icon {
  background: color-mix(in srgb, var(--module-tone) 9%, transparent);
  color: var(--module-tone);
}

.weather-copy {
  display: flex;
  align-items: baseline;
  gap: 5px;
}

.weather-copy strong {
  font-family: Georgia, "Times New Roman", serif;
  font-size: 25px;
  font-style: italic;
  font-weight: 400;
}

.weather-copy span {
  color: var(--muted);
  font-size: 12px;
}

.weather-place {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-left: auto;
  color: var(--muted);
  font-size: 12px;
  text-align: right;
}

.weather-place small {
  color: var(--faint);
  font-size: 12px;
}

.module-copy {
  margin-top: 14px;
}

.module-kicker {
  color: var(--module-tone);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.comfort-module .module-kicker {
  color: var(--module-tone);
}

.module-copy h3 {
  margin: 6px 0 0;
  font-size: 23px;
  letter-spacing: -0.03em;
}

.module-copy p {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.module-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 10px;
}

.module-tags span {
  padding: 3px 7px;
  border: 1px solid color-mix(in srgb, var(--module-tone) 18%, var(--line));
  border-radius: 999px;
  color: color-mix(in srgb, var(--module-tone) 45%, var(--faint));
  font-size: 12px;
}

.picks {
  display: grid;
  gap: 5px;
  margin-top: 14px;
}

.pick-row {
  display: grid;
  grid-template-columns: 20px minmax(0, 1fr) auto 13px;
  gap: 7px;
  align-items: center;
  padding: 8px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--surface);
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.2s ease, transform 0.2s ease;
}

.pick-row:hover {
  border-color: color-mix(in srgb, var(--module-tone) 35%, var(--line));
  transform: translateX(2px);
}

.pick-no {
  color: var(--module-tone);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
}

.pick-row strong {
  display: block;
  overflow: hidden;
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pick-row small {
  display: block;
  margin-top: 2px;
  overflow: hidden;
  color: var(--faint);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pick-row em {
  color: var(--muted);
  font-size: 12px;
  font-style: normal;
  white-space: nowrap;
}

.pick-row :deep(.iconify) {
  color: var(--faint);
}

.weather-module footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-top: auto;
  padding-top: 12px;
  color: var(--faint);
  font-size: 12px;
}

.weather-module footer button {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--module-tone);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

@media (max-width: 900px) {
  .duo-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 12px;
  }

  .location-tools {
    justify-content: flex-start;
  }

  .weather-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .weather-duo {
    padding: 17px;
  }

  .weather-place {
    align-items: flex-end;
    flex-direction: column;
    gap: 2px;
  }

  .pick-row {
    grid-template-columns: 18px minmax(0, 1fr) 13px;
  }

  .pick-row em {
    display: none;
  }
}

@media (prefers-reduced-motion: reduce) {
  .pick-row {
    transition: none;
  }
}
</style>
