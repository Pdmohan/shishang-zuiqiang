export type WeatherKind = 'hot' | 'cold' | 'rain' | 'snow' | 'humid' | 'windy' | 'mild'

export interface WeatherCodeInfo {
  label: string
  icon: string
}

export interface WeatherComfortProfile {
  title: string
  description: string
  tags: string[]
  categories: string[]
  kind: WeatherKind
}

export function weatherCodeInfo(code: number): WeatherCodeInfo {
  if (code === 0) return { label: '晴朗', icon: 'i-ri-sun-line' }
  if ([1, 2, 3].includes(code)) return { label: '多云', icon: 'i-ri-cloud-line' }
  if ([45, 48].includes(code)) return { label: '有雾', icon: 'i-ri-mist-line' }
  if ([51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82].includes(code)) {
    return { label: '有雨', icon: 'i-ri-rainy-line' }
  }
  if ([71, 73, 75, 77, 85, 86].includes(code)) return { label: '有雪', icon: 'i-ri-snowy-line' }
  if ([95, 96, 99].includes(code)) return { label: '雷雨', icon: 'i-ri-thunderstorms-line' }
  return { label: '天气变化', icon: 'i-ri-cloud-line' }
}

export function uapiWeatherInfo(weather: string, iconCode: string): WeatherCodeInfo {
  const description = weather.trim() || '天气变化'
  const iconNumber = Number.parseInt(iconCode, 10)

  if (/雷/.test(description) || (iconNumber >= 302 && iconNumber <= 304)) {
    return { label: description, icon: 'i-ri-thunderstorms-line' }
  }

  if (/雪|雨夹雪|霰|冰雹/.test(description) || (iconNumber >= 400 && iconNumber <= 499)) {
    return { label: description, icon: 'i-ri-snowy-line' }
  }

  if (/雨|阵雨|暴雨|毛毛雨|冻雨/.test(description) || (iconNumber >= 300 && iconNumber <= 399)) {
    return { label: description, icon: 'i-ri-rainy-line' }
  }

  if (/雾|霾|沙|尘/.test(description) || (iconNumber >= 500 && iconNumber <= 515)) {
    return { label: description, icon: 'i-ri-mist-line' }
  }

  if (/晴/.test(description)) {
    return { label: description, icon: 'i-ri-sun-line' }
  }

  return { label: description, icon: 'i-ri-cloud-line' }
}

export function uapiWeatherCode(weather: string, iconCode: string): number {
  const description = weather.trim()
  const iconNumber = Number.parseInt(iconCode, 10)

  if (/雷/.test(description) || (iconNumber >= 302 && iconNumber <= 304)) return 95
  if (/雪|雨夹雪|霰|冰雹/.test(description) || (iconNumber >= 400 && iconNumber <= 499)) return 71
  if (/雨|阵雨|暴雨|毛毛雨|冻雨/.test(description) || (iconNumber >= 300 && iconNumber <= 399)) return 61
  if (/雾|霾|沙|尘/.test(description) || (iconNumber >= 500 && iconNumber <= 515)) return 45
  if (/阴/.test(description) || iconNumber === 104) return 3
  if (/多云|少云/.test(description) || iconNumber === 101 || iconNumber === 102 || iconNumber === 103) return 2
  return 0
}

export function windPowerToKmh(windPower: string): number {
  const levels = windPower.match(/\d+/g)?.map(Number)
  if (levels?.length) {
    const level = Math.max(...levels)
    const table = [0, 1, 6, 12, 20, 29, 39, 50, 62, 75, 89, 103, 118]
    return table[Math.min(level, table.length - 1)]
  }

  if (/微/.test(windPower)) return 12
  if (/大/.test(windPower)) return 35
  return 18
}

export function weatherComfortProfile(
  code: number,
  temperature: number,
  apparent: number,
  humidity: number,
  wind: number,
): WeatherComfortProfile {
  if ([71, 73, 75, 77, 85, 86].includes(code) || temperature <= 5) {
    return {
      kind: 'snow',
      title: '冷天要吃点热乎的',
      description: '优先热汤、炖煮和主食，给身体补一点能量和温度。',
      tags: ['热汤', '炖煮', '暖胃'],
      categories: ['soup', 'meat', 'home', 'staple'],
    }
  }

  if (temperature >= 28 || apparent >= 29) {
    return {
      kind: 'hot',
      title: '今天清爽一点更舒服',
      description: '少油、带酸味或凉拌的菜更容易入口，也可以搭配清汤。',
      tags: ['清爽', '凉菜', '少油'],
      categories: ['cold', 'veg', 'soup', 'dessert'],
    }
  }

  if ([51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82, 95, 96, 99].includes(code)) {
    return {
      kind: 'rain',
      title: '雨天来一碗热的',
      description: '湿冷或有雨时，汤羹、热菜和带一点酸辣的饭更合适。',
      tags: ['汤羹', '热乎', '酸辣'],
      categories: ['soup', 'home', 'staple', 'meat'],
    }
  }

  if (temperature <= 12) {
    return {
      kind: 'cold',
      title: '天凉了，吃点暖的',
      description: '优先热汤、炖菜和主食，避免整餐都太凉。',
      tags: ['汤羹', '暖胃', '炖煮'],
      categories: ['soup', 'meat', 'home', 'staple'],
    }
  }

  if (humidity >= 78 && temperature >= 18) {
    return {
      kind: 'humid',
      title: '湿气重，吃得清爽些',
      description: '清爽蔬菜、凉拌小菜和带酸味的菜会更开胃。',
      tags: ['清爽', '开胃', '少油'],
      categories: ['veg', 'cold', 'soup'],
    }
  }

  if (wind >= 25) {
    return {
      kind: 'windy',
      title: '风大，来点热汤',
      description: '风大的时候，热汤和热菜比冷食更舒服。',
      tags: ['热汤', '热菜', '暖身'],
      categories: ['soup', 'home', 'staple'],
    }
  }

  return {
    kind: 'mild',
    title: '今天的天气很适合均衡吃',
    description: '温度舒适，可以按一荤一素一汤的结构正常搭配。',
    tags: ['均衡', '时令', '家常'],
    categories: ['home', 'veg', 'soup', 'staple'],
  }
}
