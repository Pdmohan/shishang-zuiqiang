export interface ScaledIngredientAmount {
  text: string
  scalable: boolean
}

export interface ParsedIngredientAmount {
  quantity: number | null
  unit: string
  suffix: string
  text: string
  scalable: boolean
}

const exactQuantityPattern = /^(\d+\s*\/\s*\d+|\d+(?:\.\d+)?|半)\s*/
const measurePattern = /(\d+(?:\.\d+)?)\s*(克|毫升|g|ml)/g

function parseQuantity(raw: string): number {
  if (raw === '半') return 0.5

  if (raw.includes('/')) {
    const [numerator, denominator] = raw.split('/').map(part => Number(part.trim()))
    return denominator ? numerator / denominator : Number.NaN
  }

  return Number(raw)
}

function roundTo(value: number, step: number): number {
  return Math.round(value / step) * step
}

function formatQuantity(value: number, unit: string): string {
  if (!Number.isFinite(value)) return ''

  if (['克', '毫升', 'g', 'ml'].includes(unit)) {
    const rounded = value >= 100
      ? roundTo(value, 5)
      : value >= 10
        ? Math.round(value)
        : Math.round(value * 10) / 10
    return String(Number(rounded.toFixed(1)))
  }

  if (value === 0.5) return '半'

  return String(Number(value.toFixed(2)))
}

function scaleMeasures(text: string, factor: number): string {
  return text.replace(measurePattern, (_match, raw: string, unit: string) => {
    const scaled = Number(raw) * factor
    return `${formatQuantity(scaled, unit)} ${unit}`
  })
}

export function scaleIngredientAmount(amount: string, factor: number): ScaledIngredientAmount {
  const original = amount.trim()

  if (!original || !Number.isFinite(factor) || factor <= 0) {
    return { text: original, scalable: false }
  }

  const match = original.match(exactQuantityPattern)
  if (!match) {
    return { text: original, scalable: false }
  }

  const quantity = parseQuantity(match[1] ?? '')
  if (!Number.isFinite(quantity)) {
    return { text: original, scalable: false }
  }

  if (Math.abs(factor - 1) < 0.001) {
    return { text: original, scalable: true }
  }

  const rest = original.slice(match[0].length)
  const unitMatch = rest.match(/^[^\s（(]+/)
  const unit = unitMatch?.[0] ?? ''
  const suffix = unit ? rest.slice(unit.length) : rest
  const scaledQuantity = formatQuantity(quantity * factor, unit)
  const prefix = scaledQuantity === '半' ? '' : ' '
  const scaledSuffix = scaleMeasures(suffix, factor)

  return {
    text: `${scaledQuantity}${prefix}${unit}${scaledSuffix}`.trim(),
    scalable: true,
  }
}

export function parseIngredientAmount(amount: string): ParsedIngredientAmount {
  const original = amount.trim()
  const match = original.match(exactQuantityPattern)

  if (!match) {
    return {
      quantity: null,
      unit: original,
      suffix: '',
      text: original,
      scalable: false,
    }
  }

  const quantity = parseQuantity(match[1] ?? '')
  if (!Number.isFinite(quantity)) {
    return {
      quantity: null,
      unit: original,
      suffix: '',
      text: original,
      scalable: false,
    }
  }

  const rest = original.slice(match[0].length)
  const unitMatch = rest.match(/^[^\s（(]+/)
  const unit = unitMatch?.[0] ?? ''

  return {
    quantity,
    unit,
    suffix: unit ? rest.slice(unit.length) : rest,
    text: original,
    scalable: true,
  }
}
