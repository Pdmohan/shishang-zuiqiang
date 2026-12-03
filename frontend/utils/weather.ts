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
