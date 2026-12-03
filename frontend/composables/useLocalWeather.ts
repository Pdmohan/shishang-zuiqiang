import {
  uapiWeatherCode,
  uapiWeatherInfo,
  weatherCodeInfo,
  weatherComfortProfile,
  windPowerToKmh,
} from '~/utils/weather'
import type { WeatherKind } from '~/utils/weather'

export interface WeatherLocation {
  city: string
  region: string
  country: string
  latitude?: number
  longitude?: number
  source: 'ip' | 'gps' | 'manual'
}

export interface LocalWeather {
  temperature: number
  apparent: number
  humidity: number
  wind: number
  windText: string
  code: number
  label: string
  icon: string
  kind: WeatherKind
  updatedAt: string
}

interface UapiWeatherResponse {
  province?: string
  city?: string
  district?: string
  weather?: string
  weather_icon?: string | number
  temperature?: number
  feels_like?: number
  humidity?: number
  wind_direction?: string
  wind_power?: string
  report_time?: string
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

const UAPI_BASE = 'https://uapis.cn/api/v1'
const CACHE_KEY = 'sszq-local-weather:v2'
const CACHE_TTL = 30 * 60 * 1000

function fetchWithTimeout(url: string, timeout = 8000): Promise<Response> {
  const controller = new AbortController()
  const timer = setTimeout(() => controller.abort(), timeout)

  return fetch(url, { signal: controller.signal }).finally(() => clearTimeout(timer))
}

function numeric(value: unknown, fallback: number): number {
  const number = typeof value === 'number' ? value : Number(value)
  return Number.isFinite(number) ? number : fallback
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

async function fetchUapiWeather(params: URLSearchParams): Promise<UapiWeatherResponse> {
  params.set('extended', 'true')
  params.set('lang', 'zh')

  const response = await fetchWithTimeout(`${UAPI_BASE}/misc/weather?${params}`)
  if (!response.ok) throw new Error('uapi weather unavailable')

  const payload = await response.json() as UapiWeatherResponse
  if (!Number.isFinite(numeric(payload.temperature, Number.NaN))) {
    throw new Error('uapi weather invalid')
  }

  return payload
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

  function applyUapiWeather(nextLocation: WeatherLocation, payload: UapiWeatherResponse) {
    const temperature = numeric(payload.temperature, 0)
    const apparent = numeric(payload.feels_like, temperature)
    const humidity = numeric(payload.humidity, 0)
    const wind = windPowerToKmh(payload.wind_power || '')
    const info = uapiWeatherInfo(payload.weather || '', String(payload.weather_icon || ''))
    const code = uapiWeatherCode(payload.weather || '', String(payload.weather_icon || ''))
    const comfort = weatherComfortProfile(code, temperature, apparent, humidity, wind)

    location.value = nextLocation
    weather.value = {
      temperature: Math.round(temperature),
      apparent: Math.round(apparent),
      humidity: Math.round(humidity),
      wind,
      windText: [payload.wind_direction, payload.wind_power].filter(Boolean).join(' · ') || '风力暂缺',
      code,
      label: info.label,
      icon: info.icon,
      kind: comfort.kind,
      updatedAt: new Date().toISOString(),
    }
  }

  function locationFromUapi(
    payload: UapiWeatherResponse,
    source: WeatherLocation['source'],
    coordinates?: { latitude: number, longitude: number },
  ): WeatherLocation {
    const region = payload.province?.trim() || ''

    return {
      city: payload.city?.trim() || payload.district?.trim() || '当前位置',
      region,
      country: region ? '中国' : '',
      latitude: coordinates?.latitude,
      longitude: coordinates?.longitude,
      source,
    }
  }

  async function loadUapiAuto() {
    const payload = await fetchUapiWeather(new URLSearchParams())
    if (!payload.city && !payload.district) throw new Error('uapi location missing')

    applyUapiWeather(locationFromUapi(payload, 'ip'), payload)
    persist()
  }

  async function loadUapiByCity(
    city: string,
    source: WeatherLocation['source'],
    coordinates?: { latitude: number, longitude: number },
  ) {
    const payload = await fetchUapiWeather(new URLSearchParams({ city }))
    applyUapiWeather(locationFromUapi(payload, source, coordinates), payload)
    persist()
  }

  async function loadOpenMeteo(nextLocation: WeatherLocation) {
    if (nextLocation.latitude === undefined || nextLocation.longitude === undefined) {
      throw new Error('coordinates unavailable')
    }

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
    const wind = Math.round(payload.current.wind_speed_10m)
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
      wind,
      windText: `${wind} km/h`,
      code: payload.current.weather_code,
      label: codeInfo.label,
      icon: codeInfo.icon,
      kind: comfort.kind,
      updatedAt: new Date().toISOString(),
    }
    persist()
  }

  async function detectByOpenMeteo() {
    const response = await fetchWithTimeout('https://ipwho.is/')
    if (!response.ok) throw new Error('location unavailable')

    const payload = await response.json() as IpLocationResponse
    if (!payload.success || payload.latitude === undefined || payload.longitude === undefined) {
      throw new Error('location unavailable')
    }

    await loadOpenMeteo({
      city: payload.city || '当前位置',
      region: payload.region || '',
      country: payload.country || '',
      latitude: payload.latitude,
      longitude: payload.longitude,
      source: 'ip',
    })
  }

  async function detectByIp() {
    try {
      await loadUapiAuto()
      return
    } catch {
      // UAPI unavailable, fall back to the previous source.
    }

    await detectByOpenMeteo()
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
      const city = geo.city || geo.locality || ''
      const coordinates = { latitude, longitude }

      if (city) {
        try {
          await loadUapiByCity(city, 'gps', coordinates)
          return
        } catch {
          // Fall back to coordinate-based weather below.
        }
      }

      await loadOpenMeteo({
        city: city || '当前位置',
        region: geo.principalSubdivision || '',
        country: geo.countryName || '',
        ...coordinates,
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
      try {
        await loadUapiByCity(keyword, 'manual')
        return true
      } catch {
        // UAPI may not cover every international city; Open-Meteo is the fallback.
      }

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

      await loadOpenMeteo({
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
