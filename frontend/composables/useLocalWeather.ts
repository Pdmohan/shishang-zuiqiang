import { weatherCodeInfo, weatherComfortProfile } from '~/utils/weather'
import type { WeatherKind } from '~/utils/weather'

export interface WeatherLocation {
  city: string
  region: string
  country: string
  latitude: number
  longitude: number
  source: 'ip' | 'gps' | 'manual'
}

export interface LocalWeather {
  temperature: number
  apparent: number
  humidity: number
  wind: number
  code: number
  label: string
  icon: string
  kind: WeatherKind
  updatedAt: string
}

interface IpLocationResponse {
  success: boolean
  city?: string
  region?: string
  country?: string
  latitude?: number
  longitude?: number
}

interface ReverseGeocodeResponse {
  city?: string
  locality?: string
  principalSubdivision?: string
  countryName?: string
}

interface GeocodeResponse {
  results?: Array<{
    name: string
    admin1?: string
    country?: string
    latitude: number
    longitude: number
  }>
}

interface WeatherResponse {
  current?: {
    temperature_2m: number
    apparent_temperature: number
    weather_code: number
    relative_humidity_2m: number
    wind_speed_10m: number
  }
}

const CACHE_KEY = 'sszq-local-weather:v1'
const CACHE_TTL = 30 * 60 * 1000

function fetchWithTimeout(url: string, timeout = 8000): Promise<Response> {
  const controller = new AbortController()
  const timer = setTimeout(() => controller.abort(), timeout)

  return fetch(url, { signal: controller.signal }).finally(() => clearTimeout(timer))
}

function readCache(): { location: WeatherLocation, weather: LocalWeather } | null {
  if (typeof window === 'undefined') return null

  try {
    const raw = window.localStorage.getItem(CACHE_KEY)
    if (!raw) return null

    const parsed = JSON.parse(raw) as { at?: number, location?: WeatherLocation, weather?: LocalWeather }
    if (!parsed.at || Date.now() - parsed.at > CACHE_TTL || !parsed.location || !parsed.weather) return null

    return { location: parsed.location, weather: parsed.weather }
  } catch {
    return null
  }
}

export function useLocalWeather() {
  const location = useState<WeatherLocation | null>('local-weather-location', () => null)
  const weather = useState<LocalWeather | null>('local-weather-data', () => null)
  const loading = useState('local-weather-loading', () => false)
  const error = useState<string | null>('local-weather-error', () => null)
  const initialized = useState('local-weather-initialized', () => false)

  function persist() {
    if (typeof window === 'undefined' || !location.value || !weather.value) return

    try {
      window.localStorage.setItem(CACHE_KEY, JSON.stringify({
        at: Date.now(),
        location: location.value,
        weather: weather.value,
      }))
    } catch {
      // 缓存失败不影响实时读取
    }
  }

  async function loadWeather(nextLocation: WeatherLocation) {
    const params = new URLSearchParams({
      latitude: String(nextLocation.latitude),
      longitude: String(nextLocation.longitude),
      current: 'temperature_2m,apparent_temperature,weather_code,relative_humidity_2m,wind_speed_10m',
      timezone: 'auto',
    })
    const response = await fetchWithTimeout(`https://api.open-meteo.com/v1/forecast?${params}`)

    if (!response.ok) throw new Error('weather unavailable')

    const payload = await response.json() as WeatherResponse
    if (!payload.current) throw new Error('weather unavailable')

    const codeInfo = weatherCodeInfo(payload.current.weather_code)
    const comfort = weatherComfortProfile(
      payload.current.weather_code,
      payload.current.temperature_2m,
      payload.current.apparent_temperature,
      payload.current.relative_humidity_2m,
      payload.current.wind_speed_10m,
    )

    location.value = nextLocation
    weather.value = {
      temperature: Math.round(payload.current.temperature_2m),
      apparent: Math.round(payload.current.apparent_temperature),
      humidity: Math.round(payload.current.relative_humidity_2m),
      wind: Math.round(payload.current.wind_speed_10m),
      code: payload.current.weather_code,
      label: codeInfo.label,
      icon: codeInfo.icon,
      kind: comfort.kind,
      updatedAt: new Date().toISOString(),
    }
    persist()
  }

  async function detectByIp() {
    const response = await fetchWithTimeout('https://ipwho.is/')
    if (!response.ok) throw new Error('location unavailable')

    const payload = await response.json() as IpLocationResponse
    if (!payload.success || payload.latitude === undefined || payload.longitude === undefined) {
      throw new Error('location unavailable')
    }

    await loadWeather({
      city: payload.city || '当前位置',
      region: payload.region || '',
      country: payload.country || '',
      latitude: payload.latitude,
      longitude: payload.longitude,
      source: 'ip',
    })
  }

  async function ensureWeather() {
    if (typeof window === 'undefined' || loading.value) return
    if (initialized.value && weather.value) return

    initialized.value = true
    const cached = readCache()

    if (cached) {
      location.value = cached.location
      weather.value = cached.weather
      return
    }

    loading.value = true
    error.value = null

    try {
      await detectByIp()
    } catch {
      error.value = '位置或天气暂时无法获取，可以手动切换城市。'
    } finally {
      loading.value = false
    }
  }

  async function useAccurateLocation() {
    if (typeof navigator === 'undefined' || !navigator.geolocation) {
      error.value = '当前浏览器不支持定位。'
      return
    }

    loading.value = true
    error.value = null

    try {
      const position = await new Promise<GeolocationPosition>((resolve, reject) => {
        navigator.geolocation.getCurrentPosition(resolve, reject, {
          enableHighAccuracy: false,
          timeout: 8000,
          maximumAge: 10 * 60 * 1000,
        })
      })
      const { latitude, longitude } = position.coords
      const reverse = await fetchWithTimeout(
        `https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${latitude}&longitude=${longitude}&localityLanguage=zh`,
      )
      const geo = reverse.ok ? await reverse.json() as ReverseGeocodeResponse : {}

      await loadWeather({
        city: geo.city || geo.locality || '当前位置',
        region: geo.principalSubdivision || '',
        country: geo.countryName || '',
        latitude,
        longitude,
        source: 'gps',
      })
    } catch {
      error.value = '精确定位失败，可以继续使用网络位置或手动搜索城市。'
    } finally {
      loading.value = false
    }
  }

  async function searchCity(query: string): Promise<boolean> {
    const keyword = query.trim()
    if (!keyword) return false

    loading.value = true
    error.value = null

    try {
      const response = await fetchWithTimeout(
        `https://geocoding-api.open-meteo.com/v1/search?name=${encodeURIComponent(keyword)}&count=1&language=zh&format=json`,
      )
      if (!response.ok) throw new Error('geocode unavailable')

      const payload = await response.json() as GeocodeResponse
      const result = payload.results?.[0]
      if (!result) {
        error.value = `没有找到「${keyword}」，换个城市名试试。`
        return false
      }

      await loadWeather({
        city: result.name,
        region: result.admin1 || '',
        country: result.country || '',
        latitude: result.latitude,
        longitude: result.longitude,
        source: 'manual',
      })
      return true
    } catch {
      error.value = '城市搜索失败，请稍后再试。'
      return false
    } finally {
      loading.value = false
    }
  }

  return {
    location,
    weather,
    loading,
    error,
    ensureWeather,
    useAccurateLocation,
    searchCity,
  }
}
